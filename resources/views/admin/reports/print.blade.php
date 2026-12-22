<!DOCTYPE html><html><head><meta charset="utf-8"><title>{{ $title }} — {{ $shopName }}</title>
<style>body{font-family:Arial,sans-serif;color:#1E293B;margin:32px}h1{color:#166534;margin:0}.sub{color:#64748B;font-size:13px}table{width:100%;border-collapse:collapse;margin-top:18px;font-size:13px}th{background:#15803D;color:#fff;text-align:left;padding:8px}td{border-bottom:1px solid #E2E8F0;padding:8px}.totals{margin-top:16px;font-weight:bold}img{height:48px}@media print{button{display:none}}</style></head>
<body onafterprint="window.close()">
@if($logoUrl)<img src="{{ $logoUrl }}" alt="">@endif
<h1>{{ $shopName }}</h1><p class="sub">{{ $title }} · {{ \Illuminate\Support\Carbon::parse($from)->format('d-m-Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d-m-Y') }}</p>
<table><thead><tr>@foreach($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
@foreach($report['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach
</tbody></table>
@foreach($report['totals'] as $k=>$v)<p class="totals">{{ $k }}: {{ $v }}</p>@endforeach
<button onclick="window.print()">Print / Save PDF</button>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),300));</script>
</body></html>
