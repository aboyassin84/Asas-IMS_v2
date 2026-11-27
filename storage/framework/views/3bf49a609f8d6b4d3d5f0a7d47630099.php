
<?php $__env->startSection('title', 'أوامر التوريد'); ?>
<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">📦 أوامر التوريد</h4>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
            <a href="<?php echo e(route('purchase_orders.create')); ?>" class="btn btn-light">
                ➕ إنشاء أمر توريد جديد
            </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <!-- تبويبات الحالة -->
            <ul class="nav nav-tabs mb-4" id="statusTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo e($activeTab == 'all' ? 'active' : ''); ?>"
                            id="all-tab" data-bs-toggle="tab" data-bs-target="#all"
                            type="button" role="tab" onclick="changeTab('all')">
                        📋 الكل
                        <span class="badge bg-primary"><?php echo e($stats['total_count'] ?? 0); ?></span>
                    </button>
                </li>
            
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo e($activeTab == 'pending' ? 'active' : ''); ?>"
                            id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending"
                            type="button" role="tab" onclick="changeTab('pending')">
                        ⏳ تحت التسليم
                        <span class="badge bg-warning text-dark"><?php echo e($stats['pending_count'] ?? 0); ?></span>
                    </button>
                </li>
            
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo e($activeTab == 'completed' ? 'active' : ''); ?>"
                            id="completed-tab" data-bs-toggle="tab" data-bs-target="#completed"
                            type="button" role="tab" onclick="changeTab('completed')">
                        ✅ تم التسليم
                        <span class="badge bg-success"><?php echo e($stats['completed_count'] ?? 0); ?></span>
                    </button>
                </li>
            </ul>

            <!-- فلترة -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <label><b>من تاريخ:</b></label>
                    <input type="date" id="dateFrom" class="form-control" value="<?php echo e($dateFrom); ?>">
                </div>
                <div class="col-md-3">
                    <label><b>إلى تاريخ:</b></label>
                    <input type="date" id="dateTo" class="form-control" value="<?php echo e($dateTo); ?>">
                </div>
                <div class="col-md-3">
                    <label><b>المخزن:</b></label>
                    <select id="warehouseFilter" class="form-control">
                        <option value="">جميع المخازن</option>
                        <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($warehouse->id); ?>" <?php echo e($warehouseFilter == $warehouse->id ? 'selected' : ''); ?>>
                                <?php echo e($warehouse->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label><b>بحث:</b></label>
                    <input type="text" id="searchInput" class="form-control" placeholder="ابحث برقم الأمر، المورد..." value="<?php echo e($search); ?>">
                </div>
            </div>

            <!-- أزرار الفلترة -->
            <div class="row mb-3">
                <div class="col-md-12 text-center">
                    <button id="applyFilters" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>🔍 تطبيق البحث
                    </button>
                    <a href="<?php echo e(route('purchase_orders.index')); ?>" class="btn btn-secondary">
                        <i class="fas fa-redo me-2"></i>🔄 إعادة تعيين
                    </a>
                </div>
            </div>

            <!-- جدول أوامر التوريد -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" width="20">#</th>
                            <th class="text-center">الأمر / العرض</th>
                            <th class="text-center">المخزن</th>
                            <th class="text-center">المورد</th>
                            <th class="text-center">التاريخ</th>
                            <th class="text-center">المبلغ</th>
                            <th class="text-center">الحالة</th>
                            <th class="text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="text-muted"><?php echo e($loop->iteration); ?></td>
                            <td>
                                <div class="d-flex flex-column">
                                    <strong class="mb-1"><?php echo e($order->order_number); ?></strong>
                                    <?php if($order->quotation): ?>
                                    <small class="text-muted">
                                        عرض: <?php echo e($order->quotation->quotation_number); ?>

                                    </small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo e($order->warehouse->name); ?></td>
                            <td><?php echo e($order->supplier->name); ?></td>
                            <td><?php echo e($order->order_date->format('Y-m-d')); ?>

                            <br>
                             <span class="badge bg-secondary" style="font-size: 0.75rem; padding: 5px 10px;">
     <?php echo e($order->items->unique('product_id')->count()); ?> صنف

    </span>
    
                            </td>
                            
                            <td>
                                <span class="badge bg-success"><?php echo e(number_format($order->final_amount, 2)); ?> </span>
                            </td>
                            <td>
                                <?php if($order->status == 'fully_received'): ?>
                                    <span class="badge bg-success">✅ تم الاستلام</span>
                                    <br>
                                    <?php
                                        // جلب أحدث إذن استلام (تم تحميله مسبقاً في الـ Controller)
                                        $lastReceipt = $order->goodsReceipts->first();
                                    ?>
                                    <?php if($lastReceipt): ?>
                                        <small class="text-muted" style="font-size: 11px;">
                                                <?php echo e($lastReceipt->receipt_number); ?>

                                        </small>
                                    <?php endif; ?>

                                <?php elseif($order->status == 'partially_received'): ?>
                                    <span class="badge bg-info text-dark">🔄 تم الاستلام جزئيًا</span>
                                    <br>
                                    <?php
                                        $lastReceipt = $order->goodsReceipts->first();
                                    ?>
                                    <?php if($lastReceipt): ?>
                                        <small class="text-muted" style="font-size: 11px;">
                                                <?php echo e($lastReceipt->receipt_number); ?>

                                        </small>
                                    <?php endif; ?>

                                <?php elseif($order->status == 'pending' || $order->status == 'approved'): ?>
                                    <span class="badge bg-warning text-dark">⏳ تحت التسليم</span>

                                <?php elseif($order->status == 'cancelled'): ?>
                                    <span class="badge bg-danger">❌ ملغي</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a href="<?php echo e(route('purchase_orders.show', $order->id)); ?>" 
                                   class="btn btn-sm btn-info" title="عرض التفاصيل">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?php echo e(route('purchase_orders.print', $order->id)); ?>" 
                                   class="btn btn-sm btn-primary" title="طباعة">
                                    <i class="fas fa-print"></i>
                                </a>
                                <?php if(in_array($order->status, ['pending','fully_received', 'partially_received'])): ?>
                                <a href="<?php echo e(route('purchase_orders.track_receipt', $order->id)); ?>" 
                                   class="btn btn-sm btn-warning" title="متابعة الاستلام">
                                    <i class="fas fa-clipboard-check"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>

          
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
$(document).ready(function() {
    // تطبيق الفلترة
    $('#applyFilters').on('click', function() {
        applyFilters();
    });

    // البحث عند الضغط على Enter
    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) {
            applyFilters();
        }
    });
});

