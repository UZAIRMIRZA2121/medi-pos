@extends('layouts.app')

@section('content')
<main class="page-content">
    <div class="page" id="page-returns">
        <div class="card">
            <div class="card-header">
                <h3>Expired Claims & Returns</h3>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="openReturnModal()">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        Add New Claim
                    </button>
                </div>
            </div>

            @if(session('success'))
            <div style="background: #dcfce7; color: #15803d; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                {{ session('success') }}
            </div>
            @endif

            @if(session('error'))
            <div style="background: #fee2e2; color: #dc2626; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                {{ session('error') }}
            </div>
            @endif

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Supplier</th>
                            <th>Medicine</th>
                            <th>Quantity</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Amount/Info</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($returns as $return)
                        <tr>
                            <td>#{{ $return->id }}</td>
                            <td>{{ $return->created_at->format('d/m/Y') }}</td>
                            <td>{{ $return->supplier->name ?? 'N/A' }}</td>
                            <td>{{ $return->medicine->name ?? 'N/A' }}</td>
                            <td>{{ $return->quantity }}</td>
                            <td>PKR {{ number_format($return->quantity * ($return->medicine->pack_purchase_price ?? 0), 2) }}</td>
                            <td>
                                @if($return->status == 'pending')
                                    <span class="badge" style="background:#fef3c7; color:#d97706;">Pending</span>
                                @elseif($return->status == 'replaced')
                                    <span class="badge" style="background:#dbeafe; color:#2563eb;">Replaced</span>
                                @elseif($return->status == 'refunded')
                                    <span class="badge" style="background:#dcfce7; color:#16a34a;">Refunded</span>
                                @elseif($return->status == 'loss')
                                    <span class="badge" style="background:#fee2e2; color:#dc2626;">Loss</span>
                                @endif
                            </td>
                            <td>
                                @if($return->status == 'refunded')
                                    PKR {{ number_format($return->return_amount, 2) }}
                                @elseif($return->status == 'loss')
                                    -
                                @elseif($return->status == 'replaced')
                                    Replaced Stock
                                @else
                                    Pending Decision
                                @endif
                            </td>
                            <td>
                                @if($return->status == 'pending')
                                <button class="btn btn-sm btn-outline" onclick="openResolveModal({{ $return->id }}, {{ $return->quantity * ($return->medicine->pack_purchase_price ?? 0) }})">Resolve</button>
                                @else
                                -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" style="text-align: center;">No claims found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Add New Claim Modal -->
<div class="modal-overlay" id="returnModal" style="display: none;">
  <div class="modal" style="max-width: 500px;">
    <div class="modal-header">
      <h3 class="modal-title">Create Return Claim</h3>
      <button class="action-btn" onclick="closeReturnModal()">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <div class="modal-body">
      <form action="{{ route('returns.store') }}" method="POST">
        @csrf
        <div class="form-group">
          <label class="form-label">Select Medicine</label>
          <select name="medicine_id" id="medicineSelect" class="input" required>
            <option value="">-- Choose --</option>
            @foreach($medicines as $med)
            <option value="{{ $med->id }}">{{ $med->name }} (Pack Stock: {{ $med->pack_stock_quantity }})</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Number of Packs to Return</label>
          <input type="number" name="quantity" class="input" min="1" required>
        </div>
        <div class="form-group">
          <label class="form-label">Notes (Optional)</label>
          <input type="text" name="notes" class="input">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
          <button type="button" class="btn btn-outline" onclick="closeReturnModal()">Cancel</button>
          <button type="submit" class="btn btn-primary">Submit Claim</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Resolve Claim Modal -->
<div class="modal-overlay" id="resolveModal" style="display: none;">
  <div class="modal" style="max-width: 500px;">
    <div class="modal-header">
      <h3 class="modal-title">Resolve Claim</h3>
      <button class="action-btn" onclick="closeResolveModal()">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>
    <div class="modal-body">
      <form id="resolveForm" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
          <label class="form-label">Outcome</label>
          <select name="status" class="input" id="resolveStatus" onchange="toggleResolveFields()" required>
            <option value="">-- Choose Outcome --</option>
            <option value="replaced">Replaced (Got New Stock)</option>
            <option value="refunded">Refunded (Got Money/Credit)</option>
            <option value="loss">Loss / Write-off (Claim Denied)</option>
          </select>
        </div>
        
        <!-- Replaced Fields -->
        <div id="replacedFields" style="display: none;">
            <div class="form-group">
                <label class="form-label">New Expiry Date</label>
                <input type="date" name="new_expiry" class="input">
            </div>
            <div class="form-group">
                <label class="form-label">New Batch Number (Optional)</label>
                <input type="text" name="new_batch" class="input">
            </div>
            <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px;">The claimed quantity will be added back to your active stock.</p>
        </div>

        <!-- Refunded Fields -->
        <div id="refundedFields" style="display: none;">
            <div class="form-group">
                <label class="form-label">Refund Amount (PKR)</label>
                <input type="number" step="0.01" name="return_amount" id="return_amount_input" class="input">
            </div>
            <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 10px;">This amount will be added to the Supplier's Ledger as credit.</p>
        </div>

        <!-- Loss Fields -->
        <div id="lossFields" style="display: none;">
            <p style="font-size: 13px; color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 6px;">
                This will permanently discard the stock and add its purchase value to your Expenses as an "Expired Stock Loss".
            </p>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
          <button type="button" class="btn btn-outline" onclick="closeResolveModal()">Cancel</button>
          <button type="submit" class="btn btn-primary">Confirm</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
    function openReturnModal() {
        document.getElementById('returnModal').style.display = 'flex';
    }
    function closeReturnModal() {
        document.getElementById('returnModal').style.display = 'none';
    }

    document.addEventListener('DOMContentLoaded', function() {
        if(document.getElementById('medicineSelect')) {
            new TomSelect('#medicineSelect', {
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            });
        }
    });

    function openResolveModal(id, amount) {
        let form = document.getElementById('resolveForm');
        form.action = `/inventory/returns/${id}/status`;
        document.getElementById('return_amount_input').value = amount;
        document.getElementById('resolveModal').style.display = 'flex';
        toggleResolveFields();
    }
    function closeResolveModal() {
        document.getElementById('resolveModal').style.display = 'none';
    }

    function toggleResolveFields() {
        const status = document.getElementById('resolveStatus').value;
        const replacedFields = document.getElementById('replacedFields');
        const refundedFields = document.getElementById('refundedFields');
        const lossFields = document.getElementById('lossFields');

        replacedFields.style.display = status === 'replaced' ? 'block' : 'none';
        refundedFields.style.display = status === 'refunded' ? 'block' : 'none';
        lossFields.style.display = status === 'loss' ? 'block' : 'none';

        // Toggle required attributes
        replacedFields.querySelector('input[name="new_expiry"]').required = status === 'replaced';
        refundedFields.querySelector('input[name="return_amount"]').required = status === 'refunded';
    }
</script>
@endsection
