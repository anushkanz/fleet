<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Reports\Jobs\GenerateReportExportJob;
use App\Modules\Reports\Models\ReportExport;
use App\Modules\Reports\Notifications\ReportExportReadyNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
    Storage::fake('files');
});

afterEach(function () {
    Carbon::setTestNow();
});

function exportPayload(array $overrides = []): array
{
    return [
        'report' => 'fleet',
        'format' => 'xlsx',
        'include_charts' => true,
        'from' => '2026-12-10',
        'to' => '2026-12-16',
        ...$overrides,
    ];
}

function xlsxText(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'fleet-xlsx-read-');
    file_put_contents($path, $contents);
    $zip = new ZipArchive;
    $zip->open($path);
    $shared = (string) $zip->getFromName('xl/sharedStrings.xml');
    $workbook = (string) $zip->getFromName('xl/workbook.xml');
    $zip->close();
    unlink($path);

    return $workbook.$shared;
}

it('lets a senior manager and a transport manager export every report in the background', function (StaffRole $role) {
    $ready = reportReady();
    reportActor(StaffRole::TransportManager);
    reportTrip($ready);
    $withoutInvoice = reportExpense($ready);
    test()->postJson('/api/v1/expenses/'.$withoutInvoice.'/review')->assertOk();
    $withInvoice = reportExpense($ready, [
        'date' => '2026-12-11',
        'description' => 'Highway parking',
        'amount' => 100000,
    ]);
    test()->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-100',
        'date' => '2026-12-11',
        'total' => 100000,
        'file' => $ready['file'],
        'expenses' => [$withInvoice],
    ])->assertCreated();
    test()->postJson('/api/v1/expenses/'.$withInvoice.'/review')->assertOk();
    reportFill($ready);

    Notification::fake();
    $user = reportActor($role);

    foreach (['fleet', 'vehicles', 'groups', 'drivers', 'expenses', 'fuel', 'renewals', 'use'] as $report) {
        $this->postJson('/api/v1/reports/exports', exportPayload(['report' => $report, 'format' => 'pdf']))
            ->assertAccepted()
            ->assertJsonPath('export.report', $report)
            ->assertJsonPath('export.format', 'pdf')
            ->assertJsonPath('export.status', 'ready')
            ->assertJsonPath('export.include_charts', true);
    }

    $vehicle = $this->postJson('/api/v1/reports/exports', exportPayload([
        'report' => 'vehicle',
        'format' => 'xlsx',
        'vehicle' => $ready['vehicle'],
        'include_charts' => false,
    ]))->assertAccepted()->json('export');

    $this->getJson('/api/v1/reports/exports')
        ->assertOk()
        ->assertJsonCount(9, 'exports');

    $this->getJson('/api/v1/reports/exports/'.$vehicle['id'])
        ->assertOk()
        ->assertJsonPath('export.status', 'ready');

    $xlsx = $this->get('/api/v1/reports/exports/'.$vehicle['id'].'/file')->assertOk()->getContent();
    expect($xlsx)->toStartWith('PK')
        ->and(xlsxText($xlsx))->toContain('WP CAB-1234')
        ->and(xlsxText($xlsx))->toContain('INV-100')
        ->and(xlsxText($xlsx))->not->toContain('name="Charts"');

    $pdfId = ReportExport::query()->where('report', 'fleet')->where('user_id', $user->id)->value('ulid');
    $pdf = $this->get('/api/v1/reports/exports/'.$pdfId.'/file')->assertOk()->getContent();
    expect($pdf)->toStartWith('%PDF-1.4')
        ->and($pdf)->toContain('Fleet summary')
        ->and($pdf)->toContain('Charts');

    Notification::assertSentTo($user, ReportExportReadyNotification::class);
    expect(HistoryEntry::query()->where('record_type', 'report_export')->where('action', 'created')->count())->toBe(9);
})->with([StaffRole::SeniorManager, StaffRole::TransportManager]);

