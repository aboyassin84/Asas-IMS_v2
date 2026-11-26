
<?php $__env->startSection('title', 'طلب المواد'); ?>
<?php $__env->startSection('content'); ?>

<style>
/* ===== تحسينات التبويبات ===== */
.nav-tabs .nav-link {
    color: #495057;
    font-weight: 500;
    border: none;
    padding: 12px 20px;
    transition: all 0.3s ease;
    position: relative;
}

.nav-tabs .nav-link.active {
    color: #2e7d32;
    background-color: rgba(46, 125, 50, 0.08);
    border-bottom: 3px solid #2e7d32;
    font-weight: bold;
}

.nav-tabs .nav-link:hover:not(.active) {
    background-color: rgba(0,0,0,0.03);
    border-bottom: 3px solid #dee2e6;
}

.nav-tabs .nav-link .badge {
    font-size: 0.7rem;
    margin-right: 4px;
    padding: 0.25rem 0.5rem;
    border-radius: 20px;
}

/* ===== تحسينات الجدول ===== */
.table th {
    color: #1a4971;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
    background-color: #f8f9fa !important;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.table td {
    vertical-align: middle;
    padding: 10px 8px;
    font-size: 0.9rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(26, 73, 113, 0.05);
    transition: background-color 0.2s ease;
}

/* ===== تنسيق البادجات ===== */
.badge {
    font-size: 0.75rem;
    padding: 0.35rem 0.65rem;
    border-radius: 20px;
    font-weight: 500;
}

/* ===== تنسيق حقول البحث ===== */
.filter-section .form-control-sm,
.filter-section .form-select-sm {
    border-radius: 8px;
    border: 1px solid #dee2e6;
    padding: 0.4rem 0.75rem;
    font-size: 0.85rem;
}

.filter-section .input-group-sm .form-control {
    border-radius: 8px 0 0 8px;
    border: 1px solid #dee2e6;
}

.filter-section .input-group-sm .btn {
    border-radius: 0 8px 8px 0;
    padding: 0.3rem 0.75rem;
}

/* ===== تنسيق البطاقة ===== */
.card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
}

.card-header-custom {
    background: linear-gradient(135deg, #1a4971 0%, #2d6a9f 100%);
    padding: 1rem 1.5rem;
}

/* ===== رسالة عدم وجود بيانات ===== */
.empty-state {
    padding: 4rem 2rem;
    text-align: center;
}

.empty-state i {
    font-size: 3.5rem;
    color: #dee2e6;
    margin-bottom: 1rem;
}

.empty-state h5 {
    color: #495057;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: #6c757d;
    max-width: 400px;
    margin: 0 auto 1.5rem;
}

/* ===== تنسيق الزر الجديد ===== */
.btn-new-request {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
    color: #fff;
    padding: 0.4rem 1.2rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}

.btn-new-request:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
    color: #fff;
}

/* ===== تنسيق أزرار الإجراءات ===== */
.btn-action {
    border-radius: 8px;
    padding: 0.25rem 0.6rem;
    transition: all 0.2s ease;
}

.btn-action:hover {
    transform: scale(1.1);
}

/* ===== تحسينات عامة ===== */
.bg-dark-custom {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
}

