<?php

namespace App\Modules\Imports\Actions;

use App\Modules\Drivers\Actions\CancelDriver;
use App\Modules\Drivers\Models\Driver;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\History\Models\HistoryEntry;
use App\Modules\Imports\Models\SpreadsheetImport;
use App\Modules\Jobs\Models\Job;
use App\Modules\Vehicles\Actions\CancelVehicle;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UndoImport
{
    public function __construct(
        private readonly CancelVehicle $cancelVehicle,
        private readonly CancelDriver $cancelDriver,
        private readonly CreateVehicleDocumentSnapshot $documents,
        private readonly RecordHistory $history,
    ) {}

    public function handle(SpreadsheetImport $import, string $reason): SpreadsheetImport
    {
        return DB::transaction(function () use ($import, $reason): SpreadsheetImport {
            $import = SpreadsheetImport::query()->whereKey($import->id)->lockForUpdate()->firstOrFail();
            $import->load('records');

            if ($import->isUndone()) {
                throw new ConflictHttpException('This import is already undone.');
            }

            if ($this->used($import)) {
                throw new ConflictHttpException('This import has been used and cannot be undone.');
            }

            foreach ($import->records as $record) {
                match ($record->record_type) {
                    'vehicle' => $this->cancelVehicle->handle(
                        Vehicle::query()->where('ulid', $record->record_ulid)->firstOrFail(),
                        $reason,
                    ),
                    'driver' => $this->cancelDriver->handle(
                        Driver::query()->where('ulid', $record->record_ulid)->firstOrFail(),
                        $reason,
                    ),
                    default => $this->cancelDocument(
                        VehicleDocument::query()->where('ulid', $record->record_ulid)->firstOrFail(),
                        $reason,
                    ),
                };
            }

            $import->forceFill([
                'undone_at' => now(),
                'undo_reason' => $reason,
            ])->save();

            $this->history->handle(
                'spreadsheet_import',
                (string) $import->ulid,
                'undone',
                ['kind' => $import->kind->value, 'undone' => false],
                ['kind' => $import->kind->value, 'undone' => true],
                $reason,
            );

            return $import;
        });
    }

    public function used(SpreadsheetImport $import): bool
    {
        if ($import->isUndone()) {
            return true;
        }

        foreach ($import->records as $record) {
            if ($this->recordUsed($record->record_type, $record->record_ulid)) {
                return true;
            }
        }

        return false;
    }

    private function recordUsed(string $type, string $ulid): bool
    {
        $later = HistoryEntry::query()
            ->where('record_type', $type)
            ->where('record_id', $ulid)
            ->where('action', '!=', 'created')
            ->exists();

        if ($later) {
            return true;
        }

        if ($type === 'vehicle') {
            $vehicle = Vehicle::query()->where('ulid', $ulid)->first();
            if (! $vehicle instanceof Vehicle || $vehicle->isCancelled()) {
                return true;
            }

            return $vehicle->documents()->exists()
                || Job::query()->where('vehicle_id', $vehicle->id)->exists();
        }

        if ($type === 'driver') {
            $driver = Driver::query()->where('ulid', $ulid)->first();
            if (! $driver instanceof Driver || $driver->isCancelled()) {
                return true;
            }

            return Job::query()->where('driver_id', $driver->id)->exists();
        }

        $document = VehicleDocument::query()->where('ulid', $ulid)->first();

        return ! $document instanceof VehicleDocument
            || ! $document->current
            || $document->cancelled_at !== null;
    }

    private function cancelDocument(VehicleDocument $document, string $reason): void
    {
        $document->load('file');
        $old = $this->documents->snapshot($document);
        $document->forceFill([
            'current' => false,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ])->save();
        $document->load('file');
        $this->history->handle(
            'vehicle_document',
            (string) $document->ulid,
            'cancelled',
            $old,
            $this->documents->snapshot($document),
            $reason,
        );
    }
}
