

<?php $__env->startSection('title', 'تقرير مخزون الوحدة'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-building me-2"></i> تقرير مخزون الوحدة</h4>
                    <small class="opacity-75">عرض جميع الأصناف المتاحة في وحدة المشروع المحددة</small>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="row mb-5">
                <div class="col-md-8 offset-md-2">
                    <div class="card border-primary">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="fas fa-search me-2"></i> اختر المشروع والوحدة</h5>
                        </div>
                        <div class="card-body">
                            <form id="unitSelectionForm">
                                <?php echo csrf_field(); ?>
                                <div class="row">
                                    <!-- ✅ فلتر المشروع -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-danger">
                                            <i class="fas fa-building me-1"></i> اختر المشروع <span class="text-danger">*</span>
                                        </label>
                                        <select id="project_filter" class="form-control select2" style="width: 100%;">
                                            <option value="">-- اختر مشروع --</option>
                                            <?php $__currentLoopData = $projects ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($project->id); ?>" <?php echo e(($selectedProjectId ?? '') == $project->id ? 'selected' : ''); ?>>
                                                    <?php echo e($project->name); ?>

                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </div>
                                    
                                    <!-- ✅ الوحدة -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">
                                            <i class="fas fa-layer-group me-1"></i> اختر الوحدة <span class="text-danger">*</span>
                                        </label>
                                        <select id="unit_select" class="form-control select2" style="width: 100%;" required>
                                            <option value="">-- اختر وحدة --</option>
                                            <?php $__currentLoopData = $units ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($unit->id); ?>" data-warehouse-id="<?php echo e($unit->warehouse_id); ?>">
                                                    <?php echo e($unit->unit_name); ?> (<?php echo e($unit->warehouse->name ?? 'غير محدد'); ?>)
                                                </option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-12 mt-4 text-center">
                                        <button type="button" class="btn btn-primary btn-lg px-5" id="showReportBtn" disabled>
                                            <i class="fas fa-chart-pie me-2"></i> عرض التقرير
                                        </button>
                                        <a href="<?php echo e(route('project-stocks-reports.index')); ?>" class="btn btn-outline-secondary btn-lg px-5 ms-2">
                                            <i class="fas fa-box me-2"></i> تقرير الصنف
                                        </a>
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('المنظومة')): ?>
                                        <a href="<?php echo e(route('project-stocks-reports.comprehensive')); ?>" class="btn btn-outline-info btn-lg px-5 ms-2">
                                            <i class="fas fa-chart-network me-2"></i> التقرير الشامل
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- سوف تظهر نتيجة التقرير هنا -->
            <div id="reportContainer" style="display: none;"></div>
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

.select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
    padding-right: 10px;
    text-align: right;
    font-size: 16px;
}

#reportContainer {
    animation: fadeIn 0.5s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* تنسيقات الجدول */
.table th {
    background-color: #2c3e50;
    color: white;
    text-align: center;
    vertical-align: middle;
}

.table td {
    vertical-align: middle;
}

.progress {
    height: 25px;
}

.badge {
    font-size: 0.9em;
    padding: 5px 10px;
}

.card {
    transition: transform 0.2s;
}

.card:hover {
    transform: translateY(-2px);
}

.bg-purple {
    background-color: #6f42c1 !important;
}
</style>

<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// ====================================================
// متغيرات عامة
// ====================================================
let currentReportData = null;
let allUnits = [];
let selectedUnitId = null;
let selectedProjectId = null;

// ====================================================
// دوال عامة (Global Functions)
// ====================================================

