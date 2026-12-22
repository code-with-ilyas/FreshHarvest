<x-guest-layout>
    <div class="text-center lg:text-left">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-extrabold uppercase tracking-widest text-brand-700 ring-1 ring-brand-100">
            <i data-lucide="leaf" class="h-3.5 w-3.5"></i> Welcome back
        </span>
        <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-navy-950">Staff Sign In</h2>
        <p class="mt-1.5 text-sm text-slate-500">Use the account created for you by the administrator.</p>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-7" x-data="{ showPassword: false }">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" class="font-bold text-slate-700" />
            <div class="relative mt-1.5">
                <i data-lucide="mail" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="you@freshharvest.local"
                       class="block w-full rounded-2xl border-slate-200 bg-slate-50/70 py-3.5 pl-12 pr-4 text-base font-medium text-slate-800 shadow-inner transition placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/15">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2 text-sm" />
        </div>

        <div class="mt-5">
            <x-input-label for="password" :value="__('Password')" class="font-bold text-slate-700" />
            <div class="relative mt-1.5">
                <i data-lucide="lock" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"></i>
                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                       placeholder="••••••••"
                       class="block w-full rounded-2xl border-slate-200 bg-slate-50/70 py-3.5 pl-12 pr-12 text-base font-medium text-slate-800 shadow-inner transition placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/15">
                <button type="button" @click="showPassword = !showPassword" tabindex="-1"
                        class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:bg-brand-50 hover:text-brand-700"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <i data-lucide="eye" class="h-5 w-5" x-show="!showPassword"></i>
                    <i data-lucide="eye-off" class="h-5 w-5" x-show="showPassword" x-cloak></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2 text-sm" />
        </div>

        <div class="mt-5 flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex cursor-pointer items-center">
                <input id="remember_me" type="checkbox" class="h-4.5 w-4.5 rounded-md border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500" name="remember">
                <span class="ms-2 text-sm font-medium text-slate-600">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-bold text-brand-700 transition hover:text-brand-800 hover:underline hover:underline-offset-4" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <button type="submit"
                class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-brand-600 via-brand-700 to-navy-800 px-6 py-4 text-base font-extrabold text-white shadow-xl shadow-brand-600/30 transition duration-300 hover:-translate-y-0.5 hover:shadow-2xl hover:shadow-brand-600/40 focus:outline-none focus:ring-4 focus:ring-brand-500/30 active:translate-y-0">
            <i data-lucide="log-in" class="h-5 w-5"></i> {{ __('Log in') }}
        </button>

        <p class="mt-5 flex items-center justify-center gap-1.5 text-center text-xs font-medium text-slate-400">
            <i data-lucide="shield-check" class="h-4 w-4 text-brand-500"></i>
            Secure staff access · No public registration
        </p>
    </form>
</x-guest-layout>
