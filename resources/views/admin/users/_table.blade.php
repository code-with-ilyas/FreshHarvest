<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Name</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Email</th>
                <th class="px-6 py-3 font-semibold">Role</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Joined</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($users as $user)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($users->firstItem() ? $users->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <span class="flex items-center gap-3">
                            <x-user-avatar :user="$user" class="h-9 w-9 text-xs" />
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-800 break-words">{{ $user->name }}</span>
                                <span class="block md:hidden text-xs text-slate-500 break-all">{{ $user->email }}</span>
                            </span>
                        </span>
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 break-all">{{ $user->email }}</td>
                    <td class="px-6 py-3.5">
                        <span class="inline-flex rounded-full bg-navy-50 text-navy-700 ring-1 ring-navy-100 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">
                            {{ $user->getRoleNames()->first() ?? 'No role' }}
                        </span>
                    </td>
                    <td class="px-6 py-3.5 hidden sm:table-cell">
                        @if ($user->is_active)
                            <span class="inline-flex rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-200 px-2.5 py-1 text-xs font-semibold">Active</span>
                        @else
                            <span class="inline-flex rounded-full bg-red-50 text-red-600 ring-1 ring-red-200 px-2.5 py-1 text-xs font-semibold">Inactive</span>
                        @endif
                    </td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-500 whitespace-nowrap">{{ $user->created_at->format(config('freshharvest.date_format')) }}</td>
                    <td class="px-6 py-3.5 text-right whitespace-nowrap">
                        @can('users.update')
                            @if (! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 {{ $user->is_active ? 'bg-white text-red-600 ring-red-200 hover:bg-red-50' : 'bg-white text-brand-700 ring-brand-200 hover:bg-brand-50' }}">
                                        {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">You</span>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-10 text-center text-slate-500">No users found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($users->hasPages())
    <div class="px-6 py-4 border-t border-slate-100">
        {{ $users->links() }}
    </div>
@endif
