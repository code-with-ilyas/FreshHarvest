<div class="overflow-x-hidden"><table class="min-w-full text-sm">
<thead><tr class="text-left text-xs uppercase text-slate-500 border-b"><th class="px-4 py-3 font-semibold">S.No</th><th class="px-6 py-3">Time</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Description</th><th class="px-6 py-3">IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr class="border-b border-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($logs->firstItem() ? $logs->firstItem() - 1 : 0) }}</td><td class="px-6 py-3 whitespace-nowrap">{{ $log->created_at->format('d-m-Y h:i A') }}</td>
<td class="px-4 py-3 whitespace-nowrap font-semibold text-navy-900">{{ $log->user?->name ?? 'System' }}</td>
<td class="px-4 py-3"><span class="rounded-full bg-brand-100 text-brand-800 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">{{ $log->action }}</span></td>
<td class="px-4 py-3">{{ $log->description }}</td><td class="px-6 py-3 whitespace-nowrap">{{ $log->ip_address ?: '—' }}</td></tr>
@empty<tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No activity recorded yet.</td></tr>@endforelse
</tbody></table></div><div class="px-6 py-4">{{ $logs->links() }}</div>
