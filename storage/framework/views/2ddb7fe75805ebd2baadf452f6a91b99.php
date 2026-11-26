

<?php $__env->startSection('title', 'وحدات المشروع'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">📂 إدارة وحدات المشروع</h4>
                    <span class="badge bg-light text-dark">
                        إجمالي الوحدات: <?php echo e($warehousesWithUnits->sum(fn($w) => $w->projectUnits->count())); ?>

                    </span>
                </div>
                
                <div class="card-body">
                    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                    <!-- شريط البحث والفلترة -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <form method="GET" action="<?php echo e(route('project_units.index')); ?>" class="d-flex gap-2">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" name="search" class="form-control" 
                                        placeholder="🔍 ابحث عن وحدة..." value="<?php echo e(request('search')); ?>">
                                </div>
                                <button type="submit" class="btn btn-primary">بحث</button>
                                <?php if(request('search')): ?>
                                    <a href="<?php echo e(route('project_units.index')); ?>" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> إلغاء
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="col-md-4 text-end">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
                                <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#addProjectUnitModal">
                                    <i class="fas fa-plus-circle me-2"></i>إضافة وحدة جديدة
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if($warehousesWithUnits->isEmpty()): ?>
                        <div class="alert alert-info text-center py-5">
                            <i class="fas fa-warehouse fa-3x mb-3 d-block"></i>
                            <h5>لا توجد مخازن أو وحدات لعرضها</h5>
                            <p class="mb-0">قم بإضافة مخزن جديد أو وحدة جديدة للبدء</p>
                        </div>
                    <?php else: ?>
                        <!-- عرض الأكورديون -->
                        <div class="accordion" id="warehouseAccordion">
                            <?php $__currentLoopData = $warehousesWithUnits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $unitsCount = $warehouse->projectUnits->count();
                                    $hasUnits = $unitsCount > 0;
                                    $isOpen = $loop->first || $unitsCount > 0;
                                ?>
                                
                                <div class="accordion-item mb-3 border rounded">
                                    <h2 class="accordion-header" id="heading<?php echo e($warehouse->id); ?>">
                                        <button class="accordion-button <?php echo e($loop->first ? '' : 'collapsed'); ?>" 
                                            type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#collapse<?php echo e($warehouse->id); ?>" 
                                            aria-expanded="<?php echo e($loop->first ? 'true' : 'false'); ?>"
                                            aria-controls="collapse<?php echo e($warehouse->id); ?>">
                                            <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                                <div>
                                                    <i class="fas fa-warehouse me-2 text-primary"></i>
                                                    <strong><?php echo e($warehouse->name); ?></strong>
                                                </div>
                                                <div class="d-flex gap-3">
                                                    <span class="badge <?php echo e($hasUnits ? 'bg-success' : 'bg-secondary'); ?>">
                                                        <i class="fas fa-cubes me-1"></i>
                                                        <?php echo e($unitsCount); ?> وحدة
                                                    </span>
                                                    <?php if(!$hasUnits): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                                            فارغ
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    
                                    <div id="collapse<?php echo e($warehouse->id); ?>" 
                                        class="accordion-collapse collapse <?php echo e($loop->first ? 'show' : ''); ?>"
                                        aria-labelledby="heading<?php echo e($warehouse->id); ?>" 
                                        data-bs-parent="#warehouseAccordion">
                                        <div class="accordion-body p-0">
                                            <?php if($hasUnits): ?>
                                                <div class="table-responsive">
                                                    <table class="table table-hover mb-0">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th width="50">#</th>
                                                                <th>اسم الوحدة</th>
                                                                <th>الوصف</th>
                                                                <th width="200">الإجراءات</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php $__currentLoopData = $warehouse->projectUnits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unitIndex => $projectUnit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                <tr>
                                                                    <td class="text-center"><?php echo e($unitIndex + 1); ?></td>
                                                                    <td>
                                                                        <span class="fw-bold">
                                                                            <i class="fas fa-cube text-primary me-2"></i>
                                                                            <?php echo e($projectUnit->unit_name); ?>

                                                                        </span>
                                                                    </td>
                                                                    <td><?php echo e($projectUnit->description ?? '—'); ?></td>
                                                                    <td>
                                                                        <div class="btn-group btn-group-sm" role="group">
                                                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
                                                                                <button class="btn btn-warning" 
                                                                                    data-bs-toggle="modal"
                                                                                    data-bs-target="#editProjectUnitModal<?php echo e($projectUnit->id); ?>">
                                                                                    <i class="fas fa-edit"></i>
                                                                                </button>
                                                                            <?php endif; ?>
                                                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
                                                                                <form action="<?php echo e(route('project_units.destroy', $projectUnit->id)); ?>"
                                                                                    method="POST" class="d-inline">
                                                                                    <?php echo csrf_field(); ?>
                                                                                    <?php echo method_field('DELETE'); ?>
                                                                                    <button type="submit" class="btn btn-danger" 
                                                                                        onclick="return confirm('هل أنت متأكد من حذف الوحدة: <?php echo e($projectUnit->unit_name); ?>؟')">
                                                                                        <i class="fas fa-trash"></i>
                                                                                    </button>
                                                                                </form>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </td>
                                                                </tr>

                                                                <!-- مودال تعديل الوحدة -->
                                                                <div class="modal fade" id="editProjectUnitModal<?php echo e($projectUnit->id); ?>" tabindex="-1">
                                                                    <div class="modal-dialog">
                                                                        <div class="modal-content">
                                                                            <div class="modal-header">
                                                                                <h5 class="modal-title">
                                                                                    <i class="fas fa-edit me-2"></i>تعديل الوحدة
                                                                                </h5>
                                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                            </div>
                                                                            <div class="modal-body">
                                                                                <form action="<?php echo e(route('project_units.update', $projectUnit->id)); ?>" method="POST">
                                                                                    <?php echo csrf_field(); ?>
                                                                                    <?php echo method_field('PUT'); ?>
                                                                                    <div class="mb-3">
                                                                                        <label class="form-label fw-bold">المخزن</label>
                                                                                        <select name="warehouse_id" class="form-select" required>
                                                                                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouseOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                                                <option value="<?php echo e($warehouseOption->id); ?>"
                                                                                                    <?php echo e($projectUnit->warehouse_id == $warehouseOption->id ? 'selected' : ''); ?>>
                                                                                                    <?php echo e($warehouseOption->name); ?>

                                                                                                </option>
                                                                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                                                        </select>
                                                                                    </div>
                                                                                    <div class="mb-3">
                                                                                        <label class="form-label fw-bold">اسم الوحدة</label>
                                                                                        <input type="text" name="unit_name" class="form-control"
                                                                                            value="<?php echo e($projectUnit->unit_name); ?>" required>
                                                                                    </div>
                                                                                    <div class="mb-3">
                                                                                        <label class="form-label fw-bold">الوصف</label>
                                                                                        <textarea name="description" class="form-control" rows="3"><?php echo e($projectUnit->description); ?></textarea>
                                                                                    </div>
                                                                                    <div class="d-flex gap-2">
                                                                                        <button type="submit" class="btn btn-success flex-grow-1">
                                                                                            <i class="fas fa-save me-2"></i>حفظ
                                                                                        </button>
                                                                                        <button type="button" class="btn btn-secondary flex-grow-1" data-bs-dismiss="modal">
                                                                                            <i class="fas fa-times me-2"></i>إلغاء
                                                                                        </button>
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
                                            <?php else: ?>
                                                <div class="text-center py-4">
                                                    <i class="fas fa-box-open fa-2x text-muted mb-2 d-block"></i>
                                                    <p class="text-muted mb-0">لا توجد وحدات في هذا المخزن</p>
                                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                                                        <button class="btn btn-sm btn-outline-primary mt-2" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#addProjectUnitModal"
                                                            onclick="document.querySelector('[name=warehouse_id]').value = <?php echo e($warehouse->id); ?>">
                                                            <i class="fas fa-plus me-1"></i>إضافة وحدة
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- مودال إضافة وحدة جديدة -->
<div class="modal fade" id="addProjectUnitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle me-2"></i>إضافة وحدة جديدة
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="<?php echo e(route('project_units.store')); ?>" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label fw-bold">المخزن</label>
                        <select name="warehouse_id" class="form-select" required>
                            <option value="">-- اختر المخزن --</option>
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">اسم الوحدة</label>
                        <input type="text" name="unit_name" class="form-control" placeholder="أدخل اسم الوحدة" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الوصف</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="وصف الوحدة (اختياري)"></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="fas fa-check me-2"></i>إضافة
                        </button>
                        <button type="button" class="btn btn-secondary flex-grow-1" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php $__env->startPush('styles'); ?>
<style>
    .accordion-button:not(.collapsed) {
        background-color: #f8f9fa;
        color: #0d6efd;
        box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
    }
    .accordion-button:focus {
        box-shadow: none;
        border-color: rgba(0,0,0,.125);
    }
    .accordion-item {
        border: 1px solid rgba(0,0,0,.125);
        border-radius: 0.5rem !important;
        overflow: hidden;
    }
    .accordion-item:last-child {
        margin-bottom: 0 !important;
    }
    .table th {
        border-top: none;
    }
    .badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.8rem;
    }
    .btn-group .btn {
        padding: 0.25rem 0.5rem;
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    // جاهزية الصفحة
    document.addEventListener('DOMContentLoaded', function() {
        // إذا كان هناك بحث، قم بفتح جميع الأكورديونات
        <?php if(request('search')): ?>
            document.querySelectorAll('.accordion-collapse').forEach(el => {
                el.classList.add('show');
            });
            document.querySelectorAll('.accordion-button').forEach(el => {
                el.classList.remove('collapsed');
            });
        <?php endif; ?>
        
        // تفعيل الإضافة السريعة للوحدة من داخل المخزن
        document.querySelectorAll('[data-bs-toggle="modal"][data-bs-target="#addProjectUnitModal"]').forEach(btn => {
            btn.addEventListener('click', function() {
                const warehouseId = this.getAttribute('onclick')?.match(/\d+/)?.[0];
                if (warehouseId) {
                    setTimeout(() => {
                        document.querySelector('[name="warehouse_id"]').value = warehouseId;
                    }, 100);
                }
            });
        });
    });
</script>
<?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_units.blade.php ENDPATH**/ ?>