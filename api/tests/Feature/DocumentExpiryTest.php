<?php

use App\Modules\Vehicles\Support\DocumentExpiry;
use Illuminate\Support\Carbon;

it('marks expired, expiring and current documents by Asia/Colombo dates', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00', 'Asia/Colombo'));

    expect(DocumentExpiry::status('2026-12-23'))->toBe('expired')
        ->and(DocumentExpiry::status('2026-12-24'))->toBe('expiring_7')
        ->and(DocumentExpiry::status('2026-12-31'))->toBe('expiring_7')
        ->and(DocumentExpiry::status('2027-01-07'))->toBe('expiring_14')
        ->and(DocumentExpiry::status('2027-01-23'))->toBe('expiring_30')
        ->and(DocumentExpiry::status('2027-01-24'))->toBe('ok');
});
