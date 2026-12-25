<?php

return [
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
    'keep_days' => 30,
    'disk' => env('BACKUP_FILESYSTEM', 'local'),
];
