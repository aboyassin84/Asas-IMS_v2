@extends('layouts.app')

@section('title', 'التقرير الشامل - مصفوفة الأصناف والوحدات')

@section('content')
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-table me-2"></i> التقرير الشامل - مصفوفة الأصناف والوحدات</h4>
                    <small class="opacity-75">عرض توزيع الأصناف على جميع الوحدات</small>
                </div>
                <div>
                    <button class="btn btn-light btn-sm" onclick="window.location.reload()">
                        <i class="fas fa-sync me-1"></i> تحديث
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
                        @csrf
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">اختر القسم</label>
                                <select id="category_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الأقسام</option>
                                </select>
                                <small class="text-muted">اختر مشروعاً أولاً لعرض الأقسام</small>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-danger">
                                    <i class="fas fa-building me-1"></i> اختر المشروع <span class="text-danger">*</span>
                                </label>
                                <select id="project_filter" class="form-control select2" style="width: 100%;" required>
                                    <option value="">-- اختر مشروع --</option>
                                    @foreach($projects as $project)
                                        <option value="{{ $project->id }}" {{ ($projectId ?? '') == $project->id ? 'selected' : '' }}>
                                            {{ $project->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">يجب اختيار مشروع لعرض التقرير</small>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label fw-bold">اختر الوحدة</label>
                                <select id="unit_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الوحدات</option>
                                </select>
                                <small class="text-muted">اختر مشروعاً أولاً لعرض الوحدات</small>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label fw-bold">اختر الصنف</label>
                                <select id="product_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الأصناف</option>
                                </select>
                                <small class="text-muted">اختر مشروعاً أولاً لعرض الأصناف</small>
                            </div>
                            
                            <div class="col-md-12 mt-3">
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary" id="applyFilters">
                                        <i class="fas fa-search me-1"></i> عرض التقرير
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="resetFilters">
                                        <i class="fas fa-redo me-1"></i> إعادة تعيين
                                    </button>
                                    <div class="form-check form-switch ms-3 align-self-center">
                                        <input class="form-check-input" type="checkbox" id="showEmptyUnits" checked>
                                        <label class="form-check-label" for="showEmptyUnits">
                                            <i class="fas fa-eye-slash me-1"></i> إخفاء الوحدات الفارغة
                                        </label>
                                    </div>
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
                    <div class="alert alert-info text-center py-4">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <h4>اختر مشروعاً</h4>
                        <p>يرجى اختيار مشروع من القائمة أعلاه لعرض التقرير</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Style -->
<style>
.select2-container--bootstrap-5 .select2-selection {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    min-height: 45px;
}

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
    text-align: center;
    vertical-align: middle;
}

.quantity-cell {
    font-weight: bold;
    min-width: 80px;
}

.quantity-cell.zero {
    color: #dc3545;
    background-color: #fff5f5;
}

.quantity-cell.positive {
    color: #198754;
    background-color: #f0f9f0;
}

.total-column {
    background-color: #e3f2fd !important;
    font-weight: bold;
    color: #0c63e4;
}

.product-row:hover {
    background-color: #f8f9fa !important;
}

.table-wrapper {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    overflow-x: auto;
}

.sticky-header th {
    position: sticky;
    top: 0;
    background-color: #2c3e50 !important;
    z-index: 10;
}

.sticky-col {
    position: sticky;
    left: 0;
    background-color: white;
    z-index: 5;
    box-shadow: 2px 0 5px rgba(0,0,0,0.1);
}

.stat-card {
    transition: transform 0.2s;
    border-radius: 10px;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.form-switch .form-check-input {
    width: 3em;
    height: 1.5em;
    margin-right: 0.5rem;
}

.form-switch .form-check-input:checked {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

#exportControls {
    padding: 10px 0;
    border-top: 1px solid #dee2e6;
    border-bottom: 1px solid #dee2e6;
    margin: 15px 0;
}

/* تنسيقات الطباعة */
@media print {
    .no-print {
        display: none !important;
    }
    .table-wrapper {
        border: none !important;
        overflow: visible !important;
    }
    .table th {
        background-color: #2c3e50 !important;
        color: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .quantity-cell.zero {
        color: #dc3545 !important;
        background-color: #fff5f5 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .quantity-cell.positive {
        color: #198754 !important;
        background-color: #f0f9f0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .total-column {
        background-color: #e3f2fd !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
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
// متغيرات عامة
let matrixDataTable = null;
let currentReportData = null;
let currentUnits = null;
let currentFilters = null;
let currentStats = null;
let currentUnitTotals = null;

$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر...',
        allowClear: true,
        language: {
            noResults: function() {
                return "لا توجد نتائج";
            }
        }
    });

    // =====================================================
    // ✅ عند تغيير المشروع: نحدّث الوحدات + الأقسام + المنتجات
    // =====================================================
    $('#project_filter').on('change', function() {
        const projectId = $(this).val();

        if (!projectId) {
            resetAllFilters();
            $('#reportContainer').html(`
                <div class="alert alert-info text-center py-4">
                    <i class="fas fa-info-circle fa-3x mb-3"></i>
                    <h4>اختر مشروعاً</h4>
                    <p>يرجى اختيار مشروع من القائمة أعلاه لعرض التقرير</p>
                </div>
            `);
            $('#quickStats').hide();
            return;
        }

        // 1) تحميل الوحدات
        loadUnitsByProject(projectId);

        // 2) تحميل الأقسام
        loadCategoriesByProject(projectId);

        // 3) تحميل المنتجات (كل المنتجات في المشروع)
        loadProductsByProject(projectId, null);

        // 4) تحميل التقرير تلقائياً بعد لحظة
        setTimeout(function() {
            loadMatrixReport();
        }, 800);
    });

    // =====================================================
    // ✅ عند تغيير القسم: نحدّث المنتجات فقط
    // =====================================================
    $('#category_filter').on('change', function() {
        const categoryId = $(this).val();
        const projectId = $('#project_filter').val();

        if (!projectId) {
            return;
        }

        loadProductsByProject(projectId, categoryId);

        // إعادة تحميل التقرير بعد تحديث المنتجات
        setTimeout(function() {
            loadMatrixReport();
        }, 500);
    });

    // =====================================================
    // ✅ عند تغيير الوحدة أو الصنف: نعيد تحميل التقرير
    // =====================================================
    $('#unit_filter, #product_filter').on('change', function() {
        if ($('#project_filter').val()) {
            loadMatrixReport();
        }
    });

    // =====================================================
    // ✅ زر تطبيق الفلاتر
    // =====================================================
    $('#applyFilters').on('click', function() {
        if (!$('#project_filter').val()) {
            Swal.fire({
                icon: 'warning',
                title: 'تنبيه',
                text: 'يرجى اختيار مشروع أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        loadMatrixReport();
    });

    // =====================================================
    // ✅ إعادة تعيين الفلاتر
    // =====================================================
    $('#resetFilters').on('click', function() {
        $('#project_filter').val('').trigger('change');
    });

    // =====================================================
    // ✅ مفتاح إخفاء الوحدات الفارغة
    // =====================================================
    $('#showEmptyUnits').on('change', function() {
        if (currentReportData && currentUnits) {
            updateUnitsDisplay(!$(this).is(':checked'));
        }
    });

    // =====================================================
    // ✅ تحميل التقرير أول مرة لو فيه مشروع مختار مسبقاً
    // =====================================================
    if ($('#project_filter').val()) {
        $('#project_filter').trigger('change');
    }
});

// =====================================================
// ✅ دوال مساعدة لتحميل البيانات
// =====================================================

/**
 * إعادة تعيين كل الفلاتر
 */
function resetAllFilters() {
    $('#category_filter').empty().append('<option value="">جميع الأقسام</option>');
    $('#unit_filter').empty().append('<option value="">جميع الوحدات</option>');
    $('#product_filter').empty().append('<option value="">جميع الأصناف</option>');
    $('.select2').trigger('change.select2');
}

/**
 * تحميل الوحدات حسب المشروع
 */
function loadUnitsByProject(projectId) {
    $.ajax({
        url: "{{ route('project-stocks-reports.units-by-project') }}",
        method: 'GET',
        data: { project_id: projectId },
        success: function(response) {
            if (response.success) {
                const $unitFilter = $('#unit_filter');
                $unitFilter.empty().append('<option value="">جميع الوحدات</option>');

                response.units.forEach(function(unit) {
                    $unitFilter.append(
                        `<option value="${unit.id}">${unit.unit_name} (${unit.warehouse_name})</option>`
                    );
                });

                $unitFilter.trigger('change.select2');
            }
        },
        error: function() {
            console.error('Error loading units');
        }
    });
}

/**
 * تحميل الأقسام حسب المشروع
 */
function loadCategoriesByProject(projectId) {
    $.ajax({
        url: "{{ route('project-stocks-reports.categories-by-project') }}",
        method: 'GET',
        data: { project_id: projectId },
        success: function(response) {
            if (response.success) {
                const $categoryFilter = $('#category_filter');
                $categoryFilter.empty().append('<option value="">جميع الأقسام</option>');

                response.categories.forEach(function(cat) {
                    $categoryFilter.append(
                        `<option value="${cat.id}">${cat.name}</option>`
                    );
                });

                $categoryFilter.trigger('change.select2');
            }
        },
        error: function() {
            console.error('Error loading categories');
        }
    });
}

/**
 * تحميل المنتجات حسب المشروع + القسم
 */
function loadProductsByProject(projectId, categoryId) {
    $.ajax({
        url: "{{ route('project-stocks-reports.products-by-project') }}",
        method: 'GET',
        data: {
            project_id: projectId,
            category_id: categoryId || ''
        },
        success: function(response) {
            if (response.success) {
                const $productFilter = $('#product_filter');
                $productFilter.empty().append('<option value="">جميع الأصناف</option>');

                response.products.forEach(function(product) {
                    const barcodeText = product.barcode ? ` (${product.barcode})` : '';
                    $productFilter.append(
                        `<option value="${product.id}">${product.name}${barcodeText} - ${product.unit || ''}</option>`
                    );
                });

                $productFilter.trigger('change.select2');
            }
        },
        error: function() {
            console.error('Error loading products');
        }
    });
}

// =====================================================
// تحميل التقرير المصفوفي
// =====================================================
function loadMatrixReport() {
    // ✅ التأكد من اختيار مشروع
    const projectId = $('#project_filter').val();
    if (!projectId) {
        Swal.fire({
            icon: 'warning',
            title: 'تنبيه',
            text: 'يرجى اختيار مشروع أولاً',
            confirmButtonText: 'حسناً'
        });
        $('#project_filter').focus();
        return;
    }

    const filters = {
        category_id: $('#category_filter').val(),
        project_id: projectId,
        unit_id: $('#unit_filter').val(),
        product_id: $('#product_filter').val(),
        _token: '{{ csrf_token() }}'
    };

    // عرض التحميل
    $('#reportContainer').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <h5 class="mt-3 text-primary">جاري تحميل التقرير...</h5>
            <p class="text-muted">يتم معالجة بيانات المصفوفة</p>
        </div>
    `);

    $.ajax({
        url: "{{ route('project-stocks-reports.matrix.data') }}",
        method: 'GET',
        data: filters,
        success: function(response) {
            if (response.success) {
                currentReportData = response.data;
                currentUnits = response.units;
                currentStats = response.stats;
                currentFilters = response.filters;
                displayMatrixReport(response);
            } else {
                $('#reportContainer').html(`
                    <div class="alert alert-danger text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <h4>خطأ في تحميل التقرير</h4>
                        <p>${response.message || 'حدث خطأ غير متوقع'}</p>
                        <button class="btn btn-primary mt-3" onclick="loadMatrixReport()">
                            <i class="fas fa-redo me-2"></i> إعادة المحاولة
                        </button>
                    </div>
                `);
            }
        },
        error: function(xhr) {
            let errorMsg = 'حدث خطأ في الاتصال بالخادم';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            }
            $('#reportContainer').html(`
                <div class="alert alert-danger text-center py-4">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                    <h4>فشل في تحميل التقرير</h4>
                    <p>${errorMsg}</p>
                    <button class="btn btn-primary mt-3" onclick="loadMatrixReport()">
                        <i class="fas fa-redo me-2"></i> إعادة المحاولة
                    </button>
                </div>
            `);
        }
    });
}

// =====================================================
// حساب مجموع الوحدات الفارغة
// =====================================================
function calculateEmptyUnits(units, reportData) {
    const unitTotals = {};

    // تهيئة المجاميع
    units.forEach(unit => {
        unitTotals[unit.id] = 0;
    });

    // حساب مجموع الكميات لكل وحدة
    reportData.forEach(product => {
        units.forEach(unit => {
            const quantity = product.unit_quantities[unit.id] || 0;
            unitTotals[unit.id] += quantity;
        });
    });

    // تحديد الوحدات الفارغة (المجموع = 0)
    const emptyUnits = [];
    const nonEmptyUnits = [];

    units.forEach(unit => {
        if (Math.abs(unitTotals[unit.id]) < 0.0001) {
            emptyUnits.push(unit);
        } else {
            nonEmptyUnits.push(unit);
        }
    });

    // حفظ المجاميع للاستخدام لاحقاً
    currentUnitTotals = unitTotals;

    return {
        emptyUnits,
        nonEmptyUnits,
        unitTotals
    };
}

// =====================================================
// عرض التقرير المصفوفي
// =====================================================
function displayMatrixReport(data) {
    const { data: reportData, units, stats, filters } = data;

    // حفظ البيانات الحالية
    currentReportData = reportData;
    currentUnits = units;
    currentStats = stats;
    currentFilters = filters;

    // حساب الوحدات الفارغة
    const { emptyUnits, nonEmptyUnits, unitTotals } = calculateEmptyUnits(units, reportData);

    // عرض الإحصائيات
    displayQuickStats(stats, filters, emptyUnits.length, nonEmptyUnits.length);

    // تحديد الوحدات التي سيتم عرضها بناءً على مفتاح إخفاء الفارغة
    const hideEmpty = $('#showEmptyUnits').is(':checked');
    let unitsToDisplay = hideEmpty ? nonEmptyUnits : units;

    let reportHTML = `
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-0">
                    <i class="fas fa-table me-2"></i>
                    تقرير مصفوفة الأصناف والوحدات
                    <span class="badge bg-primary fs-6">${reportData.length} صنف</span>
                </h5>
                <small class="text-muted">
                    <i class="fas fa-layer-group me-1"></i> 
                    ${nonEmptyUnits.length} وحدة بها مخزون | 
                    ${emptyUnits.length} وحدة فارغة
                    ${filters.project_id ? ' | مشروع محدد' : ''}
                    ${filters.unit_id ? ' | وحدة محددة' : ''}
                </small>
            </div>
            <div class="text-muted">
                <small>آخر تحديث: ${new Date().toLocaleTimeString('ar-EG')}</small>
            </div>
        </div>
        
        <div class="alert alert-light border mb-3">
            <div class="row">
                <div class="col-md-6">
                    <i class="fas fa-info-circle me-2"></i>
                    ${filters.category_id ? 'قسم محدد' : 'جميع الأقسام'} | 
                    ${filters.project_id ? 'مشروع محدد' : 'جميع المشاريع'} |
                    ${filters.unit_id ? 'وحدة محددة' : 'جميع الوحدات'} |
                    ${filters.product_id ? 'صنف محدد' : 'جميع الأصناف'}
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        إجمالي الكمية: <strong>${stats.total_quantity_all.toFixed(3)}</strong>
                    </small>
                </div>
            </div>
        </div>
    `;

    if (reportData.length === 0) {
        reportHTML += `
            <div class="alert alert-warning text-center py-4">
                <i class="fas fa-database fa-3x mb-3"></i>
                <h4>لا توجد بيانات</h4>
                <p>لم يتم العثور على أصناف تطابق معايير البحث المحددة</p>
                <button class="btn btn-primary mt-3" onclick="$('#resetFilters').click()">
                    <i class="fas fa-filter me-2"></i> إعادة تعيين الفلاتر
                </button>
            </div>
        `;

        $('#reportContainer').html(reportHTML);
        return;
    }

    // بناء الجدول
    reportHTML += `
        <div class="table-wrapper">
            <table class="table table-bordered table-hover table-sm" id="matrixDataTable" style="width:100%;">
                <thead class="sticky-header">
                    <tr>
                        <th class="text-center" width="2%">#</th>
                        <th class="text-center" width="22%">الصنف</th>
                        <th class="text-center" width="8%">الباركود</th>
                        <th class="text-center" width="6%">الوحدة</th>
                        <th class="text-center total-column" width="10%">الإجمالي</th>
    `;

    // أعمدة الوحدات
    unitsToDisplay.forEach((unit, index) => {
        const total = unitTotals[unit.id] || 0;
        const isActive = total > 0;
        reportHTML += `
            <th class="text-center ${isActive ? 'bg-success' : 'bg-secondary'}" 
                width="7%" 
                title="${unit.full_name} - الإجمالي: ${total.toFixed(3)}"
                style="${isActive ? '' : 'opacity:0.7;'}">
                ${unit.name}
                <br><small class="opacity-75">${total.toFixed(1)}</small>
            </th>
        `;
    });

    reportHTML += `
                    </tr>
                </thead>
                <tbody>
    `;

    // صفوف المنتجات
    reportData.forEach((product, rowIndex) => {
        // حساب الإجمالي للوحدات المعروضة فقط
        let displayTotal = 0;
        unitsToDisplay.forEach(unit => {
            displayTotal += product.unit_quantities[unit.id] || 0;
        });

        reportHTML += `
            <tr class="product-row">
                <td class="text-center">${rowIndex + 1}</td>
                <td class="text-start"><strong>${product.name}</strong></td>
                <td class="text-center">${product.barcode ? `<span class="badge bg-secondary">${product.barcode}</span>` : '-'}</td>
                <td class="text-center">${product.unit}</td>
                <td class="total-column fw-bold text-center">
                    ${displayTotal > 0 ? 
                      `<span class="badge bg-primary">${displayTotal.toFixed(3)}</span>` : 
                      '<span class="text-muted">0.000</span>'}
                </td>
        `;

        // خلايا كميات الوحدات
        unitsToDisplay.forEach(unit => {
            const quantity = product.unit_quantities[unit.id] || 0;
            const cellClass = quantity > 0 ? 'quantity-cell positive' : 'quantity-cell zero';

            reportHTML += `
                <td class="${cellClass}">
                    ${quantity > 0 ? quantity.toFixed(3) : '0.000'}
                </td>
            `;
        });

        reportHTML += `</tr>`;
    });

    reportHTML += `
                </tbody>
            </table>
        </div>
        
        <div class="alert alert-info mt-3">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="toggleEmptyUnits" ${$('#showEmptyUnits').is(':checked') ? 'checked' : ''}>
                        <label class="form-check-label" for="toggleEmptyUnits">
                            <i class="fas fa-eye-slash me-1"></i> إخفاء الوحدات الفارغة
                        </label>
                    </div>
                </div>
                <div class="col-md-2">
                    <i class="fas fa-circle text-success me-2"></i>
                    <small>يوجد مخزون</small>
                </div>
                <div class="col-md-2">
                    <i class="fas fa-circle text-danger me-2"></i>
                    <small>لا يوجد مخزون</small>
                </div>
                <div class="col-md-4 text-end">
                    <small class="text-muted">
                        <i class="fas fa-th me-2"></i>
                        الوحدات: ${unitsToDisplay.length}/${units.length}
                        <span class="badge bg-secondary ms-2">${unitsToDisplay.length === units.length ? 'جميع الوحدات' : 'مخفية ' + (units.length - unitsToDisplay.length)}</span>
                    </small>
                </div>
            </div>
        </div>
    `;

    $('#reportContainer').html(reportHTML);

    // ربط مفتاح التبديل داخل التقرير
    $('#toggleEmptyUnits').on('change', function() {
        $('#showEmptyUnits').prop('checked', $(this).is(':checked'));
        if (currentReportData && currentUnits) {
            updateUnitsDisplay(!$(this).is(':checked'));
        }
    });

    // إضافة أزرار التصدير
    setTimeout(function() {
        addExportButtons();
    }, 100);
}

// =====================================================
// تحديث عرض الوحدات بناءً على حالة التبديل
// =====================================================
function updateUnitsDisplay(hideEmptyUnits) {
    if (!currentReportData || !currentUnits) return;

    // حساب الوحدات الفارغة وغير الفارغة
    const { emptyUnits, nonEmptyUnits, unitTotals } = calculateEmptyUnits(currentUnits, currentReportData);

    // تحديد الوحدات التي سيتم عرضها
    let unitsToDisplay = hideEmptyUnits ? nonEmptyUnits : currentUnits;

    // إعادة بناء الجدول
    let newTableHTML = `
        <table class="table table-bordered table-hover table-sm" id="matrixDataTable" style="width:100%;">
            <thead class="sticky-header">
                <tr>
                    <th class="text-center" width="2%">#</th>
                    <th class="text-center" width="22%">الصنف</th>
                    <th class="text-center" width="8%">الباركود</th>
                    <th class="text-center" width="6%">الوحدة</th>
                    <th class="text-center total-column" width="10%">الإجمالي</th>
    `;

    // أعمدة الوحدات
    unitsToDisplay.forEach((unit, index) => {
        const total = unitTotals[unit.id] || 0;
        const isActive = total > 0;
        newTableHTML += `
            <th class="text-center ${isActive ? 'bg-success' : 'bg-secondary'}" 
                width="7%" 
                title="${unit.full_name} - الإجمالي: ${total.toFixed(3)}"
                style="${isActive ? '' : 'opacity:0.7;'}">
                ${unit.name}
                <br><small class="opacity-75">${total.toFixed(1)}</small>
            </th>
        `;
    });

    newTableHTML += `
                </tr>
            </thead>
            <tbody>
    `;

    // صفوف المنتجات
    currentReportData.forEach((product, rowIndex) => {
        let displayTotal = 0;
        unitsToDisplay.forEach(unit => {
            displayTotal += product.unit_quantities[unit.id] || 0;
        });

        newTableHTML += `
            <tr class="product-row">
                <td class="text-center">${rowIndex + 1}</td>
                <td class="text-start"><strong>${product.name}</strong></td>
                <td class="text-center">${product.barcode ? `<span class="badge bg-secondary">${product.barcode}</span>` : '-'}</td>
                <td class="text-center">${product.unit}</td>
                <td class="total-column fw-bold text-center">
                    ${displayTotal > 0 ? 
                      `<span class="badge bg-primary">${displayTotal.toFixed(3)}</span>` : 
                      '<span class="text-muted">0.000</span>'}
                </td>
        `;

        unitsToDisplay.forEach(unit => {
            const quantity = product.unit_quantities[unit.id] || 0;
            const cellClass = quantity > 0 ? 'quantity-cell positive' : 'quantity-cell zero';

            newTableHTML += `
                <td class="${cellClass}">
                    ${quantity > 0 ? quantity.toFixed(3) : '0.000'}
                </td>
            `;
        });

        newTableHTML += `</tr>`;
    });

    newTableHTML += `
            </tbody>
        </table>
    `;

    // استبدال الجدول القديم
    $('.table-wrapper').html(newTableHTML);

    // تحديث الإحصائيات في الأسفل
    $('.alert-info .col-md-4:last-child small').html(`
        <i class="fas fa-th me-2"></i>
        الوحدات: ${unitsToDisplay.length}/${currentUnits.length}
        <span class="badge bg-secondary ms-2">${unitsToDisplay.length === currentUnits.length ? 'جميع الوحدات' : 'مخفية ' + (currentUnits.length - unitsToDisplay.length)}</span>
    `);

    // إعادة إضافة أزرار التصدير
    setTimeout(function() {
        addExportButtons();
    }, 100);
}

// =====================================================
// عرض الإحصائيات السريعة
// =====================================================
function displayQuickStats(stats, filters, emptyUnitsCount, nonEmptyUnitsCount) {
    let filterBadges = '';

    if (filters.category_id) filterBadges += '<span class="badge bg-info me-2 mb-1">قسم محدد</span>';
    if (filters.project_id) filterBadges += '<span class="badge bg-info me-2 mb-1">مشروع محدد</span>';
    if (filters.unit_id) filterBadges += '<span class="badge bg-info me-2 mb-1">وحدة محددة</span>';
    if (filters.product_id) filterBadges += '<span class="badge bg-info me-2 mb-1">صنف محدد</span>';

    const totalUnits = emptyUnitsCount + nonEmptyUnitsCount;
    const emptyUnitsPercent = totalUnits > 0 ? ((emptyUnitsCount / totalUnits) * 100).toFixed(1) : 0;

    const statsHTML = `
        <div class="col-md-12 mb-3">
            <div class="alert alert-light border">
                <div class="row">
                    <div class="col-md-8">
                        <h6 class="mb-2"><i class="fas fa-filter me-2"></i> الفلاتر المطبقة:</h6>
                        <div>${filterBadges || '<span class="text-muted">لا توجد فلاتر</span>'}</div>
                    </div>
                    <div class="col-md-4 text-end">
                        <small class="text-muted">
                            <i class="fas fa-database me-1"></i> 
                            إجمالي المخزون: <strong>${stats.total_quantity_all.toFixed(3)}</strong>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-primary text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-boxes"></i> الأصناف</h6>
                    <h2 class="mb-0">${stats.total_products}</h2>
                    <small class="opacity-75">الأصناف المعروضة</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-success text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-check-circle"></i> أصناف بها مخزون</h6>
                    <h2 class="mb-0">${stats.products_with_stock}</h2>
                    <small class="opacity-75">
                        ${stats.total_products > 0 ? 
                          ((stats.products_with_stock / stats.total_products) * 100).toFixed(1) : 0}%
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-info text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-building"></i> الوحدات النشطة</h6>
                    <h2 class="mb-0">${nonEmptyUnitsCount}</h2>
                    <small class="opacity-75">وحدات بها مخزون</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-secondary text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-eye-slash"></i> وحدات فارغة</h6>
                    <h2 class="mb-0">${emptyUnitsCount}</h2>
                    <small class="opacity-75">${emptyUnitsPercent}% من المجموع</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-warning text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-balance-scale"></i> المخزون الإجمالي</h6>
                    <h3 class="mb-0">${stats.total_quantity_all.toFixed(3)}</h3>
                    <small class="opacity-75">الكمية الإجمالية</small>
                </div>
            </div>
        </div>
    `;

    $('#quickStats').html(statsHTML).show();
}

// =====================================================
// إضافة أزرار التصدير
// =====================================================
function addExportButtons() {
    // إزالة الأزرار السابقة إذا كانت موجودة
    $('#exportControls').remove();

    // التحقق من وجود الجدول
    if (!$('#matrixDataTable').length || $('#matrixDataTable tbody tr').length === 0) {
        return;
    }

    // حاوية جديدة للأزرار
    const buttonContainer = `
        <div id="exportControls" class="d-flex justify-content-end mb-3 gap-2 no-print">
            <button class="btn btn-success" id="exportExcelBtn">
                <i class="fas fa-file-excel me-1"></i> تصدير Excel
            </button>
            <button class="btn btn-secondary" id="printBtn">
                <i class="fas fa-print me-1"></i> طباعة
            </button>
            <button class="btn btn-info" id="exportPdfBtn">
                <i class="fas fa-file-pdf me-1"></i> تصدير PDF
            </button>
        </div>
    `;

    // إضافة الأزرار قبل الجدول
    $('.table-wrapper').before(buttonContainer);

    // حدث تصدير Excel
    $(document).off('click', '#exportExcelBtn').on('click', '#exportExcelBtn', exportToExcel);

    // حدث الطباعة
    $(document).off('click', '#printBtn').on('click', '#printBtn', printReport);

    // حدث تصدير PDF (استخدام الطباعة مع حفظ كـ PDF)
    $(document).off('click', '#exportPdfBtn').on('click', '#exportPdfBtn', function() {
        // تغيير إعدادات الطباعة لحفظ كـ PDF
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>تقرير مصفوفة الأصناف والوحدات</title>
                <style>
                    body { font-family: Arial, sans-serif; direction: rtl; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #ddd; padding: 6px; text-align: center; }
                    th { background-color: #2c3e50; color: white; }
                    .total-column { background-color: #e3f2fd; font-weight: bold; }
                    .header { text-align: center; margin-bottom: 20px; }
                    @media print { body { margin: 0; padding: 10px; } }
                </style>
            </head>
            <body>
                ${document.querySelector('.table-wrapper').innerHTML}
                <script>
                    window.onload = function() {
                        window.print();
                        window.close();
                    };
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    });
}

// =====================================================
// تصدير إلى Excel
// =====================================================
function exportToExcel() {
    // الحصول على حالة إخفاء الوحدات الفارغة
    const hideEmptyUnits = $('#showEmptyUnits').is(':checked');

    // حساب الوحدات التي سيتم عرضها
    const { emptyUnits, nonEmptyUnits } = calculateEmptyUnits(currentUnits, currentReportData);
    let unitsToDisplay = hideEmptyUnits ? nonEmptyUnits : currentUnits;

    // إنشاء مصفوفة للبيانات
    const data = [];

    // إضافة العناوين
    const headers = ['#', 'الصنف', 'الباركود', 'الوحدة', 'الإجمالي'];

    // إضافة عناوين الوحدات
    unitsToDisplay.forEach(unit => {
        headers.push(unit.name);
    });

    data.push(headers);

    // إضافة بيانات الصفوف
    currentReportData.forEach((product, rowIndex) => {
        const row = [
            rowIndex + 1,
            product.name,
            product.barcode || '',
            product.unit,
            product.total_quantity.toFixed(3)
        ];

        // إضافة كميات الوحدات
        unitsToDisplay.forEach(unit => {
            const quantity = product.unit_quantities[unit.id] || 0;
            row.push(quantity.toFixed(3));
        });

        data.push(row);
    });

    // تحويل البيانات إلى نص CSV
    const csvContent = data.map(row => 
        row.map(cell => `"${cell}"`).join(',')
    ).join('\n');

    // إنشاء ملف CSV
    const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");

    if (navigator.msSaveBlob) {
        navigator.msSaveBlob(blob, "مصفوفة_الأصناف_والوحدات.csv");
    } else {
        const url = URL.createObjectURL(blob);
        link.setAttribute("href", url);
        link.setAttribute("download", "مصفوفة_الأصناف_والوحدات_" + new Date().toISOString().split('T')[0] + ".csv");
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // إشعار للمستخدم
    Swal.fire({
        icon: 'success',
        title: 'تم التصدير',
        text: 'تم تصدير البيانات بنجاح إلى Excel',
        timer: 2000,
        showConfirmButton: false
    });
}

// =====================================================
// طباعة التقرير
// =====================================================
function printReport() {
    // الحصول على حالة إخفاء الوحدات الفارغة في الطباعة
    const hideEmptyUnits = $('#showEmptyUnits').is(':checked');

    // حساب الوحدات التي سيتم عرضها
    const { emptyUnits, nonEmptyUnits, unitTotals } = calculateEmptyUnits(currentUnits, currentReportData);
    let unitsToDisplay = hideEmptyUnits ? nonEmptyUnits : currentUnits;

    // إنشاء نافذة طباعة جديدة
    const printWindow = window.open('', '_blank');

    // محتوى HTML للطباعة
    printWindow.document.write(`
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>تقرير مصفوفة الأصناف والوحدات</title>
            <style>
                @media print {
                    body { 
                        font-family: 'Arial', 'Times New Roman', sans-serif; 
                        font-size: 9pt;
                        margin: 0;
                        padding: 8px;
                        line-height: 1.3;
                    }
                    .print-container {
                        width: 100%;
                        direction: rtl;
                    }
                    .print-header {
                        text-align: center;
                        margin-bottom: 15px;
                        padding-bottom: 8px;
                        border-bottom: 2px solid #333;
                    }
                    .print-header h1 {
                        font-size: 16pt;
                        margin: 0 0 8px 0;
                        color: #2c3e50;
                    }
                    .print-header .print-subtitle {
                        margin: 3px 0;
                        font-size: 10pt;
                        color: #666;
                    }
                    .print-header .print-info {
                        margin: 3px 0;
                        font-size: 8pt;
                        color: #888;
                    }
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin: 10px 0;
                        font-size: 7pt;
                        page-break-inside: auto;
                    }
                    thead {
                        display: table-header-group;
                    }
                    tbody {
                        display: table-row-group;
                    }
                    tr {
                        page-break-inside: avoid;
                        page-break-after: auto;
                    }
                    th, td {
                        border: 1px solid #ddd;
                        padding: 3px 4px;
                        text-align: center;
                        word-wrap: break-word;
                    }
                    th {
                        background-color: #2c3e50 !important;
                        color: white !important;
                        font-weight: bold;
                        position: static !important;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    .total-column {
                        background-color: #e3f2fd !important;
                        font-weight: bold;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    .positive {
                        color: #198754;
                        background-color: #f0f9f0;
                    }
                    .zero {
                        color: #dc3545;
                        background-color: #fff5f5;
                    }
                    .print-footer {
                        text-align: center;
                        margin-top: 15px;
                        font-size: 7pt;
                        color: #666;
                        border-top: 1px solid #ddd;
                        padding-top: 8px;
                    }
                    @page {
                        size: landscape;
                        margin: 8mm;
                    }
                }
                
                body {
                    font-family: 'Arial', sans-serif;
                    font-size: 10pt;
                    direction: rtl;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                }
                th, td {
                    border: 1px solid #ddd;
                    padding: 4px 6px;
                    text-align: center;
                }
                th {
                    background-color: #2c3e50;
                    color: white;
                    font-weight: bold;
                }
                .total-column {
                    background-color: #e3f2fd;
                    font-weight: bold;
                }
                .print-header {
                    text-align: center;
                    margin-bottom: 20px;
                    padding-bottom: 10px;
                    border-bottom: 2px solid #333;
                }
                .print-footer {
                    text-align: center;
                    margin-top: 20px;
                    font-size: 8pt;
                    color: #666;
                    border-top: 1px solid #ddd;
                    padding-top: 10px;
                }
            </style>
        </head>
        <body>
            <div class="print-container">
                <div class="print-header">
                    <h1>تقرير مصفوفة الأصناف والوحدات</h1>
                    <div class="print-subtitle">نظام إدارة المخزون - شركة القمم العالية القابضة</div>
                    <div class="print-info">
                        تاريخ الطباعة: ${new Date().toLocaleDateString('ar-EG')} - 
                        وقت الطباعة: ${new Date().toLocaleTimeString('ar-EG')}
                    </div>
                    <div class="print-info">
                        إجمالي الأصناف: ${currentReportData.length} | 
                        الوحدات المعروضة: ${unitsToDisplay.length}/${currentUnits.length} |
                        ${hideEmptyUnits ? 'تم إخفاء الوحدات الفارغة' : 'عرض جميع الوحدات'}
                        ${currentFilters?.project_id ? ' | مشروع محدد' : ''}
                        ${currentFilters?.category_id ? ' | قسم محدد' : ''}
                    </div>
                </div>
    `);

    // بناء جدول الطباعة
    let printTableHTML = `
        <table border="1" cellspacing="0" cellpadding="3" style="width:100%; border-collapse:collapse; font-size:8pt;">
            <thead>
                <tr>
                    <th style="width:3%;">#</th>
                    <th style="width:20%;">الصنف</th>
                    <th style="width:8%;">الباركود</th>
                    <th style="width:6%;">الوحدة</th>
                    <th class="total-column" style="width:9%;">الإجمالي</th>
    `;

    // أعمدة الوحدات
    unitsToDisplay.forEach((unit) => {
        const total = unitTotals[unit.id] || 0;
        printTableHTML += `<th style="width:${Math.max(5, 70 / unitsToDisplay.length)}%;" title="الإجمالي: ${total.toFixed(3)}">${unit.name}</th>`;
    });

    printTableHTML += `
                </tr>
            </thead>
            <tbody>
    `;

    // صفوف المنتجات
    currentReportData.forEach((product, rowIndex) => {
        let displayTotal = 0;
        unitsToDisplay.forEach(unit => {
            displayTotal += product.unit_quantities[unit.id] || 0;
        });

        printTableHTML += `
            <tr>
                <td style="text-align:center;">${rowIndex + 1}</td>
                <td style="text-align:right;">${product.name}</td>
                <td style="text-align:center;">${product.barcode || '-'}</td>
                <td style="text-align:center;">${product.unit}</td>
                <td class="total-column" style="text-align:center;font-weight:bold;">${displayTotal.toFixed(3)}</td>
        `;

        // خلايا كميات الوحدات
        unitsToDisplay.forEach(unit => {
            const quantity = product.unit_quantities[unit.id] || 0;
            printTableHTML += `<td style="text-align:center;${quantity > 0 ? 'color:#198754;' : 'color:#dc3545;'}">${quantity.toFixed(3)}</td>`;
        });

        printTableHTML += `</tr>`;
    });

    printTableHTML += `
            </tbody>
        </table>
    `;

    printWindow.document.write(printTableHTML);

    printWindow.document.write(`
                </div>
                <div class="print-footer">
                    <p>نظام إدارة المخزون - تم إنشاء التقرير تلقائياً</p>
                    <p>الصفحة 1 من 1</p>
                </div>
            </div>
        </body>
        </html>
    `);

    printWindow.document.close();

    // طباعة بعد تحميل الصفحة
    printWindow.onload = function() {
        setTimeout(function() {
            printWindow.print();
            printWindow.close();
        }, 500);
    };
}
</script>
@endsection