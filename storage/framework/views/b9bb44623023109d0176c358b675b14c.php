

<?php $__env->startSection('title', 'تقارير مخزون المشاريع'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-chart-bar me-2"></i> تقارير مخزون المشاريع</h4>
                    <small class="opacity-75">عرض تفصيلي لتوزيعات الأصناف على وحدات المشاريع</small>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="row mb-5">
                <div class="col-md-8 offset-md-2">
                    <div class="card border-primary">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="fas fa-search me-2"></i> اختر الصنف لعرض التقرير</h5>
                        </div>
                        <div class="card-body">
                            <form id="productSelectionForm">
                                <?php echo csrf_field(); ?>
                                <div class="row">
                                    <div class="col-md-12">
                                        <label class="form-label fw-bold">اختر الصنف <span class="text-danger">*</span></label>
                                        <select id="product_select" class="form-control select2" style="width: 100%;" required>
                                            <option value="">ابحث أو اختر صنف...</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-12 mt-4 text-center">
                                        <button type="button" class="btn btn-primary btn-lg px-5" id="showReportBtn" disabled>
                                            <i class="fas fa-chart-pie me-2"></i> عرض التقرير
                                        </button>
                                        <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-outline-secondary btn-lg px-5 ms-2">
                                            <i class="fas fa-home me-2"></i> العودة
                                        </a>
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
let allProducts = [];
let selectedProductId = null;
let barcodeMap = {};

// ====================================================
// دوال عامة (Global Functions)
// ====================================================

// دالة الطباعة الاحترافية - مصححة
function printReport() {
    if (!currentReportData) {
        Swal.fire({
            icon: 'warning',
            title: 'تحذير',
            text: 'لا يوجد تقرير لعرضه',
            confirmButtonText: 'حسناً'
        });
        return;
    }

    const { product, distributions, totals } = currentReportData;
    
    // حساب النسب - محسوبة بشكل صحيح
    const totalRequested = distributions.reduce((sum, dist) => sum + (dist.requested || 0), 0);
    const totalAllocated = distributions.reduce((sum, dist) => sum + (dist.allocated || 0), 0);
    const totalDispatched = distributions.reduce((sum, dist) => sum + (dist.dispatched || 0), 0);
    const totalReturned = distributions.reduce((sum, dist) => sum + (dist.returned || 0), 0);
    const totalTransferredIn = distributions.reduce((sum, dist) => sum + (dist.transferred_in || 0), 0);
    const totalTransferredOut = distributions.reduce((sum, dist) => sum + (dist.transferred_out || 0), 0);
    const totalAvailable = distributions.reduce((sum, dist) => sum + (dist.available || 0), 0);
    
    // 🔴 صافي التحويلات محسوب بشكل صحيح
    const netTransfer = totalTransferredIn - totalTransferredOut;
    
    const receiptPercentage = totalRequested > 0 
        ? (totalAllocated / totalRequested * 100).toFixed(1) 
        : (totalAllocated > 0 ? '100.0' : '0.0');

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

    // إنشاء محتوى الطباعة - مصحح
    const printContent = `
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <title>تقرير توزيعات الصنف - ${product.name}</title>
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

/* ===== Header ===== */
.print-header {
    text-align: center;
    border-bottom: 2px solid #2c3e50;
    padding-bottom: 10px;
    margin-bottom: 15px;
    page-break-after: avoid;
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

/* ===== Product Info ===== */
.product-info {
    background-color: #f8f9fa;
    padding: 10px;
    margin-bottom: 12px;
    border-radius: 5px;
    border: 1px solid #dee2e6;
    page-break-inside: avoid;
}

/* ===== Stats ===== */
.stats-cards {
    display: flex;
    justify-content: space-between;
    margin: 12px 0;
    flex-wrap: wrap;
    page-break-inside: avoid;
}

.stat-card {
    flex: 1;
    min-width: 80px;
    margin: 0 4px 6px 4px;
    padding: 8px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 6px;
    page-break-inside: avoid;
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

/* ===== Table ===== */
table {
    width: 100%;
    border-collapse: collapse;
    margin: 12px 0;
    font-size: 13px;
    page-break-inside: avoid;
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

/* ===== Progress ===== */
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

/* ===== Notes ===== */
.notes {
    margin-top: 20px;
    padding: 10px;
    border-top: 1px solid #ccc;
    font-size: 10px;
    page-break-inside: avoid;
}

/* ===== Footer ===== */
.footer {
    text-align: center;
    margin-top: 15px;
    padding-top: 8px;
    border-top: 1px solid #ddd;
    font-size: 9px;
    color: #666;
    page-break-before: auto;
}

/* ===== Badges ===== */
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

/* ===== Colors ===== */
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
.bg-primary   { background-color: #007bff !important; }
</style>

        </head>
        <body>
            <div class="print-header" style="display: flex; flex-direction: column; align-items: center; gap: 10px;">

                <!-- شعار الشركة -->
                <img src="<?php echo e(asset('/img/logoo.png')); ?>" alt="شعار الشركة" class="invoice-logo" style="height: 60px; object-fit: contain;">

                <!-- اسم الشركة -->
                <p class="company-line line-1 blue-text" style="margin: 0; font-weight: bold; font-size: 19px;">
                    <?php echo e(config('app.company_name')); ?>

                </p>

                <!-- العنوانين جنب بعض -->
                <div style="display: flex; justify-content: center; align-items: center; gap: 15px;">
                    <h1 style="margin: 0;">تقرير توزيعات الصنف</h1>
                    <h2 style="margin: 0; color: #3498db;">${product.name}</h2>
                </div>

                <!-- باقي المعلومات -->
                <div style="text-align: center; margin-top: 3px;">
                    <p><strong>الكود:</strong> ${product.barcodes || 'غير محدد'}</p>
                    <p><strong>تاريخ التقرير:</strong> ${currentDate} | <strong>الوقت:</strong> ${currentTime}</p>
                </div>

            </div>
            
           <div class="product-info" style="margin: 20px 0; display: flex; justify-content: center;">
    <div style="display: flex; gap: 50px; max-width: 600px; width: 100%;">

        <!-- العمود الأول -->
        <div style="flex: 1; min-width: 180px;">
            <p><strong>اسم الصنف:</strong> ${product.name}</p>
            ${product.barcodes ? '<p><strong>الباركود:</strong> ' + product.barcodes + '</p>' : ''}
            <p><strong>الوحدة:</strong> ${product.unit || 'غير محدد'}</p>
        </div>

        <!-- العمود الثاني -->
        <div style="flex: 1; min-width: 180px;">
            <p><strong>عدد الوحدات:</strong> ${distributions.length}</p>
            <p><strong>إجمالي المطلوب:</strong> ${totalRequested.toFixed(3)}</p>
            <p><strong>إجمالي المستلم:</strong> ${totalAllocated.toFixed(3)}</p>
            <p><strong>نسبة الاستلام:</strong> ${receiptPercentage}%</p>
        </div>

    </div>
</div>
            
            <!-- إحصائيات - مصححة -->
            <div class="stats-cards">
                <div class="stat-card" style="border-left: 4px solid #6c757d;">
                    <h4>المطلوب</h4>
                    <div class="value">${totalRequested.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #28a745;">
                    <h4>المستلم</h4>
                    <div class="value">${totalAllocated.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #007bff;">
                    <h4>المصروف</h4>
                    <div class="value">${totalDispatched.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #ffc107;">
                    <h4>المرتجع</h4>
                    <div class="value">${totalReturned.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #6f42c1;">
                    <h4>التحويلات</h4>
                    <div class="value">${netTransfer.toFixed(3)}</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid #17a2b8;">
                    <h4>المتاح</h4>
                    <div class="value">${totalAvailable.toFixed(3)}</div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>الوحدة</th>
                        <th>المشروع</th>
                        <th>المطلوب</th>
                        <th>المستلم</th>
                        <th>المصروف</th>
                        <th>المرتجع</th>
                        <th>التحويلات</th>
                        <th>المتاح</th>
                        <th>الاستلام %</th>
                    </tr>
                </thead>
                <tbody>
                    ${distributions.map(dist => {
                        const netTransferDist = (dist.transferred_in || 0) - (dist.transferred_out || 0);
                        // 🔴 عرض مفصل للتحويلات
                        let transferDisplay = '0.000';
                        if (dist.transferred_in > 0 || dist.transferred_out > 0) {
                            transferDisplay = `
                                <div class="small">
                                    ${dist.transferred_in > 0 ? `<span class="text-success">+${dist.transferred_in.toFixed(3)} وارد</span>` : ''}
                                    ${dist.transferred_in > 0 && dist.transferred_out > 0 ? '<br>' : ''}
                                    ${dist.transferred_out > 0 ? `<span class="text-danger">-${dist.transferred_out.toFixed(3)} صادر</span>` : ''}
                                </div>
                                <div class="fw-bold ${netTransferDist > 0 ? 'text-success' : netTransferDist < 0 ? 'text-danger' : 'text-muted'}">
                                    ${netTransferDist > 0 ? '+' : ''}${netTransferDist.toFixed(3)} صافي
                                </div>
                            `;
                        }
                        
                        return `
                            <tr style="${dist.available <= 0 ? 'background-color: #ffe6e6;' : 
                                       dist.available < dist.allocated * 0.3 ? 'background-color: #fff3cd;' : ''}">
                                <td>${dist.unit_name}</td>
                                <td>${dist.project_name || 'غير محدد'}</td>
                                <td>${dist.requested.toFixed(3)}</td>
                                <td>${dist.allocated.toFixed(3)}</td>
                                <td>${dist.dispatched.toFixed(3)}</td>
                                <td>${dist.returned.toFixed(3)}</td>
                                <td>${transferDisplay}</td>
                                <td>${dist.available.toFixed(3)}</td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar ${dist.receipt_percentage >= 100 ? 'bg-success' : 
                                                               dist.receipt_percentage >= 50 ? 'bg-warning' : 'bg-danger'}" 
                                             style="width: ${Math.min(dist.receipt_percentage, 100)}%">
                                            ${dist.receipt_percentage.toFixed(1)}%
                                        </div>
                                    </div>
                                    <small>${dist.allocated.toFixed(3)}/${dist.requested.toFixed(3)}</small>
                                </td>
                            </tr>
                        `;
                    }).join('')}
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>الإجمالي</strong></td>
                        <td><strong>${totalRequested.toFixed(3)}</strong></td>
                        <td><strong>${totalAllocated.toFixed(3)}</strong></td>
                        <td><strong>${totalDispatched.toFixed(3)}</strong></td>
                        <td><strong>${totalReturned.toFixed(3)}</strong></td>
                        <td>
                            <div class="small">
                                ${totalTransferredIn > 0 ? `<span class="text-success">+${totalTransferredIn.toFixed(3)} وارد</span><br>` : ''}
                                ${totalTransferredOut > 0 ? `<span class="text-danger">-${totalTransferredOut.toFixed(3)} صادر</span>` : ''}
                                ${totalTransferredIn == 0 && totalTransferredOut == 0 ? '0.000' : ''}
                            </div>
                            <div class="fw-bold">
                                ${netTransfer > 0 ? '+' : ''}${netTransfer.toFixed(3)} صافي
                            </div>
                        </td>
                        <td><strong>${totalAvailable.toFixed(3)}</strong></td>
                        <td><strong>${receiptPercentage}%</strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <div class="notes">
                <p><strong>ملاحظات:</strong></p>
                <ul style="margin: 0; padding-right: 20px;">
                    <li>المتاح = المستلم - المصروف + المرتجع - التحويلات الصادرة + التحويلات الواردة</li>
                    <li>اللون الأحمر يشير إلى عدم وجود كميات متاحة</li>
                    <li>اللون الأصفر يشير إلى أن الكمية المتاحة أقل من 30% من المستلم</li>
                    <li>نسبة الاستلام = (المستلم ÷ المطلوب) × 100</li>
                    <li>تم إنشاء التقرير تلقائياً من نظام إدارة المخازن</li>
                </ul>
            </div>
            
            <div class="footer">
                <p>صفحة 1 من 1 | تم الطباعة بواسطة: <?php echo e(auth()->user()->name); ?> | تاريخ الطباعة: ${currentDate} ${currentTime}</p>
                <p>© نظام إدارة المخازن - جميع الحقوق محفوظة</p>
            </div>
        </body>
        </html>
    `;

    // فتح نافذة الطباعة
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

// ====================================================
// دوال داخلية (Private Functions)
// ====================================================

// جلب جميع المنتجات
function loadProducts() {
    $.ajax({
        url: "<?php echo e(route('project-stocks-reports.products.list')); ?>",
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                allProducts = response.products || [];
                initBarcodeMap();
                initSelect2();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ',
                    text: response.message || 'فشل في تحميل قائمة المنتجات',
                    confirmButtonText: 'حسناً'
                });
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading products:', error);
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'فشل في تحميل قائمة المنتجات. تأكد من اتصال الإنترنت وحاول مرة أخرى.',
                confirmButtonText: 'حسناً'
            });
        }
    });
}

