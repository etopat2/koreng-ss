<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuditController;
use App\Http\Controllers\Api\V1\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'data' => [
            'version' => config('app.version'),
            'time' => now()->toIso8601String(),
        ],
        'meta' => [],
    ]))->name('api.v1.health');

    Route::get('/settings/public', [SettingsController::class, 'public'])->name('api.v1.settings.public');
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/settings/{group}', [SettingsController::class, 'show'])->name('api.v1.settings.show');
        Route::put('/settings/{group}', [SettingsController::class, 'update'])->name('api.v1.settings.update');
        Route::get('/audit', [AuditController::class, 'index'])->name('api.v1.audit.index');
    });
});