// دالة الطباعة الاحترافية
function printUnitReport() {
    if (!currentReportData) {
        Swal.fire({
            icon: 'warning',
            title: 'تحذير',
            text: 'لا يوجد تقرير لعرضه',
            confirmButtonText: 'حسناً'
        });
        return;
    }

    const { unit, products, totals } = currentReportData;
    
    const currentDate = new Date().toLocaleDateString('ar-EG', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        weekday: 'long',
        numberingSystem: 'latn'
    });
    
    const currentTime = new Date().toLocaleTimeString('ar-EG', {
        numberingSystem: 'latn'
    });

    // إنشاء محتوى الطباعة
    const printContent = `
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <title>تقرير مخزون الوحدة - ${unit.unit_name}</title>
            <style>
                @page {
                    size: A4;
                    margin: 15mm 20mm;
                }
                body {
                    font-family: 'Arial', 'Tahoma', sans-serif;
                    line-height: 1.4;
                    color: #000;
                    background-color: #fff;
                    margin: 15px;
                    padding: 15px;
                    font-size: 14px;
                }
                .print-header {
                    text-align: center;
                    border-bottom: 2px solid #2c3e50;
                    padding-bottom: 10px;
                    margin-bottom: 15px;
                }
                .print-header h1 {
                    color: #2c3e50;
                    font-size: 22px;
                    margin-bottom: 6px;
                }
                .print-header h2 {
                    color: #3498db;
                    font-size: 18px;
                    margin-bottom: 4px;
                }
                .unit-info {
                    background-color: #f8f9fa;
                    padding: 10px;
                    margin-bottom: 12px;
                    border-radius: 5px;
                    border: 1px solid #dee2e6;
                }
                .stats-cards {
                    display: flex;
                    justify-content: space-between;
                    margin: 12px 0;
                    flex-wrap: wrap;
                }
                .stat-card {
                    flex: 1;
                    min-width: 80px;
                    margin: 0 4px 6px 4px;
                    padding: 8px;
                    text-align: center;
                    border: 1px solid #ddd;
                    border-radius: 6px;
                }
                .stat-card h4 {
                    font-size: 12px;
                    color: #666;
                    margin-bottom: 5px;
                }
                .stat-card .value {
                    font-size: 18px;
                    font-weight: bold;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 12px 0;
                    font-size: 13px;
                }
                table th {
                    background-color: #2c3e50;
                    color: white;
                    padding: 6px;
                    text-align: center;
                    border: 1px solid #ddd;
                    font-size: 12px;
                    font-weight: bold;
                }
                table td {
                    padding: 5px;
                    border: 1px solid #ddd;
                    font-size: 13px;
                    text-align: center;
                }
                table tr:nth-child(even) {
                    background-color: #f9f9f9;
                }
                .progress {
                    height: 12px;
                    margin-bottom: 2px;
                    background-color: #e9ecef;
                    border-radius: 8px;
                    overflow: hidden;
                }
                .progress-bar {
                    height: 100%;
                    text-align: center;
                    line-height: 12px;
                    color: white;
                    font-size: 8px;
                }
                .footer {
                    text-align: center;
                    margin-top: 15px;
                    padding-top: 8px;
                    border-top: 1px solid #ddd;
                    font-size: 9px;
                    color: #666;
                }
                .badge {
                    display: inline-block;
                    padding: 3px 6px;
                    font-size: 9px;
                    font-weight: bold;
                    border: 1px solid #000;
                    border-radius: 2px;
                    background-color: transparent !important;
                    color: #000 !important;
                }
                .text-success { color: #28a745 !important; }
                .text-danger { color: #dc3545 !important; }
                .text-warning { color: #ffc107 !important; }
                .text-info    { color: #17a2b8 !important; }
                .bg-success   { background-color: #28a745 !important; }
                .bg-danger    { background-color: #dc3545 !important; }
                .bg-warning   { background-color: #ffc107 !important; }
                .bg-info      { background-color: #17a2b8 !important; }
                .bg-secondary { background-color: #6c757d !important; }
                .bg-purple    { background-color: #6f42c1 !important; }
            </style>
        </head>
        <body>
            <div class="print-header">
                <img src="<?php echo e(asset('/img/logoo.png')); ?>" alt="شعار الشركة" style="height: 60px; object-fit: contain;">
                <p style="margin: 0; font-weight: bold; font-size: 19px;"><?php echo e(config('app.company_name')); ?></p>
                <h1>تقرير مخزون الوحدة</h1>
                <h2>${unit.unit_name}</h2>
                <p><strong>المشروع:</strong> ${unit.project_name}</p>
                <p><strong>تاريخ التقرير:</strong> ${currentDate} | <strong>الوقت:</strong> ${currentTime}</p>
            </div>
            
            <div class="unit-info">
                <div style="display: flex; justify-content: space-between;">
                    <div>
                        <p><strong>اسم الوحدة:</strong> ${unit.unit_name}</p>
                        <p><strong>المشروع:</strong> ${unit.project_name}</p>
                        <p><strong>عدد الأصناف:</strong> ${products.length}</p>
                    </div>
                    <div>
                        <p><strong>إجمالي المطلوب:</strong> ${totals.total_requested.toFixed(3)}</p>
                        <p><strong>إجمالي المستلم:</strong> ${totals.total_allocated.toFixed(3)}</p>
                        <p><strong>نسبة الاستلام:</strong> ${totals.receipt_percentage.toFixed(1)}%</p>
                    </div>
                </div>
            </div>
            
            <div class="stats-cards">
                <div class="stat-card" style="border-left: 4px solid #6c757d;">
                    <h4>المطلوب</h4>
                    <div class="value">${totals.total_requested.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #28a745;">
                    <h4>المستلم</h4>
                    <div class="value">${totals.total_allocated.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #007bff;">
                    <h4>المصروف</h4>
                    <div class="value">${totals.total_dispatched.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #ffc107;">
                    <h4>المرتجع</h4>
                    <div class="value">${totals.total_returned.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #6f42c1;">
                    <h4>التحويلات</h4>
                    <div class="value">${(totals.total_transferred_in - totals.total_transferred_out).toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #17a2b8;">
                    <h4>المتاح</h4>
                    <div class="value">${totals.total_available.toFixed(3)}</div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>الصنف</th>
                        <th>الوحدة</th>
                        <th>المطلوب</th>
                        <th>المستلم</th>
                        <th>المصروف</th>
                        <th>المرتجع</th>
                        <th>تحول</th>
                        <th>المتاح</th>
                        <th>الاستلام %</th>
                    </tr>
                </thead>
                <tbody>
                    ${products.map(product => {
                        const netTransfer = product.transferred_in - product.transferred_out;
                        const transferDisplay = netTransfer > 0.001 ? `+${netTransfer.toFixed(3)}` : 
                                               netTransfer < -0.001 ? netTransfer.toFixed(3) : '0.000';
                        
                        return `
                            <tr style="${product.available <= 0 ? 'background-color: #ffe6e6;' : 
                                       product.available < product.allocated * 0.3 ? 'background-color: #fff3cd;' : ''}">
                                <td>${product.product_name}${product.barcode ? '<br><small>' + product.barcode + '</small>' : ''}</td>
                                <td>${product.product_unit}</td>
                                <td>${product.requested.toFixed(3)}</td>
                                <td>${product.allocated.toFixed(3)}</td>
                                <td>${product.dispatched.toFixed(3)}</td>
                                <td>${product.returned.toFixed(3)}</td>
                                <td style="${netTransfer > 0 ? 'color: #28a745; font-weight: bold;' : 
                                           netTransfer < 0 ? 'color: #dc3545; font-weight: bold;' : ''}">
                                    ${transferDisplay}
                                </td>
                                <td>${product.available.toFixed(3)}</td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar ${product.receipt_percentage >= 100 ? 'bg-success' : 
                                                               product.receipt_percentage >= 50 ? 'bg-warning' : 'bg-danger'}" 
                                             style="width: ${Math.min(product.receipt_percentage, 100)}%">
                                            ${product.receipt_percentage.toFixed(1)}%
                                        </div>
                                    </div>
                                    <small>${product.allocated.toFixed(3)}/${product.requested.toFixed(3)}</small>
                                </td>
                            </tr>
                        `;
                    }).join('')}
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>الإجمالي</strong></td>
                        <td><strong>${totals.total_requested.toFixed(3)}</strong></td>
                        <td><strong>${totals.total_allocated.toFixed(3)}</strong></td>
                        <td><strong>${totals.total_dispatched.toFixed(3)}</strong></td>
                        <td><strong>${totals.total_returned.toFixed(3)}</strong></td>
                        <td><strong>${(totals.total_transferred_in - totals.total_transferred_out).toFixed(3)}</strong></td>
                        <td><strong>${totals.total_available.toFixed(3)}</strong></td>
                        <td><strong>${totals.receipt_percentage.toFixed(1)}%</strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <div class="footer">
                <p>صفحة 1 من 1 | تم الطباعة بواسطة: <?php echo e(auth()->user()->name); ?> | تاريخ الطباعة: ${currentDate} ${currentTime}</p>
                <p>© نظام إدارة المخازن - جميع الحقوق محفوظة</p>
            </div>
        </body>
        </html>
    `;

    const printWindow = window.open('', '_blank', 'width=1000,height=600');
    printWindow.document.open();
    printWindow.document.write(printContent);
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
        setTimeout(() => {
            printWindow.close();
        }, 1000);
    }, 500);
}

