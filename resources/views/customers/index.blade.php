@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- CUSTOMERS -->
    <div class="page" id="page-customers">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 20px;">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fee2e2;color:#ef4444">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value" id="custTotalDebit">PKR 0.00</div>
            <div class="stat-label">Total Receivable (Customer Will Pay)</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#d1fae5;color:#10b981">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value" id="custTotalCredit">PKR 0.00</div>
            <div class="stat-label">Total Payable (Store Will Pay)</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#e0e7ff;color:#4338ca">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3h18v18H3zM9 14l3 3 5-5"/></svg>
          </div>
          <div>
            <div class="stat-value" id="custNetBalance">PKR 0.00</div>
            <div class="stat-label">Net Customer Balance</div>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header">
          <h3>Customers</h3>
          <div class="header-actions">
            <input type="text" class="input input-sm" id="custSearch" placeholder="Search customers..."/>
            <button class="btn btn-primary btn-sm" onclick="openCustModal()">+ Add Customer</button>
          </div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Age</th><th>Gender</th><th>Address</th><th>Balance</th><th>Actions</th></tr></thead>
            <tbody id="custTbody"></tbody>
          </table>
        </div>
      </div>
    </div>

</main>

<!-- Ledger Modal -->
<div class="modal-overlay hidden" id="ledgerModal">
  <div class="modal" style="max-width: 900px; width: 100%;">
    <div class="modal-header">
      <h3 id="ledgerModalTitle">Customer Ledger</h3>
      <button class="modal-close" onclick="closeLedgerModal()">&times;</button>
    </div>
    <div class="modal-body">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <div>
          <h4 id="ledgerCustomerName" style="margin: 0;">Loading...</h4>
          <p style="margin: 5px 0 0; color: #64748b;" id="ledgerCustomerBalanceText">Loading...</p>
        </div>
        <div style="display: flex; gap: 10px;">
          <button class="btn btn-outline btn-sm" onclick="openAddBalanceModal()" style="border: 1px solid var(--primary); color: var(--primary); background: transparent;">Add Balance</button>
          <button class="btn btn-primary btn-sm" onclick="openReceivePaymentModal()">Receive Payment</button>
          <button class="btn btn-outline btn-sm" onclick="openRefundCashModal()" style="border: 1px solid #ef4444; color: #ef4444; background: transparent;">Refund Cash</button>
        </div>
      </div>
      
      <div class="table-wrap" style="max-height: 400px; overflow-y: auto;">
        <table class="table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Reference</th>
              <th>Description</th>
              <th style="text-align: right;">Charge (Debit)</th>
              <th style="text-align: right;">Payment (Credit)</th>
              <th style="text-align: right;">Balance</th>
              <th style="text-align: center;">Action</th>
            </tr>
          </thead>
          <tbody id="ledgerTbody">
            <tr><td colspan="7" class="empty-cell">Loading transactions...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Receive Payment Modal -->
<div class="modal-overlay hidden" id="receivePaymentModal" style="z-index: 1060;">
  <div class="modal" style="max-width: 400px; width: 100%;">
    <div class="modal-header">
      <h3>Receive Payment</h3>
      <button class="modal-close" onclick="closeReceivePaymentModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="receivePaymentForm" onsubmit="submitReceivePayment(event)">
        <input type="hidden" id="rpCustomerId">
        <div class="form-group">
          <label>Amount (PKR)</label>
          <input type="number" class="input" id="rpAmount" step="0.01" min="1" required>
        </div>
        <div class="form-group">
          <label>Date</label>
          <input type="date" class="input" id="rpDate" required>
        </div>
        <div class="form-group">
          <label>Payment Method</label>
          <select class="input" id="rpMethod">
            <option value="cash">Cash</option>
            <option value="card">Card / Bank Transfer</option>
            <option value="mobile">Easypaisa / JazzCash</option>
          </select>
        </div>
        <div class="form-group form-full">
          <label>Notes (Optional)</label>
          <textarea class="input" id="rpNotes" rows="2"></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeReceivePaymentModal()">Cancel</button>
      <button type="submit" form="receivePaymentForm" class="btn btn-primary" id="rpSubmitBtn">Save Payment</button>
    </div>
  </div>
</div>

<!-- Add Balance Modal -->
<div class="modal-overlay hidden" id="addBalanceModal" style="z-index: 1060;">
  <div class="modal" style="max-width: 400px; width: 100%;">
    <div class="modal-header">
      <h3>Add Balance</h3>
      <button class="modal-close" onclick="closeAddBalanceModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="addBalanceForm" onsubmit="submitAddBalance(event)">
        <input type="hidden" id="abCustomerId">
        <div class="form-group">
          <label>Amount (PKR)</label>
          <input type="number" class="input" id="abAmount" step="0.01" min="1" required>
        </div>
        <div class="form-group">
          <label>Date</label>
          <input type="date" class="input" id="abDate" required>
        </div>
        <div class="form-group form-full">
          <label>Notes (Optional)</label>
          <textarea class="input" id="abNotes" rows="2"></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeAddBalanceModal()">Cancel</button>
      <button type="submit" form="addBalanceForm" class="btn btn-primary" id="abSubmitBtn">Add Balance</button>
    </div>
  </div>
</div>

<!-- Refund Cash Modal -->
<div class="modal-overlay hidden" id="refundCashModal" style="z-index: 1060;">
  <div class="modal" style="max-width: 400px; width: 100%;">
    <div class="modal-header">
      <h3 style="color: #ef4444;">Refund Cash</h3>
      <button class="modal-close" onclick="closeRefundCashModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px;">This will deduct cash from your drawer and increase the customer's balance (reduce their advance).</p>
      <form id="refundCashForm" onsubmit="submitRefundCash(event)">
        <input type="hidden" id="rcCustomerId">
        <div class="form-group">
          <label>Amount (PKR)</label>
          <input type="number" class="input" id="rcAmount" step="0.01" min="1" required>
        </div>
        <div class="form-group">
          <label>Date</label>
          <input type="date" class="input" id="rcDate" required>
        </div>
        <div class="form-group form-full">
          <label>Notes (Optional)</label>
          <textarea class="input" id="rcNotes" rows="2" placeholder="e.g. Return of advance"></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeRefundCashModal()">Cancel</button>
      <button type="submit" form="refundCashForm" class="btn" style="background: #ef4444; color: white;" id="rcSubmitBtn">Refund Cash</button>
    </div>
  </div>
</div>

<!-- Edit Ledger Modal -->
<div class="modal-overlay hidden" id="editLedgerModal" style="z-index: 1060;">
  <div class="modal" style="max-width: 400px; width: 100%;">
    <div class="modal-header">
      <h3>Edit Ledger Entry</h3>
      <button class="modal-close" onclick="closeEditLedgerModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="editLedgerForm" onsubmit="submitEditLedger(event)">
        <input type="hidden" id="elCustomerId">
        <input type="hidden" id="elLedgerId">
        <div class="form-group">
          <label>Amount (PKR)</label>
          <input type="number" class="input" id="elAmount" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label>Date</label>
          <input type="date" class="input" id="elDate" required>
        </div>
        <div class="form-group form-full">
          <label>Notes (Description)</label>
          <textarea class="input" id="elNotes" rows="2"></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeEditLedgerModal()">Cancel</button>
      <button type="submit" form="editLedgerForm" class="btn btn-primary" id="elSubmitBtn">Save Changes</button>
    </div>
  </div>
</div>

@endsection
