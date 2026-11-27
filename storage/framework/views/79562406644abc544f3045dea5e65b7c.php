

<?php $__env->startSection('title', 'سجل العهد'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>سجل العهد</h4>
            <p>كل شخص، وما تبقى عليه، وما تأخر عن موعد الرجوع</p>
        </div>
        <div class="c-hero-actions">
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة العهد')): ?>
                <a href="<?php echo e(route('custodies.create')); ?>" class="btn btn-light">إصدار عهدة</a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('استرجاع العهد')): ?>
                <a href="<?php echo e(route('custody_returns.create')); ?>" class="btn btn-ghost">حركة جديدة</a>
            <?php endif; ?>
        </div>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div><div class="c-stat-label">الأشخاص</div><div class="c-stat-value"><?php echo e($stats['holders']); ?></div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-box-open"></i></span>
            <div><div class="c-stat-label">أسطر مفتوحة</div><div class="c-stat-value"><?php echo e($stats['open_lines']); ?></div></div>
        </div>
        <div class="c-stat warn">
            <span class="c-stat-ico"><i class="fas fa-clock"></i></span>
            <div><div class="c-stat-label">متأخرة</div><div class="c-stat-value"><?php echo e($stats['overdue']); ?></div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div><div class="c-stat-label">قيمة المتبقي</div><div class="c-stat-value"><?php echo e(number_format($stats['value'], 3)); ?></div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="c-panel">
                <div class="c-panel-head">تسجيل شخص</div>
                <div class="c-panel-body">
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة العهد')): ?>
                        <form method="POST" action="<?php echo e(route('custodies.store_custody_holder')); ?>">
                            <?php echo csrf_field(); ?>
                            <div class="mb-2">
                                <label class="form-label">الاسم</label>
                                <input name="name" class="form-control" required value="<?php echo e(old('name')); ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">النوع</label>
                                <select name="type" class="form-select" required>
                                    <option value="employee">موظف</option>
                                    <option value="contractor">مقاول</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">الرقم</label>
                                <input name="identifier" class="form-control" required placeholder="EMP-1001">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">الهاتف</label>
                                <input name="phone" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">ملاحظة</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                            <button class="btn btn-dark w-100">حفظ الشخص</button>
                        </form>
                    <?php else: ?>
                        <div class="text-muted">تسجيل الأشخاص متاح لمن لديه صلاحية إضافة العهد.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="c-panel">
                <div class="c-panel-head">الأشخاص</div>
                <table id="custodyPeopleTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الشخص</th>
                            <th>النوع</th>
                            <th>أسطر</th>
                            <th>متأخر</th>
                            <th>القيمة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $people; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($loop->iteration); ?></td>
                                <td>
                                    <div class="c-person"><?php echo e($row['holder']->name); ?></div>
                                    <div class="c-muted"><?php echo e($row['holder']->identifier); ?></div>
                                </td>
                                <td><?php echo e($row['holder']->type_label); ?></td>
                                <td data-order="<?php echo e($row['lines']); ?>"><?php echo e($row['lines']); ?></td>
                                <td data-order="<?php echo e($row['overdue']); ?>" class="<?php echo e($row['overdue'] ? 'text-danger fw-bold' : ''); ?>"><?php echo e($row['overdue']); ?></td>
                                <td data-order="<?php echo e($row['value']); ?>"><?php echo e(number_format($row['value'], 3)); ?></td>
                                <td><a class="c-link" href="<?php echo e(route('custodies.statement_page', ['holder_id' => $row['holder']->id])); ?>">الكشف</a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">العهد المفتوحة</div>
        <table id="openCustodyTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>العهدة</th>
                    <th>الشخص</th>
                    <th>الصنف</th>
                    <th>الوحدة</th>
                    <th>المتبقي</th>
                    <th>موعد الرجوع</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $openItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($loop->iteration); ?></td>
                        <td><a class="c-link" href="<?php echo e(route('custodies.show', $item->custody)); ?>"><?php echo e($item->custody->custody_number); ?></a></td>
                        <td><?php echo e($item->custody->custodyHolder->name); ?></td>
                        <td><?php echo e($item->product->name); ?></td>
                        <td><?php echo e($item->projectUnit->unit_name); ?></td>
                        <td data-order="<?php echo e($item->remaining); ?>"><?php echo e(number_format($item->remaining, 3)); ?></td>
                        <td data-order="<?php echo e($item->expected_return_date->format('Ymd')); ?>"><span class="c-ltr"><?php echo e($item->expected_return_date->format('Y-m-d')); ?></span></td>
                        <td><?php echo $__env->make('custodies._status', ['status' => $item->line_status, 'label' => $item->line_status_label], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/index.blade.php ENDPATH**/ ?>