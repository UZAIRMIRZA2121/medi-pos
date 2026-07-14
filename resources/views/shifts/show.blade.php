@extends('layouts.app')

@section('content')
<main class="page-content">
    <div class="page" id="page-shifts-show" style="max-width: 1200px; margin: 0 auto;">
      
      <!-- Back Link -->
      <div style="margin-bottom: 20px;">
          <a href="{{ route('shifts.index') }}" class="btn btn-sm btn-ghost" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
              Back to Shift History
          </a>
      </div>

      <!-- Shift Details Top Grid -->
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 25px;">
          
          <!-- Shift Info Card -->
          <div class="card" style="padding: 1.5rem;">
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                  <h4 style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--text-color);">Shift Info</h4>
                  <span class="badge" style="padding: 4px 10px; border-radius: 4px; background: {{ $shift->status === 'open' ? '#10b981' : '#64748b' }}; color: #fff; font-size: 11px; font-weight: 600;">
                      {{ ucfirst($shift->status) }}
                  </span>
              </div>
              
              <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                  <tr style="height: 35px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Shift ID:</td>
                      <td style="text-align: right; font-weight: 600;">#SH-{{ str_pad($shift->id, 4, '0', STR_PAD_LEFT) }}</td>
                  </tr>
                  <tr style="height: 35px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Cashier / Staff:</td>
                      <td style="text-align: right; font-weight: 600;">{{ $shift->staff ? $shift->staff->name : 'Admin (Owner)' }}</td>
                  </tr>
                  <tr style="height: 35px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Opened At:</td>
                      <td style="text-align: right; font-weight: 600;">{{ $shift->opened_at->format('Y-m-d h:i A') }}</td>
                  </tr>
                  <tr style="height: 35px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Closed At:</td>
                      <td style="text-align: right; font-weight: 600;">{{ $shift->closed_at ? $shift->closed_at->format('Y-m-d h:i A') : 'Active Shift' }}</td>
                  </tr>
                  <tr style="height: 35px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Duration:</td>
                      <td style="text-align: right; font-weight: 600;">
                          @php
                              $endTime = $shift->closed_at ?? now();
                              $diffInMinutes = (int) $shift->opened_at->diffInMinutes($endTime);
                              if ($diffInMinutes == 0) {
                                  echo '< 1 min';
                              } elseif ($diffInMinutes < 60) {
                                  echo $diffInMinutes . ' min';
                              } else {
                                  $hours = floor($diffInMinutes / 60);
                                  $minutes = $diffInMinutes % 60;
                                  echo $hours . ' hr ' . $minutes . ' min';
                              }
                          @endphp
                      </td>
                  </tr>
                  @if($shift->notes)
                  <tr>
                      <td colspan="2" style="padding-top: 15px; border-top: 1px solid var(--border-color);">
                          <div style="font-weight: 600; color: var(--text-muted); margin-bottom: 5px; font-size: 0.85rem;">Shift Notes:</div>
                          <div style="background: var(--bg-body); padding: 8px 12px; border-radius: 6px; font-style: italic; font-size: 0.85rem; color: var(--text-color);">
                              {!! nl2br(e($shift->notes)) !!}
                          </div>
                      </td>
                  </tr>
                  @endif
              </table>
          </div>

          <!-- Cash Flow / Drawer Summary Card -->
          <div class="card" style="padding: 1.5rem; border-left: 4px solid #3B82F6;">
              <div style="margin-bottom: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                  <h4 style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--text-color);">Cash Flow Summary (Drawer)</h4>
              </div>
              
              <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                  <tr style="height: 32px;">
                      <td style="color: var(--text-color); font-weight: 500;">(+) Opening Cash Balance:</td>
                      <td style="text-align: right; font-weight: 600;">PKR {{ number_format($summary['opening_balance'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #10b981; font-weight: 500;">(+) Cash Sales:</td>
                      <td style="text-align: right; font-weight: 600; color: #10b981;">PKR {{ number_format($summary['cash_sales'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #10b981; font-weight: 500;">(+) Customer Cash Payments:</td>
                      <td style="text-align: right; font-weight: 600; color: #10b981;">PKR {{ number_format($summary['customer_cash_payments'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #10b981; font-weight: 500;">(+) Supplier Receipts (Cash):</td>
                      <td style="text-align: right; font-weight: 600; color: #10b981;">PKR {{ number_format($summary['supplier_payments_received'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #10b981; font-weight: 500;">(+) Cash Received from Wallets:</td>
                      <td style="text-align: right; font-weight: 600; color: #10b981;">PKR {{ number_format($summary['cash_received_from_wallets'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #ef4444; font-weight: 500;">(-) Sales Refunds Paid (Cash):</td>
                      <td style="text-align: right; font-weight: 600; color: #ef4444;">PKR {{ number_format($summary['refunds_paid'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #ef4444; font-weight: 500;">(-) Expenses Paid (Cash):</td>
                      <td style="text-align: right; font-weight: 600; color: #ef4444;">PKR {{ number_format($summary['expenses_paid'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #ef4444; font-weight: 500;">(-) Cash Sent to Wallets (Withdrawals):</td>
                      <td style="text-align: right; font-weight: 600; color: #ef4444;">PKR {{ number_format($summary['cash_sent_to_wallets'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: #ef4444; font-weight: 500;">(-) Customer Refunds Paid (Cash):</td>
                      <td style="text-align: right; font-weight: 600; color: #ef4444;">PKR {{ number_format($summary['customer_refunds_paid'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 32px; border-bottom: 1px solid var(--border-color);">
                      <td style="color: #ef4444; font-weight: 500;">(-) Supplier Payments (Cash):</td>
                      <td style="text-align: right; font-weight: 600; color: #ef4444;">PKR {{ number_format($summary['supplier_payments_paid'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 40px; font-weight: 700; font-size: 0.95rem;">
                      <td style="color: var(--text-color);">(=) Expected Cash in Hand:</td>
                      <td style="text-align: right; color: var(--text-color);">PKR {{ number_format($summary['expected_cash'], 2) }}</td>
                  </tr>
                  <tr style="height: 35px; border-top: 1px dashed var(--border-color);">
                      <td style="color: var(--text-muted); font-weight: 500;">Actual Cash in Hand:</td>
                      <td style="text-align: right; font-weight: 700; font-size: 1rem; color: #3B82F6;">
                          {{ $shift->closing_balance ? 'PKR ' . number_format($shift->closing_balance, 2) : 'Active Shift' }}
                      </td>
                  </tr>
                  @if($shift->status === 'closed')
                      @php
                          $variance = $shift->closing_balance - $summary['expected_cash'];
                      @endphp
                      <tr style="height: 35px; font-weight: 700; font-size: 0.95rem; border-top: 1px solid var(--border-color);">
                          <td style="color: var(--text-color);">Shift Discrepancy (Variance):</td>
                          <td style="text-align: right; color: {{ $variance == 0 ? '#10b981' : ($variance > 0 ? '#3b82f6' : '#ef4444') }};">
                              {{ $variance == 0 ? 'Balanced' : ($variance > 0 ? '+' : '') . 'PKR ' . number_format($variance, 2) }}
                          </td>
                      </tr>
                  @endif
              </table>
          </div>

          <!-- Other Payment Methods Card -->
          <div class="card" style="padding: 1.5rem; border-left: 4px solid #8b5cf6;">
              <div style="margin-bottom: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                  <h4 style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--text-color);">Non-Cash Inflows (Digital)</h4>
              </div>
              
              <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                  <tr style="height: 32px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Card Sales:</td>
                      <td style="text-align: right; font-weight: 600;">PKR {{ number_format($summary['card_sales'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Online Sales:</td>
                      <td style="text-align: right; font-weight: 600;">PKR {{ number_format($summary['online_sales'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Customer Card Payments:</td>
                      <td style="text-align: right; font-weight: 600;">PKR {{ number_format($summary['customer_card_payments'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px;">
                      <td style="color: var(--text-muted); font-weight: 500;">Customer Online Payments:</td>
                      <td style="text-align: right; font-weight: 600;">PKR {{ number_format($summary['customer_online_payments'], 2) }}</td>
                  </tr>
                  <tr style="height: 32px; border-bottom: 1px solid var(--border-color);">
                      <td style="color: var(--text-muted); font-weight: 500;">Customer Ledger Sales (Credit):</td>
                      <td style="text-align: right; font-weight: 600;">PKR {{ number_format($summary['ledger_sales'] ?? 0, 2) }}</td>
                  </tr>
                  <tr style="height: 40px; font-weight: 700; font-size: 0.95rem;">
                      <td style="color: var(--text-color);">Total Digital/Credit Payments:</td>
                      <td style="text-align: right; color: #8b5cf6;">
                          PKR {{ number_format($summary['card_sales'] + $summary['online_sales'] + $summary['customer_card_payments'] + $summary['customer_online_payments'] + ($summary['ledger_sales'] ?? 0), 2) }}
                      </td>
                  </tr>
                  <tr style="height: 45px; font-weight: 800; font-size: 1.05rem; border-top: 2px solid var(--border-color);">
                      <td style="color: #3b82f6;">(=) Total Sale (Cash + Card + Online + Ledger):</td>
                      <td style="text-align: right; color: #3b82f6;">
                          PKR {{ number_format($summary['cash_sales'] + $summary['card_sales'] + $summary['online_sales'] + ($summary['ledger_sales'] ?? 0), 2) }}
                      </td>
                  </tr>
              </table>
          </div>

      </div>

      <!-- Shift Transactions Details -->
      <div class="card" style="margin-bottom: 25px; padding: 1.5rem;">
          <div style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
              <h4 style="margin: 0; font-size: 1.2rem; font-weight: 700; color: var(--text-color);">Shift Transactions / Ledger</h4>
          </div>

          <!-- Tabs for Sales, Expenses, and Ledger Payments -->
          <div style="margin-bottom: 1.5rem;">
              <div style="display: flex; gap: 10px; border-bottom: 1px solid var(--border-color);">
                  <button class="btn btn-ghost active-tab-btn" onclick="switchTab('sales-tab')" id="btn-sales-tab" style="padding: 10px 15px; border-bottom: 3px solid #3B82F6; border-radius: 0; font-weight: 600; color: #3B82F6; background: transparent; border-top: none; border-left: none; border-right: none; cursor: pointer;">Sales ({{ $sales->count() }})</button>
                  <button class="btn btn-ghost" onclick="switchTab('expenses-tab')" id="btn-expenses-tab" style="padding: 10px 15px; border-bottom: 3px solid transparent; border-radius: 0; font-weight: 600; color: var(--text-muted); background: transparent; border-top: none; border-left: none; border-right: none; cursor: pointer;">Expenses ({{ $expenses->count() }})</button>
                  <button class="btn btn-ghost" onclick="switchTab('payments-tab')" id="btn-payments-tab" style="padding: 10px 15px; border-bottom: 3px solid transparent; border-radius: 0; font-weight: 600; color: var(--text-muted); background: transparent; border-top: none; border-left: none; border-right: none; cursor: pointer;">Customer Ledger Payments ({{ $payments->count() }})</button>
                  <button class="btn btn-ghost" onclick="switchTab('refunds-tab')" id="btn-refunds-tab" style="padding: 10px 15px; border-bottom: 3px solid transparent; border-radius: 0; font-weight: 600; color: var(--text-muted); background: transparent; border-top: none; border-left: none; border-right: none; cursor: pointer;">Refunds ({{ $refunds->count() }})</button>
              </div>
          </div>

          <!-- Sales Tab Content -->
          <div id="sales-tab" class="tab-content">
              <div class="table-wrap">
                  <table class="table">
                      <thead>
                          <tr>
                              <th>Invoice No.</th>
                              <th>Customer</th>
                              <th>Payment Method</th>
                              <th>Subtotal</th>
                              <th>Grand Total</th>
                              <th>Paid Amount</th>
                              <th>Return Amount</th>
                              <th>Date</th>
                          </tr>
                      </thead>
                      <tbody>
                          @foreach($sales as $sale)
                          <tr>
                              <td><strong>{{ $sale->invoice_number }}</strong></td>
                              <td>{{ $sale->customer ? $sale->customer->name : 'Walk-in Customer' }}</td>
                              <td><span style="text-transform: uppercase; font-size: 11px; font-weight: 700; color: var(--text-muted)">{{ $sale->payment_method }}</span></td>
                              <td>PKR {{ number_format($sale->subtotal, 2) }}</td>
                              <td><strong>PKR {{ number_format($sale->grand_total, 2) }}</strong></td>
                              <td>PKR {{ number_format($sale->paid_amount, 2) }}</td>
                              <td>PKR {{ number_format($sale->return_amount, 2) }}</td>
                              <td>{{ $sale->created_at->format('h:i A') }}</td>
                          </tr>
                          @endforeach
                          @if($sales->isEmpty())
                          <tr>
                              <td colspan="8" style="text-align: center; padding: 20px; color: var(--text-muted);">No sales recorded during this shift.</td>
                          </tr>
                          @endif
                      </tbody>
                  </table>
              </div>
          </div>

          <!-- Expenses Tab Content -->
          <div id="expenses-tab" class="tab-content" style="display: none;">
              <div class="table-wrap">
                  <table class="table">
                      <thead>
                          <tr>
                              <th>Expense Name</th>
                              <th>Description</th>
                              <th>Amount</th>
                              <th>Status</th>
                              <th>Date</th>
                          </tr>
                      </thead>
                      <tbody>
                          @foreach($expenses as $expense)
                          <tr>
                              <td><strong>{{ $expense->name }}</strong></td>
                              <td>{{ $expense->desc ?? '-' }}</td>
                              <td><strong style="color: #ef4444;">PKR {{ number_format($expense->amount, 2) }}</strong></td>
                              <td>
                                  <span class="badge {{ $expense->status === 'paid' ? 'badge-success' : 'badge-warning' }}" style="padding: 4px 8px; border-radius: 4px; background: {{ $expense->status === 'paid' ? '#28a745' : '#ffc107' }}; color: {{ $expense->status === 'paid' ? '#fff' : '#000' }}; font-size: 11px; display:inline-block; font-weight: 600;">
                                      {{ ucfirst($expense->status) }}
                                  </span>
                              </td>
                              <td>{{ $expense->created_at->format('h:i A') }}</td>
                          </tr>
                          @endforeach
                          @if($expenses->isEmpty())
                          <tr>
                              <td colspan="5" style="text-align: center; padding: 20px; color: var(--text-muted);">No expenses recorded during this shift.</td>
                          </tr>
                          @endif
                      </tbody>
                  </table>
              </div>
          </div>

          <!-- Ledger Payments Tab Content -->
          <div id="payments-tab" class="tab-content" style="display: none;">
              <div class="table-wrap">
                  <table class="table">
                      <thead>
                          <tr>
                              <th>Payment ID</th>
                              <th>Customer</th>
                              <th>Payment Method</th>
                              <th>Amount</th>
                              <th>Notes</th>
                              <th>Date</th>
                          </tr>
                      </thead>
                      <tbody>
                          @foreach($payments as $payment)
                          <tr>
                              <td><strong>PAY-{{ str_pad($payment->id, 4, '0', STR_PAD_LEFT) }}</strong></td>
                              <td>{{ $payment->customer ? $payment->customer->name : 'N/A' }}</td>
                              <td><span style="text-transform: uppercase; font-size: 11px; font-weight: 700; color: var(--text-muted)">{{ $payment->payment_method }}</span></td>
                              <td><strong style="color: #10b981;">PKR {{ number_format($payment->amount, 2) }}</strong></td>
                              <td>{{ $payment->notes ?? '-' }}</td>
                              <td>{{ $payment->created_at->format('h:i A') }}</td>
                          </tr>
                          @endforeach
                          @if($payments->isEmpty())
                          <tr>
                              <td colspan="6" style="text-align: center; padding: 20px; color: var(--text-muted);">No ledger payments recorded during this shift.</td>
                          </tr>
                          @endif
                      </tbody>
                  </table>
              </div>
          </div>

          <!-- Refunds Tab Content -->
          <div id="refunds-tab" class="tab-content" style="display: none;">
              <div class="table-wrap">
                  <table class="table">
                      <thead>
                          <tr>
                              <th>Invoice No.</th>
                              <th>Customer</th>
                              <th>Amount Returned</th>
                              <th>Date</th>
                          </tr>
                      </thead>
                      <tbody>
                          @foreach($refunds as $refund)
                          <tr>
                              <td><strong>{{ $refund->sale ? $refund->sale->invoice_number : '-' }}</strong></td>
                              <td>{{ ($refund->sale && $refund->sale->customer) ? $refund->sale->customer->name : 'Walk-in Customer' }}</td>
                              <td><strong style="color: #ef4444;">PKR {{ number_format($refund->amount, 2) }}</strong></td>
                              <td>{{ $refund->created_at->format('h:i A') }}</td>
                          </tr>
                          @endforeach
                          @if($refunds->isEmpty())
                          <tr>
                              <td colspan="4" style="text-align: center; padding: 20px; color: var(--text-muted);">No refunds recorded during this shift.</td>
                          </tr>
                          @endif
                      </tbody>
                  </table>
              </div>
          </div>

      </div>

    </div>

    <!-- Script to handle switching tabs -->
    <script>
        function switchTab(tabId) {
            // Hide all tab contents
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.style.display = 'none');
            
            // Show target content
            document.getElementById(tabId).style.display = 'block';

            // Reset all buttons style
            const buttons = document.querySelectorAll('[id^="btn-"]');
            buttons.forEach(button => {
                button.style.color = 'var(--text-muted)';
                button.style.borderBottomColor = 'transparent';
            });

            // Set active button style
            const activeBtn = document.getElementById('btn-' + tabId);
            activeBtn.style.color = '#3B82F6';
            activeBtn.style.borderBottomColor = '#3B82F6';
        }
    </script>
</main>
@endsection
