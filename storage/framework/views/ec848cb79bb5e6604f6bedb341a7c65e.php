

<?php $__env->startSection('title', $movement->movement_number); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4><?php echo e($movement->movement_number); ?></h4>
            <p><?php echo e($movement->type_label); ?> — <span class="c-ltr"><?php echo e($movement->movement_date->format('Y-m-d')); ?></span></p>
        </div>
        <div class="c-hero-actions">
            <a href="<?php echo e(route('custody_returns.index')); ?>" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div><div class="c-stat-label">من</div><div class="c-stat-value" style="font-size:1rem"><?php echo e($movement->holder->name); ?></div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user-check"></i></span>
            <div><div class="c-stat-label">إلى</div><div class="c-stat-value" style="font-size:1rem"><?php echo e($movement->toHolder->name ?? '—'); ?></div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-warehouse"></i></span>
            <div><div class="c-stat-label">المخزن</div><div class="c-stat-value" style="font-size:1rem"><?php echo e($movement->warehouse->name); ?></div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div><div class="c-stat-label">القيمة</div><div class="c-stat-value"><?php echo e(number_format($movement->total_cost, 3)); ?></div></div>
        </div>
    </div>

    <?php if($movement->resultingCustody): ?>
        <div class="c-panel"><div class="c-panel-body">فُتحت عهدة جديدة للمستلم: <a class="c-link" href="<?php echo e(route('custodies.show', $movement->resultingCustody)); ?>"><?php echo e($movement->resultingCustody->custody_number); ?></a></div></div>
    <?php endif; ?>

    <div class="c-panel">
        <div class="c-panel-head">الأصناف</div>
        <table id="movementItemsTable" class="table align-middle mb-0 custody-table">
            <thead>
                <tr>
                    <th>العهدة</th>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>سعر الوحدة</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $movement->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><a class="c-link" href="<?php echo e(route('custodies.show', $item->custodyItem->custody)); ?>"><?php echo e($item->custodyItem->custody->custody_number); ?></a></td>
                        <td><?php echo e($item->product->name); ?></td>
                        <td data-order="<?php echo e($item->quantity); ?>"><?php echo e(number_format($item->quantity, 3)); ?></td>
                        <td data-order="<?php echo e($item->unit_cost); ?>"><?php echo e(number_format($item->unit_cost, 3)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custody_movements/show.blade.php ENDPATH**/ ?>