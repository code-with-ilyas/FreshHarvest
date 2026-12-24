<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900">{{ $employee->name }}</h2><p class="text-xs text-slate-500">{{ $employee->designation ?: 'Employee' }} · Ledger, attendance and salary</p></div></x-slot>
<div class="max-w-7xl mx-auto space-y-4">
<section class="rounded-2xl bg-navy-900 text-white px-6 py-5 flex flex-wrap items-center gap-5">
@if($employee->photoUrl())<img src="{{ $employee->photoUrl() }}" class="h-16 w-16 rounded-2xl object-cover" alt="">@else<span class="h-16 w-16 rounded-2xl bg-brand-600 flex items-center justify-center text-2xl font-bold">{{ strtoupper(substr($employee->name,0,1)) }}</span>@endif
<div class="flex-1 min-w-[12rem]"><p class="text-xl font-bold">{{ $employee->name }}</p><p class="text-sm text-navy-100">{{ $employee->phone ?: '—' }} · {{ $employee->cnic ?: 'CNIC not set' }}</p>
<p class="text-xs text-navy-200">Joined {{ optional($employee->joining_date)->format('d-m-Y') ?: '—' }} · {{ $employee->is_active?'Active':'Inactive' }}</p></div>
<div class="text-right"><p class="text-xs text-navy-200">Monthly Salary</p><p class="text-2xl font-bold">Rs {{ number_format($employee->salary,2) }}</p>
<p class="text-xs text-accent-300">Outstanding advance: Rs {{ number_format($employee->outstandingAdvance(),2) }}</p></div>
</section>
<section class="grid grid-cols-2 sm:grid-cols-4 gap-4">
@foreach([['Present',$summary['present']],['Absent',$summary['absent']],['Half Day',$summary['half_day']],['Leave',$summary['leave']]] as [$l,$v])
<div class="rounded-2xl bg-white ring-1 ring-slate-200 px-5 py-4"><p class="text-xs uppercase text-slate-500">{{ $l }} ({{ $month }})</p><p class="text-2xl font-bold text-navy-900">{{ $v }}</p></div>@endforeach
</section>
@can('employees.update')
<section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
<form method="POST" action="{{ route('admin.employees.advances.store',$employee) }}" class="rounded-2xl bg-white ring-1 ring-slate-200 p-6 space-y-3">
@csrf<h3 class="font-bold text-navy-900">Give Advance</h3>
<div class="grid grid-cols-2 gap-3">
<div><label class="text-sm font-semibold">Amount (Rs)</label><input name="amount" type="number" step="0.01" min="0.01" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold">Date</label><input name="payment_date" type="date" value="{{ today()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold">Method</label><select name="method" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm">@foreach(['cash'=>'Cash','bank'=>'Bank','jazzcash'=>'JazzCash','easypaisa'=>'Easypaisa'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
<div><label class="text-sm font-semibold">Notes</label><input name="notes" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div></div>
<button class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white whitespace-nowrap">Record Advance</button></form>
<form method="POST" action="{{ route('admin.employees.salaries.store',$employee) }}" class="rounded-2xl bg-white ring-1 ring-slate-200 p-6 space-y-3">
@csrf<h3 class="font-bold text-navy-900">Pay Salary</h3>
<div class="grid grid-cols-2 gap-3">
<div><label class="text-sm font-semibold">Month</label><input name="month" type="month" value="{{ now()->format('Y-m') }}" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold">Gross (Rs)</label><input name="gross" type="number" step="0.01" min="0" value="{{ $employee->salary }}" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold">Other Deduction</label><input name="deduction_amount" type="number" step="0.01" min="0" value="0" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold">Date</label><input name="payment_date" type="date" value="{{ today()->toDateString() }}" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold">Method</label><select name="method" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm">@foreach(['cash'=>'Cash','bank'=>'Bank','jazzcash'=>'JazzCash','easypaisa'=>'Easypaisa'] as $v=>$l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
<div><label class="text-sm font-semibold">Notes</label><input name="notes" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div></div>
<p class="text-xs text-slate-500">Outstanding advance (Rs {{ number_format($employee->outstandingAdvance(),2) }}) is deducted automatically. Net = Gross − Advance − Deduction.</p>
<button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white whitespace-nowrap">Pay Salary</button></form>
</section>@endcan
<section class="rounded-2xl bg-white ring-1 ring-slate-200 overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3"><h3 class="font-bold text-navy-900 flex-1">Salary & Advance History</h3>
<form method="GET" class="flex items-center gap-2"><input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="rounded-lg border-slate-300 px-3 py-2 text-sm"></form></div>
<div class="overflow-x-hidden"><table class="min-w-full text-sm"><thead><tr class="text-left text-xs uppercase text-slate-500 border-b"><th class="px-6 py-3">Date</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Month</th><th class="px-4 py-3 text-right">Gross</th><th class="px-4 py-3 text-right">Advance</th><th class="px-4 py-3 text-right">Deduction</th><th class="px-4 py-3 text-right">Net Paid</th><th class="px-6 py-3">Method</th></tr></thead><tbody>
@forelse($payments as $p)<tr class="border-b border-slate-50"><td class="px-6 py-3 whitespace-nowrap">{{ $p->payment_date->format('d-m-Y') }}</td>
<td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {{ $p->type==='advance'?'bg-amber-100 text-amber-800':'bg-brand-100 text-brand-800' }}">{{ ucfirst($p->type) }}</span></td>
<td class="px-4 py-3">{{ $p->month }}</td><td class="px-4 py-3 text-right">Rs {{ number_format($p->basic_salary,2) }}</td>
<td class="px-4 py-3 text-right">Rs {{ number_format($p->advance_amount,2) }}</td><td class="px-4 py-3 text-right">Rs {{ number_format($p->deduction_amount,2) }}</td>
<td class="px-4 py-3 text-right font-bold">Rs {{ number_format($p->net_paid,2) }}</td><td class="px-6 py-3 capitalize">{{ $p->method }}</td></tr>
@empty<tr><td colspan="8" class="px-6 py-8 text-center text-slate-500">No salary or advance records yet.</td></tr>@endforelse
</tbody></table></div><div class="px-6 py-4">{{ $payments->links() }}</div></section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100"><h3 class="font-bold text-navy-900">Attendance — {{ $month }}</h3></div>
<div class="overflow-x-hidden"><table class="min-w-full text-sm"><tbody>
@forelse($attendances as $a)<tr class="border-b border-slate-50"><td class="px-6 py-3">{{ $a->attendance_date->format('d-m-Y') }}</td><td class="px-4 py-3 capitalize">{{ str_replace('_',' ',$a->status) }}</td></tr>
@empty<tr><td class="px-6 py-8 text-center text-slate-500">No attendance marked this month.</td></tr>@endforelse
</tbody></table></div><div class="px-6 py-4">{{ $attendances->links() }}</div></section>
</div></x-app-layout>
