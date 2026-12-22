<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
     <?php $__env->slot('header', null, []); ?> 
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Dashboard</h2>
            <p class="text-xs text-slate-500"><?php echo e(now()->format(config('freshharvest.datetime_format'))); ?></p>
        </div>
     <?php $__env->endSlot(); ?>

    <?php ($rs = fn ($v) => 'Rs '.number_format((float) $v, 2)); ?>

    <div class="max-w-7xl mx-auto space-y-6">
        <section class="rounded-2xl bg-gradient-to-r from-navy-800 via-brand-700 to-brand-600 text-white px-6 py-6 shadow-sm">
            <h3 class="text-xl font-bold">Welcome, <?php echo e(auth()->user()->name); ?></h3>
            <p class="mt-1 text-sm text-brand-100">
                <?php echo e($shop['shop_name']); ?> — <?php echo e(\App\Models\Setting::tagline()); ?>.
                Every figure below comes from real records; a fresh shop honestly shows zero.
            </p>
            <?php if (! ($profileComplete)): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('settings.view')): ?>
                    <p class="mt-3 inline-flex items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-sm">
                        Shop phone/address are not set yet.
                        <a href="<?php echo e(route('admin.settings.edit')); ?>" class="font-semibold underline underline-offset-2">Complete the profile in Settings</a>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <?php $__currentLoopData = [
                ['Today\'s Sales', $kpis['todaySales'], 'shopping-basket'],
                ['Today\'s Purchases', $kpis['todayPurchases'], 'truck'],
                ['Today\'s Expenses', $kpis['todayExpenses'], 'wallet'],
                ['Today\'s Gross Profit', $kpis['grossProfit'], 'trending-up'],
                ['Today\'s Net Profit', $kpis['netProfit'], 'circle-dollar-sign'],
                ['Total Stock Value', $kpis['stockValue'], 'package'],
                ['Total Receivables', $kpis['receivables'], 'hand-coins'],
                ['Total Payables', $kpis['payables'], 'receipt-text'],
            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="rounded-2xl bg-white ring-1 ring-slate-200 px-5 py-5 shadow-sm hover:shadow transition">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?php echo e($label); ?></p>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <i data-lucide="<?php echo e($icon); ?>" class="h-4 w-4"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold <?php echo e($value < 0 ? 'text-red-600' : 'text-navy-900'); ?>"><?php echo e($rs($value)); ?></p>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>

        
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <h3 class="font-bold text-navy-900">Weekly Sales vs Purchases</h3>
                <div class="mt-3 h-56"><canvas id="weeklyChart"></canvas></div>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <h3 class="font-bold text-navy-900">Best Selling Fruits</h3>
                <?php if($bestSelling->isEmpty()): ?>
                    <p class="mt-6 text-sm text-slate-500 text-center">No sales yet — best sellers will appear here.</p>
                <?php else: ?>
                    <div class="mt-3 h-56"><canvas id="bestChart"></canvas></div>
                <?php endif; ?>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Recent Sales</h3>
                <?php $__empty_1 = true; $__currentLoopData = $recentSales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sale): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="px-5 py-3 flex items-center justify-between text-sm border-b border-slate-50">
                        <span class="min-w-0"><span class="font-semibold text-slate-800"><?php echo e($sale->invoice_no); ?></span>
                        <span class="block text-xs text-slate-500 truncate"><?php echo e($sale->customer?->name ?? 'Walk-in'); ?> · <?php echo e($sale->sale_date->format(config('freshharvest.date_format'))); ?></span></span>
                        <span class="font-bold text-brand-700"><?php echo e($rs($sale->total_amount)); ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No sales recorded yet.</p>
                <?php endif; ?>
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Recent Purchases</h3>
                <?php $__empty_1 = true; $__currentLoopData = $recentPurchases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $purchase): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="px-5 py-3 flex items-center justify-between text-sm border-b border-slate-50">
                        <span class="min-w-0"><span class="font-semibold text-slate-800"><?php echo e($purchase->invoice_no); ?></span>
                        <span class="block text-xs text-slate-500 truncate"><?php echo e($purchase->supplier?->name); ?> · <?php echo e($purchase->purchase_date->format(config('freshharvest.date_format'))); ?></span></span>
                        <span class="font-bold text-navy-800"><?php echo e($rs($purchase->total_amount)); ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No purchases recorded yet.</p>
                <?php endif; ?>
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Low Stock Alerts</h3>
                <?php $__empty_1 = true; $__currentLoopData = $lowStock; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="px-5 py-3 flex items-center justify-between text-sm border-b border-slate-50">
                        <span class="font-semibold text-slate-800 truncate"><?php echo e($product->name); ?></span>
                        <span class="rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-2 py-0.5 text-xs font-semibold whitespace-nowrap">
                            <?php echo e(rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.')); ?> <?php echo e($product->unit); ?> left
                        </span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No low stock alerts.</p>
                <?php endif; ?>
                <div class="px-5 py-3 bg-slate-50 text-sm flex justify-between">
                    <span class="text-slate-500">Wastage this month</span>
                    <span class="font-bold text-red-600"><?php echo e($rs($wastageThisMonth)); ?></span>
                </div>
            </div>
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-5">
            <h3 class="font-bold text-navy-900">Modules</h3>
            <p class="mt-1 text-sm text-slate-500">Foundation is ready — sign-in, roles, settings, staff accounts and the full database.
                Fruit modules (products, purchases, FIFO batches, POS, wastage, reports) are added phase by phase.</p>
            <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-slate-500">
                <?php $__currentLoopData = ['Products', 'Purchases', 'Inventory & Batches', 'POS', 'Wastage', 'Customers', 'Accounting', 'Employees', 'Reports']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-100 px-2.5 py-1"><?php echo e($module); ?> — coming</span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Chart) return;
            const weekly = <?php echo json_encode($weekly, 15, 512) ?>;
            new Chart(document.getElementById('weeklyChart'), {
                type: 'bar',
                data: {
                    labels: weekly.map(d => d.label),
                    datasets: [
                        { label: 'Sales', data: weekly.map(d => d.sales), backgroundColor: '#15803D', borderRadius: 6 },
                        { label: 'Purchases', data: weekly.map(d => d.purchases), backgroundColor: '#84CC16', borderRadius: 6 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
            });
            const best = <?php echo json_encode($bestSelling, 15, 512) ?>;
            const bestEl = document.getElementById('bestChart');
            if (bestEl && best.length) {
                new Chart(bestEl, {
                    type: 'doughnut',
                    data: {
                        labels: best.map(b => b.name),
                        datasets: [{ data: best.map(b => Number(b.qty)), backgroundColor: ['#15803D', '#84CC16', '#166534', '#4ade80', '#a3e635'] }],
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
                });
            }
        });
    </script>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php /**PATH /home/hatch/workspace/projects/FreshHarvest/resources/views/dashboard.blade.php ENDPATH**/ ?>