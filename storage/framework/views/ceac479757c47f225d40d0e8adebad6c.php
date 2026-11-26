

<?php $__env->startSection('title', 'مقارنة أرصدة المخازن مع الوحدات'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-balance-scale me-2"></i> مقارنة أرصدة المخازن مع الوحدات</h4>
                    <small class="opacity-75">مقارنة المخزون الفعلي في المخازن مع المخزون الموزع على الوحدات</small>
                </div>
                <div>
                    <button class="btn btn-light" onclick="window.print()">
                        <i class="fas fa-print me-2"></i> طباعة
                    </button>
                </div>
            </div>
        </div>

        <div class="card-body">
            <!-- فلترة -->
            <div class="card border-primary mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i> فلترة التقرير</h5>
                </div>
                <div class="card-body">
                    <form id="filterForm">
                        <?php echo csrf_field(); ?>
                        <div class="row g-3 align-items-end justify-content-center">
                            <div class="col-md-2">
                                <div class="filter-field filter-warehouse">
                                <label class="form-label fw-bold" for="warehouse_filter">
                                    <i class="fas fa-warehouse me-1"></i> المخزن
                                </label>
                                <select id="warehouse_filter" class="form-control select2 select2-manual" style="width: 100%;">
                                    <option value="">جميع المخازن</option>
                                    <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($warehouse->id); ?>" <?php echo e($filters['warehouse_id'] == $warehouse->id ? 'selected' : ''); ?>>
                                            <?php echo e($warehouse->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="filter-field filter-category">
                                <label class="form-label fw-bold" for="category_filter">
                                    <i class="fas fa-tags me-1"></i> القسم
                                </label>
                                <select id="category_filter" class="form-control select2 select2-manual" style="width: 100%;">
                                    <option value="">جميع الأقسام</option>
                                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($category->id); ?>" <?php echo e($filters['category_id'] == $category->id ? 'selected' : ''); ?>>
                                            <?php echo e($category->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="filter-field filter-type">
                                <label class="form-label fw-bold" for="product_type_filter">
                                    <i class="fas fa-cubes me-1"></i> نوع المنتج
                                </label>
                                <select id="product_type_filter" class="form-control select2 select2-manual">
                                    <option value="">الكل</option>
                                    <option value="commodity">سلعي فقط</option>
                                    <option value="non_commodity">غير سلعي فقط</option>
                                </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="filter-field filter-product">
                                <label class="form-label fw-bold" for="product_filter">
                                    <i class="fas fa-box me-1"></i> الصنف / الباركود
                                </label>
                                <select id="product_filter" class="form-control select2 select2-manual" style="width: 100%;">
                                    <option value="">جميع الأصناف</option>
                                </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary flex-fill" id="applyFilters">
                                        <i class="fas fa-search me-1"></i> عرض التقرير
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="resetFilters">
                                        <i class="fas fa-redo me-1"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- في قسم الفلترة، عدل HTML -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="show_differences_only" 
                   <?php echo e($filters['show_differences_only'] ? 'checked' : ''); ?>>
            <label class="form-check-label" for="show_differences_only">
                <i class="fas fa-exclamation-triangle me-1"></i> عرض المنتجات ذات الفروق فقط
                <small class="text-muted d-block">(يخفي المنتجات المتطابقة)</small>
            </label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="show_zero_only"
                   <?php echo e($filters['show_zero_only'] ? 'checked' : ''); ?>>
            <label class="form-check-label" for="show_zero_only">
                <i class="fas fa-database me-1"></i> عرض المنتجات التي ليس لها رصيد في الوحدات فقط
                <small class="text-muted d-block">(يوجد مخزون في المخازن فقط)</small>
            </label>
        </div>
    </div>
</div>
                    </form>
                </div>
            </div>

            <!-- إحصائيات سريعة -->
            <div id="quickStats" class="row mb-4" style="display: none;"></div>

            <!-- التقرير -->
            <div id="reportContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                    <h5 class="mt-3 text-primary">جاري تحميل التقرير...</h5>
                    <p class="text-muted">يتم تحليل ومقارنة بيانات المخازن والوحدات</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Style -->
<style>
.filter-field .form-label {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-bottom: 8px;
}
.filter-field .form-control,
.filter-field .select2-container .select2-selection--single {
    height: 42px !important;
    border-radius: 10px !important;
    text-align: center;
    font-weight: 600;
    box-shadow: none !important;
}
.filter-field .select2-container { width: 100% !important; }
.filter-field .select2-selection--single {
    display: flex !important;
    align-items: center;
}
.filter-field .select2-selection__rendered {
    flex: 1;
    float: none !important;
    text-align: center !important;
    padding: 0 28px !important;
    line-height: 40px !important;
}
.filter-field .select2-selection__arrow { height: 40px !important; }
body.compare-stocks-page .select2-dropdown .select2-results__option {
    text-align: center !important;
}
body.compare-stocks-page .select2-dropdown .opt-line,
.filter-field .select2-selection__rendered .opt-line {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    text-align: center;
}
body.compare-stocks-page .opt-barcode,
.filter-field .opt-barcode {
    color: #0d6efd !important;
    background: #eaf2ff;
    border-radius: 6px;
    padding: 1px 8px;
    font-size: 0.82em;
    font-weight: 700;
    direction: ltr;
    unicode-bidi: isolate;
}
.filter-warehouse .select2-selection--single { border-color: #198754 !important; background: #f2fbf6 !important; }
.filter-warehouse .select2-selection__rendered,
.filter-warehouse .form-label,
.filter-warehouse .form-label i { color: #146c43 !important; }
.filter-category .select2-selection--single { border-color: #6f42c1 !important; background: #f7f3ff !important; }
.filter-category .select2-selection__rendered,
.filter-category .form-label,
.filter-category .form-label i { color: #5a32a3 !important; }
.filter-type .select2-selection--single { border-color: #0dcaf0 !important; background: #f1fcff !important; }
.filter-type .select2-selection__rendered,
.filter-type .form-label,
.filter-type .form-label i { color: #087990 !important; }
.filter-product .select2-selection--single { border-color: #fd7e14 !important; background: #fff7f0 !important; }
.filter-product .select2-selection__rendered,
.filter-product .form-label,
.filter-product .form-label i { color: #c45c0a !important; }

.table th {
    background-color: #2c3e50;
    color: white;
    text-align: center;
    vertical-align: middle;
    position: sticky;
    top: 0;
    z-index: 10;
}

.table td {
    vertical-align: middle;
}

.difference-positive {
    color: #198754;
    font-weight: bold;
    background-color: #f0f9f0;
}

.difference-negative {
    color: #dc3545;
    font-weight: bold;
    background-color: #fff5f5;
}

.difference-zero {
    color: #6c757d;
    font-weight: bold;
    background-color: #f8f9fa;
}

.status-badge {
    font-size: 0.85em;
    padding: 4px 8px;
    border-radius: 4px;
}

.status-match {
    background-color: #28a745;
    color: white;
}

.status-warehouse-higher {
    background-color: #ffc107;
    color: #212529;
}

.status-units-higher {
    background-color: #dc3545;
    color: white;
}

.stat-card {
    transition: transform 0.2s;
    border-radius: 10px;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.unit-detail-row {
    background-color: #f8f9fa;
    border-left: 4px solid #6c757d;
}

.product-details {
    max-height: 200px;
    overflow-y: auto;
    background-color: #f8f9fa;
    border-radius: 5px;
    padding: 10px;
    margin-top: 5px;
    font-size: 0.9em;
}

.unit-item {
    padding: 3px 0;
    border-bottom: 1px solid #dee2e6;
}

.unit-item:last-child {
    border-bottom: none;
}

/* تلوين المنتجات السلعية */
.commodity-row {
    background-color: #e8f5e9 !important;  /* أخضر فاتح */
    transition: background-color 0.3s;
}

.commodity-row:hover {
    background-color: #c8e6c9 !important;  /* أخضر أغمق قليلاً عند المرور */
}

/* تلوين المنتجات غير السلعية */
.non-commodity-row {
    background-color: #fff3e0 !important;  /* برتقالي فاتح */
    transition: background-color 0.3s;
}

.non-commodity-row:hover {
    background-color: #ffe0b2 !important;  /* برتقالي أغمق قليلاً عند المرور */
}

/* تحسين ظهور النص في الصفوف الملونة */
.commodity-row td,
.non-commodity-row td {
    color: #2c3e50;
}

/* تنسيق صف تفاصيل الوحدات */
.unit-details-row {
    background-color: #f8f9fa;
}

.unit-details-row td {
    padding: 0 !important;
}

.unit-details-row .card {
    border-radius: 8px;
    transition: transform 0.2s;
}

.unit-details-row .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1) !important;
}

/* تنسيق badge نوع المنتج */
.badge.bg-success {
    background-color: #28a745 !important;
}

.badge.bg-warning {
    background-color: #ffc107 !important;
}

/* إضافة أيقونة للتمييز */
.commodity-row td:first-child::before {
    content: "🟢";
    margin-left: 5px;
    font-size: 12px;
    opacity: 0.7;
}

.non-commodity-row td:first-child::before {
    content: "🟠";
    margin-left: 5px;
    font-size: 12px;
    opacity: 0.7;
}
@media print {
    .card-header, .btn, .form-check, #filterForm, #quickStats .btn {
        display: none !important;
    }
    
    .table {
        font-size: 12px;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
var select2Base = {
    dir: 'rtl',
    width: '100%',
    dropdownCssClass: 'filter-select-dropdown',
    language: {
        noResults: function() { return 'لا توجد نتائج'; }
    },
    placeholder: 'اختر...',
    allowClear: true
};

function centeredOption(item) {
    return window.jQuery('<span class="opt-line"></span>').text(item.text || '');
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
    var $line = window.jQuery('<span class="opt-line"></span>');
    $line.append(window.jQuery('<span class="opt-name"></span>').text(name));
    if (barcode) {
        $line.append(window.jQuery('<span class="opt-barcode"></span>').text(barcode));
    }
    return $line;
}

function initCompareSelect2(includeProduct) {
    var $jq = window.jQuery;
    if (!$jq || !$jq.fn.select2) {
        return;
    }
    var $targets = includeProduct ? $jq('.select2-manual') : $jq('.select2-manual').not('#product_filter');
    $targets.each(function() {
        if ($jq(this).hasClass('select2-hidden-accessible')) {
            $jq(this).select2('destroy');
        }
    });
    $jq('.select2-manual').not('#product_filter').select2($jq.extend({}, select2Base, {
        templateResult: centeredOption,
        templateSelection: centeredOption
    }));
    if (includeProduct) {
        initProductSelect2();
    }
}

function initProductSelect2() {
    var $jq = window.jQuery;
    if (!$jq || !$jq.fn.select2) {
        return;
    }
    var $el = $jq('#product_filter');
    if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
    }
    $el.select2($jq.extend({}, select2Base, {
        templateResult: productOption,
        templateSelection: productOption
    }));
}

function productBarcodeText(barcodes) {
    if (!barcodes) {
        return '';
    }
    if (Array.isArray(barcodes)) {
        return barcodes.filter(Boolean).join(' - ');
    }
    if (typeof barcodes === 'string') {
        try {
            var parsed = JSON.parse(barcodes);
            if (Array.isArray(parsed)) {
                return parsed.filter(Boolean).join(' - ');
            }
        } catch (e) {}
        return barcodes;
    }
    return '';
}

document.addEventListener('DOMContentLoaded', function() {
    document.body.classList.add('compare-stocks-page');
    if (window.jQuery) {
        window.jQuery(function() {
            setTimeout(function() { initCompareSelect2(true); }, 0);
        });
    }
});

$(document).ready(function() {
    console.log('🔴 Page loaded successfully');
    
    // تحميل قائمة المنتجات
    setTimeout(loadProductsList, 1000);
    
    // تطبيق الفلترة
    $('#applyFilters').on('click', function() {
        console.log('🔴 Apply filters clicked');
        loadCompareReport();
    });
    
    // إعادة تعيين الفلاتر
    $('#resetFilters').on('click', function() {
        console.log('🔴 Reset filters clicked');
        $('#warehouse_filter').val('').trigger('change');
        $('#category_filter').val('').trigger('change');
        $('#product_filter').val('').trigger('change');
        $('#product_type_filter').val('').trigger('change');
        $('#show_differences_only').prop('checked', false);
        $('#show_zero_only').prop('checked', false);
        setTimeout(loadCompareReport, 300);
    });
    
    // تحميل التقرير أول مرة بعد تأخير
    setTimeout(function() {
        console.log('🔴 Initial report load');
        loadCompareReport();
    }, 1500);
});

// ==================== دوال مساعدة ====================

function displayErrorMessage(response) {
    console.log('❌ Error response:', response);
    $('#reportContainer').html(`
        <div class="alert alert-danger text-center py-4">
            <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
            <h4>خطأ في تحميل التقرير</h4>
            <p>${response.message || 'حدث خطأ غير متوقع'}</p>
            ${response.debug ? `
                <div class="mt-3">
                    <small class="text-muted">
                        <strong>تفاصيل الخطأ:</strong><br>
                        ${typeof response.debug === 'object' ? JSON.stringify(response.debug) : response.debug}
                    </small>
                </div>
            ` : ''}
            <div class="mt-4">
                <button class="btn btn-primary me-2" onclick="loadCompareReport()">
                    <i class="fas fa-redo me-2"></i> إعادة المحاولة
                </button>
                
            </div>
        </div>
    `);
}

function displayConnectionError() {
    console.log('❌ Connection error');
    $('#reportContainer').html(`
        <div class="alert alert-danger text-center py-4">
            <i class="fas fa-wifi-slash fa-3x mb-3"></i>
            <h4>فشل في الاتصال بالخادم</h4>
            <p>تعذر الاتصال بالخادم. يرجى:</p>
            <ol class="text-start w-50 mx-auto">
                <li>التحقق من اتصال الإنترنت</li>
                <li>تحديث الصفحة (F5)</li>
                <li>التأكد من تشغيل الخادم</li>
            </ol>
            <div class="mt-4">
                <button class="btn btn-primary me-2" onclick="location.reload()">
                    <i class="fas fa-sync-alt me-2"></i> تحديث الصفحة
                </button>
                
            </div>
        </div>
    `);
}



// ==================== الدوال الرئيسية ====================

function fillProductFilter(products) {
    var $jq = window.jQuery;
    var $productFilter = $jq('#product_filter');
    if ($productFilter.hasClass('select2-hidden-accessible')) {
        $productFilter.select2('destroy');
    }
    $productFilter.empty();
    $productFilter.append('<option value="">جميع الأصناف</option>');
    (products || []).forEach(function(product) {
        var barcode = productBarcodeText(product.barcodes);
        var label = product.name + (barcode ? ' — ' + barcode : '');
        var $opt = $jq('<option></option>').val(product.id).text(label);
        if (barcode) {
            $opt.attr('data-barcode', barcode);
        }
        $productFilter.append($opt);
    });
    initProductSelect2();
    <?php if($filters['product_id']): ?>
        $productFilter.val('<?php echo e($filters["product_id"]); ?>').trigger('change');
    <?php endif; ?>
}

function loadProductsList() {
    const productsUrl = "<?php echo e(route('project-stocks-reports.compare.products.list')); ?>";
    $.ajax({
        url: productsUrl,
        method: 'GET',
        success: function(response) {
            if (response.success && response.products) {
                fillProductFilter(response.products);
            }
        },
        error: function() {
            console.log('❌ Failed to load products');
        }
    });
}

function loadCompareReport() {
    const filters = {
        warehouse_id: $('#warehouse_filter').val(),
        category_id: $('#category_filter').val(),
        product_id: $('#product_filter').val(),
        show_differences_only: $('#show_differences_only').is(':checked'),
        show_zero_only: $('#show_zero_only').is(':checked'),
        product_type: $('#product_type_filter').val(), // جديد
        _token: '<?php echo e(csrf_token()); ?>'
    };
    
    console.log('🔴 Loading report with filters:', filters);
    
    // عرض رسالة تحميل
    $('#reportContainer').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <h5 class="mt-3 text-primary">جاري تحميل التقرير...</h5>
            <p class="text-muted">يرجى الانتظار</p>
            <div class="progress mt-3" style="height: 5px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div>
            </div>
        </div>
    `);
    
    $.ajax({
        url: "<?php echo e(route('project-stocks-reports.compare.data')); ?>",
        method: 'GET',
        data: filters,
        timeout: 30000, // 30 ثانية
        beforeSend: function() {
            console.log('🚀 AJAX request started');
        },
        success: function(response) {
            console.log('✅ AJAX success:', response);
            
            if (response.success) {
                displayCompareReport(response);
            } else {
                displayErrorMessage(response);
            }
        },
        error: function(xhr, status, error) {
            console.log('❌ AJAX error:', { status, error, xhr });
            displayConnectionError();
        },
        complete: function() {
            console.log('🏁 AJAX request completed');
        }
    });
}

// ==================== دالة عرض التقرير ====================

function displayCompareReport(data) {
    console.log('📊 Displaying report with', data.count, 'items');
    // في displayCompareReport، أضف:
console.log('🔍 قيم is_commodity:', data.data.map(p => ({
    name: p.name, 
    is_commodity: p.is_commodity, 
    type: typeof p.is_commodity
})));
    const { data: reportData, summary, filters, count } = data;
    
    // عرض الإحصائيات السريعة
    displayQuickStats(summary, filters, count);
    
    let reportHTML = `
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-0">
                    <i class="fas fa-balance-scale me-2"></i>
                    تقرير مقارنة أرصدة المخازن مع الوحدات
                    <span class="badge bg-primary fs-6">${count} صنف</span>
                </h5>
                <small class="text-muted">
                    <i class="fas fa-filter me-1"></i> 
                    ${filters.show_differences_only ? 'عرض الفروق فقط' : 
                      filters.show_zero_only ? 'عرض بدون رصيد وحدات' : 'عرض جميع المنتجات'}
                </small>
            </div>
            <div class="text-muted">
                <small>آخر تحديث: ${new Date().toLocaleTimeString('ar-EG')}</small>
            </div>
        </div>
    `;
    
    if (count === 0) {
        reportHTML += `
            <div class="alert alert-warning text-center py-4">
                <i class="fas fa-database fa-3x mb-3"></i>
                <h4>لا توجد بيانات</h4>
                <p>${data.message || 'لم يتم العثور على منتجات تطابق معايير البحث المحددة'}</p>
                <div class="mt-3">
                    <button class="btn btn-primary me-2" onclick="$('#resetFilters').click()">
                        <i class="fas fa-filter me-2"></i> إعادة تعيين الفلاتر
                    </button>
                    <button class="btn btn-outline-secondary" onclick="loadCompareReport()">
                        <i class="fas fa-redo me-2"></i> إعادة المحاولة
                    </button>
                </div>
            </div>
        `;
        
        $('#reportContainer').html(reportHTML);
        return;
    }
    
    // بناء الجدول
    reportHTML += buildCompareTable(reportData, summary);
    
    // معلومات توجيهية
    reportHTML += `
        <div class="alert alert-info mt-3">
            <div class="row">
                <div class="col-md-6">
                    <i class="fas fa-lightbulb me-2"></i>
                    <small>
                        <strong>تلميح:</strong> 
                        ${filters.show_differences_only ? 
                          'يتم عرض المنتجات ذات الفروق فقط. ألغِ هذا الخيار لعرض جميع المنتجات.' :
                          filters.show_zero_only ?
                          'يتم عرض المنتجات بدون رصيد في الوحدات فقط. ألغِ هذا الخيار لعرض جميع المنتجات.' :
                          'يتم عرض جميع المنتجات التي لها رصيد في المخازن أو الوحدات.'}
                    </small>
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-sm btn-outline-secondary" onclick="$('#show_differences_only').prop('checked', false); $('#show_zero_only').prop('checked', false); loadCompareReport();">
                        <i class="fas fa-eye me-1"></i> عرض الكل
                    </button>
                </div>
            </div>
        </div>
    `;
    
    $('#reportContainer').html(reportHTML);
}

function buildCompareTable(reportData, summary) {
    let tableHTML = `
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th width="3%">#</th>
                        <th width="25%">الصنف</th>
                        <th width="10%">الباركود</th>
                        <th width="8%">الوحدة</th>
                        <th width="12%" class="text-center">رصيد المخزن</th>
                        <th width="12%" class="text-center">رصيد الوحدات</th>
                        <th width="12%" class="text-center">الفرق</th>
                        <th width="10%" class="text-center">نسبة الفرق</th>
                        <th width="8%" class="text-center">الحالة</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    reportData.forEach((product, index) => {
        const diffClass = product.difference > 0 ? 'difference-positive' : 
                         product.difference < 0 ? 'difference-negative' : 'difference-zero';
        
        let statusBadge = '';
        let statusClass = '';
        
        switch(product.difference_status) {
            case 'match':
                statusBadge = 'متطابق';
                statusClass = 'status-match';
                break;
            case 'warehouse_higher':
                statusBadge = 'المخزن أكبر';
                statusClass = 'status-warehouse-higher';
                break;
            case 'units_higher':
                statusBadge = 'الوحدات أكبر';
                statusClass = 'status-units-higher';
                break;
        }
        
        // 🔴 تحديد لون الصف بناءً على is_commodity
        const rowClass = Number(product.is_commodity) === 1 ? 'commodity-row' : 'non-commodity-row';
        
        // 🔴 إضافة badge صغير بجانب الاسم
        const typeBadge = product.is_commodity 
            ? '<span class="badge bg-success" style="font-size: 0.7rem;">سلعي</span>' 
            : '<span class="badge bg-warning text-dark" style="font-size: 0.7rem;">غير سلعي</span>';
        
        tableHTML += `
            <tr class="${rowClass}" data-product-id="${product.id}">
                <td>${index + 1}</td>
                <td>
                    <div class="d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start">
                            <strong>${product.name}-${product.id}</strong>
                            ${typeBadge}
                        </div>
                        <small class="text-muted">${product.category}</small>
                        ${product.unit_details && product.unit_details.length > 0 ? 
                            `<button class="btn btn-sm btn-link p-0 mt-1 text-info" 
                                     onclick="showUnitDetails(${product.id})" 
                                     type="button">
                                <i class="fas fa-info-circle"></i> تفاصيل الوحدات
                            </button>` : ''}
                    </div>
                </td>
                <td>${product.barcode ? `<span class="badge bg-secondary">${product.barcode}</span>` : '-'}</td>
                <td>${product.unit}</td>
                <td class="text-center">
                    <span class="badge bg-primary">${typeof product.warehouse_stock === 'number' ? product.warehouse_stock.toFixed(3) : '0.000'}</span>
                </td>
                <td class="text-center">
                    <span class="badge bg-info">${typeof product.units_stock === 'number' ? product.units_stock.toFixed(3) : '0.000'}</span>
                </td>
                <td class="text-center ${diffClass}">
                    ${product.difference > 0 ? '+' : ''}${typeof product.difference === 'number' ? product.difference.toFixed(3) : '0.000'}
                </td>
                <td class="text-center">
                    ${product.difference_percentage > 0 ? '+' : ''}${typeof product.difference_percentage === 'number' ? product.difference_percentage.toFixed(2) : '0.00'}%
                </td>
                <td class="text-center">
                    <span class="badge ${statusClass}">${statusBadge}</span>
                </td>
            </tr>
        `;
        
        // 🔴 إضافة صف تفاصيل الوحدات إذا وجدت
        if (product.unit_details && product.unit_details.length > 0) {
            tableHTML += `
                <tr id="unit-details-${product.id}" style="display: none;" class="unit-details-row">
                    <td colspan="9">
                        <div class="p-3 bg-light">
                            <h6 class="mb-2"><i class="fas fa-building me-2"></i>تفاصيل توزيع المنتج على الوحدات:</h6>
                            <div class="row">
                                ${product.unit_details.map(unit => `
                                    <div class="col-md-4 mb-2">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body p-2">
                                                <strong>${unit.unit_name}</strong>
                                                <small class="d-block text-muted">${unit.warehouse_name}</small>
                                                <span class="badge bg-primary mt-1">${unit.stock.toFixed(3)} ${product.unit}</span>
                                            </div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </td>
                </tr>
            `;
        }
    });
    
    tableHTML += `
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <td colspan="4" class="text-end"><strong>الإجماليات:</strong></td>
                        <td class="text-center"><strong>${summary.total_warehouse_stock ? summary.total_warehouse_stock.toFixed(3) : '0.000'}</strong></td>
                        <td class="text-center"><strong>${summary.total_units_stock ? summary.total_units_stock.toFixed(3) : '0.000'}</strong></td>
                        <td class="text-center">
                            <strong class="${summary.total_difference >= 0 ? 'text-success' : 'text-danger'}">
                                ${summary.total_difference >= 0 ? '+' : ''}${summary.total_difference ? summary.total_difference.toFixed(3) : '0.000'}
                            </strong>
                        </td>
                        <td class="text-center">-</td>
                        <td class="text-center">-</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `;
    
    return tableHTML;
}
// إضافة دالة لعرض تفاصيل الوحدات
function showUnitDetails(productId) {
    const detailsRow = document.getElementById(`unit-details-${productId}`);
    if (detailsRow) {
        if (detailsRow.style.display === 'none') {
            detailsRow.style.display = 'table-row';
        } else {
            detailsRow.style.display = 'none';
        }
    }
}

function displayQuickStats(summary, filters, count) {
    const criticalPercent = summary.total_products > 0 ? 
        ((summary.critical_differences / summary.total_products) * 100).toFixed(1) : 0;
    
    const statsHTML = `
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-primary text-white shadow-sm stat-card">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-boxes"></i> إجمالي المنتجات</h6>
                    <h2 class="mb-0">${summary.total_products}</h2>
                    <small class="opacity-75">المعروضة: ${count}</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-warning text-white shadow-sm stat-card">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-exclamation-triangle"></i> منتجات بها فروق</h6>
                    <h2 class="mb-0">${summary.products_with_stock_differences}</h2>
                    <small class="opacity-75">${criticalPercent}% فروق حرجة</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-danger text-white shadow-sm stat-card">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-database"></i> بدون رصيد في الوحدات</h6>
                    <h2 class="mb-0">${summary.products_with_zero_units_stock}</h2>
                    <small class="opacity-75">يوجد مخزون في المخازن فقط</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-success text-white shadow-sm stat-card">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-warehouse"></i> رصيد المخازن</h6>
                    <h3 class="mb-0">${summary.total_warehouse_stock.toFixed(3)}</h3>
                    <small class="opacity-75">المخزون الفعلي</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-info text-white shadow-sm stat-card">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-building"></i> رصيد الوحدات</h6>
                    <h3 class="mb-0">${summary.total_units_stock.toFixed(3)}</h3>
                    <small class="opacity-75">المخزون الموزع</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card ${summary.total_difference >= 0 ? 'bg-success' : 'bg-danger'} text-white shadow-sm stat-card">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-balance-scale"></i> الفرق الكلي</h6>
                    <h3 class="mb-0">${summary.total_difference >= 0 ? '+' : ''}${summary.total_difference.toFixed(3)}</h3>
                    <small class="opacity-75">${summary.total_difference >= 0 ? 'فائض' : 'عجز'}</small>
                </div>
            </div>
        </div>
    `;
    
    $('#quickStats').html(statsHTML).show();
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/project_stocks/compare_stocks.blade.php ENDPATH**/ ?>