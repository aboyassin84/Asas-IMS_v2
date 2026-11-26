
<?php $__env->startSection('title', 'عروض الأسعار'); ?>
<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
            <h4 class="mb-0">📋 عروض الأسعار</h4>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                <a href="<?php echo e(route('quotations.create')); ?>" class="btn btn-light btn-sm">
                    ➕ إنشاء عرض سعر جديد
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <!-- تبويبات الحالات البسيطة -->
            <div class="mb-4">
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?php echo e(route('quotations.index', ['status' => 'all'])); ?>" 
                       class="btn btn-outline-primary flex-fill <?php echo e($statusFilter == 'all' ? 'active' : ''); ?>">
                        الكل <span class="badge bg-secondary ms-1"><?php echo e($stats['total_count']); ?></span>
                    </a>

                    <a href="<?php echo e(route('quotations.index', ['status' => 'partial'])); ?>" 
                       class="btn btn-outline-warning flex-fill <?php echo e($statusFilter == 'partial' ? 'active' : ''); ?>">
                        عروض غير مكتملة <span class="badge bg-warning ms-1"><?php echo e($stats['partial_count']); ?></span>
                    </a>

                    <a href="<?php echo e(route('quotations.index', ['status' => 'complete'])); ?>" 
                       class="btn btn-outline-success flex-fill <?php echo e($statusFilter == 'complete' ? 'active' : ''); ?>">
                        عروض مكتملة <span class="badge bg-success ms-1"><?php echo e($stats['complete_count']); ?></span>
                    </a>
                </div>
            </div>
            <!-- تبويبات النوع -->
<div class="mb-3">
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo e(route('quotations.index', array_merge(request()->except('type'), ['type' => 'all']))); ?>" 
           class="btn btn-outline-primary flex-fill <?php echo e($typeFilter == 'all' ? 'active' : ''); ?>">
            جميع الأنواع <span class="badge bg-secondary ms-1"><?php echo e($stats['total_count']); ?></span>
        </a>

        <a href="<?php echo e(route('quotations.index', array_merge(request()->except('type'), ['type' => 'single']))); ?>" 
           class="btn btn-outline-info flex-fill <?php echo e($typeFilter == 'single' ? 'active' : ''); ?>">
            طلب واحد <span class="badge bg-info ms-1"><?php echo e($stats['single_count']); ?></span>
        </a>

        <a href="<?php echo e(route('quotations.index', array_merge(request()->except('type'), ['type' => 'multi']))); ?>" 
           class="btn btn-outline-warning flex-fill <?php echo e($typeFilter == 'multi' ? 'active' : ''); ?>">
            طلبات متعددة <span class="badge bg-warning ms-1"><?php echo e($stats['multi_count']); ?></span>
        </a>
    </div>
