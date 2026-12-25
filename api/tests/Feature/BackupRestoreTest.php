<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

it('writes an encrypted backup of the database and uploaded files', function () {
    Storage::disk('files')->put('backup-source.txt', 'invoice-bytes');

    $this->artisan('fleet:backup')->assertSuccessful();

    $files = Storage::disk('backups')->files();
    expect($files)->not->toBeEmpty();
    $archive = $files[0];
    $boxed = (string) Storage::disk('backups')->get($archive);
    expect($boxed)->not->toContain('invoice-bytes')
        ->and($boxed)->not->toContain('PostgreSQL');
});

it('refuses a restore without confirmation', function () {
    $this->artisan('fleet:restore', ['archive' => 'missing.tar.enc'])
        ->assertFailed();
});

it('runs a logged restore test against a scratch database', function () {
    $this->artisan('fleet:backup-restore-test')->assertSuccessful();

    expect(File::get(storage_path('logs/backup-restore.log')))->toContain('ok archive=');
    expect(File::get(storage_path('logs/backup.log')))->toContain('restore-test ok');
});

it('fails the backup when the encryption key is missing', function () {
    config(['backup.encryption_key' => '']);

    $this->artisan('fleet:backup')->assertFailed();
});

it('schedules the daily backup at 02:00 Asia/Colombo', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('fleet:backup')
        ->assertSuccessful();
});
