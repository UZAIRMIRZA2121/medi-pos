<!-- Medicine Modal -->
<div class="modal-overlay hidden" id="medModal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 id="medModalTitle">Add Medicine</h3>
      <button class="modal-close" onclick="closeMedModal()">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="medId"/>
      <div class="form-grid">
        <div class="form-group"><label>Medicine Name *</label><input type="text" id="medName" class="input" placeholder="Brand name"/></div>
        <div class="form-group"><label>Generic Name</label><input type="text" id="medGeneric" class="input" placeholder="Generic/Chemical name"/></div>
        <div class="form-group">
          <label>Category *</label>
          <div style="display: flex; gap: 5px;">
            <select id="medCat" class="input" style="flex: 1;"><option value="">Select category</option></select>
            <button type="button" class="btn btn-primary" onclick="openCatModalQuick()" style="padding: 0 10px; font-weight: bold; border-radius: 4px; font-size: 1.2rem;">+</button>
          </div>
        </div>
        <div class="form-group"><label>Company / Brand</label><input type="text" id="medCompany" class="input" placeholder="Manufacturer"/></div>
        <div class="form-group"><label>Batch Number</label><input type="text" id="medBatch" class="input"/></div>
        <div class="form-group"><label>Barcode</label><input type="text" id="medBarcode" class="input"/></div>
        <div class="form-group" style="display: none;"><label>Purchase Price (PKR)</label><input type="number" id="medPurchase" class="input" min="0" step="0.01"/></div>
        <div class="form-group" style="display: none;"><label>Sale Price (PKR) *</label><input type="number" id="medSale" class="input" min="0" step="0.01"/></div>
        <div class="form-group" style="display: none;"><label>Stock Quantity *</label><input type="number" id="medStock" class="input" min="0"/></div>
        <div class="form-group"><label>Sale Price Per Pack</label><input type="number" id="medPackSale" class="input" min="0" step="0.01"/></div>
        <div class="form-group"><label id="medPackPurchaseLabel">Purchase Price Per Pack</label><input type="number" id="medPackPurchase" class="input" min="0" step="0.01"/></div>
        <div style="display: flex; gap: 10px;">
          <div class="form-group" style="flex: 1;"><label>Pack Stock Qty</label><input type="number" id="medPackStock" class="input" min="0"/></div>
          <div class="form-group" style="flex: 1;"><label>Loose Qty</label><input type="number" id="medLooseStock" class="input" min="0"/></div>
        </div>
        <div class="form-group"><label>Low Stock Level (Packs)</label><input type="number" id="medLowStock" class="input" min="0" value="10"/></div>
        <div class="form-group"><label>Items(Tabs,Caps,ml,...) Per Pack</label><input type="number" id="medItemsPerPack" class="input" min="1" value="1"/></div>
        <div class="form-group">
          <label>Supplier</label>
          <div style="display: flex; gap: 5px;">
            <select id="medSupplier" class="input" style="flex: 1;"><option value="">Select supplier</option></select>
            <button type="button" class="btn btn-primary" onclick="openSuppModalQuick()" style="padding: 0 10px; font-weight: bold; border-radius: 4px; font-size: 1.2rem;">+</button>
          </div>
        </div>
        <div class="form-group"><label>Manufacturing Date</label><input type="date" id="medMfg" class="input"/></div>
        <div class="form-group"><label>Expiry Date *</label><input type="date" id="medExpiry" class="input"/></div>
        <div class="form-group"><label>Rack / Shelf</label><input type="text" id="medRack" class="input" placeholder="e.g. A-1"/></div>
        <div class="form-group"><label>Prescription Required</label><select id="medRx" class="input"><option value="no">No</option><option value="yes">Yes</option></select></div>
        <div class="form-group form-full">
          <label>Similar Medicines (Alternatives)</label>
          <select id="medAlternatives" class="input" multiple style="height: 100px; padding: 8px;">
          </select>
          <small style="color:var(--text-muted);font-size:11px; display:block; margin-top:4px;">Hold Ctrl (Windows) or Cmd (Mac) to select multiple.</small>
        </div>
        <div class="form-group form-full"><label>Description</label><textarea id="medDesc" class="input" rows="2" placeholder="Optional..."></textarea></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeMedModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveMedicine()">Save Medicine</button>
    </div>
  </div>
</div>

<!-- Category Modal Quick -->
<div class="modal-overlay hidden" id="catModalQuick" style="z-index: 1050;">
  <div class="modal">
    <div class="modal-header">
      <h3 id="catModalQuickTitle">Add Category</h3>
      <button class="modal-close" onclick="closeCatModalQuick()">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="form-group"><label>Category Name *</label><input type="text" id="catQuickName" class="input" placeholder="e.g. Antibiotics"/></div>
        <div class="form-group form-full"><label>Description</label><textarea id="catQuickDesc" class="input" rows="2"></textarea></div>
        <div class="form-group"><label>Color Tag</label><input type="color" id="catQuickColor" class="input" value="#00b4d8" style="width:60px;height:40px;padding:4px;cursor:pointer"/></div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeCatModalQuick()">Cancel</button>
      <button type="button" class="btn btn-primary" onclick="saveCategoryQuick()">Save Category</button>
    </div>
  </div>
</div>

