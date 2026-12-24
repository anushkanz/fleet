<?php

namespace App\Modules\Vehicles\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RenewVehicleDocument
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CreateVehicleDocument $createVehicleDocument,
    ) {}

    /**
     * @param  array{number: string, starts_on: string, expires_on: string, file: string}  $input
     */
    public function handle(Vehicle $vehicle, VehicleDocument $document, array $input): VehicleDocument
    {
        return DB::transaction(function () use ($vehicle, $document, $input): VehicleDocument {
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $document = VehicleDocument::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            $document->load('file');

            if ($document->vehicle_id !== $vehicle->id) {
                throw new NotFoundHttpException;
            }

            if ($vehicle->isCancelled()) {
                throw new ConflictHttpException('This vehicle is cancelled.');
            }

            if (! $document->current) {
                throw new ConflictHttpException('Only the current document can be renewed.');
            }

            $this->createVehicleDocument->assertDates($input['starts_on'], $input['expires_on']);
            $file = $this->createVehicleDocument->file($input['file']);
            $old = $this->createVehicleDocument->snapshot($document);

            $document->forceFill(['current' => false])->save();

            $renewed = VehicleDocument::query()->create([
                'vehicle_id' => $vehicle->id,
                'type' => $document->type,
                'number' => $input['number'],
                'starts_on' => $input['starts_on'],
                'expires_on' => $input['expires_on'],
                'stored_file_id' => $file->id,
                'current' => true,
            ]);

            $renewed->load('file');
            $document->load('file');

            $this->history->handle(
                'vehicle_document',
                (string) $document->ulid,
                'renewed',
                $old,
                $this->createVehicleDocument->snapshot($document),
            );
            $this->history->handle(
                'vehicle_document',
                (string) $renewed->ulid,
                'created',
                null,
                $this->createVehicleDocument->snapshot($renewed),
            );

            return $renewed;
        });
    }
}
