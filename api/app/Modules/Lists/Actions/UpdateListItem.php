<?php

namespace App\Modules\Lists\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Support\Facades\DB;

class UpdateListItem
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(ListItem $item, string $name): ListItem
    {
        return DB::transaction(function () use ($item, $name): ListItem {
            $item = ListItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $old = ['name' => $item->name];
            $item->name = $name;
            $item->save();

            $this->history->handle('list_item', (string) $item->ulid, 'updated', $old, ['name' => $item->name]);

            return $item;
        });
    }
}
