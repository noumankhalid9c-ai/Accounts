<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Dual Local <-> Online Sync API Endpoints (token-authenticated via X-Sync-Token)
Route::prefix('sync')->group(function () {
    Route::get('/ping', [\App\Http\Controllers\Api\SyncApiController::class, 'ping']);
    Route::get('/checksums', [\App\Http\Controllers\Api\SyncApiController::class, 'checksums']);
    Route::post('/push', [\App\Http\Controllers\Api\SyncApiController::class, 'push']);
    Route::get('/export', [\App\Http\Controllers\Api\SyncApiController::class, 'export']);
});
