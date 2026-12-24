<?php

namespace App\Modules\Fuel\Support;

use InvalidArgumentException;

class FuelLitres
{
    public static function hundredths(mixed $litres): int
    {
        $text = is_int($litres) || is_float($litres) ? rtrim(rtrim(sprintf('%.2F', $litres), '0'), '.') : trim((string) $litres);

        if (preg_match('/^\d+(\.\d{1,2})?$/', $text) !== 1) {
            throw new InvalidArgumentException('Litres must be a number with up to two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '0');

        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function format(int $hundredths): string
    {
        return number_format($hundredths / 100, 2, '.', '');
    }
}
