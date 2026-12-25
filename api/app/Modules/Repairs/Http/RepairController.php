<?php

namespace App\Modules\Repairs\Http;

use App\Modules\Expenses\Models\Invoice;
use App\Modules\Repairs\Actions\SaveRepair;
use App\Modules\Repairs\Models\Repair;
use App\Modules\Repairs\Support\RepairAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RepairController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(RepairAccess::canEnter($request->user()), 403);

        $repairs = Repair::query()
            ->with(['vehicle', 'garage', 'invoices'])
            ->orderBy('started_on')
            ->orderBy('id')
            ->get();

        return response()->json([
            'repairs' => $repairs->map(fn (Repair $repair): array => $this->payload($repair))->values(),
        ]);
    }

    public function show(Request $request, Repair $repair): JsonResponse
    {
        abort_unless(RepairAccess::canEnter($request->user()), 403);
        $repair->load(['vehicle', 'garage', 'invoices']);

        return response()->json(['repair' => $this->payload($repair)]);
    }

    public function store(Request $request, SaveRepair $action): JsonResponse
    {
        abort_unless(RepairAccess::canEnter($request->user()), 403);

        return response()->json(['repair' => $this->payload($action->create($this->validated($request)))], 201);
    }

    public function update(Request $request, Repair $repair, SaveRepair $action): JsonResponse
    {
        abort_unless(RepairAccess::canEnter($request->user()), 403);

        return response()->json(['repair' => $this->payload($action->update($repair, $this->validated($request)))]);
    }

    public function close(Request $request, Repair $repair, SaveRepair $action): JsonResponse
    {
        abort_unless(RepairAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'ended_on' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json(['repair' => $this->payload($action->close($repair, $validated['ended_on']))]);
    }

    public function cancel(Request $request, Repair $repair, SaveRepair $action): JsonResponse
    {
        abort_unless(RepairAccess::canEnter($request->user()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['repair' => $this->payload($action->cancel($repair, $validated['reason']))]);
    }

    /**
     * @return array{vehicle: string, garage: string, started_on: string, work_done: string, parts: string}
     */
    private function validated(Request $request): array
    {
        /** @var array{vehicle: string, garage: string, started_on: string, work_done: string, parts: string} $validated */
        $validated = $request->validate([
            'vehicle' => ['required', 'string'],
            'garage' => ['required', 'string'],
            'started_on' => ['required', 'date_format:Y-m-d'],
            'work_done' => ['required', 'string', 'max:255'],
            'parts' => ['required', 'string', 'max:255'],
        ]);

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(Repair $repair): array
    {
        return [
            'id' => $repair->ulid,
            'vehicle' => [
                'id' => $repair->vehicle->ulid,
                'registration_number' => $repair->vehicle->registration_number,
                'status' => $repair->vehicle->status->value,
            ],
            'garage' => [
                'id' => $repair->garage->ulid,
                'name' => $repair->garage->name,
            ],
            'started_on' => $repair->started_on->toDateString(),
            'ended_on' => $repair->ended_on?->toDateString(),
            'work_done' => $repair->work_done,
            'parts' => $repair->parts,
            'open' => $repair->isOpen(),
            'closed' => $repair->isClosed(),
            'cancelled' => $repair->isCancelled(),
            'cancellation_reason' => $repair->cancellation_reason,
            'invoices' => $repair->invoices
                ->map(fn (Invoice $invoice): array => [
                    'id' => $invoice->ulid,
                    'number' => $invoice->invoice_number,
                    'cancelled' => $invoice->isCancelled(),
                ])->values(),
        ];
    }
}
