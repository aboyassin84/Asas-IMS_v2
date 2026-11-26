

<?php $__env->startSection('title', 'تقرير الأصناف حسب أوامر التوريد والإذونات'); ?>

<?php $__env->startSection('content'); ?>
<style>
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
        font-size: 22px;
        font-weight: bold;
    }
    .stats-card .label {
        font-size: 11px;
        opacity: 0.95;
    }
    .table-responsive {
        border-radius: 8px;
        overflow: hidden;
    }
    .table thead th {
        background: #1a3c6e;
        color: white;
        border: none;
        padding: 10px 8px;
        font-size: 11px;
        text-align: center;
        vertical-align: middle;
    }
    .table tbody td {
        padding: 8px;
        vertical-align: middle;
        font-size: 11px;
        text-align: center !important;
    }
    .table tbody tr:hover {
        background-color: #f8f9fa;
    }
    .table tfoot {
        background: #e9ecef;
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
        font-size: 13px;
        color: #333;
        margin-bottom: 5px;
        display: block;
    }
    .btn-filter {
        padding: 8px 20px;
        font-weight: 600;
        font-size: 13px;
    }
    .badge-filter {
        font-size: 12px;
        padding: 5px 12px;
    }
    .remaining-badge {
        font-size: 11px;
        padding: 4px 10px;
        font-weight: bold;
    }
    .remaining-full { background: #28a745; color: white; }
    .remaining-partial { background: #ffc107; color: #000; }
    .remaining-zero { background: #17a2b8; color: white; }
    .remaining-none { background: #dc3545; color: white; }

    .order-group-start {
        border-top: 3px solid #1a3c6e !important;
    }
    
    .date-badge {
        background: #e3f2fd;
        color: #1565c0;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: bold;
        border: 1px solid #90caf9;
        display: inline-block;
    }
    
    .pr-badge {
        background: #fff3e0;
        color: #e65100;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: bold;
        border: 1px solid #ffb74d;
        display: inline-block;
        margin: 1px;
    }

    @media print {
        body * { visibility: hidden !important; }
        .print-content, .print-content * { visibility: visible !important; }
        .print-content * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        .print-content {
            display: block !important;
            position: static !important;
            width: 100% !important;
            padding: 4px 6px !important;
            background: white !important;
            box-sizing: border-box !important;
            margin: 0 !important;
        }
        .print-content table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 7.5px !important;
            page-break-inside: auto !important;
        }
        .print-content table thead { display: table-header-group !important; }
        .print-content table thead tr {
            background-color: #1a3c6e !important;
            color: white !important;
            display: table-row !important;
        }
        .print-content table thead th {
            background-color: #1a3c6e !important;
            color: white !important;
            display: table-cell !important;
            padding: 3px 2px !important;
            border: 1px solid #1a3c6e !important;
            text-align: center !important;
            font-weight: bold !important;
        }
        .print-content table tbody { display: table-row-group !important; }
        .print-content table tbody tr {
            display: table-row !important;
            page-break-inside: avoid !important;
        }
        .print-content table tbody tr:nth-child(even) {
            background-color: #f2f6fb !important;
        }
        .print-content table th,
        .print-content table td {
            display: table-cell !important;
            padding: 2px 3px !important;
            border: 1px solid #dee2e6 !important;
            font-size: 7.5px !important;
            text-align: center !important;
        }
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
            padding: 3px !important;
            border: 1px solid #dee2e6 !important;
            text-align: center !important;
        }
        .no-print { display: none !important; }

        .print-header {
            display: flex !important;
            padding-bottom: 5px !important;
            margin-bottom: 6px !important;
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
            background: white !important;
        }
        .print-header .logo-img {
            width: 40px !important;
            height: 40px !important;
            object-fit: contain !important;
        }
        .print-header .company-name {
            font-size: 14px !important;
            color: #1a3c6e !important;
            font-weight: bold !important;
        }
        .print-header .company-sub {
            font-size: 8px !important;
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

        .print-stats {
            display: flex !important;
            gap: 3px !important;
            margin-bottom: 6px !important;
        }
        .print-stats .stat-box {
            padding: 4px 5px !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 3px !important;
            text-align: center !important;
            flex: 1 !important;
        }
        .print-stats .stat-box:nth-child(1) { background-color: #d6d8ff !important; border-color: #667eea !important; }
        .print-stats .stat-box:nth-child(2) { background-color: #d4edda !important; border-color: #28a745 !important; }
        .print-stats .stat-box:nth-child(3) { background-color: #fff3cd !important; border-color: #ffc107 !important; }
        .print-stats .stat-box:nth-child(4) { background-color: #ffd6e0 !important; border-color: #f5576c !important; }
        .print-stats .stat-box:nth-child(5) { background-color: #fce4ec !important; border-color: #f06292 !important; }
        .print-stats .stat-box:nth-child(6) { background-color: #d1ecf1 !important; border-color: #4facfe !important; }
        .print-stats .stat-number {
            font-size: 11px !important;
            font-weight: bold !important;
            color: #1a3c6e !important;
        }
        .print-stats .stat-label {
            font-size: 7px !important;
            color: #555 !important;
        }

        .print-filters {
            padding: 3px 8px !important;
            margin-bottom: 6px !important;
            font-size: 8px !important;
            background-color: #e3f2fd !important;
            border: 1px solid #90caf9 !important;
            border-radius: 3px !important;
        }
        .print-filters strong { color: #1a3c6e !important; }
        .print-filters span {
            margin-left: 10px !important;
            color: #333 !important;
        }

        .print-footer {
            padding-top: 4px !important;
            margin-top: 6px !important;
            font-size: 7px !important;
            color: #666 !important;
            border-top: 2px solid #1a3c6e !important;
            text-align: center !important;
        }

        .print-content table tbody tr.order-group-start {
            border-top: 2px solid #1a3c6e !important;
        }

        @page {
            size: A4 landscape;
            margin: 5mm !important;
        }
    }

    .print-content { display: none; }

    @media (max-width: 768px) {
        .stats-card .number { font-size: 18px; }
        .table thead th, .table tbody td {
            font-size: 10px;
            padding: 4px;
        }
    }
</style>

<div class="container-fluid">
    <div class="card report-card no-print">
        <div class="card-header bg-primary text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>
                    تقرير الأصناف حسب أوامر التوريد والإذونات
                </h5>
                <?php if($groupedItems->count() > 0): ?>
                    <span class="badge bg-light text-dark">
                        <i class="fas fa-file-alt me-1"></i>
                        عدد الأصناف: <?php echo e($groupedItems->count()); ?>

                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <!-- ===== نموذج الفلترة ===== -->
            <div class="filter-section">
                <form method="GET" action="<?php echo e(route('goods_receipts.reports.order-receipt-mix')); ?>" class="row g-3">
                    <div class="col-md-3">
                        <label class="filter-label">
                            <i class="fas fa-warehouse text-warning me-1"></i> المشروع (المخزن)
                        </label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">جميع المشاريع</option>
                            <?php $__currentLoopData = $userProjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>" <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                    <?php echo e($warehouse->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="filter-label">
                            <i class="fas fa-truck text-success me-1"></i> المورد
                        </label>
                        <select name="supplier_id" class="form-select">
                            <option value="">جميع الموردين</option>
                            <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($supplier->id); ?>" <?php echo e(request('supplier_id') == $supplier->id ? 'selected' : ''); ?>>
                                    <?php echo e($supplier->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> من تاريخ
                        </label>
                        <input type="date" name="date_from" class="form-control" value="<?php echo e($dateFrom); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="filter-label">
                            <i class="fas fa-calendar-alt text-primary me-1"></i> إلى تاريخ
                        </label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo e($dateTo); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="filter-label">
                            <i class="fas fa-check-circle text-info me-1"></i> حالة الاستلام
                        </label>
                        <select name="receipt_status" class="form-select">
                            <option value="">الكل</option>
                            <option value="none" <?php echo e(request('receipt_status') == 'none' ? 'selected' : ''); ?>>
                                ⭕ بدون استلام
                            </option>
                            <option value="partial" <?php echo e(request('receipt_status') == 'partial' ? 'selected' : ''); ?>>
                                🔄 استلام جزئي
                            </option>
                            <option value="full" <?php echo e(request('receipt_status') == 'full' ? 'selected' : ''); ?>>
                                ✅ استلام كامل
                            </option>
                        </select>
                    </div>

                    <div class="col-md-12 d-flex justify-content-center gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-filter">
                            <i class="fas fa-search me-1"></i> عرض التقرير
                        </button>
                        <?php if($groupedItems->count() > 0): ?>
                            <button type="button" onclick="window.print()" class="btn btn-success btn-filter">
                                <i class="fas fa-print me-1"></i> طباعة
                            </button>
                        <?php endif; ?>
                        <a href="<?php echo e(route('goods_receipts.reports.order-receipt-mix')); ?>" class="btn btn-secondary btn-filter">
                            <i class="fas fa-undo me-1"></i> إعادة تعيين
                        </a>
                    </div>
                </form>

                <?php if(request('warehouse_id') || request('supplier_id') || request('date_from') || request('date_to') || request('receipt_status')): ?>
                    <div class="mt-3 pt-2 border-top">
                        <small class="text-muted">
                            <i class="fas fa-filter me-1"></i> الفلاتر المطبقة:
                            <?php if(request('warehouse_id')): ?>
                                <?php $wh = \App\Models\Warehouse::find(request('warehouse_id')); ?>
                                <span class="badge bg-warning text-dark badge-filter">
                                    <i class="fas fa-warehouse me-1"></i> <?php echo e($wh ? $wh->name : ''); ?>

                                </span>
                            <?php endif; ?>
                            <?php if(request('supplier_id')): ?>
                                <?php $sup = \App\Models\Supplier::find(request('supplier_id')); ?>
                                <span class="badge bg-success badge-filter">
                                    <i class="fas fa-truck me-1"></i> <?php echo e($sup ? $sup->name : ''); ?>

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
                            <?php if(request('receipt_status')): ?>
                                <span class="badge badge-filter 
                                    <?php echo e(request('receipt_status') == 'none' ? 'bg-danger' : ''); ?>

                                    <?php echo e(request('receipt_status') == 'partial' ? 'bg-warning text-dark' : ''); ?>

                                    <?php echo e(request('receipt_status') == 'full' ? 'bg-success' : ''); ?>">
                                    <?php if(request('receipt_status') == 'none'): ?>
                                        <i class="fas fa-ban me-1"></i> بدون استلام
                                    <?php elseif(request('receipt_status') == 'partial'): ?>
                                        <i class="fas fa-adjust me-1"></i> استلام جزئي
                                    <?php else: ?>
                                        <i class="fas fa-check-double me-1"></i> استلام كامل
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ===== الإحصائيات ===== -->
            <?php if($groupedItems->count() > 0): ?>
            <div class="row mb-4 g-3">
                <div class="col-md-2 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_orders'])); ?></div>
                        <div class="label"><i class="fas fa-file-invoice me-1"></i> إجمالي الأوامر</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                        <div class="number"><?php echo e(number_format($stats['received_orders'])); ?></div>
                        <div class="label"><i class="fas fa-check-double me-1"></i> مستلمة بالكامل</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #f6d365 0%, #fda085 100%);">
                        <div class="number"><?php echo e(number_format($stats['partial_orders'])); ?></div>
                        <div class="label"><i class="fas fa-adjust me-1"></i> مستلمة جزئياً</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="number"><?php echo e(number_format($stats['not_received_orders'])); ?></div>
                        <div class="label"><i class="fas fa-hourglass-half me-1"></i> بدون استلام</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_products'])); ?></div>
                        <div class="label"><i class="fas fa-boxes me-1"></i> عدد الأصناف</div>
                    </div>
                </div>
                <div class="col-md-2 col-6">
                    <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <div class="number"><?php echo e(number_format($stats['total_value'], 2)); ?></div>
                        <div class="label"><i class="fas fa-money-bill-wave me-1"></i> القيمة المستلمة</div>
                    </div>
                </div>
            </div>

            <!-- ===== الجدول ===== -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover DataTable" id="reportTable">
                    <thead>
                        <tr>
                            <th style="width:3%">#</th>
                            <th style="width:8%">التاريخ</th>
                            <th style="width:9%">أمر التوريد</th>
                            <th style="width:11%">طلب الشراء</th>
                            <th style="width:9%">المورد</th>
                            <th style="width:8%">المشروع</th>
                            <th style="width:15%">الصنف</th>
                            <th style="width:5%">الوحدة</th>
                            <th style="width:7%">سعر التكلفة</th>
                            <th style="width:8%">الكمية المطلوبة</th>
                            <th style="width:8%">الاستلام الحقيقي</th>
                            <th style="width:6%">المتبقي</th>
                            <th style="width:9%">أرقام الإذونات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $currentOrderNumber = null;
                        ?>
                        <?php $__currentLoopData = $groupedItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $isNewOrder = $currentOrderNumber !== $item['order_number'];
                            $currentOrderNumber = $item['order_number'];
                            
                            $remainingPercent = $item['ordered_quantity'] > 0 
                                ? ($item['received_quantity'] / $item['ordered_quantity']) * 100 
                                : 0;
                            $remainingClass = 'remaining-none';
                            if ($remainingPercent >= 100) $remainingClass = 'remaining-full';
                            elseif ($remainingPercent > 0) $remainingClass = 'remaining-partial';
                        ?>
                        <tr class="<?php echo e($isNewOrder ? 'order-group-start' : ''); ?>">
                            <td><?php echo e($index + 1); ?></td>
                            <td>
                                <span class="date-badge">
                                    <?php echo e($item['order_date'] ? $item['order_date']->format('Y-m-d') : '—'); ?>

                                </span>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo e($item['order_number']); ?></span>
                            </td>
                            <td>
                                <small style="font-size: 10px; color: #e65100; font-weight: bold;">
                                    <?php echo e($item['purchase_request_numbers']); ?>

                                </small>
                            </td>
                            <td>
                                <small><?php echo e($item['supplier']->name ?? '—'); ?></small>
                            </td>
                            <td>
                                <small><?php echo e($item['warehouse']->name ?? '—'); ?></small>
                            </td>
                            <td>
                                <strong><?php echo e($item['product']->name); ?></strong>
                                <?php if(!empty($item['product']->barcodes)): ?>
                                    <?php
                                        $barcodes = $item['product']->barcodes;
                                        $barcodeDisplay = is_array($barcodes) ? implode(', ', $barcodes) : $barcodes;
                                    ?>
                                    <br><small class="text-muted"><i class="fas fa-barcode"></i> <?php echo e($barcodeDisplay); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($item['unit']); ?></td>
                            <td><?php echo e(number_format($item['unit_price_lyd'], 2)); ?></td>
                            <td><strong><?php echo e(number_format($item['ordered_quantity'], 2)); ?></strong></td>
                            <td><strong class="text-success"><?php echo e(number_format($item['received_quantity'], 2)); ?></strong></td>
                            <td>
                                <span class="badge remaining-badge <?php echo e($remainingClass); ?>">
                                    <?php echo e(number_format($item['remaining_quantity'], 2)); ?>

                                </span>
                            </td>
                            <td>
                                <?php if(count($item['receipt_numbers']) > 0): ?>
                                    <?php $__currentLoopData = $item['receipt_numbers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rnum): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <span class="badge bg-secondary mb-1" style="font-size: 9px;"><?php echo e($rnum); ?></span>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="9" style="text-align: center; font-weight: bold;">الإجمالي العام</td>
                            <td><strong><?php echo e(number_format($stats['total_ordered_quantity'], 2)); ?></strong></td>
                            <td><strong class="text-success"><?php echo e(number_format($stats['total_received_quantity'], 2)); ?></strong></td>
                            <td><strong class="text-warning"><?php echo e(number_format($stats['total_remaining_quantity'], 2)); ?></strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3 d-block"></i>
                <h5 class="text-muted">لا توجد بيانات في الفترة المحددة</h5>
                <p class="text-muted small">جرب تغيير معايير البحث أو التاريخ</p>
                <a href="<?php echo e(route('goods_receipts.reports.order-receipt-mix')); ?>" class="btn btn-outline-primary btn-sm mt-3">
                    <i class="fas fa-undo me-1"></i> إعادة تعيين الفلاتر
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ===== قسم الطباعة ===== -->
<div class="print-content">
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
            <div class="report-title">تقرير الأصناف حسب أوامر التوريد والإذونات</div>
            <div class="report-date">تاريخ الطباعة: <?php echo e(now()->format('Y-m-d H:i')); ?></div>
        </div>
    </div>

    <div class="print-filters">
        <span><strong>المشروع:</strong>
            <?php
                $whName = 'جميع المشاريع';
                if(request('warehouse_id')) {
                    $w = \App\Models\Warehouse::find(request('warehouse_id'));
                    $whName = $w ? $w->name : 'غير محدد';
                }
            ?>
            <?php echo e($whName); ?>

        </span>
        <span><strong>المورد:</strong>
            <?php
                $supName = 'جميع الموردين';
                if(request('supplier_id')) {
                    $s = \App\Models\Supplier::find(request('supplier_id'));
                    $supName = $s ? $s->name : 'غير محدد';
                }
            ?>
            <?php echo e($supName); ?>

        </span>
        <span><strong>من تاريخ:</strong> <?php echo e($dateFrom); ?></span>
        <span><strong>إلى تاريخ:</strong> <?php echo e($dateTo); ?></span>
        <span><strong>حالة الاستلام:</strong> 
            <?php if(request('receipt_status') == 'none'): ?>
                ⭕ بدون استلام
            <?php elseif(request('receipt_status') == 'partial'): ?>
                🔄 استلام جزئي
            <?php elseif(request('receipt_status') == 'full'): ?>
                ✅ استلام كامل
            <?php else: ?>
                الكل
            <?php endif; ?>
        </span>
    </div>

    <div class="print-stats">
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_orders'] ?? 0)); ?></div>
            <div class="stat-label">إجمالي الأوامر</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['received_orders'] ?? 0)); ?></div>
            <div class="stat-label">مستلمة بالكامل</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['partial_orders'] ?? 0)); ?></div>
            <div class="stat-label">مستلمة جزئياً</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['not_received_orders'] ?? 0)); ?></div>
            <div class="stat-label">بدون استلام</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_products'] ?? 0)); ?></div>
            <div class="stat-label">عدد الأصناف</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo e(number_format($stats['total_value'] ?? 0, 2)); ?></div>
            <div class="stat-label">القيمة المستلمة</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:8%;">التاريخ</th>
                <th style="width:9%;">أمر التوريد</th>
                <th style="width:11%;">طلب الشراء</th>
                <th style="width:9%;">المورد</th>
                <th style="width:8%;">المشروع</th>
                <th style="width:15%;">الصنف</th>
                <th style="width:5%;">الوحدة</th>
                <th style="width:7%;">سعر التكلفة</th>
                <th style="width:8%;">الكمية المطلوبة</th>
                <th style="width:8%;">الاستلام الحقيقي</th>
                <th style="width:6%;">المتبقي</th>
                <th style="width:3%;">أرقام الإذونات</th>
            </tr>
        </thead>
        <tbody>
            <?php $currentOrderNumber = null; ?>
            <?php $__empty_1 = true; $__currentLoopData = $groupedItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $isNewOrder = $currentOrderNumber !== $item['order_number'];
                    $currentOrderNumber = $item['order_number'];
                ?>
                <tr class="<?php echo e($isNewOrder ? 'order-group-start' : ''); ?>">
                    <td style="text-align: center;"><?php echo e($index + 1); ?></td>
                    <td style="text-align: center;"><?php echo e($item['order_date'] ? $item['order_date']->format('Y-m-d') : '—'); ?></td>
                    <td style="text-align: center; font-weight: bold;"><?php echo e($item['order_number']); ?></td>
                    <td style="text-align: center; font-size: 6px;"><?php echo e($item['purchase_request_numbers']); ?></td>
                    <td style="text-align: center; font-size: 6px;"><?php echo e($item['supplier']->name ?? '—'); ?></td>
                    <td style="text-align: center; font-size: 6px;"><?php echo e($item['warehouse']->name ?? '—'); ?></td>
                    <td style="text-align: center;">
                        <strong><?php echo e($item['product']->name); ?></strong>
                        <?php if(!empty($item['product']->barcodes)): ?>
                            <?php
                                $bc = $item['product']->barcodes;
                                $bcDisplay = is_array($bc) ? implode(', ', $bc) : $bc;
                            ?>
                            <div style="font-size: 5.5px; color: #666;"><?php echo e($bcDisplay); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;"><?php echo e($item['unit']); ?></td>
                    <td style="text-align: center;"><?php echo e(number_format($item['unit_price_lyd'], 2)); ?></td>
                    <td style="text-align: center;"><?php echo e(number_format($item['ordered_quantity'], 2)); ?></td>
                    <td style="text-align: center;"><?php echo e(number_format($item['received_quantity'], 2)); ?></td>
                    <td style="text-align: center;"><?php echo e(number_format($item['remaining_quantity'], 2)); ?></td>
                    <td style="text-align: center; font-size: 5.5px;">
                        <?php if(count($item['receipt_numbers']) > 0): ?>
                            <?php echo e(implode(', ', $item['receipt_numbers'])); ?>

                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="13" style="text-align: center; color: #999; padding: 10px;">لا توجد بيانات</td>
            </tr>
            <?php endif; ?>
        </tbody>
        <?php if($groupedItems->count() > 0): ?>
        <tfoot>
            <tr>
                <td colspan="9" style="text-align: center; font-weight: bold;">الإجمالي العام</td>
                <td style="text-align: center;"><?php echo e(number_format($stats['total_ordered_quantity'] ?? 0, 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($stats['total_received_quantity'] ?? 0, 2)); ?></td>
                <td style="text-align: center;"><?php echo e(number_format($stats['total_remaining_quantity'] ?? 0, 2)); ?></td>
                <td></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>

    <div class="print-footer">
        تم إنشاء هذا التقرير بواسطة نظام إدارة المخازن - شركة القمم العالية القابضة
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/goods_receipts/report_order_receipt_mix.blade.php ENDPATH**/ ?>