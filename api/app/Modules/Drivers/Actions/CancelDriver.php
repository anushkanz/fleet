<?php

namespace App\Modules\Drivers\Actions;

use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CancelDriver
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CreateDriver $createDriver,
    ) {}

    public function handle(Driver $driver, string $reason): Driver
    {
        return DB::transaction(function () use ($driver, $reason): Driver {
            $driver = Driver::query()->whereKey($driver->id)->lockForUpdate()->firstOrFail();

            if ($driver->isCancelled()) {
                throw new ConflictHttpException('This driver is already cancelled.');
            }

            $old = $this->createDriver->snapshot($driver);
            $driver->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $this->history->handle(
                'driver',
                (string) $driver->ulid,
                'cancelled',
                $old,
                $this->createDriver->snapshot($driver),
                $reason,
            );

            return $driver;
        });
    }
}
