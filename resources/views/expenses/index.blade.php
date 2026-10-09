@extends('layouts.app')

@section('content')
<main class="page-content">
    <div class="page" id="page-expenses">
      
      <!-- Summary Cards -->
      <div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); margin-bottom: 20px;">
        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(99,102,241,0.1); color: var(--primary); padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center; width: 56px; height: 56px;">
            <i class="fa fa-wallet" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="totalExpenseBox" data-value="{{ $total_expense }}" style="font-size: 24px; font-weight: 700; margin: 0;">PKR {{ number_format($total_expense, 2) }}</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Total Expense</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(239,68,68,0.1); color: #EF4444; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center; width: 56px; height: 56px;">
            <i class="fa fa-clock" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="pendingExpenseBox" data-value="{{ $pending_expense }}" style="font-size: 24px; font-weight: 700; margin: 0;">PKR {{ number_format($pending_expense, 2) }}</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Pending Expense</span>
          </div>
        </div>

        <div class="card" style="padding: 20px; display: flex; align-items: center; gap: 16px;">
          <div style="background: rgba(16,185,129,0.1); color: #10b981; padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: center; width: 56px; height: 56px;">
            <i class="fa fa-check-circle" style="font-size: 24px;"></i>
          </div>
          <div>
            <h3 id="paidExpenseBox" data-value="{{ $paid_expense }}" style="font-size: 24px; font-weight: 700; margin: 0;">PKR {{ number_format($paid_expense, 2) }}</h3>
            <span style="color: var(--text-muted); font-size: 14px;">Paid Expense</span>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom: none; padding-bottom: 10px;">
          <h3>Expenses</h3>
          <div>
              <button class="btn btn-primary btn-sm" onclick="document.getElementById('addExpenseModal').style.display='flex'">+ Add Expense</button>
          </div>
        </div>
        
        <div style="padding: 0 15px 15px 15px;">
            <form action="{{ route('expenses.index') }}" method="GET" style="display:flex; align-items:center; flex-wrap:wrap; gap:10px;">
                
                <!-- Date Range -->
                <div style="display:flex; align-items:center; background:#f4f6f8; padding:6px 10px; border-radius:6px; border:1px solid #e1e5eb;">
                    <input type="date" name="start_date" value="{{ $start_date }}" style="border:none; background:transparent; outline:none; color:#495057; font-size:13px;">
                    <span style="margin:0 8px; color:#adb5bd;">-</span>
                    <input type="date" name="end_date" value="{{ $end_date }}" style="border:none; background:transparent; outline:none; color:#495057; font-size:13px;">
                </div>

                <!-- Quick Filters -->
                <div style="display:flex; gap:6px;">
                    <button type="submit" name="quick_filter" value="today" class="btn btn-sm" style="background:#f1f3f5; border:none; color:#495057; border-radius:6px; font-weight:500;">Today</button>
                    <button type="submit" name="quick_filter" value="this_week" class="btn btn-sm" style="background:#f1f3f5; border:none; color:#495057; border-radius:6px; font-weight:500;">This Week</button>
                    <button type="submit" name="quick_filter" value="this_month" class="btn btn-sm" style="background:#f1f3f5; border:none; color:#495057; border-radius:6px; font-weight:500;">This Month</button>
                    <button type="submit" name="quick_filter" value="last_month" class="btn btn-sm" style="background:#f1f3f5; border:none; color:#495057; border-radius:6px; font-weight:500;">Last Month</button>
                    <button type="submit" name="quick_filter" value="all" class="btn btn-sm" style="background:#f1f3f5; border:none; color:#495057; border-radius:6px; font-weight:500;">All History</button>
                </div>

                <div style="flex-grow:1;"></div>

                <!-- Right Side Actions -->
                <div style="display:flex; align-items:center; gap:8px;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name..." style="padding:6px 12px; border:1px solid #ced4da; border-radius:6px; font-size:13px; width:200px;">
                    <button type="submit" class="btn btn-primary btn-sm" style="border-radius:6px; padding:6px 12px; font-weight:500;">Filter</button>
                    <a href="{{ route('expenses.index', ['clear' => 1]) }}" class="btn btn-sm" style="background:#fff; border:1px solid #ced4da; color:#495057; border-radius:6px; font-weight:500;">Clear</a>
                    <button type="button" class="btn btn-primary btn-sm" style="border-radius:6px; padding:6px 12px;" onclick="printExpenses()">Print Summary</button>
                </div>
            </form>
        </div>
        
        @if(session('success'))
            <div style="padding: 10px; background-color: #d4edda; color: #155724; border-radius: 4px; margin-bottom: 15px;">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div style="padding: 10px; background-color: #f8d7da; color: #721c24; border-radius: 4px; margin-bottom: 15px;">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <div class="table-wrap">
          <table class="table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Amount</th>
                    <th>Created By</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Paid At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expenses as $expense)
                <tr>
                    <td>
                        @if($expense->img)
                            <img src="{{ asset('storage/' . $expense->img) }}" alt="Receipt" style="width:50px; height:50px; object-fit:cover; border-radius:4px; border:1px solid #ddd;">
                        @else
                            <div style="width:50px; height:50px; background:#f0f0f0; display:flex; align-items:center; justify-content:center; border-radius:4px; font-size:10px; color:#888;">No Img</div>
                        @endif
                    </td>
                    <td>{{ $expense->name }}</td>
                    <td>PKR {{ number_format($expense->amount, 2) }}</td>
                    <td><span style="font-weight: 500; color: var(--text-primary);">{{ $expense->creator_name }}</span></td>
                    <td>{{ $expense->desc }}</td>
                    <td>
                        <label class="switch">
                          <input type="checkbox" data-amount="{{ $expense->amount }}" onchange="toggleExpenseStatus({{ $expense->id }}, this)" {{ $expense->status === 'paid' ? 'checked' : '' }}>
                          <span class="slider round"></span>
                        </label>
                        <span id="status-text-{{ $expense->id }}" style="margin-left: 8px; font-size: 12px; font-weight: 500; color: {{ $expense->status === 'paid' ? '#28a745' : '#ffc107' }}; vertical-align: super;">
                            {{ ucfirst($expense->status) }}
                        </span>
                    </td>
                    <td id="paid-at-{{ $expense->id }}">{{ $expense->paid_at ? $expense->paid_at->format('Y-m-d H:i') : '-' }}</td>
                    <td>
                        <button class="btn btn-sm btn-secondary" 
                            data-id="{{ $expense->id }}" 
                            data-name="{{ $expense->name }}" 
                            data-amount="{{ $expense->amount }}" 
                            data-desc="{{ $expense->desc }}" 
                            data-status="{{ $expense->status }}" 
                            onclick="editExpense(this)">Edit</button>
                        <form action="{{ route('expenses.destroy', $expense->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this expense?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" style="background:#dc3545; color:#fff; border:none; padding:4px 8px; border-radius:4px; cursor:pointer;">Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
                @if($expenses->isEmpty())
                <tr>
                    <td colspan="6" style="text-align:center; padding: 20px;">No expenses found.</td>
                </tr>
                @endif
            </tbody>
          </table>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px;">
            <div>
                <select class="input input-sm" onchange="window.location.href=this.value" style="width: auto;">
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 10]) }}" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 per page</option>
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 25]) }}" {{ request('per_page') == 25 ? 'selected' : '' }}>25 per page</option>
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 50]) }}" {{ request('per_page') == 50 ? 'selected' : '' }}>50 per page</option>
                    <option value="{{ request()->fullUrlWithQuery(['per_page' => 100]) }}" {{ request('per_page') == 100 ? 'selected' : '' }}>100 per page</option>
                </select>
            </div>
            <div class="pagination-controls" style="display: flex; gap: 5px;">
                @if ($expenses->onFirstPage())
                    <button class="btn btn-sm btn-outline" disabled style="opacity: 0.5; cursor: not-allowed;">Prev</button>
                @else
                    <button class="btn btn-sm btn-outline" onclick="window.location.href='{{ $expenses->previousPageUrl() }}'">Prev</button>
                @endif
                
                @if ($expenses->lastPage() > 1)
                    @php
                        $start = max(1, $expenses->currentPage() - 2);
                        $end = min($expenses->lastPage(), $expenses->currentPage() + 2);
                    @endphp
                    
                    @if($start > 1)
                        <button class="btn btn-sm btn-outline" onclick="window.location.href='{{ $expenses->url(1) }}'">1</button>
                        @if($start > 2)
                            <button class="btn btn-sm btn-outline" disabled style="border: none;">...</button>
                        @endif
                    @endif

                    @for ($i = $start; $i <= $end; $i++)
                        @if ($i == $expenses->currentPage())
                            <button class="btn btn-sm btn-primary">{{ $i }}</button>
                        @else
                            <button class="btn btn-sm btn-outline" onclick="window.location.href='{{ $expenses->url($i) }}'">{{ $i }}</button>
                        @endif
                    @endfor

                    @if($end < $expenses->lastPage())
                        @if($end < $expenses->lastPage() - 1)
                            <button class="btn btn-sm btn-outline" disabled style="border: none;">...</button>
                        @endif
                        <button class="btn btn-sm btn-outline" onclick="window.location.href='{{ $expenses->url($expenses->lastPage()) }}'">{{ $expenses->lastPage() }}</button>
                    @endif
                @endif

                @if ($expenses->hasMorePages())
                    <button class="btn btn-sm btn-outline" onclick="window.location.href='{{ $expenses->nextPageUrl() }}'">Next</button>
                @else
                    <button class="btn btn-sm btn-outline" disabled style="opacity: 0.5; cursor: not-allowed;">Next</button>
                @endif
            </div>
        </div>
      </div>
    </div>

    <!-- Add Expense Modal -->
    <div id="addExpenseModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
        <div style="background:#fff; padding:20px; border-radius:8px; width:400px; max-width:90%; box-shadow:0 4px 12px rgba(0,0,0,0.15);">
            <h3 style="margin-top:0; border-bottom:1px solid #eee; padding-bottom:10px;">Add Expense</h3>
            <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Name</label>
                    <input type="text" name="name" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;" required>
                </div>
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Amount</label>
                    <input type="number" step="0.01" name="amount" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;" required>
                </div>
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Description</label>
                    <textarea name="desc" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;"></textarea>
                </div>
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Receipt Image</label>
                    <input type="file" name="img" accept="image/*" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:15px; display: flex; align-items: center; gap: 10px;">
                    <label style="margin-bottom:0; font-weight:500;">Status</label>
                    <label class="switch">
                        <input type="checkbox" checked onchange="document.getElementById('add_status').value = this.checked ? 'paid' : 'pending'; document.getElementById('add_status_text').textContent = this.checked ? 'Paid' : 'Pending'; document.getElementById('add_status_text').style.color = this.checked ? '#28a745' : '#ffc107';">
                        <span class="slider round"></span>
                    </label>
                    <span id="add_status_text" style="font-size: 12px; font-weight: 500; color: #28a745; margin-bottom: 2px;">Paid</span>
                    <input type="hidden" name="status" id="add_status" value="paid">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('addExpenseModal').style.display='none'">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Expense</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Expense Modal -->
    <div id="editExpenseModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; justify-content:center; align-items:center;">
        <div style="background:#fff; padding:20px; border-radius:8px; width:400px; max-width:90%; box-shadow:0 4px 12px rgba(0,0,0,0.15);">
            <h3 style="margin-top:0; border-bottom:1px solid #eee; padding-bottom:10px;">Edit Expense</h3>
            <form id="editExpenseForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Name</label>
                    <input type="text" name="name" id="edit_name" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;" required>
                </div>
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Amount</label>
                    <input type="number" step="0.01" name="amount" id="edit_amount" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;" required>
                </div>
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Description</label>
                    <textarea name="desc" id="edit_desc" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;"></textarea>
                </div>
                <div style="margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Receipt Image (Leave blank to keep existing)</label>
                    <input type="file" name="img" accept="image/*" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:15px; display: flex; align-items: center; gap: 10px;">
                    <label style="margin-bottom:0; font-weight:500;">Status</label>
                    <label class="switch">
                        <input type="checkbox" id="edit_status_toggle" onchange="document.getElementById('edit_status').value = this.checked ? 'paid' : 'pending'; document.getElementById('edit_status_text').textContent = this.checked ? 'Paid' : 'Pending'; document.getElementById('edit_status_text').style.color = this.checked ? '#28a745' : '#ffc107';">
                        <span class="slider round"></span>
                    </label>
                    <span id="edit_status_text" style="font-size: 12px; font-weight: 500; margin-bottom: 2px;"></span>
                    <input type="hidden" name="status" id="edit_status">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('editExpenseModal').style.display='none'">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Expense</button>
                </div>
            </form>
        </div>
    </div>

