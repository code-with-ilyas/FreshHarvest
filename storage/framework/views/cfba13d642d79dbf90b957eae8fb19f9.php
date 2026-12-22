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
    <body class="font-sans text-slate-800 antialiased">
        <div class="min-h-screen flex">
            
            <div class="hidden lg:flex lg:w-1/2 bg-navy-900 text-white flex-col justify-between p-12">
                <div class="flex items-center gap-3">
                    <?php if (isset($component)) { $__componentOriginal92a23937c3bba477110d5e4ca0ba019d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92a23937c3bba477110d5e4ca0ba019d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.freshharvest-mark','data' => ['class' => 'h-12 w-12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('freshharvest-mark'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'h-12 w-12']); ?>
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
                    <div>
                        <p class="font-bold text-lg leading-tight"><?php echo e(\App\Models\Setting::shopName()); ?></p>
                        <p class="text-sm text-navy-200"><?php echo e(\App\Models\Setting::tagline()); ?></p>
                    </div>
                </div>
                <div>
                    <h1 class="text-3xl font-bold leading-snug">Fresh fruit.<br>Clear billing.<br>Honest stock.</h1>
                    <p class="mt-4 text-navy-200 max-w-md">Staff sign-in for the FreshHarvest fruit shop system. Accounts are created by the administrator — there is no public registration.</p>
                </div>
                <p class="text-sm text-navy-300">
                    <?php echo e(\App\Models\Setting::get('shop_address') ?: ''); ?>

                    <?php if(\App\Models\Setting::get('shop_phone')): ?>
                        <span class="block mt-1"><?php echo e(\App\Models\Setting::get('shop_phone')); ?></span>
                    <?php endif; ?>
                </p>
            </div>

            
            <div class="flex-1 flex flex-col justify-center px-6 py-10 bg-slate-50">
                <div class="w-full max-w-md mx-auto">
                    <div class="lg:hidden flex items-center gap-3 mb-8">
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
                        <div>
                            <p class="font-bold leading-tight"><?php echo e(\App\Models\Setting::shopName()); ?></p>
                            <p class="text-xs text-slate-500"><?php echo e(\App\Models\Setting::tagline()); ?></p>
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 px-6 py-8">
                        <?php echo e($slot); ?>

                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
<?php /**PATH /home/hatch/workspace/projects/FreshHarvest/resources/views/layouts/guest.blade.php ENDPATH**/ ?>