<?php

namespace App\Modules\Imports\Actions;

use App\Models\User;
use App\Modules\Drivers\Actions\CreateDriver;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Imports\Enums\ImportKind;
use App\Modules\Imports\Models\SpreadsheetImport;
use App\Modules\Imports\Support\ImportPreview;
use App\Modules\Vehicles\Actions\CreateVehicle;
use App\Modules\Vehicles\Actions\CreateVehicleDocument;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SaveImport
{
    public function __construct(
        private readonly ImportPreview $preview,
        private readonly CreateVehicle $createVehicle,
        private readonly CreateDriver $createDriver,
        private readonly CreateVehicleDocument $createVehicleDocument,
        private readonly RecordHistory $history,
    ) {}

    public function handle(ImportKind $kind, UploadedFile $file, User $actor): SpreadsheetImport
    {
        $preview = $this->preview->handle($kind, $file, $actor);
        $this->preview->assertCanSave($preview);

        return DB::transaction(function () use ($kind, $preview, $actor): SpreadsheetImport {
            $import = SpreadsheetImport::query()->create([
                'kind' => $kind,
                'imported_by' => $actor->id,
            ]);

            foreach ($preview['rows'] as $row) {
                $record = match ($kind) {
                    ImportKind::Vehicles => $this->createVehicle->handle([
                        'registration_number' => (string) $row['registration_number'],
                        'vehicle_type' => (string) $row['vehicle_type'],
                        'vehicle_group' => (string) $row['vehicle_group'],
                        'fuel_type' => (string) $row['fuel_type'],
                        'ownership' => (string) $row['ownership'],
                        'status' => (string) $row['status'],
                        'tank_size' => (int) $row['tank_size'],
                        'current_mileage' => (int) $row['current_mileage'],
                    ]),
                    ImportKind::Drivers => $this->createDriver->handle([
                        'name' => (string) $row['name'],
                        'contact_details' => (string) $row['contact_details'],
                        'licence_number' => (string) $row['licence_number'],
                        'licence_classes' => $this->classes($row['licence_classes']),
                        'licence_expiry' => (string) $row['licence_expiry'],
                    ]),
                    ImportKind::Documents => $this->document($row),
                };

                $import->records()->create([
                    'record_type' => $kind === ImportKind::Documents ? 'vehicle_document' : rtrim($kind->value, 's'),
                    'record_ulid' => (string) $record->ulid,
                ]);
            }

            $this->history->handle('spreadsheet_import', (string) $import->ulid, 'created', null, [
                'kind' => $kind->value,
                'rows' => count($preview['rows']),
            ]);

            return $import->load('records');
        });
    }

    /** @return list<string> */
    private function classes(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $classes = [];
        foreach ($value as $item) {
            if (is_string($item) && $item !== '') {
                $classes[] = $item;
            }
        }

        return $classes;
    }

    /** @param  array<string, mixed>  $row */
    private function document(array $row): VehicleDocument
    {
        $vehicle = Vehicle::query()->where('ulid', $row['vehicle_id'])->firstOrFail();

        return $this->createVehicleDocument->handle($vehicle, [
            'type' => (string) $row['type'],
            'number' => (string) $row['number'],
            'starts_on' => (string) $row['starts_on'],
            'expires_on' => (string) $row['expires_on'],
            'file' => (string) $row['file'],
        ]);
    }
}
