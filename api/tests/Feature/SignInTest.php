<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Access\Models\SignInEvent;
use App\Modules\Access\Notifications\PasswordLinkNotification;
use App\Modules\Access\Services\TwoFactorService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function staff(StaffRole $role, array $attributes = []): User
{
    return User::factory()->withRole($role)->create($attributes);
}

it('lets a clerk and a transport manager sign in with email and password', function (StaffRole $role) {
    $user = staff($role, ['email' => $role->value.'@example.test']);

    $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('status', 'authenticated')
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonMissingPath('user.password');

    expect(PersonalAccessToken::query()->count())->toBe(1)
        ->and(SignInEvent::query()->where('event', 'signed_in')->where('email', $user->email)->exists())->toBeTrue();
})->with([StaffRole::Clerk, StaffRole::TransportManager]);

it('requires two-step setup on first sign-in for roles that need it', function (StaffRole $role) {
    $user = staff($role);

    $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('status', 'two_factor_setup_required')
        ->assertJsonStructure(['setup_token', 'secret', 'otpauth_url'])
        ->assertJsonMissingPath('token');

    expect(PersonalAccessToken::query()->count())->toBe(0);
})->with([StaffRole::SuperAdmin, StaffRole::Administrator, StaffRole::SeniorManager]);

it('completes two-step setup and later requires a challenge', function () {
    $user = staff(StaffRole::SuperAdmin);
    $twoFactor = app(TwoFactorService::class);

    $setup = $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    $this->postJson('/api/v1/two-step/setup', [
        'setup_token' => $setup->json('setup_token'),
        'code' => $twoFactor->currentOtp($setup->json('secret')),
    ])->assertOk()
        ->assertJsonPath('status', 'authenticated')
        ->assertJsonStructure(['token']);

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $login = $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('status', 'two_factor_required')
        ->assertJsonMissingPath('token');

    $this->postJson('/api/v1/two-step', [
        'challenge_token' => $login->json('challenge_token'),
        'code' => $twoFactor->currentOtp($user->fresh()->two_factor_secret),
    ])->assertOk()
        ->assertJsonPath('status', 'authenticated');
});

it('records a failed sign-in and rejects a wrong password', function () {
    $user = staff(StaffRole::Clerk);

    $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'validation_failed');

    expect(SignInEvent::query()->where('event', 'failed_sign_in')->where('email', $user->email)->exists())->toBeTrue()
        ->and(PersonalAccessToken::query()->count())->toBe(0);
});

it('does not let a deactivated user sign in', function (StaffRole $role) {
    $user = staff($role, ['deactivated_at' => now()]);

    $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertUnprocessable();

    expect(PersonalAccessToken::query()->count())->toBe(0);
})->with(StaffRole::cases());

it('records sign-out and rejects the token afterwards', function () {
    $user = staff(StaffRole::Clerk);

    $token = $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('token');

    $this->withToken($token)->postJson('/api/v1/sign-out')->assertOk();

    expect(PersonalAccessToken::query()->count())->toBe(0)
        ->and(SignInEvent::query()->where('event', 'signed_out')->where('email', $user->email)->exists())->toBeTrue();

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->postJson('/api/v1/sign-out')->assertUnauthorized();
});

it('rate limits sign-in', function () {
    $last = null;

    for ($i = 0; $i < 8; $i++) {
        $last = $this->postJson('/api/v1/sign-in', [
            'email' => 'throttle@example.test',
            'password' => 'wrong',
        ]);

        if ($last->status() === 429) {
            break;
        }
    }

    expect($last)->not->toBeNull();
    $last->assertStatus(429)->assertJsonPath('code', 'too_many_requests');
});

it('has no sign-up route and no Google sign-in', function () {
    $this->postJson('/api/v1/sign-up', ['email' => 'new@example.test', 'password' => 'password'])->assertNotFound();
    $this->postJson('/api/v1/register', ['email' => 'new@example.test', 'password' => 'password'])->assertNotFound();
    $this->getJson('/api/v1/auth/google')->assertNotFound();
    $this->postJson('/api/v1/auth/google', [])->assertNotFound();
});

it('emails a forgot-password link that works once and expires', function () {
    Notification::fake();
    $user = staff(StaffRole::Clerk, ['email' => 'clerk.reset@example.test']);

    $this->postJson('/api/v1/forgot-password', ['email' => $user->email])
        ->assertOk();

    Notification::assertSentTo($user, PasswordLinkNotification::class, function (PasswordLinkNotification $notification) use ($user) {
        expect($notification->url($user))->toStartWith(rtrim((string) config('app.staff_url'), '/').'/set-password?');

        $this->postJson('/api/v1/set-password', [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertOk();

        $this->postJson('/api/v1/set-password', [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertUnprocessable();

        return true;
    });

    $this->postJson('/api/v1/sign-in', [
        'email' => $user->email,
        'password' => 'new-password-1',
    ])->assertOk()->assertJsonPath('status', 'authenticated');
});

it('does not send a forgot-password email for an unknown or deactivated account', function () {
    Notification::fake();
    $user = staff(StaffRole::Clerk, ['deactivated_at' => now()]);

    $this->postJson('/api/v1/forgot-password', ['email' => 'nobody@example.test'])->assertOk();
    $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertOk();

    Notification::assertNothingSent();
});

it('rejects an expired password link', function () {
    $user = staff(StaffRole::Clerk);
    $token = Password::broker()->createToken($user);

    $this->travel(61)->minutes();

    $this->postJson('/api/v1/set-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'new-password-1',
        'password_confirmation' => 'new-password-1',
    ])->assertUnprocessable();
});
