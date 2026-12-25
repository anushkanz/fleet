<?php

namespace App\Modules\Drivers\Actions;

use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SetDriverWorking
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CreateDriver $createDriver,
    ) {}

    public function handle(Driver $driver, bool $notWorking): Driver
    {
        return DB::transaction(function () use ($driver, $notWorking): Driver {
            $driver = Driver::query()->whereKey($driver->id)->lockForUpdate()->firstOrFail();

            if ($driver->isCancelled()) {
                throw new ConflictHttpException('This driver is cancelled.');
            }

            if ($driver->not_working === $notWorking) {
                throw new ConflictHttpException(
                    $notWorking
                        ? 'This driver is already on leave or not working.'
                        : 'This driver is already working.',
                );
            }

            $old = $this->createDriver->snapshot($driver);
            $driver->forceFill(['not_working' => $notWorking])->save();
            $this->history->handle(
                'driver',
                (string) $driver->ulid,
                $notWorking ? 'not_working' : 'working',
                $old,
                $this->createDriver->snapshot($driver),
            );

            return $driver;
        });
    }
}
