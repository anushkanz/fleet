<?php

use App\Modules\Access\AccessServiceProvider;
use App\Modules\Backups\BackupsServiceProvider;
use App\Modules\Operations\OperationsServiceProvider;
use App\Modules\Reminders\RemindersServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AccessServiceProvider::class,
    BackupsServiceProvider::class,
    OperationsServiceProvider::class,
    RemindersServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
];
