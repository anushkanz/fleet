<?php

namespace App\Modules\Services\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Services\Models\ServiceRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveServiceRecord
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly SaveServicePlan $plans,
    ) {}

    /**
     * @param  array{plan: string, serviced_on: string, mileage: int, work_done: string}  $input
     */
    public function create(array $input): ServiceRecord
    {
        return DB::transaction(function () use ($input): ServiceRecord {
            $plan = $this->plan($input['plan']);
            $plan = ServicePlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $plan->load(['vehicle', 'typePlan']);
            $this->assertPlanOpen($plan);
            $this->assertMileage($plan, $input['mileage']);

            $record = ServiceRecord::query()->create([
                'vehicle_id' => $plan->vehicle_id,
                'service_plan_id' => $plan->id,
                'serviced_on' => $input['serviced_on'],
                'mileage' => $input['mileage'],
                'work_done' => $input['work_done'],
            ]);
            $this->plans->refreshFromRecords($plan);
            $record->load(['vehicle', 'plan']);
            $this->history->handle('service_record', (string) $record->ulid, 'created', null, $this->snapshot($record));

            return $record;
        });
    }

    /**
     * @param  array{plan: string, serviced_on: string, mileage: int, work_done: string}  $input
     */
    public function update(ServiceRecord $record, array $input): ServiceRecord
    {
        return DB::transaction(function () use ($record, $input): ServiceRecord {
            $record = ServiceRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->load(['vehicle', 'plan']);
            $this->assertEditable($record);

            $plan = $this->plan($input['plan']);
            if ($plan->id !== $record->service_plan_id) {
                throw ValidationException::withMessages([
                    'plan' => ['A service record stays on the plan it was saved for.'],
                ]);
            }
            $this->assertPlanOpen($plan);
            $this->assertMileage($plan, $input['mileage']);

            $old = $this->snapshot($record);
            $record->fill([
                'serviced_on' => $input['serviced_on'],
                'mileage' => $input['mileage'],
                'work_done' => $input['work_done'],
            ])->save();
            $this->plans->refreshFromRecords($plan);
            $record->load(['vehicle', 'plan']);
            $this->history->handle('service_record', (string) $record->ulid, 'updated', $old, $this->snapshot($record));

            return $record;
        });
    }

    public function cancel(ServiceRecord $record, string $reason): ServiceRecord
    {
        return DB::transaction(function () use ($record, $reason): ServiceRecord {
            $record = ServiceRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $record->load(['vehicle', 'plan']);

            if ($record->isCancelled()) {
                throw new ConflictHttpException('This service record is already cancelled.');
            }

            $old = $this->snapshot($record);
            $record->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $this->plans->refreshFromRecords($record->plan);
            $record->load(['vehicle', 'plan']);
            $this->history->handle('service_record', (string) $record->ulid, 'cancelled', $old, $this->snapshot($record), $reason);

            return $record;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(ServiceRecord $record): array
    {
        return [
            'vehicle' => $record->vehicle->ulid,
            'plan' => $record->plan->ulid,
            'serviced_on' => $record->serviced_on->toDateString(),
            'mileage' => $record->mileage,
            'work_done' => $record->work_done,
            'cancelled' => $record->isCancelled(),
        ];
    }

    private function plan(string $ulid): ServicePlan
    {
        $plan = ServicePlan::query()->where('ulid', $ulid)->first();
        if (! $plan instanceof ServicePlan) {
            throw ValidationException::withMessages([
                'plan' => ['Choose a service plan.'],
            ]);
        }

        return $plan;
    }

    private function assertEditable(ServiceRecord $record): void
    {
        if ($record->isCancelled()) {
            throw new ConflictHttpException('This service record is cancelled.');
        }
    }

    private function assertPlanOpen(ServicePlan $plan): void
    {
        if ($plan->isCancelled()) {
            throw new ConflictHttpException('This service plan is cancelled.');
        }
        if ($plan->vehicle->isCancelled()) {
            throw new ConflictHttpException('This vehicle is cancelled.');
        }
    }

    private function assertMileage(ServicePlan $plan, int $mileage): void
    {
        if ($mileage > $plan->vehicle->current_mileage) {
            throw ValidationException::withMessages([
                'mileage' => ['The service mileage cannot be higher than the vehicle current mileage.'],
            ]);
        }
    }
}
