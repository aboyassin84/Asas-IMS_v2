
<?php $__env->startSection('title', 'استلام البضاعة - أمين المخزن'); ?>
<?php $__env->startSection('content'); ?>
<div class="container-fluid px-0">
    <!-- الهيدر المحسن -->
    <div class="page-header bg-dark border-bottom py-3 mb-3">
        <div class="container-fluid">
            <form method="GET" action="<?php echo e(route('goods-receipts.index')); ?>" id="mainForm">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h1 class="h3 mb-1 fw-bold">
                            <i class="fas fa-truck-loading text-primary me-2"></i>
                            استلام البضاعة
                        </h1>
                        <p class=" mb-0 small">إدارة وتنظيم عمليات استلام أوامر التوريد</p>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <!-- فلتر المخزن بجانب العنوان -->
                        <div class="warehouse-selector">
                            <select name="warehouse_id" class="form-select form-select-sm border-primary" 
                                    onchange="this.form.submit()" style="width: 180px;">
                                <option value="">جميع المخازن</option>
                                <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($warehouse->id); ?>" <?php echo e($warehouseFilter == $warehouse->id ? 'selected' : ''); ?>>
                                        <?php echo e($warehouse->name); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        
                        <!-- إحصائيات صغيرة -->
                        <div class="d-flex gap-2">
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1 small">
                                <i class="fas fa-clock me-1 fa-xs"></i>
                                <?php echo e($stats['pending_orders']); ?> تحت الاستلام
                            </span>
                            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-circle" 
                                   title="تحديث" style="width: 32px; height: 32px; padding: 0;">
                                <i class="fas fa-redo"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- شريط البحث المركزي -->
    <div class="card border-0 shadow-sm mb-4 mx-auto" style="max-width: 800px; border-radius: 12px; overflow: hidden;">
        <div class="card-body p-3">
            <form method="GET" action="<?php echo e(route('goods-receipts.index')); ?>" id="searchForm">
                <!-- إضافة معايير البحث المخفية -->
                <?php if($warehouseFilter): ?>
                    <input type="hidden" name="warehouse_id" value="<?php echo e($warehouseFilter); ?>">
                <?php endif; ?>
                
                <div class="input-group" style="border-radius: 12px; overflow: hidden;">
                    <span class="input-group-text bg-white border-0 d-flex align-items-center justify-content-center" style="width: 50px;">
                        <i class="fas fa-search text-primary fs-5"></i>
                    </span>
                    <input type="text" name="search" class="form-control border-0" 
                           placeholder="ابحث برقم الأمر، اسم المورد، أو اسم الصنف..." 
                           value="<?php echo e($search); ?>"
                           style="font-size: 0.95rem; padding: 0.625rem 1rem;"
                           id="searchInput">
                    <button type="submit" class="btn btn-primary d-flex align-items-center px-4" 
                            style="font-weight: 500; transition: all 0.3s ease;">
                        <i class="fas fa-search me-2"></i> بحث
                    </button>
                </div>
                
                <?php if($search): ?>
                <div class="mt-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2" 
                          style="font-size: 0.875rem; box-shadow: 0 2px 6px rgba(0,0,0,0.05);">
                        <i class="fas fa-search me-1"></i>
                        نتائج البحث عن: "<?php echo e($search); ?>"
                    </span>
                    <a href="<?php echo e(route('goods-receipts.index')); ?><?php echo e($warehouseFilter ? '?warehouse_id='.$warehouseFilter : ''); ?>" 
                       class="btn btn-outline-secondary btn-sm px-3 py-2">
                        <i class="fas fa-times me-1"></i> مسح البحث
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

   

    <!-- جدول الأوامر -->
    <?php if($orders->count() > 0): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">
                        <i class="fas fa-list-check me-2 text-primary"></i>
                        أوامر التوريد الجاهزة للاستلام
                    </h6>
                    <div class="small text-muted">
                        <?php echo e($orders->total()); ?> أمر • صفحة <?php echo e($orders->currentPage()); ?> من <?php echo e($orders->lastPage()); ?>

                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                            <tr>
                                <th class="ps-4" width="50">#</th>
                                <th class="text-center">رقم الأمر / المورد</th>
                                <th width="200" class="text-center">المخزن</th>
                                <th width="140" class="text-center">الأصناف</th>
                                <!--<th width="140" class="text-center">الحالة</th>-->
                                <th width="140" class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $remainingCount = 0;
                                    $totalItems = $order->items->count();
                                    
                                    foreach($order->items as $item) {
                                        $receivedQty = $order->goodsReceipts->sum(function($receipt) use ($item) {
                                            return $receipt->items->where('purchase_order_item_id', $item->id)
                                                ->sum('quantity_received');
                                        });
                                        $remaining = $item->ordered_quantity - $receivedQty;
                                        if ($remaining > 0) $remainingCount++;
                                    }
                                    
                                    $statusColor = match($order->status) {
                                        'approved' => 'warning',
                                        'partially_received' => 'info',
                                        'fully_received' => 'success',
                                        default => 'secondary'
                                    };
                                    $statusText = match($order->status) {
                                        'approved' => 'معتمد',
                                        'partially_received' => 'مستلم جزئياً',
                                        'fully_received' => 'مستلم بالكامل',
                                        default => $order->status
                                    };
                                ?>
                                <tr class="border-bottom">
                                    <td class="ps-4">
                                        <span class="text-muted small">
                                            <?php echo e($loop->iteration + ($orders->currentPage() - 1) * $orders->perPage()); ?>

                                        </span>
                                    </td>
                                    <td>
                                        <div class="order-info">
                                            <h6 class="mb-1 fw-semibold">
                                                <a href="<?php echo e(route('purchase_orders.show', $order->id)); ?>" 
                                                   class="text-decoration-none text-dark hover-primary" 
                                                   target="_blank">
                                                    <?php echo e($order->order_number); ?>

                                                </a>
                                            </h6>
                                            <div class="order-details">
                                                <small class="text-muted d-block">
                                                    <i class="fas fa-user-tie text-success me-1 fa-xs"></i>
                                                    <?php echo e($order->supplier->name); ?>

                                                </small>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar-alt me-1 fa-xs"></i>
                                                    <?php echo e($order->order_date->format('Y-m-d')); ?>

                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="warehouse-badge"><?php echo e($order->warehouse->name); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="items-count" title="المجموع: <?php echo e($totalItems); ?> صنف | المتبقي: <?php echo e($remainingCount); ?> صنف">
                                            <span class="count-badge <?php echo e($remainingCount > 0 ? 'bg-warning-subtle' : 'bg-success-subtle'); ?>">
                                                <?php echo e($remainingCount > 0 ? $remainingCount : $totalItems); ?>

                                            </span>
                                            <small class="text-muted d-block mt-1">
                                                <?php echo e($remainingCount > 0 ? 'متبقي' : 'مكتمل'); ?>

                                            </small>
                                        </div>
                                    </td>
                                    <!--<td class="text-center">-->
                                    <!--    <span class="status-badge status-<?php echo e($statusColor); ?>"><?php echo e($statusText); ?></span>-->
                                    <!--</td>-->
                                    <td class="text-center">
                                        <div class="action-buttons">
                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                                                <?php if($remainingCount > 0): ?>
                                                    <a href="<?php echo e(route('goods-receipts.create', $order->id)); ?>" 
                                                       class="btn btn-sm btn-success px-1" title="بدء الاستلام">
                                                        <i class="fas fa-truck-loading me-1"></i>
                                                        استلام
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-secondary px-3" disabled title="تم الاستلام بالكامل">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        مكتمل
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <a href="<?php echo e(route('purchase_orders.show', $order->id)); ?>" 
                                               class="btn btn-sm btn-outline-secondary mt-1" target="_blank" title="عرض التفاصيل">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- الترقيم -->
                <?php if($orders->hasPages()): ?>
                <div class="card-footer bg-white border-top py-3">
                    <div class="d-flex justify-content-center">
                        <?php echo e($orders->appends(request()->query())->links('vendor.pagination.bootstrap-5')); ?>

                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="empty-state">
                    <div class="empty-icon mb-3">
                        <i class="fas fa-box-open text-muted" style="font-size: 3.5rem;"></i>
                    </div>
                    <h4 class="text-muted mb-2 fw-semibold">
                        <?php if($search || $warehouseFilter): ?>
                            لا توجد نتائج للبحث
                        <?php else: ?>
                            لا توجد أوامر توريد
                        <?php endif; ?>
                    </h4>
                    <p class="text-muted mb-3">
                        <?php if($search || $warehouseFilter): ?>
                            لم يتم العثور على أوامر توريد تطابق معايير البحث
                        <?php else: ?>
                            لا توجد أوامر توريد حالياً
                        <?php endif; ?>
                    </p>
                    <?php if($search || $warehouseFilter): ?>
                    <a href="<?php echo e(route('goods-receipts.index')); ?>" class="btn btn-outline-primary btn-sm px-4">
                        <i class="fas fa-redo me-1"></i>
                        عرض جميع الأوامر
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ملاحظة -->
    <div class="mt-4">
        <div class="alert alert-light border-0 p-3" role="alert">
            <div class="d-flex align-items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-primary"></i>
                </div>
                <div class="flex-grow-1 ms-3">
                    <small class="text-muted">
                        <strong>ملاحظة:</strong> 
                        • اللون البرتقالي للأصناف: هناك أصناف متبقية للاستلام
                        • اللون الأخضر للأصناف: تم الاستلام بالكامل
                        • يمكن استلام الأوامر المعتمدة أو المستلمة جزئياً فقط
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CSS تحسينات -->
<style>
/* الصفحة والهيدر */
.page-header {
    background: black;
    color:white;
    border-bottom: 1px solid rgba(0,0,0,0.08);
    padding: 1rem 1.5rem;
}
/* شريط البحث */
.input-group {
    border-radius: 12px;
    overflow: hidden;

    /* ظل أقوى */
    box-shadow: 
        0 12px 24px rgba(0,0,0,0.45),   /* ظل عميق */
        0 4px 8px rgba(0,0,0,0.25);     /* ظل إضافي */
}

