#!/usr/bin/env php
<?php

/**
 * Export OpenAPI from the Laravel API (Scramble) into docs/04-api/openapi.json.
 *
 * Scramble reads Eloquent schema, so a migrated SQLite database is prepared first.
 *
 * Usage (repo root): php scripts/generate-openapi.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$apiDir = $root.'/api';
$jsonPath = $root.'/docs/04-api/openapi.json';
$sqlitePath = $apiDir.'/database/openapi.sqlite';

if (! is_dir($root.'/docs/04-api')) {
    mkdir($root.'/docs/04-api', 0755, true);
}

if (is_file($sqlitePath)) {
    unlink($sqlitePath);
}
touch($sqlitePath);

$artisanEnv = [
    'APP_ENV' => 'local',
    'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => $sqlitePath,
    'DB_URL' => '',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
];

$envPrefix = '';
foreach ($artisanEnv as $key => $value) {
    $envPrefix .= sprintf('%s=%s ', $key, escapeshellarg($value));
}

passthru(
    sprintf(
        'cd %s && %sphp artisan migrate --force --no-interaction',
        escapeshellarg($apiDir),
        $envPrefix,
    ),
    $migrateExit,
);

if ($migrateExit !== 0) {
    @unlink($sqlitePath);
    fwrite(STDERR, "migrate failed with exit code {$migrateExit}\n");
    exit($migrateExit);
}

passthru(
    sprintf(
        'cd %s && %sphp artisan scramble:export --path=%s',
        escapeshellarg($apiDir),
        $envPrefix,
        escapeshellarg('../docs/04-api/openapi.json'),
    ),
    $exitCode,
);

@unlink($sqlitePath);

if ($exitCode !== 0) {
    fwrite(STDERR, "scramble:export failed with exit code {$exitCode}\n");
    exit($exitCode);
}

if (! is_file($jsonPath)) {
    fwrite(STDERR, "Missing exported spec at {$jsonPath}\n");
    exit(1);
}

$document = json_decode((string) file_get_contents($jsonPath), false, 512, JSON_THROW_ON_ERROR);
$pretty = json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
file_put_contents($jsonPath, $pretty."\n");

echo "Wrote {$jsonPath}\n";
