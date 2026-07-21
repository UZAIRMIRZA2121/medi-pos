<x-guest-layout>
    <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
        <h3 style="font-size: 20px; text-align: center; width: 100%; margin-bottom: 10px;">Verify Your Email</h3>
    </div>

    <div style="text-align: center; color: var(--text-secondary); margin-bottom: 25px; line-height: 1.5;">
        We have sent a verification email to:
        <br>
        <strong style="color: var(--text); font-size: 16px;">{{ session('unverified_email') }}</strong>
        <br><br>
        Please check your inbox and click the verification link to activate your account.
    </div>

    @if (session('status'))
        <div style="color: var(--success); text-align: center; margin-bottom: 20px; font-weight: 500;">
            {{ session('status') }}
        </div>
    @endif

    <div style="text-align: center; padding: 20px; background: rgba(255, 255, 255, 0.03); border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.05);">
        <p style="margin-bottom: 15px; font-size: 14px; color: var(--text-secondary);">Didn't receive the email?</p>
        
        <form method="POST" action="{{ route('verification.resend_guest') }}" id="resend-form">
            @csrf
            <input type="hidden" name="email" value="{{ session('unverified_email') }}">
            <button type="submit" id="resend-btn" class="btn btn-primary btn-full" disabled style="opacity: 0.6; cursor: not-allowed; transition: all 0.3s ease;">
                Resend Verification Email <span id="timer" style="margin-left: 5px;">(02:00)</span>
            </button>
        </form>
        
        <div style="margin-top: 20px;">
            <a href="{{ route('login') }}" style="color: var(--primary); text-decoration: underline; font-size: 14px;">Go back to Login</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const resendBtn = document.getElementById('resend-btn');
            const timerSpan = document.getElementById('timer');
            
            // Check if there's a stored countdown in localStorage to survive page reloads
            let timeLeft = localStorage.getItem('resend_timer');
            
            // If no timer or timer expired, set to 120 seconds
            if (!timeLeft || timeLeft <= 0) {
                timeLeft = 120;
            }
            
            const updateTimer = () => {
                if (timeLeft <= 0) {
                    resendBtn.disabled = false;
                    resendBtn.style.opacity = '1';
                    resendBtn.style.cursor = 'pointer';
                    timerSpan.style.display = 'none';
                    localStorage.removeItem('resend_timer');
                    return;
                }
                
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerSpan.textContent = `(${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')})`;
                
                timeLeft--;
                localStorage.setItem('resend_timer', timeLeft);
                setTimeout(updateTimer, 1000);
            };
            
            // If the user just successfully triggered a resend (status session exists), reset timer
            @if(session('status'))
                timeLeft = 120;
                localStorage.setItem('resend_timer', 120);
            @endif
            
            updateTimer();
        });
    </script>
</x-guest-layout>
