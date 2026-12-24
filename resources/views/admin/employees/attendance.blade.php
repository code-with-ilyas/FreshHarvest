<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900">Attendance</h2><p class="text-xs text-slate-500">Mark daily attendance and see the monthly summary</p></div></x-slot>
<div class="max-w-7xl mx-auto space-y-4">
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3"><h3 class="font-bold text-navy-900 flex-1">Daily Attendance</h3>
<form method="GET"><input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border-slate-300 px-3 py-2 text-sm"></form></div>
<form method="POST" action="{{ route('admin.employees.attendance.store') }}">@csrf
<input type="hidden" name="attendance_date" value="{{ $date }}">
<div class="overflow-x-hidden"><table class="min-w-full text-sm"><thead><tr class="text-left text-xs uppercase text-slate-500 border-b"><th class="px-6 py-3">Employee</th><th class="px-4 py-3">Designation</th><th class="px-6 py-3">Status</th></tr></thead><tbody>
@forelse($employees as $employee)<tr class="border-b border-slate-50"><td class="px-6 py-3 font-semibold text-navy-900 whitespace-nowrap">{{ $employee->name }}</td><td class="px-4 py-3">{{ $employee->designation ?: '—' }}</td>
<td class="px-6 py-3"><select name="status[{{ $employee->id }}]" class="rounded-lg border-slate-300 px-3 py-2 text-sm">
@foreach(['present'=>'Present','absent'=>'Absent','half_day'=>'Half Day','leave'=>'Leave'] as $v=>$l)<option value="{{ $v }}" @selected(($records[$employee->id]->status ?? 'present')===$v)>{{ $l }}</option>@endforeach</select></td></tr>
@empty<tr><td colspan="3" class="px-6 py-8 text-center text-slate-500">No active employees. Add an employee first.</td></tr>@endforelse
</tbody></table></div>
@can('employees.update')<div class="px-6 py-4"><button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white whitespace-nowrap">Save Attendance</button></div>@endcan
</form></section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100"><h3 class="font-bold text-navy-900">Monthly Summary — {{ $month }}</h3></div>
<div class="overflow-x-hidden"><table class="min-w-full text-sm"><thead><tr class="text-left text-xs uppercase text-slate-500 border-b"><th class="px-6 py-3">Employee</th><th class="px-4 py-3 text-right">Present</th><th class="px-4 py-3 text-right">Absent</th><th class="px-4 py-3 text-right">Half Day</th><th class="px-6 py-3 text-right">Leave</th></tr></thead><tbody>
@foreach($summaries as $s)<tr class="border-b border-slate-50"><td class="px-6 py-3 font-semibold whitespace-nowrap">{{ $s['employee']->name }}</td><td class="px-4 py-3 text-right">{{ $s['present'] }}</td><td class="px-4 py-3 text-right">{{ $s['absent'] }}</td><td class="px-4 py-3 text-right">{{ $s['half_day'] }}</td><td class="px-6 py-3 text-right">{{ $s['leave'] }}</td></tr>@endforeach
</tbody></table></div></section></div></x-app-layout>
