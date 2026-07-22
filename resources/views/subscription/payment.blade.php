<x-guest-layout>
    <style>
        /* Increase max-width for this specific page so it can be side-by-side */
        .auth-container { max-width: 800px !important; }
    </style>
    @php
        $isManuallyInactive = $lastSubscription && $lastSubscription->status === 'inactive' && $lastSubscription->end_date && now()->lessThanOrEqualTo($lastSubscription->end_date);
        
        $pendingAmount = 0;
        if (isset($storeUser) && $storeUser->package) {
            $pkg = $storeUser->package;
            $isRenewing = request()->has('renew') || ($lastSubscription && $lastSubscription->status !== 'pending');
            
            if ($isRenewing) {
                if ($storeUser->monthly_hosting_fee > 0) {
                    $pendingAmount = $storeUser->monthly_hosting_fee;
                } elseif ($pkg->billing_type === 'one_time') {
                    $pendingAmount = $pkg->hosting_fee ?? 0;
                } else {
                    $pendingAmount = $pkg->price;
                }
            } else {
                $pendingAmount = $pkg->price;
                if ($pkg->hosting_fee_type === 'mandatory') {
                    $pendingAmount += ($pkg->hosting_fee ?? 0);
                }
            }
        }
    @endphp

    <div style="text-align: center; margin-bottom: 20px;">
        <h2 style="color: #ef4444; font-weight: 700; font-size: 1.5rem; margin-bottom: 5px;">
            {{ $isManuallyInactive ? 'Account Inactive' : 'Subscription Inactive' }}
        </h2>
        @if($isManuallyInactive)
            <p style="color: #64748b; font-size: 1rem; font-weight: 500; line-height: 1.5;">
                Your account is inactive right now. Please contact administrative support on WhatsApp: <br>
                <a href="https://wa.me/923086452242" target="_blank" style="color: #25D366; text-decoration: none; font-weight: bold; display: inline-flex; align-items: center; gap: 5px; margin-top: 5px;">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.487-1.761-1.663-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    03086452242
                </a>
            </p>
        @elseif($storeUser->package_id && $lastSubscription)
            <p style="color: #64748b; font-size: 0.9rem;">
                Your <strong>{{ $storeUser->package->name ?? 'Package' }}</strong> subscription 
                @if($lastSubscription->end_date && now()->greaterThan($lastSubscription->end_date))
                    expired on <strong style="color:#ef4444;">{{ \Carbon\Carbon::parse($lastSubscription->end_date)->format('M d, Y') }}</strong>.
                @else
                    is currently inactive.
                @endif
                Please upload a new payment proof to renew.
            </p>
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; padding: 12px; border-radius: 6px; font-size: 1.1rem; font-weight: 600; margin-top: 10px;">
                Pending Amount: PKR {{ number_format($pendingAmount, 2) }}
            </div>
        @elseif($storeUser->package_id)
            <p style="color: #64748b; font-size: 0.9rem;">
                You have selected the <strong>{{ $storeUser->package->name ?? 'Package' }}</strong>. Please complete your payment to activate it.
            </p>
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; padding: 12px; border-radius: 6px; font-size: 1.1rem; font-weight: 600; margin-top: 10px;">
                Pending Amount: PKR {{ number_format($pendingAmount, 2) }}
            </div>
        @else
            <p style="color: #64748b; font-size: 0.9rem;">Your store is currently locked because you do not have an active subscription.</p>
        @endif
    </div>

    @if(session('success'))
        <div style="background-color: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; text-align: center;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background-color: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; text-align: center;">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background-color: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($isManuallyInactive)
        <div style="text-align: center; margin-top: 15px;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-primary" style="width: 100%;">Logout</button>
            </form>
        </div>
    @elseif($paymentRequest && $paymentRequest->status === 'pending')
        <div style="background-color: #fef3c7; color: #92400e; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; text-align: center; border: 1px solid #fcd34d;">
            <strong>Under Review</strong><br>
            You have uploaded a payment proof. Our admin will review and activate your subscription shortly. Please check back later.
        </div>
        
        <div style="text-align: center; margin-top: 15px;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost" style="width: 100%;">Logout</button>
            </form>
        </div>
    @else
        @if($paymentRequest && $paymentRequest->status === 'rejected')
            <div style="background-color: #fee2e2; color: #b91c1c; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; border: 1px solid #fca5a5;">
                <strong>Payment Rejected</strong><br>
                {{ $paymentRequest->admin_feedback ?? 'Your payment proof was rejected. Please try again.' }}
            </div>
        @endif

        <div style="display: flex; flex-wrap: wrap; gap: 20px;">
            <div style="flex: 1; min-width: 250px;">
                    <div id="instructionBox" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
                        <h4 style="margin: 0 0 10px 0; font-size: 1rem; color: #1e293b;">Payment Instructions</h4>
                        <ul style="margin: 0; padding-left: 15px; color: #475569; font-size: 0.9rem; line-height: 1.5;">
                            <li>Please pay the required amount for your selected package to our bank or mobile account.</li>
                            <li><strong>JazzCash:</strong> 0308-6452242 (Uzair Anwar)</li>
                            <li style="margin-top: 5px;">Take a screenshot of the successful transaction and upload it.</li>
                        </ul>
                    </div>

                    @php
                        $hasStaticPackageQR = isset($storeUser) && $storeUser->package && $storeUser->package->qr_code && (!isset($packages) || $packages->count() == 0);
                        $staticQrSrc = $hasStaticPackageQR ? asset('storage/' . $storeUser->package->qr_code) : '';
                    @endphp
                    <div id="qrCodeContainer" style="display: {{ $hasStaticPackageQR ? 'block' : 'none' }}; text-align: center; border: 1px dashed #cbd5e1; padding: 15px; border-radius: 6px; background: #fff;">
                        <h5 style="margin: 0 0 10px 0; font-size: 0.9rem; color: #64748b;">Scan to Pay</h5>
                        <img id="qrCodeImage" src="{{ $staticQrSrc }}" alt="Bank QR Code" style="max-width: 100%; max-height: 300px; object-fit: contain; border-radius: 4px;">
                    </div>
                </div>

            <div style="flex: 1; min-width: 250px;">
                <form method="POST" action="{{ route('subscription.payment.upload') }}" enctype="multipart/form-data">
                    @csrf

                    @if(isset($packages) && $packages->count() > 0)
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Select Package *</label>
                            <select name="package_id" id="packageSelect" class="input" required style="padding: 8px; width: 100%;">
                                <option value="" data-price="0" data-hosting-fee="0" data-hosting-type="none" data-qrcode="">-- Choose a Package --</option>
                                @foreach($packages as $pkg)
                                    <option value="{{ $pkg->id }}" 
                                        data-price="{{ $pkg->price }}" 
                                        data-hosting-fee="{{ $pkg->hosting_fee }}" 
                                        data-hosting-type="{{ $pkg->hosting_fee_type }}" 
                                        data-qrcode="{{ $pkg->qr_code ? asset('storage/' . $pkg->qr_code) : '' }}">
                                        {{ $pkg->name }} - PKR {{ number_format($pkg->price, 2) }} / {{ str_replace('_', ' ', $pkg->billing_type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div id="dynamicPriceDisplay" style="display: none; background: #eff6ff; border: 2px dashed #3b82f6; color: #1e3a8a; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
                            <div style="font-size: 1rem; color: #64748b; font-weight: 600; margin-bottom: 5px;" id="dynamicPriceLabel">Required Amount</div>
                            <div style="font-size: 2rem; font-weight: 800; color: #2563eb;">
                                PKR <span id="dynamicPriceValue">0.00</span>
                            </div>
                            
                            <div id="hostingNotice" style="display: none; font-size: 0.85rem; color: #3b82f6; margin-top: 8px; font-weight: 500;">
                                Includes mandatory PKR <span id="mandatoryHostingFee">0</span>/month for cloud hosting.
                            </div>

                            <div id="optionalHostingContainer" style="display: none; margin-top: 15px; border-top: 1px solid #bfdbfe; padding-top: 12px; text-align: left;">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 0.95rem; color: #1e293b; font-weight: 500;">
                                    <input type="checkbox" name="includes_hosting" id="includesHostingCheckbox" value="1" style="width: 18px; height: 18px;">
                                    Add Cloud Hosting Access (PKR <span id="optionalHostingFee">0</span> / month)
                                </label>
                            </div>
                        </div>

                        <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                const packageSelect = document.getElementById('packageSelect');
                                const dynamicPriceDisplay = document.getElementById('dynamicPriceDisplay');
                                const dynamicPriceValue = document.getElementById('dynamicPriceValue');
                                
                                const qrCodeContainer = document.getElementById('qrCodeContainer');
                                const qrCodeImage = document.getElementById('qrCodeImage');
                                
                                const hostingNotice = document.getElementById('hostingNotice');
                                const mandatoryHostingFeeSpan = document.getElementById('mandatoryHostingFee');
                                
                                const optionalHostingContainer = document.getElementById('optionalHostingContainer');
                                const optionalHostingFeeSpan = document.getElementById('optionalHostingFee');
                                const includesHostingCheckbox = document.getElementById('includesHostingCheckbox');

                                let basePrice = 0;
                                let hostingFee = 0;
                                let hostingType = 'none';

                                function updatePriceDisplay() {
                                    let total = basePrice;
                                    
                                    if (hostingType === 'mandatory') {
                                        total += hostingFee;
                                        hostingNotice.style.display = 'block';
                                        mandatoryHostingFeeSpan.textContent = hostingFee.toLocaleString('en-US');
                                        optionalHostingContainer.style.display = 'none';
                                    } else if (hostingType === 'optional') {
                                        hostingNotice.style.display = 'none';
                                        optionalHostingContainer.style.display = 'block';
                                        optionalHostingFeeSpan.textContent = hostingFee.toLocaleString('en-US');
                                        
                                        if (includesHostingCheckbox.checked) {
                                            total += hostingFee;
                                        }
                                    } else {
                                        hostingNotice.style.display = 'none';
                                        optionalHostingContainer.style.display = 'none';
                                    }

                                    if (total > 0) {
                                        dynamicPriceDisplay.style.display = 'block';
                                        dynamicPriceValue.textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    } else {
                                        dynamicPriceDisplay.style.display = 'none';
                                    }
                                }

                                if (packageSelect) {
                                    packageSelect.addEventListener('change', function() {
                                        const selectedOption = this.options[this.selectedIndex];
                                        
                                        basePrice = parseFloat(selectedOption.getAttribute('data-price')) || 0;
                                        hostingFee = parseFloat(selectedOption.getAttribute('data-hosting-fee')) || 0;
                                        hostingType = selectedOption.getAttribute('data-hosting-type') || 'none';
                                        const qrCode = selectedOption.getAttribute('data-qrcode') || '';

                                        // Reset checkbox on package change
                                        includesHostingCheckbox.checked = false;
                                        
                                        // QR Code Logic
                                        if (qrCode) {
                                            qrCodeImage.src = qrCode;
                                            qrCodeContainer.style.display = 'block';
                                        } else {
                                            qrCodeImage.src = '';
                                            qrCodeContainer.style.display = 'none';
                                        }
                                        
                                        updatePriceDisplay();
                                    });
                                }

                                if (includesHostingCheckbox) {
                                    includesHostingCheckbox.addEventListener('change', updatePriceDisplay);
                                }
                            });
                        </script>
                    @endif

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Payment Method *</label>
                        <select name="payment_method" id="paymentMethodSelect" class="input" required style="padding: 8px; width: 100%;">
                            <option value="">-- Select Method --</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">EasyPaisa</option>
                            <option value="bank">Bank Transfer</option>
                        </select>
                    </div>

                    <div id="senderDetailsContainer" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                        <div class="form-group" id="bankNameGroup" style="display: none; margin-bottom: 15px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Sender Bank Name *</label>
                            <input type="text" name="sender_bank_name" id="senderBankName" class="input" style="padding: 8px; width: 100%;" placeholder="e.g. Meezan Bank">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Sender Account Name *</label>
                            <input type="text" name="sender_account_name" id="senderAccountName" class="input" style="padding: 8px; width: 100%;" placeholder="e.g. John Doe">
                        </div>

                        <div class="form-group">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Sender Account Number *</label>
                            <input type="text" name="sender_account_number" id="senderAccountNumber" class="input" style="padding: 8px; width: 100%;" placeholder="e.g. 03001234567 or IBAN">
                        </div>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const paymentMethodSelect = document.getElementById('paymentMethodSelect');
                            const senderDetailsContainer = document.getElementById('senderDetailsContainer');
                            const bankNameGroup = document.getElementById('bankNameGroup');
                            
                            const senderBankName = document.getElementById('senderBankName');
                            const senderAccountName = document.getElementById('senderAccountName');
                            const senderAccountNumber = document.getElementById('senderAccountNumber');

                            if (paymentMethodSelect) {
                                paymentMethodSelect.addEventListener('change', function() {
                                    const method = this.value;
                                    
                                    if (method) {
                                        senderDetailsContainer.style.display = 'block';
                                        senderAccountName.required = true;
                                        senderAccountNumber.required = true;
                                        
                                        if (method === 'bank') {
                                            bankNameGroup.style.display = 'block';
                                            senderBankName.required = true;
                                        } else {
                                            bankNameGroup.style.display = 'none';
                                            senderBankName.required = false;
                                        }
                                    } else {
                                        senderDetailsContainer.style.display = 'none';
                                        senderAccountName.required = false;
                                        senderAccountNumber.required = false;
                                        senderBankName.required = false;
                                    }
                                });
                            }
                        });
                    </script>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Description / Transaction ID</label>
                        <textarea name="description" class="input" rows="2" style="padding: 8px; resize: vertical;" placeholder="Optional: Enter transaction ID or any notes"></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #1e293b;">Upload Payment Screenshot</label>
                        <input type="file" name="payment_proof" class="input" accept="image/*" required style="padding: 8px;" />
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; display: flex; justify-content: center; gap: 10px; margin-bottom: 10px;">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        Submit Payment Proof
                    </button>
                </form>
            </div>
        </div>

        <div style="text-align: center; margin-top: 15px; border-top: 1px solid #e2e8f0; padding-top: 15px;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost" style="width: 100%; color: #64748b;">Logout & Return Later</button>
            </form>
        </div>
    @endif
</x-guest-layout>
