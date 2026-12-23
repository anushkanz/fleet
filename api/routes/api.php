<?php

use App\Modules\Operations\Http\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)->withoutMiddleware('throttle:api');
