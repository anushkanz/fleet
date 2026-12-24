<?php

namespace App\Modules\Files\Http;

use App\Models\User;
use App\Modules\Files\Actions\CreateFileLink;
use App\Modules\Files\Actions\StoreFile;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Files\Support\DetectFileType;
use App\Modules\Files\Support\FileAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class FileController
{
    public function store(Request $request, StoreFile $action): JsonResponse
    {
        abort_unless(FileAccess::canUpload($this->actor($request)), 403);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.(DetectFileType::MAX_BYTES / 1024)],
        ]);

        /** @var UploadedFile $upload */
        $upload = $validated['file'];
        $actor = $this->actor($request);
        abort_unless($actor instanceof User, 401);

        return response()->json(['file' => $this->payload($action->handle($upload, $actor))], 201);
    }

    public function show(Request $request, StoredFile $file): JsonResponse
    {
        abort_unless(FileAccess::canOpen($this->actor($request)), 403);

        return response()->json(['file' => $this->payload($file)]);
    }

    public function link(Request $request, StoredFile $file, CreateFileLink $action): JsonResponse
    {
        abort_unless(FileAccess::canOpen($this->actor($request)), 403);

        return response()->json(['link' => $action->handle($file)]);
    }

    private function actor(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }

    /** @return array<string, mixed> */
    private function payload(StoredFile $file): array
    {
        return [
            'id' => $file->ulid,
            'original_name' => $file->original_name,
            'mime' => $file->mime,
            'size' => $file->size,
        ];
    }
}