/* تأثير عند التركيز */
.input-group .form-control:focus {
    /* توهج أقوى */
    box-shadow: 
        0 0 0 4px rgba(79,70,229,0.35),  /* توهج بنفسجي أقوى */
        0 0 12px rgba(79,70,229,0.5);     /* توهج خارجي إضافي */
    border-color: #4f46e5 !important;
}



/* الجدول */

.table td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
.table-hover tbody tr:hover { background: linear-gradient(90deg, rgba(79,70,229,0.05), rgba(79,70,229,0.1)); }
.warehouse-badge { background-color: #f1f5f9; color: #4b5563; padding: 0.25rem 0.75rem; border-radius: 6px; font-size: 0.8rem; }

/* عداد الأصناف */
.items-count { display: flex; flex-direction: column; align-items: center; justify-content: center; }
.count-badge { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; border: 2px solid; }
.count-badge.bg-warning-subtle { background-color: #fef3c7; color: #92400e; border-color: #fbbf24; box-shadow: inset 0 0 4px rgba(0,0,0,0.1); }
.count-badge.bg-success-subtle { background-color: #d1fae5; color: #065f46; border-color: #86efac; box-shadow: inset 0 0 4px rgba(0,0,0,0.1); }

/* الحالة */
.status-badge { padding: 0.35rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
.status-warning { background-color: #fef3c7; color: #92400e; border: 1px solid #fbbf24; }
.status-info { background-color: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
.status-success { background-color: #d1fae5; color: #065f46; border: 1px solid #22c55e; }
.status-secondary { background-color: #f3f4f6; color: #6b7280; border: 1px solid #d1d5db; }

/* الأزرار */
.btn-success { background: linear-gradient(90deg, #10b981, #059669); border: none; transition: transform 0.2s, box-shadow 0.2s; }
.btn-success:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.12); }

/* أيقونات فارغة */
.empty-state i { color: #cbd5e1; }

/* روابط hover */
.hover-primary:hover { color: #4f46e5; text-decoration: none; }

/* البطاقة */
.card-body { padding: 1rem 1.5rem !important; }

/* زر تحديث */
.btn-outline-secondary.rounded-circle {
    border-radius: 50% !important;
    display: flex;
    align-items: center;
    justify-content: center;

    background-color: #FFD700 !important; /* اللون الداخلي */
    color: #000 !important;               /* لون الأيقونة أو النص */
    border-color: #ccc !important;        /* لون الإطار */
}

</style>

<script>
$(document).ready(function() {
    // البحث التلقائي بعد تأخير
    let searchTimeout;
    $('#searchInput').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            $('#searchForm').submit();
        }, 500);
    });

    // إرسال النموذج عند الضغط على Enter
    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#searchForm').submit();
        }
    });

    // تحديث رابط مسح البحث للحفاظ على فلتر المخزن
    <?php if($search && $warehouseFilter): ?>
    $('a[href*="goods-receipts.index"]').each(function() {
        if ($(this).text().includes('مسح البحث')) {
            $(this).attr('href', "<?php echo e(route('goods-receipts.index')); ?>?warehouse_id=<?php echo e($warehouseFilter); ?>");
        }
    });
    <?php endif; ?>

    // تأثير hover على الصفوف
    $('.table-hover tbody tr').hover(
        function() {
            $(this).addClass('table-active');
        },
        function() {
            $(this).removeClass('table-active');
        }
    );
    
    // تأثير hover على بطاقات الإحصائيات
    $('.stat-card-mini').hover(
        function() {
            $(this).addClass('hover-lift');
        },
        function() {
            $(this).removeClass('hover-lift');
        }
    );

    // تتبع قيمة البحث لإظهار زر المسح
    $('#searchInput').on('input', function() {
        const searchValue = $(this).val().trim();
        const clearBtn = $('.btn-outline-secondary').filter(function() {
            return $(this).text().includes('مسح البحث');
        });
        
        if (searchValue) {
            clearBtn.show();
        } else {
            clearBtn.hide();
        }
    });
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/goods_receipts/index.blade.php ENDPATH**/ ?>