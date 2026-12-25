<?php

use App\Modules\Fuel\Support\FuelLitres;

it('stores litres as hundredths and prints two decimal places', function () {
    expect(FuelLitres::hundredths(40))->toBe(4000)
        ->and(FuelLitres::hundredths('40.5'))->toBe(4050)
        ->and(FuelLitres::hundredths('40.50'))->toBe(4050)
        ->and(FuelLitres::format(4050))->toBe('40.50');
});
