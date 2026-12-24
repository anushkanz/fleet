<?php

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Files\Support\DetectFileType;
use App\Modules\History\Models\HistoryEntry;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

afterEach(function () {
    foreach (StoredFile::query()->get() as $file) {
        Storage::disk($file->disk)->delete($file->path);
    }
});

function filesActor(StaffRole $role): User
{
    $user = User::factory()->withRole($role)->create();
    Sanctum::actingAs($user);

    return $user;
}

function sampleUpload(string $kind): UploadedFile
{
    return match ($kind) {
        'pdf' => UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n"),
        'jpeg' => UploadedFile::fake()->createWithContent('photo.jpg', "\xFF\xD8\xFF\xE0".str_repeat("\0", 16)."\xFF\xD9"),
        'png' => UploadedFile::fake()->createWithContent('photo.png', (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true)),
        'heic' => UploadedFile::fake()->createWithContent('photo.heic', pack('N', 24).'ftypheic'.str_repeat("\0", 12)),
        default => throw new InvalidArgumentException($kind),
    };
}

it('lets a role that handles documents, invoices or expenses upload each allowed type', function (StaffRole $role, string $kind, string $mime) {
    filesActor($role);

    $this->post('/api/v1/files', ['file' => sampleUpload($kind)], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('file.mime', $mime);

    $id = StoredFile::query()->value('ulid');
    expect($id)->not->toBeNull()
        ->and(HistoryEntry::query()->where('record_type', 'stored_file')->where('record_id', $id)->exists())->toBeTrue();
})->with([
    StaffRole::TransportManager,
    StaffRole::Clerk,
])->with([
    ['pdf', 'application/pdf'],
    ['jpeg', 'image/jpeg'],
    ['png', 'image/png'],
    ['heic', 'image/heic'],
]);

it('lets a transport manager and a clerk open a file they can handle', function (StaffRole $role) {
    filesActor($role);
    $id = $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->json('file.id');

    $this->getJson('/api/v1/files/'.$id)->assertOk();
    $this->postJson('/api/v1/files/'.$id.'/link')->assertOk();
})->with([StaffRole::TransportManager, StaffRole::Clerk]);

it('lets a senior manager open a file and create a short-lived link, and stops them uploading', function () {
    filesActor(StaffRole::Clerk);
    $created = $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->assertCreated();
    $id = $created->json('file.id');

    filesActor(StaffRole::SeniorManager);
    $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->assertForbidden();
    $this->getJson('/api/v1/files/'.$id)->assertOk()->assertJsonPath('file.id', $id);

    $url = $this->postJson('/api/v1/files/'.$id.'/link')
        ->assertOk()
        ->json('link.url');

    expect($url)->toBeString();
    $this->get($url)->assertOk();
});

it('stops a super admin and an administrator from uploading or opening files', function (StaffRole $role) {
    filesActor(StaffRole::Clerk);
    $id = $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->json('file.id');

    filesActor($role);
    $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->assertForbidden();
    $this->getJson('/api/v1/files/'.$id)->assertForbidden();
    $this->postJson('/api/v1/files/'.$id.'/link')->assertForbidden();
})->with([StaffRole::SuperAdmin, StaffRole::Administrator]);

it('checks the file by content, not by name', function () {
    filesActor(StaffRole::Clerk);

    $this->post('/api/v1/files', [
        'file' => UploadedFile::fake()->createWithContent('invoice.pdf', 'not a pdf'),
    ], ['Accept' => 'application/json'])->assertUnprocessable();
});

it('rejects a file larger than 20 MB', function () {
    filesActor(StaffRole::TransportManager);

    $tooBig = UploadedFile::fake()->createWithContent('big.pdf', '%PDF-1.4'.str_repeat('a', DetectFileType::MAX_BYTES));

    $this->post('/api/v1/files', ['file' => $tooBig], ['Accept' => 'application/json'])->assertUnprocessable();
});

it('does not delete a stored file', function () {
    filesActor(StaffRole::Clerk);
    $id = $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->json('file.id');

    $this->deleteJson('/api/v1/files/'.$id)->assertStatus(405);
    expect(StoredFile::query()->where('ulid', $id)->exists())->toBeTrue();
});

it('requires a signed-in user for files', function () {
    $this->post('/api/v1/files', ['file' => sampleUpload('pdf')], ['Accept' => 'application/json'])->assertUnauthorized();
    $this->getJson('/api/v1/files/01JFILE0000000000000000000')->assertUnauthorized();
    $this->postJson('/api/v1/files/01JFILE0000000000000000000/link')->assertUnauthorized();
});

it('stores files on the local files disk in tests', function () {
    expect(config('filesystems.disks.files.driver'))->toBe('local');
});
