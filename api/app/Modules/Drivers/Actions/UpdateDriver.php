<?php

namespace App\Modules\Drivers\Actions;

use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateDriver
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CreateDriver $createDriver,
    ) {}

    /**
     * @param  array{name: string, contact_details: string, licence_number: string, licence_classes: array<int|string, string>, licence_expiry: string}  $input
     */
    public function handle(Driver $driver, array $input): Driver
    {
        return DB::transaction(function () use ($driver, $input): Driver {
            $driver = Driver::query()->whereKey($driver->id)->lockForUpdate()->firstOrFail();

            if ($driver->isCancelled()) {
                throw new ConflictHttpException('This driver is cancelled.');
            }

            $old = $this->createDriver->snapshot($driver);

            $driver->fill([
                'name' => $input['name'],
                'contact_details' => $input['contact_details'],
                'licence_number' => $input['licence_number'],
                'licence_classes' => array_values($input['licence_classes']),
                'licence_expiry' => $input['licence_expiry'],
            ])->save();

            $this->history->handle('driver', (string) $driver->ulid, 'updated', $old, $this->createDriver->snapshot($driver));

            return $driver;
        });
    }
}
