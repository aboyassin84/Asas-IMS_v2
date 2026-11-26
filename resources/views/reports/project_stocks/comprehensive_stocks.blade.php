@extends('layouts.app')

@section('title', 'التقرير الشامل للمخزون')

@section('content')
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-chart-network me-2"></i> التقرير الشامل للمخزون</h4>
                    <small class="opacity-75">عرض جميع الأصناف وتوزيعها على الوحدات</small>
                </div>
                <div>
                    <a href="{{ route('project-stocks-reports.index') }}" class="btn btn-light btn-sm me-2">
                        <i class="fas fa-box me-1"></i> تقرير الصنف
                    </a>
                    <a href="{{ route('project-stocks-reports.unit-stocks') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-building me-1"></i> تقرير الوحدة
                    </a>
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
                                <label class="form-label fw-bold">اختر الصنف</label>
                                <select id="product_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الأصناف</option>
                                    @foreach($products as $product)
                                        @php
                                            $barcode = null;
                                            if ($product->barcodes) {
                                                if (is_string($product->barcodes)) {
                                                    $barcodes = json_decode($product->barcodes, true) ?? [];
                                                } else {
                                                    $barcodes = $product->barcodes;
                                                }
                                                $barcode = is_array($barcodes) && !empty($barcodes) ? $barcodes[0] : $product->barcodes;
                                            }
                                        @endphp
                                        <option value="{{ $product->id }}">
                                            {{ $product->name }}
                                            @if($barcode)
                                                ({{ $barcode }})
                                            @endif
                                            - {{ $product->unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label fw-bold">اختر الوحدة</label>
                                <select id="unit_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الوحدات</option>
                                    @foreach($units as $unit)
                                        <option value="{{ $unit->id }}" {{ request('unit_id') == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->unit_name }} ({{ $unit->warehouse->name ?? 'غير محدد' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-2">
                                <label class="form-label fw-bold">&nbsp;</label>
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="unassigned_filter" {{ request('show_unassigned') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="unassigned_filter">
                                        <i class="fas fa-box-open me-1"></i> غير موزعة فقط
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label fw-bold">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary flex-fill" id="applyFilters">
                                        <i class="fas fa-search me-1"></i> عرض التقرير
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="resetFilters">
                                        <i class="fas fa-redo me-1"></i> إعادة تعيين
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 🔴 قسم الاختبار -->
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="alert alert-info py-2">
                                    <button type="button" class="btn btn-sm btn-warning" onclick="testData()" id="testButton">
                                        <i class="fas fa-bug me-1"></i> اختبار البيانات
                                    </button>
                                    <small class="ms-2">اضغط للتحقق من وجود بيانات للمنتج المحدد</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- إحصائيات سريعة -->
            <div id="quickStats" class="row mb-4" style="display: none;">
                <!-- سيتم ملؤها بالبيانات -->
            </div>

            <!-- التقرير -->
            <div id="reportContainer">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                    <h5 class="mt-3 text-primary">جاري تحميل التقرير...</h5>
                    <p class="text-muted">يتم تحميل بيانات جميع الأصناف والوحدات</p>
                    <div class="mt-3">
                        <button type="button" class="btn btn-link" onclick="loadAllProducts()">
                            <i class="fas fa-sync me-1"></i> عرض كل الأصناف (بما في ذلك الموزعة)
                        </button>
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
}

.badge {
    font-size: 0.85em;
    padding: 4px 8px;
}

.accordion-button:not(.collapsed) {
    background-color: #e3f2fd;
    color: #0c63e4;
}

/* تنسيقات خاصة */
.unassigned-product {
    background-color: #fff3cd !important;
    border-left: 4px solid #ffc107 !important;
}

.assigned-product {
    background-color: #f8f9fa;
}

.distribution-row {
    background-color: #f8f9fa;
    transition: background-color 0.2s;
}

.distribution-row:hover {
    background-color: #e3f2fd;
}

.stat-card {
    transition: transform 0.2s;
    border-radius: 10px;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

/* ألوان المؤشرات */
.text-purple {
    color: #6f42c1 !important;
}

.bg-purple {
    background-color: #6f42c1 !important;
}

.text-teal {
    color: #20c997 !important;
}

.bg-teal {
    background-color: #20c997 !important;
}

/* حالة المنتجات */
.product-status-none {
    border-left: 4px solid #dc3545;
}

.product-status-partial {
    border-left: 4px solid #ffc107;
}

.product-status-full {
    border-left: 4px solid #198754;
}
</style>

<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
    console.log('🔴 صفحة التقرير جاهزة');
    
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
    
    // 🔴 تأكد من أن فلتر "غير موزعة" غير مفعّل افتراضياً
    $('#unassigned_filter').prop('checked', false);
    
    // عرض رسالة تحذيرية
    Swal.fire({
        title: 'تنبيه',
        html: `
            <div class="text-start">
                <p><strong>التقرير يعرض حالياً:</strong></p>
                <p>✓ <span class="text-success">جميع الأصناف</span> (موزعة وغير موزعة)</p>
                <p>✓ لتطبيق فلتر "غير موزعة فقط" اضغط على خيار الفلتر ثم "عرض التقرير"</p>
            </div>
        `,
        icon: 'info',
        confirmButtonText: 'حسناً',
        allowOutsideClick: false
    });
    
    // تطبيق الفلترة
    $('#applyFilters').on('click', function() {
        console.log('🔴 تطبيق الفلترة');
        loadReport();
    });
    
    // إعادة تعيين الفلاتر
    $('#resetFilters').on('click', function() {
        console.log('🔴 إعادة تعيين الفلاتر');
        $('#product_filter').val('').trigger('change');
        $('#unit_filter').val('').trigger('change');
        $('#unassigned_filter').prop('checked', false);
        loadReport();
    });
    
    // تحميل التقرير أول مرة (بدون فلتر غير موزعة)
    setTimeout(function() {
        console.log('🔴 تحميل التقرير للمرة الأولى');
        loadReport();
    }, 1000);
});

// 🔴 دالة لتحميل كل المنتجات (تجاهل فلتر غير موزعة)
function loadAllProducts() {
    $('#unassigned_filter').prop('checked', false);
    loadReport();
}

// تحميل التقرير
function loadReport() {
    const filters = {
        product_id: $('#product_filter').val(),
        unit_id: $('#unit_filter').val(),
        show_unassigned: $('#unassigned_filter').is(':checked'),
        _token: '{{ csrf_token() }}'
    };
    
    console.log('🔴 الفلاتر المرسلة:', filters);
    
    // عرض التحميل
    $('#reportContainer').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <h5 class="mt-3 text-primary">جاري تحميل التقرير...</h5>
            <p class="text-muted">
                ${filters.show_unassigned ? 'يتم تحميل الأصناف غير الموزعة فقط' : 'يتم تحميل جميع الأصناف'}
            </p>
            <div class="mt-3">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="loadReport()">
                    <i class="fas fa-sync me-1"></i> تحديث
                </button>
            </div>
        </div>
    `);
    
    // 🔴 إخفاء زر الاختبار أثناء التحميل
    $('#testButton').prop('disabled', true);
    
    $.ajax({
        url: "{{ route('project-stocks-reports.comprehensive.data') }}",
        method: 'GET',
        data: filters,
        success: function(response) {
            console.log('🔴 استجابة من السيرفر:', response);
            
            // 🔴 تفعيل زر الاختبار مرة أخرى
            $('#testButton').prop('disabled', false);
            
            if (response.success) {
                displayReport(response);
            } else {
                $('#reportContainer').html(`
                    <div class="alert alert-danger text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <h4>خطأ في تحميل التقرير</h4>
                        <p>${response.message || 'حدث خطأ غير متوقع'}</p>
                        <button class="btn btn-primary mt-3" onclick="loadReport()">
                            <i class="fas fa-redo me-2"></i> إعادة المحاولة
                        </button>
                    </div>
                `);
            }
        },
        error: function(xhr, status, error) {
            console.error('🔴 خطأ في تحميل التقرير:', error);
            
            // 🔴 تفعيل زر الاختبار مرة أخرى
            $('#testButton').prop('disabled', false);
            
            $('#reportContainer').html(`
                <div class="alert alert-danger text-center py-4">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                    <h4>فشل في تحميل التقرير</h4>
                    <p>تعذر الاتصال بالخادم. يرجى التحقق من اتصال الإنترنت والمحاولة مرة أخرى.</p>
                    <p class="text-muted small">${error}</p>
                    <button class="btn btn-primary mt-3" onclick="loadReport()">
                        <i class="fas fa-redo me-2"></i> إعادة المحاولة
                    </button>
                </div>
            `);
        }
    });
}

// عرض التقرير
function displayReport(data) {
    const { data: reportData, totals, filters, stats } = data;
    
    console.log('🔴 عرض التقرير:', {
        totalProducts: totals.total_products,
        assigned: totals.total_assigned,
        unassigned: totals.total_unassigned,
        reportCount: reportData.length
    });
    
    // عرض الإحصائيات السريعة
    displayQuickStats(totals, stats, filters);
    
    // إنشاء محتوى التقرير
    let reportHTML = `
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-0">
                    <i class="fas fa-list-alt me-2"></i>
                    نتائج التقرير
                    <span class="badge bg-primary fs-6">${reportData.length}</span>
                </h5>
                <small class="text-muted">
                    ${filters.show_unassigned ? 
                        '<i class="fas fa-box-open me-1"></i> يعرض فقط الأصناف غير الموزعة' : 
                        '<i class="fas fa-boxes me-1"></i> يعرض جميع الأصناف'}
                </small>
            </div>
            <div>
                <button type="button" class="btn btn-success btn-sm print-report">
                    <i class="fas fa-print me-1"></i> طباعة التقرير
                </button>
                <button type="button" class="btn btn-info btn-sm ms-2" onclick="exportToExcel()">
                    <i class="fas fa-file-excel me-1"></i> تصدير Excel
                </button>
            </div>
        </div>
        <div class="alert alert-light border mb-3">
            <div class="row">
                <div class="col-md-8">
                    <i class="fas fa-info-circle me-2"></i>
                    ${filters.product_id ? 'صنف محدد' : 'جميع الأصناف'} | 
                    ${filters.unit_id ? 'وحدة محددة' : 'جميع الوحدات'}
                </div>
                <div class="col-md-4 text-end">
                    <small class="text-muted">
                        ${stats.total_units} وحدة | ${stats.total_products} صنف
                    </small>
                </div>
            </div>
        </div>
    `;
    
    if (reportData.length === 0) {
        reportHTML += `
            <div class="alert alert-warning text-center py-4">
                <i class="fas fa-box-open fa-3x mb-3"></i>
                <h4>لا توجد بيانات</h4>
                <p>لم يتم العثور على أصناف تطابق معايير البحث المحددة</p>
                ${filters.show_unassigned ? 
                    '<p class="text-muted"><i class="fas fa-lightbulb me-1"></i> جرب إلغاء فلتر "غير موزعة فقط" لعرض جميع الأصناف</p>' : ''}
                <button class="btn btn-primary mt-3" onclick="loadReport()">
                    <i class="fas fa-redo me-2"></i> تحديث التقرير
                </button>
            </div>
        `;
    } else {
        reportHTML += `
            <div class="accordion" id="productsAccordion">
        `;
        
        reportData.forEach((product, index) => {
            const hasDistributions = product.has_assignments;
            const accordionId = `product-${product.product_id}`;
            const hasAnyData = product.totals.allocated > 0 || product.totals.requested > 0;
            
            // تحديد لون الحدود حسب الحالة
            let borderClass = '';
            if (!hasDistributions) {
                borderClass = 'product-status-none';
            } else if (product.totals.allocated > 0) {
                borderClass = 'product-status-full';
            } else {
                borderClass = 'product-status-partial';
            }
            
            reportHTML += `
                <div class="accordion-item ${borderClass}">
                    <h2 class="accordion-header" id="heading${index}">
                        <button class="accordion-button ${hasDistributions ? '' : 'collapsed'}" type="button" 
                                data-bs-toggle="collapse" data-bs-target="#${accordionId}" 
                                aria-expanded="${hasDistributions ? 'true' : 'false'}" 
                                aria-controls="${accordionId}">
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <div class="text-start">
                                    <strong>${product.product_name}</strong>
                                    ${product.barcode ? `<small class="text-muted ms-2"><i class="fas fa-barcode"></i> ${product.barcode}</small>` : ''}
                                    <span class="badge ${hasDistributions ? 'bg-primary' : 'bg-warning'} ms-2">
                                        ${product.unit}
                                    </span>
                                    ${!hasDistributions ? '<span class="badge bg-danger ms-2"><i class="fas fa-exclamation-triangle me-1"></i> غير موزع</span>' : ''}
                                    ${hasDistributions && !hasAnyData ? '<span class="badge bg-secondary ms-2"><i class="fas fa-hourglass-half me-1"></i> بانتظار البيانات</span>' : ''}
                                </div>
                                <div class="text-end">
                                    ${hasDistributions ? `
                                        ${product.totals.allocated > 0 ? `<span class="badge bg-success me-2">المستلم: ${product.totals.allocated.toFixed(3)}</span>` : ''}
                                        ${product.totals.available > 0 ? `<span class="badge bg-info me-2">المتاح: ${product.totals.available.toFixed(3)}</span>` : ''}
                                        ${product.totals.requested > 0 ? `<span class="badge bg-secondary">المطلوب: ${product.totals.requested.toFixed(3)}</span>` : ''}
                                    ` : `
                                        <span class="text-danger"><i class="fas fa-times-circle me-1"></i>لا يوجد توزيع</span>
                                    `}
                                </div>
                            </div>
                        </button>
                    </h2>
                    <div id="${accordionId}" class="accordion-collapse collapse ${hasDistributions ? 'show' : ''}" 
                         aria-labelledby="heading${index}" data-bs-parent="#productsAccordion">
                        <div class="accordion-body p-0">
            `;
            
            if (hasDistributions && product.distributions.length > 0) {
                reportHTML += `
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="25%">الوحدة (المشروع)</th>
                                    <th width="10%" class="text-center">المطلوب</th>
                                    <th width="10%" class="text-center">المستلم</th>
                                    <th width="10%" class="text-center">المصروف</th>
                                    <th width="10%" class="text-center">المرتجع</th>
                                    <th width="10%" class="text-center">المتاح</th>
                                    <th width="15%" class="text-center">الاستلام %</th>
                                    <th width="10%" class="text-center">الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                product.distributions.forEach(dist => {
                    const rowClass = dist.available <= 0 ? 'table-danger' : 
                                    dist.available < dist.allocated * 0.3 ? 'table-warning' : '';
                    
                    let statusBadge = '';
                    if (dist.available <= 0) {
                        statusBadge = '<span class="badge bg-danger">نفذ</span>';
                    } else if (dist.available < dist.allocated * 0.3) {
                        statusBadge = '<span class="badge bg-warning">منخفض</span>';
                    } else if (dist.receipt_percentage >= 100) {
                        statusBadge = '<span class="badge bg-success">مكتمل</span>';
                    } else if (dist.receipt_percentage > 0) {
                        statusBadge = '<span class="badge bg-info">جاري</span>';
                    } else {
                        statusBadge = '<span class="badge bg-secondary">معلق</span>';
                    }
                    
                    reportHTML += `
                        <tr class="distribution-row ${rowClass}">
                            <td>
                                <strong>${dist.unit_name || 'غير معروف'}</strong>
                                <br>
                                <small class="text-muted">${dist.project_name || 'غير محدد'}</small>
                            </td>
                            <td class="text-center">${dist.requested.toFixed(3)}</td>
                            <td class="text-center"><span class="badge bg-success">${dist.allocated.toFixed(3)}</span></td>
                            <td class="text-center">${dist.dispatched.toFixed(3)}</td>
                            <td class="text-center"><span class="badge bg-warning">${dist.returned.toFixed(3)}</span></td>
                            <td class="text-center"><span class="badge bg-info fs-6">${dist.available.toFixed(3)}</span></td>
                            <td class="text-center">
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar ${dist.receipt_percentage >= 100 ? 'bg-success' : 
                                                              dist.receipt_percentage >= 50 ? 'bg-warning' : 'bg-danger'}" 
                                         style="width: ${Math.min(dist.receipt_percentage, 100)}%">
                                        ${dist.receipt_percentage.toFixed(1)}%
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">${statusBadge}</td>
                        </tr>
                    `;
                });
                
                // صف الإجماليات
                reportHTML += `
                                <tr class="table-active">
                                    <td class="text-center"><strong>إجمالي الصنف</strong></td>
                                    <td class="text-center"><strong>${product.totals.requested.toFixed(3)}</strong></td>
                                    <td class="text-center"><strong>${product.totals.allocated.toFixed(3)}</strong></td>
                                    <td class="text-center"><strong>${product.totals.dispatched.toFixed(3)}</strong></td>
                                    <td class="text-center"><strong>${product.totals.returned.toFixed(3)}</strong></td>
                                    <td class="text-center"><strong>${product.totals.available.toFixed(3)}</strong></td>
                                    <td class="text-center">
                                        <strong>
                                            ${product.totals.requested > 0 ? 
                                              (product.totals.allocated / product.totals.requested * 100).toFixed(1) : 0}%
                                        </strong>
                                    </td>
                                    <td class="text-center">
                                        ${product.totals.available <= 0 ? 
                                          '<span class="badge bg-danger">نفذ إجمالي</span>' : 
                                          product.totals.allocated > 0 ? 
                                          '<span class="badge bg-success">موجود</span>' : 
                                          '<span class="badge bg-warning">معلق</span>'}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                `;
            } else {
                reportHTML += `
                    <div class="alert alert-warning m-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x me-3 text-warning"></i>
                            <div>
                                <h6 class="mb-1">${hasDistributions ? 'بيانات غير مكتملة' : 'صنف غير موزع'}</h6>
                                <p class="mb-0">${hasDistributions ? 
                                    'لا توجد تفاصيل توزيع لهذا الصنف' : 
                                    'لا توجد طلبات شراء أو تخصيصات لهذا الصنف على أي وحدة'}</p>
                                <div class="mt-2">
                                    ${!hasDistributions ? `
                                        <a href="{{ route('purchase_requests.create') }}" class="btn btn-sm btn-primary">
                                            <i class="fas fa-plus me-1"></i> إنشاء طلب شراء
                                        </a>
                                    ` : ''}
                                    <a href="{{ route('products.edit', '__ID__') }}" class="btn btn-sm btn-outline-secondary ms-2">
                                        <i class="fas fa-edit me-1"></i> تعديل الصنف
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                `.replace('__ID__', product.product_id);
            }
            
            reportHTML += `
                        </div>
                    </div>
                </div>
            `;
        });
        
        reportHTML += `</div>`;
    }
    
    $('#reportContainer').html(reportHTML);
}

// عرض الإحصائيات السريعة
function displayQuickStats(totals, stats, filters) {
    let filterText = '';
    if (filters.product_id) {
        filterText += '<span class="badge bg-info me-2 mb-1">صنف محدد</span>';
    }
    if (filters.unit_id) {
        filterText += '<span class="badge bg-info me-2 mb-1">وحدة محددة</span>';
    }
    if (filters.show_unassigned) {
        filterText += '<span class="badge bg-warning me-2 mb-1">غير موزعة فقط</span>';
    }
    
    const statsHTML = `
        <div class="col-md-12 mb-3">
            <div class="alert alert-light border">
                <div class="row">
                    <div class="col-md-8">
                        <h6 class="mb-2"><i class="fas fa-filter me-2"></i> الفلاتر المطبقة:</h6>
                        <div>${filterText || '<span class="text-muted">لا توجد فلاتر</span>'}</div>
                    </div>
                    <div class="col-md-4 text-end">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i> 
                            يعرض: ${totals.total_products} من ${stats.total_products} صنف
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-primary text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-boxes"></i> الأصناف المعروضة</h6>
                    <h2 class="mb-0">${totals.total_products}</h2>
                    <small class="opacity-75">${stats.products_in_report || 0} في التقرير</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-success text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-check-circle"></i> موزعة</h6>
                    <h2 class="mb-0">${totals.total_assigned}</h2>
                    <small class="opacity-75">
                        ${totals.total_products > 0 ? 
                          ((totals.total_assigned / totals.total_products) * 100).toFixed(1) : 0}%
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-warning text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-box-open"></i> غير موزعة</h6>
                    <h2 class="mb-0">${totals.total_unassigned}</h2>
                    <small class="opacity-75">
                        ${totals.total_products > 0 ? 
                          ((totals.total_unassigned / totals.total_products) * 100).toFixed(1) : 0}%
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-info text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-truck-loading"></i> إجمالي المستلم</h6>
                    <h3 class="mb-0">${totals.total_allocated.toFixed(3)}</h3>
                    <small class="opacity-75">كمية</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-purple text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-truck"></i> إجمالي المصروف</h6>
                    <h3 class="mb-0">${totals.total_dispatched.toFixed(3)}</h3>
                    <small class="opacity-75">كمية</small>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card bg-teal text-white shadow-sm stat-card h-100">
                <div class="card-body text-center py-3">
                    <h6 class="card-title mb-2"><i class="fas fa-check-circle"></i> إجمالي المتاح</h6>
                    <h3 class="mb-0">${totals.total_available.toFixed(3)}</h3>
                    <small class="opacity-75">كمية</small>
                </div>
            </div>
        </div>
    `;
    
    $('#quickStats').html(statsHTML).show();
}

// اختبار البيانات
function testData() {
    const productId = $('#product_filter').val();
    if (!productId) {
        Swal.fire({
            icon: 'warning',
            title: 'تحذير',
            text: 'الرجاء اختيار صنف أولاً من قائمة الفلترة',
            confirmButtonText: 'حسناً'
        });
        return;
    }
    
    Swal.fire({
        title: 'جاري اختبار البيانات...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    $.ajax({
        url: "{{ route('project-stocks-reports.comprehensive.data') }}",
        method: 'GET',
        data: {
            product_id: productId,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            console.log('🔴 نتيجة الاختبار:', response);
            
            let html = `
                <div style="text-align: right;">
                    <h6>نتيجة اختبار البيانات للمنتج المحدد</h6>
                    <hr>
                    <p><strong>نجاح:</strong> ${response.success ? 'نعم' : 'لا'}</p>
                    <p><strong>عدد المنتجات:</strong> ${response.totals?.total_products || 0}</p>
                    <p><strong>موزعة:</strong> ${response.totals?.total_assigned || 0}</p>
                    <p><strong>غير موزعة:</strong> ${response.totals?.total_unassigned || 0}</p>
                    <p><strong>إجمالي المستلم:</strong> ${response.totals?.total_allocated || 0}</p>
                    <hr>
            `;
            
            if (response.data && response.data.length > 0) {
                const product = response.data[0];
                html += `
                    <h6>تفاصيل المنتج:</h6>
                    <p><strong>الاسم:</strong> ${product.product_name}</p>
                    <p><strong>الباركود:</strong> ${product.barcode || 'لا يوجد'}</p>
                    <p><strong>التوزيعات:</strong> ${product.distributions?.length || 0}</p>
                    <p><strong>متاح:</strong> ${product.totals?.available || 0}</p>
                `;
                
                if (product.distributions && product.distributions.length > 0) {
                    html += `<h6 class="mt-3">التوزيعات:</h6><pre style="max-height: 200px; overflow-y: auto; font-size: 11px;">`;
                    product.distributions.forEach(dist => {
                        html += `• ${dist.unit_name}: مطلوب=${dist.requested}, مستلم=${dist.allocated}, متاح=${dist.available}\n`;
                    });
                    html += `</pre>`;
                }
            }
            
            html += `</div>`;
            
            Swal.fire({
                title: 'نتيجة الاختبار',
                html: html,
                width: 800,
                confirmButtonText: 'حسناً'
            });
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'فشل في اختبار البيانات',
                confirmButtonText: 'حسناً'
            });
        }
    });
}

