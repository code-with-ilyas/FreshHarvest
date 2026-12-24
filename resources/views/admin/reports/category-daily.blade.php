<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900 whitespace-nowrap">Category-wise Daily Sale Report</h2><p class="text-xs text-slate-500 whitespace-nowrap">Har category ki daily sale — A4 print ke sath</p></div></x-slot>
@php $rs = fn($v) => 'Rs '.number_format((float)$v,2); $qty = fn($v) => rtrim(rtrim(number_format((float)$v,3),'0'),'.') ?: '0'; @endphp
<div class="max-w-5xl mx-auto space-y-4">
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-4 flex flex-wrap items-end gap-3">
  <div><label class="text-sm font-semibold text-slate-700 whitespace-nowrap">Date</label>
  <input type="date" value="{{ $date }}" onchange="window.location='{{ route('admin.reports.index') }}?date='+this.value" class="mt-1 block rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
  <a href="{{ route('admin.reports.index',['date'=>today()->toDateString()]) }}" class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-bold text-white whitespace-nowrap">Today</a>
  <a href="{{ route('admin.reports.index',['date'=>today()->subDay()->toDateString()]) }}" class="rounded-lg ring-1 ring-slate-300 px-4 py-2.5 text-sm font-bold whitespace-nowrap">Yesterday</a>
  <form method="GET" action="{{ route('admin.reports.index') }}" class="flex items-end gap-2 flex-1 min-w-56">
    <input type="hidden" name="date" value="{{ $date }}">
    <div class="flex-1"><label class="text-sm font-semibold text-slate-700 whitespace-nowrap">Search</label>
    <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Category, product, customer ya invoice search karen…" class="mt-1 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
    <button class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-bold text-white whitespace-nowrap">Search</button>
    @if(!empty($search))<a href="{{ route('admin.reports.index',['date'=>$date]) }}" class="rounded-lg ring-1 ring-slate-300 px-4 py-2.5 text-sm font-bold whitespace-nowrap">Clear</a>@endif
  </form>
  <a href="{{ route('admin.reports.category-daily.print',['date'=>$date]) }}" target="_blank" class="rounded-lg bg-navy-900 px-5 py-2.5 text-sm font-bold text-white whitespace-nowrap">A4 Print</a>
</section>
<section class="grid grid-cols-2 lg:grid-cols-4 gap-3">
  @foreach([[ 'Total Sale', $rs($grandTotal)], ['Previous Day Sale', $rs($prevTotal)], ['Difference', ($difference>=0?'+ ':'').$rs($difference)], ['Invoices / Expenses', $invoices.' / '.$rs($expenses)]] as [$label,$value])
  <div class="rounded-2xl bg-white ring-1 ring-slate-200 px-4 py-4 shadow-sm"><p class="text-xs font-bold uppercase text-slate-500 whitespace-nowrap truncate">{{ $label }}</p><p class="mt-1 text-lg font-extrabold text-navy-900 whitespace-nowrap truncate">{{ $value }}</p></div>
  @endforeach
</section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3"><h3 class="font-bold text-navy-900 whitespace-nowrap flex-1">{{ \Illuminate\Support\Carbon::parse($date)->format('l, d-m-Y') }}</h3><span class="rounded-full bg-brand-100 text-brand-800 px-3 py-1 text-sm font-bold whitespace-nowrap">Grand Total: {{ $rs($grandTotal) }}</span></div>
@forelse($categories as $cat)
<div class="border-b border-slate-100 last:border-0">
  <div class="px-5 py-3 bg-[#FBF6EA] flex items-center gap-3"><h4 class="font-extrabold text-brand-800 whitespace-nowrap truncate flex-1">{{ $cat['name'] }}</h4><span class="text-sm font-bold whitespace-nowrap">{{ $qty($cat['qty']) }} qty</span><span class="text-sm font-extrabold text-navy-900 whitespace-nowrap">{{ $rs($cat['amount']) }}</span></div>
  <table class="min-w-full text-sm"><tbody>
  @foreach($cat['items'] as $item)
  <tr class="border-b border-slate-50 last:border-0"><td class="px-5 py-2.5 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration }}</td><td class="px-5 py-2.5 font-semibold whitespace-nowrap">{{ $item['name'] }}</td><td class="px-5 py-2.5 text-right whitespace-nowrap">{{ $qty($item['qty']) }} {{ $item['unit'] }}</td><td class="px-5 py-2.5 text-right font-bold whitespace-nowrap">{{ $rs($item['amount']) }}</td></tr>
  @endforeach
  </tbody></table>
</div>
@empty<p class="px-5 py-10 text-center text-slate-500">Is din koi sale nahi hui.</p>@endforelse
</section>

{{-- Matched sales (customer/invoice search) + other reports --}}
@if(!empty($search) && isset($matchedSales) && $matchedSales->isNotEmpty())
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-5 py-3 border-b border-slate-100"><h3 class="font-bold text-navy-900 whitespace-nowrap">Matched Sales — "{{ $search }}"</h3></div>
<table class="min-w-full text-sm"><tbody>
@foreach($matchedSales as $s)
<tr class="border-b border-slate-50 last:border-0"><td class="px-5 py-2.5 font-semibold text-slate-500">{{ $loop->iteration }}</td><td class="px-5 py-2.5 font-semibold whitespace-nowrap">{{ $s->invoice_no }}</td><td class="px-5 py-2.5 whitespace-nowrap">{{ $s->customer?->name ?? 'Walk-in' }}</td><td class="px-5 py-2.5 text-right font-bold whitespace-nowrap">Rs {{ number_format($s->total_amount,2) }}</td>
<td class="px-5 py-2.5"><div class="flex justify-end gap-1.5 whitespace-nowrap"><a href="{{ route('admin.sales.print',$s) }}?format=thermal" target="_blank" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-bold text-white">Thermal Print</a><a href="{{ route('admin.sales.print',$s) }}?format=a4" target="_blank" class="rounded-lg ring-1 ring-slate-300 px-3 py-1.5 text-xs font-bold">A4 Print</a></div></td></tr>
@endforeach
</tbody></table></section>
@endif
@if(isset($reports))
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-4">
<h3 class="font-bold text-navy-900 whitespace-nowrap mb-3">Other Reports</h3>
<div class="flex flex-wrap gap-2">
@foreach($reports as $key=>$label)
<a href="{{ route('admin.reports.index',['report'=>$key]) }}" class="rounded-full ring-1 ring-slate-300 px-4 py-2 text-sm font-semibold whitespace-nowrap hover:bg-brand-50">{{ $label }}</a>
@endforeach
</div></section>
@endif
</div></x-app-layout>
