<div class="overflow-x-hidden"><table class="min-w-full text-sm">
<thead><tr class="text-left text-xs uppercase tracking-wide text-slate-500 border-b border-slate-100"><th class="px-4 py-3 font-semibold">S.No</th>
<th class="px-6 py-3">Employee</th><th class="px-4 py-3">Designation</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3 text-right">Monthly Salary</th><th class="px-4 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th></tr></thead>
<tbody>
@forelse($employees as $employee)
<tr class="border-b border-slate-50 hover:bg-brand-50/40"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($employees->firstItem() ? $employees->firstItem() - 1 : 0) }}</td>
<td class="px-6 py-3"><div class="flex items-center gap-3 whitespace-nowrap">
@if($employee->photoUrl())<img src="{{ $employee->photoUrl() }}" class="h-10 w-10 rounded-full object-cover" alt="">@else<span class="h-10 w-10 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold">{{ strtoupper(substr($employee->name,0,1)) }}</span>@endif
<span><span class="block font-semibold text-navy-900">{{ $employee->name }}</span><span class="block text-xs text-slate-500">{{ $employee->cnic ?: 'CNIC not set' }}</span></span></div></td>
<td class="px-4 py-3 whitespace-nowrap">{{ $employee->designation ?: '—' }}</td>
<td class="px-4 py-3 whitespace-nowrap">{{ $employee->phone ?: '—' }}</td>
<td class="px-4 py-3 text-right whitespace-nowrap font-semibold">Rs {{ number_format($employee->salary,2) }}</td>
<td class="px-4 py-3">@if($employee->is_active)<span class="rounded-full bg-brand-100 text-brand-800 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">Active</span>@else<span class="rounded-full bg-slate-100 text-slate-600 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">Inactive</span>@endif</td>
<td class="px-6 py-3"><div class="flex justify-end gap-1.5 flex-nowrap whitespace-nowrap">
<a href="{{ route('admin.employees.show',$employee) }}" class="rounded-lg bg-navy-900 text-white px-3 py-1.5 text-xs font-semibold hover:bg-navy-800">Ledger</a>
@can('employees.update')<a href="{{ route('admin.employees.edit',$employee) }}" class="rounded-lg bg-brand-600 text-white px-3 py-1.5 text-xs font-semibold hover:bg-brand-700">Edit</a>
<form method="POST" action="{{ route('admin.employees.toggle-active',$employee) }}">@csrf @method('PATCH')<button class="rounded-lg bg-amber-100 text-amber-800 px-3 py-1.5 text-xs font-semibold whitespace-nowrap">{{ $employee->is_active?'Deactivate':'Reactivate' }}</button></form>@endcan
@can('employees.delete')<form method="POST" action="{{ route('admin.employees.destroy',$employee) }}" onsubmit="return confirm('Delete this employee?')">@csrf @method('DELETE')<button class="rounded-lg ring-1 ring-red-300 text-red-700 px-3 py-1.5 text-xs font-semibold">Delete</button></form>@endcan
</div></td></tr>
@empty<tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">No employees yet.</td></tr>@endforelse
</tbody></table></div>
<div class="px-6 py-4">{{ $employees->links() }}</div>