<!-- Supplier Modal -->
<div class="modal-overlay hidden" id="suppModal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="suppModalTitle">Add Supplier</h3>
      <button class="modal-close" onclick="closeSuppModal()">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="suppId"/>
      <div class="form-grid">
        <div class="form-group"><label>Supplier Name *</label><input type="text" id="suppName" class="input"/></div>
        <div class="form-group"><label>Company Name</label><input type="text" id="suppCompany" class="input"/></div>
        <div class="form-group"><label>Phone *</label><input type="text" id="suppPhone" class="input"/></div>
        <div class="form-group"><label>Email</label><input type="email" id="suppEmail" class="input"/></div>
        <div class="form-group form-full"><label>Address</label><textarea id="suppAddress" class="input" rows="2"></textarea></div>
        <div class="form-group form-full"><label>Notes</label><textarea id="suppNotes" class="input" rows="2"></textarea></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeSuppModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveSupplier()">Save Supplier</button>
    </div>
  </div>
</div>

<!-- Customer Modal -->
<div class="modal-overlay hidden" id="custModal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="custModalTitle">Add Customer</h3>
      <button class="modal-close" onclick="closeCustModal()">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="custId"/>
      <div class="form-grid">
        <div class="form-group"><label>Customer Name *</label><input type="text" id="custName" class="input"/></div>
        <div class="form-group"><label>Phone *</label><input type="text" id="custPhone" class="input"/></div>
        <div class="form-group"><label>Email</label><input type="email" id="custEmail" class="input"/></div>
        <div class="form-group"><label>Age</label><input type="number" id="custAge" class="input" min="0"/></div>
        <div class="form-group"><label>Gender</label><select id="custGender" class="input"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
        <div class="form-group form-full"><label>Address</label><textarea id="custAddress" class="input" rows="2"></textarea></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeCustModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveCustomer()">Save Customer</button>
    </div>
  </div>
</div>

<!-- Invoice Preview Modal -->
<div class="modal-overlay hidden" id="invoiceModal">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3>Invoice Preview</h3>
      <button class="modal-close" onclick="closeInvoiceModal()">&times;</button>
    </div>
    <div class="modal-body" id="invoicePreview" style="background:#f0f0f0;padding:24px"></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="printDosageCard()" style="background:#10b981; color:white; border:none; margin-right: auto;">Print Dosage Card</button>
      <button class="btn btn-ghost" onclick="closeInvoiceModal()">Close</button>
      <button class="btn btn-primary" onclick="printInvoice()">Print Invoice</button>
    </div>
  </div>
</div>

<!-- Confirm Modal -->
<div class="modal-overlay hidden" id="confirmModal" style="z-index: 2000;">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3>Confirm Delete</h3>
      <button class="modal-close" onclick="closeConfirmModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p id="confirmMsg">Are you sure you want to delete this item? This action cannot be undone.</p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeConfirmModal()">Cancel</button>
      <button class="btn btn-danger" id="confirmOkBtn">Delete</button>
    </div>
  </div>
</div>

