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
    </style>
    <div class="page" id="page-pos">
      <div class="pos-layout">

        <!-- LEFT: Medicine browser + Cart -->
        <div class="pos-left">

          <!-- TOP ROW: Search/Categories (Left) and Customer/Notes (Right) -->
          <div class="pos-top-grid">
            <!-- Search & Filter bar -->
            <div class="card pos-search-card" style="margin-bottom: 0;">
              <div class="pos-topbar">
                <div class="pos-search-box">
                  <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  <input type="text" id="posSearch" class="pos-search-input" placeholder="Search medicine by name, generic or barcode..."/>
                  <button type="button" class="pos-search-voice" id="posSearchVoice" onclick="startVoiceSearch()" title="Search by Voice">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                  </button>
                  <button type="button" class="pos-search-clear hidden" id="posSearchClear" onclick="clearPosSearch()">×</button>
                </div>
                <select id="posCatFilter" class="input input-sm" style="width:160px;flex-shrink:0">
                  <option value="">All Categories</option>
                </select>
              </div>
              <div class="pos-cat-tabs" id="posCatTabs"></div>
            </div>

            <!-- Notes + Customer row -->
            <div class="card" style="margin-bottom: 0;">
              <div class="pos-bottom-row" style="flex-wrap: wrap; height: 100%; align-content: flex-start;">
                <div class="form-group" style="flex:1; min-width: 45%;">
                  <label>Customer</label>
                  <div style="display: flex; gap: 4px;">
                    <select id="posCustomer" class="input" style="flex: 1;">
                      <option value="">Walk-in Customer</option>
                    </select>
                    <button type="button" id="posQuickCustomerBtn" class="btn btn-sm btn-outline" style="padding: 0 10px;" onclick="openQuickCustomerModal()" title="Quick Add Customer">+</button>
                  </div>
                </div>
                <div class="form-group" style="flex:1; min-width: 45%;">
                  <label>Payment Method</label>
                  <select id="posPayment" class="input">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="online">Online Payment</option>
                  </select>
                </div>
                <div class="form-group" style="flex:1 1 100%; margin-top: 8px;">
                  <label>Invoice Notes</label>
                  <input type="text" id="posNotes" class="input" placeholder="Optional notes..."/>
                </div>
              </div>
            </div>
          </div>

          <div class="pos-main-grid">
            <!-- Medicine Grid -->
            <div class="card" style="display: flex; flex-direction: column; height: 100%;">
              <div class="pos-med-header">
                <span id="posMedCount" class="pos-med-count">All medicines</span>
                <div class="pos-view-toggle">
                  <button class="view-btn active" id="viewGrid" onclick="setPosView('grid')" title="Grid view">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                  </button>
                  <button class="view-btn" id="viewList" onclick="setPosView('list')" title="List view">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                  </button>
                </div>
              </div>
              <div id="posMedGrid" class="pos-med-grid" style="flex: 1; overflow-y: auto; max-height: 400px;"></div>
            </div>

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
            <label>Customer Name or Phone</label>
            <input type="text" id="quickCustomerInfo" class="input w-full" placeholder="e.g. Ali or 03001234567" onkeydown="if(event.key==='Enter') saveQuickCustomer()"/>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" onclick="closeQuickCustomerModal()">Cancel</button>
          <button class="btn btn-primary" onclick="saveQuickCustomer()">Save</button>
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
    document.getElementById('posDate').textContent = fmtDateTime(new Date());
    setInterval(() => document.getElementById('posDate').textContent = fmtDateTime(new Date()), 60000);
</script>

</main>
@endsection