// إعادة التعيين
function resetSelection() {
    $('#project_filter').val('').trigger('change');
    $('#unit_select').val('').trigger('change');
    $('#reportContainer').hide().html('');
    $('#showReportBtn').prop('disabled', true);
    selectedUnitId = null;
    selectedProjectId = null;
    currentReportData = null;
    $('html, body').animate({
        scrollTop: 0
    }, 500);
}

// ====================================================
// دوال داخلية
// ====================================================

// تهيئة Select2
function initSelect2() {
    // تهيئة Select2 للمشاريع
    $('#project_filter').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dir: 'rtl',
        placeholder: 'اختر مشروع...',
        allowClear: true
    });
    
    // تهيئة Select2 للوحدات
    $('#unit_select').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dir: 'rtl',
        placeholder: 'اختر وحدة...',
        allowClear: true
    });
}

// جلب الوحدات حسب المشروع
function loadUnitsByProject(projectId) {
    const $unitSelect = $('#unit_select');
    
    // تعطيل مؤقتاً
    $unitSelect.prop('disabled', true);
    $unitSelect.empty().append('<option value="">جاري التحميل...</option>');
    
    $.ajax({
        url: "<?php echo e(route('project-stocks-reports.units-by-project')); ?>",
        method: 'GET',
        data: { project_id: projectId },
        success: function(response) {
            $unitSelect.prop('disabled', false);
            $unitSelect.empty();
            $unitSelect.append('<option value="">-- اختر وحدة --</option>');
            
            if (response.success && response.units.length > 0) {
                response.units.forEach(function(unit) {
                    $unitSelect.append(
                        `<option value="${unit.id}">${unit.unit_name} (${unit.warehouse_name})</option>`
                    );
                });
            } else {
                $unitSelect.append('<option value="" disabled>لا توجد وحدات</option>');
            }
            
            $unitSelect.trigger('change');
        },
        error: function() {
            $unitSelect.prop('disabled', false);
            $unitSelect.empty();
            $unitSelect.append('<option value="">-- اختر وحدة --</option>');
            $unitSelect.append('<option value="" disabled>حدث خطأ في التحميل</option>');
            
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'حدث خطأ في جلب الوحدات',
                confirmButtonText: 'حسناً'
            });
        }
    });
}

