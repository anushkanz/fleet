<?php

namespace App\Modules\Lists\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Support\Facades\DB;

class SwitchListItem
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(ListItem $item, bool $active, ?string $reason = null): ListItem
    {
        return DB::transaction(function () use ($item, $active, $reason): ListItem {
            $item = ListItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $old = ['active' => $item->active];
            $item->active = $active;
            $item->save();

            $this->history->handle(
                'list_item',
                (string) $item->ulid,
                $active ? 'switched_on' : 'switched_off',
                $old,
                ['active' => $item->active],
                $reason,
            );

            return $item;
        });
    }
}
