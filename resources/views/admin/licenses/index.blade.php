@extends('layouts.app')

@section('content')
@php
    $dayOptions = [30 => '1 month', 90 => '3 months', 180 => '6 months', 365 => '1 year', 730 => '2 years', 0 => 'Never expires'];
@endphp
<style>
    .lic-page { display: flex; flex-direction: column; gap: 18px; }
    .lic-head h1 { font-size: 20px; font-weight: 700; margin: 0; }
    .lic-head p { color: var(--text-muted); margin: 4px 0 0; font-size: 13px; }
    .lic-alert { padding: 11px 14px; border-radius: var(--radius-md, 8px); font-size: 13px; line-height: 1.5; border: 1px solid; }
    .lic-alert.ok { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
    .lic-alert.bad { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
    .lic-alert.warn { background: #fffbeb; color: #92400e; border-color: #fde68a; }
    .lic-alert code { background: rgba(0,0,0,.06); padding: 1px 5px; border-radius: 4px; }
    .lic-card .card-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .lic-card .card-header p { margin: 2px 0 0; font-size: 12px; color: var(--text-muted); font-weight: 400; }
    .lic-body { padding: 16px 18px; }
    .lic-empty { padding: 18px; color: var(--text-muted); font-size: 13px; }
    .lic-count { background: var(--danger); color: #fff; border-radius: 10px; padding: 1px 8px; font-size: 11px; margin-left: 6px; }

    .lic-req { border: 1px solid var(--border); border-radius: var(--radius-md, 8px); padding: 14px; }
    .lic-req + .lic-req { margin-top: 12px; }
    .lic-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px 18px; font-size: 13px; }
    .lic-meta span { display: block; color: var(--text-muted); font-size: 11px; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 2px; }
    .lic-meta strong { font-size: 15px; }
    .lic-note { margin-top: 10px; font-size: 13px; background: var(--surface2); padding: 8px 10px; border-radius: 6px; }
    .lic-hint { margin-top: 8px; font-size: 12px; }
    .lic-hint.info { color: #1e40af; } .lic-hint.warn { color: #b45309; }

    .lic-form { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px 12px; margin-top: 14px; align-items: end; }
    .lic-form label { display: flex; flex-direction: column; gap: 4px; font-size: 12px; font-weight: 500; color: var(--text-muted); }
    .lic-form input, .lic-form select, .lic-inline input {
        width: 100%; box-sizing: border-box; padding: 8px 10px; font-size: 13px; color: var(--text);
        background: var(--surface); border: 1px solid var(--border); border-radius: 6px; min-height: 36px;
    }
    .lic-form .lic-actions { display: flex; gap: 8px; }
    .lic-form .lic-actions .btn { flex: 1; justify-content: center; min-height: 36px; }
    .lic-inline { display: flex; gap: 8px; align-items: center; margin-top: 10px; flex-wrap: wrap; }
    .lic-inline input { flex: 1 1 200px; max-width: 360px; }
    .btn-success { background: var(--success, #10b981); color: #fff; border-color: var(--success, #10b981); }

    .lic-table td code, .lic-meta code { font-size: 12px; white-space: nowrap; }
    .lic-table .lic-sub { display: block; color: var(--text-muted); font-size: 12px; margin-top: 2px; }
    .lic-table .lic-warn { display: block; color: #b91c1c; font-size: 11px; margin-top: 2px; }
    .lic-row-actions { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
    .lic-row-actions form { display: flex; gap: 6px; align-items: center; margin: 0; }
    .lic-row-actions input { width: 130px; padding: 5px 8px; font-size: 12px; border: 1px solid var(--border); border-radius: 6px; background: var(--surface); color: var(--text); }

    @media (max-width: 768px) {
        .lic-body { padding: 14px; }
        .lic-form { grid-template-columns: 1fr 1fr; }
        .lic-form .lic-wide, .lic-form .lic-actions { grid-column: 1 / -1; }
        .lic-inline input { max-width: none; }
        /* Tables become stacked cards */
        .lic-table thead { display: none; }
        .lic-table, .lic-table tbody, .lic-table tr, .lic-table td { display: block; width: 100%; box-sizing: border-box; }
        .lic-table { min-width: 0 !important; }
        .lic-table tr { border-bottom: 1px solid var(--border); padding: 10px 14px; }
        .lic-table td { border: none !important; padding: 4px 0 !important; display: flex; justify-content: space-between; gap: 12px; text-align: right; }
        .lic-table td::before { content: attr(data-label); color: var(--text-muted); font-size: 12px; text-align: left; flex-shrink: 0; }
        .lic-table td.lic-full { display: block; text-align: left; }
        .lic-table td.lic-full::before { display: block; margin-bottom: 6px; }
        .lic-table td.lic-empty-cell { display: block; text-align: left; }
        .lic-table td.lic-empty-cell::before { content: none; }
        .lic-row-actions input { flex: 1; width: auto; }
        .lic-row-actions form { flex: 1 1 100%; }
    }
    @media (max-width: 480px) {
        .lic-form { grid-template-columns: 1fr; }
    }
</style>

<main class="page-content">
<div class="lic-page">
    <div class="lic-head">
        <h1>Client Licenses</h1>
        <p>Requests from client PCs, licenses you issued, and licenses seen online</p>
    </div>

    @if (session('success'))
        <div class="lic-alert ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="lic-alert bad">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="lic-alert bad">{{ $errors->first() }}</div>
    @endif
    @if ($problem)
        <div class="lic-alert warn"><strong>Licenses cannot be issued yet:</strong> {{ $problem }}</div>
    @endif

    {{-- ---------------------------------------------------------------- pending requests --}}
    <div class="card lic-card">
        <div class="card-header">
            <h3>Pending requests @if ($pending->count())<span class="lic-count">{{ $pending->count() }}</span>@endif</h3>
        </div>
        @forelse ($pending as $req)
            @php($s = $req->suggestion)
            <div class="lic-body" style="{{ $loop->first ? '' : 'padding-top:0;' }}">
            <div class="lic-req">
                <div class="lic-meta">
                    <div><span>Shop</span><strong>{{ $req->shop_name }}</strong>
                        @if ($req->contact_name || $req->city)<div style="color:var(--text-muted);">{{ $req->contact_name }}{{ $req->contact_name && $req->city ? ' · ' : '' }}{{ $req->city }}</div>@endif</div>
                    <div><span>Phone</span>{{ $req->phone }}</div>
                    <div><span>Machine ID</span><code>{{ $req->machine_id }}</code></div>
                    <div><span>Sent</span>{{ $req->updated_at->format('d M Y, H:i') }}</div>
                    <div><span>IP · Version</span>{{ $req->ip }} · {{ $req->app_version ?: '-' }}</div>
                </div>
                @if ($req->note)
                    <div class="lic-note">{{ $req->note }}</div>
                @endif
                @if ($s['previous'])
                    <div class="lic-hint info">Earlier license for this {{ $s['previous']->machine_id === $req->machine_id ? 'PC' : 'phone number' }}: {{ $s['previous']->customer_name }} ({{ $s['previous']->customer_code }}), {{ $s['previous']->status }}.</div>
                @endif
                @if ($s['machine_has_active'])
                    <div class="lic-hint warn">This PC already has an active license. Approving gives it a new one (e.g. renewal).</div>
                @endif

                <form method="POST" action="{{ route('admin.licenses.approve', $req) }}" class="lic-form">
                    @csrf
                    <label>Customer name<input name="customer_name" value="{{ $s['customer_name'] }}" required></label>
                    <label>Customer code<input name="customer_code" value="{{ $s['customer_code'] }}" required></label>
                    <label class="lic-wide">Store account (sync)
                        <select name="store_user_id">
                            <option value="">— none —</option>
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}" @selected($s['store_user_id'] == $store->id)>{{ $store->name }} ({{ $store->email }})</option>
                            @endforeach
                        </select></label>
                    <label>Valid for
                        <select name="days">
                            @foreach ($dayOptions as $value => $label)
                                <option value="{{ $value }}" @selected($value === 365)>{{ $label }}</option>
                            @endforeach
                        </select></label>
                    <label>Offline days (max 14)<input type="number" name="grace_days" value="7" min="1" max="14" required></label>
                    <label>Max staff<input type="number" name="max_staff" min="1" placeholder="No limit"></label>
                    <div class="lic-actions"><button type="submit" class="btn btn-success" @disabled($problem)>Approve</button></div>
                </form>
                <form method="POST" action="{{ route('admin.licenses.reject', $req) }}" class="lic-inline">
                    @csrf
                    <input name="reason" placeholder="Reject reason (shown to the client)">
                    <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                </form>
            </div>
            </div>
        @empty
            <div class="lic-empty">No pending requests.</div>
        @endforelse
    </div>

    {{-- ---------------------------------------------------------------- issued licenses --}}
    <div class="card lic-card">
        <div class="card-header"><h3>Issued licenses</h3></div>
        <div class="table-wrap">
            <table class="table lic-table" style="min-width:860px;">
                <thead><tr><th>Customer</th><th>Machine</th><th>Issued</th><th>Expires</th><th>Last online</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($licenses as $lic)
                    @php($seen = $lastSeen[$lic->license_id] ?? null)
                    <tr>
                        <td data-label="Customer"><div><strong>{{ $lic->customer_name }}</strong>
                            <span class="lic-sub">{{ $lic->customer_code }}{{ $lic->storeUser ? ' · ' . $lic->storeUser->name : '' }}</span></div></td>
                        <td data-label="Machine"><div><code>{{ $lic->machine_id }}</code>
                            @if ($seen && $seen->machines > 1)<span class="lic-warn">Seen on {{ $seen->machines }} machines!</span>@endif</div></td>
                        <td data-label="Issued">{{ optional($lic->issued_at)->format('d M Y') }}</td>
                        <td data-label="Expires"><div>{{ $lic->expires_at ? $lic->expires_at->format('d M Y') : 'Never' }}
                            @if ($lic->isExpired())<span class="lic-warn">expired</span>@endif</div></td>
                        <td data-label="Last online">{{ $seen ? \Illuminate\Support\Carbon::parse($seen->last_seen_at)->diffForHumans() : 'never' }}</td>
                        <td data-label="Status"><div>
                            @if ($lic->isActive())
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-danger">Deactivated</span>
                                @if ($lic->revoke_reason)<span class="lic-sub">{{ $lic->revoke_reason }}</span>@endif
                            @endif
                        </div></td>
                        <td data-label="Actions" class="lic-full">
                            <div class="lic-row-actions">
                                <a href="{{ route('admin.licenses.download', $lic) }}" class="btn btn-ghost btn-sm">Download .lic</a>
                                @if ($lic->isActive())
                                    <form method="POST" action="{{ route('admin.licenses.revoke', $lic) }}" onsubmit="return confirm('Deactivate this license? The client locks at its next online check.')">
                                        @csrf
                                        <input name="reason" placeholder="Reason">
                                        <button type="submit" class="btn btn-danger btn-sm">Deactivate</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.licenses.restore', $lic) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">Activate</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="lic-empty-cell" style="color:var(--text-muted);">No licenses issued yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($licenses->hasPages())<div class="lic-body">{{ $licenses->links() }}</div>@endif
    </div>

    {{-- ---------------------------------------------------------------- manual issue --}}
    <div class="card lic-card">
        <div class="card-header"><div><h3>Issue a license by Machine ID</h3>
            <p>For a client who sent the Machine ID by WhatsApp. After issuing, download the .lic file and send it to them.</p></div></div>
        <div class="lic-body" style="padding-top:2px;">
            <form method="POST" action="{{ route('admin.licenses.issue') }}" class="lic-form">
                @csrf
                <label class="lic-wide">Machine ID<input name="machine_id" value="{{ old('machine_id') }}" placeholder="XXXXX-XXXXX-XXXXX-XXXXX" required></label>
                <label>Customer name<input name="customer_name" value="{{ old('customer_name') }}" required></label>
                <label>Customer code<input name="customer_code" value="{{ old('customer_code') }}" required></label>
                <label class="lic-wide">Store account (sync)
                    <select name="store_user_id">
                        <option value="">— none —</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected(old('store_user_id') == $store->id)>{{ $store->name }} ({{ $store->email }})</option>
                        @endforeach
                    </select></label>
                <label>Valid for
                    <select name="days">
                        @foreach ($dayOptions as $value => $label)
                            <option value="{{ $value }}" @selected($value === (int) old('days', 365))>{{ $label }}</option>
                        @endforeach
                    </select></label>
                <label>Offline days (max 14)<input type="number" name="grace_days" value="{{ old('grace_days', 7) }}" min="1" max="14" required></label>
                <label>Max staff<input type="number" name="max_staff" value="{{ old('max_staff') }}" min="1" placeholder="No limit"></label>
                <div class="lic-actions"><button type="submit" class="btn btn-primary" @disabled($problem)>Issue license</button></div>
            </form>
        </div>
    </div>

    {{-- ---------------------------------------------------------------- seen online, not issued here --}}
    <div class="card lic-card">
        <div class="card-header"><div><h3>Seen online, not issued here</h3>
            <p>Licenses made on your own PC with the license generator. The same customer code on several machines means a copied install.</p></div></div>
        <div class="table-wrap">
            <table class="table lic-table" style="min-width:820px;">
                <thead><tr><th>Customer code</th><th>License</th><th>Machine</th><th>IP</th><th>Last seen</th><th>Checks</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($unregistered as $row)
                    <tr>
                        <td data-label="Customer code"><strong>{{ $row->customer_code }}</strong></td>
                        <td data-label="License"><code>{{ $row->license_id }}</code></td>
                        <td data-label="Machine"><code>{{ $row->machine_id }}</code></td>
                        <td data-label="IP">{{ $row->ip }}</td>
                        <td data-label="Last seen">{{ $row->last_seen_at ? \Illuminate\Support\Carbon::parse($row->last_seen_at)->diffForHumans() : '' }}</td>
                        <td data-label="Checks">{{ $row->hits }}</td>
                        <td data-label="Actions" class="lic-full">
                            <div class="lic-row-actions">
                                <form method="POST" action="{{ route('admin.licenses.seen') }}">
                                    @csrf
                                    <input type="hidden" name="license_id" value="{{ $row->license_id }}">
                                    <input type="hidden" name="customer_code" value="{{ $row->customer_code }}">
                                    @if (isset($revokedSeen[$row->license_id]))
                                        <input type="hidden" name="action" value="restore">
                                        <button type="submit" class="btn btn-success btn-sm">Activate</button>
                                    @else
                                        <input type="hidden" name="action" value="revoke">
                                        <input name="reason" placeholder="Reason">
                                        <button type="submit" class="btn btn-danger btn-sm">Deactivate</button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="lic-empty-cell" style="color:var(--text-muted);">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ---------------------------------------------------------------- history --}}
    <div class="card lic-card">
        <div class="card-header"><h3>Recent decisions</h3></div>
        <div class="table-wrap">
            <table class="table lic-table" style="min-width:640px;">
                <thead><tr><th>Shop</th><th>Phone</th><th>Machine</th><th>Decision</th><th>When</th></tr></thead>
                <tbody>
                @forelse ($decided as $req)
                    <tr>
                        <td data-label="Shop"><strong>{{ $req->shop_name }}</strong></td>
                        <td data-label="Phone">{{ $req->phone }}</td>
                        <td data-label="Machine"><code>{{ $req->machine_id }}</code></td>
                        <td data-label="Decision"><div>
                            @if ($req->status === 'approved')
                                <span class="badge badge-success">Approved</span> {{ optional($req->issuedLicense)->customer_code }}
                            @else
                                <span class="badge badge-danger">Rejected</span>
                                @if ($req->reject_reason)<span class="lic-sub">{{ $req->reject_reason }}</span>@endif
                            @endif
                        </div></td>
                        <td data-label="When">{{ optional($req->decided_at)->format('d M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="lic-empty-cell" style="color:var(--text-muted);">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</main>
@endsection
