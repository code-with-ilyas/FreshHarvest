<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

        <title><?php echo e(\App\Models\Setting::shopName()); ?></title>
        <link rel="icon" href="<?php echo e(\App\Models\Setting::logoUrl() ?? asset('favicon.svg')); ?>">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    </head>
    <body class="font-sans antialiased bg-[#F8FAFC] text-[#1E293B]">
        <div class="min-h-screen flex" x-data="{ sidebarOpen: false }">
            
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-navy-950/60 lg:hidden"></div>

            
            <aside class="fixed inset-y-0 left-0 z-40 w-64 bg-navy-900 text-white flex flex-col transform transition-transform duration-200 lg:static lg:translate-x-0"
                   :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
                <a href="<?php echo e(route('dashboard')); ?>" class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
                    <?php if (isset($component)) { $__componentOriginal92a23937c3bba477110d5e4ca0ba019d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92a23937c3bba477110d5e4ca0ba019d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.freshharvest-mark','data' => ['class' => 'h-11 w-11']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('freshharvest-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-11 w-11']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92a23937c3bba477110d5e4ca0ba019d)): ?>
<?php $attributes = $__attributesOriginal92a23937c3bba477110d5e4ca0ba019d; ?>
<?php unset($__attributesOriginal92a23937c3bba477110d5e4ca0ba019d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92a23937c3bba477110d5e4ca0ba019d)): ?>
<?php $component = $__componentOriginal92a23937c3bba477110d5e4ca0ba019d; ?>
<?php unset($__componentOriginal92a23937c3bba477110d5e4ca0ba019d); ?>
<?php endif; ?>
                    <span class="min-w-0">
                        <span class="block font-bold text-base leading-tight truncate"><?php echo e(\App\Models\Setting::shopName()); ?></span>
                        <span class="block text-xs text-accent-300"><?php echo e(\App\Models\Setting::tagline()); ?></span>
                    </span>
                </a>

                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('dashboard.view')): ?>
                        <a href="<?php echo e(route('dashboard')); ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap <?php echo e(request()->routeIs('dashboard') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10'); ?>">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>
                            Dashboard
                        </a>
                    <?php endif; ?>

                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.view')): ?>
                        <a href="<?php echo e(route('admin.users.index')); ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap <?php echo e(request()->routeIs('admin.users.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10'); ?>">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 015-3.87M12 12a4 4 0 100-8 4 4 0 000 8zm6-4a3 3 0 11-3-3"/></svg>
                            Users
                        </a>
                    <?php endif; ?>

                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.view')): ?>
                        <a href="<?php echo e(route('admin.settings.edit')); ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap <?php echo e(request()->routeIs('admin.settings.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10'); ?>">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.9 1.2 1.7 1.7 0 012.9 1.7 1.7 1.7 0 002.1 2.1 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1.2 2.9 1.7 1.7 0 01-2.9 2.9 1.7 1.7 0 00-2.9 1.2 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.9-1.2 1.7 1.7 0 01-2.9-2.9 1.7 1.7 0 00-1.2-2.9 1.7 1.7 0 010-3.4 1.7 1.7 0 002.1-2.1 1.7 1.7 0 012.9-1.7 1.7 1.7 0 002.9-1.2z"/><circle cx="12" cy="12" r="3"/></svg>
                            Settings
                        </a>
                    <?php endif; ?>
                </nav>

                <div class="px-5 py-4 border-t border-white/10 text-xs text-navy-200">
                    <p class="truncate"><?php echo e(\App\Models\Setting::get('shop_phone') ?: 'Phone not set'); ?></p>
                    <p class="mt-0.5"><?php echo e(now()->format(config('freshharvest.date_format'))); ?></p>
                </div>
            </aside>

            
            <div class="flex-1 min-w-0 flex flex-col">
                <header class="sticky top-0 z-20 bg-white border-b border-slate-200">
                    <div class="flex items-center gap-3 px-4 sm:px-6 py-3">
                        <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 rounded-md text-slate-600 hover:bg-slate-100" aria-label="Open menu">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                        </button>
                        <div class="min-w-0 flex-1">
                            <?php if(isset($header)): ?>
                                <?php echo e($header); ?>

                            <?php endif; ?>
                        </div>

                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" @click.outside="open = false"
                                    class="flex items-center gap-2.5 rounded-full pl-1 pr-3 py-1 hover:bg-slate-100">
                                <span class="h-9 w-9 rounded-full bg-brand-600 text-white flex items-center justify-center font-semibold text-sm">
                                    <?php echo e(collect(explode(' ', auth()->user()->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')); ?>

                                </span>
                                <span class="hidden sm:block text-left leading-tight">
                                    <span class="block text-sm font-semibold text-slate-800 truncate max-w-[10rem]"><?php echo e(auth()->user()->name); ?></span>
                                    <span class="block text-xs text-slate-500"><?php echo e(auth()->user()->getRoleNames()->first() ?? 'Staff'); ?></span>
                                </span>
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-52 rounded-xl bg-white shadow-lg ring-1 ring-slate-200 py-1.5 z-30">
                                <a href="<?php echo e(route('dashboard')); ?>" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Home</a>
                                <a href="<?php echo e(route('profile.edit')); ?>" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profile</a>
                                <form method="POST" action="<?php echo e(route('logout')); ?>">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Log Out</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 px-4 sm:px-6 py-6">
                    <?php echo e($slot); ?>

                </main>

                <footer class="px-4 sm:px-6 py-4 border-t border-slate-200 bg-white text-xs text-slate-500 flex flex-wrap items-center justify-between gap-2">
                    <span><?php echo e(\App\Models\Setting::get('footer_text')); ?></span>
                    <span><?php echo e(now()->format(config('freshharvest.date_format'))); ?> · <?php echo e(config('app.timezone')); ?></span>
                </footer>
            </div>
        </div>

        
        <?php if(session('success') || session('error')): ?>
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)" x-transition
                 class="fixed bottom-5 right-5 z-50 max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg <?php echo e(session('success') ? 'bg-brand-600 text-white' : 'bg-red-600 text-white'); ?>">
                <?php echo e(session('success') ?? session('error')); ?>

            </div>
        <?php endif; ?>
    </body>
</html>
<?php /**PATH /home/hatch/workspace/projects/FreshHarvest/resources/views/layouts/app.blade.php ENDPATH**/ ?>