// إنشاء خريطة الباركود
function initBarcodeMap() {
    barcodeMap = {};
    
    if (!allProducts || !Array.isArray(allProducts)) return;
    
    allProducts.forEach(product => {
        try {
            if (!product || !product.id) return;
            
            let barcodes = product.barcodes;
            if (!barcodes) return;
            
            if (typeof barcodes === 'string') {
                try {
                    barcodes = JSON.parse(barcodes);
                } catch (e) {
                    barcodes = barcodes.trim() ? [barcodes.trim()] : [];
                }
            }
            
            if (!Array.isArray(barcodes)) {
                barcodes = [barcodes];
            }
            
            barcodes.forEach(barcode => {
                if (barcode === null || barcode === undefined) return;
                const barcodeStr = String(barcode).trim();
                if (barcodeStr) {
                    barcodeMap[barcodeStr] = product.id;
                }
            });
            
        } catch (error) {
            console.error('خطأ في معالجة الباركود:', error);
        }
    });
}

// تهيئة Select2
function initSelect2() {
    const select2Data = allProducts.map(product => ({
        id: product.id,
        text: product.name + (product.barcodes ? ' (' + product.barcodes + ')' : ''),
        product: product
    }));

    $('#product_select').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dir: 'rtl',
        placeholder: 'ابحث بالاسم، الكود، ID، أو الباركود...',
        allowClear: true,
        minimumInputLength: 0,
        data: select2Data,
        matcher: function(params, data) {
            if (!params.term || params.term.trim() === '') {
                return data;
            }
            
            const term = params.term.toLowerCase().trim();
            if (!data.product) return null;
            
            // البحث في الاسم
            if (data.product.name && data.product.name.toLowerCase().includes(term)) {
                return data;
            }
            
            // البحث في الكود
            if (data.product.code && data.product.code.toLowerCase().includes(term)) {
                return data;
            }
            
            // البحث في ID
            if (data.id && data.id.toString().toLowerCase().includes(term)) {
                return data;
            }
            
            // البحث في الباركود
            if (data.product.barcodes) {
                try {
                    let barcodes = data.product.barcodes;
                    if (typeof barcodes === 'string') {
                        try {
                            barcodes = JSON.parse(barcodes);
                        } catch (e) {
                            barcodes = [barcodes];
                        }
                    }
                    
                    if (Array.isArray(barcodes)) {
                        for (let barcode of barcodes) {
                            if (barcode && String(barcode).toLowerCase().includes(term)) {
                                return data;
                            }
                        }
                    }
                } catch (error) {
                    // تجاهل الأخطاء
                }
            }
            
            return null;
        },
        templateResult: function(data) {
            if (!data.id || !data.product) return data.text;
            
            let text = data.product.name || 'بدون اسم';
            if (data.product.code) {
                text += ' <small class="text-info">(' + data.product.barcodes + ')</small>';
            }
            if (data.product.barcodes) {
                text += ' <small class="text-warning">[' + data.product.barcodes + ']</small>';
            }
            
            return $('<span>' + text + '</span>');
        },
        templateSelection: function(data) {
            if (!data.id || !data.product) return data.text;
            let text = data.product.name || 'بدون اسم';
            if (data.product.code) {
                text += ' (' + data.product.barcodes + ')';
            }
            return text;
        }
    });

    // عند تغيير الاختيار
    $('#product_select').on('change', function() {
        selectedProductId = $(this).val();
        $('#showReportBtn').prop('disabled', !selectedProductId);
    });
}

