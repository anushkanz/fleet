<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Parts\Models\VehiclePart;
use App\Modules\Reminders\Notifications\DailyEmailNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function partActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

/**
 * @return array{vehicle: string}
 */
function partReady(): array
{
    $manager = partActor(StaffRole::TransportManager);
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

    Sanctum::actingAs($manager);

    return ['vehicle' => $vehicle];
}

/**
 * @param  array{vehicle: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function partPayload(array $ready, array $overrides = []): array
{
    return [
        'vehicle' => $ready['vehicle'],
        'kind' => 'tyre',
        'fitted_on' => '2026-12-24',
        'fitted_mileage' => 12000,
        'position' => 'Front left',
        'life_km' => 40000,
        'life_months' => 36,
        ...$overrides,
    ];
}

it('lets a clerk and a transport manager fit a tyre or battery', function (StaffRole $role) {
    $ready = partReady();
    partActor($role);

    $this->postJson('/api/v1/vehicle-parts', partPayload($ready))
        ->assertCreated()
        ->assertJsonPath('vehicle_part.kind', 'tyre')
        ->assertJsonPath('vehicle_part.position', 'Front left')
        ->assertJsonPath('vehicle_part.status', 'ok');

    $this->postJson('/api/v1/vehicle-parts', partPayload($ready, [
        'kind' => 'battery',
        'position' => 'Engine bay',
        'life_km' => 80000,
        'life_months' => 24,
    ]))
        ->assertCreated()
        ->assertJsonPath('vehicle_part.kind', 'battery');
})->with([StaffRole::TransportManager, StaffRole::Clerk]);

it('lets a clerk and a transport manager correct a current tyre or battery', function (StaffRole $role) {
    $ready = partReady();
    partActor($role);
    $part = $this->postJson('/api/v1/vehicle-parts', partPayload($ready))->json('vehicle_part.id');

    $this->patchJson('/api/v1/vehicle-parts/'.$part, partPayload($ready, [
        'position' => 'Front right',
        'life_km' => 35000,
    ]))
        ->assertOk()
        ->assertJsonPath('vehicle_part.position', 'Front right')
        ->assertJsonPath('vehicle_part.life_km', 35000)
        ->assertJsonPath('vehicle_part.kind', 'tyre');
})->with([StaffRole::TransportManager, StaffRole::Clerk]);

it('keeps a replaced tyre as history and starts life from the new fit', function () {
    $ready = partReady();
    partActor(StaffRole::TransportManager);
    $part = $this->postJson('/api/v1/vehicle-parts', partPayload($ready))->json('vehicle_part.id');

    $replacement = $this->postJson('/api/v1/vehicle-parts/'.$part.'/replace', [
        'fitted_on' => '2026-12-24',
        'fitted_mileage' => 12000,
        'position' => 'Front left',
        'life_km' => 40000,
        'life_months' => 36,
    ])
        ->assertCreated()
        ->json('vehicle_part.id');

    $this->getJson('/api/v1/vehicle-parts/'.$part)
        ->assertOk()
        ->assertJsonPath('vehicle_part.replaced', true)
        ->assertJsonPath('vehicle_part.replaced_by', $replacement);

    expect(VehiclePart::query()->where('ulid', $part)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'vehicle_part')->pluck('action')->all())
        ->toContain('replaced');
});

it('warns 7 days or 1000 km before the end of life', function () {
    $ready = partReady();
    partActor(StaffRole::Clerk);

    $this->postJson('/api/v1/vehicle-parts', partPayload($ready, [
        'fitted_on' => '2026-11-30',
        'life_km' => 40000,
        'life_months' => 1,
    ]))
        ->assertCreated()
        ->assertJsonPath('vehicle_part.end_on', '2026-12-30')
        ->assertJsonPath('vehicle_part.status', 'warning');

    $this->postJson('/api/v1/vehicle-parts', partPayload($ready, [
        'kind' => 'battery',
        'position' => 'Engine bay',
        'fitted_mileage' => 11100,
        'life_km' => 1000,
        'life_months' => 36,
    ]))
        ->assertCreated()
        ->assertJsonPath('vehicle_part.end_mileage', 12100)
        ->assertJsonPath('vehicle_part.status', 'warning');
});

it('lists tyres and batteries near the end of life in reminders and the daily email', function () {
    $ready = partReady();
    $manager = partActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/vehicle-parts', partPayload($ready, [
        'fitted_on' => '2026-11-30',
        'life_km' => 40000,
        'life_months' => 1,
    ]))->assertCreated();

    $this->getJson('/api/v1/reminders')
        ->assertOk()
        ->assertJsonPath('reminders.parts.0.kind', 'tyre')
        ->assertJsonPath('reminders.parts.0.status', 'warning');

    partActor(StaffRole::Administrator);
    $this->putJson('/api/v1/settings', [
        'reminder_days' => [30, 14, 7],
        'daily_email_time' => '10:00',
        'second_review' => false,
    ])->assertOk();

    Notification::fake();
    Sanctum::actingAs($manager);
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentTo($manager, DailyEmailNotification::class, function (DailyEmailNotification $notification): bool {
        return collect($notification->digest['parts'])->contains(
            fn (array $row): bool => $row['kind'] === 'tyre' && $row['status'] === 'warning',
        );
    });
});

it('cancels a tyre or battery with a reason and never deletes it', function () {
    $ready = partReady();
    partActor(StaffRole::TransportManager);
    $part = $this->postJson('/api/v1/vehicle-parts', partPayload($ready))->json('vehicle_part.id');

    $this->postJson('/api/v1/vehicle-parts/'.$part.'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('vehicle_part.cancelled', true);

    $this->deleteJson('/api/v1/vehicle-parts/'.$part)->assertStatus(405);

    expect(VehiclePart::query()->where('ulid', $part)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'vehicle_part')->pluck('action')->all())
        ->toContain('cancelled');
});

it('stops every role except a clerk and a transport manager from using tyre and battery routes', function (StaffRole $role) {
    $ready = partReady();
    partActor(StaffRole::TransportManager);
    $part = $this->postJson('/api/v1/vehicle-parts', partPayload($ready))->json('vehicle_part.id');

    partActor($role);
    $this->getJson('/api/v1/vehicle-parts')->assertForbidden();
    $this->postJson('/api/v1/vehicle-parts', partPayload($ready))->assertForbidden();
    $this->getJson('/api/v1/vehicle-parts/'.$part)->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for tyre and battery routes', function () {
    $this->getJson('/api/v1/vehicle-parts')->assertUnauthorized();
    $this->postJson('/api/v1/vehicle-parts', [])->assertUnauthorized();
});
