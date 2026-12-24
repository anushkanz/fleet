<?php

namespace App\Modules\Imports\Http;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Imports\Actions\SaveImport;
use App\Modules\Imports\Actions\UndoImport;
use App\Modules\Imports\Enums\ImportKind;
use App\Modules\Imports\Models\SpreadsheetImport;
use App\Modules\Imports\Support\ImportPreview;
use App\Modules\Imports\Support\Spreadsheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ImportController
{
    public function index(Request $request, UndoImport $undo): JsonResponse
    {
        $actor = $this->actor($request);
        abort_unless($this->canAnyImport($actor), 403);

        $imports = SpreadsheetImport::query()
            ->with('records')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (SpreadsheetImport $import): bool => $actor->can($import->kind->permission()->value))
            ->values();

        return response()->json([
            'imports' => $imports->map(fn (SpreadsheetImport $import): array => $this->payload($import, $undo))->values(),
        ]);
    }

    public function template(Request $request, string $kind): Response
    {
        $importKind = $this->kind($kind);
        abort_unless($request->user()?->can($importKind->permission()->value), 403);

        $format = $request->validate([
            'format' => ['sometimes', Rule::in(['csv', 'xlsx'])],
        ])['format'] ?? 'csv';

        $headers = $importKind->headers();
        if ($format === 'xlsx') {
            return response(Spreadsheet::xlsx($headers), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$importKind->value.'.xlsx"',
            ]);
        }

        return response(Spreadsheet::csv($headers), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$importKind->value.'.csv"',
        ]);
    }

    public function preview(Request $request, string $kind, ImportPreview $preview): JsonResponse
    {
        $importKind = $this->kind($kind);
        $actor = $this->actor($request);
        abort_unless($actor->can($importKind->permission()->value), 403);

        return response()->json($preview->handle($importKind, $this->file($request), $actor));
    }

    public function store(Request $request, string $kind, SaveImport $action, UndoImport $undo): JsonResponse
    {
        $importKind = $this->kind($kind);
        $actor = $this->actor($request);
        abort_unless($actor->can($importKind->permission()->value), 403);

        $import = $action->handle($importKind, $this->file($request), $actor);

        return response()->json(['import' => $this->payload($import, $undo)], 201);
    }

    public function undo(Request $request, SpreadsheetImport $import, UndoImport $action): JsonResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->can($import->kind->permission()->value), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['import' => $this->payload($action->handle($import, $validated['reason']), $action)]);
    }

    private function kind(string $kind): ImportKind
    {
        $importKind = ImportKind::tryFrom($kind);
        if (! $importKind instanceof ImportKind) {
            throw new NotFoundHttpException;
        }

        return $importKind;
    }

    private function file(Request $request): UploadedFile
    {
        $validated = $request->validate([
            'file' => ['required', 'file'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];

        return $file;
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function canAnyImport(User $user): bool
    {
        return $user->can(StaffPermission::VehiclesManage->value)
            || $user->can(StaffPermission::DriversManage->value)
            || $user->can(StaffPermission::DocumentsManage->value);
    }

    /** @return array<string, mixed> */
    private function payload(SpreadsheetImport $import, UndoImport $undo): array
    {
        return [
            'id' => $import->ulid,
            'kind' => $import->kind->value,
            'rows' => $import->records->count(),
            'undone' => $import->isUndone(),
            'undo_reason' => $import->undo_reason,
            'can_undo' => ! $undo->used($import),
        ];
    }
}
