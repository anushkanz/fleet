<?php

namespace App\Modules\Vehicles\Support;

use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Validation\ValidationException;

class VehicleListItems
{
    public function requireActive(string $ulid, ListName $list, string $field, ?int $keepId = null): ListItem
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

    private function label(ListName $list): string
    {
        return match ($list) {
            ListName::VehicleTypes => 'vehicle type',
            ListName::VehicleGroups => 'vehicle group',
            ListName::FuelTypes => 'fuel type',
            default => 'list item',
        };
    }
}