<!-- Supplier Order Modal -->
<!-- Supplier Order Modal (Mini-POS Style) -->
<div class="modal-overlay hidden" id="supplierOrderModal" style="z-index: 1050;">
  <div class="modal" style="max-width: 900px; width: 95%;">
    <div class="modal-header">
      <h3>Create Purchase Order</h3>
      <button class="modal-close" onclick="document.getElementById('supplierOrderModal').classList.add('hidden');">&times;</button>
    </div>
    <div class="modal-body" style="padding: 15px; background: #f8fafc;">
      
      <!-- Top Section: Supplier & Search -->
      <div style="display: flex; gap: 15px; margin-bottom: 15px; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid var(--border);">
        <div style="flex: 1;">
          <label style="font-weight: 600; display: block; margin-bottom: 5px;">Supplier</label>
          <select id="poSupplierSelect" class="input w-full" style="padding: 8px;" onchange="poSupplierChanged()">
            <option value="">Select Supplier</option>
            <!-- Populated via JS -->
          </select>
        </div>
        <div style="flex: 2; position: relative;">
          <label style="font-weight: 600; display: block; margin-bottom: 5px;">Search Medicine</label>
          <div style="display: flex; gap: 8px;">
            <input type="text" id="poMedSearch" class="input w-full" placeholder="Type to search medicines..." autocomplete="off">
          </div>
          <!-- Dropdown for search results -->
          <div id="poMedSearchDropdown" class="hidden" style="position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid var(--border); border-radius: 4px; z-index: 1060; max-height: 200px; overflow-y: auto; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <!-- Populated via JS -->
          </div>
        </div>
      </div>

      <!-- Cart Table -->
      <div style="background: #fff; border-radius: 8px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 15px;">
        <div class="table-wrap" style="max-height: 250px; overflow-y: auto;">
          <table class="table" style="margin: 0; width: 100%;">
            <thead style="position: sticky; top: 0; background: #f1f5f9; z-index: 10;">
              <tr>
                <th>Medicine</th>
                <th style="width: 100px;">Qty (Packs)</th>
                <th style="width: 100px;">Bonus</th>
                <th style="width: 110px;">Pur. Price</th>
                <th style="width: 110px;">Sale Price</th>
                <th style="width: 100px; text-align: right;">Total</th>
                <th style="width: 50px;"></th>
              </tr>
            </thead>
            <tbody id="poCartTbody">
              <tr><td colspan="6" class="text-center text-muted" style="padding: 20px;">Search and add medicines to the order</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Footer / Financial Summary -->
      <div style="display: flex; gap: 20px; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid var(--border);">
        <!-- Notes -->
        <div style="flex: 1;">
          <label style="font-weight: 600; display: block; margin-bottom: 5px;">Order Notes</label>
          <textarea id="poNotes" class="input w-full" rows="4" placeholder="Optional notes..."></textarea>
        </div>
        
        <!-- Calculations -->
        <div style="flex: 1; display: flex; flex-direction: column; gap: 8px;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <label style="color: var(--text-muted);">Subtotal:</label>
            <span id="poSubtotal" style="font-weight: bold;">0.00</span>
          </div>
          
          <input type="hidden" id="poDefaultWht" value="{{ auth()->user()->businessSetting->withholding_tax ?? 0 }}">
          
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <label>Withholding Tax:</label>
            <input type="number" id="poWithholdingTax" class="input" style="width: 100px; text-align: right;" min="0" step="0.01" value="0" oninput="calculatePoTotal()">
          </div>
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <label>Discount:</label>
            <input type="text" id="poDiscount" class="input" style="width: 100px; text-align: right;" value="0" oninput="calculatePoTotal()">
          </div>
          <div style="border-top: 1px dashed var(--border); margin: 5px 0;"></div>
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 1.1rem;">
            <label style="font-weight: bold; color: var(--primary);">Net Total:</label>
            <span id="poNetTotal" style="font-weight: bold; color: var(--primary);">0.00</span>
          </div>
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <label style="font-weight: 600;">Paid Amount:</label>
            <input type="number" id="poPaidAmount" class="input" style="width: 120px; text-align: right; border-color: var(--success);" min="0" step="0.01" value="0" oninput="calculatePoTotal()">
          </div>
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.95rem;">
            <label id="poBalanceLabel" style="color: var(--danger); font-weight: 600;">Balance (Due):</label>
            <span id="poBalance" style="color: var(--danger); font-weight: bold;">0.00</span>
          </div>
          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
            <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 0.9rem; color: var(--text-muted);">
              <input type="checkbox" id="poAdjustLedger" checked>
              Update Supplier Ledger
            </label>
            <span id="poSupplierBalanceInfo" style="font-size: 0.85rem; font-weight: 500;"></span>
          </div>
        </div>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="document.getElementById('supplierOrderModal').classList.add('hidden');">Cancel</button>
      <button class="btn btn-primary" onclick="saveSupplierOrder()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="me-2" style="margin-right:8px;vertical-align:text-bottom;"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
        Place Order & Receive
      </button>
    </div>
  </div>
</div>

<!-- Purchase Order Details Modal -->
<div id="purchaseOrderDetailsModal" class="modal-overlay hidden">
  <div class="modal" style="max-width: 600px;">
    <div class="modal-header">
      <h3 class="modal-title">Purchase Order Details</h3>
      <button class="btn btn-danger btn-sm" style="padding: 2px 8px; font-weight: bold;" onclick="document.getElementById('purchaseOrderDetailsModal').classList.add('hidden');">&times;</button>
    </div>
    <div class="modal-body">
      <div class="table-responsive">
        <table class="table w-full">
          <thead>
            <tr>
              <th>Medicine</th>
              <th>Quantity (Packs)</th>
            </tr>
          </thead>
          <tbody id="detailOrderItemsTbody">
            <!-- Items populated dynamically -->
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="document.getElementById('purchaseOrderDetailsModal').classList.add('hidden');">Close</button>
    </div>
  </div>
</div>

<!-- Edit Purchase Order Modal -->
<div id="editPurchaseOrderModal" class="modal-overlay hidden">
  <div class="modal" style="max-width: 900px;">
    <div class="modal-header">
      <h3 class="modal-title">Edit Purchase Order</h3>
      <button class="action-btn del" style="font-size: 1.2rem; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: none; cursor: pointer; border-radius: 8px; background: #fee2e2; color: #ef4444;" onclick="document.getElementById('editPurchaseOrderModal').classList.add('hidden');">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="editOrderId" value="">
      <div class="table-responsive">
        <table class="table w-full">
          <thead>
            <tr>
              <th>Medicine</th>
              <th>Pur. Price</th>
              <th>Sale Price</th>
              <th>Expiry Date</th>
              <th>Quantity (Packs)</th>
              <th>Bonus (Packs)</th>
            </tr>
          </thead>
          <tbody id="editOrderItemsTbody">
            <!-- Items populated dynamically -->
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="document.getElementById('editPurchaseOrderModal').classList.add('hidden');">Cancel</button>
      <button class="btn btn-primary" onclick="savePurchaseOrderEdit()">Save Changes</button>
    </div>
  </div>
</div>