</main>

<script>
function editExpense(btn) {
    document.getElementById('edit_name').value = btn.getAttribute('data-name');
    document.getElementById('edit_amount').value = btn.getAttribute('data-amount');
    document.getElementById('edit_desc').value = btn.getAttribute('data-desc');
    
    const status = btn.getAttribute('data-status');
    document.getElementById('edit_status').value = status;
    document.getElementById('edit_status_toggle').checked = (status === 'paid');
    document.getElementById('edit_status_text').textContent = status === 'paid' ? 'Paid' : 'Pending';
    document.getElementById('edit_status_text').style.color = status === 'paid' ? '#28a745' : '#ffc107';
    document.getElementById('editExpenseForm').action = "/expenses/" + btn.getAttribute('data-id');
    document.getElementById('editExpenseModal').style.display = 'flex';
}

function printExpenses() {
    let printContent = `
        <div style="width: 80mm; font-family: monospace; font-size: 12px; color: #000;">
            <h3 style="text-align: center; margin: 0 0 5px 0;">Expenses Report</h3>
            <p style="text-align: center; margin: 0 0 10px 0; font-size: 10px;">
                {{ $start_date ? \Carbon\Carbon::parse($start_date)->format('Y-m-d') : 'All time' }} to 
                {{ $end_date ? \Carbon\Carbon::parse($end_date)->format('Y-m-d') : 'All time' }}
            </p>
            <div style="border-bottom: 1px dashed #000; margin-bottom: 5px;"></div>
            <table style="width: 100%; border-collapse: collapse; font-size: 11px;">
                <thead>
                    <tr>
                        <th style="text-align: left; border-bottom: 1px dashed #000; padding-bottom: 3px;">Date</th>
                        <th style="text-align: left; border-bottom: 1px dashed #000; padding-bottom: 3px;">Name</th>
                        <th style="text-align: right; border-bottom: 1px dashed #000; padding-bottom: 3px;">Amount</th>
                    </tr>
                </thead>
                <tbody>
    `;

    @foreach($expenses as $expense)
        printContent += `
            <tr>
                <td style="padding: 3px 0; border-bottom: 1px dotted #ccc;">{{ $expense->created_at ? $expense->created_at->format('d/m/Y h:i A') : '-' }}</td>
                <td style="padding: 3px 0; border-bottom: 1px dotted #ccc;">{{ Str::limit($expense->name, 20) }}</td>
                <td style="padding: 3px 0; text-align: right; border-bottom: 1px dotted #ccc;">{{ number_format($expense->amount, 2) }}</td>
            </tr>
        `;
    @endforeach

    printContent += `
                </tbody>
            </table>
            <div style="border-top: 1px dashed #000; margin-top: 5px; padding-top: 5px; text-align: right; font-weight: bold;">
                Total: PKR {{ number_format($expenses->sum('amount'), 2) }}
            </div>
            <div style="text-align: center; margin-top: 15px; font-size: 10px;">
                Printed on: {{ now()->format('Y-m-d H:i') }}
            </div>
        </div>
    `;

    let printWindow = window.open('', '', 'width=400,height=600');
    printWindow.document.write('<html><head><title>Print Expenses</title></head><body style="margin:0; padding:10px;">');
    printWindow.document.write(printContent);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

function toggleExpenseStatus(id, checkbox) {
    const status = checkbox.checked ? 'paid' : 'pending';
    const textSpan = document.getElementById('status-text-' + id);
    let amount = parseFloat(checkbox.getAttribute('data-amount')) || 0;
    
    // Remove formatting commas if it happened to be formatted in DB
    if (typeof checkbox.getAttribute('data-amount') === 'string') {
        amount = parseFloat(checkbox.getAttribute('data-amount').replace(/,/g, '')) || amount;
    }
    
    fetch(`/expenses/${id}/status`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ status: status })
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            textSpan.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            textSpan.style.color = status === 'paid' ? '#28a745' : '#ffc107';
            
            const editBtn = document.querySelector(`button[data-id="${id}"]`);
            if(editBtn) editBtn.setAttribute('data-status', status);
            
            document.getElementById('paid-at-' + id).textContent = data.paid_at;
            
            let pendingBox = document.getElementById('pendingExpenseBox');
            let paidBox = document.getElementById('paidExpenseBox');
            
            if (pendingBox && paidBox) {
                let currentPending = parseFloat(pendingBox.getAttribute('data-value')) || 0;
                let currentPaid = parseFloat(paidBox.getAttribute('data-value')) || 0;
                
                if (status === 'paid') {
                    currentPending -= amount;
                    currentPaid += amount;
                } else {
                    currentPending += amount;
                    currentPaid -= amount;
                }
                
                // Update data attributes for future clicks
                pendingBox.setAttribute('data-value', currentPending);
                paidBox.setAttribute('data-value', currentPaid);
                
                pendingBox.textContent = 'PKR ' + currentPending.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                paidBox.textContent = 'PKR ' + currentPaid.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
        } else {
            checkbox.checked = !checkbox.checked;
            alert('Failed to update status');
        }
    })
    .catch(err => {
        checkbox.checked = !checkbox.checked;
        console.error(err);
    });
}
</script>
<style>
.switch {
  position: relative;
  display: inline-block;
  width: 36px;
  height: 20px;
  margin-bottom: 0;
}
.switch input { 
  opacity: 0;
  width: 0;
  height: 0;
}
.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ffc107;
  -webkit-transition: .4s;
  transition: .4s;
}
.slider:before {
  position: absolute;
  content: "";
  height: 16px;
  width: 16px;
  left: 2px;
  bottom: 2px;
  background-color: white;
  -webkit-transition: .4s;
  transition: .4s;
}
input:checked + .slider {
  background-color: #28a745;
}
input:focus + .slider {
  box-shadow: 0 0 1px #28a745;
}
input:checked + .slider:before {
  -webkit-transform: translateX(16px);
  -ms-transform: translateX(16px);
  transform: translateX(16px);
}
.slider.round {
  border-radius: 20px;
}
.slider.round:before {
  border-radius: 50%;
}
</style>
@endsection
