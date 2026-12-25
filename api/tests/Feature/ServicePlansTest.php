<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Reminders\Notifications\DailyEmailNotification;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Services\Models\ServiceRecord;
use App\Modules\Services\Models\ServiceTypePlan;
use App\Modules\Vehicles\Models\Vehicle;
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

function serviceActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

/**
 * @return array{vehicle: string, type: string}
 */
function serviceReady(): array
{
    $manager = serviceActor(StaffRole::TransportManager);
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

    return [
        'vehicle' => $vehicle,
        'type' => $type->ulid,
    ];
}

/**
 * @param  array{vehicle: string}  $ready
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function servicePlanPayload(array $ready, array $overrides = []): array
{
    return [
        'vehicle' => $ready['vehicle'],
        'name' => 'Oil service',
        'interval_km' => 5000,
        'interval_months' => 6,
        'last_serviced_on' => '2026-12-24',
        'last_serviced_mileage' => 12000,
        ...$overrides,
    ];
}

it('lets a clerk and a transport manager set a plan and record a service', function (StaffRole $role) {
    $ready = serviceReady();
    serviceActor($role);

    $plan = $this->postJson('/api/v1/service-plans', servicePlanPayload($ready))
        ->assertCreated()
        ->assertJsonPath('service_plan.name', 'Oil service')
        ->assertJsonPath('service_plan.status', 'ok')
        ->json('service_plan.id');

    $this->postJson('/api/v1/service-records', [
        'plan' => $plan,
        'serviced_on' => '2026-12-24',
        'mileage' => 12000,
        'work_done' => 'Oil and filter',
    ])
        ->assertCreated()
        ->assertJsonPath('service_record.work_done', 'Oil and filter');
})->with([StaffRole::TransportManager, StaffRole::Clerk]);

it('applies a type default to a new vehicle and to vehicles of that type', function () {
    $ready = serviceReady();
    serviceActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/service-type-plans', [
        'vehicle_type' => $ready['type'],
        'name' => 'Full service',
        'interval_km' => 10000,
        'interval_months' => 12,
    ])->assertCreated();

    $this->getJson('/api/v1/service-plans')
        ->assertOk()
        ->assertJsonPath('service_plans.0.name', 'Full service')
        ->assertJsonPath('service_plans.0.vehicle.id', $ready['vehicle']);

    $group = ListItem::query()->where('list', ListName::VehicleGroups)->firstOrFail();
    $fuel = ListItem::query()->where('list', ListName::FuelTypes)->firstOrFail();
    $created = $this->postJson('/api/v1/vehicles', [
        'registration_number' => 'WP CAB-5678',
        'vehicle_type' => $ready['type'],
        'vehicle_group' => $group->ulid,
        'fuel_type' => $fuel->ulid,
        'ownership' => 'Organisation',
        'tank_size' => 70,
        'current_mileage' => 8000,
    ])->assertCreated()->json('vehicle.id');

    $this->getJson('/api/v1/service-plans')
        ->assertOk()
        ->assertJsonCount(2, 'service_plans');

    expect(ServicePlan::query()->whereHas('vehicle', fn ($query) => $query->where('ulid', $created))->count())->toBe(1);
});

it('warns 7 days or 1000 km ahead and blocks booking after the grace period', function () {
    $ready = serviceReady();
    serviceActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/service-plans', servicePlanPayload($ready, [
        'interval_km' => 1000,
        'interval_months' => 1,
        'last_serviced_on' => '2026-12-01',
        'last_serviced_mileage' => 11000,
    ]))->assertCreated();

    $this->getJson('/api/v1/service-plans')
        ->assertOk()
        ->assertJsonPath('service_plans.0.status', 'due')
        ->assertJsonPath('service_plans.0.blocked', false);

    $this->getJson('/api/v1/vehicles/'.$ready['vehicle'])
        ->assertOk()
        ->assertJsonPath('vehicle.service_status', 'due')
        ->assertJsonPath('vehicle.service_blocked', false);

    Carbon::setTestNow(Carbon::parse('2027-01-09 10:00:00', 'Asia/Colombo'));

    $this->getJson('/api/v1/service-plans')
        ->assertOk()
        ->assertJsonPath('service_plans.0.status', 'overdue')
        ->assertJsonPath('service_plans.0.blocked', true);

    $driverType = ListItem::query()->firstOrCreate(
        ['list' => ListName::VehicleTypes, 'name' => 'Van'],
        ['active' => true],
    );
    unset($driverType);

    serviceActor(StaffRole::TransportManager);
    $driver = $this->postJson('/api/v1/drivers', [
        'name' => 'Nimal Perera',
        'contact_details' => '077 000 0000',
        'licence_number' => 'B1234567',
        'licence_classes' => ['B'],
        'licence_expiry' => '2027-12-24',
    ])->json('driver.id');

    $this->postJson('/api/v1/jobs', [
        'purpose' => 'Office run',
        'destination' => 'Kandy',
        'planned_start' => '2027-01-10T08:00:00+05:30',
        'planned_end' => '2027-01-10T12:00:00+05:30',
        'vehicle' => $ready['vehicle'],
        'driver' => $driver,
        'confirm_warnings' => true,
    ])
        ->assertConflict()
        ->assertJsonPath('message', 'This vehicle is past the service grace period.');
});

it('warns when the due date is within 7 days', function () {
    $ready = serviceReady();
    serviceActor(StaffRole::Clerk);

    $this->postJson('/api/v1/service-plans', servicePlanPayload($ready, [
        'interval_km' => 20000,
        'interval_months' => 1,
        'last_serviced_on' => '2026-11-30',
        'last_serviced_mileage' => 10000,
    ]))->assertCreated()
        ->assertJsonPath('service_plan.due_on', '2026-12-30')
        ->assertJsonPath('service_plan.status', 'warning');
});

it('lists due and overdue services in reminders and the daily email', function () {
    $ready = serviceReady();
    $manager = serviceActor(StaffRole::TransportManager);

    $this->postJson('/api/v1/service-plans', servicePlanPayload($ready, [
        'interval_km' => 500,
        'interval_months' => 12,
        'last_serviced_on' => '2026-06-01',
        'last_serviced_mileage' => 11600,
    ]))->assertCreated();

    $this->getJson('/api/v1/reminders')
        ->assertOk()
        ->assertJsonPath('reminders.services.0.plan', 'Oil service')
        ->assertJsonPath('reminders.services.0.status', 'warning');

    serviceActor(StaffRole::Administrator);
    $this->putJson('/api/v1/settings', [
        'reminder_days' => [30, 14, 7],
        'daily_email_time' => '10:00',
        'second_review' => false,
    ])->assertOk();

    Notification::fake();
    Sanctum::actingAs($manager);
    $this->artisan('fleet:send-daily-email')->assertSuccessful();

    Notification::assertSentTo($manager, DailyEmailNotification::class, function (DailyEmailNotification $notification): bool {
        return collect($notification->digest['services'])->contains(
            fn (array $row): bool => $row['plan'] === 'Oil service' && $row['status'] === 'warning',
        );
    });
});

it('cancels a plan and a service record with a reason and never deletes them', function () {
    $ready = serviceReady();
    serviceActor(StaffRole::TransportManager);
    $plan = $this->postJson('/api/v1/service-plans', servicePlanPayload($ready))->json('service_plan.id');
    $record = $this->postJson('/api/v1/service-records', [
        'plan' => $plan,
        'serviced_on' => '2026-12-24',
        'mileage' => 12000,
        'work_done' => 'Oil and filter',
    ])->json('service_record.id');

    $this->postJson('/api/v1/service-records/'.$record.'/cancel', ['reason' => 'Entered twice'])
        ->assertOk()
        ->assertJsonPath('service_record.cancelled', true);
    $this->postJson('/api/v1/service-plans/'.$plan.'/cancel', ['reason' => 'Wrong plan'])
        ->assertOk()
        ->assertJsonPath('service_plan.cancelled', true);

    $this->deleteJson('/api/v1/service-plans/'.$plan)->assertStatus(405);
    $this->deleteJson('/api/v1/service-records/'.$record)->assertStatus(405);

    expect(ServicePlan::query()->where('ulid', $plan)->exists())->toBeTrue()
        ->and(ServiceRecord::query()->where('ulid', $record)->exists())->toBeTrue()
        ->and(HistoryEntry::query()->where('record_type', 'service_plan')->pluck('action')->all())
        ->toContain('cancelled')
        ->and(HistoryEntry::query()->where('record_type', 'service_record')->pluck('action')->all())
        ->toContain('cancelled');
});

it('stops every role except a clerk and a transport manager from using service routes', function (StaffRole $role) {
    $ready = serviceReady();
    serviceActor(StaffRole::TransportManager);
    $plan = $this->postJson('/api/v1/service-plans', servicePlanPayload($ready))->json('service_plan.id');

    serviceActor($role);
    $this->getJson('/api/v1/service-plans')->assertForbidden();
    $this->postJson('/api/v1/service-plans', servicePlanPayload($ready))->assertForbidden();
    $this->getJson('/api/v1/service-plans/'.$plan)->assertForbidden();
    $this->getJson('/api/v1/service-type-plans')->assertForbidden();
    $this->getJson('/api/v1/service-records')->assertForbidden();
})->with([
    StaffRole::SuperAdmin,
    StaffRole::Administrator,
    StaffRole::SeniorManager,
]);

it('asks a signed-out visitor to sign in for service routes', function () {
    $this->getJson('/api/v1/service-plans')->assertUnauthorized();
    $this->postJson('/api/v1/service-records', [])->assertUnauthorized();
});

it('cancels a type default with a reason and keeps vehicle plans', function () {
    $ready = serviceReady();
    serviceActor(StaffRole::TransportManager);
    $typePlan = $this->postJson('/api/v1/service-type-plans', [
        'vehicle_type' => $ready['type'],
        'name' => 'Full service',
        'interval_km' => 10000,
        'interval_months' => 12,
    ])->json('service_type_plan.id');

    $this->postJson('/api/v1/service-type-plans/'.$typePlan.'/cancel', ['reason' => 'Replaced'])
        ->assertOk()
        ->assertJsonPath('service_type_plan.cancelled', true);

    expect(ServiceTypePlan::query()->where('ulid', $typePlan)->exists())->toBeTrue()
        ->and(ServicePlan::query()->where('name', 'Full service')->whereNull('cancelled_at')->count())->toBe(1);
});
