{{-- Store Settings -> Backup tab. Expects $autoBackup (App\Services\Backup\AutoBackup). --}}
@php
    $isDesktop = $autoBackup->supported();
    $ab = $autoBackup->settings();
    $nextAt = $autoBackup->nextAt();
    $recent = $isDesktop ? $autoBackup->files(5) : [];
    $fmtSize = function ($bytes) {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1) . ' MB' : number_format($bytes / 1024, 0) . ' KB';
    };
@endphp
<style>
    .bk-wrap { max-width: 800px; margin: 0 auto; display: flex; flex-direction: column; gap: 18px; }
    .bk-card .card-header p { font-size: 13px; color: #64748b; margin: 4px 0 0; font-weight: 400; }
    .bk-body { padding: 18px 20px; }
    .bk-alert { padding: 10px 12px; border-radius: 6px; font-size: 13px; margin-bottom: 14px; line-height: 1.5; word-break: break-word; }
    .bk-alert.ok { background: #d1fae5; color: #065f46; }
    .bk-alert.bad { background: #fee2e2; color: #b91c1c; }
    .bk-status { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .bk-stat { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; }
    .bk-stat span { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 3px; }
    .bk-stat strong { font-size: 14px; color: #0f172a; word-break: break-word; }
    .bk-form { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px; }
    .bk-form label.bk-field { display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500; color: #334155; }
    .bk-form .bk-wide { grid-column: 1 / -1; }
    .bk-form input[type=text], .bk-form input[type=number], .bk-form select {
        padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff; color: #0f172a; width: 100%; box-sizing: border-box;
    }
    .bk-form small { color: #64748b; font-size: 12px; font-weight: 400; }
    .bk-form div.bk-field { display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 500; color: #334155; }
    .bk-folder-row { display: flex; gap: 8px; }
    .bk-folder-row input { flex: 1; min-width: 0; }
    .bk-folder-row .btn { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .bk-switch { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: #0f172a; cursor: pointer; }
    .bk-switch input { width: 18px; height: 18px; }
    .bk-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .bk-files { width: 100%; border-collapse: collapse; font-size: 13px; }
    .bk-files td { padding: 7px 4px; border-bottom: 1px solid #f1f5f9; }
    .bk-files td:last-child { text-align: right; color: #64748b; white-space: nowrap; }
    .bk-manual { display: flex; gap: 16px; flex-wrap: wrap; }
    .bk-box { flex: 1 1 250px; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; text-align: center; }
    .bk-box.danger { background: #fef2f2; border-color: #fca5a5; }
    .bk-box p { font-size: 12px; color: #64748b; margin: 12px 0 0; }
    @media (max-width: 640px) {
        .bk-form { grid-template-columns: 1fr; }
        .bk-body { padding: 14px; }
        .bk-actions .btn { flex: 1; justify-content: center; }
    }
</style>

<div id="tab-backup" class="tab-content" style="display: none;">
<div class="bk-wrap">
    @if(session('settings_tab') === 'backup' && session('success'))
        <div class="bk-alert ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bk-alert bad">{{ session('error') }}</div>
    @endif

    {{-- ------------------------------------------------------------ automatic backup --}}
    <div class="card bk-card">
        <div class="card-header">
            <div>
                <h3>Automatic Backup</h3>
                <p>MediPOS saves a full copy of your data on this computer after the time you choose.</p>
            </div>
        </div>
        <div class="bk-body">
            @if(!$isDesktop)
                <div class="bk-alert bad" style="margin:0;">Automatic backups are part of the desktop (offline) app. This server keeps its own backups.</div>
            @else
                <div class="bk-status">
                    <div class="bk-stat"><span>Status</span>
                        <strong style="color: {{ $ab['enabled'] ? '#059669' : '#b91c1c' }};">{{ $ab['enabled'] ? 'On · every ' . \App\Services\Backup\AutoBackup::INTERVALS[$ab['interval']] : 'Off' }}</strong></div>
                    <div class="bk-stat"><span>Last backup</span>
                        <strong>{{ $ab['last_backup_at'] ? date('d M Y, h:i A', $ab['last_backup_at']) : 'Not yet' }}</strong></div>
                    <div class="bk-stat"><span>Next backup</span>
                        <strong>{{ $nextAt === null ? '—' : ($nextAt <= time() ? 'Within a minute' : date('d M Y, h:i A', $nextAt)) }}</strong></div>
                </div>
                @if($ab['last_error'])
                    <div class="bk-alert bad">Last automatic backup failed: {{ $ab['last_error'] }}</div>
                @endif

                <form method="POST" action="{{ route('settings.backup.auto') }}" class="bk-form" id="bk-settings-form">
                    @csrf
                    <label class="bk-switch bk-wide">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $ab['enabled']))>
                        Take backups automatically
                    </label>
                    <label class="bk-field">Take a backup every
                        <select name="interval">
                            @foreach(\App\Services\Backup\AutoBackup::INTERVALS as $minutes => $label)
                                <option value="{{ $minutes }}" @selected((int) old('interval', $ab['interval']) === $minutes)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <small>Minimum 1 hour. Counted while MediPOS is open; if it was closed longer, the backup is taken right after opening.</small>
                    </label>
                    <label class="bk-field">Keep the last
                        <input type="number" name="keep" min="1" max="365" value="{{ old('keep', $ab['keep']) }}">
                        <small>Older backups made by MediPOS in this folder are deleted.</small>
                    </label>
                    <div class="bk-field bk-wide">
                        <label for="bk-folder">Save backups in this folder</label>
                        <div class="bk-folder-row">
                            <input type="text" id="bk-folder" name="folder" value="{{ old('folder', $ab['folder']) }}" placeholder="{{ \App\Services\Backup\AutoBackup::defaultFolder() }}">
                            @if(\App\Services\Backup\AutoBackup::canPickFolder())
                                <button type="button" class="btn btn-ghost" id="bk-browse" onclick="pickBackupFolder(this)">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                                    <span>Browse…</span>
                                </button>
                            @endif
                        </div>
                        <input type="hidden" name="backup_now" id="bk-backup-now" value="0">
                        <small>Click <strong>Browse…</strong> and choose a folder: it is saved and the first backup is made there at once. Safest is another drive (D:\…), a USB drive or a Google Drive / OneDrive folder, so a broken hard disk does not take the backups too.</small>
                    </div>
                    <div class="bk-actions bk-wide">
                        <button type="submit" class="btn btn-primary">Save settings</button>
                        <button type="submit" class="btn btn-ghost" form="backup-now-form">Backup now</button>
                    </div>
                </form>
                <form id="backup-now-form" method="POST" action="{{ route('settings.backup.now') }}">@csrf</form>

                @if($recent)
                    <h4 style="font-size: 14px; margin: 22px 0 6px;">Recent backups <small style="color:#64748b; font-weight:400;">in {{ $ab['folder'] }}</small></h4>
                    <table class="bk-files">
                        @foreach($recent as $file)
                            <tr><td>{{ $file['name'] }}</td><td>{{ $fmtSize($file['size']) }} · {{ date('d M Y, h:i A', $file['time']) }}</td></tr>
                        @endforeach
                    </table>
                @endif
            @endif
        </div>
    </div>

    {{-- ------------------------------------------------------------ manual download / restore --}}
    <div class="card bk-card">
        <div class="card-header">
            <div>
                <h3>Download &amp; Restore</h3>
                <p>{{ $isDesktop ? 'Download a .sqlite copy now, or restore a .sqlite backup or a .sql file from XAMPP / phpMyAdmin.' : 'Download a full .sql backup, or restore one.' }}</p>
            </div>
        </div>
        <div class="bk-body">
            <div class="bk-manual">
                <div class="bk-box">
                    <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="#0066cc" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <div style="margin-top: 10px;"><a href="{{ route('settings.backup.download') }}" class="btn btn-primary">Download Backup ({{ $isDesktop ? '.sqlite' : '.sql' }})</a></div>
                    <p>A file with your data up to this moment.</p>
                </div>
                <div class="bk-box danger">
                    <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="#dc2626" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <form id="restore-form" action="{{ route('settings.backup.restore') }}" method="POST" enctype="multipart/form-data" style="margin-top: 10px;">
                        @csrf
                        <input type="file" name="backup_file" accept=".sql,.sqlite,.db" id="backup_file" style="display: none;" onchange="confirmRestore(this)">
                        <button type="button" class="btn btn-danger" onclick="document.getElementById('backup_file').click()">Upload &amp; Restore (.sql / .sqlite)</button>
                    </form>
                    <p>
                        @if($isDesktop)
                            <strong>.sqlite</strong> replaces all data with the backup. <strong>.sql</strong> merges: records in the file are restored, others are kept.
                        @else
                            <strong>Smart Sync:</strong> restoring merges data without deleting your existing records.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
// "Browse...": the desktop app opens the Windows folder dialog on this PC, then saves and backs up there.
function pickBackupFolder(btn) {
    const input = document.getElementById('bk-folder');
    const form = document.getElementById('bk-settings-form');
    const label = btn.querySelector('span');
    btn.disabled = true;
    label.textContent = 'Choose a folder in the window…';
    const body = new FormData();
    body.append('_token', form.querySelector('input[name=_token]').value);
    body.append('current', input.value);
    fetch(@json(route('settings.backup.pick-folder')), {
        method: 'POST', body, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(r => r.json().catch(() => ({ error: 'Unexpected answer (' + r.status + ')' })))
        .then(data => {
            if (data.folder) {
                input.value = data.folder;
                document.getElementById('bk-backup-now').value = '1';
                label.textContent = 'Saving…';
                form.submit();
                return;
            }
            btn.disabled = false;
            label.textContent = 'Browse…';
            if (data.error) {
                (window.Swal ? Swal.fire({ icon: 'error', title: 'Folder picker', text: data.error }) : alert(data.error));
            }
        })
        .catch(e => {
            btn.disabled = false;
            label.textContent = 'Browse…';
            alert('Folder picker failed: ' + e.message);
        });
}
</script>
