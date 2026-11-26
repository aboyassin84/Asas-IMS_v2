

<?php $__env->startSection('title', 'تقرير الحركات المخزنية'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container-fluid">
        <div class="col-lg-12 col-md-10 mx-auto">
            <div class="card shadow-lg border-0">
                <!-- العنوان + زر الطباعة -->
                <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-3">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-chart-line fa-2x me-3"></i>
                        <h4 class="mb-0 fw-bold">📊 تقرير الحركات المخزنية</h4>
                    </div>
                    <div class="d-flex gap-2">
                        <button onclick="printStockMovements()" class="btn btn-light btn-sm d-flex align-items-center">
                            <i class="fas fa-print me-2"></i> طباعة
                        </button>

                    </div>
                </div>

                <div class="card-body" id="container">
                    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                    <!-- إحصائيات سريعة -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-info text-white shadow-sm">
                                <div class="card-body py-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-boxes fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-0">إجمالي الحركات</h6>
                                            <h4 class="mb-0 fw-bold"><?php echo e($movementsCount); ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white shadow-sm">
                                <div class="card-body py-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-arrow-up fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-0">حركات الإضافة</h6>
                                            <h4 class="mb-0 fw-bold"><?php echo e($inCount); ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white shadow-sm">
                                <div class="card-body py-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-arrow-down fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-0">حركات الصرف</h6>
                                            <h4 class="mb-0 fw-bold"><?php echo e($outCount); ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white shadow-sm">
                                <div class="card-body py-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-warehouse fa-2x me-3"></i>
                                        <div>
                                            <h6 class="mb-0">المخازن</h6>
                                            <h4 class="mb-0 fw-bold"><?php echo e($userWarehouses->count()); ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- نموذج الفلترة -->
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-light py-3">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="fas fa-filter text-primary me-2"></i>
                                خيارات التصفية والبحث
                            </h5>
                        </div>
                        <div class="d-flex justify-content-center">
                            <div class="card-body filter-card" style="width: 100%;">
                                <form method="GET" action="<?php echo e(route('stock_movements_report.index')); ?>">
                                    <div class="row g-3 mb-3 justify-content-center">
                                        <div class="col-md-4">
                                            <div class="filter-field filter-from">
                                                <label for="from_date" class="form-label fw-semibold">
                                                    <i class="fas fa-calendar-alt me-1"></i> من تاريخ
                                                </label>
                                                <input type="date" name="from_date" id="from_date"
                                                    class="form-control"
                                                    value="<?php echo e(request('from_date', now()->startOfMonth()->toDateString())); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="filter-field filter-to">
                                                <label for="to_date" class="form-label fw-semibold">
                                                    <i class="fas fa-calendar-check me-1"></i> إلى تاريخ
                                                </label>
                                                <input type="date" name="to_date" id="to_date"
                                                    class="form-control"
                                                    value="<?php echo e(request('to_date', now()->toDateString())); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="filter-field filter-warehouse">
                                                <label for="warehouse_id" class="form-label fw-semibold">
                                                    <i class="fas fa-warehouse me-1"></i> المخزن
                                                </label>
                                                <select name="warehouse_id" id="warehouse_id" class="form-select select2 select2-manual">
                                                    <option value="">جميع المخازن</option>
                                                    <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <option value="<?php echo e($warehouse->id); ?>"
                                                            <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                                            <?php echo e($warehouse->name); ?>

                                                        </option>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-4 justify-content-center">
                                        <div class="col-md-4">
                                            <div class="filter-field filter-product">
                                                <label for="product_id" class="form-label fw-semibold">
                                                    <i class="fas fa-cube me-1"></i> الصنف / الباركود
                                                </label>
                                                <select name="product_id" id="product_id" class="form-select select2 select2-manual">
                                                    <option value="">جميع الأصناف</option>
                                                    <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <?php
                                                            $codes = is_array($product->barcodes) ? array_filter($product->barcodes) : [];
                                                            $barcode = count($codes) ? implode(' - ', $codes) : '';
                                                        ?>
                                                        <option value="<?php echo e($product->id); ?>"
                                                            data-barcode="<?php echo e($barcode); ?>"
                                                            <?php echo e(request('product_id') == $product->id ? 'selected' : ''); ?>>
                                                            <?php echo e($product->name); ?><?php if($barcode): ?> — <?php echo e($barcode); ?><?php endif; ?>
                                                        </option>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="filter-field filter-movement">
                                                <label for="movement_type" class="form-label fw-semibold">
                                                    <i class="fas fa-exchange-alt me-1"></i> نوع الحركة
                                                </label>
                                                <select name="movement_type" id="movement_type" class="form-select select2 select2-manual">
                                                <option value="">جميع الأنواع</option>
                                                <option value="initial"
                                                    <?php echo e(request('movement_type') == 'initial' ? 'selected' : ''); ?>>📥 رصيد
                                                    أول المدة</option>
                                                <option value="adjustment"
                                                    <?php echo e(request('movement_type') == 'adjustment' ? 'selected' : ''); ?>>⚖️
                                                    تصحيح جرد المخزن</option>
                                                <option value="incoming"
                                                    <?php echo e(request('movement_type') == 'incoming' ? 'selected' : ''); ?>>⬅️ تحويل
                                                    من مخزن</option>
                                                <option value="outgoing"
                                                    <?php echo e(request('movement_type') == 'outgoing' ? 'selected' : ''); ?>>➡️ تحويل
                                                    إلى مخزن</option>
                                                <option value="Sales"
                                                    <?php echo e(request('movement_type') == 'Sales' ? 'selected' : ''); ?>>💰 ف . بيع
                                                </option>
                                                <option value="Purchases"
                                                    <?php echo e(request('movement_type') == 'Purchases' ? 'selected' : ''); ?>>🛒 ف .
                                                    شراء</option>
                                                <option value="dispatch"
                                                    <?php echo e(request('movement_type') == 'dispatch' ? 'selected' : ''); ?>>📋 صرف
                                                    لأذن</option>
                                                <option value="Dispatch"
                                                    <?php echo e(request('movement_type') == 'Dispatch' ? 'selected' : ''); ?>>📄 إذن
                                                    صرف</option>
                                                <option value="Dispatch Adjustment"
                                                    <?php echo e(request('movement_type') == 'Dispatch Adjustment' ? 'selected' : ''); ?>>
                                                    ✏️ تعديل إذن صرف</option>
                                                <option value="Dispatch Reversal"
                                                    <?php echo e(request('movement_type') == 'Dispatch Reversal' ? 'selected' : ''); ?>>
                                                    🗑️ حذف إذن صرف</option>
                                                <!-- حركات مرتجعات الصرف -->
                                                <option value="Return"
                                                    <?php echo e(request('movement_type') == 'Return' ? 'selected' : ''); ?>>🔄 مرتجع
                                                    صرف</option>
                                                <option value="Return (Composite)"
                                                    <?php echo e(request('movement_type') == 'Return (Composite)' ? 'selected' : ''); ?>>
                                                    🔄 مرتجع صرف (مجمع)</option>
                                                <option value="Return Reversal"
                                                    <?php echo e(request('movement_type') == 'Return Reversal' ? 'selected' : ''); ?>>
                                                    🗑️ حذف مرتجع صرف</option>
                                                <option value="Return Reversal (Composite)"
                                                    <?php echo e(request('movement_type') == 'Return Reversal (Composite)' ? 'selected' : ''); ?>>
                                                    🗑️ حذف مرتجع صرف (مجمع)</option>
                                                <option value="Return Adjustment"
                                                    <?php echo e(request('movement_type') == 'Return Adjustment' ? 'selected' : ''); ?>>
                                                    ✏️ تعديل مرتجع صرف</option>
                                                <option value="Return Adjustment (Composite)"
                                                    <?php echo e(request('movement_type') == 'Return Adjustment (Composite)' ? 'selected' : ''); ?>>
                                                    ✏️ تعديل مرتجع صرف (مجمع)</option>
                                                <!-- نهاية حركات المرتجعات -->
                                                <option value="Custody"
                                                    <?php echo e(request('movement_type') == 'Custody' ? 'selected' : ''); ?>>👤 صرف
                                                    عهدة</option>
                                                <option value="CustodyReturn"
                                                    <?php echo e(request('movement_type') == 'CustodyReturn' ? 'selected' : ''); ?>>↩️
                                                    مرتجع عهدة</option>
                                                <option value="Purchase Return"
                                                    <?php echo e(request('movement_type') == 'Purchase Return' ? 'selected' : ''); ?>>
                                                    ↩️ مرتجع شراء</option>
                                                    <option value="Purchase Order Receipt" 
                                                        <?php echo e(request('movement_type') == 'Purchase Order Receipt' ? 'selected' : ''); ?>>
                                                        📋 إستلام أمر توريد
                                                    </option>
                                                    <option value="Project Dispatch" 
                                                        <?php echo e(request('movement_type') == 'Project Dispatch' ? 'selected' : ''); ?>>
                                                        📄 إذن صرف مشروع
                                                    </option>
                                                    <option value="Project Multi Dispatch" 
                                                        <?php echo e(request('movement_type') == 'Project Multi Dispatch' ? 'selected' : ''); ?>>
                                                        📑 إذن صرف مجمع
                                                    </option>
                                                    <option value="Project Dispatch Return" 
                                                        <?php echo e(request('movement_type') == 'Project Dispatch Return' ? 'selected' : ''); ?>>
                                                        🔄 مرتجع إذن صرف
                                                    </option>
                                            </select>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="filter-field filter-unit">
                                                <label for="project_unit_id" class="form-label fw-semibold">
                                                    <i class="fas fa-building me-1"></i> وحدة المشروع
                                                </label>
                                                <select name="project_unit_id" id="project_unit_id"
                                                    class="form-select select2 select2-manual">
                                                    <option value="">جميع الوحدات</option>
                                                    <?php $__currentLoopData = $projectUnits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <option value="<?php echo e($unit->id); ?>"
                                                            data-warehouse-id="<?php echo e($unit->warehouse_id); ?>"
                                                            <?php echo e(request('project_unit_id') == $unit->id ? 'selected' : ''); ?>>
                                                            <?php echo e($unit->unit_name); ?>

                                                        </option>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12 d-flex justify-content-center gap-3">
                                            <button type="submit" class="btn btn-primary px-4 d-flex align-items-center">
                                                <i class="fas fa-search me-2"></i> بحث وتصفية
                                            </button>
                                            <a href="<?php echo e(route('stock_movements_report.index')); ?>"
                                                class="btn btn-outline-secondary px-4 d-flex align-items-center">
                                                <i class="fas fa-redo me-2"></i>
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- الجدول -->
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="fas fa-table text-primary me-2"></i>
                                نتائج الحركات المخزنية
                                <span class="badge bg-primary ms-2"><?php echo e($movementsCount); ?></span>
                            </h5>
                            <div class="text-muted small">
                                <i class="fas fa-info-circle me-1"></i>
                                آخر تحديث: <?php echo e(now()->format('Y-m-d H:i')); ?>

                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table id="stockMovementsTable"
                                    class="table table-bordered table-hover table-striped mb-0">
                                    <thead class="table-success">
                                        <tr>
                                            <th class="text-center">#</th>
                                            <th class="text-center">التاريخ</th>
                                            <th class="text-center">المخزن</th>
                                            <th class="text-center">الحركة / الإذن</th>
                                            <th class="text-center">الصنف / الكود</th>
                                            <th class="text-center">الكمية / الوحدة</th>
                                            <th class="text-center">المورد / أمر التوريد</th>
                                            <th class="text-center">وحدة المشروع</th>
                                            <th class="text-center">المستخدم</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .card {
            border-radius: 15px;
        }

        .card-header {
            border-radius: 15px 15px 0 0 !important;
        }

        .table th {
            border-top: none;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .badge {
            font-size: 0.75rem;
            font-weight: 500;
        }

        .select2-selection {
            border-radius: 10px !important;
        }

        .filter-card .filter-field .form-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-bottom: 8px;
        }

        .filter-card .form-control,
        .filter-card .select2-container .select2-selection--single {
            height: 42px !important;
            border-radius: 10px !important;
            text-align: center;
            font-weight: 600;
            box-shadow: none !important;
        }

        .filter-card .select2-container {
            width: 100% !important;
        }

        .filter-card .select2-selection--single {
            display: flex !important;
            align-items: center;
        }

        .filter-card .select2-selection__rendered {
            flex: 1;
            float: none !important;
            text-align: center !important;
            padding: 0 28px !important;
            line-height: 40px !important;
        }

        .filter-card .select2-selection__arrow {
            height: 40px !important;
        }

        .filter-card .select2-selection__clear {
            float: none !important;
            margin: 0;
        }

        body.stock-report-page .select2-dropdown .select2-results__option {
            text-align: center !important;
        }

        body.stock-report-page .select2-dropdown .opt-line,
        .filter-card .select2-selection__rendered .opt-line {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            text-align: center;
        }

        body.stock-report-page .opt-barcode,
        .filter-card .opt-barcode {
            color: #0d6efd !important;
            background: #eaf2ff;
            border-radius: 6px;
            padding: 1px 8px;
            font-size: 0.82em;
            font-weight: 700;
            direction: ltr;
            unicode-bidi: isolate;
            letter-spacing: 0.02em;
        }

        .filter-from .form-control {
            border-color: #0d6efd;
            background: #f3f8ff;
            color: #0b5ed7;
        }

        .filter-from .form-label,
        .filter-from .form-label i {
            color: #0d6efd;
        }

        .filter-to .form-control {
            border-color: #20c997;
            background: #f1fbf7;
            color: #0f8a68;
        }

        .filter-to .form-label,
        .filter-to .form-label i {
            color: #148f6c;
        }

        .filter-warehouse .select2-selection--single {
            border-color: #198754 !important;
            background: #f2fbf6 !important;
        }

        .filter-warehouse .select2-selection__rendered,
        .filter-warehouse .form-label,
        .filter-warehouse .form-label i {
            color: #146c43 !important;
        }

        .filter-product .select2-selection--single {
            border-color: #0dcaf0 !important;
            background: #f1fcff !important;
        }

        .filter-product .select2-selection__rendered,
        .filter-product .form-label,
        .filter-product .form-label i {
            color: #087990 !important;
        }

        .filter-movement .select2-selection--single {
            border-color: #fd7e14 !important;
            background: #fff7f0 !important;
        }

        .filter-movement .select2-selection__rendered,
        .filter-movement .form-label,
        .filter-movement .form-label i {
            color: #c45c0a !important;
        }

        .filter-unit .select2-selection--single {
            border-color: #6f42c1 !important;
            background: #f7f3ff !important;
        }

        .filter-unit .select2-selection__rendered,
        .filter-unit .form-label,
        .filter-unit .form-label i {
            color: #5a32a3 !important;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }

        #stockMovementsTable {
            table-layout: fixed !important;
            width: 100% !important;
        }

        #stockMovementsTable th,
        #stockMovementsTable td {
            vertical-align: middle;
            overflow: hidden;
        }

        #stockMovementsTable th {
            white-space: nowrap;
            font-size: 0.82rem;
            padding: 10px 8px;
        }

        #stockMovementsTable td {
            max-width: 0;
            white-space: normal !important;
            word-break: break-word;
            overflow-wrap: break-word;
            padding: 8px;
        }

        #stockMovementsTable td:nth-child(1),
        #stockMovementsTable td:nth-child(2),
        #stockMovementsTable td:nth-child(6) {
            white-space: nowrap !important;
        }

        #stockMovementsTable .badge {
            white-space: nowrap;
            max-width: 100%;
        }

        #stockMovementsTable .cell-note {
            white-space: normal !important;
            overflow: visible !important;
            text-overflow: unset !important;
            max-width: 100%;
            word-break: break-all;
            line-height: 1.3;
            font-size: 0.72rem;
        }

        .cell-date {
            font-weight: 600;
            white-space: nowrap;
            letter-spacing: 0.02em;
        }

        .cell-stack {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            line-height: 1.55;
            width: 100%;
            max-width: 100%;
        }

        .cell-stack > div {
            width: 100%;
            max-width: 100%;
        }

        .cell-text,
        .cell-user {
            display: block;
            width: 100%;
            max-width: 100%;
            line-height: 1.35;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .cell-user {
            font-size: 0.82rem;
            font-weight: 600;
        }

        .cell-stack-sub {
            font-size: 0.78rem;
        }

        .dt-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding: 12px 16px 0;
        }

        .dt-toolbar-center {
            flex: 1 1 240px;
            display: flex;
            justify-content: center;
        }

        .dt-toolbar-center .dataTables_filter {
            float: none !important;
            text-align: center;
            margin: 0;
        }

        .dt-toolbar-center .dataTables_filter label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 0;
        }

        .dt-toolbar-center .dataTables_filter input {
            margin: 0 !important;
            min-width: 220px;
        }

        .dt-toolbar-right .dt-buttons .btn {
            border-radius: 8px;
        }
    </style>

    <script>
        window.stockMovementReportRows = <?php echo json_encode($reportRows, 15, 512) ?>;

        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.add('stock-report-page');

            var select2Base = {
                dir: "rtl",
                width: '100%',
                dropdownCssClass: 'filter-select-dropdown',
                language: {
                    noResults: function() {
                        return "لا توجد نتائج";
                    }
                },
                placeholder: "اختر من القائمة...",
                allowClear: true
            };

            function centeredOption(item) {
                return $('<span class="opt-line"></span>').text(item.text || '');
            }

            function productOption(item) {
                if (!item.id) {
                    return centeredOption(item);
                }
                var barcode = item.element ? (item.element.getAttribute('data-barcode') || '') : '';
                var name = item.text || '';
                if (barcode) {
                    var suffix = ' — ' + barcode;
                    if (name.slice(-suffix.length) === suffix) {
                        name = name.slice(0, -suffix.length);
                    }
                }
                var $line = $('<span class="opt-line"></span>');
                $line.append($('<span class="opt-name"></span>').text(name));
                if (barcode) {
                    $line.append($('<span class="opt-barcode"></span>').text(barcode));
                }
                return $line;
            }

            function initReportSelect2() {
                $('.select2-manual').each(function() {
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).select2('destroy');
                    }
                });

                $('.select2-manual').not('#product_id').select2($.extend({}, select2Base, {
                    templateResult: centeredOption,
                    templateSelection: centeredOption
                }));

                $('#product_id').select2($.extend({}, select2Base, {
                    templateResult: productOption,
                    templateSelection: productOption
                }));
            }

            function filterUnitsByWarehouse() {
                var $unitSelect = $('#project_unit_id');
                if (!$unitSelect.length) {
                    return;
                }
                var warehouseId = String($('#warehouse_id').val() || '');
                var current = String($unitSelect.val() || '');
                var stillValid = false;

                $unitSelect.find('option').each(function() {
                    var optionWarehouse = String(this.getAttribute('data-warehouse-id') || '');
                    var isAll = !this.value;
                    var show = isAll || !warehouseId || optionWarehouse === warehouseId;
                    this.hidden = !show;
                    this.disabled = !show;
                    if (show && this.value && this.value === current) {
                        stillValid = true;
                    }
                });

                if (warehouseId && current && !stillValid) {
                    $unitSelect.val('').trigger('change.select2');
                }

                if ($unitSelect.hasClass('select2-hidden-accessible')) {
                    $unitSelect.select2('destroy');
                }
                $unitSelect.select2($.extend({}, select2Base, {
                    templateResult: function(item) {
                        if (item.element && item.element.hidden) {
                            return null;
                        }
                        return centeredOption(item);
                    },
                    templateSelection: centeredOption
                }));
            }

            if (window.jQuery) {
                $(function() {
                    setTimeout(function() {
                        initReportSelect2();
                        filterUnitsByWarehouse();
                        $('#warehouse_id').on('change', filterUnitsByWarehouse);
                    }, 0);
                });
            } else {
                setTimeout(initReportSelect2, 0);
            }

            var packedRows = window.stockMovementReportRows || [];
            var displayRows = packedRows.map(function(row) { return row.display; });
            window.stockMovementExcelRows = packedRows.map(function(row) { return row.excel; });

            if ($.fn.DataTable && !$.fn.DataTable.isDataTable('#stockMovementsTable')) {
                $('#stockMovementsTable').DataTable({
                    data: displayRows,
                    deferRender: true,
                    autoWidth: false,
                    pageLength: 50,
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
                    columns: [
                        { width: '3%' },
                        { width: '7%' },
                        { width: '12%' },
                        { width: '16%' },
                        { width: '18%' },
                        { width: '8%' },
                        { width: '16%' },
                        { width: '10%' },
                        { width: '10%' }
                    ],
                    columnDefs: [{
                        targets: '_all',
                        className: 'text-center align-middle',
                        render: function(data, type) {
                            if (type === 'filter' || type === 'sort') {
                                var tmp = document.createElement('div');
                                tmp.innerHTML = data == null ? '' : String(data);
                                return tmp.textContent || tmp.innerText || '';
                            }
                            return data;
                        }
                    }],
                    language: {
                        lengthMenu: "عرض _MENU_ بالصفحة",
                        zeroRecords: "لا توجد حركات مخزنية",
                        info: "عرض _START_ إلى _END_ من أصل _TOTAL_ سجل",
                        infoEmpty: "لا توجد سجلات متاحة",
                        paginate: {
                            first: "الأولى",
                            last: "الأخيرة",
                            next: "التالية",
                            previous: "السابقة"
                        },
                        search: "",
                        searchPlaceholder: "اكتب للبحث..."
                    },
                    dom: '<"dt-toolbar"<"dt-toolbar-left"l><"dt-toolbar-center"f><"dt-toolbar-right"B>>rt<"bottom-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 px-3 pb-3"ip>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        title: 'تقرير الحركات المخزنية',
                        filename: 'تقرير_الحركات_المخزنية',
                        footer: false,
                        customizeData: function(data) {
                            data.header = [
                                '#', 'التاريخ', 'المخزن', 'الحركة المخزنية', 'رقم الإذن',
                                'الكود', 'الصنف', 'الوحدة', 'الكمية', 'المورد',
                                'رقم أمر التوريد', 'وحدة المشروع', 'المستخدم'
                            ];
                            data.body = (window.stockMovementExcelRows || []).map(function(row) {
                                return row.map(function(value) {
                                    return value == null ? '' : String(value);
                                });
                            });
                            data.footer = null;
                        }
                    }]
                });
            }

            // إضافة تأثيرات للبطاقات
            $('.card').hover(function() {
                $(this).css('transform', 'translateY(-5px)');
            }, function() {
                $(this).css('transform', 'translateY(0)');
            });
        });


        function printStockMovements() {
            const printWindow = window.open('', '_blank', 'width=1200,height=600');
            const rows = (window.stockMovementReportRows || []).map(function(row) {
                return row.display || row;
            });
            const tableContent = '<table><thead>' +
                document.querySelector('#stockMovementsTable thead').innerHTML +
                '</thead><tbody>' +
                rows.map(function(row) {
                    return '<tr>' + row.map(function(cell) {
                        return '<td>' + cell + '</td>';
                    }).join('') + '</tr>';
                }).join('') +
                '</tbody></table>';

            const printContent = `
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>تقرير الحركات المخزنية</title>
            <style>
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                    margin: 0; 
                    padding: 20px; 
                    direction: rtl; 
                    background: #f8f9fa;
                }
                .header { 
                    text-align: center; 
                    margin-bottom: 30px; 
                    padding: 20px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    border-radius: 10px;
                }
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    font-size: 12px; 
                    background: white;
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                th, td { 
                    border: 1px solid #dee2e6; 
                    padding: 8px; 
                    text-align: center; 
                }
                th { 
                    background-color: #28a745; 
                    color: white;
                    font-weight: bold;
                }
                tr:nth-child(even) {
                    background-color: #f8f9fa;
                }
                .badge { 
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 11px;
                }
                @media print {
                    body { margin: 0; background: white; }
                    .header { background: #667eea !important; -webkit-print-color-adjust: exact; }
                    th { background: #28a745 !important; -webkit-print-color-adjust: exact; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>📊 تقرير الحركات المخزنية</h1>
                <p>تاريخ التقرير: <?php echo e(now()->format('Y-m-d H:i')); ?></p>
            </div>
            ${tableContent}
            <div style="margin-top: 30px; text-align: center; color: #6c757d; font-size: 12px;">
                <p>تم إنشاء التقرير تلقائياً من نظام إدارة المخزون</p>
            </div>
            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(() => window.close(), 1000);
                };
            <\/script>
        </body>
        </html>
    `;

            printWindow.document.open();
            printWindow.document.write(printContent);
            printWindow.document.close();
        }
    </script>

    <!-- إضافة Font Awesome للأيقونات -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/stock_movements_report.blade.php ENDPATH**/ ?>