<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $sale->invoice_no }} — {{ \App\Models\Setting::shopName() }}</title>
<style>
    body{font-family:'Courier New',monospace;color:#111;margin:0 auto;padding:10px;width:300px;font-size:13px}
    .center{text-align:center}.shop{font-size:19px;font-weight:800}.tag{font-size:11px;color:#555}
    hr{border:none;border-top:1px dashed #999;margin:8px 0}
    table{width:100%;border-collapse:collapse}td{padding:2px 0;vertical-align:top}.right{text-align:right}
    .grand{font-size:16px;font-weight:800}.due{font-weight:800}
    @media print{body{width:auto;padding:0}}
</style></head>
<body>
    <div class="center">
        @if (\App\Models\Setting::logoUrl())<img src="{{ \App\Models\Setting::logoUrl() }}" alt="" style="height:44px">@endif
        <div class="shop">{{ \App\Models\Setting::shopName() }}</div>
        <div class="tag">{{ \App\Models\Setting::tagline() }}</div>
        @if (\App\Models\Setting::get('shop_address'))<div class="tag">{{ \App\Models\Setting::get('shop_address') }}</div>@endif
        @if (\App\Models\Setting::get('shop_phone'))<div class="tag">{{ \App\Models\Setting::get('shop_phone') }}</div>@endif
    </div>
    <hr>
    <table>
        <tr><td>Invoice</td><td class="right"><b>{{ $sale->invoice_no }}</b></td></tr>
        <tr><td>Date</td><td class="right">{{ $sale->sale_date->format(config('freshharvest.date_format').' h:i A') }}</td></tr>
        <tr><td>Customer</td><td class="right">{{ $sale->customer?->name ?? 'Walk-in' }}</td></tr>
        <tr><td>Cashier</td><td class="right">{{ $sale->creator?->name ?? '—' }}</td></tr>
    </table>
    <hr>
    <table>
        @foreach ($sale->items as $item)
        <tr><td colspan="2"><b>{{ $item->product->name }}</b></td></tr>
        <tr><td>{{ rtrim(rtrim(number_format($item->quantity,3),'0'),'.') }} {{ strtoupper($item->product->baseUnit()) }} x Rs {{ number_format($item->rate,2) }}</td>
            <td class="right">Rs {{ number_format($item->total,2) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="right">Rs {{ number_format($sale->subtotal,2) }}</td></tr>
        @if ($sale->discount > 0)<tr><td>Discount</td><td class="right">- Rs {{ number_format($sale->discount,2) }}</td></tr>@endif
        <tr class="grand"><td>TOTAL</td><td class="right">Rs {{ number_format($sale->total_amount,2) }}</td></tr>
        <tr><td>Paid ({{ ucfirst($sale->payment_method) }})</td><td class="right">Rs {{ number_format($sale->paid_amount,2) }}</td></tr>
        @if ($sale->due_amount > 0)<tr class="due"><td>DUE</td><td class="right">Rs {{ number_format($sale->due_amount,2) }}</td></tr>@endif
    </table>
    <hr>
    <div class="center tag">{{ \App\Models\Setting::get('receipt_footer') ?: 'Thank you for shopping with us!' }}</div>
    <script>window.addEventListener('load',()=>{window.print();});window.addEventListener('afterprint',()=>{window.close();});</script>
</body></html>
