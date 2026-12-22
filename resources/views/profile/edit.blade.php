<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">My Profile</h2>
            <p class="text-xs text-slate-500">Your photo, contact details and password</p>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Profile hero card --}}
        <section class="rounded-2xl overflow-hidden bg-white ring-1 ring-slate-200 shadow-sm">
            <div class="bg-gradient-to-r from-navy-900 via-brand-700 to-accent-500 px-6 py-6 text-white">
                <div class="flex flex-wrap items-center gap-5">
                    <x-user-avatar :user="$user" class="h-20 w-20 text-2xl ring-4 ring-white/40" />
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xl font-extrabold truncate">{{ $user->name }}</h3>
                        <p class="text-sm text-brand-50 truncate">{{ $user->email }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="inline-flex rounded-full bg-white/15 ring-1 ring-white/30 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">
                                {{ $user->getRoleNames()->first() ?? 'Staff' }}
                            </span>
                            <span class="inline-flex rounded-full bg-white/15 ring-1 ring-white/30 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">
                                {{ $user->is_active ? 'Active account' : 'Inactive account' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 px-6 py-5 text-sm">
                <div>
                    <dt class="text-slate-500">Phone</dt>
                    <dd class="font-semibold text-slate-800">{{ $user->phone ?: 'Not set' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Member since</dt>
                    <dd class="font-semibold text-slate-800">{{ $user->created_at->format(config('freshharvest.date_format')) }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Last login</dt>
                    <dd class="font-semibold text-slate-800">
                        {{ $user->last_login_at ? $user->last_login_at->format(config('freshharvest.date_format').' h:i A') : 'This session' }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-6">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-6">
            @include('profile.partials.update-password-form')
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-red-100 shadow-sm px-6 py-6">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
