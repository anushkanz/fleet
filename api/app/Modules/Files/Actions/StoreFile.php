<?php

namespace App\Modules\Files\Actions;

use App\Models\User;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Files\Support\DetectFileType;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreFile
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(UploadedFile $upload, User $actor): StoredFile
    {
        $contents = (string) file_get_contents($upload->getRealPath() ?: $upload->getPathname());
        $size = strlen($contents);

        if ($size > DetectFileType::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => ['The file must be 20 MB or smaller.'],
            ]);
        }

        $mime = DetectFileType::mimeFromContents($contents);
        if ($mime === null) {
            throw ValidationException::withMessages([
                'file' => ['The file must be a PDF, JPG, PNG or HEIC.'],
            ]);
        }

        $ulid = (string) Str::ulid();
        $path = $ulid;
        $disk = 'files';

        return DB::transaction(function () use ($upload, $actor, $contents, $size, $mime, $ulid, $path, $disk): StoredFile {
            Storage::disk($disk)->put($path, $contents);

            $file = StoredFile::query()->create([
                'ulid' => $ulid,
                'disk' => $disk,
                'path' => $path,
                'original_name' => $upload->getClientOriginalName(),
                'mime' => $mime,
                'size' => $size,
                'uploaded_by' => $actor->id,
            ]);

            $this->history->handle('stored_file', (string) $file->ulid, 'created', null, [
                'original_name' => $file->original_name,
                'mime' => $file->mime,
                'size' => $file->size,
            ]);

            return $file;
        });
    }
}
