<?php

use App\Modules\Access\AccessServiceProvider;
use App\Modules\Backups\BackupsServiceProvider;
use App\Modules\Operations\OperationsServiceProvider;
use App\Modules\Reminders\RemindersServiceProvider;
use App\Modules\Reports\ReportsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AccessServiceProvider::class,
    BackupsServiceProvider::class,
    OperationsServiceProvider::class,
    RemindersServiceProvider::class,
    ReportsServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
];
