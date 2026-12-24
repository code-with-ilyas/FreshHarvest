<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900">Reports</h2><p class="text-xs text-slate-500">Daily category sale report aur baqi reports — print ya CSV</p></div></x-slot>
<div class="max-w-7xl mx-auto space-y-4">
<section class="rounded-3xl bg-gradient-to-r from-navy-900 via-navy-800 to-brand-700 text-white shadow-md ring-1 ring-brand-600/40 px-6 sm:px-8 py-7">
<div class="flex flex-wrap items-center gap-5">
<span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-500 shadow-lg"><svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg></span>
<div class="flex-1 min-w-[16rem]"><p class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-brand-200 whitespace-nowrap">Main Report</p>
<h3 class="mt-0.5 text-xl sm:text-2xl font-extrabold whitespace-nowrap truncate">Category-wise Daily Sale Report</h3>
<p class="mt-1 text-sm text-brand-100 whitespace-nowrap truncate">Aaj ki sale category wise &nbsp;&bull;&nbsp; pichle din se muqabla &nbsp;&bull;&nbsp; A4 print</p></div>
<div class="flex flex-wrap items-center gap-2.5 shrink-0">
<a href="{{ route('admin.reports.category-daily',['date'=>today()->toDateString()]) }}" class="rounded-xl bg-brand-500 px-5 py-3 text-sm font-extrabold text-white shadow whitespace-nowrap hover:bg-brand-400">Today</a>
<a href="{{ route('admin.reports.category-daily',['date'=>today()->subDay()->toDateString()]) }}" class="rounded-xl bg-white/10 ring-1 ring-white/30 px-5 py-3 text-sm font-extrabold text-white whitespace-nowrap hover:bg-white/20">Yesterday</a>
<a href="{{ route('admin.reports.category-daily') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-extrabold text-navy-900 shadow whitespace-nowrap">Open Report</a>
<a href="{{ route('admin.reports.category-daily.print') }}" target="_blank" class="rounded-xl bg-navy-950/60 ring-1 ring-white/30 px-5 py-3 text-sm font-extrabold text-white whitespace-nowrap">A4 Print</a>
</div></div>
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
<div class="overflow-x-hidden"><table class="min-w-full text-sm">
<thead><tr class="text-left text-xs uppercase text-slate-500 border-b">@foreach($report['columns'] as $c)<th class="px-6 py-3 whitespace-nowrap">{{ $c }}</th>@endforeach</tr></thead>
<tbody>@forelse($report['rows'] as $row)<tr class="border-b border-slate-50 hover:bg-brand-50/40">@foreach($row as $cell)<td class="px-6 py-3 whitespace-nowrap">{{ $cell }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ max(1,count($report['columns'])) }}" class="px-6 py-10 text-center text-slate-500">No records in this date range.</td></tr>@endforelse</tbody></table></div>
</section></div></x-app-layout>
