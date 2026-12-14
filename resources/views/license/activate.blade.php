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

    @if ($payload && !empty($payload['check_url']))
        <form method="POST" action="{{ route('license.check') }}" style="margin-top:14px;">
            @csrf
            <button type="submit" class="secondary">Check online now / Online check karein</button>
        </form>
    @endif
</div>
</body>
</html>
