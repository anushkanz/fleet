<?php

namespace App\Modules\Files\Actions;

use App\Modules\Files\Models\StoredFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CreateFileLink
{
    public const MINUTES = 5;

    /** @return array{url: string, expires_at: string} */
    public function handle(StoredFile $file): array
    {
        $expires = Carbon::now()->addMinutes(self::MINUTES);

        return [
            'url' => Storage::disk($file->disk)->temporaryUrl($file->path, $expires),
            'expires_at' => $expires->utc()->toIso8601String(),
        ];
    }
}
