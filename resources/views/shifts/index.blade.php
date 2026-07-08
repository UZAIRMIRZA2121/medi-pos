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
                    <td>{{ $shift->closing_balance ? 'PKR ' . number_format($shift->closing_balance, 2) : '-' }}</td>
                    <td>
                        <span class="badge" style="padding: 4px 8px; border-radius: 4px; background: {{ $shift->status === 'open' ? '#10b981' : '#64748b' }}; color: #fff; font-size: 11px; display:inline-block; font-weight: 600;">
                            {{ ucfirst($shift->status) }}
                        </span>
                    </td>
                    <td>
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
@endsection
