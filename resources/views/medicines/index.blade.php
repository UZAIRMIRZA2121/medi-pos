@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- MEDICINES -->
    <div class="page" id="page-medicines">
      <div class="card">
        <div class="card-header">
          <h3>Medicine Inventory</h3>
          <div class="header-actions">
            <input type="text" class="input input-sm" id="medSearch" placeholder="Search medicines..."/>
            <select class="input input-sm" id="medCatFilter"><option value="">All Categories</option></select>
            <button class="btn btn-outline-warning btn-sm" id="btnFilterLowStock" onclick="toggleMedStockFilter('lowStock')" style="color:var(--warning);border-color:var(--warning)">Low Stock</button>
            <button class="btn btn-outline-danger btn-sm" id="btnFilterExpiry" onclick="toggleMedStockFilter('expiry')" style="color:var(--danger);border-color:var(--danger)">Expiry Products</button>
            <button class="btn btn-primary btn-sm" onclick="openMedModal()">+ Add Medicine</button>
          </div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Name</th><th>Generic</th><th>Category</th><th>Company</th><th>Batch</th><th>Sale Price</th><th>Pack Stock</th><th>Pack Size</th><th>Expiry</th><th>Rx</th><th>Actions</th></tr></thead>
            <tbody id="medTbody"></tbody>
          </table>
        </div>
        <div id="medPagination" style="margin-top: 15px; display: flex; justify-content: center; gap: 5px; flex-wrap: wrap;"></div>
      </div>
    </div>

</main>
@endsection
