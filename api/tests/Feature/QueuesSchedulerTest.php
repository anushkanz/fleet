<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Operations\Support\SchedulerHeartbeat;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Laravel\Horizon\Horizon;
use Laravel\Sanctum\Sanctum;
use Tests\Support\AlwaysFailingJob;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function operationsActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function recordFailedJob(): string
{
    config(['queue.default' => 'database']);
    AlwaysFailingJob::dispatch();
    test()->artisan('queue:work', ['--once' => true, '--tries' => 1]);

    $uuid = DB::table('failed_jobs')->value('uuid');

    expect($uuid)->toBeString();

    return $uuid;
}

it('runs the queues through Horizon on Redis', function () {
    expect(config('horizon.defaults.supervisor-1.connection'))->toBe('redis')
        ->and(config('queue.connections.redis.driver'))->toBe('redis')
        ->and(class_exists(Horizon::class))->toBeTrue()
        ->and(array_key_exists('horizon', Artisan::all()))->toBeTrue();
});

it('keeps the Horizon dashboard closed', function () {
    $this->get('/horizon')->assertForbidden();
});

it('records a scheduler heartbeat that the health check can see', function () {
    Redis::shouldReceive('connection->command')->andReturn('PONG');

    $this->getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertJsonPath('checks.scheduler', 'failed');

    $this->artisan('fleet:scheduler-heartbeat')->assertSuccessful();

    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('checks.scheduler', 'ok');
});

it('fails the health check when the scheduler heartbeat is stale', function () {
    Redis::shouldReceive('connection->command')->andReturn('PONG');
    Cache::put(SchedulerHeartbeat::KEY, now()->subMinutes(10)->getTimestamp());

    $this->getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertJsonPath('checks.scheduler', 'failed')
        ->assertJsonPath('status', 'failed');
});

it('lets a super admin and an administrator list and retry failed jobs', function (StaffRole $role) {
    operationsActor($role);
    $uuid = recordFailedJob();

    $this->getJson('/api/v1/failed-jobs')
        ->assertOk()
        ->assertJsonPath('failed_jobs.0.id', $uuid)
        ->assertJsonPath('failed_jobs.0.queue', 'default')
        ->assertJsonPath('failed_jobs.0.exception', fn (string $exception): bool => str_contains($exception, 'always fails'));

    $this->postJson('/api/v1/failed-jobs/'.$uuid.'/retry')
        ->assertOk()
        ->assertJsonPath('retried', true);

    expect(DB::table('failed_jobs')->where('uuid', $uuid)->exists())->toBeFalse()
        ->and(DB::table('jobs')->count())->toBe(1);
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('stops roles without user management from listing or retrying failed jobs', function (StaffRole $role) {
    operationsActor($role);
    $uuid = recordFailedJob();

    $this->getJson('/api/v1/failed-jobs')->assertForbidden();
    $this->postJson('/api/v1/failed-jobs/'.$uuid.'/retry')->assertForbidden();

    expect(DB::table('failed_jobs')->where('uuid', $uuid)->exists())->toBeTrue();
})->with([StaffRole::TransportManager, StaffRole::Clerk, StaffRole::SeniorManager]);

it('requires a signed-in user for the failed job list', function () {
    $this->getJson('/api/v1/failed-jobs')->assertUnauthorized();
    $this->postJson('/api/v1/failed-jobs/'.fake()->uuid().'/retry')->assertUnauthorized();
});

it('returns not found when retrying a failed job that is gone', function () {
    operationsActor(StaffRole::Administrator);

    $this->postJson('/api/v1/failed-jobs/'.fake()->uuid().'/retry')->assertNotFound();
});
