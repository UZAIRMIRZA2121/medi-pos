@extends('layouts.app')

@section('content')
<main class="page-content">
  <div class="page" id="page-store-settings">
    
    <div style="max-width: 600px; margin: 0 auto; margin-bottom: 20px;">
        <div class="tabs" style="display: flex; gap: 20px; border-bottom: 1px solid #e2e8f0;">
            <button class="tab-btn active" onclick="switchTab('store')" id="btn-store" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid #0066cc; cursor: pointer; font-weight: 500; color: #0066cc; font-size: 14px;">Store Settings</button>
            <button class="tab-btn" onclick="switchTab('invoice')" id="btn-invoice" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; font-weight: 500; color: #64748b; font-size: 14px;">Invoice Print Settings</button>
            <button class="tab-btn" onclick="switchTab('package')" id="btn-package" style="padding: 10px 15px; background: none; border: none; border-bottom: 2px solid transparent; cursor: pointer; font-weight: 500; color: #64748b; font-size: 14px;">My Package</button>
        </div>
    </div>

    <!-- Store Settings Tab -->
    <div id="tab-store" class="tab-content" style="display: block;">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
          <div class="card-body" style="padding: 20px;">
            @if(session('success') && !session('invoice_success'))
              <div class="alert alert-success" style="padding: 10px; background: #d1fae5; color: #065f46; border-radius: 6px; margin-bottom: 20px;">
                {{ session('success') }}
              </div>
            @endif

            <form action="{{ route('settings.store.store') }}" method="POST">
              @csrf
              <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                <div class="form-group" style="flex: 1;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Tax (%)</label>
                  <input type="number" name="tax" class="input w-full" value="{{ old('tax', $settings->tax) }}" min="0" max="100" step="0.01" required>
                  @error('tax')
                    <span style="color: red; font-size: 12px;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="form-group" style="flex: 1;">
                  <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Default Discount (%)</label>
                  <input type="number" name="discount" class="input w-full" value="{{ old('discount', $settings->discount) }}" min="0" max="100" step="0.01" required>
                  @error('discount')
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

              <button type="submit" class="btn btn-primary" style="width: 100%;">Save Store Settings</button>
            </form>
          </div>
        </div>
    </div>
    
    <!-- Invoice Settings Tab -->
    <div id="tab-invoice" class="tab-content" style="display: none;">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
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
                      <input type="text" name="name" class="input w-full" value="{{ $printSetting->name ?? '' }}">
                  </div>
                  
                  <div class="form-group" style="margin-bottom: 15px;">
                      <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Store Description / Tagline</label>
                      <textarea name="desc" class="input w-full" rows="2">{{ $printSetting->desc ?? '' }}</textarea>
                  </div>

                  <div class="form-group" style="margin-bottom: 15px;">
                      <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Store Address</label>
                      <textarea name="address" class="input w-full" rows="2">{{ $printSetting->address ?? '' }}</textarea>
                  </div>

                  <div class="form-group" style="margin-bottom: 15px;">
                      <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Invoice Heading</label>
                      <input type="text" name="heading" class="input w-full" value="{{ $printSetting->heading ?? 'INVOICE' }}">
                  </div>
                  
                  <div class="form-group" style="margin-bottom: 15px;">
                      <label style="display: block; font-weight: 500; margin-bottom: 5px; text-transform: uppercase; font-size: 12px; color: #64748b;">Footer Text (Terms & Conditions)</label>
                      <textarea name="footer" class="input w-full" rows="3">{{ $printSetting->footer ?? '' }}</textarea>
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

                  <button type="submit" class="btn btn-primary" style="width: 100%;">Save Invoice Settings</button>
              </form>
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
function switchTab(tab) {
    const tabs = ['store', 'invoice', 'package'];
    
    tabs.forEach(t => {
        document.getElementById('tab-' + t).style.display = 'none';
        document.getElementById('btn-' + t).style.borderBottomColor = 'transparent';
        document.getElementById('btn-' + t).style.color = '#64748b';
    });
    
    document.getElementById('tab-' + tab).style.display = 'block';
    document.getElementById('btn-' + tab).style.borderBottomColor = '#0066cc';
    document.getElementById('btn-' + tab).style.color = '#0066cc';
}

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
});

// Optional: check if we should show invoice tab after submit
@if(session('invoice_success'))
    switchTab('invoice');
@endif
</script>
@endsection
