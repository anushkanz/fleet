<?php

namespace App\Modules\Lists\Models;

use App\Modules\Lists\Enums\ListName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property ListName $list
 * @property string $name
 * @property bool $active
 */
class ListItem extends Model
{
    protected $fillable = ['ulid', 'list', 'name', 'active'];

    protected static function booted(): void
    {
        static::creating(function (ListItem $item): void {
            if ($item->ulid === null || $item->ulid === '') {
                $item->ulid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'list' => ListName::class,
            'active' => 'boolean',
        ];
    }
}
