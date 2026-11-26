

<?php $__env->startSection('title', 'تحويلات بين وحدات المشروع'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="fas fa-exchange-alt me-2"></i> تحويلات بين وحدات المشروع</h4>
            <div class="d-flex gap-2">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                    <a href="<?php echo e(route('project-unit-transfers.create')); ?>" class="btn btn-light">
                        <i class="fas fa-plus me-1"></i> تحويل جديد
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <!-- ✅ فلتر الشهر - Select Option -->
            <div class="card border-primary mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i> فلترة التحويلات</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="<?php echo e(route('project-unit-transfers.index')); ?>" class="row g-3 align-items-end" id="filterForm">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-calendar-alt me-1"></i> اختر الشهر
                            </label>
                            <div class="d-flex gap-2">
                                <select name="month" class="form-select" id="monthSelect">
                                    <?php $__currentLoopData = $monthsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($value); ?>" <?php echo e($selectedMonth == $value ? 'selected' : ''); ?>>
                                            <?php echo e($label); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> عرض
                                </button>
                                <a href="<?php echo e(route('project-unit-transfers.index')); ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-redo me-1"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-8">
                            <div class="d-flex gap-2 flex-wrap">
                                <div class="alert alert-info mb-0 flex-fill">
                                    <i class="fas fa-exchange-alt me-2"></i>
                                    إجمالي التحويلات: <strong><?php echo e($transfers->count()); ?></strong>
                                </div>
                                <div class="alert alert-success mb-0 flex-fill">
                                    <i class="fas fa-weight-hanging me-2"></i>
                                    إجمالي الكمية: <strong><?php echo e(number_format($transfers->sum('quantity'), 3)); ?></strong>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ✅ إحصائيات سريعة - في الأعلى تحت الفلتر -->
            <?php if($transfers->count() > 0): ?>
            <div class="row g-3 mb-4" id="statsCards">
                <div class="col-md-3 col-6">
                    <div class="card bg-primary text-white shadow-sm h-100">
                        <div class="card-body text-center py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 opacity-75">إجمالي التحويلات</h6>
                                    <h2 class="mb-0 mt-1"><?php echo e($transfers->count()); ?></h2>
                                </div>
                                <div class="bg-white bg-opacity-25 rounded-circle p-2">
                                    <i class="fas fa-exchange-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-6">
                    <div class="card bg-success text-white shadow-sm h-100">
                        <div class="card-body text-center py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 opacity-75">إجمالي الكمية</h6>
                                    <h2 class="mb-0 mt-1"><?php echo e(number_format($transfers->sum('quantity'), 3)); ?></h2>
                                </div>
                                <div class="bg-white bg-opacity-25 rounded-circle p-2">
                                    <i class="fas fa-weight-hanging fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-6">
                    <div class="card bg-info text-white shadow-sm h-100">
                        <div class="card-body text-center py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 opacity-75">عدد المنتجات</h6>
                                    <h2 class="mb-0 mt-1"><?php echo e($transfers->pluck('product_id')->unique()->count()); ?></h2>
                                </div>
                                <div class="bg-white bg-opacity-25 rounded-circle p-2">
                                    <i class="fas fa-boxes fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-6">
                    <div class="card bg-warning text-white shadow-sm h-100">
                        <div class="card-body text-center py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 opacity-75">عدد الوحدات</h6>
                                    <h2 class="mb-0 mt-1">
                                        <?php echo e($transfers->flatMap(function($t) { 
                                            return $t->toUnits->pluck('to_project_unit_id'); 
                                        })->unique()->count()); ?>

                                    </h2>
                                </div>
                                <div class="bg-white bg-opacity-25 rounded-circle p-2">
                                    <i class="fas fa-building fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- ✅ رسالة في حالة عدم وجود بيانات -->
            <div class="alert alert-warning text-center mb-4">
                <i class="fas fa-info-circle me-2"></i>
                لا توجد تحويلات في الشهر المحدد
            </div>
            <?php endif; ?>

            <!-- ✅ الجدول -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover DataTable" id="transfersTable">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">#</th>
                            <th class="text-center">الصنف</th>
                            <th class="text-center">من الوحدة</th>
                            <th class="text-center">إلى الوحدات</th>
                            <th class="text-center">الكمية الإجمالية</th>
                            <th class="text-center">التاريخ</th>
                            <th class="text-center">منشئ</th>
                            <th class="text-center">ملاحظات</th>
                            <th class="text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($loop->iteration); ?></td>
                                <td>
                                    <strong><?php echo e($transfer->product->name); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo e($transfer->product->barcodes[0] ?? 'بدون كود'); ?>

                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-danger">
                                        <?php echo e($transfer->fromUnit->unit_name); ?>

                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo e($transfer->fromUnit->warehouse->name ?? ''); ?>

                                    </small>
                                </td>
                                <td>
                                    <?php $__currentLoopData = $transfer->toUnits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="mb-1">
                                            <span class="badge bg-success">
                                                <?php echo e($item->toUnit->unit_name); ?>

                                            </span>
                                            <small class="text-muted">
                                                (<?php echo e(number_format($item->quantity, 3)); ?>)
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo e($item->toUnit->warehouse->name ?? ''); ?>

                                            </small>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </td>
                                <td class="text-center">
                                    <strong><?php echo e(number_format($transfer->quantity, 3)); ?></strong>
                                </td>
                                <td>
                                    <?php echo e($transfer->created_at->format('d/m/Y H:i')); ?>

                                    <br>
                                    <small class="text-muted">
                                        <?php echo e($transfer->created_at->diffForHumans()); ?>

                                    </small>
                                </td>
                                <td><?php echo e($transfer->creator->name ?? 'غير معروف'); ?></td>
                                <td>
                                    <?php if($transfer->notes): ?>
                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                data-bs-toggle="tooltip" title="<?php echo e($transfer->notes); ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?php echo e(route('project-unit-transfers.show', $transfer->id)); ?>" 
                                       class="btn btn-sm btn-primary" 
                                       title="عرض التفاصيل">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                    <h5>لا توجد تحويلات</h5>
                                    <p>لم يتم العثور على أي تحويلات في الشهر المحدد</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


<script>
$(document).ready(function() {
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // ✅ تحديث تلقائي عند تغيير الشهر
    $('#monthSelect').on('change', function() {
        $(this).closest('form').submit();
    });
});
</script>

<style>
    .table th {
        font-weight: 600;
        white-space: nowrap;
    }
    
    .badge {
        font-size: 0.85em;
        padding: 0.35em 0.65em;
    }
    
    .card-header.bg-light {
        background-color: #f8f9fa !important;
    }
    
    .form-select {
        min-width: 200px;
        border-radius: 0.375rem;
        border: 2px solid #e9ecef;
        transition: all 0.3s ease;
    }
    
    .form-select:focus {
        border-color: #4a6fa5;
        box-shadow: 0 0 0 0.2rem rgba(74, 111, 165, 0.1);
    }
    
    /* تنسيق الفلتر */
    .form-label {
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }
    
    .d-flex.gap-2 {
        gap: 8px !important;
    }
    
    .d-flex.gap-2 .form-select {
        flex: 1;
    }
    
    /* ✅ تنسيق الإحصائيات */
    #statsCards .card {
        transition: all 0.3s ease;
        border: none;
        border-radius: 12px;
        overflow: hidden;
    }
    
    #statsCards .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    
    #statsCards .card .card-body {
        padding: 1rem 1.25rem;
    }
    
    #statsCards .card h2 {
        font-weight: 700;
        font-size: 1.8rem;
        line-height: 1.2;
    }
    
    #statsCards .card h6 {
        font-size: 0.8rem;
        opacity: 0.85;
        margin-bottom: 0;
        font-weight: 500;
    }
    
    #statsCards .card .rounded-circle {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    #statsCards .card .rounded-circle i {
        font-size: 1.5rem;
    }
    
    /* تنسيقات الألوان */
    .bg-primary {
        background: linear-gradient(135deg, #4a6fa5 0%, #2c3e50 100%) !important;
    }
    
    .bg-success {
        background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%) !important;
    }
    
    .bg-info {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%) !important;
    }
    
    .bg-warning {
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%) !important;
    }
    
    /* تنسيق الجدول */
    .table th {
        white-space: nowrap;
        vertical-align: middle;
    }
    
    .table td {
        vertical-align: middle;
    }
    
    /* تنسيق الألرت */
    .alert {
        border-radius: 10px;
        border: none;
    }
    
    .alert-info {
        background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
        color: #1e40af;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%);
        color: #065f46;
    }
    
    .alert-warning {
        background: linear-gradient(135deg, #fef3c7 0%, #fffbeb 100%);
        color: #92400e;
    }
    
    /* تحسينات للشاشات الصغيرة */
    @media (max-width: 768px) {
        #statsCards .col-6 {
            margin-bottom: 0.75rem;
        }
        
        #statsCards .card h2 {
            font-size: 1.3rem;
        }
        
        #statsCards .card .rounded-circle {
            width: 40px;
            height: 40px;
        }
        
        #statsCards .card .rounded-circle i {
            font-size: 1.2rem;
        }
    }
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_unit_transfers/index.blade.php ENDPATH**/ ?>