<!-- Refund Modal -->
<div class="modal-overlay hidden" id="refundModal">
  <div class="modal modal-lg" style="max-width: 800px;">
    <div class="modal-header">
      <h3 class="modal-title">Refund Invoice: <span id="refundInvoiceNumber"></span></h3>
      <button class="btn btn-danger btn-sm" style="padding: 2px 8px; font-weight: bold;" onclick="document.getElementById('refundModal').classList.add('hidden');">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="refundInvoiceId" value="">
      <div class="table-responsive">
        <table class="table w-full">
          <thead>
            <tr>
              <th>Medicine</th>
              <th>Price</th>
              <th>Qty Sold</th>
              <th>Refund Qty</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="refundItemsTbody">
            <!-- Items populated dynamically -->
          </tbody>
        </table>
      </div>
      <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: flex-start;">
        <div id="refundAmounts" style="font-weight: 500; font-size: 14px; display: flex; flex-direction: column; gap: 8px;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <label style="margin: 0; min-width: 100px;">Paid Amount:</label>
            <input type="number" id="refInputPaidAmt" class="input input-sm" style="width: 120px;" min="0" step="0.01" oninput="calculateRefundTotal()">
          </div>
          <div style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: var(--text-muted);">
            <label style="margin: 0; min-width: 100px;">Already Returned:</label>
            <span id="refAlreadyReturned">PKR 0.00</span>
          </div>
          <div style="display: flex; align-items: center; gap: 10px;">
            <label style="margin: 0; min-width: 100px; color: var(--info);">Refund Amt (Now):</label>
            <span id="refChangeAmt" style="color:var(--info); font-weight: bold; font-size: 16px;">0.00</span>
          </div>
          <div style="margin-top: 5px; color: var(--danger); font-weight: bold; font-size: 15px;">
            Invoice New Total: <span id="refTotalAmountToReturn">PKR 0.00</span>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-danger" style="margin-right: auto;" onclick="completeFullRefund()">Complete Invoice Refund</button>
      <button class="btn btn-ghost" onclick="document.getElementById('refundModal').classList.add('hidden');">Cancel</button>
      <button class="btn btn-primary" onclick="saveRefundChanges()">Save Changes</button>
    </div>
  </div>
</div>

<!-- Edit Invoice Modal -->
<div class="modal-overlay hidden" id="editInvoiceModal">
  <div class="modal" style="max-width: 500px;">
    <div class="modal-header">
      <h3 class="modal-title">Edit Invoice: <span id="editInvoiceNumber"></span></h3>
      <button class="btn btn-danger btn-sm" style="padding: 2px 8px; font-weight: bold;" onclick="document.getElementById('editInvoiceModal').classList.add('hidden');">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="editInvoiceId" value="">
      <div class="form-grid">
        <div class="form-group">
          <label>Subtotal (PKR)</label>
          <input type="number" id="editInvSubtotal" class="input" style="background:#f0f0f0;" readonly>
        </div>
        <div class="form-group">
          <label>Discount (%)</label>
          <input type="number" id="editInvDiscount" class="input" min="0" max="100" step="0.01" oninput="calculateEditInvoiceTotal()">
        </div>
        <div class="form-group">
          <label>Tax (%)</label>
          <input type="number" id="editInvTax" class="input" min="0" max="100" step="0.01" oninput="calculateEditInvoiceTotal()">
        </div>
        <div class="form-group">
          <label>Grand Total (PKR)</label>
          <input type="number" id="editInvGrandTotal" class="input" style="background:#f0f0f0;" readonly>
        </div>
        <div class="form-group">
          <label>Paid Amount (PKR)</label>
          <input type="number" id="editInvPaidAmt" class="input" min="0" step="0.01" oninput="calculateEditInvoiceTotal()">
        </div>
      </div>
      <div style="margin-top: 15px; font-weight: 500; font-size: 14px; display: flex; flex-direction: column; gap: 8px;">
        <div style="display: flex; justify-content: space-between;">
          <span>Due Amount:</span>
          <span id="editInvDueAmt" style="color:var(--danger); font-weight: bold;">0.00</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span>Return Amount:</span>
          <span id="editInvReturnAmt" style="color:var(--info); font-weight: bold;">0.00</span>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="document.getElementById('editInvoiceModal').classList.add('hidden');">Cancel</button>
      <button class="btn btn-primary" onclick="saveEditInvoiceChanges()">Save Changes</button>
    </div>
  </div>
</div>

<!-- Staff Modal -->
<div class="modal-overlay hidden" id="staffModal">
  <div class="modal" style="max-width: 500px;">
    <div class="modal-header">
      <h3 class="modal-title" id="staffModalTitle">Add Staff</h3>
      <button class="btn btn-danger btn-sm" style="padding: 2px 8px; font-weight: bold;" onclick="closeStaffModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="staffForm">
        <input type="hidden" id="staffId">
        <div class="form-group">
          <label>Name</label>
          <input type="text" id="staffName" class="input w-full" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" id="staffEmail" class="input w-full" required>
        </div>
        <div class="form-group">
          <label>Role</label>
          <select id="staffRole" class="input w-full" required>
            <option value="Branch Manager">Branch Manager</option>
            <option value="Pharmacist">Pharmacist</option>
            <option value="Cashier">Cashier</option>
            <option value="Inventory Manager">Inventory Manager</option>
            <option value="Purchase Manager">Purchase Manager</option>
            <option value="Accountant">Accountant</option>
            <option value="Delivery Rider">Delivery Rider</option>
          </select>
        </div>
        <div class="form-group">
          <label>Privileges</label>
          @php
              $privilegesGroups = \Illuminate\Support\Facades\Cache::rememberForever('privileges_groups', function() {
                  return \App\Models\Privilege::all()->groupBy('group');
              });
          @endphp
          <div id="staffPrivilegesList" style="max-height: 200px; overflow-y: auto; border: 1px solid var(--border); padding: 10px; border-radius: 4px;">
              @foreach($privilegesGroups as $group => $privs)
                  <div style="margin-bottom: 10px;">
                      <strong style="display: block; font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 5px;">{{ $group }}</strong>
                      <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                      @foreach($privs as $priv)
                          <label style="display: flex; align-items: center; gap: 5px; font-size: 13px;">
                              <input type="checkbox" class="staff-privilege-cb" value="{{ $priv->slug }}">
                              {{ $priv->name }}
                          </label>
                      @endforeach
                      </div>
                  </div>
              @endforeach
          </div>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeStaffModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveStaff()">Save Staff</button>
    </div>
  </div>