// تغيير التبويب
function changeTab(tab) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.location.href = url.toString();
}

// تطبيق الفلترة
function applyFilters() {
    const dateFrom = $('#dateFrom').val();
    const dateTo = $('#dateTo').val();
    const warehouse = $('#warehouseFilter').val();
    const search = $('#searchInput').val();
    const activeTab = '<?php echo e($activeTab); ?>';

    let url = '<?php echo e(route("purchase_orders.index")); ?>?tab=' + activeTab;
    
    if (dateFrom) url += `&date_from=${dateFrom}`;
    if (dateTo) url += `&date_to=${dateTo}`;
    if (warehouse) url += `&warehouse_id=${warehouse}`;
    if (search) url += `&search=${search}`;

    window.location.href = url;
}
</script>

<style>
.nav-tabs .nav-link {
    font-weight: bold;
    padding: 10px 20px;
    margin-right: 5px;
    border-radius: 5px 5px 0 0;
}
.table-responsive table td,
.table-responsive table th {
    text-align: center !important;
    vertical-align: middle !important;
}
.nav-tabs .nav-link.active {
    background-color: #fff;
    border-color: #dee2e6 #dee2e6 #fff;
    font-weight: bold;
}

.nav-tabs .nav-link:not(.active) {
    background-color: #f8f9fa;
    color: #495057;
}

.nav-tabs .nav-link:hover {
    background-color: #e9ecef;
}

.card {
    border-width: 2px;
}

.card-body h5 {
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.card-body h3 {
    font-size: 1.8rem;
    font-weight: bold;
    margin-bottom: 0;
}

.table th {
    background-color: #343a40;
    color: white;
    font-weight: bold;
    text-align: center;
}

.badge {
    font-size: 0.75rem;
    padding: 0.35em 0.6em;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    margin: 0 2px;
}
.table-responsive table {
    font-size: 0.9rem;
}

.table-responsive th {
    font-size: 0.9rem;
}

.table-responsive td {
    font-size: 0.9rem;
}

.table-responsive .badge {
    font-size: 0.9rem;
    padding: 3px 6px;
}

.table-responsive .btn-sm {
    font-size: 0.9rem;
    padding: 2px 6px;
}

/* ✅ تنسيق رقم إذن الاستلام */
.table-responsive td .text-muted a {
    color: #0d6efd;
    text-decoration: none;
}

.table-responsive td .text-muted a:hover {
    text-decoration: underline;
    color: #0a58ca;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/purchase_orders/index.blade.php ENDPATH**/ ?>