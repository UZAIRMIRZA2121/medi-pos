@extends('layouts.app')

@section('content')
<main class="page-content">
    <div class="page" id="page-expenses">
      <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
          <h3>Expenses</h3>
          <button class="btn btn-primary btn-sm" onclick="document.getElementById('addExpenseModal').style.display='flex'">+ Add Expense</button>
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
                          <input type="checkbox" onchange="toggleExpenseStatus({{ $expense->id }}, this)" {{ $expense->status === 'paid' ? 'checked' : '' }}>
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
                <div style="margin-bottom:15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Status</label>
                    <select name="status" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;" required>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                    </select>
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
                <div style="margin-bottom:15px;">
                    <label style="display:block; margin-bottom:5px; font-weight:500;">Status</label>
                    <select name="status" id="edit_status" class="input input-sm" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box;" required>
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                    </select>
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
    document.getElementById('edit_status').value = btn.getAttribute('data-status');
    document.getElementById('editExpenseForm').action = "/expenses/" + btn.getAttribute('data-id');
    document.getElementById('editExpenseModal').style.display = 'flex';
}

function toggleExpenseStatus(id, checkbox) {
    const status = checkbox.checked ? 'paid' : 'pending';
    const textSpan = document.getElementById('status-text-' + id);
    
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