</div>
            <!-- أدوات البحث والفلترة -->
            <div class="card border-0 bg-light mb-4">
                <div class="card-body">
                    <form id="filterForm" method="GET" action="<?php echo e(route('quotations.index')); ?>">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-medium">من تاريخ:</label>
                                <input type="date" name="date_from" class="form-control form-control-sm" 
                                       value="<?php echo e($dateFrom ?? now()->startOfMonth()->format('Y-m-d')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-medium">إلى تاريخ:</label>
                                <input type="date" name="date_to" class="form-control form-control-sm" 
                                       value="<?php echo e($dateTo ?? now()->format('Y-m-d')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-medium">المخزن:</label>
                                <select name="warehouse_id" class="form-control form-control-sm">
                                    <option value="">جميع المخازن</option>
                                    <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($warehouse->id); ?>" <?php echo e($warehouseFilter == $warehouse->id ? 'selected' : ''); ?>>
                                            <?php echo e($warehouse->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-medium">البحث:</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="ابحث برقم العرض، رقم الطلب، اسم المورد، اسم الصنف، أو الباركود..." 
                                           value="<?php echo e($search); ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-12">
                                <input type="hidden" name="status" value="<?php echo e($statusFilter); ?>">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-filter"></i> تطبيق الفلترة
                                </button>
                                <a href="<?php echo e(route('quotations.index')); ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-undo"></i> إعادة تعيين
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- جدول عروض الأسعار -->
            <?php if($quotations->count() > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hovered text-center DataTable">
                        <thead class="table-success">
                            <tr>
    <th class="text-center" style="width:5%;">#</th>
    <th class="text-center" style="width:20%;">طلب الشراء ورقم العرض</th>
    <th class="text-center" style="width:15%;">المخزن</th>
    <th class="text-center" style="width:22%;">الموردين</th>
    <th class="text-center" style="width:8%;">عدد الأصناف</th>
    <th class="text-center" style="width:12%;">تاريخ الإنشاء</th>
    <th class="text-center" style="width:10%;">الحالة</th>
    <th class="text-center" style="width:8%;">الإجراءات</th>
</tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $quotations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $quotation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr class="border-bottom">
                                <td class="text-muted"><?php echo e($loop->iteration); ?></td>
                                <td>
    <div class="d-flex flex-column text-start">
        <strong class="text-primary mb-1"><?php echo e($quotation->quotation_number); ?></strong>
        
        <?php
            // الحصول على الطلب الأول (للعروض الجديدة والمتعددة)
            $purchaseRequest = $quotation->purchaseRequests->first() ?? $quotation->purchaseRequest;
        ?>
        
        <?php if($purchaseRequest): ?>
            <a href="<?php echo e(route('purchase_requests.show', $purchaseRequest->id)); ?>" 
               class="text-decoration-none text-danger small">
                <?php echo e($purchaseRequest->request_number); ?>

            </a>
            <?php if($quotation->purchaseRequests->count() > 1): ?>
                <small class="text-muted d-block">
                    +<?php echo e($quotation->purchaseRequests->count() - 1); ?> طلب آخر
                </small>
            <?php endif; ?>
        <?php else: ?>
            <span class="text-muted small">غير مرتبط</span>
        <?php endif; ?>
    </div>
</td>
                                <td><?php echo e($quotation->warehouse->name); ?></td>
                                <td>
                                    <!-- ✅ تحسين عرض الموردين مع تأثير hover -->
                                    <div class="suppliers-container">
                                        <?php $__currentLoopData = $quotation->suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <span class="supplier-badge" title="<?php echo e($supplier->name); ?> - <?php echo e($supplier->phone ?? 'لا يوجد هاتف'); ?> - <?php echo e($supplier->email ?? 'لا يوجد بريد'); ?>">
                                                <?php echo e($supplier->name); ?>

                                            </span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                                        <?php echo e($quotation->items->count()); ?>

                                    </span>
                                </td>
                                <td class="text-muted"><?php echo e($quotation->created_at->format('Y-m-d')); ?></td>
                                <td>
                                    <?php
                                        $statusColors = [
                                            'partial' => 'warning',
                                            'complete' => 'success'
                                        ];
                                        
                                        $statusTexts = [
                                            'partial' => 'عرض غير مكتمل', 
                                            'complete' => 'عرض مكتمل'
                                        ];
                                    ?>
                                    <span class="badge bg-<?php echo e($statusColors[$quotation->status] ?? 'secondary'); ?>">
                                        <?php echo e($statusTexts[$quotation->status] ?? $quotation->status); ?>

                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="<?php echo e(route('quotations.show', $quotation->id)); ?>" class="btn btn-sm btn-outline-primary" title="عرض التفاصيل">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo e(route('quotations.print', $quotation->id)); ?>" class="btn btn-sm btn-outline-secondary" title="طباعة العرض" target="_blank">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                
               
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">لا توجد عروض أسعار</h5>
                    <p class="text-muted">لم يتم العثور على عروض أسعار تطابق معايير البحث.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.nav-pills .nav-link {
    color: #6c757d;
    font-weight: 500;
    border-radius: 0.5rem;
    padding: 0.5rem 1rem;
    margin: 0 0.25rem;
    border: 1px solid transparent;
}

.nav-pills .nav-link.active {
    color: #0d6efd;
    background-color: rgba(13, 110, 253, 0.1);
    border-color: rgba(13, 110, 253, 0.2);
}

.btn.active {
    background-color: #0d6efd;
    color: white;
    border-color: #0d6efd;
}

.table th {
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.table td {
    vertical-align: middle;
    padding: 0.75rem 0.5rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

.badge {
    font-weight: 500;
}

.bg-light {
    background-color: #f8f9fa !important;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.card-header.bg-primary {
    background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%) !important;
}

.border-bottom {
    border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
}

/* ✅ أنماط جديدة للموردين */
.suppliers-container {
    display: flex;
    flex-direction: column;
    gap: 3px;
    max-height: 80px;
    overflow-y: auto;
    padding: 2px;
}

.supplier-badge {
    background-color: #e9ecef;
    color: #495057;
    padding: 0px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
    border: 1px solid #dee2e6;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.supplier-badge:hover {
    background-color: #007bff;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* ✅ تحسين عرض الأرقام */
.d-flex.flex-column.text-start strong {
    font-size: 0.9rem;
    line-height: 1.2;
}

.d-flex.flex-column.text-start a.small {
    font-size: 0.8rem;
    line-height: 1.2;
}

/* ✅ تحسين التمرير للموردين */
.suppliers-container::-webkit-scrollbar {
    width: 4px;
}

.suppliers-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 2px;
}

.suppliers-container::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 2px;
}

.suppliers-container::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* ✅ تأثيرات إضافية للجدول */
.DataTable tbody tr {
    transition: all 0.2s ease;
}

.DataTable tbody tr:hover {
    background-color: #f8f9fa !important;
    transform: scale(1.005);
}
</style>

<script>
// ✅ إضافة تأثيرات تفاعلية للموردين
document.addEventListener('DOMContentLoaded', function() {
    // إضافة tooltip للموردين
    const supplierBadges = document.querySelectorAll('.supplier-badge');
    
    supplierBadges.forEach(badge => {
        // إنشاء tooltip مخصص
        badge.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = this.getAttribute('title');
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 4px;
                font-size: 12px;
                z-index: 1000;
                white-space: nowrap;
            `;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = (rect.left + window.scrollX) + 'px';
            tooltip.style.top = (rect.top + window.scrollY - tooltip.offsetHeight - 5) + 'px';
            
            this._tooltip = tooltip;
        });
        
        badge.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
            }
        });
    });
    
    // ✅ تعيين التواريخ الافتراضية عند تحميل الصفحة
    function setDefaultDates() {
        const today = new Date();
        const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        
        // تنسيق التاريخ كـ YYYY-MM-DD
        const formatDate = (date) => {
            return date.toISOString().split('T')[0];
        };
        
        const dateFromInput = document.querySelector('input[name="date_from"]');
        const dateToInput = document.querySelector('input[name="date_to"]');
        
        // إذا لم تكن هناك قيمة محددة مسبقاً
        if (!dateFromInput.value) {
            dateFromInput.value = formatDate(firstDayOfMonth);
        }
        if (!dateToInput.value) {
            dateToInput.value = formatDate(today);
        }
    }
    
    // تشغيل الدالة عند تحميل الصفحة
    setDefaultDates();
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/quotations/index.blade.php ENDPATH**/ ?>