// طباعة التقرير
function printReport() {
    const printContent = $('#reportContainer').html();
    const statsContent = $('#quickStats').html();
    
    const fullContent = `
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <title>التقرير الشامل للمخزون</title>
            <style>
                @page { size: A4 landscape; margin: 15mm; }
                body { font-family: 'Arial', sans-serif; font-size: 12px; background: white; }
                .table { width: 100%; font-size: 10px; border-collapse: collapse; }
                .table th { background-color: #2c3e50 !important; color: white !important; padding: 8px; }
                .table td { padding: 6px; border: 1px solid #ddd; }
                .badge { border: 1px solid #000; background-color: #f8f9fa !important; color: #000 !important; padding: 2px 6px; }
                .progress-bar { background-color: #007bff !important; color: white; text-align: center; }
                .no-print, .btn, .select2, .form-check { display: none !important; }
                .accordion-button::after { display: none !important; }
                .accordion-button:not(.collapsed) { background-color: #e3f2fd !important; }
                .alert { border: 1px solid #ddd; padding: 10px; margin: 10px 0; }
                h1, h2, h3, h4, h5, h6 { color: #000; }
            </style>
        </head>
        <body>
            <div style="text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 15px;">
                <h2>التقرير الشامل للمخزون</h2>
                <p>تاريخ الطباعة: ${new Date().toLocaleDateString('ar-EG')}</p>
            </div>
            ${statsContent}
            ${printContent}
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank', 'width=1000,height=600');
    printWindow.document.open();
    printWindow.document.write(fullContent);
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
        setTimeout(() => printWindow.close(), 1000);
    }, 500);
}

// تصدير إلى Excel
function exportToExcel() {
    Swal.fire({
        icon: 'info',
        title: 'تصدير إلى Excel',
        html: `
            <div class="text-start">
                <p>سيتم إضافة خاصية التصدير إلى Excel قريباً.</p>
                <p class="text-muted small">للحصول على نسخة من التقرير يمكنك استخدام زر "طباعة التقرير"</p>
            </div>
        `,
        confirmButtonText: 'حسناً'
    });
}
</script>
@endsection