// جلب التقرير
function loadUnitReport(unitId) {
    const url = "<?php echo e(route('project-stocks-reports.unit-products', ['unitId' => ':unitId'])); ?>".replace(':unitId', unitId);
    
    // عرض مؤشر التحميل
    $('#reportContainer').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <h5 class="mt-3 text-primary">جاري تحميل التقرير...</h5>
            <p class="text-muted">قد تستغرق العملية بضع ثوانٍ</p>
        </div>
    `).show();
    
    $('#showReportBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> جاري التحميل...');
    
    $.ajax({
        url: url,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                currentReportData = response;
                displayUnitReport(response);
                $('html, body').animate({
                    scrollTop: $('#reportContainer').offset().top - 100
                }, 500);
                
                Swal.fire({
                    icon: 'success',
                    title: 'تم تحميل التقرير',
                    text: 'تم تحميل التقرير بنجاح. يمكنك الآن طباعته.',
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                $('#reportContainer').html(`
                    <div class="alert alert-danger text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <h4>خطأ في تحميل التقرير</h4>
                        <p>${response.message || 'حدث خطأ غير متوقع'}</p>
                    </div>
                `);
            }
            $('#showReportBtn').prop('disabled', false).html('<i class="fas fa-chart-pie me-2"></i> عرض التقرير');
        },
        error: function(xhr) {
            console.error('Error loading report:', xhr);
            $('#reportContainer').html(`
                <div class="alert alert-danger text-center py-4">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                    <h4>فشل في تحميل التقرير</h4>
                    <p>تعذر الاتصال بالخادم. يرجى التحقق من اتصال الإنترنت والمحاولة مرة أخرى.</p>
                    <button class="btn btn-primary mt-3" onclick="loadUnitReport(${unitId})">
                        <i class="fas fa-redo me-2"></i> إعادة المحاولة
                    </button>
                </div>
            `);
            $('#showReportBtn').prop('disabled', false).html('<i class="fas fa-chart-pie me-2"></i> عرض التقرير');
        }
    });
}

// عرض التقرير
function displayUnitReport(data) {
    if (!data || !data.unit || !data.products || !data.totals) {
        $('#reportContainer').html(`
            <div class="alert alert-danger text-center py-4">
                <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                <h4>خطأ في بيانات التقرير</h4>
                <p>البيانات غير مكتملة أو غير صحيحة</p>
                <button class="btn btn-primary mt-3" onclick="resetSelection()">
                    <i class="fas fa-redo me-2"></i> العودة للاختيار
                </button>
            </div>
        `);
        return;
    }
    
    const { unit, products, totals } = data;
    
    const safeTotals = {
        products_count: totals.products_count || 0,
        total_requested: parseFloat(totals.total_requested || 0),
        total_allocated: parseFloat(totals.total_allocated || 0),
        total_dispatched: parseFloat(totals.total_dispatched || 0),
        total_returned: parseFloat(totals.total_returned || 0),
        total_transferred_out: parseFloat(totals.total_transferred_out || 0),
        total_transferred_in: parseFloat(totals.total_transferred_in || 0),
        total_available: parseFloat(totals.total_available || 0),
        receipt_percentage: parseFloat(totals.receipt_percentage || 0)
    };
    
    let tableRows = '';

    if (Array.isArray(products)) {
        products.forEach(product => {
            const netTransfer = parseFloat(product.transferred_in || 0) - parseFloat(product.transferred_out || 0);
            let transferDisplay = '0.000';
            let transferClass = 'text-muted';
            let arrow = '';

            if (netTransfer > 0.001) {
                transferDisplay = `+${netTransfer.toFixed(3)}`;
                transferClass = 'text-success fw-bold';
                arrow = '<i class="fas fa-arrow-up me-1"></i>';
            } else if (netTransfer < -0.001) {
                transferDisplay = netTransfer.toFixed(3);
                transferClass = 'text-danger fw-bold';
                arrow = '<i class="fas fa-arrow-down me-1"></i>';
            }

            let rowClass = '';
            const available = parseFloat(product.available || 0);
            const allocated = parseFloat(product.allocated || 0);
            
            if (available <= 0) rowClass = 'table-danger';
            else if (available < allocated * 0.3) rowClass = 'table-warning';

            let progressBarClass = 'bg-success';
            const receiptPercentage = parseFloat(product.receipt_percentage || 0);
            if (receiptPercentage < 50) progressBarClass = 'bg-danger';
            else if (receiptPercentage < 100) progressBarClass = 'bg-warning';

            tableRows += `
                <tr class="${rowClass}">
                    <td>
                        <strong>${product.product_name || 'غير محدد'}</strong>
                        ${product.barcode ? '<br><small class="text-muted"><i class="fas fa-barcode"></i> ' + product.barcode + '</small>' : ''}
                    </td>
                    <td class="text-center">${product.product_unit || 'وحدة'}</td>
                    <td class="text-center"><span class="badge bg-secondary">${(product.requested || 0).toFixed(3)}</span></td>
                    <td class="text-center"><span class="badge bg-success">${(product.allocated || 0).toFixed(3)}</span></td>
                    <td class="text-center"><span class="badge bg-primary">${(product.dispatched || 0).toFixed(3)}</span></td>
                    <td class="text-center"><span class="badge bg-warning">${(product.returned || 0).toFixed(3)}</span></td>
                    <td class="text-center ${transferClass}">${arrow}${transferDisplay}</td>
                    <td class="text-center"><span class="badge bg-info fs-6">${available.toFixed(3)}</span></td>
                    <td class="text-center">
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar ${progressBarClass}" role="progressbar" 
                                 style="width: ${Math.min(receiptPercentage, 100)}%" 
                                 aria-valuenow="${receiptPercentage}" aria-valuemin="0" aria-valuemax="100">
                                ${receiptPercentage.toFixed(1)}%
                            </div>
                        </div>
                        <small class="text-muted d-block">${(product.allocated || 0).toFixed(3)}/${(product.requested || 0).toFixed(3)}</small>
                    </td>
                </tr>
            `;
        });
    }

    const currentDate = new Date().toLocaleDateString('ar-EG', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        weekday: 'long',
        numberingSystem: 'latn'
    });
    
    const currentTime = new Date().toLocaleTimeString('ar-EG', {
        numberingSystem: 'latn'
    });

    const reportHTML = `
        <div class="card border-success shadow-lg" id="reportContent">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-building me-2"></i> تقرير مخزون الوحدة</h4>
                        <small>${unit.unit_name || ''} - ${unit.project_name || ''}</small>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light btn-sm me-2" onclick="printUnitReport()">
                            <i class="fas fa-print me-1"></i> طباعة 
                        </button>
                        <button type="button" class="btn btn-light btn-sm" onclick="resetSelection()">
                            <i class="fas fa-redo me-1"></i> وحدة جديدة
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
                <!-- معلومات الوحدة -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="alert alert-light border">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-2"><i class="fas fa-building me-2"></i> ${unit.unit_name || ''}</h5>
                                    <p class="mb-1"><strong><i class="fas fa-project-diagram me-2"></i>المشروع:</strong> ${unit.project_name || ''}</p>
                                    <p class="mb-1"><strong><i class="fas fa-boxes me-2"></i>عدد الأصناف:</strong> ${safeTotals.products_count}</p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><i class="fas fa-calendar-alt me-2"></i> <strong>تاريخ التقرير:</strong> ${currentDate}</p>
                                    <p class="mb-1"><i class="fas fa-clock me-2"></i> <strong>وقت التقرير:</strong> ${currentTime}</p>
                                    <p class="mb-1"><i class="fas fa-user me-2"></i> <strong>المستخدم:</strong> <?php echo e(auth()->user()->name); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- بطاقات الإحصائيات -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-clipboard-list"></i> المطلوب</h6>
                                <h5 class="mb-0">${safeTotals.total_requested.toFixed(3)}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-truck-loading"></i> المستلم</h6>
                                <h5 class="mb-0">${safeTotals.total_allocated.toFixed(3)}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-primary text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-truck"></i> المصروف</h6>
                                <h5 class="mb-0">${safeTotals.total_dispatched.toFixed(3)}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-undo"></i> المرتجع</h6>
                                <h5 class="mb-0">${safeTotals.total_returned.toFixed(3)}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-purple text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-exchange-alt"></i> التحويلات</h6>
                                <h5 class="mb-0">${(safeTotals.total_transferred_in - safeTotals.total_transferred_out).toFixed(3)}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-info text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-check-circle"></i> المتاح</h6>
                                <h5 class="mb-0">${safeTotals.total_available.toFixed(3)}</h5>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- جدول الأصناف -->
                ${products && products.length > 0 ? `
                <div class="table-responsive">
                    <table class="table table-bordered table-hover DataTable" id="productsTable">
                        <thead class="table-dark">
                            <tr>
                                <th width="20%">الصنف</th>
                                <th width="8%" class="text-center">الوحدة</th>
                                <th width="10%" class="text-center">المطلوب</th>
                                <th width="10%" class="text-center">المستلم</th>
                                <th width="10%" class="text-center">المصروف</th>
                                <th width="10%" class="text-center">المرتجع</th>
                                <th width="10%" class="text-center">تحول</th>
                                <th width="10%" class="text-center">المتاح</th>
                                <th width="12%" class="text-center">الاستلام %</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${tableRows}
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2" class="text-center">الإجمالي</th>
                                <th class="text-center">${safeTotals.total_requested.toFixed(3)}</th>
                                <th class="text-center">${safeTotals.total_allocated.toFixed(3)}</th>
                                <th class="text-center">${safeTotals.total_dispatched.toFixed(3)}</th>
                                <th class="text-center">${safeTotals.total_returned.toFixed(3)}</th>
                                <th class="text-center">${(safeTotals.total_transferred_in - safeTotals.total_transferred_out).toFixed(3)}</th>
                                <th class="text-center">${safeTotals.total_available.toFixed(3)}</th>
                                <th class="text-center">${safeTotals.receipt_percentage.toFixed(1)}%</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                ` : `
                <div class="alert alert-warning text-center">
                    <i class="fas fa-box-open fa-3x mb-3"></i>
                    <h4>لا توجد بيانات</h4>
                    <p>لا توجد أصناف مسجلة لهذه الوحدة</p>
                </div>
                `}

                <!-- ملاحظات -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="alert alert-light border shadow-sm">
                            <h6><i class="fas fa-info-circle me-2"></i> ملاحظات:</h6>
                            <ul class="mb-0">
                                <li><strong>المتاح = المستلم - المصروف + المرتجع - التحويلات الصادرة + التحويلات الواردة</strong></li>
                                <li><span class="text-danger">■</span> اللون الأحمر يشير إلى عدم وجود كميات متاحة</li>
                                <li><span class="text-warning">■</span> اللون الأصفر يشير إلى أن الكمية المتاحة أقل من 30% من المستلم</li>
                                <li>يتم حساب نسبة الاستلام بناءً على الكمية المستلمة مقارنة بالكمية المطلوبة</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    $('#reportContainer').html(reportHTML);
}

