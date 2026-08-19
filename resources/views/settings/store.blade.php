@extends('layouts.app')

@section('content')
<main class="page-content">
  <div class="page" id="page-store-settings">
    
    <div style="max-width: 800px; margin: 0 auto; margin-bottom: 20px;">
        <div class="tabs" style="display: flex; gap: 20px; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap;">
            <button class="tab-btn active" onclick="switchTab('store')" id="btn-store" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid #0066cc; cursor: pointer; font-weight: 500; color: #0066cc; font-size: 14px;">Store Settings</button>
            <button class="tab-btn" onclick="switchTab('invoice')" id="btn-invoice" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; font-weight: 500; color: #64748b; font-size: 14px;">Invoice Print Settings</button>
            <button class="tab-btn" onclick="switchTab('package')" id="btn-package" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; font-weight: 500; color: #64748b; font-size: 14px;">My Package</button>
            @if(config('app.env') === 'local')
            <button class="tab-btn" onclick="switchTab('update')" id="btn-update" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; font-weight: 500; color: #64748b; font-size: 14px;">Software Update</button>
            <button class="tab-btn" onclick="switchTab('backup')" id="btn-backup" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; font-weight: 500; color: #64748b; font-size: 14px;">Database Backup</button>
            @endif
        </div>
    </div>

    <!-- Store Settings Tab -->
    <div id="tab-store" class="tab-content" style="display: block;">
        <div class="card" style="max-width: 800px; margin: 0 auto;">
          <div class="card-body" style="padding: 20px;">
            @if(session('success') && !session('invoice_success'))
              <div class="alert alert-success" style="padding: 10px; background: #d1fae5; color: #065f46; border-radius: 6px; margin-bottom: 20px;">
                {{ session('success') }}
              </div>
            @endif

            <form action="{{ route('settings.store.store') }}" method="POST" enctype="multipart/form-data">
              @csrf
              <div style="display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Tax (%)</label>
                  <input type="number" name="tax" class="input w-full" value="{{ old('tax', $settings->tax) }}" min="0" max="100" step="0.01" required>
                  @error('tax')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Withholding Tax (%)</label>
                  <input type="number" name="withholding_tax" class="input w-full" value="{{ old('withholding_tax', $settings->withholding_tax ?? 0) }}" min="0" max="100" step="0.01" required>
                  @error('withholding_tax')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Default Sale Discount (%)</label>
                  <input type="number" name="discount" class="input w-full" value="{{ old('discount', $settings->discount) }}" min="0" max="100" step="0.01" required>
                  @error('discount')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Purchase Discount (%)</label>
                  <input type="number" name="purchase_discount" class="input w-full" value="{{ old('purchase_discount', $settings->purchase_discount ?? 0) }}" min="0" max="100" step="0.01" required>
                  @error('purchase_discount')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>
              </div>

              <div class="form-group" style="margin-bottom: 25px;">
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer; text-transform: uppercase; font-size: 12px; color: #64748b;">
                  <div class="custom-toggle">
                    <input type="checkbox" name="auto_print" value="1" {{ old('auto_print', $settings->auto_print) ? 'checked' : '' }}>
                    <span class="toggle-slider"></span>
                  </div>
                  Auto Print Thermal Receipt
                </label>
              </div>

              <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Monthly Opening Day</label>
                  <input type="number" name="day_opening" class="input w-full" value="{{ old('day_opening', $settings->day_opening ?? 1) }}" min="1" max="31" required>
                  @error('day_opening')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Monthly Closing Day</label>
                  <input type="number" name="day_closing" class="input w-full" value="{{ old('day_closing', $settings->day_closing ?? 30) }}" min="1" max="31" required>
                  @error('day_closing')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>
              </div>

              <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Daily Opening Time</label>
                  <input type="time" name="time_opening" class="input w-full" value="{{ old('time_opening', isset($settings->time_opening) ? \Carbon\Carbon::parse($settings->time_opening)->format('H:i') : '09:00') }}" required>
                  @error('time_opening')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="form-group" style="flex: 1; min-width: 200px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Daily Closing Time</label>
                  <input type="time" name="time_closing" class="input w-full" value="{{ old('time_closing', isset($settings->time_closing) ? \Carbon\Carbon::parse($settings->time_closing)->format('H:i') : '22:00') }}" required>
                  @error('time_closing')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>
              </div>

              <div class="form-group" style="margin-bottom: 25px;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Payment QR Code (Optional)</label>
                  @if(isset($settings->payment_qr_code))
                      <div style="margin-bottom: 10px; position: relative; display: inline-block;">
                          <img src="{{ asset('storage/' . $settings->payment_qr_code) }}" alt="QR Code" style="max-height: 100px; border-radius: 4px; border: 1px solid #e2e8f0; padding: 4px;">
                          <button type="button" onclick="confirmRemoveQrCode()" style="position: absolute; top: -8px; right: -8px; background: red; color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 14px; display: flex; align-items: center; justify-content: center; cursor: pointer; line-height: 1;" title="Remove QR Code">&times;</button>
                      </div>
                  @endif
                  <input type="file" name="payment_qr_code" class="input w-full" accept="image/*">
                  <small style="color: #64748b; font-size: 11px; display: block; margin-top: 4px;">Upload your payment QR code to be displayed on invoices.</small>
                  @error('payment_qr_code')
                      <span style="color: red; font-size: 12px; display: block; margin-top: 5px;">{{ $message }}</span>
                  @enderror
              </div>

              <!-- FBR Integration Settings -->
              <div style="display: none; margin-top: 30px; margin-bottom: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                  <h4 style="font-weight: 600; color: #1e293b; margin-bottom: 15px;">FBR POS Integration</h4>
                  
                  <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer; text-transform: uppercase; font-size: 12px; color: #64748b;">
                      <div class="custom-toggle">
                        <input type="checkbox" name="fbr_enabled" value="1" {{ old('fbr_enabled', $settings->fbr_enabled ?? false) ? 'checked' : '' }} onchange="document.getElementById('fbr-settings-fields').style.display = this.checked ? 'block' : 'none'">
                        <span class="toggle-slider"></span>
                      </div>
                      Enable FBR Integration
                    </label>
                  </div>

                  <div id="fbr-settings-fields" style="display: {{ old('fbr_enabled', $settings->fbr_enabled ?? false) ? 'block' : 'none' }}; padding: 15px; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                      <div class="form-group" style="flex: 1;">
                        <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">POS ID</label>
                        <input type="text" name="fbr_pos_id" class="input w-full" value="{{ old('fbr_pos_id', $settings->fbr_pos_id ?? '') }}" placeholder="Enter POS ID">
                      </div>

                      <div class="form-group" style="flex: 1;">
                        <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Mode</label>
                        <select name="fbr_mode" class="input w-full" style="padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px;">
                          <option value="sandbox" {{ (old('fbr_mode', $settings->fbr_mode ?? 'sandbox') == 'sandbox') ? 'selected' : '' }}>Sandbox (Test)</option>
                          <option value="live" {{ (old('fbr_mode', $settings->fbr_mode ?? 'sandbox') == 'live') ? 'selected' : '' }}>Live (Production)</option>
                        </select>
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">FBR Token / Password</label>
                      <input type="password" name="fbr_token" class="input w-full" value="{{ old('fbr_token', $settings->fbr_token ?? '') }}" placeholder="Enter FBR Token or Password">
                    </div>
                  </div>
              </div>

              @if(auth()->user()->allow_whatsapp_config)
              <!-- WhatsApp Integration Settings -->
              <div style="margin-top: 30px; margin-bottom: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                  <h4 style="font-weight: 600; color: #1e293b; margin-bottom: 15px;">WhatsApp Integration</h4>
                  
                  <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer; text-transform: uppercase; font-size: 12px; color: #64748b;">
                      <div class="custom-toggle">
                        <input type="checkbox" name="whatsapp_enabled" value="1" {{ old('whatsapp_enabled', $settings->whatsapp_enabled ?? false) ? 'checked' : '' }} onchange="document.getElementById('whatsapp-settings-fields').style.display = this.checked ? 'block' : 'none'">
                        <span class="toggle-slider"></span>
                      </div>
                      Enable WhatsApp Integration
                    </label>
                  </div>

                 
              </div>
              @endif

              <button type="submit" class="btn btn-primary" style="width: 100%;">Save Store Settings</button>
            </form>

            <!-- Form for deleting QR code -->
            <form id="remove-qr-form" action="{{ route('settings.store.qr.remove') }}" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
          </div>
        </div>
    </div>
    
    @if(config('app.env') === 'local')
    <!-- Backup Settings Tab -->
    <div id="tab-backup" class="tab-content" style="display: none;">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <div class="card-header" style="border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px;">
                <h3 style="font-size: 18px; font-weight: 600; color: #1e293b;">Database Backup</h3>
                <p style="font-size: 13px; color: #64748b; margin-top: 5px;">Download a full .sql or .sqlite backup of your entire database.</p>
            </div>
            <div class="card-body" style="padding: 20px;">
                @if(session('error'))
                    <div style="background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                        {{ session('error') }}
                    </div>
                @endif
                <div style="text-align: center; padding: 30px 10px;">
                    <div style="display: flex; justify-content: center; gap: 40px; flex-wrap: wrap;">
                        
                        <!-- Download Section -->
                        <div style="flex: 1; min-width: 250px; background: #f8fafc; padding: 25px; border-radius: 8px; border: 1px solid #e2e8f0;">
                            <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="#0066cc" stroke-width="1.5" style="margin-bottom: 15px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <br>
                            <a href="{{ route('settings.backup.download') }}" class="btn btn-primary" style="padding: 10px 20px; font-size: 14px;">Download Full Backup (.sql / .sqlite)</a>
                            <p style="font-size: 12px; color: #64748b; margin-top: 15px;">Generate a backup file containing your data up to exactly this moment.</p>
                        </div>
                        
                        <!-- Upload Section -->
                        <div style="flex: 1; min-width: 250px; background: #fef2f2; padding: 25px; border-radius: 8px; border: 1px solid #fca5a5;">
                            <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="#dc2626" stroke-width="1.5" style="margin-bottom: 15px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            <br>
                            <form id="restore-form" action="{{ route('settings.backup.restore') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="file" name="backup_file" accept=".sql,.sqlite,.db" id="backup_file" style="display: none;" onchange="confirmRestore(this)">
                                <button type="button" class="btn btn-danger" style="padding: 10px 20px; font-size: 14px;" onclick="document.getElementById('backup_file').click()">Upload & Restore (.sql / .sqlite)</button>
                            </form>
                                <p style="font-size: 12px; color: #3b82f6; margin-top: 15px;"><strong>Smart Sync:</strong> Restoring will safely merge data without deleting your existing records.</p>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Software Update Tab -->
    <div id="tab-update" class="tab-content" style="display: none;">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <div class="card-header" style="border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px;">
                <h3 style="font-size: 18px; font-weight: 600; color: #1e293b;">Software Update</h3>
                <p style="font-size: 13px; color: #64748b; margin-top: 5px;">Check for new features and updates for MediPOS.</p>
            </div>
            <div class="card-body" style="padding: 20px; text-align: center;">
                <div style="background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
                    <p style="font-size: 14px; color: #475569; margin-bottom: 5px;">Current Version</p>
                    <h2 style="font-size: 28px; font-weight: bold; color: #0f172a;" id="current-version-display">{{ env('APP_VERSION', '1.0.0') }}</h2>
                </div>

                <div id="update-status" style="margin-bottom: 20px; min-height: 50px;">
                    <!-- Update status messages will appear here -->
                </div>

                <button type="button" id="btn-check-update" class="btn btn-primary" style="padding: 12px 24px; font-size: 15px; font-weight: 600;" onclick="checkUpdate()">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle; margin-right:8px; margin-top:-2px;"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.59-9.21l-5.36 5.36"/></svg>
                    Check for Updates
                </button>

                <button type="button" id="btn-apply-update" class="btn btn-success" style="padding: 12px 24px; font-size: 15px; font-weight: 600; display: none;" onclick="applyUpdate()">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle; margin-right:8px; margin-top:-2px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download & Apply Update
                </button>
            </div>
        </div>
    </div>
    @endif
    
    <script>
    function checkUpdate() {
        const btn = document.getElementById('btn-check-update');
        const statusDiv = document.getElementById('update-status');
        const applyBtn = document.getElementById('btn-apply-update');
        
        btn.disabled = true;
        btn.innerHTML = 'Checking...';
        statusDiv.innerHTML = '<span style="color:#64748b;">Connecting to update server...</span>';
        applyBtn.style.display = 'none';

        fetch('{{ route('update.check') }}')
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = 'Check Again';
                
                if (data.success) {
                    if (data.has_update) {
                        statusDiv.innerHTML = `
                            <div style="background:#d1fae5; color:#065f46; padding:15px; border-radius:6px; text-align:left;">
                                <h4 style="margin:0 0 5px 0; font-weight:bold;">🎉 New Update Available: v${data.latest_version}</h4>
                                <p style="margin:0; font-size:13px;">${data.changelog}</p>
                            </div>
                        `;
                        applyBtn.style.display = 'inline-block';
                        btn.style.display = 'none';
                    } else {
                        statusDiv.innerHTML = `
                            <div style="background:#f8fafc; color:#334155; padding:10px; border-radius:6px;">
                                You are already running the latest version.
                            </div>
                        `;
                    }
                } else {
                    statusDiv.innerHTML = `<span style="color:#ef4444;">${data.message}</span>`;
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = 'Check for Updates';
                statusDiv.innerHTML = '<span style="color:#ef4444;">Error checking for updates. Please check your internet connection.</span>';
            });
    }

    function applyUpdate() {
        const btn = document.getElementById('btn-apply-update');
        const statusDiv = document.getElementById('update-status');
        
        btn.disabled = true;
        btn.innerHTML = 'Downloading & Installing... Please wait (do not close this page)';
        statusDiv.innerHTML = '<span style="color:#eab308; font-weight:bold;">Update in progress. This may take a minute or two...</span>';

        fetch('{{ route('update.apply') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                statusDiv.innerHTML = `<span style="color:#10b981; font-weight:bold;">${data.message}</span>`;
                btn.innerHTML = 'Update Successful!';
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                statusDiv.innerHTML = `<span style="color:#ef4444; font-weight:bold;">${data.message}</span>`;
                btn.disabled = false;
                btn.innerHTML = 'Try Again';
            }
        })
        .catch(err => {
            statusDiv.innerHTML = '<span style="color:#ef4444; font-weight:bold;">An unexpected error occurred during update.</span>';
            btn.disabled = false;
            btn.innerHTML = 'Try Again';
        });
    }

    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
        document.querySelectorAll('.tab-btn').forEach(el => {
            el.classList.remove('active');
            el.style.borderBottom = '2px solid transparent';
            el.style.color = '#64748b';
        });
        
        document.getElementById('tab-' + tabId).style.display = 'block';
        const btn = document.getElementById('btn-' + tabId);
        btn.classList.add('active');
        btn.style.borderBottom = '2px solid #0066cc';
        btn.style.color = '#0066cc';
    }

    function confirmRemoveQrCode() {
        Swal.fire({
            title: 'Remove QR Code?',
            text: "This will delete the QR code from your store settings.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('remove-qr-form').submit();
            }
        });
    }

    function confirmRestore(input) {
        if (input.files && input.files[0]) {
            Swal.fire({
                title: 'Smart Sync Confirmation',
                text: "This will merge your backup data with your current database. Records that are in the backup will be restored to their backed-up state. Records that are NOT in the backup will be kept safe. Do you want to proceed?",
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, sync database!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Syncing...',
                        text: 'Please wait while your database is being synced.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('restore-form').submit();
                } else {
                    input.value = ''; // Clear the input if cancelled
                }
            });
        }
    }
    </script>
    
    <!-- Invoice Settings Tab -->
    <div id="tab-invoice" class="tab-content" style="display: none;">
        <div style="display: flex; gap: 20px; max-width: 1000px; margin: 0 auto; align-items: flex-start; flex-wrap: wrap;">
            
            <div class="card" style="flex: 1; min-width: 300px;">
              <div class="card-body" style="padding: 20px;">
                  @if(session('success') && session('invoice_success'))
                      <div class="alert alert-success" style="padding: 10px; background: #d1fae5; color: #065f46; border-radius: 6px; margin-bottom: 20px;">
                          {{ session('success') }}
                      </div>
                  @endif
                  
                  <form method="POST" action="{{ route('settings.print.store') }}" enctype="multipart/form-data">
                      @csrf
                      
                      <div class="form-group" style="margin-bottom: 15px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Store Name (for invoice)</label>
                          <input type="text" name="name" class="input w-full" value="{{ $printSetting->name ?? '' }}" placeholder="Store Name">
                      </div>
                      
                      <div class="form-group" style="margin-bottom: 15px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Store Description / Tagline</label>
                          <textarea name="desc" class="input w-full" rows="2" placeholder="Description">{{ $printSetting->desc ?? '' }}</textarea>
                      </div>
    
                      <div class="form-group" style="margin-bottom: 15px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Store Address</label>
                          <textarea name="address" class="input w-full" rows="2" placeholder="Address">{{ $printSetting->address ?? '' }}</textarea>
                      </div>
    
                      <div class="form-group" style="margin-bottom: 15px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Invoice Heading</label>
                          <input type="text" name="heading" class="input w-full" value="{{ $printSetting->heading ?? 'INVOICE' }}" placeholder="INVOICE">
                      </div>
                      
                      <div class="form-group" style="margin-bottom: 15px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Footer Text (Terms & Conditions)</label>
                          <textarea name="footer" class="input w-full" rows="3" placeholder="Thank you!">{{ $printSetting->footer ?? '' }}</textarea>
                      </div>
    
                      <div class="form-group" style="margin-bottom: 20px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Logo</label>
                          @if(isset($printSetting) && $printSetting->logo)
                              <div style="margin-bottom: 10px;">
                                  <img src="{{ $printSetting->logo }}" alt="Logo" style="max-height: 50px;">
                              </div>
                          @endif
                          <input type="file" name="logo" class="input w-full" accept="image/*">
                      </div>

                      <div class="form-group" style="margin-bottom: 20px;">
                          <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Dosage Card Language (ادویات کارڈ کی زبان)</label>
                          <select name="dosage_card_lang" class="input w-full" style="height: 38px; padding: 0 10px; background: white; border: 1px solid #cbd5e1; border-radius: 6px;">
                              <option value="urdu" {{ (isset($printSetting) && $printSetting->dosage_card_lang === 'urdu') ? 'selected' : '' }}>Urdu (اردو)</option>
                              <option value="english" {{ (isset($printSetting) && $printSetting->dosage_card_lang === 'english') ? 'selected' : '' }}>English</option>
                          </select>
                      </div>
    
                      <button type="submit" class="btn btn-primary" style="width: 100%;">Save Invoice Settings</button>
                  </form>
              </div>
            </div>

            <!-- Live Preview -->
            <div class="card" style="width: 350px; background: #fff; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);">
                <div class="card-header" style="background: #f8fafc; padding: 15px; border-bottom: 1px solid #e2e8f0;">
                    <h4 style="margin: 0; font-size: 14px; font-weight: 600; color: #475569; text-align: center;">Live Invoice Preview</h4>
                </div>
                <div class="card-body" style="padding: 20px; display: flex; justify-content: center;">
                    <div id="invoice-preview" style="width: 100%; border: 1px solid #e2e8f0; padding: 15px; font-family: monospace; font-size: 12px; background: #fafafa; color: #000;">
                        <div style="text-align: center; border-bottom: 1px dashed #ccc; padding-bottom: 10px; margin-bottom: 10px;">
                            <img id="preview-logo" src="{{ $printSetting->logo ?? '' }}" style="max-height: 50px; display: {{ (isset($printSetting) && $printSetting->logo) ? 'inline-block' : 'none' }}; margin-bottom: 5px;">
                            <h3 id="preview-name" style="margin: 0; font-size: 16px;">{{ $printSetting->name ?? 'Store Name' }}</h3>
                            <div id="preview-desc" style="white-space: pre-line;">{{ $printSetting->desc ?? '' }}</div>
                            <div id="preview-address" style="white-space: pre-line; margin-top: 5px;">{{ $printSetting->address ?? '' }}</div>
                        </div>
                        <div style="text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 10px;" id="preview-heading">
                            {{ $printSetting->heading ?? 'INVOICE' }}
                        </div>
                        <div>
                            Invoice No: #0001<br>
                            Date: {{ date('Y-m-d') }}
                        </div>
                        <table style="width: 100%; margin-top: 10px; border-bottom: 1px dashed #ccc; padding-bottom: 10px; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 1px solid #ddd;">
                                    <th style="text-align: left; padding-bottom: 5px;">Item</th>
                                    <th style="text-align: right; padding-bottom: 5px;">Qty</th>
                                    <th style="text-align: right; padding-bottom: 5px;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="padding-top: 5px;">Sample Item 1</td>
                                    <td style="text-align: right; padding-top: 5px;">1</td>
                                    <td style="text-align: right; padding-top: 5px;">150.00</td>
                                </tr>
                                <tr>
                                    <td colspan="3"><div style="font-size:10px;font-style:italic;color:#555;padding-bottom:3px;">Dosage: 1 Morning, 1 Night</div></td>
                                </tr>
                                <tr>
                                    <td>Sample Item 2</td>
                                    <td style="text-align: right;">2</td>
                                    <td style="text-align: right;">300.00</td>
                                </tr>
                            </tbody>
                        </table>
                        <div style="text-align: right; margin-top: 10px; font-weight: bold; font-size: 13px;">
                            Total: 450.00
                        </div>
                        <div id="preview-footer" style="text-align: center; margin-top: 20px; white-space: pre-line; font-size: 11px;">{{ $printSetting->footer ?? 'Thank you!' }}</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    
    <!-- My Package Tab -->
    <div id="tab-package" class="tab-content" style="display: none;">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
          <div class="card-body" style="padding: 20px;">
              <h3 style="margin-top: 0; color: #1e293b; margin-bottom: 20px;">Subscription Details</h3>
              
              @if(isset($lastPaymentRequest) && $lastPaymentRequest->status === 'rejected')
                  <div style="background: #fee2e2; border: 1px solid #fca5a5; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                      <h4 style="margin: 0 0 5px 0; color: #b91c1c; font-size: 14px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                          Last Payment Rejected
                      </h4>
                      <p style="margin: 0; color: #991b1b; font-size: 13px; line-height: 1.5;">
                          <strong>Reason:</strong> {{ $lastPaymentRequest->admin_feedback ?? 'No reason provided.' }}<br>
                          Please review and submit your payment again.
                      </p>
                  </div>
              @endif
              
              <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                  <div style="margin-bottom: 10px;">
                      <span style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Current Plan</span>
                      <div style="font-size: 18px; font-weight: 700; color: #1e293b; margin-top: 5px;">
                          {{ isset($subscription) && $subscription->package ? $subscription->package->name : 'No Active Plan' }}
                      </div>
                  </div>
                  
                  @if(isset($subscription))
                      <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; padding-top: 10px; margin-top: 10px;">
                          <div>
                              <span style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Status</span>
                              <div style="font-size: 14px; font-weight: 600; color: {{ $subscription->status === 'active' ? '#10b981' : '#ef4444' }}; margin-top: 2px; text-transform: capitalize;">
                                  {{ $subscription->status }}
                              </div>
                          </div>
                          <div style="text-align: right;">
                              <span style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Expires On</span>
                              <div style="font-size: 14px; font-weight: 600; color: #1e293b; margin-top: 2px;">
                                  {{ $subscription->end_date ? \Carbon\Carbon::parse($subscription->end_date)->format('d M, Y') : 'Lifetime' }}
                              </div>
                          </div>
                      </div>
                  @else
                      <div style="color: #ef4444; font-size: 14px; margin-top: 10px; font-weight: 500;">
                          You currently do not have an active subscription.
                      </div>
                      <div style="margin-top: 15px;">
                          <a href="{{ route('subscription.payment', ['upgrade' => 1]) }}" class="btn btn-primary" style="display: inline-block; text-decoration: none;">Select a Package</a>
                      </div>
                  @endif
              </div>

              @if(isset($subscription))
                  <div style="margin-top: 30px; border-top: 2px dashed #cbd5e1; padding-top: 20px;">
                      <h4 style="color: #1e293b; margin-bottom: 15px;">Renew Your Package</h4>
                      
                      @php
                          $pkg = $subscription->package;
                          $renewalAmount = 0;
                          
                          if ($pkg->billing_type === 'one_time') {
                              $renewalAmount = $pkg->hosting_fee ?? 0;
                          } else {
                              $renewalAmount = $pkg->price;
                              if ($pkg->hosting_fee_type === 'mandatory') {
                                  $renewalAmount += ($pkg->hosting_fee ?? 0);
                              }
                          }
                      @endphp

                      <div style="display: flex; flex-wrap: wrap; gap: 20px;">
                          <div style="flex: 1; min-width: 250px;">
                              <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; padding: 12px; border-radius: 6px; font-size: 1.1rem; font-weight: 600; margin-bottom: 15px;">
                                  Renewal Amount: PKR {{ number_format($renewalAmount, 2) }}
                              </div>
                          
                              <div id="instructionBox" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
                                  <h4 style="margin: 0 0 10px 0; font-size: 1rem; color: #1e293b;">Payment Instructions</h4>
                                  <ul style="margin: 0; padding-left: 15px; color: #475569; font-size: 0.9rem; line-height: 1.5;">
                                      <li>Please pay the required amount for your selected package to our bank or mobile account.</li>
                                      <li><strong>JazzCash:</strong> 0308-6452242 (Uzair Anwar)</li>
                                      <li style="margin-top: 5px;">Take a screenshot of the successful transaction and upload it.</li>
                                  </ul>
                              </div>
          
                                  <div id="qrCodeContainer" style="text-align: center; border: 1px dashed #cbd5e1; padding: 15px; border-radius: 6px; background: #fff;">
                                      <h5 style="margin: 0 0 10px 0; font-size: 0.9rem; color: #64748b;">Scan to Pay</h5>
                                      <img id="qrCodeImage" src="{{ asset('storage/packages/renewpackagecode.jpg') }}" alt="Bank QR Code" style="max-width: 100%; max-height: 200px; object-fit: contain; border-radius: 4px;">
                                  </div>
                          </div>
          
                          <div style="flex: 1; min-width: 250px;">
                              <form method="POST" action="{{ route('subscription.payment.upload') }}" enctype="multipart/form-data">
                                  @csrf
                                  <input type="hidden" name="package_id" value="{{ $pkg->id }}">
          
                                  <div class="form-group" style="margin-bottom: 20px;">
                                      <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b; font-size: 12px; text-transform: uppercase;">Payment Method *</label>
                                      <select name="payment_method" id="settingsPaymentMethodSelect" class="input" required style="padding: 8px; width: 100%;">
                                          <option value="">-- Select Method --</option>
                                          <option value="jazzcash">JazzCash</option>
                                          <option value="easypaisa">EasyPaisa</option>
                                          <option value="bank">Bank Transfer</option>
                                      </select>
                                  </div>
          
                                  <div id="settingsSenderDetailsContainer" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                                      <div class="form-group" id="settingsBankNameGroup" style="display: none; margin-bottom: 15px;">
                                          <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b; font-size: 12px; text-transform: uppercase;">Sender Bank Name *</label>
                                          <input type="text" name="sender_bank_name" id="settingsSenderBankName" class="input" style="padding: 8px; width: 100%;" placeholder="e.g. Meezan Bank">
                                      </div>
                                      
                                      <div class="form-group" style="margin-bottom: 15px;">
                                          <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b; font-size: 12px; text-transform: uppercase;">Sender Account Name *</label>
                                          <input type="text" name="sender_account_name" id="settingsSenderAccountName" class="input" style="padding: 8px; width: 100%;" placeholder="e.g. John Doe">
                                      </div>
          
                                      <div class="form-group">
                                          <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b; font-size: 12px; text-transform: uppercase;">Sender Account Number *</label>
                                          <input type="text" name="sender_account_number" id="settingsSenderAccountNumber" class="input" style="padding: 8px; width: 100%;" placeholder="e.g. 03001234567 or IBAN">
                                      </div>
                                  </div>
          
                                  <div class="form-group" style="margin-bottom: 20px;">
                                      <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b; font-size: 12px; text-transform: uppercase;">Description / Transaction ID</label>
                                      <textarea name="description" class="input" rows="2" style="padding: 8px; resize: vertical; width: 100%;" placeholder="Optional: Enter transaction ID or any notes"></textarea>
                                  </div>
          
                                  <div class="form-group" style="margin-bottom: 20px;">
                                      <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b; font-size: 12px; text-transform: uppercase;">Upload Payment Screenshot</label>
                                      <input type="file" name="payment_proof" class="input" accept="image/*" required style="padding: 8px; width: 100%;" />
                                  </div>
          
                                  <button type="submit" class="btn btn-primary" style="width: 100%; display: flex; justify-content: center; gap: 10px; margin-bottom: 10px;">
                                      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                      Submit Renewal Proof
                                  </button>
                                  
                                  <a href="{{ route('subscription.payment', ['upgrade' => 1]) }}" style="display: block; text-align: center; color: #0066cc; font-size: 14px; text-decoration: none; margin-top: 15px;">
                                      Want to upgrade to a different package instead?
                                  </a>
                              </form>
                          </div>
                      </div>
                  </div>
              @endif
          </div>
        </div>
    </div>

  </div>
