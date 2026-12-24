<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

it('reports healthy when the database, Redis and the scheduler answer', function () {
    Redis::shouldReceive('connection->command')->once()->andReturn('PONG');
    $this->artisan('fleet:scheduler-heartbeat')->assertSuccessful();

    $this->getJson('/api/v1/health')->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'redis' => 'ok', 'scheduler' => 'ok']]);
});

it('reports which part is down without saying why', function () {
    Redis::shouldReceive('connection->command')->andThrow(new RuntimeException('secret-host refused'));
    $this->artisan('fleet:scheduler-heartbeat')->assertSuccessful();

    $response = $this->getJson('/api/v1/health')->assertStatus(503)->assertJsonPath('checks.redis', 'failed');

    expect($response->getContent())->not->toContain('secret-host');
});

it('hides every response from search engines, errors included', function (string $path) {
    $this->get($path)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertHeader('X-Frame-Options', 'DENY');
})->with(['/api/v1/health', '/api/v1/missing', '/', '/robots.txt']);

it('puts a request id on every response and in the log context', function () {
    $id = $this->getJson('/api/v1/missing')->headers->get('X-Request-Id');

    expect(Str::isUlid($id))->toBeTrue()->and(Context::get('request_id'))->toBe($id);
});

it('keeps a well formed request id and replaces anything else', function () {
    $id = (string) Str::uuid();

    $this->getJson('/api/v1/missing', ['X-Request-Id' => $id])->assertHeader('X-Request-Id', $id);
    $given = $this->getJson('/api/v1/missing', ['X-Request-Id' => "x\nfake log line"])->headers->get('X-Request-Id');
    expect(Str::isUlid($given))->toBeTrue();
});

it('uses one error shape', function (Closure $route, int $status, string $code) {
    Route::post('api/v1/test-route', $route)->middleware('api');

    $this->post('/api/v1/test-route')->assertStatus($status)
        ->assertJsonStructure(['message', 'code', 'errors'])->assertJsonPath('code', $code);
})->with([
    'validation' => [fn (Request $r) => $r->validate(['name' => 'required']), 422, 'validation_failed'],
    'not found' => [fn () => abort(404), 404, 'not_found'],
    'forbidden' => [fn () => abort(403), 403, 'forbidden'],
    'conflict' => [fn () => abort(409, 'Already booked.'), 409, 'conflict'],
    'crash' => [fn () => throw new RuntimeException('boom'), 500, 'server_error'],
]);

it('does not show the reason for a crash outside debug mode', function () {
    config(['app.debug' => false]);
    Route::get('api/v1/crash', fn () => throw new RuntimeException('password=hunter2'));

    expect($this->getJson('/api/v1/crash')->assertStatus(500)->getContent())->not->toContain('hunter2');
});
