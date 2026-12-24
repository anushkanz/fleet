<?php

use App\Modules\Vehicles\Support\RegistrationNumber;

it('ignores spaces, hyphens and case in a registration number', function () {
    expect(RegistrationNumber::key('WP CAB-1234'))->toBe('wpcab1234')
        ->and(RegistrationNumber::key('wp cab 1234'))->toBe('wpcab1234')
        ->and(RegistrationNumber::key('WP-CAB-1234'))->toBe('wpcab1234')
        ->and(RegistrationNumber::display('  WP CAB-1234  '))->toBe('WP CAB-1234');
});
