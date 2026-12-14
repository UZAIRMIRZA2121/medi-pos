@extends('layouts.app')

@section('content')
@php
    $badge = 'padding:3px 8px; border-radius:4px; font-size:0.75rem; font-weight:600;';
    $btn = 'padding:5px 10px; border-radius:5px; font-size:0.8rem; border:none; cursor:pointer; color:#fff;';
    $input = 'width:100%; padding:6px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:0.85rem; box-sizing:border-box;';
    $dayOptions = [30 => '1 month', 90 => '3 months', 180 => '6 months', 365 => '1 year', 730 => '2 years', 0 => 'Never expires'];
@endphp
<main class="page-content">
    <div class="page-header">
        <h1 class="page-title">Client Licenses</h1>
        <p class="page-subtitle">Requests from client PCs, licenses you issued, and licenses seen online</p>
    </div>

    @if (session('success'))
        <div style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:10px 14px; border-radius:8px; margin-bottom:14px;">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div style="background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:10px 14px; border-radius:8px; margin-bottom:14px;">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div style="background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:10px 14px; border-radius:8px; margin-bottom:14px;">{{ $errors->first() }}</div>
    @endif
    @if ($problem)
        <div style="background:#fffbeb; color:#92400e; border:1px solid #fde68a; padding:10px 14px; border-radius:8px; margin-bottom:14px;">
            <strong>Licenses cannot be issued yet:</strong> {{ $problem }}
        </div>
    @endif

    {{-- ---------------------------------------------------------------- pending requests --}}
    <div class="card" style="margin-bottom:18px;">
        <h3 style="margin:0 0 12px;">Pending requests ({{ $pending->count() }})</h3>
        @forelse ($pending as $req)
            @php($s = $req->suggestion)
            <div style="border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; margin-bottom:10px;">
                <div style="display:flex; flex-wrap:wrap; gap:18px; font-size:0.9rem;">
                    <div><strong style="font-size:1rem;">{{ $req->shop_name }}</strong><br>
                        <span style="color:#64748b;">{{ $req->contact_name }} {{ $req->city ? '· ' . $req->city : '' }}</span></div>
                    <div><span style="color:#64748b;">Phone</span><br>{{ $req->phone }}</div>
                    <div><span style="color:#64748b;">Machine ID</span><br><code>{{ $req->machine_id }}</code></div>
                    <div><span style="color:#64748b;">Sent</span><br>{{ $req->updated_at->format('d M Y H:i') }} · {{ $req->ip }}</div>
                    <div><span style="color:#64748b;">Version</span><br>{{ $req->app_version ?: '-' }}</div>
                </div>
                @if ($req->note)
                    <div style="margin-top:8px; font-size:0.85rem; background:#f8fafc; padding:6px 10px; border-radius:5px;">{{ $req->note }}</div>
                @endif
                @if ($s['previous'])
                    <div style="margin-top:8px; font-size:0.85rem; color:#1e40af;">Earlier license for this {{ $s['previous']->machine_id === $req->machine_id ? 'PC' : 'phone number' }}: {{ $s['previous']->customer_name }} ({{ $s['previous']->customer_code }}), {{ $s['previous']->status }}.</div>
                @endif
                @if ($s['machine_has_active'])
                    <div style="margin-top:4px; font-size:0.85rem; color:#b45309;">This PC already has an active license. Approving gives it a new one (e.g. renewal).</div>
                @endif

                <form method="POST" action="{{ route('admin.licenses.approve', $req) }}" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:8px; margin-top:10px; align-items:end;">
                    @csrf
                    <label style="font-size:0.8rem;">Customer name<input name="customer_name" value="{{ $s['customer_name'] }}" style="{{ $input }}" required></label>
                    <label style="font-size:0.8rem;">Customer code<input name="customer_code" value="{{ $s['customer_code'] }}" style="{{ $input }}" required></label>
                    <label style="font-size:0.8rem;">Store account (sync)
                        <select name="store_user_id" style="{{ $input }}">
                            <option value="">— none —</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected($s['store_user_id'] == $store->id)>{{ $store->name }} ({{ $store->email }})</option>
                            @endforeach
                        </select></label>
                    <label style="font-size:0.8rem;">Valid for
                        <select name="days" style="{{ $input }}">
                            @foreach ($dayOptions as $value => $label)
                                <option value="{{ $value }}" @selected($value === 365)>{{ $label }}</option>
                            @endforeach
                        </select></label>
                    <label style="font-size:0.8rem;">Offline days (max 14)<input type="number" name="grace_days" value="7" min="1" max="14" style="{{ $input }}" required></label>
                    <label style="font-size:0.8rem;">Max staff<input type="number" name="max_staff" min="1" placeholder="no limit" style="{{ $input }}"></label>
                    <button type="submit" style="{{ $btn }} background:#10b981; height:32px;" @disabled($problem)>Approve</button>
                </form>
                <form method="POST" action="{{ route('admin.licenses.reject', $req) }}" style="display:flex; gap:8px; margin-top:8px;">
                    @csrf
                    <input name="reason" placeholder="Reason (shown to the client)" style="{{ $input }} max-width:360px;">
                    <button type="submit" style="{{ $btn }} background:#ef4444;">Reject</button>
                </form>
            </div>
        @empty
            <p style="color:#64748b; margin:0;">No pending requests.</p>
        @endforelse
    </div>

    {{-- ---------------------------------------------------------------- issued licenses --}}
    <div class="card" style="margin-bottom:18px;">
        <h3 style="margin:0 0 12px;">Issued licenses</h3>
        <div class="table-responsive" style="overflow-x:auto;">
            <table class="table" style="min-width:900px; font-size:0.85rem;">
                <thead><tr><th>Customer</th><th>Machine</th><th>Issued</th><th>Expires</th><th>Last online</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($licenses as $lic)
                    @php($seen = $lastSeen[$lic->license_id] ?? null)
                    <tr>
                        <td><strong>{{ $lic->customer_name }}</strong><br><span style="color:#64748b;">{{ $lic->customer_code }}{{ $lic->storeUser ? ' · ' . $lic->storeUser->name : '' }}</span></td>
                        <td><code>{{ $lic->machine_id }}</code>
                            @if ($seen && $seen->machines > 1)<br><span style="color:#b91c1c; font-size:0.75rem;">Seen on {{ $seen->machines }} machines!</span>@endif</td>
                        <td>{{ optional($lic->issued_at)->format('d M Y') }}</td>
                        <td>{{ $lic->expires_at ? $lic->expires_at->format('d M Y') : 'Never' }}
                            @if ($lic->isExpired())<br><span style="color:#b91c1c; font-size:0.75rem;">expired</span>@endif</td>
                        <td>{{ $seen ? \Illuminate\Support\Carbon::parse($seen->last_seen_at)->diffForHumans() : 'never' }}</td>
                        <td>
                            @if ($lic->isActive())
                                <span style="{{ $badge }} background:#d1fae5; color:#065f46;">Active</span>
                            @else
                                <span style="{{ $badge }} background:#fee2e2; color:#b91c1c;">Deactivated</span>
                                @if ($lic->revoke_reason)<br><span style="color:#64748b; font-size:0.75rem;">{{ $lic->revoke_reason }}</span>@endif
                            @endif
                        </td>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('admin.licenses.download', $lic) }}" style="{{ $btn }} background:#6366f1; text-decoration:none; display:inline-block;">.lic</a>
                            @if ($lic->isActive())
                                <form method="POST" action="{{ route('admin.licenses.revoke', $lic) }}" style="display:inline-flex; gap:4px;" onsubmit="return confirm('Deactivate this license? The client locks at its next online check.')">
                                    @csrf
                                    <input name="reason" placeholder="Reason" style="{{ $input }} width:120px;">
                                    <button type="submit" style="{{ $btn }} background:#ef4444;">Deactivate</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.licenses.restore', $lic) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" style="{{ $btn }} background:#10b981;">Activate</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:#64748b;">No licenses issued yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $licenses->links() }}
    </div>

    {{-- ---------------------------------------------------------------- manual issue --}}
    <div class="card" style="margin-bottom:18px;">
        <h3 style="margin:0 0 4px;">Issue a license by Machine ID</h3>
        <p style="color:#64748b; margin:0 0 10px; font-size:0.85rem;">For a client who sent the Machine ID by WhatsApp. After issuing, download the .lic file and send it to them.</p>
        <form method="POST" action="{{ route('admin.licenses.issue') }}" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:8px; align-items:end;">
            @csrf
            <label style="font-size:0.8rem;">Machine ID<input name="machine_id" value="{{ old('machine_id') }}" placeholder="XXXXX-XXXXX-XXXXX-XXXXX" style="{{ $input }}" required></label>
            <label style="font-size:0.8rem;">Customer name<input name="customer_name" value="{{ old('customer_name') }}" style="{{ $input }}" required></label>
            <label style="font-size:0.8rem;">Customer code<input name="customer_code" value="{{ old('customer_code') }}" style="{{ $input }}" required></label>
            <label style="font-size:0.8rem;">Store account (sync)
                <select name="store_user_id" style="{{ $input }}">
                    <option value="">— none —</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}">{{ $store->name }} ({{ $store->email }})</option>
                    @endforeach
                </select></label>
            <label style="font-size:0.8rem;">Valid for
                <select name="days" style="{{ $input }}">
                    @foreach ($dayOptions as $value => $label)
                        <option value="{{ $value }}" @selected($value === 365)>{{ $label }}</option>
                    @endforeach
                </select></label>
            <label style="font-size:0.8rem;">Offline days (max 14)<input type="number" name="grace_days" value="7" min="1" max="14" style="{{ $input }}" required></label>
            <label style="font-size:0.8rem;">Max staff<input type="number" name="max_staff" min="1" placeholder="no limit" style="{{ $input }}"></label>
            <button type="submit" style="{{ $btn }} background:#2563eb; height:32px;" @disabled($problem)>Issue license</button>
        </form>
    </div>

    {{-- ---------------------------------------------------------------- seen online, not issued here --}}
    <div class="card" style="margin-bottom:18px;">
        <h3 style="margin:0 0 4px;">Seen online, not issued here</h3>
        <p style="color:#64748b; margin:0 0 10px; font-size:0.85rem;">Licenses made on your own PC with the license generator. The same customer code on several machines means a copied install.</p>
        <div class="table-responsive" style="overflow-x:auto;">
            <table class="table" style="min-width:800px; font-size:0.85rem;">
                <thead><tr><th>Customer code</th><th>License</th><th>Machine</th><th>IP</th><th>Last seen</th><th>Checks</th><th></th></tr></thead>
                <tbody>
                @forelse ($unregistered as $row)
                    <tr>
                        <td>{{ $row->customer_code }}</td>
                        <td><code>{{ $row->license_id }}</code></td>
                        <td><code>{{ $row->machine_id }}</code></td>
                        <td>{{ $row->ip }}</td>
                        <td>{{ $row->last_seen_at ? \Illuminate\Support\Carbon::parse($row->last_seen_at)->diffForHumans() : '' }}</td>
                        <td>{{ $row->hits }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.licenses.seen') }}" style="display:inline-flex; gap:4px;">
                                @csrf
                                <input type="hidden" name="license_id" value="{{ $row->license_id }}">
                                <input type="hidden" name="customer_code" value="{{ $row->customer_code }}">
                                @if (isset($revokedSeen[$row->license_id]))
                                    <input type="hidden" name="action" value="restore">
                                    <button type="submit" style="{{ $btn }} background:#10b981;">Activate</button>
                                @else
                                    <input type="hidden" name="action" value="revoke">
                                    <input name="reason" placeholder="Reason" style="{{ $input }} width:120px;">
                                    <button type="submit" style="{{ $btn }} background:#ef4444;">Deactivate</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:#64748b;">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ---------------------------------------------------------------- history --}}
    <div class="card">
        <h3 style="margin:0 0 12px;">Recent decisions</h3>
        <table class="table" style="font-size:0.85rem;">
            <thead><tr><th>Shop</th><th>Phone</th><th>Machine</th><th>Decision</th><th>When</th></tr></thead>
            <tbody>
            @forelse ($decided as $req)
                <tr>
                    <td>{{ $req->shop_name }}</td>
                    <td>{{ $req->phone }}</td>
                    <td><code>{{ $req->machine_id }}</code></td>
                    <td>
                        @if ($req->status === 'approved')
                            <span style="{{ $badge }} background:#d1fae5; color:#065f46;">Approved</span> {{ optional($req->issuedLicense)->customer_code }}
                        @else
                            <span style="{{ $badge }} background:#fee2e2; color:#b91c1c;">Rejected</span> {{ $req->reject_reason }}
                        @endif
                    </td>
                    <td>{{ optional($req->decided_at)->format('d M Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:#64748b;">Nothing yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</main>
@endsection
