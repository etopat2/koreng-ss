<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'data' => [
            'version' => config('app.version'),
            'time' => now()->toIso8601String(),
        ],
        'meta' => [],
    ]))->name('api.v1.health');
});