it('queues every export instead of writing the file in the request', function () {
    reportReady();
    Queue::fake();
    reportActor(StaffRole::SeniorManager);

    $this->postJson('/api/v1/reports/exports', exportPayload())
        ->assertAccepted()
        ->assertJsonPath('export.status', 'queued');

    Queue::assertPushed(GenerateReportExportJob::class);
});

it('stops every other role from exporting reports', function (StaffRole $role) {
    reportReady();
    $manager = User::factory()->withRole(StaffRole::TransportManager)->create();
    $export = ReportExport::query()->create([
        'user_id' => $manager->id,
        'report' => 'fleet',
        'format' => 'pdf',
        'include_charts' => true,
        'from_date' => '2026-12-10',
        'to_date' => '2026-12-16',
        'status' => 'ready',
        'disk' => 'files',
        'path' => 'report-exports/other',
        'original_name' => 'fleet.pdf',
        'mime' => 'application/pdf',
        'ready_at' => now(),
        'expires_at' => now()->addDays(30),
    ]);

    reportActor($role);
    $this->getJson('/api/v1/reports/exports')->assertForbidden();
    $this->postJson('/api/v1/reports/exports', exportPayload())->assertForbidden();
    $this->getJson('/api/v1/reports/exports/'.$export->ulid)->assertForbidden();
    $this->getJson('/api/v1/reports/exports/'.$export->ulid.'/file')->assertForbidden();
})->with([StaffRole::SuperAdmin, StaffRole::Administrator, StaffRole::Clerk]);

it('asks a signed-out visitor to sign in before exporting', function () {
    reportReady();
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/reports/exports')->assertUnauthorized();
    $this->postJson('/api/v1/reports/exports', exportPayload())->assertUnauthorized();
    $this->getJson('/api/v1/reports/exports/missing')->assertUnauthorized();
    $this->getJson('/api/v1/reports/exports/missing/file')->assertUnauthorized();
});

it('keeps one person from downloading another person\'s export', function () {
    reportReady();
    $owner = reportActor(StaffRole::SeniorManager);
    $id = $this->postJson('/api/v1/reports/exports', exportPayload(['format' => 'pdf']))->json('export.id');

    reportActor(StaffRole::TransportManager);
    $this->getJson('/api/v1/reports/exports/'.$id)->assertNotFound();
    $this->getJson('/api/v1/reports/exports/'.$id.'/file')->assertNotFound();

    Sanctum::actingAs($owner);
    $this->get('/api/v1/reports/exports/'.$id.'/file')->assertOk();
});

it('refuses a vehicle export without a vehicle and an export whose end is before the start', function () {
    reportReady();
    reportActor(StaffRole::SeniorManager);

    $this->postJson('/api/v1/reports/exports', exportPayload(['report' => 'vehicle']))->assertUnprocessable();
    $this->postJson('/api/v1/reports/exports', exportPayload(['from' => '2026-12-16', 'to' => '2026-12-10']))->assertUnprocessable();
});

it('keeps an export for 30 days and then expires the file', function () {
    reportReady();
    reportActor(StaffRole::SeniorManager);
    $id = $this->postJson('/api/v1/reports/exports', exportPayload(['format' => 'pdf']))->json('export.id');
    $export = ReportExport::query()->where('ulid', $id)->firstOrFail();

    expect($export->expires_at->equalTo(now()->addDays(30)))->toBeTrue();
    Storage::disk('files')->assertExists((string) $export->path);

    Carbon::setTestNow(Carbon::parse('2027-01-23 10:00:00', 'Asia/Colombo'));
    $this->artisan('fleet:purge-report-exports')->assertSuccessful();

    $export->refresh();
    expect($export->status)->toBe('expired')
        ->and($export->path)->toBeNull();
    $this->getJson('/api/v1/reports/exports/'.$id.'/file')->assertStatus(409);
    $this->getJson('/api/v1/reports/exports/'.$id)->assertOk()->assertJsonPath('export.status', 'expired');
});
