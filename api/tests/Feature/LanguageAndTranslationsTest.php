<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Access\Notifications\PasswordLinkNotification;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Translations\Models\TranslationOverride;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function languageActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

it('defaults a new user to English and lets every role change language', function (StaffRole $role) {
    $user = languageActor($role);

    expect($user->language)->toBe('en');

    $this->putJson('/api/v1/language', ['language' => 'si'])
        ->assertOk()
        ->assertJsonPath('user.language', 'si');

    expect($user->fresh()->language)->toBe('si')
        ->and(HistoryEntry::query()->where('record_type', 'user')->where('action', 'language_changed')->exists())->toBeTrue();
})->with(StaffRole::cases());

it('returns the catalogue in the user language and lets every role change a translation', function (StaffRole $role) {
    $user = languageActor($role);
    $this->putJson('/api/v1/language', ['language' => 'ta'])->assertOk();

    $this->getJson('/api/v1/translations')
        ->assertOk()
        ->assertJsonPath('language', 'ta')
        ->assertJsonPath('strings', fn (mixed $strings): bool => is_array($strings) && ($strings['email.password.action'] ?? null) === 'கடவுச்சொல்லை அமை');

    $this->getJson('/api/v1/translations/review')
        ->assertOk()
        ->assertJsonPath('strings', fn (mixed $strings): bool => is_array($strings) && ($strings['email.password.action']['en'] ?? null) === 'Set password');

    $this->putJson('/api/v1/translations', [
        'locale' => 'ta',
        'key' => 'email.password.action',
        'value' => 'கடவுச்சொல் அமைக்க',
    ])->assertOk()
        ->assertJsonPath('override.value', 'கடவுச்சொல் அமைக்க');

    $this->getJson('/api/v1/translations')
        ->assertOk()
        ->assertJsonPath('strings', fn (mixed $strings): bool => is_array($strings) && ($strings['email.password.action'] ?? null) === 'கடவுச்சொல் அமைக்க');

    expect(TranslationOverride::query()->count())->toBe(1)
        ->and($user->fresh()->language)->toBe('ta');
})->with(StaffRole::cases());

it('sends a password email in the user language', function () {
    Notification::fake();
    $user = User::factory()->withRole(StaffRole::Clerk)->create(['language' => 'si', 'email' => 'si.clerk@example.test']);

    $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertOk();

    Notification::assertSentTo($user, PasswordLinkNotification::class, function (PasswordLinkNotification $notification) use ($user): bool {
        $mail = $notification->toMail($user);

        return $mail->subject === 'ඔබේ Fleet මුරපදය සකසන්න';
    });
});

it('asks a signed-out visitor to sign in for language and translations', function () {
    $this->putJson('/api/v1/language', ['language' => 'si'])->assertUnauthorized();
    $this->getJson('/api/v1/translations')->assertUnauthorized();
    $this->getJson('/api/v1/translations/review')->assertUnauthorized();
    $this->putJson('/api/v1/translations', [
        'locale' => 'si',
        'key' => 'email.password.action',
        'value' => 'මුරපදය',
    ])->assertUnauthorized();
});

it('refuses an unknown language and an English translation change', function () {
    languageActor(StaffRole::Clerk);

    $this->putJson('/api/v1/language', ['language' => 'fr'])->assertUnprocessable();
    $this->putJson('/api/v1/translations', [
        'locale' => 'en',
        'key' => 'email.password.action',
        'value' => 'Set password',
    ])->assertUnprocessable();
});

it('keeps a long English source string as a translation key', function () {
    languageActor(StaffRole::Clerk);
    $key = str_repeat('A', 300);

    $this->putJson('/api/v1/translations', [
        'locale' => 'si',
        'key' => $key,
        'value' => 'දිගු පෙළ',
    ])->assertOk()
        ->assertJsonPath('override.key', $key);
});
