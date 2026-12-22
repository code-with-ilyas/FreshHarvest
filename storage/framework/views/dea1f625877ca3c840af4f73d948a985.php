
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['class' => 'h-10 w-10']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['class' => 'h-10 w-10']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php ($logoUrl = \App\Models\Setting::logoUrl()); ?>

<?php if($logoUrl): ?>
    <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e(\App\Models\Setting::shopName()); ?>" <?php echo e($attributes->merge(['class' => $class.' rounded-lg object-contain bg-white'])); ?>>
<?php else: ?>
    <span <?php echo e($attributes->merge(['class' => $class.' inline-flex items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-accent-500 text-white shrink-0'])); ?> aria-hidden="true">
        <svg class="h-3/5 w-3/5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
    </span>
<?php endif; ?>
<?php /**PATH /home/hatch/workspace/projects/FreshHarvest/resources/views/components/freshharvest-mark.blade.php ENDPATH**/ ?>