</div>

<!-- Shortcuts Modal -->
<div class="modal-overlay hidden" id="shortcutsModal">
  <div class="modal modal-lg" style="max-width: 800px;">
    <div class="modal-header">
      <h3 class="modal-title">Keyboard Shortcuts</h3>
      <button class="btn btn-danger btn-sm" style="padding: 2px 8px; font-weight: bold;" onclick="document.getElementById('shortcutsModal').classList.add('hidden');">&times;</button>
    </div>
    <div class="modal-body" style="padding: 20px;">
      <p style="margin-bottom: 20px; color: var(--muted);">Use these keyboard shortcuts to navigate the POS screen efficiently without using your mouse.</p>
      <div class="table-responsive">
        <table class="table w-full" style="text-align: left;">
          <thead>
            <tr style="border-bottom: 1px solid var(--border);">
              <th style="padding: 12px 10px; width: 250px;">Shortcut Key</th>
              <th style="padding: 12px 10px;">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Any Letter / Number</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Automatically focus the Medicine Search Bar and start typing.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Arrow Keys</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Navigate up and down through the Search Dropdown or Cart Items.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Enter</strong> <small>(in Search)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Add the currently highlighted medicine from the dropdown to the cart.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Enter</strong> <small>(in Cart)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Select the quantity field of the highlighted item to quickly edit it.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Delete / Backspace</strong> <small>(in Cart)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Instantly remove the highlighted medicine from the cart.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Esc</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Clear the search bar and close the dropdown menu.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + P</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Generate Invoice (Checkout)</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + A</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Focus on Paid Amount field</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + D</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Focus on Discount field</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + T</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Focus on Tax field</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + C</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Focus on Customer Selection/Name</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + M</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Focus on Payment Method</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + N</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Focus on Invoice Notes</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + H</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Hold Current Bill</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + B</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">View Held Bills</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Alt + X</strong></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Clear the entire cart instantly.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Enter</strong> <small>(in Bill Summary)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Generate Invoice (trigger checkout) when focused on Discount, Tax, or Paid Amount.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Enter</strong> <small>(in Invoice Preview)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Print Invoice when the Invoice Preview modal is open.</td>
            </tr>
            <tr>
              <td style="padding: 12px 10px;"><strong>Esc</strong> <small>(in Invoice Preview)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Close the Invoice Preview modal.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Arrow Up / Down</strong> <small>(in Held Bills)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Navigate and select different bills when the Held Bills modal is open.</td>
            </tr>
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 12px 10px;"><strong>Enter</strong> <small>(in Held Bills)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Restore the currently selected bill in the Held Bills modal.</td>
            </tr>
            <tr>
              <td style="padding: 12px 10px;"><strong>Delete / Backspace</strong> <small>(in Held Bills)</small></td>
              <td style="padding: 12px 10px; color: var(--text-muted);">Delete the currently selected bill in the Held Bills modal.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="document.getElementById('shortcutsModal').classList.add('hidden');">Close</button>
    </div>
  </div>
</div>

<!-- Held Bills Modal -->
<div class="modal-overlay hidden" id="heldBillsModal" style="z-index: 1000;">
  <div class="modal" style="width: 500px; max-width: 90vw;">
    <div class="modal-header">
      <h3>Held Bills</h3>
      <button class="modal-close" onclick="closeHeldBillsModal()">&times;</button>
    </div>
    <div class="modal-body" style="padding: 16px; max-height:400px; overflow-y:auto;" id="heldBillsList">
      <!-- Bills rendered here by JS -->
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeHeldBillsModal()">Close</button>
    </div>
  </div>
</div>

<!-- Similar Medicines POS Modal -->
<div class="modal-overlay hidden" id="similarMedModal" style="z-index: 1050;">
  <div class="modal" style="max-width: 600px;">
    <div class="modal-header">
      <h3>Similar Medicines Available</h3>
      <button class="modal-close" onclick="closeSimilarMedModal()">&times;</button>
    </div>
    <div class="modal-body">
      <p style="margin-bottom: 15px; color: var(--danger); font-weight: 500;">
        "<span id="outOfStockMedName"></span>" is currently <span id="outOfStockMedReason">out of stock</span>. Here are available alternatives:
      </p>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>Alternative Medicine</th><th>Price</th><th>Stock</th><th>Action</th></tr>
          </thead>
          <tbody id="similarMedTbody">
            <!-- Rendered via JS -->
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeSimilarMedModal()">Close</button>
    </div>
  </div>
