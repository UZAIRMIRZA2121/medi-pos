<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MediPOS — License Activation</title>
<style>
    body { font-family: Segoe UI, Arial, sans-serif; background: #f3f5f9; color: #1f2937; margin: 0; }
    .wrap { max-width: 640px; margin: 48px auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 12px rgba(0,0,0,.08); padding: 28px 32px; }
    h1 { font-size: 22px; margin: 0 0 4px; }
    .muted { color: #6b7280; font-size: 14px; }
    .status { padding: 12px 14px; border-radius: 8px; margin: 18px 0; font-size: 14px; }
    .bad { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .good { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
    .mid { display: flex; gap: 8px; align-items: center; margin: 6px 0 18px; }
    .mid code { font-size: 20px; letter-spacing: 1px; background: #111827; color: #f9fafb; padding: 8px 12px; border-radius: 6px; }
    button { background: #2563eb; color: #fff; border: 0; padding: 9px 16px; border-radius: 6px; cursor: pointer; font-size: 14px; }
    button.secondary { background: #e5e7eb; color: #111827; }
    textarea { width: 100%; box-sizing: border-box; min-height: 120px; font-family: Consolas, monospace; font-size: 12px; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; }
    label { font-weight: 600; font-size: 14px; display: block; margin: 14px 0 6px; }
    input[type=text], input[type=tel] { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 12px; }
    .box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 4px 16px 16px; margin: 18px 0; }
    .box h2 { font-size: 16px; margin: 14px 0 2px; }
    details summary { cursor: pointer; font-weight: 600; font-size: 14px; margin-top: 8px; }
    table { font-size: 14px; border-collapse: collapse; margin-top: 8px; }
    td { padding: 3px 12px 3px 0; }
</style>
</head>
<body>
<div class="wrap">
    <h1>MediPOS License</h1>
    <div class="muted">License activation / License activate karein</div>

    @if (session('success'))
        <div class="status good">{{ session('success') }}</div>
    @endif
    @if (session('license_check'))
        <div class="status info">{{ session('license_check') }}</div>
    @endif
    @if ($errors->any())
        <div class="status bad">{{ $errors->first() }}</div>
    @endif

    @if ($status->ok())
        <div class="status good">{{ $status->urdu() }} ({{ $status->message() }})</div>
    @else
        <div class="status bad"><strong>{{ $status->urdu() }}</strong><br>{{ $status->message() }}</div>
    @endif

    <label>Is computer ki Machine ID (license mangwane ke liye yeh bhejein):</label>
    <div class="mid">
        <code id="mid">{{ $machineId }}</code>
        <button type="button" class="secondary" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('mid').textContent)">Copy</button>
    </div>

    @if ($payload)
        <table>
            <tr><td class="muted">Customer</td><td>{{ $payload['customer_name'] ?? '' }} ({{ $payload['customer_code'] ?? '' }})</td></tr>
            <tr><td class="muted">Issued</td><td>{{ $payload['issued_at'] ?? '' }}</td></tr>
            <tr><td class="muted">Expires</td><td>{{ $payload['expires_at'] ?? 'Never / Kabhi nahi' }}</td></tr>
        </table>
    @endif

    @if (!$status->ok() || $licenseRequest)
    <div class="box">
        <h2>1. Online license mangwayein</h2>
        @if ($licenseRequest && ($licenseRequest['status'] ?? '') === 'pending')
            <div class="status info">
                <strong>{{ $licenseRequest['shop_name'] }}</strong> ki request admin ke paas hai
                (bheji: {{ date('d M Y H:i', (int) $licenseRequest['sent_at']) }}).
                Approve hote hi license khud lag jayega. Yeh page khula rakhein ya "Check karein" dabayein.
            </div>
            <div style="display:flex; gap:8px;">
                <form method="POST" action="{{ route('license.fetch') }}">@csrf<button type="submit">Check karein</button></form>
                <form method="POST" action="{{ route('license.request.cancel') }}">@csrf<button type="submit" class="secondary">Nayi request bhejein</button></form>
            </div>
            <script>setTimeout(function () { location.reload(); }, 30000);</script>
        @else
            @if ($licenseRequest && in_array($licenseRequest['status'] ?? '', ['rejected', 'invalid'], true))
                <div class="status bad">Pichli request: {{ ($licenseRequest['status'] ?? '') === 'rejected' ? 'mana kar di gayi.' : 'license nahi laga.' }}
                    {{ $licenseRequest['message'] ?? '' }}</div>
            @endif
            <div class="muted">Dukaan ki tafseel bhejein. MediPOS admin approve karega aur license is PC par khud lag jayega (internet zaroori).</div>
            <form method="POST" action="{{ route('license.request') }}">
                @csrf
                <div class="grid">
                    <div><label for="shop_name">Dukaan ka naam *</label><input type="text" id="shop_name" name="shop_name" value="{{ old('shop_name', $licenseRequest['shop_name'] ?? '') }}" required maxlength="120"></div>
                    <div><label for="phone">Phone / WhatsApp *</label><input type="tel" id="phone" name="phone" value="{{ old('phone', $licenseRequest['phone'] ?? '') }}" required maxlength="32"></div>
                    <div><label for="contact_name">Aap ka naam</label><input type="text" id="contact_name" name="contact_name" value="{{ old('contact_name') }}" maxlength="120"></div>
                    <div><label for="city">Shehar</label><input type="text" id="city" name="city" value="{{ old('city') }}" maxlength="100"></div>
                </div>
                <label for="note">Note (optional)</label>
                <input type="text" id="note" name="note" value="{{ old('note') }}" maxlength="1000">
                <div style="margin-top:14px;"><button type="submit">Request bhejein</button></div>
            </form>
        @endif
    </div>
    @endif

    <details @if ($status->ok() || $errors->has('license_file') || old('license_text')) open @endif>
    <summary>{{ $status->ok() ? 'License file lagayein' : '2. Ya license file (.lic) lagayein' }}</summary>
    <form method="POST" action="{{ route('license.activate') }}" enctype="multipart/form-data">
        @csrf
        <label for="license_file">License file (.lic) upload karein</label>
        <input type="file" id="license_file" name="license_file" accept=".lic,.txt,.json">
        <label for="license_text">Ya license ka text yahan paste karein</label>
        <textarea id="license_text" name="license_text" placeholder='{"v":1,"payload":"...","sig":"..."}'></textarea>
        <div style="margin-top:14px; display:flex; gap:8px;">
            <button type="submit">Activate</button>
            @if ($status->ok())
                <a href="{{ url('/home') }}"><button type="button" class="secondary">Back to MediPOS</button></a>
            @endif
        </div>
    </form>
    </details>

    @if ($payload && !empty($payload['check_url']))
        <form method="POST" action="{{ route('license.check') }}" style="margin-top:14px;">
            @csrf
            <button type="submit" class="secondary">Check online now / Online check karein</button>
        </form>
    @endif
</div>
</body>
</html>
