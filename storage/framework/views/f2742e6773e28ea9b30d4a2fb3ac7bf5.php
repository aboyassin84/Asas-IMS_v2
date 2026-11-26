

<?php $__env->startSection('title', 'تقرير الأصناف الراكدة'); ?>

<?php $__env->startSection('content'); ?>
<style>
    /* =============================================
       الأنماط الخاصة بتقرير الرواكد
       ============================================= */
    
    /* البطاقات */
    .report-card {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 2px 24px rgba(0, 0, 0, 0.06);
        border: 1px solid #f0ede8;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .report-card:hover {
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.08);
    }
    
    /* رأس التقرير */
    .report-header {
        background: linear-gradient(135deg, #faf8f5 0%, #f5f0e8 100%);
        padding: 1.5rem 2rem;
        border-bottom: 2px solid #e8e0d6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .report-title {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .report-title h2 {
        font-weight: 700;
        font-size: 1.5rem;
        color: #1a1a1a;
        margin: 0;
    }
    
    .report-title .icon-wrap {
        width: 44px;
        height: 44px;
        background: linear-gradient(135deg, #c9a84c, #b8943f);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.4rem;
    }
    
    /* شارات */
    .badge-days {
        background: linear-gradient(135deg, #c9a84c, #b8943f);
        color: #fff;
        padding: 6px 18px;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .badge-days i {
        font-size: 0.9rem;
    }
    
    /* منطقة الفلتر */
    .filter-area {
        padding: 1.25rem 2rem;
        background: #fcfaf8;
        border-bottom: 1px solid #f0ede8;
    }
    
    .filter-area .form-control,
    .filter-area .form-select {
        border-radius: 10px;
        border: 1.5px solid #e8e0d6;
        padding: 0.55rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        background: #fff;
    }
    
    .filter-area .form-control:focus,
    .filter-area .form-select:focus {
        border-color: #c9a84c;
        box-shadow: 0 0 0 3px rgba(201, 168, 76, 0.12);
    }
    
    .filter-area .form-label {
        font-weight: 600;
        font-size: 0.8rem;
        color: #666;
        margin-bottom: 4px;
    }
    
    .btn-filter {
        background: linear-gradient(135deg, #c9a84c, #b8943f);
        border: none;
        color: #fff;
        font-weight: 600;
        padding: 0.55rem 1.5rem;
        border-radius: 10px;
        transition: all 0.3s ease;
        font-size: 0.9rem;
        height: 42px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(201, 168, 76, 0.3);
        color: #fff;
    }
    
    .btn-export {
        background: #2d7d46;
        border: none;
        color: #fff;
        font-weight: 600;
        padding: 0.55rem 1.5rem;
        border-radius: 10px;
        transition: all 0.3s ease;
        font-size: 0.9rem;
        height: 42px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-export:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(45, 125, 70, 0.3);
        color: #fff;
    }
    
    .btn-reset {
        background: #f0ede8;
        border: none;
        color: #555;
        font-weight: 500;
        padding: 0.55rem 1.2rem;
        border-radius: 10px;
        transition: all 0.3s ease;
        font-size: 0.85rem;
        height: 42px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-reset:hover {
        background: #e8e0d6;
        color: #333;
    }
    
    /* الجدول */
    .table-dormant {
        margin: 0;
        font-size: 0.9rem;
    }
    
    .table-dormant thead th {
        background: #f8f6f2;
        color: #4a4a4a;
        font-weight: 700;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 0.9rem 1rem;
        border-bottom: 2px solid #e8e0d6;
        white-space: nowrap;
    }
    
    .table-dormant tbody td {
        padding: 0.8rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #f0ede8;
    }
    
    .table-dormant tbody tr {
        transition: background 0.2s ease;
    }
    
    .table-dormant tbody tr:hover {
        background: #fcfaf8;
    }
    
    .table-dormant tbody tr:last-child td {
        border-bottom: none;
    }
    
    /* اسم المنتج */
    .product-cell {
        display: flex;
        flex-direction: column;
    }
    
    .product-cell .name {
        font-weight: 600;
        color: #1a1a1a;
        font-size: 0.95rem;
    }
    
    /* الباركود في عمود منفصل */
    .barcode-cell {
        font-family: 'Courier New', monospace;
        font-size: 0.8rem;
        color: #555;
        direction: ltr;
        display: inline-block;
        background: #f8f6f2;
        padding: 4px 14px;
        border-radius: 4px;
        border: 1px solid #e8e0d6;
        font-weight: 500;
        letter-spacing: 0.5px;
        text-align: center;
    }
    
    .barcode-cell .barcode-icon {
        color: #b8943f;
        margin-right: 4px;
        font-size: 0.75rem;
    }
    
    /* شارة الكمية */
    .badge-quantity {
        background: #eef2f7;
        color: #2c5282;
        font-weight: 600;
        padding: 4px 14px;
        border-radius: 50px;
        font-size: 0.85rem;
    }
    
    /* شارة الأيام */
    .badge-inactive {
        padding: 5px 14px;
        border-radius: 50px;
        font-weight: 600;
        font-size: 0.8rem;
        min-width: 60px;
        text-align: center;
    }
    
    .badge-inactive.severe {
        background: #fde8e8;
        color: #9b2c2c;
    }
    
    .badge-inactive.moderate {
        background: #fef3e2;
        color: #9c6b1e;
    }
    
    .badge-inactive.mild {
        background: #e8f0fe;
        color: #1a56db;
    }
    
    /* اسم المخزن */
    .warehouse-cell {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    .warehouse-cell i {
        color: #b8a99a;
        font-size: 0.9rem;
    }
    
    /* =============================================
       كروت الإحصائيات - ألوان باستيل هادئة
       ============================================= */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        padding: 1.5rem 2rem;
        background: #fcfaf8;
        border-bottom: 1px solid #f0ede8;
    }
    
    .stat-card {
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        border: none;
        color: #2d3748;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }
    
    .stat-card::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 3px;
        border-radius: 0 0 12px 12px;
        opacity: 0.6;
    }
    
    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    }
    
    .stat-card .stat-icon {
        font-size: 2rem;
        display: block;
        margin-bottom: 0.5rem;
    }
    
    .stat-card .number {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.2;
        display: block;
        color: #1a202c;
    }
    
    .stat-card .label {
        font-size: 0.8rem;
        font-weight: 500;
        opacity: 0.75;
        display: block;
        margin-top: 2px;
        color: #4a5568;
    }
    
    .stat-card .sub {
        font-size: 0.7rem;
        opacity: 0.6;
        display: block;
        margin-top: 1px;
        color: #718096;
    }
    
    /* ألوان باستيل هادئة */
    .stat-card.gold {
        background: #fefcf0;
        border: 1px solid #f0e6c8;
    }
    .stat-card.gold::after { background: #d4a857; }
    .stat-card.gold .number { color: #b8943f; }
    
    .stat-card.red {
        background: #fdf6f6;
        border: 1px solid #f0d6d6;
    }
    .stat-card.red::after { background: #c0392b; }
    .stat-card.red .number { color: #a93226; }
    
    .stat-card.blue {
        background: #f0f7fb;
        border: 1px solid #d0e4f0;
    }
    .stat-card.blue::after { background: #2e86c1; }
    .stat-card.blue .number { color: #1a5276; }
    
    .stat-card.orange {
        background: #fdf6f0;
        border: 1px solid #f0ddd0;
    }
    .stat-card.orange::after { background: #d35400; }
    .stat-card.orange .number { color: #a04000; }
    
    .stat-card.teal {
        background: #f0f8f7;
        border: 1px solid #d0ece8;
    }
    .stat-card.teal::after { background: #0e7c6b; }
    .stat-card.teal .number { color: #0a5c4f; }
    
    .stat-card.green {
        background: #f0f8f0;
        border: 1px solid #d0ecd6;
    }
    .stat-card.green::after { background: #27ae60; }
    .stat-card.green .number { color: #1a7a42; }
    
    .stat-card.purple {
        background: #f5f0f8;
        border: 1px solid #e0d6ec;
    }
    .stat-card.purple::after { background: #6c3483; }
    .stat-card.purple .number { color: #4a235a; }
    
    .stat-card.pink {
        background: #fdf0f5;
        border: 1px solid #f0d6e6;
    }
    .stat-card.pink::after { background: #b03a6e; }
    .stat-card.pink .number { color: #872d55; }
    
    /* منطقة الملخص */
    .summary-area {
        padding: 1.25rem 2rem;
        background: #fcfaf8;
        border-top: 1px solid #f0ede8;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
    }
    
    .summary-item {
        text-align: center;
        padding: 0.5rem;
    }
    
    .summary-item .number {
        font-size: 1.6rem;
        font-weight: 800;
        color: #1a1a1a;
        line-height: 1.2;
    }
    
    .summary-item .label {
        font-size: 0.75rem;
        color: #888;
        font-weight: 500;
        margin-top: 2px;
    }
    
    .summary-item .number.gold { color: #b8943f; }
    .summary-item .number.red { color: #a93226; }
    .summary-item .number.blue { color: #1a5276; }
    .summary-item .number.green { color: #1a7a42; }
    .summary-item .number.purple { color: #4a235a; }
    .summary-item .number.teal { color: #0a5c4f; }
    
    /* التوصيات */
    .recommendations {
        padding: 1.25rem 2rem;
        background: #fefcf5;
        border-top: 2px solid #e8dcc8;
        display: flex;
        align-items: center;
        gap: 2rem;
        flex-wrap: wrap;
    }
    
    .recommendations .icon {
        font-size: 2rem;
        color: #b8943f;
    }
    
    .recommendations ul {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
    }
    
    .recommendations ul li {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.9rem;
        color: #4a4a4a;
    }
    
    .recommendations ul li i {
        color: #b8943f;
        font-size: 0.8rem;
    }
    
    /* حالة فارغة */
    .empty-state {
        padding: 4rem 2rem;
        text-align: center;
    }
    
    .empty-state i {
        font-size: 3.5rem;
        color: #68d391;
        display: block;
        margin-bottom: 1rem;
    }
    
    .empty-state h5 {
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 0.5rem;
    }
    
    .empty-state p {
        color: #888;
        margin: 0;
    }
    
    /* =============================================
       شريط التقدم التحليلي
       ============================================= */
    .progress-wrapper {
        padding: 0.75rem 2rem;
        background: #fcfaf8;
        border-top: 1px solid #f0ede8;
    }
    
    .progress-wrapper .legend {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }
    
    .progress-wrapper .legend small {
        color: #888;
        font-size: 0.75rem;
    }
    
    .progress-bar-custom {
        display: flex;
        gap: 3px;
        height: 12px;
        border-radius: 6px;
        overflow: hidden;
        background: #f0ede8;
    }
    
    .progress-bar-custom .segment {
        height: 100%;
        transition: width 1s ease;
        border-radius: 6px;
    }
    
    .progress-bar-custom .segment.severe {
        background: #e53e3e;
    }
    
    .progress-bar-custom .segment.moderate {
        background: #ed8936;
    }
    
    .progress-bar-custom .segment.mild {
        background: #4299e1;
    }
    
    .progress-labels {
        display: flex;
        justify-content: space-between;
        margin-top: 4px;
    }
    
    .progress-labels small {
        color: #999;
        font-size: 0.65rem;
    }
    
    /* التجاوب */
    @media (max-width: 768px) {
        .report-header {
            flex-direction: column;
            align-items: stretch;
            text-align: center;
            padding: 1.2rem;
        }
        
        .filter-area {
            padding: 1rem;
        }
        
        .filter-area .row > div {
            margin-bottom: 0.5rem;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            padding: 1rem;
            gap: 0.75rem;
        }
        
        .stat-card {
            padding: 0.75rem;
        }
        
        .stat-card .number {
            font-size: 1.4rem;
        }
        
        .stat-card .stat-icon {
            font-size: 1.5rem;
        }
        
        .summary-area {
            grid-template-columns: repeat(2, 1fr);
            padding: 1rem;
        }
        
        .recommendations {
            flex-direction: column;
            align-items: stretch;
            text-align: center;
            padding: 1rem;
        }
        
        .recommendations ul {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .table-dormant {
            font-size: 0.8rem;
        }
        
        .table-dormant thead th,
        .table-dormant tbody td {
            padding: 0.5rem 0.6rem;
        }
        
        .badge-inactive {
            font-size: 0.7rem;
            padding: 3px 10px;
            min-width: 45px;
        }
        
        .progress-wrapper {
            padding: 0.5rem 1rem;
        }
        
        .progress-wrapper .legend {
            flex-direction: column;
            gap: 4px;
            text-align: center;
        }
    }
</style>

<div class="container py-4">

    <!-- =============================================
    رأس التقرير
    ============================================= -->
    <div class="report-card">
        <div class="report-header">
            <div class="report-title">
                <div class="icon-wrap">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <h2>📊 تقرير الأصناف الراكدة</h2>
                    <small class="text-muted" style="font-size: 0.85rem;">
                        الأصناف التي لم تشهد أي حركة مخزنية خلال الفترة المحددة
                    </small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge-days">
                    <i class="bi bi-calendar3"></i>
                    <?php echo e($minDays); ?> يوم بدون حركة
                </span>
                <span class="badge bg-light text-dark border px-3 py-2" style="border-radius:50px; font-size:0.85rem;">
                    <i class="bi bi-box-seam me-1"></i>
                    <?php echo e($dormantProducts->count()); ?> صنف
                </span>
            </div>
        </div>

        <!-- =============================================
        كروت الإحصائيات - ألوان باستيل هادئة
        ============================================= -->
        <?php if($dormantProducts->count() > 0): ?>
        <div class="stats-grid">
            <div class="stat-card gold">
                <span class="stat-icon">📦</span>
                <span class="number"><?php echo e($dormantProducts->count()); ?></span>
                <span class="label">إجمالي الرواكد</span>
                <span class="sub">صنف راكد</span>
            </div>
            
            <div class="stat-card red">
                <span class="stat-icon">⏳</span>
                <span class="number"><?php echo e($dormantProducts->max('days_inactive') ?? 0); ?></span>
                <span class="label">أقصى أيام</span>
                <span class="sub">بدون حركة</span>
            </div>
            
            <div class="stat-card blue">
                <span class="stat-icon">🏢</span>
                <span class="number"><?php echo e($dormantProducts->pluck('warehouse_name')->unique()->count()); ?></span>
                <span class="label">المخازن المتأثرة</span>
                <span class="sub">مخزن</span>
            </div>
            
            <div class="stat-card orange">
                <span class="stat-icon">🔥</span>
                <span class="number"><?php echo e($dormantProducts->where('days_inactive', '>=', 180)->count()); ?></span>
                <span class="label">تجاوز 180 يوم</span>
                <span class="sub">حرجة</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- =============================================
        منطقة الفلتر
        ============================================= -->
        <div class="filter-area">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">
                        <i class="bi bi-building me-1"></i> المخزن
                    </label>
                    <select name="warehouse_id" class="form-select">
                        <option value="">جميع المخازن</option>
                        <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($warehouse->id); ?>" 
                                <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                <?php echo e($warehouse->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">
                        <i class="bi bi-clock me-1"></i> الحد الأدنى للأيام
                    </label>
                    <input type="number" name="min_days" class="form-control" 
                           value="<?php echo e(request('min_days', 90)); ?>" min="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label">
                        <i class="bi bi-sort-down me-1"></i> الترتيب حسب
                    </label>
                    <select name="sort_by" class="form-select">
                        <option value="days_desc" <?php echo e(request('sort_by') == 'days_desc' ? 'selected' : ''); ?>>الأكثر ركوداً</option>
                        <option value="days_asc" <?php echo e(request('sort_by') == 'days_asc' ? 'selected' : ''); ?>>الأقل ركوداً</option>
                        <option value="name" <?php echo e(request('sort_by') == 'name' ? 'selected' : ''); ?>>اسم الصنف</option>
                        <option value="quantity" <?php echo e(request('sort_by') == 'quantity' ? 'selected' : ''); ?>>الكمية</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">
                        <i class="bi bi-search me-1"></i> بحث
                    </label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="اسم الصنف..." value="<?php echo e(request('search')); ?>">
                </div>
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-filter flex-grow-1">
                            <i class="bi bi-search"></i> بحث
                        </button>
                        
                        <a href="<?php echo e(route('dormant_products.report')); ?>" class="btn-reset" title="إعادة تعيين">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- =============================================
        الجدول - مع عمود منفصل للباركود
        ============================================= -->
        <div style="overflow-x: auto;">
            <table class="table-dormant table DataTable">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th style="min-width:180px;">الصنف</th>
                        <th style="width:180px;">الباركود</th>
                        <th style="width:160px;">المخزن</th>
                        <th style="width:100px; text-align:center;">الرصيد</th>
                        <th style="width:130px; text-align:center;">آخر حركة</th>
                        <th style="width:120px; text-align:center;">عدد الأيام</th>
                        <th style="width:130px; text-align:center;">تاريخ الإنشاء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $dormantProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($index + 1); ?></td>
                        <td>
                            <div class="product-cell">
                                <span class="name"><?php echo e($product->product_name); ?></span>
                            </div>
                        </td>
                        <td>
                            <?php
                                $barcode = null;
                                try {
                                    $prod = \App\Models\Product::find($product->product_id);
                                    if ($prod && $prod->barcodes) {
                                        if (is_string($prod->barcodes)) {
                                            $barcodes = json_decode($prod->barcodes, true);
                                            $barcode = is_array($barcodes) ? ($barcodes[0] ?? null) : null;
                                        } elseif (is_array($prod->barcodes)) {
                                            $barcode = $prod->barcodes[0] ?? null;
                                        }
                                    }
                                } catch (\Exception $e) {
                                    $barcode = null;
                                }
                            ?>
                            <?php if($barcode): ?>
                                <span class="barcode-cell">
                                    <?php echo e($barcode); ?>

                                </span>
                            <?php else: ?>
                                <span class="text-muted" style="font-size:0.75rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="warehouse-cell">
                                <i class="bi bi-building"></i>
                                <span><?php echo e($product->warehouse_name); ?></span>
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge-quantity">
                                <?php echo e(number_format($product->total_stock ?? 0, 2)); ?>

                            </span>
                        </td>
                        <td style="text-align:center;">
                            <?php if($product->last_movement_date): ?>
                                <?php echo e(\Carbon\Carbon::parse($product->last_movement_date)->format('Y-m-d')); ?>

                            <?php else: ?>
                                <span class="text-muted" style="font-size:0.8rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;">
                            <?php
                                $badgeClass = $product->days_inactive >= 180 ? 'severe' : 
                                             ($product->days_inactive >= 120 ? 'moderate' : 'mild');
                            ?>
                            <span class="badge-inactive <?php echo e($badgeClass); ?>">
                                <?php echo e($product->days_inactive); ?> يوم
                            </span>
                        </td>
                        <td style="text-align:center; font-size:0.85rem; color:#666;">
                            <?php echo e(\Carbon\Carbon::parse($product->product_created_at)->format('Y-m-d')); ?>

                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="bi bi-check-circle-fill"></i>
                                <h5>🎉 لا توجد أصناف راكدة</h5>
                                <p>جميع الأصناف نشطة وتمتلك حركة مخزنية خلال الـ <?php echo e($minDays); ?> يوماً الماضية</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- =============================================
        الملخص
        ============================================= -->
        <?php if($dormantProducts->count() > 0): ?>
        <div class="summary-area">
            <div class="summary-item">
                <div class="number gold"><?php echo e($dormantProducts->count()); ?></div>
                <div class="label">📦 إجمالي الأصناف الراكدة</div>
            </div>
            <div class="summary-item">
                <div class="number red"><?php echo e($dormantProducts->max('days_inactive') ?? 0); ?></div>
                <div class="label">⏳ أعلى عدد أيام بدون حركة</div>
            </div>
            <div class="summary-item">
                <div class="number blue"><?php echo e($dormantProducts->pluck('warehouse_name')->unique()->count()); ?></div>
                <div class="label">🏢 المخازن المتأثرة</div>
            </div>
            <div class="summary-item">
                <div class="number purple"><?php echo e($dormantProducts->where('days_inactive', '>=', 180)->count()); ?></div>
                <div class="label">🔴 أصناف تجاوزت 180 يوم</div>
            </div>
            <div class="summary-item">
                <div class="number teal"><?php echo e(number_format($dormantProducts->sum('total_stock'), 2)); ?></div>
                <div class="label">📊 إجمالي الكمية الراكدة</div>
            </div>
        </div>

        <!-- =============================================
        شريط التقدم التحليلي
        ============================================= -->
        <div class="progress-wrapper">
            <div class="legend">
                <small>📈 توزيع الرواكد حسب شدة الركود</small>
                <small>
                    <span style="color:#e53e3e;">●</span> حرجة 
                    <span style="color:#ed8936;">●</span> متوسطة 
                    <span style="color:#4299e1;">●</span> تنبيه
                </small>
            </div>
            <div class="progress-bar-custom">
                <?php
                    $total = $dormantProducts->count();
                    $severe = $dormantProducts->where('days_inactive', '>=', 180)->count();
                    $moderate = $dormantProducts->where('days_inactive', '>=', 120)->where('days_inactive', '<', 180)->count();
                    $mild = $dormantProducts->where('days_inactive', '>=', 90)->where('days_inactive', '<', 120)->count();
                    
                    $severePercent = $total > 0 ? ($severe / $total) * 100 : 0;
                    $moderatePercent = $total > 0 ? ($moderate / $total) * 100 : 0;
                    $mildPercent = $total > 0 ? ($mild / $total) * 100 : 0;
                ?>
                
                <?php if($severePercent > 0): ?>
                    <div class="segment severe" style="width: <?php echo e($severePercent); ?>%;" 
                         title="<?php echo e($severe); ?> صنف حرجة (أكثر من 180 يوم)"></div>
                <?php endif; ?>
                
                <?php if($moderatePercent > 0): ?>
                    <div class="segment moderate" style="width: <?php echo e($moderatePercent); ?>%;" 
                         title="<?php echo e($moderate); ?> صنف متوسطة (120-180 يوم)"></div>
                <?php endif; ?>
                
                <?php if($mildPercent > 0): ?>
                    <div class="segment mild" style="width: <?php echo e($mildPercent); ?>%;" 
                         title="<?php echo e($mild); ?> صنف تنبيه (90-120 يوم)"></div>
                <?php endif; ?>
            </div>
            <div class="progress-labels">
                <small><?php echo e($severe); ?> حرجة</small>
                <small><?php echo e($moderate); ?> متوسطة</small>
                <small><?php echo e($mild); ?> تنبيه</small>
            </div>
        </div>

        <!-- =============================================
        التوصيات
        ============================================= -->
        <div class="recommendations">
            <div class="icon">💡</div>
            <ul>
                <li><i class="bi bi-check-circle-fill"></i> راجع الأصناف التي تجاوزت 180 يوم</li>
                <li><i class="bi bi-percent"></i> فكر في عروض تخفيضات لتصريف المخزون</li>
                <li><i class="bi bi-arrow-return-left"></i> تواصل مع الموردين لإرجاع الأصناف</li>
                <li><i class="bi bi-bar-chart"></i> حلل أسباب الركود لتجنبها مستقبلاً</li>
            </ul>
        </div>
        <?php endif; ?>

    </div><!-- /report-card -->

</div><!-- /container -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    // تأثير ظهور تدريجي للبطاقات
    const cards = document.querySelectorAll('.stat-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 + (index * 80));
    });
});
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/dormant_products.blade.php ENDPATH**/ ?>