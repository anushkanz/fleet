<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Reminders\Models\DailyEmail;
use App\Modules\Reminders\Notifications\DailyEmailNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 07:30:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function reminderActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function reminderPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{manager: User, vehicle: string, category: string, supplier: string}
 */
function reminderReady(): array
{
    $manager = reminderActor(StaffRole::TransportManager);
    $type = ListItem::query()->firstOrCreate(
        ['list' => ListName::VehicleTypes, 'name' => 'Van'],
        ['active' => true],
    );
    $group = ListItem::query()->firstOrCreate(
        ['list' => ListName::VehicleGroups, 'name' => 'Colombo'],
        ['active' => true],
    );
    $fuel = ListItem::query()->firstOrCreate(
        ['list' => ListName::FuelTypes, 'name' => 'Diesel'],
        ['active' => true],
    );
    $vehicle = test()->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAB-1234',
        'vehicle_type' => $type->ulid,
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 12000,
    ])->json('vehicle.id');

    reminderActor(StaffRole::Administrator);
    $category = test()->postJson('/api/v1/lists/expense-categories', ['name' => 'Fuel'])->json('item.id');
    $supplier = test()->postJson('/api/v1/lists/suppliers', ['name' => 'City Fuel'])->json('item.id');
    test()->putJson('/api/v1/settings', [
        'reminder_days' => [1],
        'daily_email_time' => '07:30',
        'second_review' => false,
    ])->assertOk();

    Sanctum::actingAs($manager);

    return [
        'manager' => $manager,
        'vehicle' => $vehicle,
        'category' => $category,
        'supplier' => $supplier,
    ];
}

it('skips the daily email when the daily email time has not been saved', function () {
    $ready = reminderReady();
    reminderActor(StaffRole::Administrator);
    $this->putJson('/api/v1/settings', [
        'reminder_days' => [1],
        'daily_email_time' => null,
        'second_review' => false,
    ])->assertOk();

    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertNothingSent();
    expect(DailyEmail::query()->count())->toBe(0)
        ->and($ready['manager']->email)->not->toBeEmpty();
});

it('skips the daily email when the Asia/Colombo time does not match', function () {
    reminderReady();
    Carbon::setTestNow(Carbon::parse('2026-12-24 07:31:00', 'Asia/Colombo'));

    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertNothingSent();
});

it('sends one daily email to each active transport manager and to nobody else', function () {
    $ready = reminderReady();
    $second = User::factory()->withRole(StaffRole::TransportManager)->create();
    User::factory()->withRole(StaffRole::TransportManager)->deactivated()->create();
    $clerk = User::factory()->withRole(StaffRole::Clerk)->create();
    $admin = User::factory()->withRole(StaffRole::Administrator)->create();

    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentTo($ready['manager'], DailyEmailNotification::class);
    Notification::assertSentTo($second, DailyEmailNotification::class);
    Notification::assertNotSentTo($clerk, DailyEmailNotification::class);
    Notification::assertNotSentTo($admin, DailyEmailNotification::class);
    expect(DailyEmail::query()->count())->toBe(2);
});

it('does not send a second daily email to the same person on the same day', function () {
    $ready = reminderReady();

    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentToTimes($ready['manager'], DailyEmailNotification::class, 1);
    expect(DailyEmail::query()->count())->toBe(1);
});

it('repeats missing invoices every day until they are added and ignores Settings reminder days', function () {
    $ready = reminderReady();
    $expense = $this->postJson('/api/v1/expenses', [
        'date' => '2026-12-24',
        'vehicle' => $ready['vehicle'],
        'category' => $ready['category'],
        'description' => 'Washer fluid',
        'amount' => 25000,
        'supplier' => $ready['supplier'],
    ])->assertCreated()->json('expense.id');

    $file = $this->post('/api/v1/files', ['file' => reminderPdf()], ['Accept' => 'application/json'])->json('file.id');
    $this->postJson('/api/v1/vehicles/'.$ready['vehicle'].'/documents', [
        'type' => 'insurance',
        'number' => 'INS-30',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-01-23',
        'file' => $file,
    ])->assertCreated();
    $this->postJson('/api/v1/vehicles/'.$ready['vehicle'].'/documents', [
        'type' => 'registration',
        'number' => 'REG-29',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-01-22',
        'file' => $file,
    ])->assertCreated();
    $this->postJson('/api/v1/drivers', [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-01-07',
    ])->assertCreated();
    $this->postJson('/api/v1/drivers', [
        'name' => 'One Day',
        'contact_details' => '077 000 0001',
        'licence_number' => 'B0000001',
        'licence_classes' => ['B'],
        'licence_expiry' => '2026-12-25',
    ])->assertCreated();

    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentTo($ready['manager'], DailyEmailNotification::class, function (DailyEmailNotification $notification) use ($ready): bool {
        $mail = $notification->toMail($ready['manager']);

        return collect($notification->digest['missing_invoices'])->contains(
            fn (array $row): bool => $row['description'] === 'Washer fluid' && $row['amount_cents'] === 25000,
        )
            && collect($notification->digest['documents'])->contains(
                fn (array $row): bool => $row['type'] === 'insurance' && $row['days'] === 30,
            )
            && collect($notification->digest['documents'])->every(
                fn (array $row): bool => $row['type'] !== 'registration',
            )
            && collect($notification->digest['licences'])->contains(
                fn (array $row): bool => $row['driver'] === 'Nimal Perera' && $row['days'] === 14,
            )
            && collect($notification->digest['licences'])->every(
                fn (array $row): bool => $row['driver'] !== 'One Day',
            )
            && str_contains(implode(' ', $mail->introLines), 'Washer fluid');
    });

    $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-200',
        'date' => '2026-12-24',
        'total' => 25000,
        'file' => $file,
        'expenses' => [$expense],
    ])->assertCreated();

    Carbon::setTestNow(Carbon::parse('2026-12-25 07:30:00', 'Asia/Colombo'));
    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentTo($ready['manager'], DailyEmailNotification::class, function (DailyEmailNotification $notification): bool {
        return $notification->digest['missing_invoices'] === []
            && collect($notification->digest['documents'])->every(
                fn (array $row): bool => $row['days'] !== 30,
            );
    });
});

