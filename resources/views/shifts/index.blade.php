@extends('layouts.app')

@section('content')
<main class="page-content">
    <div class="page" id="page-shifts-index">
      <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
          <h3>Shift History & Cash Flow</h3>
        </div>
        
        @if(session('success'))
            <div style="padding: 10px; background-color: #d4edda; color: #155724; border-radius: 4px; margin-bottom: 15px;">
                {{ session('success') }}
            </div>
        @endif

        <div class="table-wrap">
          <table class="table">
            <thead>
                <tr>
                    <th>Shift ID</th>
                    <th>Opened By</th>
                    <th>Opened At</th>
                    <th>Closed At</th>
                    <th>Opening Cash</th>
                    <th>Expected Cash</th>
                    <th>Closing Cash</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($shifts as $shift)
                <tr>
                    <td><strong>#SH-{{ str_pad($shift->id, 4, '0', STR_PAD_LEFT) }}</strong></td>
                    <td>{{ $shift->staff ? $shift->staff->name : 'Admin (Owner)' }}</td>
                    <td>{{ $shift->opened_at->format('Y-m-d h:i A') }}</td>
                    <td>{{ $shift->closed_at ? $shift->closed_at->format('Y-m-d h:i A') : '-' }}</td>
                    <td>PKR {{ number_format($shift->opening_balance, 2) }}</td>
                    <td>PKR {{ number_format($shift->expected_cash, 2) }}</td>
                    <td>{{ $shift->closing_balance ? 'PKR ' . number_format($shift->closing_balance, 2) : '-' }}</td>
                    <td>
                        <span class="badge" style="padding: 4px 8px; border-radius: 4px; background: {{ $shift->status === 'open' ? '#10b981' : '#64748b' }}; color: #fff; font-size: 11px; display:inline-block; font-weight: 600;">
                            {{ ucfirst($shift->status) }}
                        </span>
                    </td>
                    <td>
                        @if($shift->status === 'open')
                        <button type="button" class="btn btn-sm btn-danger" style="text-decoration: none; display: inline-block; background-color: #ef4444; color: white; border: none; margin-right: 5px;" onclick="openCloseShiftModal({{ $shift->id }})">Close Shift</button>
                        @endif
                        <a href="{{ route('shifts.show', $shift->id) }}" class="btn btn-sm btn-secondary" style="text-decoration: none; display: inline-block;">View Cash Flow</a>
                    </td>
                </tr>
                @endforeach
                @if($shifts->isEmpty())
                <tr>
                    <td colspan="8" style="text-align:center; padding: 20px; color: var(--text-muted);">No cashier shifts found.</td>
                </tr>
                @endif
            </tbody>
          </table>
        </div>
        
        <div style="margin-top: 15px;">
            {{ $shifts->links() }}
        </div>
      </div>
    </div>
</main>

<script>
    let closingShiftId = null;

    function openCloseShiftModal(shiftId) {
        closingShiftId = shiftId;
        fetch(`{{ route('shifts.summary') }}?shift_id=${shiftId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const s = data.summary;
                    document.getElementById('closeExpectedCash').textContent = 'PKR ' + s.expected_cash.toFixed(2);
                    document.getElementById('closeActualCash').value = s.expected_cash.toFixed(2);
                    document.getElementById('closeNotes').value = '';
                    document.getElementById('closeShiftModal').classList.remove('hidden');
                } else {
                    if (typeof toast === 'function') {
                        toast(data.message || 'Failed to fetch shift summary.', 'danger');
                    } else {
                        alert(data.message || 'Failed to fetch shift summary.');
                    }
                }
            })
            .catch(err => {
                console.error(err);
                if (typeof toast === 'function') {
                    toast('Failed to connect to server.', 'danger');
                } else {
                    alert('Failed to connect to server.');
                }
            });
    }

    function closeCloseShiftModal() {
        document.getElementById('closeShiftModal').classList.add('hidden');
        closingShiftId = null;
    }

    function submitCloseShift(e) {
        e.preventDefault();
        
        const actual = document.getElementById('closeActualCash').value;
        const notes = document.getElementById('closeNotes').value;
        
        if (!closingShiftId) return;

        fetch("{{ route('shifts.close') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                closing_balance: actual,
                notes: notes,
                shift_id: closingShiftId
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof toast === 'function') {
                    toast(data.message, 'success');
                } else {
                    alert(data.message);
                }
                setTimeout(() => window.location.reload(), 1000);
            } else {
                if (typeof toast === 'function') {
                    toast(data.message || 'Failed to close shift.', 'danger');
                } else {
                    alert(data.message || 'Failed to close shift.');
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (typeof toast === 'function') {
                toast('An error occurred while closing the shift.', 'danger');
            } else {
                alert('An error occurred while closing the shift.');
            }
        });
    }
</script>

@endsection
