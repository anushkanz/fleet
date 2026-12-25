<?php

namespace App\Modules\Reports\Support;

class FuelPrice
{
    public static function centsPerLitre(int $costCents, int $litresHundredths): ?int
    {
        if ($litresHundredths <= 0) {
            return null;
        }

        return (int) round($costCents * 100 / $litresHundredths);
    }
}
