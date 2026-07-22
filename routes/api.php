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

Route::get('/updater/check', function () {
    // For now, returning dummy data for the auto-updater to work
    return response()->json([
        'latest_version' => '1.0.1', // The version to update to
        'download_url' => url('/updates/v1.0.1.zip'), // Placeholder URL, to be replaced by actual uploaded zip path
        'changelog' => 'Added Auto-Updater functionality and minor bug fixes.',
    ]);
});
