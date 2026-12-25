<?php

namespace App\Modules\Reports\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Reports\Jobs\GenerateReportExportJob;
use App\Modules\Reports\Models\ReportExport;
use App\Modules\Reports\Support\ReportFilters;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportExportController
{
    public function __construct(private readonly RecordHistory $history) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeExport($request);

        $exports = ReportExport::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'exports' => $exports->map(fn (ReportExport $export): array => $export->payload())->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeExport($request);

        $validated = $request->validate([
            'report' => ['required', 'string', Rule::in(['fleet', 'vehicles', 'vehicle', 'groups', 'drivers', 'expenses', 'fuel', 'renewals', 'use'])],
            'format' => ['required', 'string', Rule::in(['pdf', 'xlsx'])],
            'include_charts' => ['required', 'boolean'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'vehicle' => ['nullable', 'string'],
            'group' => ['nullable', 'string'],
            'driver' => ['nullable', 'string'],
        ]);

        if ($validated['report'] === 'vehicle' && ($validated['vehicle'] ?? '') === '') {
            throw ValidationException::withMessages([
                'vehicle' => 'A vehicle report needs a vehicle.',
            ]);
        }

        ReportFilters::fromInput($validated);
        if ($validated['report'] === 'vehicle') {
            Vehicle::query()->where('ulid', $validated['vehicle'])->firstOrFail();
        }

        $export = ReportExport::query()->create([
            'user_id' => $request->user()->id,
            'report' => $validated['report'],
            'format' => $validated['format'],
            'include_charts' => $request->boolean('include_charts'),
            'from_date' => $validated['from'],
            'to_date' => $validated['to'],
            'vehicle' => $validated['vehicle'] ?? null,
            'vehicle_group' => $validated['group'] ?? null,
            'driver' => $validated['driver'] ?? null,
            'status' => 'queued',
            'expires_at' => now()->addDays(30),
        ]);

        $this->history->handle('report_export', (string) $export->ulid, 'created', new: [
            'report' => $export->report,
            'format' => $export->format,
            'include_charts' => $export->include_charts,
            'from' => $export->from_date->toDateString(),
            'to' => $export->to_date->toDateString(),
        ]);

        GenerateReportExportJob::dispatch($export->id);

        return response()->json(['export' => $export->fresh()?->payload() ?? $export->payload()], 202);
    }

    public function show(Request $request, ReportExport $reportExport): JsonResponse
    {
        $this->authorizeExport($request);
        $this->owned($request, $reportExport);

        return response()->json(['export' => $reportExport->payload()]);
    }

    public function file(Request $request, ReportExport $reportExport): Response
    {
        $this->authorizeExport($request);
        $this->owned($request, $reportExport);
        abort_unless($reportExport->isReady(), 409);

        $contents = Storage::disk((string) $reportExport->disk)->get((string) $reportExport->path);
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => (string) $reportExport->mime,
            'Content-Disposition' => 'attachment; filename="'.(string) $reportExport->original_name.'"',
        ]);
    }

    private function authorizeExport(Request $request): void
    {
        abort_unless($request->user()?->can(StaffPermission::ReportsExport->value), 403);
    }

    private function owned(Request $request, ReportExport $export): void
    {
        abort_unless($export->user_id === $request->user()?->id, 404);
    }
}
