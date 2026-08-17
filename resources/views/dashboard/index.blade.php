@extends('layouts.app')

@section('content')
<main class="page-content">

<!-- DASHBOARD -->
    <div class="page" id="page-dashboard">
    
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 20px;">
          @if(isset($subscription) && $subscription)
          <div class="card h-100" style="border-left: 4px solid #4f46e5; background: linear-gradient(90deg, #f8faff 0%, #ffffff 100%);">
              <div class="card-body" style="padding: 1rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                  <div>
                      <h4 style="margin: 0; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#4f46e5" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                          Current Plan: {{ $subscription->package ? $subscription->package->name : 'Custom' }}
                      </h4>
                      <p style="margin: 5px 0 0; color: #64748b; font-size: 0.9rem;">
                          Your subscription is currently active.
                      </p>
                  </div>
                  @if(is_null($subscription->end_date))
                      <div style="text-align: right;">
                          <div style="font-size: 0.8rem; color: #64748b; text-transform: uppercase; font-weight: 600; letter-spacing: 1px;">Validity</div>
                          <div style="font-size: 1.1rem; font-weight: 800; color: #10b981;">Lifetime</div>
                      </div>
                  @else
                      @php
                          $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($subscription->end_date)->startOfDay(), false);
                      @endphp
                      <div style="text-align: right;">
                          <div style="font-size: 0.8rem; color: #64748b; text-transform: uppercase; font-weight: 600; letter-spacing: 1px;">Time Left</div>
                          @if($daysLeft < 0)
                              <div style="font-size: 1.1rem; font-weight: 800; color: #ef4444;">Expired</div>
                          @elseif($daysLeft <= 7)
                              <div style="font-size: 1.1rem; font-weight: 800; color: #f59e0b;">{{ $daysLeft }} Days</div>
                          @else
                              <div style="font-size: 1.1rem; font-weight: 800; color: #10b981;">{{ $daysLeft }} Days</div>
                          @endif
                      </div>
                  @endif
              </div>
          </div>
          @else
          @php
              $user = auth()->user();
              $trialEndDate = $user->created_at->addDays(30);
              $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays($trialEndDate->startOfDay(), false);
          @endphp
          <div class="card h-100" style="border-left: 4px solid #f59e0b; background: linear-gradient(90deg, #fffbeb 0%, #ffffff 100%);">
              <div class="card-body" style="padding: 1rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                  <div>
                      <h4 style="margin: 0; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                          Current Plan: Trial Account
                      </h4>
                      <p style="margin: 5px 0 0; color: #64748b; font-size: 0.9rem;">
                          You are currently on a 30-day free trial.
                      </p>
                  </div>
                  <div style="text-align: right;">
                      <div style="font-size: 0.8rem; color: #64748b; text-transform: uppercase; font-weight: 600; letter-spacing: 1px;">Time Left</div>
                      @if($daysLeft < 0)
                          <div style="font-size: 1.1rem; font-weight: 800; color: #ef4444;">Expired</div>
                      @elseif($daysLeft <= 7)
                          <div style="font-size: 1.1rem; font-weight: 800; color: #ef4444;">{{ $daysLeft }} Days</div>
                      @else
                          <div style="font-size: 1.1rem; font-weight: 800; color: #f59e0b;">{{ $daysLeft }} Days</div>
                      @endif
                  </div>
              </div>
          </div>
          @endif

          <div class="card h-100" style="border-left: 4px solid #10b981; background: linear-gradient(90deg, #f0fdf4 0%, #ffffff 100%);">
            <div class="card-body" style="padding: 1rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h4 style="margin: 0; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"></path><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"></polygon></svg>
                        System Video Guide (سستم گائیڈ ویڈیو)
                    </h4>
                    <p style="margin: 5px 0 0; color: #64748b; font-size: 0.9rem;">
                        Watch the video tutorial to learn how to operate the billing system.
                    </p>
                </div>
                <div>
                    <button onclick="openVideoGuide()" class="btn btn-primary" style="background: #10b981; border-color: #10b981; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        Play Video Guide
                    </button>
                </div>
            </div>
          </div>
      </div>

      <div style="margin-bottom: 20px;">
          <form method="GET" action="{{ route('dashboard') }}" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
              <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 150px; max-width: 250px;">
                  <label style="display: block; font-weight: 600; margin-bottom: 5px; color: #475569; font-size: 13px; text-transform: uppercase;">Start Date</label>
                  <input type="date" name="start_date" class="input" value="{{ request('start_date', $filterStartDate ?? '') }}" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1; width: 100%;">
              </div>
              <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 150px; max-width: 250px;">
                  <label style="display: block; font-weight: 600; margin-bottom: 5px; color: #475569; font-size: 13px; text-transform: uppercase;">End Date</label>
                  <input type="date" name="end_date" class="input" value="{{ request('end_date', $filterEndDate ?? '') }}" required style="padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1; width: 100%;">
              </div>
              <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                  <button type="submit" class="btn btn-primary" style="padding: 8px 16px; height: 38px;">Filter</button>
                  @if(request()->has('start_date'))
                      <a href="{{ route('dashboard') }}" class="btn btn-ghost" style="padding: 8px 16px; height: 38px; color: #64748b; text-decoration: none; border: 1px solid #e2e8f0; display: inline-flex; align-items: center; justify-content: center;">Reset</a>
                  @endif
              </div>
          </form>
      </div>

      <div class="stat-grid" id="dashStats" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
        <div class="stat-card">
          <div class="stat-icon" style="background:#e6f0ff;color:#0066cc">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg>
          </div>
          <div>
            <div class="stat-value">{{ $totalMedicines ?? 0 }}</div>
            <div class="stat-label">Total Medicines</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#ede9fe;color:#6366f1">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2h5l2 3h9a2 2 0 012 2z"/></svg>
          </div>
          <div>
            <div class="stat-value">{{ $totalCategories ?? 0 }}</div>
            <div class="stat-label">Categories</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef3c7;color:#f59e0b">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
          </div>
          <div>
            <div class="stat-value">{{ $lowStockCount ?? 0 }}</div>
            <div class="stat-label">Low Stock</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fee2e2;color:#ef4444">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </div>
          <div>
            <div class="stat-value">{{ $expiredCount ?? 0 }}</div>
            <div class="stat-label">Expired</div>
          </div>
        </div>
         <div class="stat-card">
          <div class="stat-icon" style="background:#fce7f3;color:#ec4899">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div>
            <div class="stat-value">{{ $totalInvoices ?? 0 }}</div>
            <div class="stat-label">Total Invoices</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#e0e7ff;color:#4338ca">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($totalSales ?? 0, 2) }}</div>
            <div class="stat-label">Total Sales</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fee2e2;color:#ef4444">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3h18v18H3zM9 14l3 3 5-5"/></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($totalRefund ?? 0, 2) }}</div>
            <div class="stat-label">Total Refund</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#d1fae5;color:#10b981">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($actualSale ?? 0, 2) }}</div>
            <div class="stat-label">Actual Sale</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#dcfce7;color:#15803d">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($totalEarning ?? 0, 2) }}</div>
            <div class="stat-label">Total Earning</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#ffedd5;color:#ea580c">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($totalExpense ?? 0, 2) }}</div>
            <div class="stat-label">Total Expense</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#ccfbf1;color:#0d9488">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($actualEarning ?? 0, 2) }}</div>
            <div class="stat-label">Actual Earning</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef08a;color:#ca8a04">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($totalStockValuePurchase ?? 0, 2) }}</div>
            <div class="stat-label">Stock Value (Purchase)</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fef08a;color:#ca8a04">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
          </div>
          <div>
            <div class="stat-value">PKR {{ number_format($totalStockValueSale ?? 0, 2) }}</div>
            <div class="stat-label">Stock Value (Sale)</div>
          </div>
        </div>
      </div>
      <div class="dash-grid">
        <div class="card">
          <div class="card-header">
            <h3>Recent Sales</h3>
            <button class="btn btn-sm btn-ghost" onclick="navigate('sales')">View All</button>
          </div>
          <div class="table-wrap">
            <table class="table" id="recentSalesTable">
              <thead><tr><th>Invoice#</th><th>Customer</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead>
              <tbody id="recentSalesTbody">
                @if(isset($recentSales) && count($recentSales) > 0)
                    @foreach($recentSales as $sale)
                    <tr>
                      <td><span class="badge badge-primary" style="font-family:var(--mono)">{{ $sale->invoice_number }}</span></td>
                      <td>{{ $sale->customer ? $sale->customer->name : 'Walk-in' }}</td>
                      <td style="font-weight:600;color:var(--primary)">PKR {{ number_format($sale->grand_total, 2) }}</td>
                      <td>{{ $sale->created_at->format('d/m/Y') }}</td>
                      <td>
                          @if($sale->status === 'refunded')
                              <span class="badge" style="background:#FEE2E2;color:#EF4444;">Refunded</span>
                          @elseif(strtolower($sale->payment_method) === 'ledger')
                              <span class="badge" style="background:#e0f2fe;color:#0369a1;">Ledger</span>
                          @elseif($sale->due_amount > 0 && $sale->paid_amount == 0)
                              <span class="badge badge-danger">Unpaid</span>
                          @elseif($sale->due_amount > 0 && $sale->paid_amount > 0)
                              <span class="badge badge-warning">Partial</span>
                          @else
                              <span class="badge" style="background:#D1FAE5;color:#10B981;">Paid</span>
                          @endif
                      </td>
                    </tr>
                    @endforeach
                @else
                    <tr><td colspan="5" class="empty-cell">No sales yet</td></tr>
                @endif
              </tbody>
            </table>
          </div>
        </div>
        <div class="dash-side">
          <div class="card" id="lowStockAlertCard">
            <div class="card-header"><h3>Low Stock Alert</h3></div>
            <div id="lowStockAlertList" class="alert-list">
              @if(isset($lowStockItems) && count($lowStockItems) > 0)
                  @foreach($lowStockItems as $item)
                  <div class="alert-item">
                    <div><div class="name">{{ $item->name }}</div><div class="meta">Pack: {{ $item->items_per_pack > 0 ? floor($item->stock_quantity / $item->items_per_pack) : $item->stock_quantity }} | Min Pack: {{ $item->items_per_pack > 0 ? floor($item->low_stock_level / $item->items_per_pack) : $item->low_stock_level }}</div></div>
                    <span class="badge badge-warning">Low</span>
                  </div>
                  @endforeach
              @else
                  <div class="no-data">No low stock items</div>
              @endif
            </div>
          </div>
          <div class="card" id="expiryAlertCard">
            <div class="card-header"><h3>Expiry Alert</h3></div>
            <div id="expiryAlertList" class="alert-list">
              @if(isset($expiringItems) && count($expiringItems) > 0)
                  @foreach($expiringItems as $item)
                  <div class="alert-item">
                    <div><div class="name">{{ $item->name }}</div><div class="meta">Expires in {{ (int) ceil(now()->diffInDays(\Carbon\Carbon::parse($item->expiry_date))) }} days</div></div>
                    <span class="badge badge-warning">{{ (int) ceil(now()->diffInDays(\Carbon\Carbon::parse($item->expiry_date))) }}d</span>
                  </div>
                  @endforeach
              @else
                  <div class="no-data">No expiry alerts</div>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-refresh dashboard data every 10 seconds without full page reload
            setInterval(() => {
                const pageDashboard = document.getElementById('page-dashboard');
                if (pageDashboard) {
                    fetch(window.location.href)
                        .then(res => res.text())
                        .then(html => {
                            const parser = new DOMParser();
                            const doc = parser.parseFromString(html, 'text/html');
                            
                            const sections = [
                                'dashStats', 
                                'recentSalesTbody', 
                                'lowStockAlertList', 
                                'expiryAlertList'
                            ];
                            
                            sections.forEach(id => {
                                const newEl = doc.getElementById(id);
                                const oldEl = document.getElementById(id);
                                if (newEl && oldEl) {
                                    oldEl.innerHTML = newEl.innerHTML;
                                }
                            });
                        })
                        .catch(err => console.error('Dashboard auto-refresh failed:', err));
                }
            }, 10000);
        });
    </script>

    <!-- Video Guide Modal -->
    <div id="videoGuideModal" class="modal-overlay" style="z-index: 1100; backdrop-filter: blur(10px); background: rgba(15, 23, 42, 0.6); display: none; align-items: center; justify-content: center; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;">
      <div class="modal" style="width: 850px; max-width: 90vw; background: var(--surface); border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid var(--border); overflow: hidden; position: relative;">
        <div class="modal-header" style="padding: 16px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
          <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: var(--text);">System Guidance Video</h3>
          <button class="modal-close" onclick="closeVideoGuide()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-muted);">&times;</button>
        </div>
        <div class="modal-body" style="padding: 0; background: #000; flex: none !important; height: auto !important; width: 100% !important; aspect-ratio: 16/9 !important; display: block !important;">
          <iframe id="guideVideoIframe" src="" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="display: block; border: 0; width: 100% !important; height: 100% !important; aspect-ratio: 16/9 !important;"></iframe>
        </div>
        <div class="modal-footer" style="padding: 12px 24px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end;">
          <button class="btn btn-ghost" onclick="closeVideoGuide()">Close</button>
        </div>
      </div>
    </div>

    <script>
        function openVideoGuide() {
            const modal = document.getElementById('videoGuideModal');
            const iframe = document.getElementById('guideVideoIframe');
            iframe.src = "https://www.youtube.com/embed/o57ugO4si4Q?si=DYx916UYFmCaqiY_&autoplay=1";
            modal.style.display = 'flex';
        }

        function closeVideoGuide() {
            const modal = document.getElementById('videoGuideModal');
            const iframe = document.getElementById('guideVideoIframe');
            iframe.src = "";
            modal.style.display = 'none';
        }
    </script>
</main>
@endsection