.text-gradient {
    background: linear-gradient(135deg, #f8f9fa, #dee2e6);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* ===== تنسيق الأعمدة ===== */
.col-request-number {
    font-weight: 600;
    color: #1a4971;
    font-size: 0.9rem;
    letter-spacing: 0.3px;
}

.col-warehouse-name {
    font-weight: 600;
    color: #2d6a9f;
}

.col-officer-name {
    color: #28a745;
    font-weight: 500;
}

/* ===== استعلامات الوسائط ===== */
@media (max-width: 768px) {
    .nav-tabs .nav-link {
        padding: 8px 12px;
        font-size: 0.75rem;
    }
    
    .table-responsive {
        font-size: 0.8rem;
    }
    
    .filter-section .row > div {
        margin-bottom: 8px;
    }
    
    .card-header-custom {
        flex-direction: column;
        gap: 10px;
        text-align: center;
    }
    
    .btn-new-request {
        width: 100%;
    }
}

@media print {
    .btn-group,
    .filter-section,
    .nav-tabs {
        display: none !important;
    }
    
    .card {
        box-shadow: none !important;
        border: 1px solid #dee2e6 !important;
    }
}

/* ===== تنسيق التمرير ===== */
.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #c1c7cd;
    border-radius: 10px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #a8b0b8;
}

/* ===== تنسيق الحالة partially_received ===== */
.badge-partially {
    background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
    color: #fff;
}

.badge-cancelled {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    color: #fff;
}

.badge-completed {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: #fff;
}
</style>

<div class="container-fluid">
    <div class="card shadow-sm">
        
        
        <div class="card-header-custom d-flex align-items-center justify-content-between">
            <div>
                <?php if((auth()->user()->can('التوريدات') && auth()->user()->can('منظومة')) || (!auth()->user()->can('التوريدات') && !auth()->user()->can('منظومة'))): ?>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                        <a href="<?php echo e(route('purchase_requests.create')); ?>" class="btn btn-new-request">
                            ➕ طلب جديد
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="flex-grow-1 text-center">
                <h4 class="mb-0 text-white">
                    📋 إدارة طلب المواد
                    <small class="d-block d-sm-none" style="font-size: 0.7rem; opacity: 0.7;">
                        <?php echo e($requests->count()); ?> طلب
                    </small>
                </h4>
            </div>

            <div>
                <span class="badge bg-light text-dark d-none d-sm-inline-block">
                    <i class="fas fa-calendar-alt me-1"></i>
                    <?php echo e(\Carbon\Carbon::now()->format('d/m/Y')); ?>

                </span>
            </div>
        </div>

        
        <div class="card-body" id="container">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            
            <div class="row mb-4">
                <div class="col-12">
                    <ul class="nav nav-tabs nav-justified" id="statusTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?php echo e($statusFilter === 'pending' ? 'active' : ''); ?>" 
                               href="<?php echo e(route('purchase_requests.index', ['status' => 'pending', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'warehouse_id' => $warehouseFilter, 'search' => $search])); ?>"
                               role="tab">
                                ⏳ المعلقة
                                <span class="badge bg-warning text-dark"><?php echo e($stats['pending_count']); ?></span>
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?php echo e($statusFilter === 'executing' ? 'active' : ''); ?>" 
                               href="<?php echo e(route('purchase_requests.index', ['status' => 'executing', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'warehouse_id' => $warehouseFilter, 'search' => $search])); ?>"
                               role="tab">
                                🚀 تحت التنفيذ
                                <span class="badge bg-info"><?php echo e($stats['executing_count']); ?></span>
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?php echo e($statusFilter === 'receiving' ? 'active' : ''); ?>" 
                               href="<?php echo e(route('purchase_requests.index', ['status' => 'receiving', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'warehouse_id' => $warehouseFilter, 'search' => $search])); ?>"
                               role="tab">
                                📥 قيد الاستلام
                                <span class="badge bg-primary"><?php echo e($stats['receiving_count']); ?></span>
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?php echo e($statusFilter === 'completed' ? 'active' : ''); ?>" 
                               href="<?php echo e(route('purchase_requests.index', ['status' => 'completed', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'warehouse_id' => $warehouseFilter, 'search' => $search])); ?>"
                               role="tab">
                                ✅ المكتملة
                                <span class="badge bg-success"><?php echo e($stats['completed_count']); ?></span>
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?php echo e($statusFilter === 'all' ? 'active' : ''); ?>" 
                               href="<?php echo e(route('purchase_requests.index', ['status' => 'all', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'warehouse_id' => $warehouseFilter, 'search' => $search])); ?>"
                               role="tab">
                                📋 الكل
                                <span class="badge bg-secondary"><?php echo e($stats['total_count']); ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            
            <div class="row mb-4 filter-section">
                <div class="col-md-12">
                    <form method="GET" action="<?php echo e(route('purchase_requests.index')); ?>" class="row g-2 align-items-end" id="filterForm">
                        <div class="col-md-2">
                            <label class="form-label small text-muted">📅 من</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo e($dateFrom); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">📅 إلى</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo e($dateTo); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">🏢 المخزن</label>
                            <select name="warehouse_id" class="form-select form-select-sm">
                                <option value="">جميع المخازن</option>
                                <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($warehouse->id); ?>" <?php echo e($warehouseFilter == $warehouse->id ? 'selected' : ''); ?>>
                                        <?php echo e($warehouse->name); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-muted">🔍 بحث</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control" value="<?php echo e($search); ?>" 
                                       placeholder="ابحث برقم الطلب، المنتج، الباركود، رقم المراسلة...">
                                <button type="submit" class="btn btn-primary" title="بحث">
                                    🔍
                                </button>
                                <a href="<?php echo e(route('purchase_requests.index', ['status' => $statusFilter])); ?>" 
                                   class="btn btn-secondary" title="إعادة تعيين">
                                    🔄
                                </a>
                            </div>
                        </div>
                        <input type="hidden" name="status" value="<?php echo e($statusFilter); ?>">
                        
                        
                        <div class="col-12 mt-2 text-muted small">
                            <i class="fas fa-list-ul me-1"></i>
                            عدد النتائج: <strong><?php echo e($requests->count()); ?></strong> طلب
                            <?php if($search): ?>
                                <span class="ms-2">🔍 بحث: <strong>"<?php echo e($search); ?>"</strong></span>
                            <?php endif; ?>
                            <?php if($dateFrom || $dateTo): ?>
                                <span class="ms-2">📅 من <?php echo e($dateFrom); ?> إلى <?php echo e($dateTo); ?></span>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <hr>

            
            <?php if($requests->isEmpty()): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h5>لا توجد طلبات مواد</h5>
                    <p>لم يتم العثور على أي طلبات مواد تطابق معايير البحث الحالية.</p>
                    <?php if((auth()->user()->can('التوريدات') && auth()->user()->can('منظومة')) || (!auth()->user()->can('التوريدات') && !auth()->user()->can('منظومة'))): ?>
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                            <a href="<?php echo e(route('purchase_requests.create')); ?>" class="btn btn-success">
                                ➕ إنشاء أول طلب مواد
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover text-center DataTable" id="purchaseRequestsTable">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" width="50">#</th>
                                <th class="text-center" width="140">رقم الطلب</th>
                                <th class="text-center" width="150">المخزن</th>
                                <th class="text-center" width="200">المهندس المسؤول / رقم المراسلة</th>
                                <th class="text-center" width="110">التاريخ</th>
                                <th class="text-center" width="140">الحالة</th>
                                <th class="text-center" width="100">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $request): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="text-muted">
                                    <?php echo e($index + 1); ?>

                                </td>
                                <td>
                                    <strong class="col-request-number"><?php echo e($request->request_number); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <i class="far fa-clock"></i>
                                        <?php echo e(\Carbon\Carbon::parse($request->created_at)->diffForHumans()); ?>

                                    </small>
                                </td>
                                <td>
                                    <div class="col-warehouse-name"><?php echo e($request->warehouse->name); ?></div>
                                    <small class="text-muted">
                                        <i class="fas fa-user"></i> <?php echo e($request->createdBy->name); ?>

                                    </small>
                                </td>
                                <td>
                                    <?php if($request->purchasing_officer): ?>
                                        <div class="col-officer-name">
                                            <i class="fas fa-user-tie"></i> <?php echo e($request->purchasing_officer); ?>

                                        </div>
                                    <?php endif; ?>
                                    <?php if($request->reference_number): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-hashtag"></i> <?php echo e($request->reference_number); ?>

                                        </small>
                                    <?php endif; ?>
                                    <?php if(!$request->purchasing_officer && !$request->reference_number): ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small>
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo e(\Carbon\Carbon::parse($request->request_date)->format('d/m/Y')); ?>

                                    </small>
                                </td>
                                <td>
                                    <?php
                                        $statusConfig = [
                                            'pending' => ['label' => '⏳ قيد المراجعة', 'class' => 'bg-warning text-dark'],
                                            'approved' => ['label' => '✔️ معتمد', 'class' => 'bg-success'],
                                            'executing' => ['label' => '🚀 تحت التنفيذ', 'class' => 'bg-info text-white'],
                                            'receiving' => ['label' => '📥 قيد الاستلام', 'class' => 'bg-primary'],
                                            'partially_received' => ['label' => '⚠️ استلام جزئي', 'class' => 'bg-warning text-dark'],
                                            'fully_received' => ['label' => '✅ مستلم بالكامل', 'class' => 'badge-completed'],
                                            'cancelled' => ['label' => '❌ ملغي', 'class' => 'badge-cancelled'],
                                        ];
                                        $config = $statusConfig[$request->status] ?? ['label' => $request->status, 'class' => 'bg-secondary'];
                                    ?>
                                    <span class="badge <?php echo e($config['class']); ?>" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">
                                        <?php echo e($config['label']); ?>

                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="<?php echo e(route('purchase_requests.show', $request->id)); ?>" 
                                           class="btn btn-outline-primary btn-sm btn-action" 
                                           title="عرض التفاصيل">
                                            👁️
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>

                
                <div class="row mt-3">
                    <div class="col-md-6 text-muted small">
                        <i class="fas fa-info-circle"></i>
                        إجمالي الطلبات: <strong><?php echo e($requests->count()); ?></strong> طلب
                    </div>
                    <div class="col-md-6 text-muted small text-md-end">
                        <i class="fas fa-sync-alt"></i>
                        آخر تحديث: <?php echo e(\Carbon\Carbon::now()->format('H:i:s')); ?>

                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===== تأكيد تغيير الحالة (داخل جدول الطلبات فقط، حتى لا تتعطل روابط السايدبار) =====
    document.querySelectorAll('#purchaseRequestsTable .dropdown-item').forEach(item => {
        item.addEventListener('click', function(e) {
            const form = this.closest('form');
            if (!form || !form.querySelector('input[name="status"]')) {
                return;
            }
            e.preventDefault();
            
            const status = form.querySelector('input[name="status"]').value;
            const isApprove = status === 'approved';
            const isCancel = status === 'cancelled';
            
            let title, text, confirmText, icon;
            
            if (isApprove) {
                title = 'تأكيد بدء التنفيذ';
                text = 'هل أنت متأكد من بدء تنفيذ هذا الطلب؟';
                confirmText = 'نعم، ابدأ التنفيذ!';
                icon = 'question';
            } else if (isCancel) {
                title = 'تأكيد الإلغاء';
                text = 'هل أنت متأكد من إلغاء هذا الطلب؟';
                confirmText = 'نعم، ألغي!';
                icon = 'warning';
            } else {
                title = 'تأكيد تغيير الحالة';
                text = 'هل أنت متأكد من تغيير حالة هذا الطلب؟';
                confirmText = 'نعم، غير الحالة!';
                icon = 'info';
            }
            
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: isApprove ? '#28a745' : (isCancel ? '#dc3545' : '#1a4971'),
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
                cancelButtonText: 'إلغاء',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    // ===== التنقل بين التبويبات عبر لوحة المفاتيح =====
    document.querySelectorAll('.nav-tabs .nav-link').forEach((tab, index) => {
        tab.addEventListener('keydown', function(e) {
            const tabs = Array.from(document.querySelectorAll('.nav-tabs .nav-link'));
            const currentIndex = tabs.indexOf(this);
            let newIndex = currentIndex;
            
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                newIndex = (currentIndex + 1) % tabs.length;
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                newIndex = (currentIndex - 1 + tabs.length) % tabs.length;
            }
            
            if (newIndex !== currentIndex) {
                tabs[newIndex].focus();
                tabs[newIndex].click();
            }
        });
    });

    // ===== تلميحات الأدوات =====
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // ===== تحديث التاريخ في التبويبات تلقائياً =====
    document.querySelectorAll('.nav-tabs .nav-link').forEach(tab => {
        tab.addEventListener('click', function(e) {
            const currentDateFrom = document.querySelector('input[name="date_from"]')?.value || '';
            const currentDateTo = document.querySelector('input[name="date_to"]')?.value || '';
            const currentWarehouse = document.querySelector('select[name="warehouse_id"]')?.value || '';
            const currentSearch = document.querySelector('input[name="search"]')?.value || '';
            
            let url = new URL(this.href);
            if (currentDateFrom) url.searchParams.set('date_from', currentDateFrom);
            if (currentDateTo) url.searchParams.set('date_to', currentDateTo);
            if (currentWarehouse) url.searchParams.set('warehouse_id', currentWarehouse);
            if (currentSearch) url.searchParams.set('search', currentSearch);
            
            this.href = url.toString();
        });
    });
});

// ===== منع إعادة إرسال النموذج =====
if (window.history && window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/purchase_requests/index.blade.php ENDPATH**/ ?>