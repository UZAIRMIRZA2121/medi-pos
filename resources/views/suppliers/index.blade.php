@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- SUPPLIERS -->
    <div class="page" id="page-suppliers">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 20px;">
        <div class="stat-card">
          <div class="stat-icon" style="background:#fee2e2;color:#ef4444">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value" id="suppTotalPayable">PKR 0.00</div>
            <div class="stat-label">Total Payable (Store Will Pay)</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#d1fae5;color:#10b981">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value" id="suppTotalReceivable">PKR 0.00</div>
            <div class="stat-label">Total Receivable (Supplier Will Pay)</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#e0e7ff;color:#4338ca">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3h18v18H3zM9 14l3 3 5-5"/></svg>
          </div>
          <div>
            <div class="stat-value" id="suppNetBalance">PKR 0.00</div>
            <div class="stat-label">Net Supplier Balance</div>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header">
          <h3>Suppliers</h3>
          <div class="header-actions">
            <input type="text" class="input input-sm" id="suppSearch" placeholder="Search suppliers..."/>
            <button class="btn btn-primary btn-sm" onclick="openSuppModal()">+ Add Supplier</button>
          </div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Name</th><th>Company</th><th>Phone</th><th>Email</th><th>Address</th><th>Balance</th><th>Actions</th></tr></thead>
            <tbody id="suppTbody"></tbody>
          </table>
        </div>
      </div>
    </div>

</main>
@endsection