</div>

<!-- Shift Summary Modal -->
<div class="modal-overlay hidden" id="shiftSummaryModal" style="z-index: 1000;">
  <div class="modal" style="width: 500px; max-width: 95vw;">
    <div class="modal-header">
      <h3>Active Shift Cash Flow</h3>
      <button class="modal-close" onclick="closeShiftSummaryModal()">&times;</button>
    </div>
    <div class="modal-body" style="padding: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem;" id="shiftSummaryTable">
        <tr style="height: 35px;">
            <td style="color: var(--text-muted); font-weight: 500;">(+) Opening Cash Balance:</td>
            <td style="text-align: right; font-weight: 700;" id="summaryOpeningCash">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #10b981; font-weight: 500;">(+) Cash Sales:</td>
            <td style="text-align: right; font-weight: 700; color: #10b981;" id="summaryCashSales">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #10b981; font-weight: 500;">(+) Customer Cash Payments:</td>
            <td style="text-align: right; font-weight: 700; color: #10b981;" id="summaryCustomerPayments">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #10b981; font-weight: 500;">(+) Supplier Receipts (Cash):</td>
            <td style="text-align: right; font-weight: 700; color: #10b981;" id="summarySupplierReceipts">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #10b981; font-weight: 500;">(+) Cash Received from Wallets:</td>
            <td style="text-align: right; font-weight: 700; color: #10b981;" id="summaryWalletIn">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #ef4444; font-weight: 500;">(-) Sales Refunds Paid (Cash):</td>
            <td style="text-align: right; font-weight: 700; color: #ef4444;" id="summaryRefundsPaid">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #ef4444; font-weight: 500;">(-) Expenses Paid (Cash):</td>
            <td style="text-align: right; font-weight: 700; color: #ef4444;" id="summaryExpensesPaid">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #ef4444; font-weight: 500;">(-) Cash Sent to Wallets (Withdrawals):</td>
            <td style="text-align: right; font-weight: 700; color: #ef4444;" id="summaryWalletOut">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #ef4444; font-weight: 500;">(-) Customer Refunds Paid (Cash):</td>
            <td style="text-align: right; font-weight: 700; color: #ef4444;" id="summaryCustomerRefundsPaid">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #ef4444; font-weight: 500;">(-) Supplier Payments (Cash):</td>
            <td style="text-align: right; font-weight: 700; color: #ef4444;" id="summarySupplierPayments">PKR 0.00</td>
        </tr>
        <tr style="height: 35px; border-bottom: 1px solid var(--border-color);">
            <td style="color: #ef4444; font-weight: 500;">(-) Expenses Paid (Cash):</td>
            <td style="text-align: right; font-weight: 700; color: #ef4444;" id="summaryCashExpenses">PKR 0.00</td>
        </tr>
        <tr style="height: 45px; font-weight: 800; font-size: 1.05rem;">
            <td style="color: var(--text-color);">(=) Expected Cash in Drawer:</td>
            <td style="text-align: right; color: var(--text-color);" id="summaryExpectedCash">PKR 0.00</td>
        </tr>
        <tr style="height: 35px; border-top: 1px solid var(--border-color);">
            <td style="color: #10b981; font-weight: 500;">(+) Online Sales:</td>
            <td style="text-align: right; font-weight: 600; color: #10b981;" id="summaryOnlineSales">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #10b981; font-weight: 500;">(+) Customer Ledger Payments (Online):</td>
            <td style="text-align: right; font-weight: 600; color: #10b981;" id="summaryCustomerOnlinePayments">PKR 0.00</td>
        </tr>
        <tr style="height: 35px;">
            <td style="color: #10b981; font-weight: 500;">(+) Customer Ledger Sales (Credit):</td>
            <td style="text-align: right; font-weight: 600; color: #10b981;" id="summaryLedgerSales">PKR 0.00</td>
        </tr>

        <tr style="height: 45px; font-weight: 800; font-size: 1.05rem; border-top: 2px solid var(--border-color);">
            <td style="color: var(--primary);">(=) Total Sale (Cash + Card + Online + Ledger):</td>
            <td style="text-align: right; color: var(--primary);" id="summaryTotalSale">PKR 0.00</td>
        </tr>

      </table>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeShiftSummaryModal()">Close</button>
    </div>
  </div>
</div>

