<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $sale->invoice_no }} — {{ \App\Models\Setting::shopName() }}</title>
<style>
    body{font-family:Arial,Helvetica,sans-serif;color:#1E293B;margin:32px}
    .head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #B45309;padding-bottom:14px}
    .shop{font-size:24px;font-weight:800;color:#78350F}.tag{font-size:12px;color:#64748B}
    .inv{text-align:right;font-size:13px}.inv b{font-size:16px;color:#78350F}
    table{width:100%;border-collapse:collapse;margin-top:18px;font-size:13px}
    th{background:#78350F;color:#fff;text-align:left;padding:8px 10px}
    td{padding:8px 10px;border-bottom:1px solid #E2E8F0}.right{text-align:right}
    .totals{margin-left:auto;width:300px;margin-top:16px;font-size:13px}
    .totals div{display:flex;justify-content:space-between;padding:4px 0}
    .grand{border-top:2px solid #B45309;font-weight:800;font-size:15px;color:#78350F}
    .due{font-weight:800;color:#DC2626}
    .foot{margin-top:28px;font-size:11px;color:#94A3B8;text-align:center}
    @media print{body{margin:12px}}
</style></head>
<body>
    <div class="head">
        <div>
            <img src="{{ \App\Models\Setting::logoUrl() }}" alt="logo" style="height:56px;margin-bottom:6px">
            <div class="shop">{{ \App\Models\Setting::shopName() }}</div>
            <div class="tag">{{ \App\Models\Setting::tagline() }}</div>
            <div class="tag">{{ \App\Models\Setting::get('shop_address') }} {{ \App\Models\Setting::get('shop_phone') }}</div>
        </div>
        <div class="inv"><b>{{ $sale->invoice_no }}</b><br>{{ $sale->sale_date->format(config('freshharvest.date_format').' h:i A') }}<br>
            Customer: {{ $sale->customer?->name ?? 'Walk-in' }}@if($sale->customer?->phone) ({{ $sale->customer->phone }})@endif<br>
            Cashier: {{ $sale->creator?->name ?? '—' }}</div>
    </div>
    <table>
        <thead><tr><th>S.No</th><th>Dry Fruit</th><th class="right">Qty</th><th class="right">Rate</th><th class="right">Total</th></tr></thead>
        <tbody>
        @foreach ($sale->items as $item)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $item->product->name }}</td>
                <td class="right">{{ rtrim(rtrim(number_format($item->quantity,3),'0'),'.') }} {{ strtoupper($item->product->baseUnit()) }}</td>
                <td class="right">Rs {{ number_format($item->rate,2) }}</td>
                <td class="right">Rs {{ number_format($item->total,2) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="totals">
        <div><span>Subtotal</span><span>Rs {{ number_format($sale->subtotal,2) }}</span></div>
        @if ($sale->discount > 0)<div><span>Discount</span><span>- Rs {{ number_format($sale->discount,2) }}</span></div>@endif
        <div class="grand"><span>Grand Total</span><span>Rs {{ number_format($sale->total_amount,2) }}</span></div>
        <div><span>Paid ({{ ucfirst($sale->payment_method) }})</span><span>Rs {{ number_format($sale->paid_amount,2) }}</span></div>
        @if ($sale->due_amount > 0)<div class="due"><span>Due</span><span>Rs {{ number_format($sale->due_amount,2) }}</span></div>@endif
    </div>
    <div class="foot">{{ \App\Models\Setting::get('receipt_footer') ?: 'Thank you for shopping with us!' }}</div>
    <script>window.addEventListener('load',()=>{window.print();});window.addEventListener('afterprint',()=>{window.close();});</script>
</body></html>
