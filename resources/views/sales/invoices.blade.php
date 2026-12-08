@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- INVOICES -->
    <div class="page" id="page-invoices">
      <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 15px;">
          <h3>Invoice History</h3>
          <div class="header-actions" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; justify-content: flex-end;">
            <div style="display: flex; gap: 5px; align-items: center; background: var(--bg); padding: 4px; border-radius: var(--radius-md); border: 1px solid var(--border);">
              <input type="date" class="input input-sm" id="invoiceStartDate" onchange="invoicesCurrentPage=1; loadInvoiceRange()" title="Start Date" style="width: auto; border: none; background: transparent; padding: 4px 8px;" />
              <span style="color: var(--text-muted)">-</span>
              <input type="date" class="input input-sm" id="invoiceEndDate" onchange="invoicesCurrentPage=1; loadInvoiceRange()" title="End Date" style="width: auto; border: none; background: transparent; padding: 4px 8px;" />
            </div>
            <div style="display: flex; gap: 5px;">
              <button class="btn btn-sm btn-outline" onclick="setInvoiceDateRange('thisMonth')">This Month</button>
              <button class="btn btn-sm btn-outline" onclick="setInvoiceDateRange('lastMonth')">Last Month</button>
            </div>
            <input type="text" class="input input-sm" id="invoiceSearch" oninput="invoicesCurrentPage=1; onInvoiceSearchInput()" placeholder="Search invoice or customer..." style="width: 220px;"/>
            <div class="filter-buttons" style="display: flex; gap: 5px; flex-wrap: wrap;">
              <button class="btn btn-sm btn-primary invoice-filter-btn" id="btnFilterAll" onclick="setInvoiceFilter('all')">All</button>
              <button class="btn btn-sm btn-outline invoice-filter-btn" id="btnFilterPaid" onclick="setInvoiceFilter('paid')">Paid</button>
              <button class="btn btn-sm btn-outline invoice-filter-btn" id="btnFilterUnpaid" onclick="setInvoiceFilter('unpaid')">Unpaid</button>
              <button class="btn btn-sm btn-outline invoice-filter-btn" id="btnFilterPartial" onclick="setInvoiceFilter('partial')">Partial Paid</button>
              <button class="btn btn-sm btn-outline invoice-filter-btn" id="btnFilterLedger" onclick="setInvoiceFilter('ledger')">Ledger Settled</button>
            </div>
          </div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Invoice#</th><th>Customer</th><th>Items</th><th>Total</th><th>Paid</th><th>Due</th><th>Return</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody id="invoicesTbody"></tbody>
          </table>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px; gap: 10px; flex-wrap: wrap;">
          <div>
            <select id="invoicesPerPage" class="input input-sm" onchange="invoicesCurrentPage=1; renderInvoices()" style="width: auto;">
              <option value="10">10 per page</option>
              <option value="25" selected>25 per page</option>
              <option value="50">50 per page</option>
              <option value="100">100 per page</option>
            </select>
          </div>
          <div id="invoicesPagination" class="pagination-controls" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
        </div>
      </div>
    </div>

</main>
@endsection
