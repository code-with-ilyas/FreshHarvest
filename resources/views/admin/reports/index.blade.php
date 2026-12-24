<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900">Reports</h2><p class="text-xs text-slate-500">Daily category sale report aur baqi reports — print ya CSV</p></div></x-slot>
<div class="max-w-7xl mx-auto space-y-4">
<section class="rounded-2xl bg-navy-900 text-white shadow-sm px-6 py-5 flex flex-wrap items-center gap-3">
<div class="flex-1 min-w-0"><h3 class="font-extrabold whitespace-nowrap truncate">Category-wise Daily Sale Report</h3><p class="text-sm text-navy-200 whitespace-nowrap truncate">Daily sale, pichle din se muqabla, A4 print</p></div>
<a href="{{ route('admin.reports.category-daily') }}" class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-bold text-white whitespace-nowrap">Open Report</a>
<a href="{{ route('admin.reports.category-daily.print') }}" target="_blank" class="rounded-lg bg-white px-5 py-2.5 text-sm font-bold text-navy-900 whitespace-nowrap">A4 Print</a>
</section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-4">
<form method="GET" class="flex flex-wrap items-end gap-3">
<div class="flex-1 min-w-[14rem]"><label class="text-sm font-semibold text-slate-700">Report</label>
<select name="report" onchange="this.form.submit()" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm">
@foreach($reports as $key=>$label)<option value="{{ $key }}" @selected($type===$key)>{{ $label }}</option>@endforeach</select></div>
<div><label class="text-sm font-semibold text-slate-700">From</label><input type="date" name="from" value="{{ $from }}" onchange="this.form.submit()" class="mt-1 rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold text-slate-700">To</label><input type="date" name="to" value="{{ $to }}" onchange="this.form.submit()" class="mt-1 rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<a href="{{ route('admin.reports.print',['report'=>$type,'from'=>$from,'to'=>$to]) }}" target="_blank" class="rounded-lg bg-navy-900 px-4 py-2.5 text-sm font-semibold text-white whitespace-nowrap">Print</a>
@can('reports.export')<a href="{{ route('admin.reports.export',['report'=>$type,'from'=>$from,'to'=>$to]) }}" class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white whitespace-nowrap">Export CSV</a>@endcan
</form></section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100 flex flex-wrap gap-3 items-center"><h3 class="font-bold text-navy-900 flex-1">{{ $reports[$type] }}</h3>
<span class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($from)->format('d-m-Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d-m-Y') }}</span>
@foreach($report['totals'] as $k=>$v)<span class="rounded-full bg-brand-100 text-brand-800 px-3 py-1 text-sm font-bold whitespace-nowrap">{{ $k }}: {{ $v }}</span>@endforeach</div>
<div class="overflow-x-auto"><table class="min-w-full text-sm">
<thead><tr class="text-left text-xs uppercase text-slate-500 border-b">@foreach($report['columns'] as $c)<th class="px-6 py-3 whitespace-nowrap">{{ $c }}</th>@endforeach</tr></thead>
<tbody>@forelse($report['rows'] as $row)<tr class="border-b border-slate-50 hover:bg-brand-50/40">@foreach($row as $cell)<td class="px-6 py-3 whitespace-nowrap">{{ $cell }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ max(1,count($report['columns'])) }}" class="px-6 py-10 text-center text-slate-500">No records in this date range.</td></tr>@endforelse</tbody></table></div>
</section></div></x-app-layout>
