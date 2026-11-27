

<?php $__env->startSection('title', 'تقرير حاملي العهد'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>تقرير حاملي العهد</h4>
            <p>رصيد كل شخص: الأسطر المفتوحة، الكمية المتبقية، والمتأخر.</p>
        </div>
        <div class="c-hero-actions">
            <a href="<?php echo e(route('custodies.index')); ?>" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="c-panel">
        <table id="holdersReportTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الشخص</th>
                    <th>الرقم</th>
                    <th>النوع</th>
                    <th>أسطر مفتوحة</th>
                    <th>كمية متبقية</th>
                    <th>متأخر</th>
                    <th>القيمة</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($loop->iteration); ?></td>
                        <td><a class="c-link" href="<?php echo e(route('custodies.statement_page', ['holder_id' => $row['holder']->id])); ?>"><?php echo e($row['holder']->name); ?></a></td>
                        <td><?php echo e($row['holder']->identifier); ?></td>
                        <td><?php echo e($row['holder']->type_label); ?></td>
                        <td data-order="<?php echo e($row['lines']); ?>"><?php echo e($row['lines']); ?></td>
                        <td data-order="<?php echo e($row['quantity']); ?>"><?php echo e(number_format($row['quantity'], 3)); ?></td>
                        <td data-order="<?php echo e($row['overdue']); ?>" class="<?php echo e($row['overdue'] ? 'text-danger fw-bold' : ''); ?>"><?php echo e($row['overdue']); ?></td>
                        <td data-order="<?php echo e($row['value']); ?>"><?php echo e(number_format($row['value'], 3)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/holders_report.blade.php ENDPATH**/ ?>