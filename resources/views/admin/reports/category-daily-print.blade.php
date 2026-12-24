<!DOCTYPE html><html><head><meta charset="utf-8"><title>Daily Sale Report {{ $date }} — {{ $shopName }}</title>
<style>
@page{size:A4;margin:14mm}body{font-family:Arial,sans-serif;color:#2b2118;margin:0;font-size:13px}
.head{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #b8860b;padding-bottom:10px}
h1{margin:0;color:#3b2412;font-size:24px;white-space:nowrap}.sub{color:#7a6a55;font-size:12px;margin-top:3px;white-space:nowrap}
.title{text-align:right}.title b{font-size:17px;color:#8a6508;white-space:nowrap}
table{width:100%;border-collapse:collapse;margin-top:14px}th{background:#3b2412;color:#f5d67b;text-align:left;padding:8px;white-space:nowrap}
td{border-bottom:1px solid #eadfc8;padding:7px 8px;white-space:nowrap}.r{text-align:right}
.cat td{background:#fbf3e4;font-weight:bold;color:#6b4a12}.grand td{background:#3b2412;color:#fff;font-weight:bold;font-size:15px}
.summary{display:flex;gap:12px;margin-top:14px}.box{flex:1;border:1px solid #eadfc8;border-radius:10px;padding:10px}.box p{margin:0;color:#7a6a55;font-size:11px;text-transform:uppercase;font-weight:bold;white-space:nowrap}.box b{font-size:16px;white-space:nowrap}
.foot{margin-top:18px;color:#7a6a55;font-size:11px;display:flex;justify-content:space-between;white-space:nowrap}
@media print{button{display:none}}
</style></head>
<body onafterprint="window.close()">
@php $rs = fn($v) => 'Rs '.number_format((float)$v,2); $qty = fn($v) => rtrim(rtrim(number_format((float)$v,3),'0'),'.') ?: '0'; @endphp
<div class="head"><div>@if($logoUrl)<img src="{{ $logoUrl }}" style="height:44px" alt="">@endif<h1>{{ $shopName }}</h1><p class="sub">{{ $address }} {{ $phone ? '· '.$phone : '' }}</p></div>
<div class="title"><b>Category-wise Daily Sale Report</b><p class="sub">{{ \Illuminate\Support\Carbon::parse($date)->format('l, d-m-Y') }}</p></div></div>
<div class="summary">
<div class="box"><p>Total Sale</p><b>{{ $rs($grandTotal) }}</b></div>
<div class="box"><p>Previous Day ({{ \Illuminate\Support\Carbon::parse($prevDate)->format('d-m-Y') }})</p><b>{{ $rs($prevTotal) }}</b></div>
<div class="box"><p>Difference</p><b>{{ $difference>=0?'+':'' }}{{ $rs($difference) }}</b></div>
<div class="box"><p>Invoices</p><b>{{ $invoices }}</b></div>
</div>
<table><thead><tr><th>Category / Item</th><th class="r">Quantity</th><th class="r">Amount</th></tr></thead><tbody>
@forelse($categories as $cat)
<tr class="cat"><td>{{ $cat['name'] }}</td><td class="r">{{ $qty($cat['qty']) }}</td><td class="r">{{ $rs($cat['amount']) }}</td></tr>
@foreach($cat['items'] as $item)<tr><td>&nbsp;&nbsp;&nbsp;{{ $item['name'] }}</td><td class="r">{{ $qty($item['qty']) }} {{ $item['unit'] }}</td><td class="r">{{ $rs($item['amount']) }}</td></tr>@endforeach
@empty<tr><td colspan="3" style="text-align:center;padding:24px">Is din koi sale nahi hui.</td></tr>@endforelse
<tr class="grand"><td>GRAND TOTAL</td><td></td><td class="r">{{ $rs($grandTotal) }}</td></tr>
</tbody></table>
<div class="foot"><span>Expenses today: {{ $rs($expenses) }}</span><span>Printed {{ now()->format('d-m-Y h:i A') }}</span></div>
<button onclick="window.print()" style="margin-top:16px;padding:10px 18px">Print / Save PDF</button>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),300));</script>
</body></html>
