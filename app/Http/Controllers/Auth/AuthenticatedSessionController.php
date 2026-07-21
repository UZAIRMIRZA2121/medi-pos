<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        // Check Sync Access on live server (with timeout for offline support)
        try {
            $cloudApiUrl = env('CLOUD_API_URL');
            if ($cloudApiUrl) {
                $response = \Illuminate\Support\Facades\Http::timeout(5)->post($cloudApiUrl . '/sync/check-access', [
                    'user_id' => $user->id
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    if (isset($data['sync_access']) && $data['sync_access'] == 0) {
                        \Illuminate\Support\Facades\DB::table('users')->where('id', $user->id)->update(['sync_access' => 0]);
                        
                        Auth::guard('web')->logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();

                        return redirect()->route('login')->withErrors([
                            'email' => 'Unauthorized: Sync Access Revoked by Super Admin.',
                        ]);
                    } elseif (isset($data['sync_access']) && $data['sync_access'] == 1) {
                        \Illuminate\Support\Facades\DB::table('users')->where('id', $user->id)->update(['sync_access' => 1]);
                        $user->sync_access = 1;
                    }
                }
            }
        } catch (\Exception $e) {
            // No internet: ignore exception to allow offline login, but verify local sync_access
        }

        if (isset($user->sync_access) && $user->sync_access == 0) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Unauthorized: Sync Access Revoked by Super Admin.',
            ]);
        }

        $request->session()->regenerate();

        if ($user->type === 'admin') {
            return redirect()->intended(route('admin.users.index', absolute: false));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
