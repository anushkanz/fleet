<?php

namespace App\Modules\Vehicles\Support;

class RegistrationNumber
{
    public static function display(string $value): string
    {
        return trim($value);
    }

    /** Unique key: ignore spaces, hyphens and case. */
    public static function key(string $value): string
    {
        return strtolower(str_replace([' ', '-'], '', self::display($value)));
    }
}
