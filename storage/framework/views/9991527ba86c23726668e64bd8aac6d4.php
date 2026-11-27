

<?php $__env->startSection('title', 'حركات العهد'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>حركات العهد</h4>
            <p>إرجاع، نقل عهدة، أو تلف. سند الإصدار يبقى كما هو.</p>
        </div>
        <div class="c-hero-actions">
            <a href="<?php echo e(route('custody_returns.create')); ?>" class="btn btn-light">حركة جديدة</a>
        </div>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="c-panel">
        <form method="GET" class="c-filter">
            <div>
                <label>من</label>
                <input type="date" name="from" class="form-control" value="<?php echo e($from); ?>">
            </div>
            <div>
                <label>إلى</label>
                <input type="date" name="to" class="form-control" value="<?php echo e($to); ?>">
            </div>
            <div>
                <label>النوع</label>
                <select name="type" class="form-select">
                    <option value="">كل الحركات</option>
                    <option value="return" <?php if($type === 'return'): echo 'selected'; endif; ?>>إرجاع</option>
                    <option value="transfer" <?php if($type === 'transfer'): echo 'selected'; endif; ?>>نقل عهدة</option>
                    <option value="damage" <?php if($type === 'damage'): echo 'selected'; endif; ?>>تلف</option>
                </select>
            </div>
            <button class="btn btn-primary">عرض</button>
        </form>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">الحركات من <span class="c-ltr"><?php echo e($from); ?></span> إلى <span class="c-ltr"><?php echo e($to); ?></span></div>
        <table id="custodyMovementsTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الرقم</th>
                    <th>النوع</th>
                    <th>التاريخ</th>
                    <th>من</th>
                    <th>إلى</th>
                    <th>المخزن</th>
                    <th>القيمة</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($loop->iteration); ?></td>
                        <td><a class="c-link" href="<?php echo e(route('custody_returns.show', $movement)); ?>"><?php echo e($movement->movement_number); ?></a></td>
                        <td><?php echo $__env->make('custodies._status', ['status' => $movement->type, 'label' => $movement->type_label], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td data-order="<?php echo e($movement->movement_date->format('Ymd')); ?>"><span class="c-ltr"><?php echo e($movement->movement_date->format('Y-m-d')); ?></span></td>
                        <td><?php echo e($movement->holder->name); ?></td>
                        <td><?php echo e($movement->toHolder->name ?? '—'); ?></td>
                        <td><?php echo e($movement->warehouse->name); ?></td>
                        <td data-order="<?php echo e($movement->total_cost); ?>"><?php echo e(number_format($movement->total_cost, 3)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custody_movements/index.blade.php ENDPATH**/ ?>