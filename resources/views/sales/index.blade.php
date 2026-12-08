@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- SALES -->
    <div class="page" id="page-sales">
      
      <!-- Summary Cards -->
      <div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); margin-bottom: 20px;">
        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(99,102,241,0.1); color: var(--primary); padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="fa fa-shopping-cart" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="salesSummaryTotal" style="font-size: 24px; font-weight: 700; margin: 0;">PKR 0.00</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Total Sale</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(239,68,68,0.1); color: #EF4444; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="fa fa-undo" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="salesSummaryRefund" style="font-size: 24px; font-weight: 700; margin: 0;">PKR 0.00</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Total Refund Amount</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(16,185,129,0.1); color: #10b981; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="fa fa-check-circle" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="salesSummaryActual" style="font-size: 24px; font-weight: 700; margin: 0;">PKR 0.00</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Actual Sale</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(16,185,129,0.1); color: #10b981; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="fa fa-chart-line" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="salesSummaryProfit" style="font-size: 24px; font-weight: 700; margin: 0;">PKR 0.00</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Total Profit</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(245,158,11,0.1); color: #f59e0b; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="fa fa-money-bill-wave" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="salesSummaryExpense" style="font-size: 24px; font-weight: 700; margin: 0;">PKR 0.00</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Total Expense</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(59,130,246,0.1); color: #3b82f6; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
            <i class="fa fa-wallet" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="salesSummaryNetProfit" style="font-size: 24px; font-weight: 700; margin: 0;">PKR 0.00</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Profit After Expense</span>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 15px;">
          <h3>Sales History</h3>
          <div class="header-actions" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <div style="display: flex; gap: 5px; align-items: center; background: var(--bg); padding: 4px; border-radius: var(--radius-md); border: 1px solid var(--border);">
              <input type="datetime-local" class="input input-sm" id="salesStartDate" onchange="salesCurrentPage=1; loadSalesRange()" title="Start Date & Time" style="border: none; background: transparent; padding: 4px 8px;" />
              <span style="color: var(--text-muted)">-</span>
              <input type="datetime-local" class="input input-sm" id="salesEndDate" onchange="salesCurrentPage=1; loadSalesRange()" title="End Date & Time" style="border: none; background: transparent; padding: 4px 8px;" />
            </div>
            <div style="display: flex; gap: 5px;">
              <button class="btn btn-sm btn-outline" onclick="setSalesDateRange('today')">Today</button>
              <button class="btn btn-sm btn-outline" onclick="setSalesDateRange('thisWeek')">This Week</button>
              <button class="btn btn-sm btn-outline" onclick="setSalesDateRange('thisMonth')">This Month</button>
              <button class="btn btn-sm btn-outline" onclick="setSalesDateRange('lastMonth')">Last Month</button>
              <button class="btn btn-sm btn-outline" id="salesAllTimeBtn" onclick="setSalesDateRange('allTime')">All Time</button>
            </div>
            <input type="text" class="input input-sm" id="salesSearch" oninput="salesCurrentPage=1; onSalesSearchInput()" placeholder="Search invoice or customer..." style="width: 200px;"/>
            <button class="btn btn-sm btn-ghost" onclick="exportSalesCSV()">Export CSV</button>
            <button class="btn btn-sm btn-primary" onclick="printSalesSummary()"><i class="fa fa-print" style="margin-right: 5px;"></i> Print Summary</button>
          </div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Invoice#</th><th>Customer</th><th>Items</th><th>Subtotal</th><th>Discount</th><th>Tax</th><th>Grand Total</th><th>Paid</th><th>Method</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody id="salesTbody"></tbody>
          </table>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px;">
          <div>
            <select id="salesPerPage" class="input input-sm" onchange="salesCurrentPage=1; renderSales()" style="width: auto;">
              <option value="10">10 per page</option>
              <option value="25" selected>25 per page</option>
              <option value="50">50 per page</option>
              <option value="100">100 per page</option>
            </select>
          </div>
          <div id="salesPagination" class="pagination-controls" style="display: flex; gap: 5px;"></div>
        </div>
      </div>
    </div>

</main>
@endsection
