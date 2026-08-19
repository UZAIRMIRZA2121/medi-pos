@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- POS -->
    <style>
      @media (max-width: 1024px) {
        .pos-top-grid, .pos-main-grid { grid-template-columns: 1fr !important; }
        .pos-action-grid { grid-template-columns: 1fr !important; }
        .pos-layout { grid-template-columns: 1fr !important; }
      }
      @media (max-width: 600px) {
        .pos-action-grid { grid-template-columns: 1fr !important; }
      }
      .pos-search-input {
        padding-right: 84px !important;
        height: 54px;
        font-size: 16px;
        padding-left: 45px;
        border-radius: var(--radius);
      }
      .pos-search-box .search-icon {
        width: 20px;
        height: 20px;
        left: 15px;
      }
      .pos-search-voice {
        width: 32px;
        height: 32px;
        top: 11px;
      }
      .pos-search-voice svg {
        width: 20px;
        height: 20px;
      }
      .pos-search-clear {
        width: 24px;
        height: 24px;
        font-size: 16px;
        right: 12px;
        top: 15px;
      }
      .dropdown-item-hover:hover {
        background: var(--primary-light) !important;
      }
      .cart-row:focus {
        background: var(--primary-light) !important;
        outline: none;
      }
    </style>
    <div class="page" id="page-pos">
      <div class="pos-layout">

        <!-- LEFT: Medicine browser + Cart -->
        <div class="pos-left">

          <!-- TOP ROW: Search/Categories (Left) and Customer/Notes (Right) -->
          <div class="pos-top-grid">
            <!-- Search & Filter bar -->
            <div class="card pos-search-card" style="margin-bottom: 0;">
              <div class="pos-topbar" style="display: flex; gap: 10px;">
                <div class="pos-search-box" style="flex: 1;">
                  <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  <input type="text" id="posSearch" class="pos-search-input" placeholder="Search medicine by name, generic or barcode..."/>
                  <button type="button" class="pos-search-voice" id="posSearchCamera" onclick="openScannerModal()" title="Scan QR / Barcode" style="right: 56px; color: var(--primary);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                  </button>
                  <button type="button" class="pos-search-voice" id="posSearchVoice" onclick="startVoiceSearch()" title="Search by Voice">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                  </button>
                  <button type="button" class="pos-search-clear hidden" id="posSearchClear" onclick="clearPosSearch()">×</button>
                  <div id="posSearchDropdown" class="hidden" style="position: absolute; top: 100%; left: 0; right: 0; max-height: 300px; overflow-y: auto; background: var(--surface); z-index: 1000; border: 1px solid var(--border); border-radius: var(--radius-sm); box-shadow: var(--shadow-md); margin-top: 4px;"></div>
                </div>
                <div style="width: 200px;">
                  <input type="text" id="posCustomerName" class="pos-search-input" placeholder="Customer Name" style="padding-left: 15px;"/>
                </div>
              </div>
            </div>

            <!-- Notes + Customer row -->
            <div class="card" style="margin-bottom: 0;">
              <div class="pos-bottom-row" style="display: flex; gap: 15px; align-items: flex-start;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                  <label>Customer</label>
                  <div style="display: flex; gap: 4px;">
                    <select id="posCustomer" class="input" style="flex: 1;" onchange="renderCartSummary()">
                      <option value="">Walk-in Customer</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline" style="padding: 0 10px;" onclick="showCustomerHistory()" title="Customer History">
                      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                      </svg>
                    </button>
                    <button type="button" id="posQuickCustomerBtn" class="btn btn-sm btn-outline" style="padding: 0 10px;" onclick="openQuickCustomerModal()" title="Quick Add Customer">+</button>
                  </div>
                </div>
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                  <label>Payment Method</label>
                  <select id="posPayment" class="input">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="online">Online Payment</option>
                  </select>
                </div>
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                  <label>Invoice Notes</label>
                  <input type="text" id="posNotes" class="input" placeholder="Optional notes..."/>
                </div>
              </div>
            </div>
          </div>

          <div class="pos-main-grid" style="grid-template-columns: 1fr !important;">

            <!-- Cart -->
            <div class="card" style="display: flex; flex-direction: column; height: 100%;">
              <div class="card-header">
                <h3>Cart Items</h3>
                <span id="cartBadge" class="badge badge-primary">0 items</span>
              </div>
              <div class="table-wrap" style="flex: 1; overflow-y: auto; max-height: 400px;">
                <table class="table" id="cartTable">
                  <thead><tr><th>Medicine</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr></thead>
                  <tbody id="cartTbody"><tr><td colspan="5" class="empty-cell">Cart is empty — click any medicine above to add</td></tr></tbody>
                </table>
              </div>
            </div>
          </div>



        </div>

        <!-- RIGHT: Bill Summary -->
        <div class="pos-right">
          <div class="card pos-summary">
            <div class="card-header"><h3>Bill Summary</h3></div>
            <div class="summary-rows">
              <div class="sum-row"><span>Total Items</span><span id="sumItems">0</span></div>
              <div class="sum-row"><span>Subtotal</span><span id="sumSubtotal">PKR 0.00</span></div>
              <div class="sum-row">
                <span>Discount (%)</span>
                <input type="number" id="posDiscount" class="input input-sm" value="{{ $settings->discount ?? 0 }}" min="0" max="100" style="width:70px"/>
              </div>
              <div class="sum-row">
                <span>Tax (%)</span>
                <input type="number" id="posTax" class="input input-sm" value="{{ $settings->tax ?? 0 }}" min="0" max="100" style="width:70px"/>
              </div>
              <div class="sum-row sum-total"><span>Grand Total</span><span id="sumGrandTotal">PKR 0.00</span></div>
              <div class="sum-row">
                <span>Paid Amount</span>
                <input type="number" id="posPaid" class="input input-sm" value="0" min="0" style="width:100px"/>
              </div>
              <div class="sum-row"><span>Due Amount</span><span id="sumDue">PKR 0.00</span></div>
              <div class="sum-row"><span>Return Amount</span><span id="sumReturn">PKR 0.00</span></div>
              <div class="sum-row" id="custBalanceRow" style="display:none; color:#0056b3; font-weight:500;"><span id="custBalanceLabel">Customer Balance</span><span id="sumCustBalance">PKR 0.00</span></div>
              <div class="sum-row" id="adjustLedgerRow" style="display:none; justify-content: flex-end; padding-top: 5px;">
                <label style="font-size: 11px; display: flex; align-items: center; gap: 5px; cursor: pointer; color: var(--text-muted)">
                  <input type="checkbox" id="adjustLedgerCb" style="cursor: pointer;" onchange="renderCartSummary()">
                  Adjust Return in Ledger
                </label>
              </div>
            </div>
            <button class="btn btn-primary btn-full" id="checkoutBtn" onclick="checkout()">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/></svg>
              Generate Invoice
            </button>
            <div class="pos-action-grid">
              <button class="btn btn-outline btn-full held-bills-btn" onclick="showHeldBills()" id="heldBillsBtn1">Held Bills (0)</button>
              <button class="btn btn-outline btn-full" id="holdBillBtn" onclick="holdBill()">Hold Bill</button>
            </div>
            <button class="btn btn-ghost btn-full" onclick="clearCart()" style="margin-top: 8px;">Clear Cart</button>
            <div style="margin-top: 8px; display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 4px;">
              <button class="btn btn-outline btn-full" onclick="viewActiveShiftSummary()" style="border-color: #10b981; color: #10b981; font-weight:600; font-size:10px; padding: 6px 2px; white-space: normal; line-height: 1.1;" type="button">Summary</button>
              <button class="btn btn-outline btn-full" onclick="openPosExpenseModal()" style="border-color: #f59e0b; color: #f59e0b; font-weight:600; font-size:10px; padding: 6px 2px; white-space: normal; line-height: 1.1;" type="button">Expense</button>
              <button class="btn btn-outline btn-full" onclick="openWalletTransferModal()" style="border-color: #3b82f6; color: #3b82f6; font-weight:600; font-size:10px; padding: 6px 2px; white-space: normal; line-height: 1.1;" type="button">Wallets</button>
              <button class="btn btn-outline btn-full" onclick="openCloseShiftModal()" style="border-color: #ef4444; color: #ef4444; font-weight:600; font-size:10px; padding: 6px 2px; white-space: normal; line-height: 1.1;" type="button">Close Shift</button>
            </div>
            <label style="display:flex; align-items:center; justify-content:center; gap:8px; margin-top:12px; font-size:13px; cursor:pointer; color:var(--text-muted)">
              <div class="custom-toggle">
                <input type="checkbox" id="autoPrint" {{ (isset($settings) && $settings->auto_print) ? 'checked' : '' }}>
                <span class="toggle-slider"></span>
              </div>
              Auto Print Thermal Receipt
            </label>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Add Customer Modal -->
    <div class="modal-overlay hidden" id="quickCustomerModal" style="z-index: 1000;">
      <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
          <h3>Quick Add Customer</h3>
          <button class="modal-close" onclick="closeQuickCustomerModal()">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Customer Name</label>
            <input type="text" id="quickCustomerName" class="input w-full" placeholder="e.g. Ali" onkeydown="if(event.key==='Enter') saveQuickCustomer()"/>
          </div>
          <div class="form-group" style="margin-top: 10px;">
            <label>Customer Phone (Optional)</label>
            <input type="text" id="quickCustomerPhone" class="input w-full" placeholder="e.g. 03001234567" onkeydown="if(event.key==='Enter') saveQuickCustomer()" oninput="checkQuickCustomerPhone(this.value)"/>
            <small id="quickCustomerPhoneWarning" style="color: #ef4444; display: none; margin-top: 5px;">This phone number already exists</small>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" onclick="closeQuickCustomerModal()">Cancel</button>
          <button class="btn btn-primary" onclick="saveQuickCustomer()">Save</button>
        </div>
      </div>
    </div>

    <!-- Customer History Modal -->
    <div class="modal-overlay hidden" id="customerHistoryModal" style="z-index: 1000;">
      <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
          <h3 id="customerHistoryTitle">Customer History</h3>
          <button class="modal-close" onclick="closeCustomerHistoryModal()">&times;</button>
        </div>
        <div class="modal-body" style="max-height: 400px; overflow-y: auto;">
          <table class="table w-full">
            <thead>
              <tr>
                <th>Date</th>
                <th>Invoice No</th>
                <th>Total Items</th>
                <th>Grand Total</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="customerHistoryTableBody">
              <!-- History will be populated here -->
            </tbody>
          </table>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" onclick="closeCustomerHistoryModal()">Close</button>
        </div>
      </div>
    </div>
    
    <!-- Dosage Modal -->
    <div class="modal-overlay hidden" id="dosageModal" style="z-index: 1000;">
      <div class="modal" style="max-width: 440px;">
        <div class="modal-header">
          <h3 id="dosageModalTitle">Set Dosage</h3>
          <button class="modal-close" onclick="closeDosageModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="dosageMedId" />
            
            <!-- Quantity Per Dose & Unit -->
            <div style="margin-bottom: 12px; display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label style="display:block;margin-bottom:5px;font-size:12px;color:var(--text-muted);font-weight:bold;">Qty Per Dose</label>
                    <input type="text" id="dosageQty" class="input w-full" value="1" placeholder="e.g. 1, 2, 0.5" style="height: 34px; padding: 0 8px;">
                </div>
                <div style="flex: 1;">
                    <label style="display:block;margin-bottom:5px;font-size:12px;color:var(--text-muted);font-weight:bold;">Unit / Form</label>
                    <select id="dosageUnit" class="input w-full" style="height: 34px; padding: 0 8px; background: white; border: 1px solid #cbd5e1; border-radius: 6px;">
                        <option value="Tablet">Tablet</option>
                        <option value="Capsule">Capsule</option>
                        <option value="Spoon">Spoon</option>
                        <option value="Drops">Drops</option>
                        <option value="Injection">Injection</option>
                        <option value="ml">ml</option>
                        <option value="">None</option>
                    </select>
                </div>
            </div>
            <!-- Quantity Warning -->
            <div id="dosageQtyWarning" style="display: none; color: #ef4444; font-size: 11px; margin-top: -8px; margin-bottom: 12px; font-weight: 500;"></div>

            <!-- Dosage Timings -->
            <div style="margin-bottom: 12px;">
                <label style="display:block;margin-bottom:5px;font-size:12px;color:var(--text-muted);font-weight:bold;">1. Dosage Timings (Presets)</label>
                <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:8px;">
                    <button class="btn btn-sm btn-outline" type="button" onclick="applyDosagePreset('1-0-1')">Morning/Night</button>
                    <button class="btn btn-sm btn-outline" type="button" onclick="applyDosagePreset('1-1-1')">3 Times</button>
                </div>
                <label style="display:block;margin-bottom:5px;font-size:12px;color:var(--text-muted);font-weight:bold;">Individual Timings (Toggles)</label>
                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                    <button class="btn btn-sm btn-outline" type="button" id="btnDoseMorning" onclick="toggleDoseTime('morning')">Morning (صبح)</button>
                    <button class="btn btn-sm btn-outline" type="button" id="btnDoseAfternoon" onclick="toggleDoseTime('afternoon')">Afternoon (دوپہر)</button>
                    <button class="btn btn-sm btn-outline" type="button" id="btnDoseEvening" onclick="toggleDoseTime('evening')">Evening (شام)</button>
                    <button class="btn btn-sm btn-outline" type="button" id="btnDoseNight" onclick="toggleDoseTime('night')">Night (رات)</button>
                </div>
            </div>
            
            <!-- Meal Instructions -->
            <div style="margin-bottom: 12px;">
                <label style="display:block;margin-bottom:5px;font-size:12px;color:var(--text-muted);font-weight:bold;">2. Meal Instructions</label>
                <div style="display:flex;gap:5px;flex-wrap:wrap">
                    <button class="btn btn-sm btn-outline" type="button" id="btnMealBefore" onclick="toggleMealDose('Before Meal')">Before Meal</button>
                    <button class="btn btn-sm btn-outline" type="button" id="btnMealAfter" onclick="toggleMealDose('After Meal')">After Meal</button>
                    <button class="btn btn-sm btn-outline" type="button" id="btnMealAny" onclick="toggleMealDose('Any Time')">Any Time</button>
                </div>
            </div>

            <!-- Duration in Days -->
            <div style="margin-bottom: 15px;">
                <label style="display:block;margin-bottom:5px;font-size:12px;color:var(--text-muted);font-weight:bold;">3. Duration (Days)</label>
                <input type="number" id="dosageDays" class="input w-full" min="1" placeholder="Number of days (e.g. 5, 7)" style="height: 34px; padding: 0 8px;">
            </div>

            <label class="form-label" style="font-size:12px;font-weight:bold;">Custom Instruction / Preview</label>
            <input type="text" id="dosageInput" class="input w-full" placeholder="e.g. 1 Tablet Morning..." onkeydown="if(event.key==='Enter') saveDosage()"/>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" onclick="closeDosageModal()">Cancel</button>
          <button class="btn btn-primary" onclick="saveDosage()">Save</button>
        </div>
      </div>
    </div>
