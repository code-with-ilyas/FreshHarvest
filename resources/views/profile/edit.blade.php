<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-[#2B1607] leading-tight whitespace-nowrap">My Profile</h2>
            <p class="text-xs text-slate-500 whitespace-nowrap">Your photo, contact details and password</p>
        </div>
    </x-slot>

    {{-- Profile Design 5 — Minimal Elegant (no-scroll desktop) --}}
    <div class="mx-auto max-w-6xl" data-profile-design5>
        {{-- Slim header card --}}
        <section class="flex flex-wrap items-center gap-4 rounded-3xl bg-[#FFFDF7] px-6 py-4 shadow-sm ring-1 ring-[#E7D9B8]">
            <span id="photo-preview-wrap" class="relative shrink-0">
                <x-user-avatar :user="$user" class="h-[4.5rem] w-[4.5rem] text-2xl ring-2 ring-[#C9962E]" />
                <span class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full bg-[#2B1607] text-[#E9C46A] ring-2 ring-[#FFFDF7]" aria-hidden="true">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8h3l2-2h8l2 2h3v11H3z"/><circle cx="12" cy="13" r="3.5"/></svg>
                </span>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="truncate text-xl font-extrabold text-[#2B1607]">{{ $user->name }}</h3>
                    <span class="rounded-full bg-[#F7EBCB] px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-[#8A5A12] ring-1 ring-[#E7D9B8] whitespace-nowrap">{{ $user->getRoleNames()->first() ?? 'Staff' }}</span>
                </div>
                <p class="mt-1 truncate text-sm text-slate-500">
                    {{ $user->email }}@if ($user->phone) &nbsp;•&nbsp; {{ $user->phone }}@endif
                    &nbsp;•&nbsp; <span class="font-semibold {{ $user->is_active ? 'text-emerald-600' : 'text-red-600' }}">{{ $user->is_active ? 'Online' : 'Inactive' }}</span>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <label for="photo" class="cursor-pointer rounded-xl bg-white px-5 py-2.5 text-sm font-bold text-[#8A5A12] ring-1 ring-[#C9962E] transition hover:bg-[#F7EBCB] whitespace-nowrap">Change Photo</label>
                <button type="submit" form="profile-form" class="rounded-xl bg-gradient-to-r from-[#B9821F] to-[#D9A83C] px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:brightness-105 whitespace-nowrap">Save Changes</button>
            </div>
        </section>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-5">
            {{-- Personal Information --}}
            <section class="rounded-3xl bg-[#FFFDF7] px-6 py-5 shadow-sm ring-1 ring-[#E7D9B8] lg:col-span-3">
                <h3 class="flex items-center gap-2 font-extrabold text-[#2B1607] whitespace-nowrap">
                    <span class="h-5 w-1 rounded bg-[#C9962E]"></span> Personal Information
                </h3>

                <form id="profile-form" method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-4">
                    @csrf
                    @method('patch')

                    <input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" aria-label="Profile Photo">
                    <span class="sr-only">Profile Photo</span>
                    <x-input-error :messages="$errors->get('photo')" />
                    @if ($user->avatarUrl())
                        <label class="mb-3 inline-flex items-center gap-2 text-xs text-slate-500">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-[#B9821F] focus:ring-[#C9962E]">
                            Remove current photo
                        </label>
                    @endif

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="text-[11px] font-bold uppercase tracking-wider text-[#8A5A12]">Full Name</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                                   class="mt-1.5 block h-11 w-full rounded-xl border-[#E7D9B8] bg-white px-4 text-sm text-slate-800 shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]">
                            <x-input-error class="mt-1" :messages="$errors->get('name')" />
                        </div>
                        <div>
                            <label for="email" class="text-[11px] font-bold uppercase tracking-wider text-[#8A5A12]">Email Address</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                                   class="mt-1.5 block h-11 w-full rounded-xl border-[#E7D9B8] bg-white px-4 text-sm text-slate-800 shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]">
                            <x-input-error class="mt-1" :messages="$errors->get('email')" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="phone" class="text-[11px] font-bold uppercase tracking-wider text-[#8A5A12]">Phone Number</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" autocomplete="tel"
                               class="mt-1.5 block h-11 w-full rounded-xl border-[#E7D9B8] bg-white px-4 text-sm text-slate-800 shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]">
                        <x-input-error class="mt-1" :messages="$errors->get('phone')" />
                    </div>

                    @if (session('status') === 'profile-updated')
                        <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                           class="mt-3 text-sm font-semibold text-emerald-600">Saved.</p>
                    @endif
                </form>

                <dl class="mt-5 grid grid-cols-3 gap-3 border-t border-[#F0E4C8] pt-4">
                    <div class="rounded-2xl bg-[#FBF3DE] px-4 py-3 ring-1 ring-[#E7D9B8]">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-[#8A5A12]">Role</dt>
                        <dd class="mt-0.5 truncate text-sm font-bold text-[#2B1607]">{{ $user->getRoleNames()->first() ?? 'Staff' }}</dd>
                    </div>
                    <div class="rounded-2xl bg-[#FBF3DE] px-4 py-3 ring-1 ring-[#E7D9B8]">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-[#8A5A12]">Phone</dt>
                        <dd class="mt-0.5 truncate text-sm font-bold text-[#2B1607]">{{ $user->phone ?: 'Not set' }}</dd>
                    </div>
                    <div class="rounded-2xl bg-[#FBF3DE] px-4 py-3 ring-1 ring-[#E7D9B8]">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-[#8A5A12]">Status</dt>
                        <dd class="mt-0.5 truncate text-sm font-bold {{ $user->is_active ? 'text-emerald-600' : 'text-red-600' }}">{{ $user->is_active ? 'Online' : 'Inactive' }}</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs text-slate-400 whitespace-nowrap">Profile photo sidebar aur header mein show hoti hai.</p>
            </section>

            {{-- Change Password --}}
            <section class="relative overflow-hidden rounded-3xl bg-[#FFFDF7] px-6 py-5 shadow-sm ring-1 ring-[#E7D9B8] lg:col-span-2">
                <span class="absolute inset-x-6 top-0 h-1 rounded-b bg-gradient-to-r from-[#B9821F] to-[#D9A83C]" aria-hidden="true"></span>
                <h3 class="flex items-center gap-2 font-extrabold text-[#2B1607] whitespace-nowrap">
                    <span class="h-5 w-1 rounded bg-[#C9962E]"></span> Change Password
                </h3>

                <form method="post" action="{{ route('password.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('put')

                    <div>
                        <label for="update_password_current_password" class="text-[11px] font-bold uppercase tracking-wider text-[#8A5A12]">Current Password</label>
                        <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                               class="mt-1.5 block h-11 w-full rounded-xl border-[#E7D9B8] bg-white px-4 text-sm shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]">
                        <x-input-error class="mt-1" :messages="$errors->updatePassword->get('current_password')" />
                    </div>
                    <div>
                        <label for="update_password_password" class="text-[11px] font-bold uppercase tracking-wider text-[#8A5A12]">New Password</label>
                        <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                               class="mt-1.5 block h-11 w-full rounded-xl border-[#E7D9B8] bg-white px-4 text-sm shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]">
                        <x-input-error class="mt-1" :messages="$errors->updatePassword->get('password')" />
                    </div>
                    <div>
                        <label for="update_password_password_confirmation" class="text-[11px] font-bold uppercase tracking-wider text-[#8A5A12]">Confirm New Password</label>
                        <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                               class="mt-1.5 block h-11 w-full rounded-xl border-[#E7D9B8] bg-white px-4 text-sm shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]">
                        <x-input-error class="mt-1" :messages="$errors->updatePassword->get('password_confirmation')" />
                    </div>

                    <button type="submit" class="h-11 w-full rounded-xl bg-gradient-to-r from-[#B9821F] to-[#D9A83C] text-sm font-bold text-white shadow-sm transition hover:brightness-105">Update Password</button>
                    @if (session('status') === 'password-updated')
                        <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                           class="text-center text-sm font-semibold text-emerald-600">Saved.</p>
                    @endif
                </form>
                <p class="mt-3 text-center text-xs text-slate-400 whitespace-nowrap">Password change ke baad dobara login hoga.</p>
                <p class="mt-2 text-center">
                    <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                            class="text-xs font-semibold text-red-600 hover:underline">Delete Account</button>
                </p>
                <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
                    <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
                        @csrf
                        @method('delete')
                        <h2 class="font-bold text-red-700">Are you sure you want to delete your account?</h2>
                        <p class="mt-1 text-sm text-slate-500">Once your account is deleted, all of its data will be permanently deleted. Please be sure before continuing.</p>
                        <div class="mt-6">
                            <x-input-label for="password" value="Password" class="sr-only" />
                            <x-text-input id="password" name="password" type="password" class="mt-1 block w-3/4" placeholder="Password" />
                            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                        </div>
                        <div class="mt-6 flex justify-end">
                            <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                            <x-danger-button class="ms-3">Delete Account</x-danger-button>
                        </div>
                    </form>
                </x-modal>
            </section>
        </div>
    </div>

    <script>
        // Instant photo preview before saving.
        document.getElementById('photo')?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            document.getElementById('photo-preview-wrap').innerHTML =
                '<img src="' + url + '" alt="Photo preview" class="h-[4.5rem] w-[4.5rem] rounded-full object-cover ring-2 ring-[#C9962E]">';
        });
    </script>
</x-app-layout>
