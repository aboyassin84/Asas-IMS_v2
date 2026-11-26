

<?php $__env->startSection('title', 'تقرير الاستلامات حسب المخزن'); ?>

<?php $__env->startSection('content'); ?>
<style>
    /* ===== تنسيقات صفحة العرض العادية ===== */
    .report-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    }
    .report-card .card-header {
        border-radius: 12px 12px 0 0;
        padding: 15px 20px;
    }
    .stats-card {
        border-radius: 10px;
        padding: 15px;
        text-align: center;
        color: white;
        transition: transform 0.2s;
    }
    .stats-card:hover {
        transform: translateY(-3px);
    }
    .stats-card .number {
        font-size: 28px;
        font-weight: bold;
    }
    .stats-card .label {
        font-size: 13px;
        opacity: 0.9;
    }
    .table-responsive {
        border-radius: 8px;
        overflow: hidden;
    }
    .table thead th {
        background: #1a3c6e;
        color: white;
        border: none;
        padding: 10px 12px;
        font-size: 13px;
    }
    .table tbody td {
        padding: 8px 12px;
        vertical-align: middle;
        font-size: 13px;
    }
    .table tbody tr:hover {
        background-color: #f8f9fa;
    }
    .table tfoot {
        background: #f8f9fa;
        font-weight: bold;
    }
    .filter-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
        border: 1px solid #e9ecef;
    }
    .filter-label {
        font-weight: 600;
        font-size: 14px;
        color: #333;
        margin-bottom: 5px;
        display: block;
    }
    .btn-filter {
        padding: 8px 30px;
        font-weight: 600;
    }
    .badge-filter {
        font-size: 12px;
        padding: 5px 12px;
    }

    /* ===== قسم الطباعة المُصلح ===== */
    @media print {
        /* إخفاء كل شيء */
        body * {
            visibility: hidden !important;
        }
        
        /* إظهار عناصر الطباعة */
        .print-content, .print-content * {
            visibility: visible !important;
        }
        
        /* ✅ إجبار المتصفح على طباعة الألوان */
        .print-content * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        
        /* ✅ إصلاح مشكلة position: absolute */
        .print-content {
            display: block !important;
            position: static !important;
            width: 100% !important;
            padding: 6px 8px !important;
            background: white !important;
            box-sizing: border-box !important;
            margin: 0 !important;
        }
        
        .print-content table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 10px !important;
            page-break-inside: auto !important;
        }
        
        .print-content table thead {
            display: table-header-group !important;
        }
        
        /* ✅ إصلاح لون رأس الجدول */
        .print-content table thead tr {
            background-color: #1a3c6e !important;
            color: white !important;
            display: table-row !important;
            page-break-inside: avoid !important;
        }
        
        .print-content table thead th {
            background-color: #1a3c6e !important;
            color: white !important;
            display: table-cell !important;
            padding: 4px 5px !important;
            border: 1px solid #1a3c6e !important;
            text-align: center !important;
            font-weight: bold !important;
        }
        
        .print-content table tbody {
            display: table-row-group !important;
        }
        
        .print-content table tbody tr {
            display: table-row !important;
            page-break-inside: avoid !important;
        }
        
        /* ✅ صفوف بديلة ملونة */
        .print-content table tbody tr:nth-child(even) {
            background-color: #f2f6fb !important;
        }
        
        .print-content table tbody tr:hover {
            background-color: transparent !important;
        }
        
        .print-content table th,
        .print-content table td {
            display: table-cell !important;
            padding: 4px 5px !important;
            border: 1px solid #dee2e6 !important;
        }
        
        /* ✅ تذييل الجدول بخلفية ملونة */
        .print-content table tfoot {
            display: table-footer-group !important;
        }
        
        .print-content table tfoot tr {
            background-color: #e9ecef !important;
            font-weight: bold !important;
            display: table-row !important;
        }
        
        .print-content table tfoot td {
            background-color: #e9ecef !important;
            padding: 4px 5px !important;
            border: 1px solid #dee2e6 !important;
            text-align: center !important;
        }
        
        .no-print {
            display: none !important;
        }
        
        /* ✅ رأس التقرير */
        .print-header {
            display: flex !important;
            padding-bottom: 6px !important;
            margin-bottom: 8px !important;
            border-bottom: 2px double #1a3c6e !important;
        }
        
        .print-header .logo-box {
            width: 50px !important;
            height: 50px !important;
            border: 2px solid #c9a84c !important;
            border-radius: 6px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            overflow: hidden !important;
            background: white !important;
        }
        
        .print-header .logo-img {
            width: 50px !important;
            height: 50px !important;
            object-fit: contain !important;
        }
        
        .print-header .company-name {
            font-size: 17px !important;
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        
        .print-header .company-sub {
            font-size: 10px !important;
            color: #666 !important;
        }
        
        .print-header .report-title {
            font-size: 14px !important;
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        
        .print-header .report-date {
            font-size: 9px !important;
            color: #888 !important;
        }
        
        /* ✅ صناديق الإحصائيات ملونة */
        .print-stats {
            display: flex !important;
            gap: 5px !important;
            margin-bottom: 8px !important;
        }
        
        .print-stats .stat-box {
            padding: 5px 8px !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 4px !important;
            text-align: center !important;
            flex: 1 !important;
        }
        
        .print-stats .stat-box:nth-child(1) {
            background-color: #d6d8ff !important;
            border-color: #667eea !important;
        }
        
        .print-stats .stat-box:nth-child(2) {
            background-color: #d4edda !important;
            border-color: #28a745 !important;
        }
        
        .print-stats .stat-box:nth-child(3) {
            background-color: #ffd6e0 !important;
            border-color: #f5576c !important;
        }
        
        .print-stats .stat-box:nth-child(4) {
            background-color: #d1ecf1 !important;
            border-color: #4facfe !important;
        }
        
        .print-stats .stat-number {
            font-size: 15px !important;
            font-weight: bold !important;
            color: #1a3c6e !important;
        }
        
        .print-stats .stat-label {
            font-size: 8px !important;
            color: #555 !important;
        }
        
        /* ✅ معايير الفلترة بخلفية مميزة */
        .print-filters {
            padding: 4px 10px !important;
            margin-bottom: 8px !important;
            font-size: 9px !important;
            background-color: #e3f2fd !important;
            border: 1px solid #90caf9 !important;
            border-radius: 3px !important;
        }
        
        .print-filters strong {
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        
        .print-filters span {
            margin-left: 12px !important;
            color: #333 !important;
        }
        
        /* ✅ التذييل */
        .print-footer {
            padding-top: 5px !important;
            margin-top: 8px !important;
            font-size: 8px !important;
            color: #666 !important;
            border-top: 2px solid #1a3c6e !important;
            text-align: center !important;
        }
        
        @page {
            size: A4;
            margin: 5mm 5mm 5mm 5mm !important;
        }
    }
    
    /* إخفاء محتوى الطباعة في العرض العادي */
    .print-content {
        display: none;
    }

    /* تحسينات للشاشات الصغيرة */
    @media (max-width: 768px) {
        .stats-card .number {
            font-size: 20px;
        }
        .filter-section {
            padding: 15px;
        }
        .table thead th,
        .table tbody td {
            font-size: 11px;
            padding: 5px 8px;
        }
        .btn-filter {
            padding: 6px 15px;
            font-size: 13px;
            width: 100%;
        }
        .d-flex.gap-2 {
            flex-direction: column;
        }
        .d-flex.gap-2 .btn {
            width: 100%;
            margin-bottom: 5px;
        }
    }
</style>

<div class="container-fluid">
    <!-- ===== صفحة العرض العادية ===== -->
    <div class="card report-card no-print">
        <div class="card-header bg-primary text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    تقرير الاستلامات حسب المخزن
                </h5>
                <?php if($receipts->count() > 0): ?>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-file-alt me-1"></i>
                        عدد السجلات: <?php echo e($receipts->count()); ?>

                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <!-- ===== نموذج الفلترة ===== -->
            <div class="filter-section">
                <form method="GET" action="<?php echo e(route('goods_receipts.reports.by-warehouse')); ?>" class="row g-3">
                    <div class="col-md-3">
                        <label class="filter-label">
                            <i class="fas fa-warehouse text-warning me-1"></i> المخزن
                        </label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">جميع المخازن</option>
                            <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>" <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                    <?php echo e($warehouse->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> من تاريخ
                        </label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?php echo e(request('date_from', $dateFrom ?? now()->subMonth()->startOfMonth()->format('Y-m-d'))); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> إلى تاريخ
                        </label>
                        <input type="date" name="date_to" class="form-control" 
                               value="<?php echo e(request('date_to', $dateTo ?? now()->format('Y-m-d'))); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-filter">
                            <i class="fas fa-search me-1"></i> عرض التقرير
                        </button>
                        <?php if($receipts->count() > 0): ?>
                            <button onclick="window.print()" class="btn btn-success btn-filter">
                                <i class="fas fa-print me-1"></i> طباعة
                            </button>
                        <?php endif; ?>
                        <button type="reset" class="btn btn-secondary btn-filter" onclick="window.location.href='<?php echo e(route('goods_receipts.reports.by-warehouse')); ?>'">
                            <i class="fas fa-undo me-1"></i> إعادة
                        </button>
                    </div>
                </form>
                
                <!-- عرض الفلاتر المطبقة -->
                <?php if(request('warehouse_id') || request('date_from') || request('date_to')): ?>
                    <div class="mt-3 pt-2 border-top">
                        <small class="text-muted">
                            <i class="fas fa-filter me-1"></i> الفلاتر المطبقة:
                            <?php if(request('warehouse_id')): ?>
                                <?php
                                    $selectedWarehouse = \App\Models\Warehouse::find(request('warehouse_id'));
                                ?>
                                <span class="badge bg-warning text-dark badge-filter">
                                    <i class="fas fa-warehouse me-1"></i> <?php echo e($selectedWarehouse ? $selectedWarehouse->name : 'غير محدد'); ?>

                                </span>
                            <?php endif; ?>
                            <?php if(request('date_from')): ?>
                                <span class="badge bg-info text-dark badge-filter">
                                    <i class="fas fa-calendar-alt me-1"></i> من <?php echo e(request('date_from')); ?>

                                </span>
                            <?php endif; ?>
                            <?php if(request('date_to')): ?>
                                <span class="badge bg-info text-dark badge-filter">
                                    <i class="fas fa-calendar-alt me-1"></i> إلى <?php echo e(request('date_to')); ?>

                                </span>
                            <?php endif; ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ===== الإحصائيات ===== -->
            <?php if($receipts->count() > 0): ?>
            <div class="row mb-4 g-3">
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_receipts'])); ?></div>
                        <div class="label"><i class="fas fa-file-invoice me-1"></i> إجمالي الاستلامات</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_items'], 2)); ?></div>
                        <div class="label"><i class="fas fa-weight-hanging me-1"></i> إجمالي الكميات</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_amount'], 2)); ?></div>
                        <div class="label"><i class="fas fa-money-bill-wave me-1"></i> إجمالي المبالغ</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <div class="number"><?php echo e(number_format($stats['net_amount'], 2)); ?></div>
                        <div class="label"><i class="fas fa-coins me-1"></i> صافي المبالغ</div>
                    </div>
                </div>
            </div>

            <!-- ===== جدول النتائج ===== -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover DataTable">
                    <thead>
                        <tr>
                            <th style="width:4%">#</th>
                            <th style="width:16%">رقم الاستلام</th>
                            <th style="width:10%">التاريخ</th>
                            <th style="width:16%">المورد</th>
                            <th style="width:13%">المخزن</th>
                            <th style="width:10%">عدد الأصناف</th>
                            <th style="width:12%">الكمية</th>
                            <th style="width:10%">القيمة</th>
                            <th style="width:9%">صافي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $receipts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $receipt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="text-center"><?php echo e($loop->iteration); ?></td>
                            <td class="text-center"><strong><?php echo e($receipt->receipt_number); ?></strong></td>
                            <td class="text-center"><?php echo e($receipt->receipt_date->format('Y-m-d')); ?></td>
                            <td><?php echo e($receipt->supplier->name ?? 'غير محدد'); ?></td>
                            <td><?php echo e($receipt->warehouse->name ?? 'غير محدد'); ?></td>
                            <td class="text-center"><?php echo e($receipt->items->count()); ?></td>
                            <td class="text-center"><?php echo e(number_format($receipt->items->sum('quantity_received'), 2)); ?></td>
                            <td class="text-center"><?php echo e(number_format($receipt->total_amount_lyd, 2)); ?></td>
                            <td class="text-center"><?php echo e(number_format($receipt->net_amount_lyd, 2)); ?></td>
                        </tr>
                       
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                   
                </table>
            </div>
            
            <!-- معلومات إضافية -->
            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="small text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        تم عرض <?php echo e($receipts->count()); ?> استلام 
                        <?php if(request('warehouse_id')): ?>
                            في المخزن المحدد
                        <?php else: ?>
                            في جميع المخازن
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="small text-muted">
                        <i class="fas fa-clock me-1"></i>
                        آخر تحديث: <?php echo e(now()->format('Y-m-d H:i:s')); ?>

                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <!-- ===== حالة عدم وجود بيانات ===== -->
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3 d-block"></i>
                <h5 class="text-muted">لا توجد بيانات في الفترة المحددة</h5>
                <p class="text-muted small">جرب تغيير معايير البحث أو التاريخ</p>
                <div class="mt-3">
                    <a href="<?php echo e(route('goods_receipts.reports.by-warehouse')); ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-undo me-1"></i> إعادة تعيين الفلاتر
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- ===== قسم الطباعة ===== -->
<!-- ============================================================ -->
<div class="print-content">
    <!-- رأس التقرير -->
    <div class="print-header">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div class="logo-box">
                <img src="<?php echo e(asset('img/color_full_logo.jpg')); ?>" class="logo-img" alt="">
            </div>
            <div>
                <div class="company-name">شركة القمم العالية القابضة</div>
                <div class="company-sub">للمقاولات والاستثمار العقاري - بنغازي - ليبيا</div>
            </div>
        </div>
        <div style="text-align: left;">
            <div class="report-title">تقرير الاستلامات حسب المخزن</div>
            <div class="report-date">تاريخ الطباعة: <?php echo e(now()->format('Y-m-d H:i')); ?></div>
        </div>
    </div>

    <!-- معايير التقرير -->
    <div class="print-filters">
        <span><strong>المخزن:</strong> 
            <?php
                $warehouseName = 'جميع المخازن';
                if(request('warehouse_id')) {
                    $wh = \App\Models\Warehouse::find(request('warehouse_id'));
                    $warehouseName = $wh ? $wh->name : 'غير محدد';
                }
            ?>
            <?php echo e($warehouseName); ?>

        </span>
        <span><strong>من تاريخ:</strong> <?php echo e(request('date_from', $dateFrom ?? now()->subMonth()->startOfMonth()->format('Y-m-d'))); ?></span>
        <span><strong>إلى تاريخ:</strong> <?php echo e(request('date_to', $dateTo ?? now()->format('Y-m-d'))); ?></span>
    </div>

    <!-- إحصائيات التقرير -->
    <div class="print-stats">
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_receipts'] ?? 0)); ?></div>
            <div class="stat-label">إجمالي الاستلامات</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_items'] ?? 0, 2)); ?></div>
            <div class="stat-label">إجمالي الكميات</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_amount'] ?? 0, 2)); ?></div>
            <div class="stat-label">إجمالي المبالغ</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['net_amount'] ?? 0, 2)); ?></div>
            <div class="stat-label">صافي المبالغ</div>
        </div>
    </div>

    <!-- جدول التقرير -->
    <table>
        <thead >
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:16%;">رقم الاستلام</th>
                <th style="width:10%;">التاريخ</th>
                <th style="width:16%;">المورد</th>
                <th style="width:13%;">المخزن</th>
                <th style="width:10%;">عدد الأصناف</th>
                <th style="width:12%;">الكمية</th>
                <th style="width:10%;">القيمة</th>
                <th style="width:9%;">صافي</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $receipts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $receipt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <td style="text-align: center;"><?php echo e($loop->iteration); ?></td>
                <td style="text-align: center; font-weight: bold;"><?php echo e($receipt->receipt_number); ?></td>
                <td style="text-align: center;"><?php echo e($receipt->receipt_date->format('Y-m-d')); ?></td>
                <td style="text-align: center;"><?php echo e($receipt->supplier->name ?? 'غير محدد'); ?></td>
                <td style="text-align: center;"><?php echo e($receipt->warehouse->name ?? 'غير محدد'); ?></td>
                <td style="text-align: center;"><?php echo e($receipt->items->count()); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($receipt->items->sum('quantity_received'), 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($receipt->total_amount_lyd, 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($receipt->net_amount_lyd, 2)); ?></td>
            </tr>
           
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
        
        
    </table>

    <!-- تذييل التقرير -->
    <div class="print-footer">
        تم إنشاء هذا التقرير بواسطة نظام إدارة المخازن - شركة القمم العالية القابضة
    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/goods_receipts/report_by_project.blade.php ENDPATH**/ ?>