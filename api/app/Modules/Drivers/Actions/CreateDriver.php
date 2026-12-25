<?php

namespace App\Modules\Drivers\Actions;

use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;

class CreateDriver
{
    public function __construct(private readonly RecordHistory $history) {}

    /**
     * @param  array{name: string, contact_details: string, licence_number: string, licence_classes: array<int|string, string>, licence_expiry: string}  $input
     */
    public function handle(array $input): Driver
    {
        return DB::transaction(function () use ($input): Driver {
            $driver = Driver::query()->create([
                'name' => $input['name'],
                'contact_details' => $input['contact_details'],
                'licence_number' => $input['licence_number'],
                'licence_classes' => array_values($input['licence_classes']),
                'licence_expiry' => $input['licence_expiry'],
                'not_working' => false,
            ]);

            $this->history->handle('driver', (string) $driver->ulid, 'created', null, $this->snapshot($driver));

            return $driver;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(Driver $driver): array
    {
        return [
            'name' => $driver->name,
            'contact_details' => $driver->contact_details,
            'licence_number' => $driver->licence_number,
            'licence_classes' => $driver->licence_classes,
            'licence_expiry' => $driver->licence_expiry->toDateString(),
            'not_working' => $driver->not_working,
            'cancelled' => $driver->isCancelled(),
        ];
    }
}
