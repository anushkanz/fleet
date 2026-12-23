<?php

use App\Modules\Access\Http\ForgotPasswordController;
use App\Modules\Access\Http\SetPasswordController;
use App\Modules\Access\Http\SignInController;
use App\Modules\Access\Http\SignOutController;
use App\Modules\Access\Http\TwoFactorChallengeController;
use App\Modules\Access\Http\TwoFactorSetupController;
use App\Modules\Operations\Http\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)->withoutMiddleware('throttle:api');

Route::post('sign-in', SignInController::class)->middleware('throttle:sign-in');
Route::post('two-step', TwoFactorChallengeController::class)->middleware('throttle:sign-in');
Route::post('two-step/setup', TwoFactorSetupController::class)->middleware('throttle:sign-in');
Route::post('forgot-password', ForgotPasswordController::class)->middleware('throttle:sign-in');
Route::post('set-password', SetPasswordController::class)->middleware('throttle:sign-in');
Route::post('sign-out', SignOutController::class)->middleware('auth:sanctum');