</div>

<script>
    if (document.getElementById('posDate')) {
        document.getElementById('posDate').textContent = fmtDateTime(new Date());
        setInterval(() => {
            if (document.getElementById('posDate')) {
                document.getElementById('posDate').textContent = fmtDateTime(new Date());
            }
        }, 60000);
    }

    function viewActiveShiftSummary() {
        fetch("{{ route('shifts.summary') }}")
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const s = data.summary;
                    document.getElementById('summaryOpeningCash').textContent = 'PKR ' + s.opening_balance.toFixed(2);
                    document.getElementById('summaryCashSales').textContent = 'PKR ' + s.cash_sales.toFixed(2);
                    document.getElementById('summaryCustomerPayments').textContent = 'PKR ' + s.customer_cash_payments.toFixed(2);
                    if(document.getElementById('summarySupplierReceipts'))                    document.getElementById('summarySupplierReceipts').textContent = 'PKR ' + s.supplier_payments_received.toFixed(2);
                    
                    if (document.getElementById('summaryWalletIn')) {
                        document.getElementById('summaryWalletIn').textContent = 'PKR ' + (s.cash_received_from_wallets || 0).toFixed(2);
                    }
                    if (document.getElementById('summaryWalletOut')) {
                        document.getElementById('summaryWalletOut').textContent = 'PKR ' + (s.cash_sent_to_wallets || 0).toFixed(2);
                    }

                    document.getElementById('summaryRefundsPaid').textContent = 'PKR ' + s.refunds_paid.toFixed(2);
                    if(document.getElementById('summaryCustomerRefundsPaid')) document.getElementById('summaryCustomerRefundsPaid').textContent = 'PKR ' + (s.customer_refunds_paid || 0).toFixed(2);
                    if(document.getElementById('summarySupplierPayments')) document.getElementById('summarySupplierPayments').textContent = 'PKR ' + (s.supplier_payments_paid || 0).toFixed(2);
                    document.getElementById('summaryCashExpenses').textContent = 'PKR ' + s.expenses_paid.toFixed(2);
                    document.getElementById('summaryExpectedCash').textContent = 'PKR ' + s.expected_cash.toFixed(2);
                    if(document.getElementById('summaryCardSales')) document.getElementById('summaryCardSales').textContent = 'PKR ' + s.card_sales.toFixed(2);
                    if(document.getElementById('summaryOnlineSales')) document.getElementById('summaryOnlineSales').textContent = 'PKR ' + s.online_sales.toFixed(2);
                    if(document.getElementById('summaryCustomerOnlinePayments')) document.getElementById('summaryCustomerOnlinePayments').textContent = 'PKR ' + (s.customer_online_payments || 0).toFixed(2);
                    if(document.getElementById('summaryCustomerCardPayments')) document.getElementById('summaryCustomerCardPayments').textContent = 'PKR ' + (s.customer_card_payments || 0).toFixed(2);
                    if(document.getElementById('summaryLedgerSales')) document.getElementById('summaryLedgerSales').textContent = 'PKR ' + (s.ledger_sales || 0).toFixed(2);
                    
                    const totalSale = s.cash_sales + s.card_sales + s.online_sales + (s.ledger_sales || 0);
                    if(document.getElementById('summaryTotalSale')) document.getElementById('summaryTotalSale').textContent = 'PKR ' + totalSale.toFixed(2);
                    
                    document.getElementById('shiftSummaryModal').classList.remove('hidden');
                } else {
                    Swal.fire('Error', data.message || 'Failed to fetch shift summary.', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Error', 'Failed to connect to server.', 'error');
            });
    }

    function closeShiftSummaryModal() {
        document.getElementById('shiftSummaryModal').classList.add('hidden');
    }

    function openCloseShiftModal() {
        fetch("{{ route('shifts.summary') }}")
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const s = data.summary;
                    document.getElementById('closeExpectedCash').textContent = 'PKR ' + s.expected_cash.toFixed(2);
                    document.getElementById('closeActualCash').value = s.expected_cash.toFixed(2);
                    document.getElementById('closeNotes').value = '';
                    document.getElementById('closeShiftModal').classList.remove('hidden');
                } else {
                    Swal.fire('Error', data.message || 'Failed to fetch shift summary.', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire('Error', 'Failed to connect to server.', 'error');
            });
    }

    function closeCloseShiftModal() {
        document.getElementById('closeShiftModal').classList.add('hidden');
    }

    function submitCloseShift(e) {
        e.preventDefault();
        
        const actual = document.getElementById('closeActualCash').value;
        const notes = document.getElementById('closeNotes').value;
        
        fetch("{{ route('shifts.close') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                closing_balance: actual,
                notes: notes
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    title: 'Shift Closed!',
                    text: data.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = data.redirect;
                });
            } else {
                Swal.fire('Error', data.message || 'Failed to close shift.', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('Error', 'Failed to submit data.', 'error');
        });
    }
