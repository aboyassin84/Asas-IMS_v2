

<?php $__env->startSection('title', 'المخازن'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <div class="col-lg-12 col-md-10 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📂 إدارة المخازن ( المشاريـع )</h4>
                </div>
                <div class="card-body" id="container">

                    

                    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                        <!-- زر إضافة مخزن جديد -->
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
                            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addWarehouseModal">
                                ➕ إضافة مخزن جديد
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <a href="<?php echo e(route('project_units.index')); ?>" class="btn btn-info w-100">
                                📋 إدارة وحدات المشروع
                            </a>
                        </div>
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('مدير المخزن')): ?>
                            <div class="col-md-6">
                                <a href="<?php echo e(route('user_warehouses.index')); ?>" class="btn btn-info w-100">
                                    📋 تحديد مستخدمين المخازن
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- جدول عرض المخازن -->
                    <div class="table-responsive">
                        <table id="" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">اسم المخزن</th>
                                    <th class="text-center">الوصف</th>
                                    <th class="text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($loop->iteration); ?></td>
                                        <td><?php echo e($warehouse->name); ?></td>
                                        <td><?php echo e($warehouse->description); ?></td>
                                        <td>
                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('تعديل')): ?>
                                                <button class="btn btn-warning btn-sm"
                                                    style="font-size: 0.75rem; padding: 0.35rem 0.6rem;" data-bs-toggle="modal"
                                                    data-bs-target="#editWarehouseModal<?php echo e($warehouse->id); ?>">
                                                    ✏ تعديل
                                                </button>
                                            <?php endif; ?>
                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('حذف')): ?>
                                                <form action="<?php echo e(route('warehouses.destroy', $warehouse->id)); ?>" method="POST"
                                                    class="d-inline delete-category-form">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('DELETE'); ?>
                                                    <button type="submit" class="btn btn-danger btn-sm"
                                                        style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                        onclick="return confirm('هل أنت متأكد من حذف الفئة: <?php echo e($warehouse->name); ?>؟')">
                                                        🗑 حذف
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                    <!-- مودال تعديل المخزن -->
                                    <div class="modal fade" id="editWarehouseModal<?php echo e($warehouse->id); ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">✏ تعديل المخزن</h5>
                                                    <button type="button" class="btn-close"
                                                        data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form action="<?php echo e(route('warehouses.update', $warehouse->id)); ?>"
                                                        method="POST">
                                                        <?php echo csrf_field(); ?>
                                                        <?php echo method_field('PUT'); ?>
                                                        <div class="mb-3">
                                                            <label class="form-label">اسم المخزن</label>
                                                            <input type="text" name="name" class="form-control"
                                                                value="<?php echo e($warehouse->name); ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">الوصف</label>
                                                            <textarea name="description" class="form-control"><?php echo e($warehouse->description); ?></textarea>
                                                        </div>
                                                        <div class="d-flex justify-content-between">
                                                            <button type="submit" class="btn btn-success w-50">💾
                                                                حفظ</button>
                                                            <button type="button" class="btn btn-secondary w-50"
                                                                data-bs-dismiss="modal">❌ إغلاق</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- مودال إضافة مخزن جديد -->
    <div class="modal fade" id="addWarehouseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">➕ إضافة مخزن جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="<?php echo e(route('warehouses.store')); ?>" method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <label class="form-label">اسم المخزن</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea name="description" class="form-control"></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                                <button type="submit" class="btn btn-primary w-50">✅ إضافة</button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌
                                إغلاق</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/warehouses.blade.php ENDPATH**/ ?>