<?php

use App\Modules\Access\Http\ForgotPasswordController;
use App\Modules\Access\Http\SetPasswordController;
use App\Modules\Access\Http\SignInController;
use App\Modules\Access\Http\SignOutController;
use App\Modules\Access\Http\TwoFactorChallengeController;
use App\Modules\Access\Http\TwoFactorSetupController;
use App\Modules\Access\Http\UserController;
use App\Modules\Drivers\Http\DriverController;
use App\Modules\Files\Http\FileController;
use App\Modules\History\Http\HistoryController;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Http\ListItemController;
use App\Modules\Lists\Http\SettingsController;
use App\Modules\Operations\Http\FailedJobController;
use App\Modules\Operations\Http\HealthController;
use App\Modules\Vehicles\Http\VehicleController;
use App\Modules\Vehicles\Http\VehicleDocumentController;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)->withoutMiddleware('throttle:api');

Route::post('sign-in', SignInController::class)->middleware('throttle:sign-in');
Route::post('two-step', TwoFactorChallengeController::class)->middleware('throttle:sign-in');
Route::post('two-step/setup', TwoFactorSetupController::class)->middleware('throttle:sign-in');
Route::post('forgot-password', ForgotPasswordController::class)->middleware('throttle:sign-in');
Route::post('set-password', SetPasswordController::class)->middleware('throttle:sign-in');
Route::post('sign-out', SignOutController::class)->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'store']);
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::patch('users/{user}', [UserController::class, 'update']);
    Route::post('users/{user}/deactivate', [UserController::class, 'deactivate']);
    Route::post('users/{user}/reactivate', [UserController::class, 'reactivate']);
    Route::post('users/{user}/resend-invitation', [UserController::class, 'resendInvitation']);
    Route::post('users/{user}/reset-two-step', [UserController::class, 'resetTwoFactor']);
    Route::get('history', [HistoryController::class, 'index']);
    Route::get('failed-jobs', [FailedJobController::class, 'index']);
    Route::post('failed-jobs/{failedJob}/retry', [FailedJobController::class, 'retry']);
    Route::post('files', [FileController::class, 'store']);
    Route::get('files/{file}', [FileController::class, 'show']);
    Route::post('files/{file}/link', [FileController::class, 'link']);
    Route::get('settings', [SettingsController::class, 'show']);
    Route::put('settings', [SettingsController::class, 'update']);
    Route::get('lists/{list}', [ListItemController::class, 'index'])->whereIn('list', array_column(ListName::cases(), 'value'));
    Route::post('lists/{list}', [ListItemController::class, 'store'])->whereIn('list', array_column(ListName::cases(), 'value'));
    Route::patch('lists/{list}/{item}', [ListItemController::class, 'update'])->whereIn('list', array_column(ListName::cases(), 'value'));
    Route::post('lists/{list}/{item}/switch-off', [ListItemController::class, 'switchOff'])->whereIn('list', array_column(ListName::cases(), 'value'));
    Route::post('lists/{list}/{item}/switch-on', [ListItemController::class, 'switchOn'])->whereIn('list', array_column(ListName::cases(), 'value'));
    Route::get('vehicles', [VehicleController::class, 'index']);
    Route::post('vehicles', [VehicleController::class, 'store']);
    Route::get('vehicles/{vehicle}', [VehicleController::class, 'show']);
    Route::patch('vehicles/{vehicle}', [VehicleController::class, 'update']);
    Route::post('vehicles/{vehicle}/cancel', [VehicleController::class, 'cancel']);
    Route::get('vehicles/{vehicle}/documents', [VehicleDocumentController::class, 'index']);
    Route::post('vehicles/{vehicle}/documents', [VehicleDocumentController::class, 'store']);
    Route::post('vehicles/{vehicle}/documents/{document}/renew', [VehicleDocumentController::class, 'renew']);
    Route::get('drivers', [DriverController::class, 'index']);
    Route::post('drivers', [DriverController::class, 'store']);
    Route::get('drivers/{driver}', [DriverController::class, 'show']);
    Route::patch('drivers/{driver}', [DriverController::class, 'update']);
    Route::post('drivers/{driver}/cancel', [DriverController::class, 'cancel']);
});
