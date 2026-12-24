<?php

use App\Modules\Access\AccessServiceProvider;
use App\Modules\Operations\OperationsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AccessServiceProvider::class,
    OperationsServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
];
