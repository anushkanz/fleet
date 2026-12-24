<?php

namespace App\Modules\Imports\Support;

use App\Models\User;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Imports\Enums\ImportKind;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Enums\VehicleDocumentType;
use App\Modules\Vehicles\Enums\VehicleStatus;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\Models\VehicleDocument;
use App\Modules\Vehicles\Support\RegistrationNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ImportPreview
{
    /**
     * @return array{kind: string, can_save: bool, problems: list<array{row: int, messages: list<string>}>, rows: list<array<string, mixed>>}
     */
    public function handle(ImportKind $kind, UploadedFile $file, User $actor): array
    {
        $table = Spreadsheet::read($file);
        $problems = [];
        $parsed = [];

        if ($table === []) {
            return $this->result($kind, [['row' => 1, 'messages' => ['The spreadsheet is empty.']]], []);
        }

        $headers = array_map(fn (string $header): string => strtolower(trim($header)), $table[0]);
        if ($headers !== $kind->headers()) {
            return $this->result($kind, [['row' => 1, 'messages' => ['Use the '.$kind->value.' template headings.']]], []);
        }

        /** @var array<string, true> $seenRegistrations */
        $seenRegistrations = [];
        /** @var array<string, true> $seenFiles */
        $seenFiles = [];
        /** @var array<string, true> $seenDocuments */
        $seenDocuments = [];

        foreach (array_slice($table, 1) as $offset => $line) {
            $rowNumber = $offset + 2;
            if ($this->blank($line)) {
                continue;
            }

            $values = [];
            foreach ($kind->headers() as $index => $header) {
                $values[$header] = trim((string) ($line[$index] ?? ''));
            }

            $rowProblems = match ($kind) {
                ImportKind::Vehicles => $this->vehicleRow($values, $seenRegistrations),
                ImportKind::Drivers => $this->driverRow($values),
                ImportKind::Documents => $this->documentRow($values, $actor, $seenFiles, $seenDocuments),
            };

            if ($rowProblems !== []) {
                $problems[] = ['row' => $rowNumber, 'messages' => $rowProblems];
            } else {
                $parsed[] = ['row' => $rowNumber, ...$this->normalise($kind, $values, $actor)];
            }
        }

        if ($parsed === [] && $problems === []) {
            $problems[] = ['row' => 2, 'messages' => ['The spreadsheet has no rows to import.']];
        }

        return $this->result($kind, $problems, $parsed);
    }

    /**
     * @param  array{kind: string, can_save: bool, problems: list<array{row: int, messages: list<string>}>, rows: list<array<string, mixed>>}  $preview
     */
    public function assertCanSave(array $preview): void
    {
        if (! $preview['can_save']) {
            throw ValidationException::withMessages([
                'file' => ['Fix every problem before saving. Nothing was imported.'],
            ]);
        }
    }

    /**
     * @param  list<array{row: int, messages: list<string>}>  $problems
     * @param  list<array<string, mixed>>  $rows
     * @return array{kind: string, can_save: bool, problems: list<array{row: int, messages: list<string>}>, rows: list<array<string, mixed>>}
     */
    private function result(ImportKind $kind, array $problems, array $rows): array
    {
        return [
            'kind' => $kind->value,
            'can_save' => $problems === [] && $rows !== [],
            'problems' => $problems,
            'rows' => $rows,
        ];
    }

    /** @param  list<string>  $line */
    private function blank(array $line): bool
    {
        foreach ($line as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, true>  $seenRegistrations
     * @return list<string>
     */
    private function vehicleRow(array $values, array &$seenRegistrations): array
    {
        $messages = [];
        $registration = RegistrationNumber::display($values['registration_number']);
        $key = RegistrationNumber::key($registration);

        if ($key === '') {
            $messages[] = 'Enter a registration number.';
        } elseif (isset($seenRegistrations[$key])) {
            $messages[] = 'This registration number is repeated in the spreadsheet.';
        } elseif (Vehicle::query()->where('registration_key', $key)->exists()) {
            $messages[] = 'This registration number is already used.';
        } else {
            $seenRegistrations[$key] = true;
        }

        $messages = [...$messages, ...$this->listItem($values['vehicle_type'], ListName::VehicleTypes, 'vehicle type')];
        $messages = [...$messages, ...$this->listItem($values['vehicle_group'], ListName::VehicleGroups, 'vehicle group')];
        $messages = [...$messages, ...$this->listItem($values['fuel_type'], ListName::FuelTypes, 'fuel type')];

        if ($values['ownership'] === '') {
            $messages[] = 'Enter the ownership.';
        }

        $status = $values['status'] === '' ? VehicleStatus::Available->value : $values['status'];
        if (VehicleStatus::tryFrom($status) === null) {
            $messages[] = 'Use available, in_use, under_repair or disposed.';
        }

        if (! $this->wholeNumber($values['tank_size'], 1)) {
            $messages[] = 'Tank size must be whole litres.';
        }
        if (! $this->wholeNumber($values['current_mileage'], 0)) {
            $messages[] = 'Current mileage must be whole km.';
        }

        return $messages;
    }

    /**
     * @param  array<string, string>  $values
     * @return list<string>
     */
    private function driverRow(array $values): array
    {
        $messages = [];
        if ($values['name'] === '') {
            $messages[] = 'Enter the driver name.';
        }
        if ($values['contact_details'] === '') {
            $messages[] = 'Enter the contact details.';
        }
        if ($values['licence_number'] === '') {
            $messages[] = 'Enter the licence number.';
        }
        if ($this->classes($values['licence_classes']) === []) {
            $messages[] = 'Enter at least one licence class.';
        }
        if (! $this->date($values['licence_expiry'])) {
            $messages[] = 'Enter the licence expiry as YYYY-MM-DD.';
        }

        return $messages;
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, true>  $seenFiles
     * @param  array<string, true>  $seenDocuments
     * @return list<string>
     */
    private function documentRow(array $values, User $actor, array &$seenFiles, array &$seenDocuments): array
    {
        $messages = [];
        $key = RegistrationNumber::key($values['registration_number']);
        $vehicle = $key === '' ? null : Vehicle::query()->where('registration_key', $key)->first();

        if ($key === '') {
            $messages[] = 'Enter a registration number.';
        } elseif (! $vehicle instanceof Vehicle) {
            $messages[] = 'No vehicle has this registration number.';
        } elseif ($vehicle->isCancelled()) {
            $messages[] = 'This vehicle is cancelled.';
        }

        $type = VehicleDocumentType::tryFrom($values['type']);
        if ($type === null) {
            $messages[] = 'Use registration, insurance, revenue_licence or emission_test.';
        } elseif ($vehicle instanceof Vehicle) {
            $documentKey = $vehicle->id.'|'.$type->value;
            if (isset($seenDocuments[$documentKey])) {
                $messages[] = 'This document type is repeated for the same vehicle.';
            } else {
                $seenDocuments[$documentKey] = true;
            }

            $exists = VehicleDocument::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('type', $type)
                ->where('current', true)
                ->exists();
            if ($exists) {
                $messages[] = 'Renew this document instead.';
            }
        }

        if ($values['number'] === '') {
            $messages[] = 'Enter the document number.';
        }

        $starts = $this->normalDate($values['starts_on']);
        $expires = $this->normalDate($values['expires_on']);
        if ($starts === null) {
            $messages[] = 'Enter the start date as YYYY-MM-DD.';
        }
        if ($expires === null) {
            $messages[] = 'Enter the expiry date as YYYY-MM-DD.';
        }
        if ($starts !== null && $expires !== null && $expires < $starts) {
            $messages[] = 'The expiry date cannot be before the start date.';
        }

        if ($values['file_name'] === '') {
            $messages[] = 'Enter the uploaded file name.';
        } elseif (isset($seenFiles[$values['file_name']])) {
            $messages[] = 'This file name is repeated in the spreadsheet.';
        } else {
            $seenFiles[$values['file_name']] = true;
            $matches = $this->unusedFiles($actor, $values['file_name']);
            if ($matches->count() === 0) {
                $messages[] = 'Upload this file before importing.';
            } elseif ($matches->count() > 1) {
                $messages[] = 'More than one unused file has this name.';
            }
        }

        return $messages;
    }

    /** @return list<string> */
    private function listItem(string $name, ListName $list, string $label): array
    {
        if ($name === '') {
            return ['Choose a '.$label.' from the list.'];
        }

        $item = ListItem::query()->where('list', $list)->where('name', $name)->first();
        if (! $item instanceof ListItem) {
            return ['Choose a '.$label.' from the list.'];
        }
        if (! $item->active) {
            return ['That '.$label.' is switched off.'];
        }

        return [];
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    private function normalise(ImportKind $kind, array $values, User $actor): array
    {
        return match ($kind) {
            ImportKind::Vehicles => [
                'registration_number' => RegistrationNumber::display($values['registration_number']),
                'vehicle_type' => $this->listUlid($values['vehicle_type'], ListName::VehicleTypes),
                'vehicle_group' => $this->listUlid($values['vehicle_group'], ListName::VehicleGroups),
                'fuel_type' => $this->listUlid($values['fuel_type'], ListName::FuelTypes),
                'ownership' => $values['ownership'],
                'status' => $values['status'] === '' ? VehicleStatus::Available->value : $values['status'],
                'tank_size' => (int) $values['tank_size'],
                'current_mileage' => (int) $values['current_mileage'],
            ],
            ImportKind::Drivers => [
                'name' => $values['name'],
                'contact_details' => $values['contact_details'],
                'licence_number' => $values['licence_number'],
                'licence_classes' => $this->classes($values['licence_classes']),
                'licence_expiry' => $this->normalDate($values['licence_expiry']),
            ],
            ImportKind::Documents => [
                'registration_number' => RegistrationNumber::display($values['registration_number']),
                'vehicle_id' => Vehicle::query()->where('registration_key', RegistrationNumber::key($values['registration_number']))->value('ulid'),
                'type' => $values['type'],
                'number' => $values['number'],
                'starts_on' => $this->normalDate($values['starts_on']),
                'expires_on' => $this->normalDate($values['expires_on']),
                'file_name' => $values['file_name'],
                'file' => $this->unusedFiles($actor, $values['file_name'])->first()?->ulid,
            ],
        };
    }

    private function listUlid(string $name, ListName $list): string
    {
        return (string) ListItem::query()->where('list', $list)->where('name', $name)->value('ulid');
    }

    /** @return list<string> */
    private function classes(string $value): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $item): bool => $item !== ''));

        return $parts;
    }

    private function wholeNumber(string $value, int $min): bool
    {
        if ($value === '' || ! preg_match('/^-?\d+(?:\.0+)?$/', $value)) {
            return false;
        }

        return (int) $value >= $min;
    }

    private function date(string $value): bool
    {
        return $this->normalDate($value) !== null;
    }

    private function normalDate(string $value): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            [$year, $month, $day] = array_map('intval', explode('-', $value));

            return checkdate($month, $day, $year) ? $value : null;
        }

        if (preg_match('/^\d+(?:\.\d+)?$/', $value) === 1) {
            $serial = (int) $value;
            if ($serial > 0) {
                return gmdate('Y-m-d', ($serial - 25569) * 86400);
            }
        }

        return null;
    }

    /** @return Collection<int, StoredFile> */
    private function unusedFiles(User $actor, string $name)
    {
        $used = VehicleDocument::query()->pluck('stored_file_id');

        return StoredFile::query()
            ->where('uploaded_by', $actor->id)
            ->where('original_name', $name)
            ->whereNotIn('id', $used)
            ->orderBy('id')
            ->get();
    }
}
