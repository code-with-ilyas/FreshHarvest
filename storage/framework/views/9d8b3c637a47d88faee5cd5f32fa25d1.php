<div class="overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <th class="px-6 py-3 font-semibold">Name</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Email</th>
                <th class="px-6 py-3 font-semibold">Role</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Joined</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-6 py-3.5">
                        <span class="font-semibold text-slate-800 break-words"><?php echo e($user->name); ?></span>
                        <span class="block md:hidden text-xs text-slate-500 break-all"><?php echo e($user->email); ?></span>
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 break-all"><?php echo e($user->email); ?></td>
                    <td class="px-6 py-3.5">
                        <span class="inline-flex rounded-full bg-navy-50 text-navy-700 ring-1 ring-navy-100 px-2.5 py-1 text-xs font-semibold whitespace-nowrap">
                            <?php echo e($user->getRoleNames()->first() ?? 'No role'); ?>

                        </span>
                    </td>
                    <td class="px-6 py-3.5 hidden sm:table-cell">
                        <?php if($user->is_active): ?>
                            <span class="inline-flex rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-200 px-2.5 py-1 text-xs font-semibold">Active</span>
                        <?php else: ?>
                            <span class="inline-flex rounded-full bg-red-50 text-red-600 ring-1 ring-red-200 px-2.5 py-1 text-xs font-semibold">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-500 whitespace-nowrap"><?php echo e($user->created_at->format(config('freshharvest.date_format'))); ?></td>
                    <td class="px-6 py-3.5 text-right whitespace-nowrap">
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('users.update')): ?>
                            <?php if(! $user->is(auth()->user())): ?>
                                <form method="POST" action="<?php echo e(route('admin.users.toggle-active', $user)); ?>" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 <?php echo e($user->is_active ? 'bg-white text-red-600 ring-red-200 hover:bg-red-50' : 'bg-white text-brand-700 ring-brand-200 hover:bg-brand-50'); ?>">
                                        <?php echo e($user->is_active ? 'Deactivate' : 'Activate'); ?>

                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-slate-400">You</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-slate-500">No users found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if($users->hasPages()): ?>
    <div class="px-6 py-4 border-t border-slate-100">
        <?php echo e($users->links()); ?>

    </div>
<?php endif; ?>
<?php /**PATH /home/hatch/workspace/projects/FreshHarvest/resources/views/admin/users/_table.blade.php ENDPATH**/ ?>