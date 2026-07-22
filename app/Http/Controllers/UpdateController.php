<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use ZipArchive;
use File;

class UpdateController extends Controller
{
    public function check()
    {
        $apiUrl = env('CLOUD_API_URL', 'https://medipos.pk.mutech-studio.com/api');
        
        try {
            $response = Http::timeout(10)->get($apiUrl . '/updater/check');
            
            if ($response->successful()) {
                $data = $response->json();
                $currentVersion = env('APP_VERSION', '1.0.0');
                
                $hasUpdate = version_compare($data['latest_version'], $currentVersion, '>');
                
                return response()->json([
                    'success' => true,
                    'current_version' => $currentVersion,
                    'latest_version' => $data['latest_version'],
                    'has_update' => $hasUpdate,
                    'changelog' => $data['changelog'] ?? '',
                ]);
            }
            
            return response()->json(['success' => false, 'message' => 'Invalid response from update server.']);
        } catch (\Exception $e) {
            Log::error('Update check failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Could not connect to update server.']);
        }
    }

    public function apply()
    {
        // Increase time limit for download and extraction
        set_time_limit(300);

        $apiUrl = env('CLOUD_API_URL', 'https://medipos.pk.mutech-studio.com/api');

        try {
            // 1. Get update info again to get the secure download URL
            $response = Http::timeout(10)->get($apiUrl . '/updater/check');
            if (!$response->successful()) {
                return response()->json(['success' => false, 'message' => 'Failed to retrieve update details.']);
            }
            
            $data = $response->json();
            $downloadUrl = $data['download_url'];
            $newVersion = $data['latest_version'];

            // 2. Download the ZIP file securely
            $updateToken = env('UPDATE_SECRET_KEY', 'secure_medi_pos_update_token');
            $downloadResponse = Http::timeout(120)->withHeaders([
                'X-Update-Token' => $updateToken
            ])->get($downloadUrl);

            if (!$downloadResponse->successful()) {
                return response()->json(['success' => false, 'message' => 'Failed to download the update. Unauthorized or file missing.']);
            }

            $zipContent = $downloadResponse->body();
            if (empty($zipContent)) {
                return response()->json(['success' => false, 'message' => 'Downloaded file is empty.']);
            }

            $tempPath = storage_path('app/updates');
            if (!File::exists($tempPath)) {
                File::makeDirectory($tempPath, 0755, true);
            }

            $zipFilePath = $tempPath . '/update_' . $newVersion . '.zip';
            File::put($zipFilePath, $zipContent);

            // 3. Extract the ZIP file
            $zip = new ZipArchive;
            if ($zip->open($zipFilePath) === TRUE) {
                // Extract directly to base path (overwrite existing)
                $zip->extractTo(base_path());
                $zip->close();
            } else {
                return response()->json(['success' => false, 'message' => 'Failed to open the update ZIP file.']);
            }

            // 4. Run Migrations
            Artisan::call('migrate', ['--force' => true]);

            // 5. Clear Caches
            Artisan::call('optimize:clear');

            // 6. Update APP_VERSION in .env
            $this->setEnvValue('APP_VERSION', $newVersion);

            // Cleanup
            File::delete($zipFilePath);

            return response()->json(['success' => true, 'message' => 'System successfully updated to version ' . $newVersion]);

        } catch (\Exception $e) {
            Log::error('Update apply failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Update failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Helper to write env values
     */
    private function setEnvValue($key, $value)
    {
        $path = base_path('.env');

        if (file_exists($path)) {
            $oldValue = env($key);
            if ($oldValue !== null) {
                file_put_contents($path, str_replace(
                    "$key=" . escapeshellarg($oldValue), // Ensure exact match
                    "$key=" . escapeshellarg($value),
                    file_get_contents($path)
                ));
            } else {
                file_put_contents($path, file_get_contents($path) . "\n$key=" . escapeshellarg($value));
            }
        }
    }
}