<!-- Close Shift Modal -->
<div class="modal-overlay hidden" id="closeShiftModal" style="z-index: 1000;">
  <div class="modal" style="width: 440px; max-width: 95vw;">
    <div class="modal-header" style="border-bottom: 1px solid #ef4444;">
      <h3 style="color: #ef4444;">Close Cashier Shift</h3>
      <button class="modal-close" onclick="closeCloseShiftModal()">&times;</button>
    </div>
    <div class="modal-body" style="padding: 16px;">
      <div style="background: rgba(239, 68, 68, 0.05); padding: 12px; border-radius: 6px; border-left: 3px solid #ef4444; margin-bottom: 15px;">
        <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500; display: block;">EXPECTED CASH IN DRAWER:</span>
        <span style="font-size: 1.3rem; font-weight: 800; color: #ef4444;" id="closeExpectedCash">PKR 0.00</span>
      </div>

      <form id="closeShiftForm" onsubmit="submitCloseShift(event)">
        <div class="form-group" style="margin-bottom: 15px;">
          <label style="font-weight: 600; display: block; margin-bottom: 5px;">Actual Cash in Drawer (PKR) <span style="color: var(--danger)">*</span></label>
          <input type="number" step="0.01" min="0" id="closeActualCash" class="input w-full" placeholder="0.00" required style="font-size: 1.1rem; font-weight: 700; height: 42px;"/>
          <small style="color: var(--text-muted); display: block; margin-top: 4px; font-size: 0.8rem;">Count and enter the actual physical cash inside the drawer.</small>
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
          <label style="font-weight: 600; display: block; margin-bottom: 5px;">Closing Notes / Comments</label>
          <textarea id="closeNotes" class="input w-full" rows="3" placeholder="e.g. Discrepancy details or notes..."></textarea>
        </div>

        <div style="display: flex; gap: 10px; justify-content: flex-end;">
          <button type="button" class="btn btn-ghost" onclick="closeCloseShiftModal()">Cancel</button>
          <button type="submit" class="btn btn-danger" style="background:#dc3545; color:#fff; border:none; padding:8px 16px; border-radius:6px; cursor:pointer; font-weight:600;">Close Shift</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Scanner Modal -->
<div class="modal-overlay hidden" id="scannerModal" style="z-index: 1100;">
  <div class="modal" style="width: 480px; max-width: 95vw;">
    <div class="modal-header" style="border-bottom: 1px solid var(--primary);">
      <h3>Scan Barcode / QR Code</h3>
      <button class="modal-close" onclick="closeScannerModal()">&times;</button>
    </div>
    <div class="modal-body" style="padding: 16px; text-align: center;">
      <div id="reader" style="width: 100%; border-radius: 8px; overflow: hidden; background: #000; min-height: 250px;"></div>
      <div style="margin-top: 12px; color: var(--text-muted); font-size: 0.9rem; font-weight: 500;" id="scannerStatus">
        Initializing camera...
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeScannerModal()">Close</button>
    </div>
  </div>
</div>

<!-- Print Barcode Modal -->
<div class="modal-overlay hidden" id="qrPrintModal" style="z-index: 1150;">
  <div class="modal" style="width: 380px; max-width: 95vw;">
    <div class="modal-header">
      <h3 id="qrModalTitle">Print Barcode</h3>
      <button class="modal-close" onclick="closeQrModal()">&times;</button>
    </div>
    <div class="modal-body" style="text-align: center; padding: 20px;">
      <p id="qrMedName" style="font-weight: 600; font-size: 1.1rem; margin-bottom: 5px;"></p>
      <p id="qrMedCompany" style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 15px;"></p>
      
      <div style="display: inline-block; padding: 10px; background: #fff; border: 1px solid #ddd; border-radius: 8px;">
        <svg id="barcodeContainer"></svg>
      </div>
      
    </div>
    <div class="modal-footer" style="justify-content: center;">
      <button type="button" class="btn btn-ghost" onclick="closeQrModal()">Close</button>
      <button type="button" class="btn btn-primary" onclick="printQrCode()">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:5px;vertical-align:text-bottom;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
        Print Thermal
      </button>
    </div>
  </div>
</div>

<!-- POS Add Expense Modal -->
<div class="modal-overlay hidden" id="posExpenseModal" style="z-index: 1200;">
  <div class="modal" style="width: 400px; max-width: 95vw;">
    <div class="modal-header">
      <h3>Add Expense</h3>
      <button class="modal-close" onclick="closePosExpenseModal()">&times;</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label>Expense Name / Title *</label>
        <input type="text" id="posExpenseName" class="input w-full" placeholder="e.g. Tea, Fuel, etc.">
      </div>
      <div class="form-group">
        <label>Amount (PKR) *</label>
        <input type="number" id="posExpenseAmount" class="input w-full" min="0" placeholder="0.00">
      </div>
      <div class="form-group">
        <label>Description (Optional)</label>
        <textarea id="posExpenseDesc" class="input w-full" rows="2" placeholder="Optional notes..."></textarea>
      </div>
      <div class="form-group" style="display: none;">
        <label>Status</label>
        <select id="posExpenseStatus" class="input w-full">
            <option value="paid">Paid</option>
            <option value="pending" selected>Pending</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closePosExpenseModal()">Cancel</button>
      <button type="button" class="btn btn-primary" id="savePosExpenseBtn" onclick="savePosExpense()">Save Expense</button>
    </div>
  </div>
</div>

