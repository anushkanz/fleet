<?php

it('keeps a generated OpenAPI document for the staff API', function () {
    $path = dirname(base_path()).'/docs/04-api/openapi.json';

    expect(is_file($path))->toBeTrue();

    $document = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

    expect($document['openapi'])->toStartWith('3.1')
        ->and($document['paths'])->toHaveKeys([
            '/health',
            '/sign-in',
            '/users',
            '/history',
            '/files',
            '/failed-jobs',
            '/vehicles',
            '/drivers',
            '/jobs',
            '/trips',
            '/trips/print',
            '/invoices',
            '/expenses',
            '/vehicles/{vehicle}/documents',
        ]);
});
