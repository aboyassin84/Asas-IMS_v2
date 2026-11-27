

<?php $__env->startSection('title', 'كشف حساب العهد'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>كشف حساب العهد</h4>
            <p>عهد الشخص وما تبقى منها، والحركات التي تمت عليها.</p>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="c-panel">
        <form method="GET" class="c-filter">
            <div>
                <label>الشخص</label>
                <select name="holder_id" class="form-select" required>
                    <option value="">اختر</option>
                    <?php $__currentLoopData = $holders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($person->id); ?>" <?php if(optional($holder)->id === $person->id): echo 'selected'; endif; ?>><?php echo e($person->name); ?> — <?php echo e($person->identifier); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <button class="btn btn-primary">عرض الكشف</button>
        </form>
    </div>

    <?php if($holder): ?>
        <div class="c-panel">
            <div class="c-panel-head"><?php echo e($holder->name); ?> — <?php echo e($holder->type_label); ?></div>
            <table id="statementItemsTable" class="table table-bordered table-hover table-striped align-middle mb-0 custody-table">
                <thead class="table-dark">
                    <tr>
                        <th>العهدة</th>
                        <th>الصنف</th>
                        <th>صدر</th>
                        <th>المتبقي</th>
                        <th>القيمة المتبقية</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><a class="c-link" href="<?php echo e(route('custodies.show', $item->custody)); ?>"><?php echo e($item->custody->custody_number); ?></a></td>
                            <td><?php echo e($item->product->name); ?></td>
                            <td data-order="<?php echo e($item->quantity); ?>"><?php echo e(number_format($item->quantity, 3)); ?></td>
                            <td data-order="<?php echo e($item->remaining); ?>"><?php echo e(number_format($item->remaining, 3)); ?></td>
                            <td data-order="<?php echo e($item->remaining * $item->unit_cost); ?>"><?php echo e(number_format($item->remaining * $item->unit_cost, 3)); ?></td>
                            <td><?php echo $__env->make('custodies._status', ['status' => $item->line_status, 'label' => $item->line_status_label], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>

        <div class="c-panel">
            <div class="c-panel-head">الحركات</div>
            <table id="statementMovesTable" class="table table-bordered table-hover table-striped align-middle mb-0 custody-table">
                <thead class="table-dark">
                    <tr>
                        <th>الرقم</th>
                        <th>النوع</th>
                        <th>التاريخ</th>
                        <th>إلى</th>
                        <th>القيمة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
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
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/statement.blade.php ENDPATH**/ ?>