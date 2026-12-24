<?php

namespace App\Modules\Imports\Actions;

use App\Modules\Vehicles\Actions\CreateVehicleDocument;
use App\Modules\Vehicles\Models\VehicleDocument;

class CreateVehicleDocumentSnapshot
{
    public function __construct(private readonly CreateVehicleDocument $createVehicleDocument) {}

    /** @return array<string, mixed> */
    public function snapshot(VehicleDocument $document): array
    {
        return [
            ...$this->createVehicleDocument->snapshot($document),
            'cancelled' => $document->cancelled_at !== null,
        ];
    }
}
