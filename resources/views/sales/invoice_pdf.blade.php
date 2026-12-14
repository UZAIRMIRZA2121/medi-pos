<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Receipt - {{ $sale->invoice_number }}</title>
    <style>
        @page { size: 77mm auto; margin: 0; }
        body { 
            background: #fff; 
            margin: 0 auto; 
            padding: 8px;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000;
            max-width: 260px;
        }
        .r-center { text-align: center; }
        .r-logo {
            width: 36px; height: 36px;
            background: #000;
            border-radius: 50%;
            margin: 0 auto 4px;
            color: #fff;
            font-size: 16px;
            line-height: 36px;
            text-align: center;
        }
        .r-store-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .r-store-sub { font-size: 10px; line-height: 1.5; }
        .r-divider { border: none; border-top: 1px dashed #000; margin: 4px 0; }
        .r-divider-solid { border: none; border-top: 1px solid #000; margin: 4px 0; }
        
        .table-meta { width: 100%; border-collapse: collapse; font-size: 11px; margin: 1px 0; }
        .table-meta td { padding: 1px 0; }
        .table-meta td.val { text-align: right; }

        .r-items { width: 100%; border-collapse: collapse; margin: 3px 0; }
        .r-items thead tr { border-bottom: 1px solid #000; border-top: 1px solid #000; }
        .r-items th {
            font-size: 10px;
            padding: 2px;
            text-transform: uppercase;
        }
        .r-items th.center, .r-items td.center { text-align: center; }
        .r-items th.right, .r-items td.right { text-align: right; }
        .r-items td {
            font-size: 11px;
            padding: 2px;
            vertical-align: top;
            border-bottom: 1px dashed #666;
        }
        .r-items tbody tr:last-child td { border-bottom: none; }
        .r-totals { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 2px; }
        .r-totals td { padding: 1px 0; }
        .r-totals td:last-child { text-align: right; }
        .r-grand { font-size: 13px; font-weight: bold; }
        .r-footer { text-align: center; font-size: 11px; margin-top: 3px; line-height: 1.6; }
        .r-thanks { font-size: 10px; font-weight: bold; margin-bottom: 8px;}
    </style>
</head>
<body>
    @php
        $settings = \App\Models\BusinessSetting::first();
        $storeName = $settings->business_name ?? 'MediPos';
        $address = $settings->address ?? "Shop #12, Main Market\nFaisalabad";
        
        $customer = $sale->customer;
        
        $deducted = $sale->grand_total - $sale->paid_amount;
        if($deducted < 0) $deducted = 0;
    @endphp

    <div class="r-center">
        @if($settings && $settings->logo)
            <img src="{{ public_path('storage/'.$settings->logo) }}" style="max-height:40px; margin-bottom: 5px;">
        @else
            <div class="r-logo">{{ substr($storeName, 0, 1) }}</div>
        @endif
        
        <div class="r-store-name">{{ $storeName }}</div>
        <div class="r-store-sub">
            {!! nl2br(e($address)) !!}
        </div>
        <div style="font-weight:bold; font-size:14px; margin-top:5px;">INVOICE</div>
    </div>

    <hr class="r-divider-solid"/>

    <table class="table-meta">
        <tr><td>Invoice#</td><td class="val">{{ $sale->invoice_number }}</td></tr>
        <tr><td>Date</td><td class="val">{{ $sale->created_at->format('d/m/Y, h:i A') }}</td></tr>
        <tr><td>Cashier</td><td class="val">{{ $sale->staff ? $sale->staff->name : 'Admin' }}</td></tr>
        <tr><td>Payment</td><td class="val" style="text-transform:capitalize">{{ $sale->payment_method }}</td></tr>
    </table>

    <hr class="r-divider"/>

    <table class="table-meta">
        <tr><td>Customer</td><td class="val">{{ $customer ? $customer->name : 'Walk-in' }}</td></tr>
        @if($customer && $customer->phone)
        <tr><td>Phone</td><td class="val">{{ $customer->phone }}</td></tr>
        @endif
    </table>

    <hr class="r-divider-solid"/>

    <table class="r-items">
        <thead>
            <tr>
                <th style="width:42%; text-align:left;">ITEM</th>
                <th class="center" style="width:10%">QTY</th>
                <th class="right" style="width:22%">PRICE</th>
                <th class="right" style="width:26%">AMT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
            <tr>
                <td>{{ $item->medicine ? $item->medicine->name : 'Item' }}</td>
                <td class="center">{{ $item->quantity }}</td>
                <td class="right">{{ number_format($item->price, 2) }}</td>
                <td class="right">{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <hr class="r-divider-solid"/>

    <table class="r-totals">
        <tr><td>Subtotal</td><td>PKR {{ number_format($sale->subtotal, 2) }}</td></tr>
        @if($sale->discount_percent > 0)
        <tr><td>Discount ({{ $sale->discount_percent }}%)</td><td>- PKR {{ number_format($sale->subtotal * ($sale->discount_percent/100), 2) }}</td></tr>
        @endif
        @if($sale->tax_percent > 0)
        <tr><td>Tax ({{ $sale->tax_percent }}%)</td><td>+ PKR {{ number_format($sale->subtotal * ($sale->tax_percent/100), 2) }}</td></tr>
        @endif
    </table>

    <hr class="r-divider-solid"/>

    <table class="r-totals">
        <tr class="r-grand"><td>GRAND TOTAL</td><td>PKR {{ number_format($sale->grand_total, 2) }}</td></tr>
    </table>

    <hr class="r-divider"/>

    <table class="r-totals">
        <tr><td>Paid ({{ $sale->payment_method }})</td><td>PKR {{ number_format($sale->paid_amount, 2) }}</td></tr>
        @if($customer && $sale->payment_method == 'ledger')
            <tr><td style="color:#555;">Deducted from Balance</td><td style="color:#555;">PKR {{ number_format($deducted, 2) }}</td></tr>
        @endif
    </table>

    <hr class="r-divider"/>

    <div class="r-footer">
        <div class="r-thanks">Thank you!</div>
        
        @if($customer)
        <hr class="r-divider"/>
        <div style="margin-top: 5px; padding: 5px 0;">
            <div style="font-weight:bold; font-size: 12px; margin-bottom:3px; text-transform:uppercase;">CUSTOMER LEDGER</div>
            <table style="width:100%; font-size: 11px; text-align: left; border-collapse: collapse;">
                <tr><td>Debit (Bill)</td><td style="text-align:right">PKR {{ number_format($sale->grand_total, 2) }}</td></tr>
                <tr><td>Credit (Paid)</td><td style="text-align:right">PKR {{ number_format($sale->paid_amount, 2) }}</td></tr>
                <tr>
                    <td style="font-weight:bold; padding-top: 5px;">{{ $customer->balance > 0 ? 'Remaining Payable' : ($customer->balance < 0 ? 'Advance Balance' : 'Current Balance') }}</td>
                    <td style="text-align:right; font-weight:bold; padding-top: 5px;">PKR {{ number_format(abs($customer->balance), 2) }}</td>
                </tr>
            </table>
        </div>
        <hr class="r-divider"/>
        <hr class="r-divider"/>
        @endif
        
        <div style="margin-top: 8px; font-size: 11px;">
            Developed with &hearts; by <strong>MUtech-Studio</strong><br>
            <strong>0308-6452242</strong>
            @if (!empty($licenseWatermark))
                <div style="font-size: 7px; color: #666;">Lic: {{ $licenseWatermark }}</div>
            @endif
        </div>
    </div>
</body>
</html>
