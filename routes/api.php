<?php

use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('login', [SessionController::class, 'login'])->middleware('throttle:20,1,app-login');

    Route::middleware(['auth:sanctum', 'throttle:120,1,app-data'])->group(function (): void {
        Route::post('logout', [SessionController::class, 'logout']);
        Route::get('me', [SessionController::class, 'me']);
        Route::get('collections', [CollectionController::class, 'index']);
        Route::get('collections/{id}', [CollectionController::class, 'show'])->whereNumber('id');
    });
});
