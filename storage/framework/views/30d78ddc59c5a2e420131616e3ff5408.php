

<?php $__env->startSection('title', $custody->custody_number); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4><?php echo e($custody->custody_number); ?></h4>
            <p><?php echo e($custody->origin_label); ?> — <span class="c-ltr"><?php echo e($custody->custody_date->format('Y-m-d')); ?></span></p>
        </div>
        <div class="c-hero-actions">
            <a href="<?php echo e(route('custodies.print', $custody)); ?>" class="btn btn-ghost">طباعة الإقرار</a>
            <?php if($custody->status !== 'closed'): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('استرجاع العهد')): ?>
                    <a href="<?php echo e(route('custody_returns.create', ['holder_id' => $custody->custody_holder_id])); ?>" class="btn btn-light">حركة على العهدة</a>
                <?php endif; ?>
            <?php endif; ?>
            <a href="<?php echo e(route('custodies.index')); ?>" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div>
                <div class="c-stat-label">الشخص</div>
                <div class="c-stat-value" style="font-size:1rem"><?php echo e($custody->custodyHolder->name); ?></div>
                <div class="c-muted"><?php echo e($custody->custodyHolder->identifier); ?></div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-warehouse"></i></span>
            <div>
                <div class="c-stat-label">المخزن / الوحدة</div>
                <div class="c-stat-value" style="font-size:1rem"><?php echo e($custody->warehouse->name); ?></div>
                <div class="c-muted"><?php echo e($custody->projectUnit->unit_name); ?></div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-tag"></i></span>
            <div>
                <div class="c-stat-label">الحالة</div>
                <div class="mt-1"><?php echo $__env->make('custodies._status', ['status' => $custody->status, 'label' => $custody->status_label], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div>
                <div class="c-stat-label">القيمة عند الخروج</div>
                <div class="c-stat-value"><?php echo e(number_format($custody->total_cost, 3)); ?></div>
            </div>
        </div>
    </div>

    <?php if($custody->notes): ?>
        <div class="c-panel"><div class="c-panel-body"><?php echo e($custody->notes); ?></div></div>
    <?php endif; ?>

    <div class="c-panel">
        <div class="c-panel-head">الأسطر</div>
        <table id="custodyLinesTable" class="table align-middle mb-0 DataTable">
            <thead>
                <tr>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>مرتجع</th>
                    <th>تالف</th>
                    <th>منقول</th>
                    <th>المتبقي</th>
                    <th>سعر الوحدة</th>
                    <th>موعد الرجوع</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $custody->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($item->product->name); ?></td>
                        <td data-order="<?php echo e($item->quantity); ?>"><?php echo e(number_format($item->quantity, 3)); ?></td>
                        <td data-order="<?php echo e($item->returned_qty); ?>"><?php echo e(number_format($item->returned_qty, 3)); ?></td>
                        <td data-order="<?php echo e($item->damaged_qty); ?>"><?php echo e(number_format($item->damaged_qty, 3)); ?></td>
                        <td data-order="<?php echo e($item->transferred_qty); ?>"><?php echo e(number_format($item->transferred_qty, 3)); ?></td>
                        <td data-order="<?php echo e($item->remaining); ?>"><?php echo e(number_format($item->remaining, 3)); ?></td>
                        <td data-order="<?php echo e($item->unit_cost); ?>"><?php echo e(number_format($item->unit_cost, 3)); ?></td>
                        <td data-order="<?php echo e($item->expected_return_date->format('Ymd')); ?>"><span class="c-ltr"><?php echo e($item->expected_return_date->format('Y-m-d')); ?></span></td>
                        <td><?php echo $__env->make('custodies._status', ['status' => $item->line_status, 'label' => $item->line_status_label], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">الحركات اللاحقة</div>
        <table id="custodyLaterMovesTable" class="table align-middle mb-0 DataTable">
            <thead>
                <tr>
                    <th>الرقم</th>
                    <th>النوع</th>
                    <th>التاريخ</th>
                    <th>إلى</th>
                    <th>القيمة</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $custody->movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><a class="c-link" href="<?php echo e(route('custody_returns.show', $movement)); ?>"><?php echo e($movement->movement_number); ?></a></td>
                        <td><?php echo e($movement->type_label); ?></td>
                        <td data-order="<?php echo e($movement->movement_date->format('Ymd')); ?>"><span class="c-ltr"><?php echo e($movement->movement_date->format('Y-m-d')); ?></span></td>
                        <td><?php echo e($movement->toHolder->name ?? '—'); ?></td>
                        <td data-order="<?php echo e($movement->total_cost); ?>"><?php echo e(number_format($movement->total_cost, 3)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/show.blade.php ENDPATH**/ ?>