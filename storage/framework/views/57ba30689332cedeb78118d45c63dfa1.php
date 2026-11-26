

<?php $__env->startSection('title', 'الموردين'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid px-4">
    <!-- Header with gradient -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 bg-gradient-primary text-white p-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1 fw-bold">📋 الموردين</h2>
                        <p class="mb-0 opacity-75">عرض بيانات الموردين من نظام الحسابات</p>
                    </div>
                    <div class="text-center">
                        <span class="badge bg-white text-primary p-3 rounded-circle shadow-sm">
                            <i class="fas fa-users fa-2x"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    
                    
                    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                    
                    <div class="alert alert-info bg-info-soft border-0 d-flex align-items-center mb-4" role="alert" style="background-color: #e8f4fd;">
                        <i class="fas fa-info-circle fa-2x me-3 text-info"></i>
                        <div>
                            <strong class="text-dark">بيانات للقراءة فقط</strong>
                            <p class="mb-0 text-muted">هذه البيانات مستوردة من نظام الحسابات، للتعديل يرجى استخدام نظام الحسابات المباشر</p>
                        </div>
                    </div>

                    
                    <?php
                        // حساب الإحصائيات حسب التصنيفات الجديدة
                        $totalSuppliers = $suppliers->count();
                        
                        $activeSuppliers = 0;
                        $lowActivitySuppliers = 0;
                        $noActivitySuppliers = 0;
                        
                        foreach($suppliers as $supplier) {
                            $totalInv = $supplier->purchase_invoices_count + $supplier->goods_receipts_count;
                            
                            if($totalInv == 0) {
                                // بدون تعامل سابق
                                $noActivitySuppliers++;
                            } else {
                                // فيه معاملات - نحدد حسب التاريخ
                                if($supplier->invoice_dates['last']) {
                                    $daysSinceLast = \Carbon\Carbon::parse($supplier->invoice_dates['last'])->diffInDays(now());
                                    
                                    if ($daysSinceLast <= 90) {
                                        // نشط (خلال آخر 90 يوم)
                                        $activeSuppliers++;
                                    } else {
                                        // قليل التعامل (أكثر من 90 يوم)
                                        $lowActivitySuppliers++;
                                    }
                                } else {
                                    // فيه معاملات بدون تاريخ - نعتبره قليل التعامل
                                    $lowActivitySuppliers++;
                                }
                            }
                        }
                    ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary bg-opacity-10 border-0">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-primary p-3 me-3">
                                        <i class="fas fa-users text-white fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">إجمالي الموردين</h6>
                                        <h3 class="mb-0 fw-bold"><?php echo e($totalSuppliers); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success bg-opacity-10 border-0">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-success p-3 me-3">
                                        <i class="fas fa-check-circle text-white fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">نشط</h6>
                                        <h3 class="mb-0 fw-bold"><?php echo e($activeSuppliers); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning bg-opacity-10 border-0">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-warning p-3 me-3">
                                        <i class="fas fa-hourglass-half text-white fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">قليل التعامل</h6>
                                        <h3 class="mb-0 fw-bold"><?php echo e($lowActivitySuppliers); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-secondary bg-opacity-10 border-0">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-secondary p-3 me-3">
                                        <i class="fas fa-clock text-white fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">بدون تعامل سابق</h6>
                                        <h3 class="mb-0 fw-bold"><?php echo e($noActivitySuppliers); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <form method="GET" action="<?php echo e(route('suppliers.index')); ?>" class="d-flex">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0">
                                        <i class="fas fa-filter text-muted"></i>
                                    </span>
                                    <select name="status" class="form-select border-start-0">
                                        <option value="">كل الموردين</option>
                                        <option value="نشط" <?php echo e(request('status') == 'نشط' ? 'selected' : ''); ?>>نشط</option>
                                        <option value="قليل التعامل" <?php echo e(request('status') == 'قليل التعامل' ? 'selected' : ''); ?>>قليل التعامل</option>
                                        <option value="بدون تعامل سابق" <?php echo e(request('status') == 'بدون تعامل سابق' ? 'selected' : ''); ?>>بدون تعامل سابق</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i> تصفية
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-8 text-md-end">
                            <span class="badge bg-light text-dark p-2">
                                <i class="fas fa-sync-alt me-1 text-primary"></i>
                                آخر تحديث: <?php echo e(now()->format('Y-m-d H:i')); ?>

                            </span>
                        </div>
                    </div>

                    <!-- جدول الموردين -->
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-bordered text-center align-middle DataTable" id="suppliersTable">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center rounded-start">#</th>
                                    <th class="text-center">المورد</th>
                                    <th class="text-center">التواصل</th>
                                    <th class="text-center">المعاملات</th>
                                    <th class="text-center">آخر معاملة</th>
                                    <th class="text-center rounded-end">الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $totalInvoices = $supplier->purchase_invoices_count + $supplier->goods_receipts_count;
                                        $dates = $supplier->invoice_dates;
                                        
                                        // تحديد التصنيف بناءً على المعايير الجديدة
                                        if($totalInvoices == 0) {
                                            // لا توجد معاملات خالص
                                            $displayStatus = 'بدون تعامل سابق';
                                            $statusColor = 'secondary';
                                            $statusIcon = 'fa-clock';
                                            $statusBg = 'bg-secondary-soft';
                                        } else {
                                            // فيه معاملات - نحدد حسب تاريخ آخر معاملة
                                            if($dates['last']) {
                                                $daysSinceLast = \Carbon\Carbon::parse($dates['last'])->diffInDays(now());
                                                
                                                if ($daysSinceLast <= 90) { // خلال آخر 90 يوم
                                                    $displayStatus = 'نشط';
                                                    $statusColor = 'success';
                                                    $statusIcon = 'fa-check-circle';
                                                    $statusBg = 'bg-success-soft';
                                                } else { // أكثر من 90 يوم
                                                    $displayStatus = 'قليل التعامل';
                                                    $statusColor = 'warning';
                                                    $statusIcon = 'fa-hourglass-half';
                                                    $statusBg = 'bg-warning-soft';
                                                }
                                            } else {
                                                // فيه معاملات ولكن بدون تاريخ (افترض أنه قليل التعامل)
                                                $displayStatus = 'قليل التعامل';
                                                $statusColor = 'warning';
                                                $statusIcon = 'fa-hourglass-half';
                                                $statusBg = 'bg-warning-soft';
                                            }
                                        }
                                    ?>
                                    <tr class="supplier-row">
                                        <td>
                                            <span class="fw-bold text-primary">#<?php echo e($loop->iteration); ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-3">
                                                    <span class="initials"><?php echo e(substr($supplier->name, 0, 2)); ?></span>
                                                </div>
                                                <div class="text-start">
                                                    <h6 class="mb-1 fw-bold"><?php echo e($supplier->name); ?></h6>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-hashtag me-1"></i> ID: <?php echo e($supplier->id); ?>

                                                        </small>
                                                        <?php if($supplier->account_number): ?>
                                                            <small class="text-muted">
                                                                <i class="fas fa-credit-card me-1"></i> <?php echo e($supplier->account_number); ?>

                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="vstack gap-1">
                                                <?php if($supplier->mobile): ?>
                                                    <small>
                                                        <i class="fas fa-phone-alt text-success me-1" style="width: 16px;"></i>
                                                        <?php echo e($supplier->mobile); ?>

                                                    </small>
                                                <?php endif; ?>
                                                <?php if($supplier->email): ?>
                                                    <small>
                                                        <i class="fas fa-envelope text-info me-1" style="width: 16px;"></i>
                                                        <?php echo e($supplier->email); ?>

                                                    </small>
                                                <?php endif; ?>
                                                <?php if(!$supplier->mobile && !$supplier->email): ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if($totalInvoices > 0): ?>
                                                <div class="d-flex justify-content-center gap-3">
                                                    <?php if($supplier->purchase_invoices_count > 0): ?>
                                                        <div class="text-center" title="الفواتير">
                                                            <span class="badge bg-primary text-white p-2 rounded-circle shadow-sm d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                                <i class="fas fa-file-invoice fa-lg"></i>
                                                            </span>
                                                            <small class="text-muted d-block mt-1"><?php echo e($supplier->purchase_invoices_count); ?></small>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if($supplier->goods_receipts_count > 0): ?>
                                                        <div class="text-center" title="إذون الاستلام">
                                                            <span class="badge bg-warning text-white p-2 rounded-circle shadow-sm d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                                <i class="fas fa-truck-loading fa-lg"></i>
                                                            </span>
                                                            <small class="text-muted d-block mt-1"><?php echo e($supplier->goods_receipts_count); ?></small>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted d-block mt-2">
                                                    <i class="fas fa-calculator me-1"></i>
                                                    إجمالي: <?php echo e($totalInvoices); ?>

                                                </small>
                                            <?php else: ?>
                                                <span class="text-muted">
                                                    <i class="fas fa-minus-circle me-1"></i>
                                                    لا توجد معاملات
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($dates['last']): ?>
                                                <div>
                                                    <span class="badge bg-light text-dark p-2 d-inline-block">
                                                        <i class="far fa-calendar-alt me-1 text-primary"></i>
                                                        <?php echo e(\Carbon\Carbon::parse($dates['last'])->format('Y-m-d')); ?>

                                                    </span>
                                                    <small class="text-muted d-block mt-1">
                                                        <i class="far fa-clock me-1"></i>
                                                        <?php echo e(\Carbon\Carbon::parse($dates['last'])->diffForHumans()); ?>

                                                    </small>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="status-container">
                                                <span class="badge <?php echo e($statusBg); ?> text-<?php echo e($statusColor); ?> p-3 d-block text-center mb-2" style="font-size: 0.9rem;">
                                                    <i class="fas <?php echo e($statusIcon); ?> me-1"></i>
                                                    <?php echo e($displayStatus); ?>

                                                </span>
                                               
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>

                    
                    <?php if($suppliers->isEmpty()): ?>
                        <div class="text-center py-5">
                            <img src="https://cdn-icons-png.flaticon.com/512/4076/4076478.png" alt="No data" style="width: 150px; opacity: 0.5;">
                            <h5 class="mt-3 text-muted">لا يوجد موردين</h5>
                        </div>
                    <?php endif; ?>

                    
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>تصنيفات الموردين:</h6>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <span class="badge bg-success-soft text-success p-2">
                                                <i class="fas fa-check-circle me-1"></i> نشط
                                            </span>
                                            <small class="text-muted d-block mt-1">لديه معاملات وآخر معاملة خلال آخر 90 يوم</small>
                                        </div>
                                        <div class="col-md-4">
                                            <span class="badge bg-warning-soft text-warning p-2">
                                                <i class="fas fa-hourglass-half me-1"></i> قليل التعامل
                                            </span>
                                            <small class="text-muted d-block mt-1">لديه معاملات ولكن آخر معاملة من أكثر من 90 يوم</small>
                                        </div>
                                        <div class="col-md-4">
                                            <span class="badge bg-secondary-soft text-secondary p-2">
                                                <i class="fas fa-clock me-1"></i> بدون تعامل سابق
                                            </span>
                                            <small class="text-muted d-block mt-1">لا توجد أي معاملات لهذا المورد</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Custom styles */
    .bg-gradient-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 15px;
    }
    
    .avatar-circle {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .initials {
        color: white;
        font-weight: bold;
        font-size: 1.1rem;
        text-transform: uppercase;
    }
    
    .bg-success-soft {
        background-color: rgba(40, 167, 69, 0.1) !important;
    }
    
    .bg-warning-soft {
        background-color: rgba(255, 193, 7, 0.1) !important;
    }
    
    .bg-secondary-soft {
        background-color: rgba(108, 117, 125, 0.1) !important;
    }
    
    .bg-primary-soft {
        background-color: rgba(102, 126, 234, 0.1) !important;
    }
    
    .bg-info-soft {
        background-color: rgba(23, 162, 184, 0.1) !important;
    }
    
    .supplier-row {
        transition: all 0.3s ease;
    }
    
    .supplier-row:hover {
        background-color: rgba(102, 126, 234, 0.05);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .card {
        border-radius: 15px;
        overflow: hidden;
    }
    
    .input-group-text {
        border-radius: 10px 0 0 10px;
    }
    
    .form-select {
        border-radius: 0 10px 10px 0;
    }
    
    .btn-primary {
        border-radius: 10px;
        padding: 0.5rem 1.5rem;
    }
    
    .badge {
        border-radius: 10px;
        font-weight: 500;
    }
    
    .table thead th {
        font-weight: 600;
        color: #495057;
        padding: 1rem;
        background-color: #f8f9fa;
    }
    
    .table td {
        padding: 1rem;
        vertical-align: middle;
    }
    
    .table-bordered {
        border: 1px solid #dee2e6;
    }
    
    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0,0,0,.02);
    }
    
    /* تنسيق دائري للأيقونات */
    .rounded-circle.badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.3s ease;
    }
    
    .rounded-circle.badge:hover {
        transform: scale(1.1);
    }
    
    @media (max-width: 768px) {
        .avatar-circle {
            width: 35px;
            height: 35px;
        }
        
        .initials {
            font-size: 0.9rem;
        }
        
        .table td {
            padding: 0.75rem;
        }
    }
</style>

<script>
    $(document).ready(function() {
        // تفعيل DataTable مع إعدادات متقدمة
        $('#suppliersTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/ar.json'
            },
            pageLength: 25,
            order: [[0, 'asc']],
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
        });
    });
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/suppliers.blade.php ENDPATH**/ ?>