it('includes a document or licence only at 30, 14 and 7 days', function (int $days, string $expiresOn) {
    $ready = reminderReady();
    $file = $this->post('/api/v1/files', ['file' => reminderPdf()], ['Accept' => 'application/json'])->json('file.id');
    $this->postJson('/api/v1/vehicles/'.$ready['vehicle'].'/documents', [
        'type' => 'emission_test',
        'number' => 'EMI-'.$days,
        'starts_on' => '2026-01-01',
        'expires_on' => $expiresOn,
        'file' => $file,
    ])->assertCreated();
    $this->postJson('/api/v1/drivers', [
        'name' => 'Driver '.$days,
        'contact_details' => '077 000 0000',
        'licence_number' => 'B'.$days,
        'licence_classes' => ['B'],
        'licence_expiry' => $expiresOn,
    ])->assertCreated();

    Notification::fake();
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentTo($ready['manager'], DailyEmailNotification::class, function (DailyEmailNotification $notification) use ($days): bool {
        return collect($notification->digest['documents'])->contains(
            fn (array $row): bool => $row['type'] === 'emission_test' && $row['days'] === $days,
        ) && collect($notification->digest['licences'])->contains(
            fn (array $row): bool => $row['days'] === $days,
        );
    });
})->with([
    [30, '2027-01-23'],
    [14, '2027-01-07'],
    [7, '2026-12-31'],
]);

it('retries a failed daily email and shows it in the failed job list', function () {
    reminderReady();
    config([
        'queue.default' => 'database',
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 1,
        'mail.mailers.smtp.timeout' => 1,
    ]);

    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(1)
        ->and(DailyEmail::query()->count())->toBe(0);

    $this->artisan('queue:work', ['--once' => true]);
    $this->artisan('queue:work', ['--once' => true]);
    $this->artisan('queue:work', ['--once' => true]);

    expect(DB::table('failed_jobs')->count())->toBe(1)
        ->and(DailyEmail::query()->count())->toBe(0);

    reminderActor(StaffRole::Administrator);
    $uuid = DB::table('failed_jobs')->value('uuid');

    $this->getJson('/api/v1/failed-jobs')
        ->assertOk()
        ->assertJsonPath('failed_jobs.0.id', $uuid);

    config(['mail.default' => 'array']);

    $this->postJson('/api/v1/failed-jobs/'.$uuid.'/retry')->assertOk();

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(1);

    $this->artisan('queue:work', ['--once' => true]);

    expect(DailyEmail::query()->count())->toBe(1)
        ->and(DB::table('jobs')->count())->toBe(0);
});

it('lets a transport manager read document and licence reminders', function () {
    $ready = reminderReady();
    $file = $this->post('/api/v1/files', ['file' => reminderPdf()], ['Accept' => 'application/json'])->json('file.id');
    $this->postJson('/api/v1/vehicles/'.$ready['vehicle'].'/documents', [
        'type' => 'insurance',
        'number' => 'INS-30',
        'starts_on' => '2026-01-01',
        'expires_on' => '2027-01-23',
        'file' => $file,
    ])->assertCreated();
    $this->postJson('/api/v1/drivers', [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2026-12-31',
    ])->assertCreated();

    $this->getJson('/api/v1/reminders')
        ->assertOk()
        ->assertJsonPath('reminders.documents.0.type', 'insurance')
        ->assertJsonPath('reminders.documents.0.days', 30)
        ->assertJsonPath('reminders.licences.0.driver', 'Nimal Perera')
        ->assertJsonPath('reminders.licences.0.days', 7);
});

it('lets a clerk read service reminders and not document reminders', function () {
    reminderReady();
    reminderActor(StaffRole::Clerk);

    $this->getJson('/api/v1/reminders')
        ->assertOk()
        ->assertJsonPath('reminders.documents', [])
        ->assertJsonPath('reminders.licences', [])
        ->assertJsonPath('reminders.services', [])
        ->assertJsonPath('reminders.parts', []);
});

it('stops every role except a transport manager and a clerk from reading reminders', function (StaffRole $role) {
    reminderReady();
    reminderActor($role);

    $this->getJson('/api/v1/reminders')->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for reminders', function () {
    $this->getJson('/api/v1/reminders')->assertUnauthorized();
});

it('schedules the daily email check every minute', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('fleet:send-daily-email')
        ->assertSuccessful();
});
