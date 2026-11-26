<?php $__env->startSection('title', 'أرصدة المخازن'); ?>

<?php $__env->startSection('content'); ?>
    <style>
        /* =============================================
           تنسيق البطاقة الرئيسية
           ============================================= */
        .page-title {
            background: linear-gradient(135deg, #1a3a5c 0%, #2a5f7a 100%);
            padding: 20px 30px;
            border-radius: 16px;
            color: white;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 4px 20px rgba(26, 58, 92, 0.3);
        }

        .page-title h4 {
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .page-title .badge-count {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-title .badge-count i {
            margin-left: 8px;
        }

        /* =============================================
           بطاقة التقرير
           ============================================= */
        .report-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 2px 24px rgba(0, 0, 0, 0.06);
            border: 1px solid #e8edf2;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .report-card:hover {
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.08);
        }

        .card-header-custom {
            background: linear-gradient(135deg, #f8fafc 0%, #eef2f7 100%);
            padding: 18px 25px;
            border-bottom: 2px solid #e2e8f0;
        }

        .card-header-custom h5 {
            margin: 0;
            font-weight: 600;
            color: #1a3a5c;
        }

        .card-body-custom {
            padding: 20px 25px;
        }

        /* =============================================
           الأزرار
           ============================================= */
        .btn-print {
            background: linear-gradient(135deg, #1a3a5c, #2a5f7a);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 10px 25px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(26, 58, 92, 0.25);
        }

        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26, 58, 92, 0.35);
            color: #fff;
        }

        .btn-print-sm {
            padding: 5px 18px;
            font-size: 0.85rem;
        }

        /* =============================================
           الفلاتر
           ============================================= */
        .filter-area {
            background: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            margin-bottom: 25px;
        }

        .filter-area .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #4a5568;
            margin-bottom: 5px;
        }

        .filter-area .form-control,
        .filter-area .form-select {
            border-radius: 10px;
            border: 1.5px solid #e2e8f0;
            padding: 0.6rem 1rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: #fff;
        }

        .filter-area .form-control:focus,
        .filter-area .form-select:focus {
            border-color: #2a5f7a;
            box-shadow: 0 0 0 3px rgba(42, 95, 122, 0.12);
        }

        .filter-area .form-select {
            cursor: pointer;
        }

        /* =============================================
           الجدول
           ============================================= */
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .stock-table {
            margin: 0;
            font-size: 0.9rem;
            width: 100%;
            border-collapse: collapse;
        }

        .stock-table thead th {
            background: linear-gradient(135deg, #1a3a5c, #2a5f7a);
            color: #fff;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 15px;
            border: none;
            white-space: nowrap;
            text-align: center;
        }

        .stock-table thead th:first-child {
            border-radius: 12px 0 0 0;
        }

        .stock-table thead th:last-child {
            border-radius: 0 12px 0 0;
        }

        .stock-table tbody td {
            padding: 10px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #edf2f7;
            text-align: center;
            background: #fff;
        }

        .stock-table tbody tr {
            transition: background 0.2s ease;
        }

        .stock-table tbody tr:hover td {
            background: #f7fafc;
        }

        .stock-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* =============================================
           ألوان الصفوف
           ============================================= */
        .stock-table tbody tr:nth-child(even) td {
            background: #fafbfc;
        }

        .stock-table tbody tr:nth-child(even):hover td {
            background: #f7fafc;
        }

        /* =============================================
           البادجات
           ============================================= */
        .badge-stock {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            color: #2e7d32;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 50px;
            font-size: 0.85rem;
            display: inline-block;
        }

        .badge-stock.warning {
            background: linear-gradient(135deg, #fff3e0, #ffe0b2);
            color: #e65100;
        }

        .badge-stock.danger {
            background: linear-gradient(135deg, #fce4ec, #f8bbd0);
            color: #c62828;
        }

        .badge-warehouse {
            background: #e8f0fe;
            color: #1a3a5c;
            padding: 3px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            margin: 2px 0;
        }

        /* =============================================
           اسم المنتج
           ============================================= */
        .product-name {
            font-weight: 600;
            color: #1a202c;
            font-size: 0.95rem;
        }

        .product-code {
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            color: #718096;
            background: #edf2f7;
            padding: 2px 10px;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
            display: inline-block;
            letter-spacing: 0.5px;
        }

        /* =============================================
           عناوين الأقسام
           ============================================= */
        .section-title {
            font-weight: 700;
            color: #1a3a5c;
            margin: 25px 0 15px 0;
            padding: 10px 0;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #2a5f7a;
            font-size: 1.2rem;
        }

        /* =============================================
           أرصدة المخازن (في الخلية)
           ============================================= */
        .warehouse-stocks {
            display: flex;
            flex-direction: column;
            gap: 2px;
            align-items: center;
        }

        .warehouse-stocks .item {
            display: flex;
            justify-content: center;
            gap: 8px;
            font-size: 0.85rem;
        }

        .warehouse-stocks .item .name {
            font-weight: 600;
            color: #2d3748;
        }

        .warehouse-stocks .item .qty {
            font-weight: 700;
            color: #1a3a5c;
        }

        /* =============================================
           إجمالي الرصيد
           ============================================= */
        .total-stock {
            font-weight: 800;
            font-size: 1.1rem;
            color: #1a3a5c;
            background: linear-gradient(135deg, #e8f0fe, #d4e4f7);
            padding: 4px 16px;
            border-radius: 50px;
            display: inline-block;
        }

        /* =============================================
           تذييل الجدول
           ============================================= */
        .table-footer {
            background: #f8fafc;
            padding: 12px 20px;
            border-top: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            border-radius: 0 0 12px 12px;
        }

        .table-footer .info {
            color: #4a5568;
            font-size: 0.85rem;
        }

        .table-footer .info strong {
            color: #1a3a5c;
        }

        /* =============================================
           منطقة الطباعة
           ============================================= */
        #printable-area {
            display: none;
        }

        @media print {
            body,
            html {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: auto !important;
                visibility: hidden;
            }

            #printable-area {
                display: block !important;
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: auto;
                visibility: visible;
                background: white;
                padding: 20px;
                margin: 0;
                box-sizing: border-box;
            }

            .print-table {
                width: 100% !important;
                max-width: 100% !important;
                border-collapse: collapse;
                margin: 0;
                font-size: 11px;
                table-layout: auto;
            }

            .print-table th,
            .print-table td {
                padding: 4px 6px !important;
                border: 1px solid #000 !important;
                word-wrap: break-word;
                page-break-inside: avoid;
                text-align: center;
            }

            .print-table thead th {
                background-color: #1a3a5c !important;
                color: #fff !important;
                font-weight: bold;
                font-size: 12px;
            }

            .print-header {
                text-align: center;
                margin: 0 0 15px 0;
                padding: 10px 0;
                border-bottom: 3px solid #1a3a5c;
            }

            .print-header img {
                max-height: 60px;
                margin: 0 auto 5px auto;
                display: block;
            }

            .print-header h2 {
                margin: 5px 0;
                font-size: 18px;
                font-weight: bold;
                color: #1a3a5c;
            }

            .print-header p {
                margin: 0;
                font-size: 13px;
                color: #4a5568;
            }

            .print-footer {
                margin-top: 20px;
                padding-top: 10px;
                border-top: 2px solid #1a3a5c;
                font-size: 11px;
                page-break-inside: avoid;
                display: flex;
                justify-content: space-between;
                color: #4a5568;
            }

            @page {
                margin: 0.7cm;
                size: landscape;
            }

            tr {
                page-break-inside: avoid;
            }

            .no-print {
                display: none !important;
            }
        }

        /* =============================================
           التجاوب
           ============================================= */
        @media (max-width: 768px) {
            .page-title {
                flex-direction: column;
                text-align: center;
                padding: 15px 20px;
            }

            .page-title h4 {
                font-size: 1.2rem;
            }

            .card-body-custom {
                padding: 15px;
            }

            .filter-area .row>div {
                margin-bottom: 12px;
            }

            .stock-table {
                font-size: 0.8rem;
            }

            .stock-table thead th,
            .stock-table tbody td {
                padding: 6px 8px;
            }

            .table-footer {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>

    <div class="container py-4">
        <!-- =============================================
        عنوان الصفحة
        ============================================= -->
        <div class="page-title">
            <div>
                <h4><i class="fas fa-warehouse me-2"></i> إدارة أرصدة المخازن</h4>
                <small style="opacity:0.8; font-size:0.9rem;">
                    <i class="fas fa-calendar-alt me-1"></i> <?php echo e(now()->format('Y-m-d H:i')); ?>

                </small>
            </div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="badge-count">
                    <i class="fas fa-boxes me-1"></i>
                    <?php echo e($stocks->count()); ?> صنف
                </span>
                <span class="badge-count">
                    <i class="fas fa-print me-1"></i>
                    <button onclick="printReport()" class="btn btn-print btn-print-sm">
                        <i class="fas fa-print"></i> طباعة
                    </button>
                </span>
            </div>
        </div>

        <!-- =============================================
        بطاقة التقرير
        ============================================= -->
        <div class="report-card">
            <div class="card-header-custom">
                <h5><i class="fas fa-chart-bar me-2" style="color:#2a5f7a;"></i> تقرير أرصدة المخازن</h5>
            </div>

            <div class="card-body-custom">

                <!-- =============================================
                رسائل التنبيه
                ============================================= -->
                <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <!-- =============================================
                الفلاتر
                ============================================= -->
                <div class="filter-area no-print">
                    <form method="GET" action="<?php echo e(route('products_stock.index')); ?>">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label for="warehouse_id" class="form-label">
                                    <i class="fas fa-building me-1"></i> اختر المخزن
                                </label>
                                <select class="form-select" name="warehouse_id" id="warehouse_id" onchange="this.form.submit()">
                                    <option value="all" <?php echo e(request('warehouse_id') == 'all' ? 'selected' : ''); ?>>📦 جميع المخازن</option>
                                    <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($warehouse->id); ?>"
                                            <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                            <?php echo e($warehouse->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <div class="col-md-5">
                                <label for="category_id" class="form-label">
                                    <i class="fas fa-tags me-1"></i> اختر الفئة
                                </label>
                                <select class="form-select" name="category_id" id="category_id" onchange="this.form.submit()">
                                    <option value="all" <?php echo e(request('category_id') == 'all' ? 'selected' : ''); ?>>📂 جميع الفئات</option>
                                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($category->id); ?>"
                                            <?php echo e(request('category_id') == $category->id ? 'selected' : ''); ?>>
                                            <?php echo e($category->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-print w-100" style="justify-content:center;">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    <a href="<?php echo e(route('products_stock.index')); ?>" class="btn btn-secondary" style="border-radius:10px; display:inline-flex; align-items:center; padding:0 18px;">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- =============================================
                الجدول - عرض جميع المخازن
                ============================================= -->
                <?php if(request('warehouse_id') == 'all' || !request()->has('warehouse_id')): ?>
                    <div class="section-title">
                        <i class="fas fa-globe"></i>
                        عرض أرصدة جميع المخازن
                    </div>

                    <div class="table-container">
                        <table class="stock-table DataTable">
                            <thead>
                                <tr>
                                    <th style="width:60px;">#</th>
                                    <th style="min-width:140px;">الكود</th>
                                    <th style="min-width:200px;">الصنف</th>
                                    <th style="min-width:120px;">الفئة</th>
                                    <th style="min-width:120px;">الوحدة</th>
                                    <th style="min-width:250px;">أرصدة المخازن</th>
                                    <th style="min-width:120px;">إجمالي الرصيد</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    $filteredStocks = $stocks->filter(fn($stock) => $stock->stock > 0.0);
                                    $groupedStocks = $filteredStocks->groupBy('product.name');
                                ?>

                                <?php $__currentLoopData = $groupedStocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $productName => $productStocks): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $firstStock = $productStocks->first();
                                        $barcodes = $firstStock->product->barcodes ?? [];
                                        $barcode = !empty($barcodes) ? implode(' - ', $barcodes) : 'غير محدد';
                                        $category = $firstStock->product->category ?? null;
                                        $categoryName = $category ? $category->name : 'غير محدد';
                                        $unit = $firstStock->product->unit ?? 'غير محدد';
                                    ?>
                                    <tr>
                                        <td><?php echo e($loop->iteration); ?></td>
                                        <td><span class="product-code"><?php echo e($barcode); ?></span></td>
                                        <td><span class="product-name"><?php echo e($productName); ?></span></td>
                                        <td><span class="badge-warehouse"><?php echo e($categoryName); ?></span></td>
                                        <td><?php echo e($unit); ?></td>
                                        <td>
                                            <div class="warehouse-stocks">
                                                <?php $__currentLoopData = $productStocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stock): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <div class="item">
                                                        <span class="name"><?php echo e($stock->warehouse->name); ?>:</span>
                                                        <span class="qty"><?php echo e((float)$stock->stock); ?></span>
                                                    </div>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="total-stock"><?php echo e(floatval($productStocks->sum('stock'))); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>

                <!-- =============================================
                الجدول - عرض مخزن محدد
                ============================================= -->
                <?php else: ?>
                    <?php
                        $selectedWarehouse = $userWarehouses->firstWhere('id', request('warehouse_id'));
                    ?>

                    <div class="section-title">
                        <i class="fas fa-building"></i>
                        تقرير مخزن: <?php echo e($selectedWarehouse->name ?? 'غير معروف'); ?>

                    </div>

                    <div class="table-container">
                        <table class="stock-table DataTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th style="min-width:140px;">الكود</th>
                                    <th style="min-width:200px;">الصنف</th>
                                    <th style="min-width:120px;">الوحدة</th>
                                    <th style="min-width:120px;">الفئة</th>
                                    <th style="min-width:100px;">الرصيد</th>
                                    <th style="min-width:100px;">الحد الأدنى</th>
                                    <th style="min-width:100px;">آخر دخول</th>
                                    <th style="min-width:100px;">آخر خروج</th>
                                    <th style="min-width:150px;">آخر تحديث</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stock): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $barcodes = $stock->product->barcodes ?? [];
                                        $barcode = !empty($barcodes) ? $barcodes[0] : 'غير محدد';
                                        $category = $stock->product->category ?? null;
                                        $categoryName = $category ? $category->name : 'غير محدد';
                                        $unit = $stock->product->unit ?? 'غير محدد';
                                        $stockQty = (float)$stock->stock;
                                        
                                        $stockColor = 'badge-stock';
                                        if ($stockQty <= 0) {
                                            $stockColor = 'badge-stock danger';
                                        } elseif ($stockQty <= $stock->minimum_stock) {
                                            $stockColor = 'badge-stock warning';
                                        }
                                    ?>
                                    <tr>
                                        <td><?php echo e($loop->iteration); ?></td>
                                        <td><span class="product-code"><?php echo e($barcode); ?></span></td>
                                        <td><span class="product-name"><?php echo e($stock->product->name); ?></span></td>
                                        <td><?php echo e($unit); ?></td>
                                        <td><span class="badge-warehouse"><?php echo e($categoryName); ?></span></td>
                                        <td><span class="<?php echo e($stockColor); ?>"><?php echo e((float)$stock->stock); ?></span></td>
                                        <td><?php echo e(floatval($stock->minimum_stock)); ?></td>
                                        <td><?php echo e(floatval($stock->last_incoming_stock)); ?></td>
                                        <td><?php echo e(floatval($stock->last_outgoing_stock)); ?></td>
                                        <td style="font-size:0.8rem; color:#4a5568;">
                                            <?php echo e($stock->last_stock_update ? $stock->last_stock_update : 'غير متوفر'); ?>

                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <!-- =============================================
                تذييل الجدول
                ============================================= -->
                <?php if($stocks->count() > 0): ?>
                    <div class="table-footer no-print">
                        <div class="info">
                            <i class="fas fa-boxes me-1"></i>
                            <strong>إجمالي الأصناف:</strong> <?php echo e($stocks->count()); ?>

                        </div>
                        <div class="info">
                            <i class="fas fa-cubes me-1"></i>
                            <strong>إجمالي الرصيد:</strong> 
                            <?php echo e(number_format($stocks->sum('stock'), 2)); ?>

                        </div>
                        <div class="info">
                            <i class="fas fa-clock me-1"></i>
                            <strong>آخر تحديث:</strong> <?php echo e(now()->format('Y-m-d H:i')); ?>

                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- =============================================
    منطقة الطباعة
    ============================================= -->
    <div id="printable-area">
        <div class="print-header">
            <img src="<?php echo e(asset('img/logoo.png')); ?>" alt="شعار الشركة">
            <h2><?php echo e(config('app.company_name')); ?></h2>
            <p>تقرير أرصدة المخازن - <?php echo e(now()->format('Y-m-d H:i')); ?></p>
        </div>

        <?php if(request('warehouse_id') == 'all' || !request()->has('warehouse_id')): ?>
            <h5 style="text-align: center; margin: 20px 0;">📦 عرض أرصدة جميع المخازن</h5>
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th class="text-center">الكود</th>
                        <th class="text-center">الصنف</th>
                        <th class="text-center">الوحدة</th>
                        <th class="text-center">الفئة</th>
                        <th class="text-center">أرصدة المخازن</th>
                        <th class="text-center">إجمالي الرصيد</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $filteredStocks = $stocks->filter(fn($stock) => $stock->stock > 0.0);
                        $groupedStocks = $filteredStocks->groupBy('product.name');
                    ?>
                    <?php $__currentLoopData = $groupedStocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $productName => $productStocks): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $firstStock = $productStocks->first();
                            $barcodes = $firstStock->product->barcodes ?? [];
                            $barcode = !empty($barcodes) ? implode(' - ', $barcodes) : 'غير محدد';
                            $category = $firstStock->product->category ?? null;
                            $categoryName = $category ? $category->name : 'غير محدد';
                            $unit = $firstStock->product->unit ?? 'غير محدد';
                        ?>
                        <tr>
                            <td><?php echo e($loop->iteration); ?></td>
                            <td><?php echo e($barcode); ?></td>
                            <td><?php echo e($productName); ?></td>
                            <td><?php echo e($unit); ?></td>
                            <td><?php echo e($categoryName); ?></td>
                            <td>
                                <?php $__currentLoopData = $productStocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stock): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php echo e($stock->warehouse->name); ?>: <?php echo e((float)$stock->stock); ?><br>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </td>
                            <td><strong><?php echo e(floatval($productStocks->sum('stock'))); ?></strong></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php else: ?>
            <?php
                $selectedWarehouse = $userWarehouses->firstWhere('id', request('warehouse_id'));
            ?>
            <h5 style="text-align: center; margin: 20px 0;">📦 تقرير مخزن: <?php echo e($selectedWarehouse->name ?? 'غير معروف'); ?></h5>
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th class="text-center">الكود</th>
                        <th class="text-center">الصنف</th>
                        <th class="text-center">الوحدة</th>
                        <th class="text-center">الفئة</th>
                        <th class="text-center">الرصيد</th>
                        <th class="text-center">الحد الأدنى</th>
                        <th class="text-center">آخر دخول</th>
                        <th class="text-center">آخر خروج</th>
                        <th class="text-center">آخر تحديث</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $stocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stock): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $barcodes = $stock->product->barcodes ?? [];
                            $barcode = !empty($barcodes) ? $barcodes[0] : 'غير محدد';
                            $category = $stock->product->category ?? null;
                            $categoryName = $category ? $category->name : 'غير محدد';
                            $unit = $stock->product->unit ?? 'غير محدد';
                        ?>
                        <tr>
                            <td><?php echo e($loop->iteration); ?></td>
                            <td><?php echo e($barcode); ?></td>
                            <td><?php echo e($stock->product->name); ?></td>
                            <td><?php echo e($unit); ?></td>
                            <td><?php echo e($categoryName); ?></td>
                            <td><?php echo e((float)$stock->stock); ?></td>
                            <td><?php echo e(floatval($stock->minimum_stock)); ?></td>
                            <td><?php echo e(floatval($stock->last_incoming_stock)); ?></td>
                            <td><?php echo e(floatval($stock->last_outgoing_stock)); ?></td>
                            <td><?php echo e($stock->last_stock_update ?? 'غير متوفر'); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="print-footer">
            <p><strong>تم إنشاء التقرير بواسطة:</strong> <?php echo e(auth()->user()->name ?? 'المستخدم'); ?></p>
            <p><strong>تاريخ الطباعة:</strong> <?php echo e(now()->format('Y-m-d H:i:s')); ?></p>
        </div>
    </div>

    <script>
        function printReport() {
            const printableArea = document.getElementById('printable-area');
            printableArea.style.display = 'block';

            setTimeout(() => {
                window.print();
                setTimeout(() => {
                    printableArea.style.display = 'none';
                }, 500);
            }, 300);
        }
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/Products_Stock.blade.php ENDPATH**/ ?>