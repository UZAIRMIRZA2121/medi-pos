<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckSyncAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only run for authenticated users
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
     
        // Cache key for the user to only check once an hour
        $cacheKey = 'sync_access_checked_' . $user->id;

        if (!Cache::has($cacheKey)) {
            // dd('cache miss');
            try {
                $cloudApiUrl = env('CLOUD_API_URL');
                if ($cloudApiUrl) {
                    $response = Http::timeout(5)->post($cloudApiUrl . '/sync/check-access', [
                        'user_id' => $user->id
                    ]);
                    dd('cache hit' , $response->json());
                    if ($response->successful()) {
                        $data = $response->json();
                        
                        // If sync_access is 0 on the live server, revoke access locally
                        if (isset($data['sync_access']) && $data['sync_access'] == 0) {
                            // Update local DB
                            DB::table('users')->where('id', $user->id)->update(['sync_access' => 0]);
                            
                            Auth::logout();
                            $request->session()->invalidate();
                            $request->session()->regenerateToken();

                            return redirect()->route('login')->withErrors([
                                'email' => 'Unauthorized: Sync Access Revoked by Super Admin.',
                            ]);
                        } elseif (isset($data['sync_access']) && $data['sync_access'] == 1) {
                            DB::table('users')->where('id', $user->id)->update(['sync_access' => 1]);
                            $user->sync_access = 1;
                        }
                    }
                    
                    // If everything is fine, or we updated successfully, remember for 60 minutes
                    // We only remember if we successfully got a response OR we didn't block them.
                    Cache::put($cacheKey, true, now()->addMinutes(60));
                }
            } catch (\Exception $e) {
                
                // No internet or API is down: allow them to work offline.
                // Try again in 10 minutes instead of 60 if it failed due to internet
                Cache::put($cacheKey, true, now()->addMinutes(10)); 
            }
        }

        // If local sync_access is 0, they shouldn't be here (in case it was manually changed or they somehow bypassed)
        if (isset($user->sync_access) && $user->sync_access == 0) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Unauthorized: Sync Access Revoked.',
            ]);
        }

        return $next($request);
    }
}
