

<?php $__env->startSection('title', 'تقرير مقارنات العروض'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">📊 تقرير مقارنات العروض</h4>
            <div>
                <a href="<?php echo e(route('quotations.index')); ?>" class="btn btn-light btn-sm me-2">
                    ↩ العودة للعروض
                </a>
                <button class="btn btn-info btn-sm" onclick="printReport()">
                    🖨️ طباعة التقرير
                </button>
            </div>
        </div>
        
        <div class="card-body">
            <!-- بطاقات الإحصائيات -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-primary border-4 h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-primary mb-1">
                                        إجمالي المقارنات
                                    </div>
                                    <div class="h5 mb-0 fw-bold text-gray-800">
                                        <?php echo e(number_format($stats['total'])); ?>

                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-success border-4 h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-success mb-1">
                                        مقارنات مفتوحة
                                    </div>
                                    <div class="h5 mb-0 fw-bold text-gray-800">
                                        <?php echo e(number_format($stats['open'])); ?>

                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-unlock fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-warning border-4 h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-warning mb-1">
                                        مقارنات مغلقة
                                    </div>
                                    <div class="h5 mb-0 fw-bold text-gray-800">
                                        <?php echo e(number_format($stats['closed'])); ?>

                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-lock fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-info border-4 h-100">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs fw-bold text-info mb-1">
                                        تم إنشاء أوامر توريد
                                    </div>
                                    <div class="h5 mb-0 fw-bold text-gray-800">
                                        <?php echo e(number_format($stats['with_purchase_orders'])); ?>

                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- نموذج البحث والفلترة -->
            <div class="card border-info mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">🔍 بحث وتصفية</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="<?php echo e(route('supplier-quotations.comparisons-report')); ?>" id="searchForm">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">من تاريخ</label>
                                <input type="date" 
                                       name="from_date" 
                                       class="form-control"
                                       value="<?php echo e($fromDate); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">إلى تاريخ</label>
                                <input type="date" 
                                       name="to_date" 
                                       class="form-control"
                                       value="<?php echo e($toDate); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">رقم العرض</label>
                                <input type="text" 
                                       name="quotation_number" 
                                       class="form-control"
                                       placeholder="ابحث برقم العرض..."
                                       value="<?php echo e($request->quotation_number); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">المخزن</label>
                                <select name="warehouse_id" class="form-select">
                                    <option value="">جميع المخازن</option>
                                    <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($warehouse->id); ?>"
                                            <?php echo e($request->warehouse_id == $warehouse->id ? 'selected' : ''); ?>>
                                            <?php echo e($warehouse->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">حالة المقارنة</label>
                                <select name="comparison_status" class="form-select">
                                    <option value="">جميع الحالات</option>
                                    <option value="open" <?php echo e($request->comparison_status == 'open' ? 'selected' : ''); ?>>
                                        مفتوحة
                                    </option>
                                    <option value="closed" <?php echo e($request->comparison_status == 'closed' ? 'selected' : ''); ?>>
                                        مغلقة
                                    </option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">المورد</label>
                                <select name="supplier_id" class="form-select">
                                    <option value="">جميع الموردين</option>
                                    <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($supplier->id); ?>"
                                            <?php echo e($request->supplier_id == $supplier->id ? 'selected' : ''); ?>>
                                            <?php echo e($supplier->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">بحث عام</label>
                                <input type="text" 
                                       name="search" 
                                       class="form-control"
                                       placeholder="ابحث في كل المحتويات..."
                                       value="<?php echo e($request->search); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-fill">
                                        <i class="fas fa-search me-2"></i>بحث
                                    </button>
                                    <a href="<?php echo e(route('supplier-quotations.comparisons-report')); ?>" 
                                       class="btn btn-secondary">
                                        <i class="fas fa-redo me-2"></i>إعادة تعيين
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- جدول المقارنات -->
            <div class="card border-primary">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">📋 سجل المقارنات</h5>
                    <small>إجمالي <?php echo e($comparisons->total()); ?> مقارنة</small>
                </div>
                
                <div class="card-body p-0">
                    <?php if($comparisons->count() > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-striped mb-0 DataTable" id="comparisonsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="2%">#</th>
                                        <th class="text-center" width="13%">رقم العرض</th>
                                        <th class="text-center" width="15%">المخزن</th>
                                        <th class="text-center" width="25%">الموردين</th>
                                        <th class="text-center" width="5%">عدد الأصناف</th>
                                        <th class="text-center" width="15%">تاريخ الإنشاء</th>
                                        <th class="text-center" width="10%">الحالة</th>
                                        <th class="text-center" width="15%">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $comparisons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $quotation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                         <td><?php echo e($loop->iteration); ?></td>
                                        <td>
                                            <strong class="text-primary">
                                                <?php echo e($quotation->quotation_number); ?>

                                            </strong>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo e($quotation->items->count()); ?> صنف
                                            </small>
                                        </td>
                                        
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo e($quotation->warehouse->name); ?>

                                            </span>
                                        </td>
                                        
                                        <td>
                                            <div class="suppliers-list">
                                                <?php $__currentLoopData = $quotation->suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php
                                                        $response = $quotation->supplierResponses
                                                            ->where('supplier_id', $supplier->id)
                                                            ->first();
                                                        $hasPrices = $response && $response->items()->count() > 0;
                                                    ?>
                                                    <span class="badge mb-1 <?php echo e($hasPrices ? 'bg-success' : 'bg-secondary'); ?>"
                                                          title="<?php echo e($supplier->name); ?>">
                                                        <?php echo e(Str::limit($supplier->name, 20)); ?>

                                                        <?php if($hasPrices): ?>
                                                            <i class="fas fa-check ms-1"></i>
                                                        <?php endif; ?>
                                                    </span>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </div>
                                        </td>
                                        
                                        <td class="text-center">
                                            <span class="badge bg-primary">
                                                <?php echo e($quotation->items->count()); ?>

                                            </span>
                                        </td>
                                        
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span><?php echo e($quotation->created_at->format('Y-m-d')); ?></span>
                                                <small class="text-muted">
                                                    <?php echo e($quotation->created_at->format('H:i')); ?>

                                                </small>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <?php if($quotation->comparison_status === 'open'): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-unlock me-1"></i> مفتوحة
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-lock me-1"></i> مغلقة
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="<?php echo e(route('supplier-quotations.compare', $quotation->id)); ?>" 
                                                   class="btn btn-info"
                                                   title="عرض المقارنة">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                                                        <a href="<?php echo e(route('supplier-quotations.index', $quotation->id)); ?>" 
                                                           class="btn btn-warning"
                                                           title="تعديل العروض"
                                                           <?php echo e(!$quotation->isComparisonOpen() ? 'disabled' : ''); ?>>
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                <?php endif; ?>
                                                <a href="<?php echo e(route('quotations.show', $quotation->id)); ?>" 
                                                   class="btn btn-primary"
                                                   title="عرض التفاصيل">
                                                    <i class="fas fa-info-circle"></i>
                                                </a>
                                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                                                        <?php if($quotation->isComparisonOpen()): ?>
                                                            <a href="<?php echo e(route('purchase_orders.create')); ?>?quotation_id=<?php echo e($quotation->id); ?>" 
                                                               class="btn btn-success"
                                                               title="إنشاء أمر توريد">
                                                                <i class="fas fa-shopping-cart"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                        
                      
                    <?php else: ?>
                        <!-- حالة عدم وجود بيانات -->
                        <div class="text-center py-5">
                            <div class="empty-state">
                                <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">لا توجد مقارنات</h4>
                                <p class="text-muted mb-4">لم يتم إجراء أي مقارنات لعروض الأسعار بعد.</p>
                                <a href="<?php echo e(route('quotations.index')); ?>" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i> إنشاء عرض جديد
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- إحصائيات إضافية -->
            <?php if($comparisons->count() > 0): ?>
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card border-success">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0">📈 تحليل حسب الحالة</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="statusChart" height="150"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0">📅 توزيع حسب الشهر</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyChart" height="150"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>



<style>
/* تصميم البطاقات */
.card {
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    border-radius: 0.35rem;
}

.card-header {
    border-radius: 0.35rem 0.35rem 0 0 !important;
}

/* جدول المقارنات */
.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
    transform: scale(1.002);
    transition: all 0.2s;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(0, 0, 0, 0.02);
}

.suppliers-list {
    max-height: 80px;
    overflow-y: auto;
    display: flex;
    flex-wrap: wrap;
    gap: 3px;
}

.suppliers-list .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

.empty-state {
    padding: 3rem 1rem;
}

.empty-state i {
    opacity: 0.5;
}

/* أزرار الإجراءات */
.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

/* تصميم الطباعة */
@media print {
    .card-header .d-flex,
    .btn,
    .modal,
    #searchForm,
    .empty-state a,
    .card-footer {
        display: none !important;
    }
    
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    
    .table {
        font-size: 11px;
        border: 1px solid #ddd;
    }
    
    .badge {
        border: 1px solid #ddd;
        background-color: transparent !important;
        color: #000 !important;
    }
}
</style>

<!-- مكتبات Charts.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    // تحميل مكتبة Chart.js إذا كانت موجودة
    if (typeof Chart !== 'undefined' && $('#comparisonsTable tbody tr').length > 0) {
        createCharts();
    }
    
    // تصدير البيانات
    $('#exportBtn').on('click', function() {
        // حفظ فلترة البحث الحالية
        const filters = $('#searchForm').serialize();
        $('#exportFilters').val(filters);
        
        // عرض المودال
        const exportModal = new bootstrap.Modal(document.getElementById('exportModal'));
        exportModal.show();
    });
    
    // طباعة التقرير
window.printReport = function() {
    // جمع قيم الفلاتر بالطريقة الصحيحة
    const fromDate = $('input[name="from_date"]').val() || '';
    const toDate = $('input[name="to_date"]').val() || '';
    const resultsCount = $('#comparisonsTable tbody tr').length;

    // نافذة الطباعة
    const printWindow = window.open('', '_blank', 'width=1200,height=800');
    
    if (!printWindow) {
        alert('الرجاء السماح بالنوافذ المنبثقة للطباعة');
        return;
    }

    // بناء المحتوى الكامل
    const htmlContent = `
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>تقرير مقارنات العروض - ${new Date().toISOString().slice(0, 10)}</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Arial', 'Tajawal', sans-serif;
                    padding: 15px;
                    color: #333;
                    direction: rtl;
                }
                .print-header {
                    text-align: center;
                    margin-bottom: 20px;
                    border-bottom: 3px solid #007bff;
                    padding-bottom: 15px;
                }
                .print-header h2 {
                    color: #007bff;
                    margin-bottom: 8px;
                    font-size: 22px;
                }
                .print-header p {
                    font-size: 13px;
                    color: #666;
                }
                .print-info {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 20px;
                    font-size: 13px;
                    padding: 10px;
                    background: #f8f9fa;
                    border-radius: 5px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 15px;
                    font-size: 12px;
                }
                th {
                    background-color: #007bff;
                    color: white;
                    border: 1px solid #0056b3;
                    padding: 8px;
                    text-align: center;
                    font-weight: bold;
                }
                td {
                    border: 1px solid #dee2e6;
                    padding: 6px 8px;
                    text-align: center;
                }
                tr:nth-child(even) { background-color: #f8f9fa; }
                .status-open {
                    background-color: #d4edda;
                    color: #155724;
                    padding: 2px 8px;
                    border-radius: 4px;
                    font-weight: bold;
                    display: inline-block;
                }
                .status-closed {
                    background-color: #f8d7da;
                    color: #721c24;
                    padding: 2px 8px;
                    border-radius: 4px;
                    font-weight: bold;
                    display: inline-block;
                }
                .print-footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 11px;
                    color: #666;
                    border-top: 1px solid #ddd;
                    padding-top: 15px;
                }
                /* إخفاء أزرار الإجراءات في الطباعة */
                .btn-group, .btn { display: none !important; }
                
                @page {
                    size: A4 landscape;
                    margin: 10mm;
                }
                
                @media print {
                    body { padding: 0; }
                    .no-print { display: none !important; }
                    th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                    .status-open, .status-closed { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h2>📊 تقرير مقارنات عروض الأسعار</h2>
                <p>تاريخ التقرير: ${new Date().toLocaleDateString('ar-EG')}</p>
            </div>
            
            <div class="print-info">
                <div>
                    <strong>فترة التقرير:</strong>
                    ${fromDate || toDate ? 
                        `${fromDate ? 'من: ' + fromDate : ''} ${toDate ? 'إلى: ' + toDate : ''}` : 
                        'جميع الفترات'}
                </div>
                <div>
                    <strong>عدد النتائج:</strong> ${resultsCount}
                </div>
                <div>
                    <strong>تاريخ الطباعة:</strong> ${new Date().toLocaleString('ar-EG')}
                </div>
            </div>
            
            ${$('#comparisonsTable').prop('outerHTML')}
            
            <div class="print-footer">
                تم إنشاء التقرير بواسطة نظام إدارة المشتريات
            </div>
        </body>
        </html>
    `;

    // كتابة المحتوى
    printWindow.document.open();
    printWindow.document.write(htmlContent);
    printWindow.document.close();

    // انتظار التحميل الكامل قبل الطباعة
    printWindow.onload = function() {
        setTimeout(function() {
            printWindow.focus();
            printWindow.print();
            // إغلاق النافذة بعد الطباعة (اختياري)
            // printWindow.close();
        }, 500);
    };
};    
    // فلترة حسب الحالة عند النقر على بطاقة الإحصائيات
    $('.stat-card').on('click', function() {
        const status = $(this).data('status');
        if (status) {
            $('select[name="comparison_status"]').val(status);
            $('#searchForm').submit();
        }
    });
    
    // زر التصدير السريع لـ Excel
    $('#quickExportExcel').on('click', function() {
        exportToExcel();
    });
});

// إنشاء الرسوم البيانية
function createCharts() {
    // بيانات الرسم البياني للحالة
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['مفتوحة', 'مغلقة'],
            datasets: [{
                data: [<?php echo e($stats['open']); ?>, <?php echo e($stats['closed']); ?>],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    rtl: true
                }
            }
        }
    });
    
    // بيانات الرسم البياني الشهري
    const monthlyData = <?php echo json_encode($monthlyStats ?? []); ?>;
    if (monthlyData && monthlyData.labels && monthlyData.data) {
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyData.labels,
                datasets: [{
                    label: 'عدد المقارنات',
                    data: monthlyData.data,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
}


// عرض رسائل التوست
function showToast(message, type = 'info') {
    const toast = $(`
        <div class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} border-0" 
             role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `);
    
    $('.toast-container').append(toast);
    const bsToast = new bootstrap.Toast(toast[0]);
    bsToast.show();
    
    toast.on('hidden.bs.toast', function () {
        $(this).remove();
    });
}

// إضافة حاوية للتوست إذا لم تكن موجودة
if ($('.toast-container').length === 0) {
    $('body').append('<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;"></div>');
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/supplier-quotations/comparisons-report.blade.php ENDPATH**/ ?>