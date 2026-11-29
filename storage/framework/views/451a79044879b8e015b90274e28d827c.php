

<?php $__env->startSection('title', 'تقمص حساب'); ?>

<?php $__env->startSection('content'); ?>
<style>
.imp-page { max-width: 760px; margin: 0 auto; }
.imp-hero {
    background: linear-gradient(135deg, #7c2d12 0%, #9a3412 48%, #1a2029 100%);
    color: #fff;
    border-radius: 22px;
    padding: 22px 26px;
    margin-bottom: 18px;
    text-align: center;
}
.imp-hero h1 { font-size: 1.45rem; font-weight: 800; margin: 0; font-family: Cairo, sans-serif; }
.imp-hero p { margin: 8px 0 0; opacity: .82; font-size: .92rem; }
.imp-search { display: flex; gap: 8px; margin-bottom: 18px; }
.imp-card {
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 20px;
    padding: 22px 20px 12px;
    margin-bottom: 14px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
    text-align: center;
}
.imp-avatar {
    width: 58px; height: 58px; margin: 0 auto 10px; border-radius: 50%;
    display: grid; place-items: center;
    background: linear-gradient(135deg, #d4a856, #b88a33);
    color: #fff; font-size: 1.35rem;
}
.imp-card.is-off .imp-avatar { background: linear-gradient(135deg, #94a3b8, #64748b); }
.imp-name { font-weight: 800; color: #0f172a; font-size: 1.28rem; margin: 0; }
.imp-meta { color: #64748b; font-size: .86rem; margin-top: 4px; }
.imp-stats { display: flex; justify-content: center; flex-wrap: wrap; gap: 6px; margin: 10px 0 14px; }
.imp-chip { background: #f1f5f9; border-radius: 999px; padding: 3px 10px; font-size: .75rem; font-weight: 700; color: #334155; }
.imp-chip.is-on { background: #dcfce7; color: #166534; }
.imp-chip.is-off { background: #fee2e2; color: #991b1b; }
.imp-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    min-width: 210px; border: 0; border-radius: 999px; padding: 11px 22px;
    font-weight: 800; font-size: .95rem; color: #fff;
    background: linear-gradient(135deg, #f59e0b, #c2410c);
    box-shadow: 0 10px 20px rgba(194, 65, 12, .28);
}
.imp-you { min-width: 210px; display: inline-block; border-radius: 999px; padding: 11px 22px; background: #e2e8f0; color: #64748b; font-weight: 800; }
.imp-acc { border-top: 1px solid #eef2f7; text-align: right; }
.imp-acc summary { list-style: none; cursor: pointer; padding: 12px 4px; font-weight: 800; color: #334155; display: flex; justify-content: space-between; }
.imp-acc ul { list-style: none; padding: 0 2px 10px; margin: 0; }
.imp-acc li { background: #f8fafc; border-radius: 10px; padding: 8px 12px; margin-bottom: 6px; font-size: .86rem; font-weight: 700; }
</style>

<div class="imp-page">
    <div class="imp-hero">
        <h1><i class="fas fa-user-secret me-2"></i>تقمص حساب — عرض فقط</h1>
        <p>سترى صلاحياته ومخازنه وقوائمه كما يراها. التنقل مفتوح. أي حفظ أو تعديل أو حذف يتوقف ولن يؤثر على المنظومة.</p>
    </div>

    <form method="GET" action="<?php echo e(route('impersonation.index')); ?>" class="imp-search">
        <input type="text" name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="بحث بالاسم أو البريد...">
        <button class="btn btn-dark" type="submit">بحث</button>
        <?php if($q !== ''): ?>
            <a href="<?php echo e(route('impersonation.index')); ?>" class="btn btn-outline-secondary">مسح</a>
        <?php endif; ?>
    </form>

    <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php $isSelf = $item->id === auth()->id(); ?>
        <div class="imp-card <?php echo e($item->status === 'active' ? '' : 'is-off'); ?>">
            <div class="imp-avatar"><i class="fas fa-user"></i></div>
            <h2 class="imp-name"><?php echo e($item->name); ?></h2>
            <div class="imp-meta"><?php echo e($item->email); ?></div>
            <div class="imp-stats">
                <span class="imp-chip <?php echo e($item->status === 'active' ? 'is-on' : 'is-off'); ?>">
                    <?php echo e($item->status === 'active' ? 'نشط' : 'غير نشط'); ?>

                </span>
                <span class="imp-chip"><?php echo e($item->permissions_count); ?> صلاحية</span>
                <span class="imp-chip"><?php echo e($item->warehouses->count()); ?> مخزن</span>
            </div>
            <div class="imp-action">
                <?php if($isSelf): ?>
                    <span class="imp-you">حسابك الحالي</span>
                <?php else: ?>
                    <form method="POST" action="<?php echo e(route('impersonation.start', $item)); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="imp-btn"><i class="fas fa-eye"></i> عرض حسابه</button>
                    </form>
                <?php endif; ?>
            </div>
            <details class="imp-acc">
                <summary>
                    <span>المخازن (<?php echo e($item->warehouses->count()); ?>)</span>
                    <i class="fas fa-chevron-down"></i>
                </summary>
                <?php if($item->warehouses->isEmpty()): ?>
                    <div class="text-muted pb-2">لا توجد مخازن مرتبطة بهذا الحساب</div>
                <?php else: ?>
                    <ul>
                        <?php $__currentLoopData = $item->warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($warehouse->name); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                <?php endif; ?>
            </details>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="text-center text-muted py-5">لا يوجد مستخدمون مطابقون</div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/impersonation/index.blade.php ENDPATH**/ ?>