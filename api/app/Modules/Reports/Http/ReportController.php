<?php

namespace App\Modules\Reports\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Reports\Support\ControlReports;
use App\Modules\Reports\Support\ReportFigures;
use App\Modules\Reports\Support\ReportFilters;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController
{
    public function __construct(
        private readonly ReportFigures $figures,
        private readonly ControlReports $control,
    ) {}

    public function lookups(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json($this->figures->lookups());
    }

    public function fleet(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->figures->fleet($this->filters($request))]);
    }

    public function vehicles(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->figures->vehicles($this->filters($request))]);
    }

    public function vehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->figures->vehicle($this->filters($request), $vehicle)]);
    }

    public function groups(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->figures->groups($this->filters($request))]);
    }

    public function drivers(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->figures->drivers($this->filters($request))]);
    }

    public function expenses(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->figures->expenses($this->filters($request))]);
    }

    public function fuel(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->control->fuel($this->filters($request))]);
    }

    public function renewals(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->control->renewals($this->filters($request))]);
    }

    public function use(Request $request): JsonResponse
    {
        $this->authorizeReports($request);

        return response()->json(['report' => $this->control->use($this->filters($request))]);
    }

    private function authorizeReports(Request $request): void
    {
        abort_unless($request->user()?->can(StaffPermission::ReportsView->value), 403);
    }

    private function filters(Request $request): ReportFilters
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'vehicle' => ['nullable', 'string'],
            'group' => ['nullable', 'string'],
            'driver' => ['nullable', 'string'],
        ]);

        return ReportFilters::fromInput($validated);
    }
}
