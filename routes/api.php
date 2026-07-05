<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('throttle:sync_api')->group(function () {
    Route::post('/sync/push', [\App\Http\Controllers\Api\SyncController::class, 'push']);
    Route::get('/sync/pull', [\App\Http\Controllers\Api\SyncController::class, 'pull']);
    Route::post('/sync/check-access', [\App\Http\Controllers\Api\SyncController::class, 'checkAccess']);
    Route::post('/sync/verify-login', [\App\Http\Controllers\Api\SyncController::class, 'verifyLogin']);
    Route::post('/sync/verify-staff', [\App\Http\Controllers\Api\SyncController::class, 'verifyStaff']);
});
