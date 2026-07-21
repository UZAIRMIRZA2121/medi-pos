<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request)
    {
        if (config('app.env') === 'local') {
            abort(404);
        }

        $ref_id = $request->query('ref_id');
        $package_id = $request->query('package_id');
        return view('auth.register', compact('ref_id', 'package_id'));
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        if (config('app.env') === 'local') {
            abort(404);
        }
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'type' => ['required', 'in:store,seller'],
            'ref_id' => ['nullable', 'exists:users,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'type' => $request->type,
            'parent_id' => $request->ref_id,
            'package_id' => $request->package_id,
        ]);

        // Auto-generate categories and medicines for the new user
        \Illuminate\Support\Facades\Artisan::call('app:seed-user-medicines', [
            'user_id' => $user->id
        ]);

        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\WelcomeEmail($user));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send welcome email: ' . $e->getMessage());
        }

        event(new Registered($user));

        return redirect(route('verification.notice_guest', absolute: false))->with('unverified_email', $user->email);
    }
}
