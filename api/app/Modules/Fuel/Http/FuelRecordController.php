<?php

namespace App\Modules\Fuel\Http;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Fuel\Actions\SaveFuelRecord;
use App\Modules\Fuel\Enums\FuelMethod;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelFigures;
use App\Modules\Fuel\Support\FuelLitres;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FuelRecordController
{
    public function __construct(private readonly FuelFigures $figures) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeFuel($request);

        $records = FuelRecord::query()->with(['vehicle', 'supplier'])->orderBy('fuel_date')->orderBy('id')->get();

        return response()->json([
            'fuel' => $records->map(fn (FuelRecord $record): array => $this->payload($record))->values(),
        ]);
    }

    public function show(Request $request, FuelRecord $fuel): JsonResponse
    {
        $this->authorizeFuel($request);
        $fuel->load(['vehicle', 'supplier']);

        return response()->json(['fuel' => $this->payload($fuel)]);
    }

    public function store(Request $request, SaveFuelRecord $action): JsonResponse
    {
        $this->authorizeFuel($request);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['fuel' => $this->payload($action->create($this->validated($request), $user))], 201);
    }

    public function update(Request $request, FuelRecord $fuel, SaveFuelRecord $action): JsonResponse
    {
        $this->authorizeFuel($request);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['fuel' => $this->payload($action->update($fuel, $this->validated($request), $user))]);
    }

    public function cancel(Request $request, FuelRecord $fuel, SaveFuelRecord $action): JsonResponse
    {
        $this->authorizeFuel($request);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['fuel' => $this->payload($action->cancel($fuel, $validated['reason'], $user))]);
    }

    private function authorizeFuel(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user?->can(StaffPermission::FuelManage->value) || $user?->can(StaffPermission::FuelEnter->value),
            403,
        );
    }

    /**
     * @return array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, coupon_code?: string|null, supplier?: string|null, supplier_name?: string|null}
     */
    private function validated(Request $request): array
    {
        /** @var array{date: string, vehicle: string, mileage: int, litres: mixed, cost: int, full_tank: bool, method: string, card_last_four?: string|null, coupon_code?: string|null, supplier?: string|null, supplier_name?: string|null} $validated */
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'vehicle' => ['required', 'string'],
            'mileage' => ['required', 'integer', 'min:0'],
            'litres' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'cost' => ['required', 'integer', 'min:0'],
            'full_tank' => ['required', 'boolean'],
            'method' => ['required', Rule::enum(FuelMethod::class)],
            'card_last_four' => ['nullable', 'string', 'regex:/^\d{4}$/'],
            'coupon_code' => ['nullable', 'string', 'max:255'],
            'supplier' => ['nullable', 'string'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $validated['mileage'] = (int) $validated['mileage'];
        $validated['cost'] = (int) $validated['cost'];
        $validated['full_tank'] = (bool) $validated['full_tank'];
        $validated['coupon_code'] = isset($validated['coupon_code']) ? trim((string) $validated['coupon_code']) : null;

        if ($validated['method'] === FuelMethod::Card->value && empty($validated['card_last_four'])) {
            throw ValidationException::withMessages([
                'card_last_four' => ['Enter the last four digits of the card.'],
            ]);
        }

        if ($validated['method'] !== FuelMethod::Card->value && ! empty($validated['card_last_four'])) {
            throw ValidationException::withMessages([
                'card_last_four' => ['Last four digits are kept only for a card payment.'],
            ]);
        }

        if ($validated['method'] === FuelMethod::Coupon->value && ($validated['coupon_code'] === null || $validated['coupon_code'] === '')) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Enter the coupon number or code.'],
            ]);
        }

        if ($validated['method'] !== FuelMethod::Coupon->value && ! empty($validated['coupon_code'])) {
            throw ValidationException::withMessages([
                'coupon_code' => ['A coupon number or code is kept only for a coupon payment.'],
            ]);
        }

        FuelLitres::hundredths($validated['litres']);

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(FuelRecord $record): array
    {
        $figures = $this->figures->forRecord($record);

        return [
            'id' => $record->ulid,
            'date' => $record->fuel_date->toDateString(),
            'vehicle' => [
                'id' => $record->vehicle->ulid,
                'registration_number' => $record->vehicle->registration_number,
            ],
            'mileage' => $record->mileage,
            'litres' => FuelLitres::format($record->litres_hundredths),
            'cost' => $record->cost_cents,
            'full_tank' => $record->full_tank,
            'method' => $record->method->value,
            'card_last_four' => $record->card_last_four,
            'coupon_code' => $record->coupon_code,
            'supplier' => $record->supplier === null ? null : [
                'id' => $record->supplier->ulid,
                'name' => $record->supplier->name,
            ],
            'km_per_litre' => $figures['km_per_litre'],
            'warnings' => $figures['warnings'],
            'cancelled' => $record->isCancelled(),
            'cancellation_reason' => $record->cancellation_reason,
        ];
    }
}
