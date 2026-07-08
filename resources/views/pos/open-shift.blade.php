@extends('layouts.app')

@section('content')
<main class="page-content" style="display: flex; align-items: center; justify-content: center; min-height: 80vh;">
    <div class="card" style="width: 100%; max-width: 480px; padding: 2.5rem; border-radius: var(--radius-md); box-shadow: 0 10px 25px rgba(0,0,0,0.05); background: var(--bg-card);">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="background: rgba(59, 130, 246, 0.1); width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#3B82F6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                    <line x1="2" y1="10" x2="22" y2="10"/>
                </svg>
            </div>
            <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-color); margin-bottom: 0.5rem;">Open Cashier Shift</h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">You must open a cashier shift with a starting cash balance before accessing the POS billing screen.</p>
        </div>

        @if(session('error'))
            <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; color: #ef4444; padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; font-size: 0.9rem;">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('shifts.open') }}" method="POST">
            @csrf
            
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label for="opening_balance" style="display: block; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem;">Starting Cash (PKR) <span style="color: var(--danger);">*</span></label>
                <div style="position: relative;">
                    <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-weight: 500;">PKR</span>
                    <input type="number" name="opening_balance" id="opening_balance" class="input" style="width: 100%; padding-left: 48px; font-size: 1.1rem; font-weight: 700; height: 46px;" placeholder="0.00" min="0" step="0.01" required autofocus />
                </div>
                <small style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.25rem; display: block;">Enter the total physical cash available in the drawer right now.</small>
            </div>

            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="notes" style="display: block; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem;">Opening Notes (Optional)</label>
                <textarea name="notes" id="notes" class="input" style="width: 100%; min-height: 80px; padding: 10px;" placeholder="e.g. Morning Shift started..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-full" style="height: 46px; font-weight: 600; font-size: 1rem; gap: 8px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Open Shift & Go to POS
            </button>
        </form>
    </div>
</main>
@endsection
