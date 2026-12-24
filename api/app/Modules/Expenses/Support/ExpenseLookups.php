<?php

namespace App\Modules\Expenses\Support;

use App\Modules\Files\Models\StoredFile;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ExpenseLookups
{
    public function vehicle(string $ulid): Vehicle
    {
        $vehicle = Vehicle::query()->where('ulid', $ulid)->first();

        if (! $vehicle instanceof Vehicle) {
            throw ValidationException::withMessages([
                'vehicle' => ['Choose a vehicle.'],
            ]);
        }

        if ($vehicle->isCancelled()) {
            throw new ConflictHttpException('This vehicle is cancelled.');
        }

        return $vehicle;
    }

    public function listItem(string $ulid, ListName $list, string $field, ?int $keepId = null): ListItem
    {
        $item = ListItem::query()->where('ulid', $ulid)->first();

        if (! $item instanceof ListItem || $item->list !== $list) {
            throw ValidationException::withMessages([
                $field => ['Choose a '.$this->label($list).' from the list.'],
            ]);
        }

        if (! $item->active && $item->id !== $keepId) {
            throw ValidationException::withMessages([
                $field => ['That '.$this->label($list).' is switched off.'],
            ]);
        }

        return $item;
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

    private function label(ListName $list): string
    {
        return match ($list) {
            ListName::ExpenseCategories => 'expense category',
            ListName::Suppliers => 'supplier',
            default => 'list item',
        };
    }
}
