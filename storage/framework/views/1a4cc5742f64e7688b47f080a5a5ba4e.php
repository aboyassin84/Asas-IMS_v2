

<?php $__env->startSection('title', 'حركة عهدة'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>حركة على العهدة</h4>
            <p>إرجاع للمخزن، أو نقل العهدة لشخص آخر، أو تسجيل تلف.</p>
        </div>
        <div class="c-hero-actions">
            <a href="<?php echo e(route('custody_returns.index')); ?>" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="GET" class="c-panel mb-3">
        <div class="c-panel-head">اختيار الشخص</div>
        <div class="c-panel-body row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">الشخص</label>
                <select name="holder_id" class="form-select" required>
                    <option value="">اختر</option>
                    <?php $__currentLoopData = $holders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($person->id); ?>" <?php if(optional($holder)->id === $person->id): echo 'selected'; endif; ?>><?php echo e($person->name); ?> — <?php echo e($person->identifier); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-primary">عرض المتبقي</button>
            </div>
        </div>
    </form>

    <?php if($holder): ?>
        <form method="POST" action="<?php echo e(route('custody_returns.store')); ?>" class="c-panel">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="custody_holder_id" value="<?php echo e($holder->id); ?>">
            <div class="c-panel-head">تسجيل الحركة — <?php echo e($holder->name); ?></div>
            <div class="c-panel-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label">نوع الحركة</label>
                        <select name="type" id="movement-type" class="form-select" required>
                            <option value="return">إرجاع للمخزن</option>
                            <option value="transfer">نقل العهدة لشخص آخر</option>
                            <option value="damage">تلف أو فقد</option>
                        </select>
                    </div>
                    <div class="col-md-3" id="to-holder-wrap" hidden>
                        <label class="form-label">تنقل إلى</label>
                        <select name="to_holder_id" class="form-select">
                            <option value="">اختر</option>
                            <?php $__currentLoopData = $holders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if($person->id !== $holder->id): ?>
                                    <option value="<?php echo e($person->id); ?>"><?php echo e($person->name); ?></option>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">التاريخ</label>
                        <input type="date" name="movement_date" class="form-control" required value="<?php echo e(now()->toDateString()); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">ملاحظة</label>
                        <input name="notes" class="form-control">
                    </div>
                </div>

                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>العهدة</th>
                            <th>الصنف</th>
                            <th>المتبقي</th>
                            <th style="width:160px">الكمية</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $lines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($line->custody->custody_number); ?></td>
                                <td><?php echo e($line->product->name); ?><div class="small text-muted"><?php echo e($line->projectUnit->unit_name); ?></div></td>
                                <td><?php echo e(number_format($line->remaining, 3)); ?></td>
                                <td>
                                    <input type="hidden" name="lines[<?php echo e($index); ?>][custody_item_id]" value="<?php echo e($line->id); ?>">
                                    <input type="number" name="lines[<?php echo e($index); ?>][quantity]" class="form-control" min="0" max="<?php echo e($line->remaining); ?>" step="0.001" value="0">
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="4" class="text-center text-muted">لا توجد كمية متبقية على هذا الشخص.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if($lines->isNotEmpty()): ?>
                <div class="card-footer text-end">
                    <button class="btn btn-primary">تسجيل الحركة</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>
<script>
const typeSelect = document.getElementById('movement-type');
const wrap = document.getElementById('to-holder-wrap');
function toggleHolder() {
    if (!typeSelect || !wrap) return;
    wrap.hidden = typeSelect.value !== 'transfer';
}
if (typeSelect) {
    typeSelect.addEventListener('change', toggleHolder);
    toggleHolder();
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custody_movements/create.blade.php ENDPATH**/ ?>