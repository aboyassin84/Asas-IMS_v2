

<?php $__env->startSection('title', 'تقرير الاستلامات حسب الصنف'); ?>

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
    .filter-label {
        font-weight: 600;
        font-size: 14px;
        color: #333;
        margin-bottom: 5px;
        display: block;
    }
    .select2-container .select2-selection--single {
        height: 38px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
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
            font-size: 9px !important;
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
            padding: 3px 4px !important;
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
            padding: 3px 4px !important;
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
            padding: 3px 4px !important;
            border: 1px solid #dee2e6 !important;
            text-align: center !important;
        }
        
        .no-print {
            display: none !important;
        }
        
        /* ✅ رأس التقرير */
        .print-header {
            display: flex !important;
            padding-bottom: 5px !important;
            margin-bottom: 8px !important;
            border-bottom: 2px double #1a3c6e !important;
        }
        
        .print-header .logo-box {
            width: 40px !important;
            height: 40px !important;
            border: 2px solid #c9a84c !important;
            border-radius: 6px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            overflow: hidden !important;
            background: white !important;
        }
        
        .print-header .logo-img {
            width: 40px !important;
            height: 40px !important;
            object-fit: contain !important;
        }
        
        .print-header .company-name {
            font-size: 15px !important;
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        
        .print-header .company-sub {
            font-size: 9px !important;
            color: #666 !important;
        }
        
        .print-header .report-title {
            font-size: 12px !important;
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        
        .print-header .report-date {
            font-size: 8px !important;
            color: #888 !important;
        }
        
        /* ✅ صناديق الإحصائيات ملونة */
        .print-stats {
            display: flex !important;
            gap: 4px !important;
            margin-bottom: 8px !important;
        }
        
        .print-stats .stat-box {
            padding: 4px 6px !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 3px !important;
            text-align: center !important;
            flex: 1 !important;
        }
        
        .print-stats .stat-box:nth-child(1) {
            background-color: #d4edda !important;
            border-color: #28a745 !important;
        }
        
        .print-stats .stat-box:nth-child(2) {
            background-color: #d6d8ff !important;
            border-color: #667eea !important;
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
            font-size: 12px !important;
            font-weight: bold !important;
            color: #1a3c6e !important;
        }
        
        .print-stats .stat-label {
            font-size: 7px !important;
            color: #555 !important;
        }
        
        /* ✅ معايير الفلترة بخلفية مميزة */
        .print-filters {
            padding: 4px 8px !important;
            margin-bottom: 8px !important;
            font-size: 8px !important;
            background-color: #e3f2fd !important;
            border: 1px solid #90caf9 !important;
            border-radius: 3px !important;
        }
        
        .print-filters strong {
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        
        .print-filters span {
            margin-left: 10px !important;
            color: #333 !important;
        }
        
        /* ✅ التذييل */
        .print-footer {
            padding-top: 4px !important;
            margin-top: 8px !important;
            font-size: 7px !important;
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

    /* تنسيقات إضافية للعرض الجيد */
    .filter-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
        border: 1px solid #e9ecef;
    }
    .btn-filter {
        padding: 8px 30px;
        font-weight: 600;
    }
    .badge-filter {
        font-size: 12px;
        padding: 5px 12px;
    }
</style>

<div class="container-fluid">
    <!-- ===== صفحة العرض العادية ===== -->
    <div class="card report-card no-print">
        <div class="card-header bg-success text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-boxes me-2"></i>
                    تقرير الاستلامات حسب الصنف
                </h5>
                <?php if($groupedItems && count($groupedItems) > 0): ?>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-file-alt me-1"></i>
                        عدد السجلات: <?php echo e(count($groupedItems)); ?>

                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <!-- ===== نموذج الفلترة ===== -->
            <div class="filter-section">
                <form method="GET" action="<?php echo e(route('goods_receipts.reports.by-product')); ?>" class="row g-3">
                    <div class="col-md-3">
                        <label class="filter-label">
                            <i class="fas fa-box text-success me-1"></i> الصنف
                        </label>
                        <select name="product_id" class="form-select select2">
                            <option value="">جميع الأصناف</option>
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $barcodeDisplay = 'بدون باركود';
                                    if (!empty($product->barcodes)) {
                                        $barcodeDisplay = is_array($product->barcodes) ? implode(', ', $product->barcodes) : $product->barcodes;
                                    }
                                ?>
                                <option value="<?php echo e($product->id); ?>" <?php echo e(request('product_id') == $product->id ? 'selected' : ''); ?>>
                                    <?php echo e($product->name); ?> 
                                    <?php if($barcodeDisplay != 'بدون باركود'): ?>
                                        (<?php echo e($barcodeDisplay); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    
                    <!-- ===== فلتر المخزن ===== -->
                    <div class="col-md-2">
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
                    
                    <div class="col-md-2">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> من تاريخ
                        </label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?php echo e(request('date_from', $dateFrom ?? now()->subMonth()->startOfMonth()->format('Y-m-d'))); ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> إلى تاريخ
                        </label>
                        <input type="date" name="date_to" class="form-control" 
                               value="<?php echo e(request('date_to', $dateTo ?? now()->format('Y-m-d'))); ?>">
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-success btn-filter">
                            <i class="fas fa-search me-1"></i> عرض التقرير
                        </button>
                        <?php if($groupedItems && count($groupedItems) > 0): ?>
                            <button onclick="window.print()" class="btn btn-primary btn-filter">
                                <i class="fas fa-print me-1"></i> طباعة
                            </button>
                        <?php endif; ?>
                        <button type="reset" class="btn btn-secondary btn-filter" onclick="window.location.href='<?php echo e(route('goods_receipts.reports.by-product')); ?>'">
                            <i class="fas fa-undo me-1"></i> إعادة
                        </button>
                    </div>
                </form>
                
                <!-- عرض الفلاتر المطبقة -->
                <?php if(request('product_id') || request('warehouse_id') || request('date_from') || request('date_to')): ?>
                    <div class="mt-3 pt-2 border-top">
                        <small class="text-muted">
                            <i class="fas fa-filter me-1"></i> الفلاتر المطبقة:
                            <?php if(request('product_id')): ?>
                                <?php
                                    $selectedProduct = \App\Models\Product::find(request('product_id'));
                                ?>
                                <span class="badge bg-success badge-filter">
                                    <i class="fas fa-box me-1"></i> <?php echo e($selectedProduct ? $selectedProduct->name : 'غير محدد'); ?>

                                </span>
                            <?php endif; ?>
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
            <?php if($groupedItems && count($groupedItems) > 0): ?>
            <div class="row mb-4 g-3">
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_products'])); ?></div>
                        <div class="label"><i class="fas fa-boxes me-1"></i> عدد الأصناف</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_quantity'], 2)); ?></div>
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
                        <div class="number"><?php echo e(number_format($stats['total_receipts'])); ?></div>
                        <div class="label"><i class="fas fa-file-invoice me-1"></i> عدد الاستلامات</div>
                    </div>
                </div>
            </div>

            <!-- ===== جدول النتائج ===== -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover DataTable" id="reportTable">
                    <thead>
                        <tr>
                            <th style="width:5%">#</th>
                            <th style="width:28%">الصنف</th>
                            <th style="width:10%">الوحدة</th>
                            <th style="width:13%">سعر التكلفة</th>
                            <th style="width:13%">إجمالي الكمية</th>
                            <th style="width:16%">إجمالي المبلغ</th>
                            <th style="width:15%">عدد الاستلامات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $groupedItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="text-center"><?php echo e($loop->iteration); ?></td>
                            <td>
                                <strong><?php echo e($item['product']->name); ?></strong>
                                <?php if(!empty($item['product']->barcodes)): ?>
                                    <?php
                                        $barcodeValue = $item['product']->barcodes;
                                        $barcodeDisplay = is_array($barcodeValue) ? implode(', ', $barcodeValue) : $barcodeValue;
                                    ?>
                                    <br><small class="text-muted"><i class="fas fa-barcode me-1"></i> <?php echo e($barcodeDisplay); ?></small>
                                <?php endif; ?>
                                <?php if($item['product']->sku): ?>
                                    <br><small class="text-muted"><i class="fas fa-tag me-1"></i> <?php echo e($item['product']->sku); ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?php echo e($item['product']->unit ?? 'قطعة'); ?></td>
                            <td class="text-center">
                                <?php
                                    $avgPrice = $item['total_quantity'] > 0 ? $item['total_amount'] / $item['total_quantity'] : 0;
                                ?>
                                <?php echo e(number_format($avgPrice, 2)); ?>

                            </td>
                            <td class="text-center"><?php echo e(number_format($item['total_quantity'], 2)); ?></td>
                            <td class="text-center"><?php echo e(number_format($item['total_amount'], 2)); ?></td>
                            <td class="text-center"><?php echo e(number_format($item['receipts_count'])); ?></td>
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
                        تم عرض <?php echo e(count($groupedItems)); ?> صنف 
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
                    <a href="<?php echo e(route('goods_receipts.reports.by-product')); ?>" class="btn btn-outline-success btn-sm">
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
        <div style="display: flex; align-items: center; gap: 8px;">
            <div class="logo-box">
                <img src="<?php echo e(asset('img/color_full_logo.jpg')); ?>" class="logo-img" alt="">
            </div>
            <div>
                <div class="company-name">شركة القمم العالية القابضة</div>
                <div class="company-sub">للمقاولات والاستثمار العقاري - بنغازي - ليبيا</div>
            </div>
        </div>
        <div style="text-align: left;">
            <div class="report-title">تقرير الاستلامات حسب الصنف</div>
            <div class="report-date">تاريخ الطباعة: <?php echo e(now()->format('Y-m-d H:i')); ?></div>
        </div>
    </div>

    <!-- معايير التقرير -->
    <div class="print-filters">
        <span><strong>الصنف:</strong> 
            <?php
                $productName = 'جميع الأصناف';
                if(request('product_id')) {
                    $prod = \App\Models\Product::find(request('product_id'));
                    $productName = $prod ? $prod->name : 'غير محدد';
                }
            ?>
            <?php echo e($productName); ?>

        </span>
        
        <!-- ===== فلتر المخزن في الطباعة ===== -->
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
            <div class="stat-number"><?php echo e(number_format($stats['total_products'] ?? 0)); ?></div>
            <div class="stat-label">عدد الأصناف</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_quantity'] ?? 0, 2)); ?></div>
            <div class="stat-label">إجمالي الكميات</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_amount'] ?? 0, 2)); ?></div>
            <div class="stat-label">إجمالي المبالغ</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_receipts'] ?? 0)); ?></div>
            <div class="stat-label">عدد الاستلامات</div>
        </div>
    </div>

    <!-- جدول التقرير -->
    <table>
        <thead>
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:28%;">الصنف</th>
                <th style="width:10%;">الوحدة</th>
                <th style="width:13%;">سعر التكلفة</th>
                <th style="width:13%;">إجمالي الكمية</th>
                <th style="width:16%;">إجمالي المبلغ</th>
                <th style="width:16%;">عدد الاستلامات</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $groupedItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td style="text-align: center;"><?php echo e($loop->iteration); ?></td>
                <td style="text-align: right;">
                    <span style="font-weight: bold;"><?php echo e($item['product']->name); ?></span>
                    <?php if(!empty($item['product']->barcodes)): ?>
                        <?php
                            $barcodeValue = $item['product']->barcodes;
                            $barcodeDisplay = is_array($barcodeValue) ? implode(', ', $barcodeValue) : $barcodeValue;
                        ?>
                        <div style="font-size: 6.5px; color: #666;">باركود: <?php echo e($barcodeDisplay); ?></div>
                    <?php endif; ?>
                </td>
                <td style="text-align: center;"><?php echo e($item['product']->unit ?? 'قطعة'); ?></td>
                <td style="text-align: center;">
                    <?php
                        $avgPrice = $item['total_quantity'] > 0 ? $item['total_amount'] / $item['total_quantity'] : 0;
                    ?>
                    <?php echo e(number_format($avgPrice, 2)); ?>

                </td>
                <td style="text-align: center;"><?php echo e(number_format($item['total_quantity'], 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($item['total_amount'], 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($item['receipts_count'])); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="7" style="text-align: center; color: #999; padding: 10px;">لا توجد بيانات</td>
            </tr>
            <?php endif; ?>
        </tbody>
        <?php if(isset($groupedItems) && count($groupedItems) > 0): ?>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align: center;">الإجمالي العام</td>
                <td style="text-align: center;"><?php echo e(number_format($stats['total_quantity'] ?? 0, 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($stats['total_amount'] ?? 0, 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($stats['total_receipts'] ?? 0)); ?></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>

    <!-- تذييل التقرير -->
    <div class="print-footer">
        تم إنشاء هذا التقرير بواسطة نظام إدارة المخازن - شركة القمم العالية القابضة
    </div>
</div>

<?php $__env->stopSection(); ?>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // تفعيل Select2 للبحث في الأصناف
        $('.select2').select2({
            placeholder: 'ابحث عن صنف...',
            allowClear: true,
            width: '100%',
            language: {
                noResults: function() {
                    return 'لا توجد نتائج';
                },
                searching: function() {
                    return 'جاري البحث...';
                }
            }
        });
    });
</script>

<style>
    /* تحسينات إضافية للـ Select2 */
    .select2-container--default .select2-selection--single {
        border-color: #ced4da;
        border-radius: 0.375rem;
    }
    .select2-container--default .select2-selection--single:hover {
        border-color: #86b7fe;
    }
    .select2-container--default .select2-selection--single:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
    .select2-dropdown {
        border-color: #ced4da;
        border-radius: 0.375rem;
    }
    .select2-search__field {
        border-radius: 0.375rem !important;
        border-color: #ced4da !important;
    }
    .select2-results__option--highlighted {
        background-color: #198754 !important;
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
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/goods_receipts/report_by_product.blade.php ENDPATH**/ ?>