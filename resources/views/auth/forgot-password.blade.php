<x-guest-layout>
    <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
        <h3 style="font-size: 18px; text-align: center; width: 100%; margin-bottom: 10px;">Forgot Password</h3>
    </div>

    <div style="font-size: 13px; color: #4b5563; text-align: center; margin-bottom: 15px; padding: 0 10px;">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" style="color: var(--success); text-align: center; font-size: 13px; margin-bottom: 10px;" />

    <form method="POST" action="{{ route('password.email') }}" class="form-grid" style="display: flex; flex-direction: column; gap: 16px;">
        @csrf

        <!-- Email Address -->
        <div class="form-group form-full">
            <label for="email">Email</label>
            <input id="email" class="input" type="email" name="email" value="{{ old('email') }}" required autofocus />
            <x-input-error :messages="$errors->get('email')" style="color: var(--danger); font-size: 12px; margin-top: 4px;" />
        </div>

        <div class="form-actions" style="margin-top: 10px; display: flex; flex-direction: column; gap: 12px;">
            <button type="submit" class="btn btn-primary btn-full" style="padding: 10px 0; font-size: 14px;">
                {{ __('Email Password Reset Link') }}
            </button>

            <div style="display: flex; justify-content: center; align-items: center; font-size: 13px; margin-top: 8px;">
                <a href="{{ route('login') }}" style="color: var(--primary);">Back to Login</a>
            </div>
        </div>
    </form>
</x-guest-layout>
