<x-guest-layout>
    <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
        <h3 style="font-size: 18px; text-align: center; width: 100%; margin-bottom: 10px;">Reset Password</h3>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="form-grid" style="display: flex; flex-direction: column; gap: 16px;">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div class="form-group form-full">
            <label for="email">Email</label>
            <input id="email" class="input" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" style="color: var(--danger); font-size: 12px; margin-top: 4px;" />
        </div>

        <!-- Password -->
        <div class="form-group form-full">
            <label for="password">Password</label>
            <input id="password" class="input" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" style="color: var(--danger); font-size: 12px; margin-top: 4px;" />
        </div>

        <!-- Confirm Password -->
        <div class="form-group form-full">
            <label for="password_confirmation">Confirm Password</label>
            <input id="password_confirmation" class="input" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" style="color: var(--danger); font-size: 12px; margin-top: 4px;" />
        </div>

        <div class="form-actions" style="margin-top: 10px; display: flex; flex-direction: column; gap: 12px;">
            <button type="submit" class="btn btn-primary btn-full" style="padding: 10px 0; font-size: 14px;">
                {{ __('Reset Password') }}
            </button>
        </div>
    </form>
</x-guest-layout>