// ====================================================
// تهيئة الصفحة
// ====================================================
$(document).ready(function() {
    // تهيئة Select2
    initSelect2();
    
    // ===== عند تغيير المشروع =====
    $('#project_filter').on('change', function() {
        const projectId = $(this).val();
        selectedProjectId = projectId;
        
        // reset الوحدة
        $('#unit_select').val('').trigger('change');
        $('#showReportBtn').prop('disabled', true);
        
        if (projectId) {
            loadUnitsByProject(projectId);
        } else {
            $('#unit_select').empty().append('<option value="">-- اختر وحدة --</option>');
            $('#unit_select').trigger('change');
        }
    });
    
    // ===== عند تغيير الوحدة =====
    $('#unit_select').on('change', function() {
        selectedUnitId = $(this).val();
        $('#showReportBtn').prop('disabled', !selectedUnitId);
    });
    
    // ===== زر عرض التقرير =====
    $('#showReportBtn').on('click', function() {
        if (!selectedUnitId) {
            Swal.fire({
                icon: 'warning',
                title: 'تحذير',
                text: 'يجب اختيار وحدة أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }

        loadUnitReport(selectedUnitId);
    });
    
    // ===== إذا كان هناك مشروع محدد مسبقاً =====
    const initialProjectId = $('#project_filter').val();
    if (initialProjectId) {
        loadUnitsByProject(initialProjectId);
    }
});

// جعل الدوال متاحة على window
window.printUnitReport = printUnitReport;
window.resetSelection = resetSelection;
</script>

<!-- تنسيقات الطباعة -->
<style>
@media print {
    body * {
        visibility: hidden;
    }
    
    #reportContent, #reportContent * {
        visibility: visible;
    }
    
    #reportContent {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 0;
        border: none !important;
        box-shadow: none !important;
    }
    
    .card-header {
        background-color: #2c3e50 !important;
        color: white !important;
        border-bottom: 3px solid #000 !important;
    }
    
    .btn, .no-print, .select2-container, .card-header .btn {
        display: none !important;
    }
    
    .alert {
        border: 1px solid #ddd !important;
        background-color: #f9f9f9 !important;
    }
    
    .badge {
        border: 1px solid #000 !important;
        color: #000 !important;
        background-color: transparent !important;
    }
    
    .progress-bar {
        -webkit-print-color-adjust: exact !important;
        color-adjust: exact !important;
    }
    
    table {
        font-size: 10px !important;
        page-break-inside: auto !important;
    }
    
    tr {
        page-break-inside: avoid !important;
        page-break-after: auto !important;
    }
    
    thead {
        display: table-header-group !important;
    }
    
    tfoot {
        display: table-footer-group !important;
    }
}

.fas {
    margin-left: 5px;
}

.badge {
    min-width: 70px;
}

.progress {
    box-shadow: inset 0 1px 2px rgba(0,0,0,0.1);
}

.table-hover tbody tr:hover {
    background-color: rgba(0,0,0,0.075);
}

.text-center {
    font-weight: bold;
}

@media (max-width: 768px) {
    .card-body {
        padding: 15px;
    }
    
    .table-responsive {
        font-size: 12px;
    }
    
    .badge {
        font-size: 0.8em;
        padding: 3px 6px;
    }
}

.bg-purple {
    background-color: #6f42c1 !important;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/project_stocks/report.blade.php ENDPATH**/ ?>