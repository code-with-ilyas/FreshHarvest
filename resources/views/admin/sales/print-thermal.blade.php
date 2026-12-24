<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $sale->invoice_no }} — {{ \App\Models\Setting::shopName() }}</title>
<style>
    *{box-sizing:border-box}
    body{font-family:'Segoe UI',Arial,sans-serif;color:#111;margin:0 auto;padding:12px 10px;width:302px;font-size:12px;line-height:1.35}
    .center{text-align:center}
    .logo{height:54px;max-width:120px;object-fit:contain}
    .shop{font-size:18px;font-weight:800;letter-spacing:.2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .tag{font-size:10.5px;color:#444;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .rule{border:none;border-top:1.5px solid #111;margin:8px 0}
    .dash{border:none;border-top:1px dashed #888;margin:8px 0}
    table{width:100%;border-collapse:collapse;table-layout:fixed}
    td,th{padding:2.5px 0;vertical-align:middle;white-space:nowrap;overflow:hidden}
    .right{text-align:right}
    .meta td:first-child{color:#555;width:34%}
    .meta td:last-child{font-weight:700;text-align:right;text-overflow:ellipsis}
    .items th{font-size:10px;text-transform:uppercase;letter-spacing:.4px;color:#333;border-bottom:1px solid #111;padding-bottom:4px}
    .items td{border-bottom:1px dotted #ccc}
    .c-sno{width:9%}.c-item{width:39%}.c-qty{width:16%}.c-rate{width:17%}.c-amt{width:19%}
    .item-name{font-weight:700;text-overflow:ellipsis}
    .totals td:first-child{color:#333}
    .totals td:last-child{text-align:right;font-weight:700}
    .grand td{font-size:15px;font-weight:800;border-top:1.5px solid #111;border-bottom:1.5px solid #111;padding:5px 0}
    .due td{font-weight:800}
    .foot{font-size:11px;color:#333}
    @media print{body{width:auto;padding:0}@page{margin:4mm}}
</style></head>
<body>
    <div class="center">
        <img class="logo" src="{{ \App\Models\Setting::logoUrl() }}" alt="logo">
        <div class="shop">{{ \App\Models\Setting::shopName() }}</div>
        @if (\App\Models\Setting::tagline())<div class="tag">{{ \App\Models\Setting::tagline() }}</div>@endif
        @if (\App\Models\Setting::get('shop_address'))<div class="tag">{{ \App\Models\Setting::get('shop_address') }}</div>@endif
        @if (\App\Models\Setting::get('shop_phone'))<div class="tag">Phone: {{ \App\Models\Setting::get('shop_phone') }}</div>@endif
    </div>
    <hr class="rule">
    <table class="meta">
        <tr><td>Invoice</td><td>{{ $sale->invoice_no }}</td></tr>
        <tr><td>Date</td><td>{{ $sale->sale_date->format(config('freshharvest.date_format').' h:i A') }}</td></tr>
        <tr><td>Customer</td><td>{{ $sale->customer?->name ?? 'Walk-in Customer' }}</td></tr>
        <tr><td>Cashier</td><td>{{ $sale->creator?->name ?? '—' }}</td></tr>
    </table>
    <hr class="dash">
    <table class="items">
        <thead><tr>
            <th class="c-sno">S.No</th><th class="c-item">Item</th>
            <th class="c-qty right">Qty</th><th class="c-rate right">Rate</th><th class="c-amt right">Amount</th>
        </tr></thead>
        <tbody>
        @foreach ($sale->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td class="item-name" title="{{ $item->product->name }}">{{ $item->product->name }}</td>
            <td class="right">{{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }} {{ strtoupper($item->product->baseUnit()) }}</td>
            <td class="right">{{ number_format($item->rate, 2) }}</td>
            <td class="right"><b>{{ number_format($item->total, 2) }}</b></td>
        </tr>
        @endforeach
        </tbody>
    </table>
    <table class="totals" style="margin-top:6px">
        <tr><td>Subtotal</td><td>Rs {{ number_format($sale->subtotal, 2) }}</td></tr>
        @if ($sale->discount > 0)<tr><td>Discount</td><td>- Rs {{ number_format($sale->discount, 2) }}</td></tr>@endif
        <tr class="grand"><td>GRAND TOTAL</td><td>Rs {{ number_format($sale->total_amount, 2) }}</td></tr>
        <tr><td>Received ({{ ucfirst($sale->payment_method) }})</td><td>Rs {{ number_format($sale->paid_amount, 2) }}</td></tr>
        @if ($sale->due_amount > 0)<tr class="due"><td>DUE / UDHAAR</td><td>Rs {{ number_format($sale->due_amount, 2) }}</td></tr>@endif
    </table>
    <hr class="dash">
    <div class="center foot">{{ \App\Models\Setting::get('receipt_footer') ?: 'Thank you for shopping with us!' }}</div>
    <div class="center tag">Kaju • Pista • Badam • Khajoor — Fresh &amp; Pure</div>
    <script>window.addEventListener('load',()=>{window.print();});window.addEventListener('afterprint',()=>{window.close();});</script>
</body></html>