// جلب التقرير
function loadReport(productId) {
    const url = "<?php echo e(route('project-stocks-reports.distributions', ['productId' => ':productId'])); ?>".replace(':productId', productId);
    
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
                // حفظ بيانات التقرير للمتغير العام
                currentReportData = response;
                displayReport(response);
                $('html, body').animate({
                    scrollTop: $('#reportContainer').offset().top - 100
                }, 500);
                
                // إظهار رسالة نجاح
                Swal.fire({
                    icon: 'success',
                    title: 'تم تحميل التقرير',
                    text: 'تم تحميل التقرير بنجاح. يمكنك الآن طباعته .',
                    timer: 1000,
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
                    <button class="btn btn-primary mt-3" onclick="loadReport(${productId})">
                        <i class="fas fa-redo me-2"></i> إعادة المحاولة
                    </button>
                </div>
            `);
            $('#showReportBtn').prop('disabled', false).html('<i class="fas fa-chart-pie me-2"></i> عرض التقرير');
        }
    });
}

// عرض التقرير - النسخة المصححة
function displayReport(data) {
    console.log('بيانات العرض:', data);
    
    // التحقق من وجود البيانات الأساسية
    if (!data || !data.product || !data.distributions) {
        console.error('بيانات التقرير ناقصة!', data);
        $('#reportContainer').html(`
            <div class="alert alert-danger text-center py-4">
                <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                <h4>خطأ في البيانات</h4>
                <p>بيانات التقرير غير مكتملة أو تالفة</p>
                <pre>${JSON.stringify(data, null, 2)}</pre>
            </div>
        `);
        return;
    }
    
    const { product, distributions, totals } = data;
    
    // 🔴 التحقق من totals وتصحيحه إذا لزم الأمر
    let safeTotals = totals || {};
    
    // إذا كان totals فارغاً أو يحتوي على بيانات غير صحيحة، نحسبها يدوياً
    if (!totals || Object.keys(totals).length === 0) {
        console.log('Totals فارغة، نحسبها من التوزيعات');
        safeTotals = {
            products_count: distributions.length,
            total_requested: 0,
            total_allocated: 0,
            total_dispatched: 0,
            total_returned: 0,
            total_transferred_out: 0,
            total_transferred_in: 0,
            total_available: 0,
            receipt_percentage: 0
        };
        
        distributions.forEach(dist => {
            safeTotals.total_requested += parseFloat(dist.requested || 0);
            safeTotals.total_allocated += parseFloat(dist.allocated || 0);
            safeTotals.total_dispatched += parseFloat(dist.dispatched || 0);
            safeTotals.total_returned += parseFloat(dist.returned || 0);
            safeTotals.total_transferred_out += parseFloat(dist.transferred_out || 0);
            safeTotals.total_transferred_in += parseFloat(dist.transferred_in || 0);
            safeTotals.total_available += parseFloat(dist.available || 0);
        });
        
        safeTotals.receipt_percentage = safeTotals.total_requested > 0 
            ? (safeTotals.total_allocated / safeTotals.total_requested * 100) 
            : 0;
    }
    
    let tableRows = '';
    let totalRequested = 0;
    let totalAllocated = 0;
    let totalAvailable = 0;
    let totalTransferredIn = 0;
    let totalTransferredOut = 0;
    
    // 🔴 صافي التحويلات محسوب بشكل صحيح
    const netTransfer = safeTotals.total_transferred_in - safeTotals.total_transferred_out;

    // التحقق من كل توزيع قبل استخدامه
    distributions.forEach(dist => {
        // تأكد من وجود جميع الحقول
        dist = dist || {};
        const requested = parseFloat(dist.requested || 0);
        const allocated = parseFloat(dist.allocated || 0);
        const dispatched = parseFloat(dist.dispatched || 0);
        const returned = parseFloat(dist.returned || 0);
        const transferred_in = parseFloat(dist.transferred_in || 0);
        const transferred_out = parseFloat(dist.transferred_out || 0);
        const available = parseFloat(dist.available || 0);
        const receipt_percentage = parseFloat(dist.receipt_percentage || 0);
        const unit_name = dist.unit_name || 'غير محدد';
        const project_name = dist.project_name || 'غير محدد';
        
        totalRequested += requested;
        totalAllocated += allocated;
        totalAvailable += available;
        totalTransferredIn += transferred_in;
        totalTransferredOut += transferred_out;
        
        // 🔴 عرض مفصل للتحويلات
        const netTransferDist = transferred_in - transferred_out;
        let transferDisplay = '';
        
        if (transferred_in > 0 || transferred_out > 0) {
            transferDisplay = `
                <div class="small">
                    ${transferred_in > 0 ? `<span class="text-success">+${transferred_in.toFixed(3)} وارد</span>` : ''}
                    ${transferred_in > 0 && transferred_out > 0 ? '<br>' : ''}
                    ${transferred_out > 0 ? `<span class="text-danger">-${transferred_out.toFixed(3)} صادر</span>` : ''}
                </div>
                <div class="fw-bold ${netTransferDist > 0 ? 'text-success' : netTransferDist < 0 ? 'text-danger' : 'text-muted'}">
                    ${netTransferDist > 0 ? '+' : ''}${netTransferDist.toFixed(3)} صافي
                </div>
            `;
        } else {
            transferDisplay = '0.000';
        }

        let rowClass = '';
        if (available <= 0) rowClass = 'table-danger';
        else if (available < allocated * 0.3) rowClass = 'table-warning';

        let progressBarClass = 'bg-success';
        if (receipt_percentage < 50) progressBarClass = 'bg-danger';
        else if (receipt_percentage < 100) progressBarClass = 'bg-warning';

        tableRows += `
            <tr class="${rowClass}">
                <td><strong>${unit_name}</strong></td>
                <td class="text-center">${project_name}</td>
                <td class="text-center"><span class="badge bg-secondary" title="المطلوب في طلب الشراء">${requested.toFixed(3)}</span></td>
                <td class="text-center"><span class="badge bg-success" title="المستلم فعلياً">${allocated.toFixed(3)}</span></td>
                <td class="text-center"><span class="badge bg-primary">${dispatched.toFixed(3)}</span></td>
                <td class="text-center"><span class="badge bg-warning">${returned.toFixed(3)}</span></td>
                <td class="text-center">${transferDisplay}</td>
                <td class="text-center"><span class="badge bg-info fs-6">${available.toFixed(3)}</span></td>
                <td class="text-center">
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar ${progressBarClass}" role="progressbar" 
                             style="width: ${Math.min(receipt_percentage, 100)}%" 
                             aria-valuenow="${receipt_percentage}" aria-valuemin="0" aria-valuemax="100">
                            ${receipt_percentage.toFixed(1)}%
                        </div>
                    </div>
                    <small class="text-muted d-block">${allocated.toFixed(3)} من ${requested.toFixed(3)}</small>
                </td>
            </tr>
        `;
    });

    const receiptPercentage = totalRequested > 0 
        ? (totalAllocated / totalRequested * 100).toFixed(1) 
        : (totalAllocated > 0 ? '100.0' : '0.0');
    
    const usagePercentage = totalAllocated > 0 
        ? ((totalAllocated - totalAvailable) / totalAllocated * 100).toFixed(1) 
        : 0;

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

    // التأكد من product
    const productName = product?.name || 'غير محدد';
    const productUnit = product?.unit || 'غير محدد';
    const productBarcode = product?.barcode || product?.barcodes || '';

    const reportHTML = `
        <div class="card border-success shadow-lg" id="reportContent">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><i class="fas fa-chart-pie me-2"></i> تقرير توزيعات الصنف</h4>
                        <small>${productName} ${productBarcode ? '(' + productBarcode + ')' : ''}</small>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light btn-sm me-2" onclick="printReport()">
                            <i class="fas fa-print me-1"></i> طباعة احترافية
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
                <!-- معلومات المنتج -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="alert alert-light border">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-2"><i class="fas fa-box me-2"></i> ${productName}</h5>
                                    ${productBarcode ? '<p class="mb-1"><strong><i class="fas fa-qrcode me-2"></i>الباركود:</strong> <span class="badge bg-info">' + productBarcode + '</span></p>' : ''}
                                    <p class="mb-1"><strong><i class="fas fa-balance-scale me-2"></i>الوحدة:</strong> ${productUnit}</p>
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

                <!-- بطاقات الإحصائيات - مصححة -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-clipboard-list"></i> المطلوب</h6>
                                <h3 class="mb-0">${totalRequested.toFixed(3)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-truck-loading"></i> المستلم</h6>
                                <h3 class="mb-0">${totalAllocated.toFixed(3)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-primary text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-truck"></i> المصروف</h6>
                                <h3 class="mb-0">${safeTotals.total_dispatched.toFixed(3)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-undo"></i> المرتجع</h6>
                                <h3 class="mb-0">${safeTotals.total_returned.toFixed(3)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-purple text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-exchange-alt"></i> التحويلات</h6>
                                <h3 class="mb-0">${netTransfer.toFixed(3)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-info text-white shadow-sm">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-check-circle"></i> المتاح</h6>
                                <h3 class="mb-0">${totalAvailable.toFixed(3)}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- جدول التوزيعات - مصحح -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="distributionsTable">
                        <thead class="table-dark">
                            <tr>
                                <th width="15%">الوحدة</th>
                                <th width="15%" class="text-center">المشروع</th>
                                <th width="10%" class="text-center">المطلوب</th>
                                <th width="10%" class="text-center">المستلم</th>
                                <th width="10%" class="text-center">المصروف</th>
                                <th width="10%" class="text-center">المرتجع</th>
                                <th width="10%" class="text-center">التحويلات</th>
                                <th width="10%" class="text-center">المتاح</th>
                                <th width="10%" class="text-center">الاستلام %</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${tableRows || '<tr><td colspan="9" class="text-center text-muted">لا توجد بيانات</td></tr>'}
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2" class="text-center">الإجمالي</th>
                                <th class="text-center">${totalRequested.toFixed(3)}</th>
                                <th class="text-center">${totalAllocated.toFixed(3)}</th>
                                <th class="text-center">${safeTotals.total_dispatched.toFixed(3)}</th>
                                <th class="text-center">${safeTotals.total_returned.toFixed(3)}</th>
                                <th class="text-center">
                                    <div class="small">
                                        ${totalTransferredIn > 0 ? `<span class="text-success">+${totalTransferredIn.toFixed(3)} وارد</span><br>` : ''}
                                        ${totalTransferredOut > 0 ? `<span class="text-danger">-${totalTransferredOut.toFixed(3)} صادر</span>` : ''}
                                        ${totalTransferredIn == 0 && totalTransferredOut == 0 ? '0.000' : ''}
                                    </div>
                                    <div class="fw-bold">
                                        ${netTransfer > 0 ? '+' : ''}${netTransfer.toFixed(3)} صافي
                                    </div>
                                </th>
                                <th class="text-center">${totalAvailable.toFixed(3)}</th>
                                <th class="text-center">${receiptPercentage}%</th>
                            </tr>
                        </tfoot>
                    </table>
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
    // زر عرض التقرير
    $('#showReportBtn').on('click', function() {
        if (!selectedProductId) {
            Swal.fire({
                icon: 'warning',
                title: 'تحذير',
                text: 'يجب اختيار صنف أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }

        loadReport(selectedProductId);
    });

    // تهيئة الصفحة
    loadProducts();
});
</script>

<!-- تنسيقات الطباعة -->
<style>
/* تنسيقات الطباعة الاحترافية */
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
    
    .table-danger {
        background-color: rgba(220, 53, 69, 0.1) !important;
    }
    
    .table-warning {
        background-color: rgba(255, 193, 7, 0.1) !important;
    }
}

/* تنسيقات إضافية للعرض */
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

/* تحسين عرض الأرقام */
.text-center {
    font-weight: bold;
}

/* تحسين العرض على الأجهزة الصغيرة */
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

/* لون كارت التحويلات */
.bg-purple {
    background-color: #6f42c1 !important;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/project_stocks/index.blade.php ENDPATH**/ ?>