<?php

namespace App\Modules\Vehicles\Actions;

use App\Modules\Files\Models\StoredFile;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Vehicles\Enums\VehicleDocumentType;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CreateVehicleDocument
{
    public function __construct(private readonly RecordHistory $history) {}

    /**
     * @param  array{type: string, number: string, starts_on: string, expires_on: string, file: string}  $input
     */
    public function handle(Vehicle $vehicle, array $input): VehicleDocument
    {
        return DB::transaction(function () use ($vehicle, $input): VehicleDocument {
            $vehicle = Vehicle::query()->whereKey($vehicle->id)->lockForUpdate()->firstOrFail();

            if ($vehicle->isCancelled()) {
                throw new ConflictHttpException('This vehicle is cancelled.');
            }

            $type = VehicleDocumentType::from($input['type']);
            $this->assertDates($input['starts_on'], $input['expires_on']);
            $file = $this->file($input['file']);

            $exists = VehicleDocument::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('type', $type)
                ->where('current', true)
                ->exists();

            if ($exists) {
                throw new ConflictHttpException('Renew this document instead.');
            }

            $document = VehicleDocument::query()->create([
                'vehicle_id' => $vehicle->id,
                'type' => $type,
                'number' => $input['number'],
                'starts_on' => $input['starts_on'],
                'expires_on' => $input['expires_on'],
                'stored_file_id' => $file->id,
                'current' => true,
            ]);

            $document->load('file');
            $this->history->handle(
                'vehicle_document',
                (string) $document->ulid,
                'created',
                null,
                $this->snapshot($document),
            );

            return $document;
        });
    }

    public function assertDates(string $startsOn, string $expiresOn): void
    {
        if ($expiresOn < $startsOn) {
            throw ValidationException::withMessages([
                'expires_on' => ['The expiry date cannot be before the start date.'],
            ]);
        }
    }

    public function file(string $ulid): StoredFile
    {
        $file = StoredFile::query()->where('ulid', $ulid)->first();

        if (! $file instanceof StoredFile) {
            throw ValidationException::withMessages([
                'file' => ['Choose a file that was uploaded.'],
            ]);
        }

        return $file;
    }

    /** @return array<string, mixed> */
    public function snapshot(VehicleDocument $document): array
    {
        return [
            'type' => $document->type->value,
            'number' => $document->number,
            'starts_on' => $document->starts_on->toDateString(),
            'expires_on' => $document->expires_on->toDateString(),
            'file' => $document->file->ulid,
            'current' => $document->current,
            'cancelled' => $document->cancelled_at !== null,
        ];
    }
}
