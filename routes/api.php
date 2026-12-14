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
    Route::post('/sync/license-check', [\App\Http\Controllers\Api\SyncController::class, 'licenseCheck']);
    Route::post('/sync/verify-login', [\App\Http\Controllers\Api\SyncController::class, 'verifyLogin']);
    Route::post('/sync/verify-staff', [\App\Http\Controllers\Api\SyncController::class, 'verifyStaff']);
});

Route::get('/updater/check', function () {
    // For now, returning dummy data for the auto-updater to work
    $latestVersion = '1.0.1'; // Change this when you have a new update
    return response()->json([
        'latest_version' => $latestVersion,
        'download_url' => url('/api/updater/download?v=' . $latestVersion), // Secure API route with version
        'changelog' => 'Added Auto-Updater functionality and minor bug fixes.',
    ]);
});

Route::get('/updater/download', function (Illuminate\Http\Request $request) {
    // Check for secure token
    $validToken = env('UPDATE_SECRET_KEY', 'secure_medi_pos_update_token');
    if ($request->header('X-Update-Token') !== $validToken) {
        return response()->json(['error' => 'Unauthorized Access. Invalid Token.'], 401);
    }
    
    // Get version from request or default to 1.0.1
    $version = $request->query('v', '1.0.1');
    
    // Path where the live server keeps the update zip safely outside public directory
    $path = storage_path('app/releases/update_' . $version . '.zip');
    
    // If testing locally and file doesn't exist, create a dummy zip for testing
    if (!file_exists($path)) {
        if (!file_exists(storage_path('app/releases'))) {
            mkdir(storage_path('app/releases'), 0755, true);
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE) === TRUE) {
            $zip->addFromString('dummy.txt', 'This is a test update file.');
            $zip->close();
        }
    }
    
    return response()->download($path);
});

// License requests from client PCs (live server only; 404 on client builds).
Route::post('/license/request', [\App\Http\Controllers\Api\LicenseRequestController::class, 'store'])->middleware('throttle:10,1');
Route::post('/license/request-status', [\App\Http\Controllers\Api\LicenseRequestController::class, 'status'])->middleware('throttle:30,1');
