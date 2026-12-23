<?php

namespace App\Modules\Lists\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Support\Facades\DB;

class CreateListItem
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(ListName $list, string $name): ListItem
    {
        return DB::transaction(function () use ($list, $name): ListItem {
            $item = ListItem::query()->create([
                'list' => $list,
                'name' => $name,
                'active' => true,
            ]);

            $this->history->handle('list_item', (string) $item->ulid, 'created', null, [
                'list' => $list->value,
                'name' => $item->name,
                'active' => true,
            ]);

            return $item;
        });
    }
}