</main>

<script>


document.addEventListener('DOMContentLoaded', function() {
    const settingsPaymentMethodSelect = document.getElementById('settingsPaymentMethodSelect');
    const settingsSenderDetailsContainer = document.getElementById('settingsSenderDetailsContainer');
    const settingsBankNameGroup = document.getElementById('settingsBankNameGroup');
    
    const settingsSenderBankName = document.getElementById('settingsSenderBankName');
    const settingsSenderAccountName = document.getElementById('settingsSenderAccountName');
    const settingsSenderAccountNumber = document.getElementById('settingsSenderAccountNumber');

    if (settingsPaymentMethodSelect) {
        settingsPaymentMethodSelect.addEventListener('change', function() {
            const method = this.value;
            
            if (method) {
                settingsSenderDetailsContainer.style.display = 'block';
                settingsSenderAccountName.required = true;
                settingsSenderAccountNumber.required = true;
                
                if (method === 'bank') {
                    settingsBankNameGroup.style.display = 'block';
                    settingsSenderBankName.required = true;
                } else {
                    settingsBankNameGroup.style.display = 'none';
                    settingsSenderBankName.required = false;
                }
            } else {
                settingsSenderDetailsContainer.style.display = 'none';
                settingsSenderAccountName.required = false;
                settingsSenderAccountNumber.required = false;
                settingsSenderBankName.required = false;
            }
        });
    }

    // Invoice Preview Logic
    const inputName = document.querySelector('input[name="name"]');
    const inputDesc = document.querySelector('textarea[name="desc"]');
    const inputAddress = document.querySelector('textarea[name="address"]');
    const inputHeading = document.querySelector('input[name="heading"]');
    const inputFooter = document.querySelector('textarea[name="footer"]');
    const inputLogo = document.querySelector('input[name="logo"]');
    
    if (inputName) {
        inputName.addEventListener('input', e => document.getElementById('preview-name').innerText = e.target.value || 'Store Name');
    }
    if (inputDesc) {
        inputDesc.addEventListener('input', e => document.getElementById('preview-desc').innerText = e.target.value);
    }
    if (inputAddress) {
        inputAddress.addEventListener('input', e => document.getElementById('preview-address').innerText = e.target.value);
    }
    if (inputHeading) {
        inputHeading.addEventListener('input', e => document.getElementById('preview-heading').innerText = e.target.value || 'INVOICE');
    }
    if (inputFooter) {
        inputFooter.addEventListener('input', e => document.getElementById('preview-footer').innerText = e.target.value);
    }
    if (inputLogo) {
        inputLogo.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('preview-logo');
                    img.src = e.target.result;
                    img.style.display = 'inline-block';
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
});

// Optional: check if we should show invoice tab after submit
@if(session('invoice_success'))
    switchTab('invoice');
@endif
</script>
@endsection
