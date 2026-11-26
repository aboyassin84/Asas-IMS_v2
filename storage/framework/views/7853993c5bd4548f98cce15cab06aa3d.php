<?php $__env->startSection('title', 'إقرار ' . $custody->custody_number); ?>

<?php $__env->startSection('content'); ?>
<div class="container pb-4">
    <div class="d-print-none d-flex justify-content-between mb-3">
        <a href="<?php echo e(route('custodies.show', $custody)); ?>" class="btn btn-outline-secondary">رجوع</a>
        <button class="btn btn-dark" onclick="window.print()">طباعة</button>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="text-center mb-4">
                <h4 class="mb-1">إقرار استلام عهدة</h4>
                <div><?php echo e($custody->custody_number); ?> — <?php echo e($custody->custody_date->format('Y-m-d')); ?></div>
            </div>
            <p>
                أقر أنا <strong><?php echo e($custody->custodyHolder->name); ?></strong>
                (<?php echo e($custody->custodyHolder->type_label); ?> — <?php echo e($custody->custodyHolder->identifier); ?>)
                باستلام الأصناف التالية من <?php echo e($custody->warehouse->name); ?> / <?php echo e($custody->projectUnit->unit_name); ?>

                على أن أُعيدها في المواعيد المبينة، وأتحمل ما يتلف أو يُفقد منها.
            </p>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>الصنف</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                        <th>موعد الرجوع</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $custody->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($item->product->name); ?></td>
                            <td><?php echo e(number_format($item->quantity, 3)); ?></td>
                            <td><?php echo e(number_format($item->unit_cost, 3)); ?></td>
                            <td><?php echo e(number_format($item->quantity * $item->unit_cost, 3)); ?></td>
                            <td><?php echo e($item->expected_return_date->format('Y-m-d')); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
            <div class="row mt-5 text-center">
                <div class="col-6">توقيع المستلم<br><br>____________________</div>
                <div class="col-6">أمين المخزن<br><br>____________________</div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/print.blade.php ENDPATH**/ ?>