</script>

<!-- Load html5-qrcode library -->
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    let html5QrCode = null;

    function openScannerModal() {
        document.getElementById('scannerModal').classList.remove('hidden');
        document.getElementById('scannerStatus').textContent = 'Requesting camera permission...';

        setTimeout(() => {
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("reader");
            }

            const qrCodeSuccessCallback = (decodedText, decodedResult) => {
                console.log(`Scan result: ${decodedText}`);
                
                let foundMed = null;
                if (typeof store !== 'undefined') {
                    const meds = store.get('medicines') || [];
                    const scanVal = decodedText.trim().toLowerCase();
                    foundMed = meds.find(m => (m.barcode || '').toString().trim().toLowerCase() === scanVal);
                }

                if (foundMed) {
                    if (typeof addToCart === 'function') {
                        addToCart(foundMed.id);
                    }
                } else {
                    const searchEl = document.getElementById('posSearch');
                    if (searchEl) {
                        searchEl.value = decodedText;
                        
                        const clearBtn = document.getElementById('posSearchClear');
                        if (clearBtn) clearBtn.classList.remove('hidden');
                        
                        if (typeof posFilter !== 'undefined') {
                            posFilter.q = decodedText;
                        }
                        if (typeof renderMedGrid === 'function') {
                            renderMedGrid();
                        }
                    }
                    toast(`Barcode "${decodedText}" not matched to any medicine.`, 'warning');
                }
                
                playBeep();
                closeScannerModal();
            };

            const config = { 
                fps: 15, 
                qrbox: function(width, height) {
                    const size = Math.min(width, height) * 0.7;
                    return { width: size, height: size };
                }
            };

            html5QrCode.start(
                { facingMode: "environment" }, 
                config, 
                qrCodeSuccessCallback
            )
            .then(() => {
                document.getElementById('scannerStatus').textContent = 'Camera active. Point at a Barcode or QR Code.';
            })
            .catch(err => {
                console.error("Camera start failed", err);
                document.getElementById('scannerStatus').innerHTML = '<span style="color: var(--danger)">Failed to open camera. Make sure camera permissions are allowed.</span>';
            });
        }, 300);
    }

    function closeScannerModal() {
        document.getElementById('scannerModal').classList.add('hidden');
        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().then(() => {
                console.log("Scanner stopped.");
            }).catch(err => {
                console.error("Failed to stop scanner", err);
            });
        }
    }

    function playBeep() {
        try {
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            
            osc.type = 'sine';
            osc.frequency.setValueAtTime(1000, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.1, audioCtx.currentTime);
            
            osc.start();
            osc.stop(audioCtx.currentTime + 0.1);
        } catch (e) {
            console.error("Audio feedback not supported", e);
        }
    }
</script>

</main>

@push('scripts')
<script src="{{ asset('assets/js/pos.js') }}?v={{ time() }}"></script>
@endpush
@endsection
