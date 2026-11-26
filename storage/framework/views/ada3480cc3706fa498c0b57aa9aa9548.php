

<?php $__env->startSection('title', 'مرتجعات إذونات الصرف'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-warning text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">
                        <i class="fas fa-undo me-2"></i> مرتجعات إذونات الصرف
                    </h4>
                    <small class="opacity-75">إدارة مرتجعات الأصناف المصروفة للمشاريع</small>
                </div>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                    <a href="<?php echo e(route('project-dispatch-returns.create')); ?>" class="btn btn-light btn-sm">
                        <i class="fas fa-plus me-1"></i> إنشاء مرتجع جديد
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">

            
            <div class="row mb-4 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">بحث برقم المرتجع</label>
                    <input type="text" class="form-control" id="searchReturnNumber">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">المخزن</label>
                    <select class="form-control select2" id="filterWarehouse">
                        <option value="">جميع المخازن</option>
                        <?php $__currentLoopData = auth()->user()->warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">من تاريخ</label>
                    <input type="date" class="form-control" id="filterFromDate"
                           value="<?php echo e(now()->startOfMonth()->format('Y-m-d')); ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">إلى تاريخ</label>
                    <input type="date" class="form-control" id="filterToDate"
                           value="<?php echo e(now()->format('Y-m-d')); ?>">
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary w-100" id="applyFilters">
                        <i class="fas fa-filter me-1"></i> تطبيق
                    </button>
                    <button class="btn btn-outline-secondary w-100" id="resetFilters">
                        <i class="fas fa-redo"></i>
                    </button>
                </div>
            </div>

            
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle DataTable" id="returnsTable">
                    <thead class="table-success">
                        <tr>
                            <th>#</th>
                            <th width="15%" class="text-center">رقم المرتجع</th>
                            <th width="20%" class="text-center">المخزن</th>
                            <th width="20%" class="text-center">وحدة المشروع</th>
                            <th width="15%" class="text-center">تاريخ المرتجع</th>
                            <th width="15%" class="text-center">سبب المرتجع</th>
                            <th width="15%" class="text-center">العمليات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $returns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $return): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr
                            data-warehouse="<?php echo e($return->warehouse_id); ?>"
                            data-date="<?php echo e($return->return_date->format('Y-m-d')); ?>"
                        >
                             <td><?php echo e($loop->iteration); ?></td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    <?php echo e($return->return_number); ?>

                                </span>
                            </td>

                            <td><?php echo e($return->warehouse->name); ?></td>

                            <td><?php echo e($return->projectUnit->unit_name ?? 'غير محدد'); ?></td>

                            <td><?php echo e($return->return_date->format('Y-m-d')); ?></td>

                            <td><?php echo e(Str::limit($return->return_reason, 40)); ?></td>

                            <td class="text-center">
                                <a href="<?php echo e(route('project-dispatch-returns.show', $return->id)); ?>"
                                   class="btn btn-info btn-sm" title="عرض">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                لا توجد مرتجعات
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            
            <div class="d-flex justify-content-between align-items-center mt-4">
                <div>
                    <strong>عدد المرتجعات:</strong>
                    <span class="badge bg-warning text-dark">
                        <?php echo e($returns->total()); ?>

                    </span>
                </div>

                <div>
                    <?php echo e($returns->links()); ?>

                </div>
            </div>

        </div>
    </div>
</div>


<style>
.table tbody tr:hover {
    background-color: #f8f9fa;
}
.badge.bg-warning {
    color: #212529 !important;
}
.select2-container--bootstrap-5 .select2-selection {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    min-height: 38px;
}
</style>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

    $('.select2').select2({
        theme: 'bootstrap-5',
        placeholder: 'اختر المخزن'
    });

    $('#applyFilters').on('click', function () {
        let search = $('#searchReturnNumber').val().toLowerCase();
        let warehouse = $('#filterWarehouse').val();
        let fromDate = $('#filterFromDate').val();
        let toDate = $('#filterToDate').val();

        $('#returnsTable tbody tr').each(function () {
            let show = true;
            let text = $(this).text().toLowerCase();
            let rowWarehouse = $(this).data('warehouse');
            let rowDate = $(this).data('date');

            if (search && !text.includes(search)) show = false;
            if (warehouse && rowWarehouse != warehouse) show = false;
            if (fromDate && rowDate < fromDate) show = false;
            if (toDate && rowDate > toDate) show = false;

            $(this).toggle(show);
        });
    });

    $('#resetFilters').on('click', function () {
        $('#searchReturnNumber').val('');
        $('#filterWarehouse').val('').trigger('change');
        $('#filterFromDate').val('<?php echo e(now()->startOfMonth()->format('Y-m-d')); ?>');
        $('#filterToDate').val('<?php echo e(now()->format('Y-m-d')); ?>');
        $('#returnsTable tbody tr').show();
    });

});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_dispatch_returns/index.blade.php ENDPATH**/ ?>