<!-- Supplier Ledger Modal -->
<div id="supplierLedgerModal" class="modal-overlay hidden" style="z-index: 1000;">
  <div class="modal" style="max-width: 900px; width: 95%;">
    <div class="modal-header">
      <h3 class="modal-title">Supplier Ledger</h3>
      <button class="action-btn del" style="font-size: 1.2rem; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: none; cursor: pointer; border-radius: 8px; background: #fee2e2; color: #ef4444;" onclick="document.getElementById('supplierLedgerModal').classList.add('hidden')">&times;</button>
    </div>
    <div class="modal-body">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
        <div>
          <h4 id="supplierLedgerName" style="font-size:1.1rem; font-weight:600; margin-bottom:0.25rem;"></h4>
          <div style="color:var(--text-light)"><span id="supplierLedgerBalanceLabel">Current Balance:</span> <span id="supplierLedgerBalance" style="font-weight:600; color:var(--text)"></span></div>
        </div>
        <div>
            <button class="btn btn-outline" style="margin-right: 5px;" onclick="openSupplierReceiveModal()">Receive Payment</button>
            <button class="btn btn-primary" id="supplierPayBtn" onclick="openSupplierPaymentModal()">Pay Payment</button>
        </div>
      </div>
      <div class="table-responsive" style="max-height: 400px; overflow-y:auto;">
        <table class="table w-full">
          <thead>
            <tr>
              <th>Date</th>
              <th>Reference</th>
              <th>Details</th>
              <th style="text-align:right">Debit (Paid)</th>
              <th style="text-align:right">Credit (Purchased)</th>
              <th style="text-align:right">Balance</th>
              <th style="text-align:center">Action</th>
            </tr>
          </thead>
          <tbody id="supplierLedgerTbody">
            <!-- Populated via JS -->
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Edit Supplier Ledger Modal -->
<div class="modal-overlay hidden" id="editSupplierLedgerModal" style="z-index: 1060;">
  <div class="modal" style="max-width: 400px; width: 100%;">
    <div class="modal-header">
      <h3>Edit Supplier Ledger Entry</h3>
      <button class="modal-close" onclick="closeEditSupplierLedgerModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="editSupplierLedgerForm" onsubmit="submitEditSupplierLedger(event)">
        <input type="hidden" id="eslSupplierId">
        <input type="hidden" id="eslLedgerId">
        <div class="form-group">
          <label>Amount (PKR)</label>
          <input type="number" class="input" id="eslAmount" step="0.01" min="0" required>
        </div>
        <div class="form-group">
          <label>Date</label>
          <input type="date" class="input" id="eslDate" required>
        </div>
        <div class="form-group form-full">
          <label>Notes (Description)</label>
          <textarea class="input" id="eslNotes" rows="2"></textarea>
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" onclick="closeEditSupplierLedgerModal()">Cancel</button>
      <button type="submit" form="editSupplierLedgerForm" class="btn btn-primary" id="eslSubmitBtn">Save Changes</button>
    </div>
  </div>
</div>
<!-- Wallet Transfer Modal -->
<div class="modal-overlay hidden" id="walletTransferModal" style="z-index: 1250;">
  <div class="modal" style="width: 400px; max-width: 95vw;">
    <div class="modal-header" style="border-bottom: 1px solid var(--primary);">
      <h3>Cash Transfer (Wallets)</h3>
      <button class="modal-close" onclick="closeWalletTransferModal()">&times;</button>
    </div>
    <div class="modal-body" style="padding: 15px;">
      <form id="walletTransferForm" onsubmit="event.preventDefault(); submitWalletTransfer();">
        <div class="form-group" style="margin-bottom: 10px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Action</label>
          <select id="walletTransferType" class="input w-full" style="padding: 8px;">
            <option value="in">Send Cash to Wallet (Withdrawal)</option>
            <option value="out">Receive Cash from Wallet (Deposit)</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Select Wallet</label>
          <select id="walletTransferWalletId" class="input w-full" style="padding: 8px;" required>
            <option value="">-- Choose Wallet --</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Amount (PKR)</label>
          <input type="number" id="walletTransferAmount" class="input w-full" placeholder="e.g. 5000" min="0.01" step="0.01" style="padding: 8px;" required>
        </div>
        <div class="form-group" style="margin-bottom: 15px;">
          <label style="font-weight: 500; font-size: 0.9rem;">Notes (Optional)</label>
          <input type="text" id="walletTransferNotes" class="input w-full" placeholder="Reason for transfer" style="padding: 8px;">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 10px;">
          <button type="button" class="btn btn-ghost" onclick="closeWalletTransferModal()">Cancel</button>
          <button type="submit" class="btn btn-primary" id="walletTransferBtn">Transfer Cash</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- WASTAGE MODAL -->
<div class="modal-overlay hidden" id="wastageModal">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 id="wastageModalTitle">Record Wastage/Loss</h3>
      <button class="modal-close" onclick="closeWastageModal()">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="wastageMedId"/>
      <div class="form-group">
        <label>Medicine</label>
        <input type="text" id="wastageMedName" class="input" readonly/>
      </div>
      <div style="display: flex; gap: 10px;">
        <div class="form-group" style="flex: 1;"><label>Packs Wasted</label><input type="number" id="wastagePackStock" class="input" min="0" value="0"/></div>
        <div class="form-group" style="flex: 1;"><label>Loose Wasted</label><input type="number" id="wastageLooseStock" class="input" min="0" value="0"/></div>
      </div>
      <div class="form-group">
        <label>Reason (e.g. Expired, Damaged)</label>
        <input type="text" id="wastageReason" class="input" placeholder="Optional"/>
      </div>
      <button class="btn btn-danger" style="width:100%;margin-top:10px" onclick="saveWastage()">Record Loss</button>
    </div>
  </div>
</div>