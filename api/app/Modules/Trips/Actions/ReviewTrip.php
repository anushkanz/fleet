<?php

namespace App\Modules\Trips\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Trips\Models\Trip;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReviewTrip
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly SaveTrip $saveTrip,
    ) {}

    public function handle(Trip $trip): Trip
    {
        return DB::transaction(function () use ($trip): Trip {
            $trip = Trip::query()->whereKey($trip->id)->lockForUpdate()->firstOrFail();
            $trip->load(['vehicle', 'driver', 'job', 'photo']);

            if ($trip->isCancelled()) {
                throw new ConflictHttpException('This trip is cancelled.');
            }

            if ($trip->isReviewed()) {
                throw new ConflictHttpException('This trip is already reviewed.');
            }

            $old = $this->saveTrip->snapshot($trip);
            $trip->forceFill(['reviewed_at' => now()])->save();
            $trip->load(['vehicle', 'driver', 'job', 'photo']);
            $this->history->handle('trip', (string) $trip->ulid, 'reviewed', $old, $this->saveTrip->snapshot($trip));

            return $trip;
        });
    }
}
