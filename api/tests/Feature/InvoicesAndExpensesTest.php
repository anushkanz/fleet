<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\Invoice;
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

function moneyActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function moneyPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

/**
 * @return array{vehicle: string, category: string, supplier: string, file: string}
 */
function moneyReady(): array
{
    $manager = moneyActor(StaffRole::TransportManager);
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

    moneyActor(StaffRole::Administrator);
    $category = test()->postJson('/api/v1/lists/expense-categories', ['name' => 'Fuel'])->json('item.id');
    $supplier = test()->postJson('/api/v1/lists/suppliers', ['name' => 'City Fuel'])->json('item.id');

    Sanctum::actingAs($manager);
    $file = test()->post('/api/v1/files', ['file' => moneyPdf()], ['Accept' => 'application/json'])->json('file.id');

    return [
        'vehicle' => $vehicle,
        'category' => $category,
        'supplier' => $supplier,
        'file' => $file,
    ];
}

/**
 * @param  array{vehicle: string, category: string, supplier: string, file: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function invoicePayload(array $ready, array $overrides = []): array
{
    return [
        'supplier' => $ready['supplier'],
        'number' => 'INV-100',
        'date' => '2026-12-24',
        'total' => 150000,
        'file' => $ready['file'],
        'lines' => [
            [
                'vehicle' => $ready['vehicle'],
                'category' => $ready['category'],
                'description' => 'Depot fill',
                'amount' => 100000,
            ],
            [
                'vehicle' => $ready['vehicle'],
                'category' => $ready['category'],
                'description' => 'Highway fill',
                'amount' => 50000,
            ],
        ],
        ...$overrides,
    ];
}

/**
 * @param  array{vehicle: string, category: string, supplier: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function expensePayload(array $ready, array $overrides = []): array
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

it('lets a transport manager save an invoice whose lines add up, and warns on a duplicate', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::TransportManager);

    $created = $this->postJson('/api/v1/invoices', invoicePayload($ready))
        ->assertCreated()
        ->assertJsonPath('invoice.total', 150000)
        ->assertJsonPath('invoice.lines.0.amount', 100000)
        ->assertJsonPath('warnings', []);

    $id = $created->json('invoice.id');

    $this->getJson('/api/v1/invoices/'.$id)
        ->assertOk()
        ->assertJsonPath('invoice.number', 'INV-100')
        ->assertJsonPath('invoice.date', '2026-12-24');

    $this->getJson('/api/v1/expenses')
        ->assertOk()
        ->assertJsonPath('expenses.0.invoice.id', $id)
        ->assertJsonPath('expenses.0.invoice_missing', false);

    $this->postJson('/api/v1/invoices', invoicePayload($ready, ['file' => $ready['file']]))
        ->assertCreated()
        ->assertJsonPath('warnings.0', 'duplicate');
});

it('refuses invoice lines that do not add up to the total', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/invoices', invoicePayload($ready, ['total' => 1]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.total.0', 'The invoice lines must add up to the total.');
});

it('saves an expense without an invoice as invoice missing', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::Clerk);

    $this->postJson('/api/v1/expenses', expensePayload($ready))
        ->assertCreated()
        ->assertJsonPath('expense.invoice_missing', true)
        ->assertJsonPath('expense.amount', 25000)
        ->assertJsonPath('expense.supplier.name', 'City Fuel');
});

it('lets a clerk attach a missing invoice later', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::Clerk);
    $expense = $this->postJson('/api/v1/expenses', expensePayload($ready))->json('expense.id');
    $file = $this->post('/api/v1/files', ['file' => moneyPdf()], ['Accept' => 'application/json'])->json('file.id');

    $invoice = $this->postJson('/api/v1/invoices', [
        'supplier' => $ready['supplier'],
        'number' => 'INV-200',
        'date' => '2026-12-24',
        'total' => 25000,
        'file' => $file,
        'expenses' => [$expense],
    ])->assertCreated()->json('invoice.id');

    $this->getJson('/api/v1/expenses/'.$expense)
        ->assertOk()
        ->assertJsonPath('expense.invoice.id', $invoice)
        ->assertJsonPath('expense.invoice_missing', false);
});

it('lets a clerk correct an invoice until it is reviewed and then stops them', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::Clerk);
    $file = $this->post('/api/v1/files', ['file' => moneyPdf()], ['Accept' => 'application/json'])->json('file.id');
    $ready['file'] = $file;
    $id = $this->postJson('/api/v1/invoices', invoicePayload($ready))->json('invoice.id');

    $this->patchJson('/api/v1/invoices/'.$id, invoicePayload($ready, ['number' => 'INV-101']))
        ->assertOk()
        ->assertJsonPath('invoice.number', 'INV-101');

    $lines = $this->getJson('/api/v1/invoices/'.$id)->json('invoice.lines');
    moneyActor(StaffRole::TransportManager);
    foreach ($lines as $line) {
        $this->postJson('/api/v1/expenses/'.$line['id'].'/review')->assertOk();
    }

    moneyActor(StaffRole::Clerk);
    $this->patchJson('/api/v1/invoices/'.$id, invoicePayload($ready, ['number' => 'INV-102']))
        ->assertConflict();
});

it('cancels an invoice and its expenses with a reason and never deletes them', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/invoices', invoicePayload($ready))->json('invoice.id');

    $this->patchJson('/api/v1/invoices/'.$id, invoicePayload($ready, ['number' => 'INV-110']))->assertOk();
    $this->postJson('/api/v1/invoices/'.$id.'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('invoice.cancelled', true);

    $this->deleteJson('/api/v1/invoices/'.$id)->assertStatus(405);

    expect(Invoice::query()->where('ulid', $id)->exists())->toBeTrue()
        ->and(Expense::query()->whereHas('invoice', fn ($query) => $query->where('ulid', $id))->whereNotNull('cancelled_at')->count())->toBe(2)
        ->and(HistoryEntry::query()->where('record_type', 'invoice')->pluck('action')->all())
        ->toBe(['created', 'updated', 'cancelled']);
});

it('lets a senior manager open invoices and stops them changing invoices or expenses', function () {
    $ready = moneyReady();
    moneyActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/invoices', invoicePayload($ready))->json('invoice.id');
    $expense = $this->postJson('/api/v1/expenses', expensePayload($ready))->json('expense.id');

    moneyActor(StaffRole::SeniorManager);

    $this->getJson('/api/v1/invoices')->assertOk()->assertJsonPath('invoices.0.id', $id);
    $this->getJson('/api/v1/invoices/'.$id)->assertOk();
    $this->postJson('/api/v1/invoices', invoicePayload($ready))->assertForbidden();
    $this->patchJson('/api/v1/invoices/'.$id, invoicePayload($ready))->assertForbidden();
    $this->postJson('/api/v1/invoices/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
    $this->getJson('/api/v1/expenses')->assertForbidden();
    $this->getJson('/api/v1/expenses/'.$expense)->assertForbidden();
    $this->postJson('/api/v1/expenses', expensePayload($ready))->assertForbidden();
});

it('stops a super admin and an administrator from using invoice and expense routes', function (StaffRole $role) {
    $ready = moneyReady();
    moneyActor(StaffRole::TransportManager);
    $id = $this->postJson('/api/v1/invoices', invoicePayload($ready))->json('invoice.id');
    $expense = $this->postJson('/api/v1/expenses', expensePayload($ready))->json('expense.id');

    moneyActor($role);

    $this->getJson('/api/v1/invoices')->assertForbidden();
    $this->postJson('/api/v1/invoices', invoicePayload($ready))->assertForbidden();
    $this->getJson('/api/v1/invoices/'.$id)->assertForbidden();
    $this->patchJson('/api/v1/invoices/'.$id, invoicePayload($ready))->assertForbidden();
    $this->postJson('/api/v1/invoices/'.$id.'/cancel', ['reason' => 'No'])->assertForbidden();
    $this->getJson('/api/v1/expenses')->assertForbidden();
    $this->postJson('/api/v1/expenses', expensePayload($ready))->assertForbidden();
    $this->getJson('/api/v1/expenses/'.$expense)->assertForbidden();
    $this->patchJson('/api/v1/expenses/'.$expense, expensePayload($ready))->assertForbidden();
    $this->postJson('/api/v1/expenses/'.$expense.'/cancel', ['reason' => 'No'])->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
]);

it('asks a signed-out visitor to sign in for invoices and expenses', function () {
    $this->getJson('/api/v1/invoices')->assertUnauthorized();
    $this->postJson('/api/v1/invoices', [])->assertUnauthorized();
    $this->getJson('/api/v1/expenses')->assertUnauthorized();
    $this->postJson('/api/v1/expenses', [])->assertUnauthorized();
});
