<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function reviewActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function reviewPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, category: string, supplier: string, file: string}
 */
function reviewReady(): array
{
    $manager = reviewActor(StaffRole::TransportManager);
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

    reviewActor(StaffRole::Administrator);
    $category = test()->postJson('/api/v1/lists/expense-categories', ['name' => 'Fuel'])->json('item.id');
    $supplier = test()->postJson('/api/v1/lists/suppliers', ['name' => 'City Fuel'])->json('item.id');

    Sanctum::actingAs($manager);
    $file = test()->post('/api/v1/files', ['file' => reviewPdf()], ['Accept' => 'application/json'])->json('file.id');

    return [
        'vehicle' => $vehicle,
        'category' => $category,
        'supplier' => $supplier,
        'file' => $file,
    ];
}

/**
 * @param  array{vehicle: string, category: string, supplier: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function reviewExpensePayload(array $ready, array $overrides = []): array
{
    return [
        'date' => '2026-12-24',
        'vehicle' => $ready['vehicle'],
        'category' => $ready['category'],
        'description' => 'Washer fluid',
        'amount' => 25000,
        'supplier' => $ready['supplier'],
        ...$overrides,
    ];
}

it('lets a transport manager review an expense, including one that is still invoice missing', function () {
    $ready = reviewReady();
    reviewActor(StaffRole::Clerk);
    $id = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready))->json('expense.id');

    $this->getJson('/api/v1/expenses/'.$id)
        ->assertOk()
        ->assertJsonPath('expense.invoice_missing', true)
        ->assertJsonPath('expense.needs_review', true)
        ->assertJsonPath('expense.invoice', null);

    reviewActor(StaffRole::TransportManager);
    $this->postJson('/api/v1/expenses/'.$id.'/review')
        ->assertOk()
        ->assertJsonPath('expense.reviewed', true)
        ->assertJsonPath('expense.needs_review', false)
        ->assertJsonPath('expense.invoice_missing', true)
        ->assertJsonPath('expense.same_person', false);

    expect(HistoryEntry::query()->where('record_type', 'expense')->pluck('action')->all())
        ->toBe(['created', 'reviewed']);
});

it('shows the invoice beside a reviewed expense', function () {
    $ready = reviewReady();
    reviewActor(StaffRole::Clerk);
    $expense = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready))->json('expense.id');
    $file = $this->post('/api/v1/files', ['file' => reviewPdf()], ['Accept' => 'application/json'])->json('file.id');
    $invoice = $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-300',
        'date' => '2026-12-24',
        'total' => 25000,
        'file' => $file,
        'expenses' => [$expense],
    ])->assertCreated()->json('invoice.id');

    reviewActor(StaffRole::TransportManager);
    $this->getJson('/api/v1/expenses/'.$expense)
        ->assertOk()
        ->assertJsonPath('expense.invoice.id', $invoice)
        ->assertJsonPath('expense.invoice.file.id', $file)
        ->assertJsonPath('expense.invoice.file.original_name', 'invoice.pdf');
});

it('lets a clerk correct an expense until it is reviewed and then stops them', function () {
    $ready = reviewReady();
    reviewActor(StaffRole::Clerk);
    $id = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready))->json('expense.id');

    $this->patchJson('/api/v1/expenses/'.$id, reviewExpensePayload($ready, ['description' => 'Washer']))
        ->assertOk()
        ->assertJsonPath('expense.description', 'Washer');

    reviewActor(StaffRole::TransportManager);
    $this->postJson('/api/v1/expenses/'.$id.'/review')->assertOk();

    reviewActor(StaffRole::Clerk);
    $this->patchJson('/api/v1/expenses/'.$id, reviewExpensePayload($ready, ['description' => 'Fluid']))
        ->assertConflict();
});

it('applies the second review step to new expenses only', function () {
    $ready = reviewReady();
    reviewActor(StaffRole::Clerk);
    $old = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready, ['description' => 'Old']))->json('expense.id');

    reviewActor(StaffRole::Administrator);
    $this->putJson('/api/v1/settings', [
        'reminder_days' => [],
        'daily_email_time' => null,
        'second_review' => true,
    ])->assertOk();

    reviewActor(StaffRole::Clerk);
    $fresh = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready, ['description' => 'New']))->json('expense.id');

    reviewActor(StaffRole::TransportManager);
    $this->postJson('/api/v1/expenses/'.$old.'/review')
        ->assertOk()
        ->assertJsonPath('expense.needs_second_review', false);

    $this->postJson('/api/v1/expenses/'.$fresh.'/review')
        ->assertOk()
        ->assertJsonPath('expense.reviewed', true)
        ->assertJsonPath('expense.needs_second_review', true)
        ->assertJsonPath('expense.second_reviewed', false);

    reviewActor(StaffRole::Clerk);
    $this->patchJson('/api/v1/expenses/'.$fresh, reviewExpensePayload($ready, ['description' => 'Changed']))
        ->assertConflict();

    reviewActor(StaffRole::TransportManager);
    $this->postJson('/api/v1/expenses/'.$fresh.'/review')
        ->assertOk()
        ->assertJsonPath('expense.needs_second_review', false)
        ->assertJsonPath('expense.second_reviewed', true);

    $this->postJson('/api/v1/expenses/'.$fresh.'/review')->assertConflict();
});

it('filters expenses and invoices entered and reviewed by the same person', function () {
    $ready = reviewReady();
    $manager = reviewActor(StaffRole::TransportManager);
    $same = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready, ['description' => 'Same person']))->json('expense.id');
    $file = $this->post('/api/v1/files', ['file' => reviewPdf()], ['Accept' => 'application/json'])->json('file.id');
    $invoice = $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-SAME',
        'date' => '2026-12-24',
        'total' => 25000,
        'file' => $file,
        'expenses' => [$same],
    ])->json('invoice.id');

    reviewActor(StaffRole::Clerk);
    $other = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready, ['description' => 'Clerk entered']))->json('expense.id');

    Sanctum::actingAs($manager);
    $this->postJson('/api/v1/expenses/'.$same.'/review')->assertOk()->assertJsonPath('expense.same_person', true);
    $this->postJson('/api/v1/expenses/'.$other.'/review')->assertOk()->assertJsonPath('expense.same_person', false);

    $this->getJson('/api/v1/expenses?same_person=1')
        ->assertOk()
        ->assertJsonCount(1, 'expenses')
        ->assertJsonPath('expenses.0.id', $same);

    $this->getJson('/api/v1/invoices?same_person=1')
        ->assertOk()
        ->assertJsonCount(1, 'invoices')
        ->assertJsonPath('invoices.0.id', $invoice)
        ->assertJsonPath('invoices.0.same_person', true);
});

it('stops every role except a transport manager from reviewing an expense', function (StaffRole $role) {
    $ready = reviewReady();
    reviewActor(StaffRole::Clerk);
    $id = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready))->json('expense.id');

    reviewActor($role);
    $this->postJson('/api/v1/expenses/'.$id.'/review')->assertForbidden();
})->with([
    StaffRole::Clerk,
    StaffRole::SeniorManager,
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
]);

it('asks a signed-out visitor to sign in to review an expense', function () {
    $this->postJson('/api/v1/expenses/01JEXP00000000000000000000/review')->assertUnauthorized();
});

it('lets a clerk and a senior manager use the same-person filter on the invoices they can list', function () {
    $ready = reviewReady();
    reviewActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/expenses', reviewExpensePayload($ready))->json('expense.id');
    $this->postJson('/api/v1/expenses/'.$id.'/review')->assertOk();
    $file = $this->post('/api/v1/files', ['file' => reviewPdf()], ['Accept' => 'application/json'])->json('file.id');
    $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-FILTER',
        'date' => '2026-12-24',
        'total' => 25000,
        'file' => $file,
        'expenses' => [$id],
    ])->assertCreated();

    reviewActor(StaffRole::Clerk);
    $this->getJson('/api/v1/expenses?same_person=1')->assertOk()->assertJsonCount(1, 'expenses');
    $this->getJson('/api/v1/invoices?same_person=1')->assertOk()->assertJsonCount(1, 'invoices');

    reviewActor(StaffRole::SeniorManager);
    $this->getJson('/api/v1/invoices?same_person=1')->assertOk()->assertJsonCount(1, 'invoices');
    $this->getJson('/api/v1/expenses?same_person=1')->assertForbidden();
});

it('stops a super admin and an administrator from listing same-person expenses or reviewing', function (StaffRole $role) {
    reviewReady();
    reviewActor($role);
    $this->getJson('/api/v1/expenses?same_person=1')->assertForbidden();
    $this->getJson('/api/v1/invoices?same_person=1')->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
]);
