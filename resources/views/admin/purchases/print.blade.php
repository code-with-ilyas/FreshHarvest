<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase {{ $purchase->invoice_no }} — {{ $shopName }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1E293B; margin: 32px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #15803D; padding-bottom: 14px; }
        .shop { font-size: 24px; font-weight: 800; color: #166534; }
        .tag { font-size: 12px; color: #64748B; }
        .inv { text-align: right; font-size: 13px; }
        .inv b { font-size: 16px; color: #166534; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 13px; }
        th { background: #166534; color: #fff; text-align: left; padding: 8px 10px; }
        td { padding: 8px 10px; border-bottom: 1px solid #E2E8F0; }
        .right { text-align: right; }
        .totals { margin-left: auto; width: 300px; margin-top: 16px; font-size: 13px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .grand { border-top: 2px solid #15803D; font-weight: 800; font-size: 15px; color: #166534; }
        .due { font-weight: 800; color: #DC2626; font-size: 15px; }
        .foot { margin-top: 28px; font-size: 11px; color: #94A3B8; text-align: center; }
        @media print { body { margin: 12px; } }
    </style>
</head>
<body>
    <div class="head">
        <div>
            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="" style="height:48px;margin-bottom:6px">@endif
            <div class="shop">{{ $shopName }}</div>
            <div class="tag">Kaju, Pista, Badam — Fresh & Pure</div>
        </div>
        <div class="inv">
            <b>Purchase Invoice</b><br>
            {{ $purchase->invoice_no }}<br>
            Date: {{ $purchase->purchase_date->format(config('freshharvest.date_format')) }}<br>
            Supplier: {{ $purchase->supplier?->name }}
            @if ($purchase->supplier?->phone)<br>{{ $purchase->supplier->phone }}@endif
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Fruit</th><th>Quantity</th><th>Rate (Rs)</th><th class="right">Total (Rs)</th></tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $item)
                <tr>
                    <td>{{ $item->product?->name }}</td>
                    <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3), '0'), '.') }} {{ strtoupper($item->unit ?? $item->product?->unit ?? '') }}</td>
                    <td>{{ number_format((float) $item->rate, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span>Rs {{ number_format((float) $purchase->subtotal, 2) }}</span></div>
        <div><span>Transport</span><span>Rs {{ number_format((float) $purchase->transport_cost, 2) }}</span></div>
        <div><span>Loading</span><span>Rs {{ number_format((float) $purchase->loading_cost, 2) }}</span></div>
        <div><span>Tax</span><span>Rs {{ number_format((float) $purchase->tax_amount, 2) }}</span></div>
        <div><span>Discount</span><span>− Rs {{ number_format((float) $purchase->discount, 2) }}</span></div>
        <div class="grand"><span>Grand Total</span><span>Rs {{ number_format((float) $purchase->total_amount, 2) }}</span></div>
        <div><span>Paid ({{ ucfirst($purchase->payment_method ?? 'cash') }})</span><span>Rs {{ number_format((float) $purchase->paid_amount, 2) }}</span></div>
        <div class="due"><span>Due (Baqaya)</span><span>Rs {{ number_format((float) $purchase->due_amount, 2) }}</span></div>
        @if ((float) $purchase->returned_amount > 0)
            <div><span>Returned value</span><span>Rs {{ number_format((float) $purchase->returned_amount, 2) }}</span></div>
        @endif
    </div>

    @if ($purchase->notes)<p style="font-size:12px;color:#64748B">Notes: {{ $purchase->notes }}</p>@endif
    <div class="foot">{{ $shopName }} · Purchase invoice {{ $purchase->invoice_no }}</div>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 250));
        window.onafterprint = () => { if (window.opener) window.close(); };
    </script>
</body>
</html>
