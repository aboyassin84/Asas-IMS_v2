
<?php $__env->startSection('title', 'طلب شراء - ' . $request->request_number); ?>
<?php $__env->startSection('content'); ?>

<style>
/* ===== الأساسيات ===== */
:root {
    --primary: #1a4971;
    --secondary: #2e7d32;
    --accent: #e74c3c;
    --light-bg: #f8f9fa;
    --border: #dee2e6;
    --text: #333;
    --text-light: #6c757d;
}

body {
    font-family: 'Tajawal', sans-serif;
    background: #f5f7fa;
    direction: rtl;
    line-height: 1.4;
}

/* ===== تنسيق الشاشة ===== */
.print-container {
    max-width: 1200px;
    background: white;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    border-radius: 8px;
    padding: 25px;
}

/* ===== إعدادات الطباعة ===== */
@media print {
    @page {
        margin: 5mm !important; /* تقليل هوامش الصفحة لأقصى حد */
        size: A4 portrait;
    }

    body, html {
        background: white !important;
        margin: 0 !important;
        padding: 0 !important;
        font-size: 10px !important;
        width: 100% !important;
    }

    /* إخفاء العناصر غير المرغوبة */
    .sidebar, .navbar, .sidebar-toggle, .action-buttons-bottom, .no-print, .footer, .history-section {
        display: none !important;
    }

    /* إجبار الحاوية على ملء عرض الصفحة بالكامل وإزالة الهوامش */
    .print-container {
        margin: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    /* ضغط الرأس */
    .header {
        padding-bottom: 5px !important;
        margin-bottom: 8px !important;
    }
    .company-name { font-size: 15px !important; margin-bottom: 2px !important; }
    .document-title { font-size: 14px !important; margin: 2px 0 !important; }
    .number-box { padding: 3px 8px !important; margin-bottom: 2px !important; }
    .number-label, .date-label { font-size: 9px !important; }
    .number-value, .date-value { font-size: 10px !important; }
    .header-center img { max-height: 40px !important; }

    /* ضغط معلومات الطلب */
    .info-row {
        margin: 4px 0 !important;
        gap: 8px !important;
    }
    .info-label { font-size: 9.5px !important; margin-bottom: 1px !important; }
    .info-value {
        padding: 2px 6px !important;
        font-size: 10px !important;
        min-height: 20px !important;
    }

    .total-items {
        margin: 4px 0 !important;
        padding: 4px !important;
        font-size: 10px !important;
    }

    .section-title {
        margin: 6px 0 !important;
        padding: 3px !important;
        font-size: 11px !important;
    }

    /* ضغط الجدول */
    .items-table {
        font-size: 9.5px !important;
        width: 100% !important;
    }
    .items-table th {
        padding: 4px 2px !important;
        font-size: 9px !important;
    }
    .items-table td {
        padding: 3px 2px !important;
        font-size: 9.5px !important;
        vertical-align: top !important;
    }

    /* التوزيعات في شكل عمودي (كما طلبت) لكن مضغوطة */
    .allocation-item {
        margin: 1px 0 !important;
        padding: 2px 4px !important;
        font-size: 9px !important;
        background: #f9f9f9 !important;
        border-right: 2px solid var(--secondary) !important;
        border-radius: 2px !important;
        display: block !important;
    }
    .allocation-row {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
    }
    .unit-name { font-size: 9px !important; }
    .allocated-qty {
        background: var(--secondary) !important;
        color: white !important;
        padding: 0 4px !important;
        border-radius: 8px !important;
        font-size: 8.5px !important;
    }
    
    /* منع كسر الصفوف */
    .items-table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    /* التوقيعات والملاحظات */
    .signatures-grid {
        margin-top: 10px !important;
        padding-top: 5px !important;
        gap: 15px !important;
    }
    .signature-box { padding: 5px !important; }
    .signature-line { margin: 15px auto 5px !important; }
    .notes-section {
        margin-top: 8px !important;
        padding: 5px 8px !important;
        font-size: 10px !important;
    }
}

/* ===== تنسيقات العناصر (الشاشة) ===== */
.header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 2px solid var(--primary);
    padding-bottom: 10px;
    margin-bottom: 12px;
}

.header-left, .header-right { flex: 0 0 180px; }
.header-center { flex: 1; text-align: center; padding: 0 10px; }

.company-name { font-size: 18px; font-weight: bold; color: var(--primary); margin-bottom: 4px; }
.document-title { font-size: 16px; color: var(--accent); font-weight: bold; margin: 6px 0; }

.number-box {
    padding: 6px 10px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    text-align: center;
    margin-bottom: 6px;
}

.number-label { font-weight: bold; color: #555; font-size: 12px; margin-bottom: 2px; }
.number-value { font-size: 12px; font-weight: bold; color: var(--accent); }
.date-label { font-size: 10px; color: #7f8c8d; margin-top: 3px; }
.date-value { font-size: 11px; font-weight: bold; color: var(--primary); }

.info-row { display: flex; justify-content: space-between; margin: 10px 0; gap: 12px; }
.info-box { flex: 1; }
.info-label { font-weight: bold; color: #555; font-size: 12px; margin-bottom: 3px; }
.info-value {
    padding: 5px 8px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    font-size: 12px;
    min-height: 28px;
    display: flex;
    align-items: center;
}

.total-items {
    text-align: right;
    margin: 8px 0;
    padding: 6px 10px;
    background: #e8f5e8;
    border: 1px solid #4caf50;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    color: #2e7d32;
}

.section-title {
    text-align: center;
    color: #fff;
    margin: 12px 0;
    padding: 6px;
    background: linear-gradient(135deg, var(--primary) 0%, #0d3a5c 100%);
    border-radius: 5px;
    font-size: 14px;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0;
    font-size: 12px;
}

.items-table th {
    background: linear-gradient(135deg, #34495e 0%, var(--primary) 100%);
    color: white;
    padding: 8px 4px;
    text-align: center;
    border: 1px solid #ddd;
    font-weight: bold;
    font-size: 11px;
}

.items-table td {
    padding: 6px 4px;
    border: 1px solid #ddd;
    text-align: center;
    vertical-align: top;
}

.items-table tr:nth-child(even) { background-color: #f8f9fa; }

/* التوزيعات على الشاشة (شكل عمودي) */
.allocation-item {
    margin: 3px 0;
    padding: 3px 6px;
    background: #f9f9f9;
    border-radius: 4px;
    border-right: 3px solid var(--secondary);
    font-size: 11px;
}
.allocation-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.unit-name { font-weight: bold; color: var(--primary); }
.allocated-qty {
    background: var(--secondary);
    color: white;
    padding: 1px 6px;
    border-radius: 10px;
    font-size: 10px;
}
.no-allocation { color: #666; font-style: italic; font-size: 11px; }

/* الملاحظات */
.notes-section {
    margin-top: 15px;
    padding: 10px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    border-right: 4px solid #3498db;
}
.notes-title {
    color: var(--primary);
    margin-bottom: 6px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* التوقيعات */
.signatures-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-top: 20px;
    padding: 15px 0 0 0;
    border-top: 2px dashed #ddd;
}
.signature-box {
    text-align: center;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: #fafafa;
}
.signature-title { font-weight: bold; color: var(--primary); font-size: 14px; }
.signature-line { border-bottom: 1px solid #333; margin: 20px auto 8px; width: 80%; }

/* التذييل */
.footer {
    margin-top: 20px;
    padding-top: 10px;
    border-top: 2px dashed #ddd;
    color: #666;
    font-size: 11px;
    text-align: center;
}

/* الأزرار */
.action-buttons-bottom {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
    text-align: center;
    border-radius: 0 0 8px 8px;
}
.btn-group { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; }
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-family: 'Tajawal', sans-serif;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    justify-content: center;
}
.btn:hover { opacity: 0.9; transform: translateY(-2px); }
.btn-secondary { background: #6c757d; color: white; }
.btn-warning { background: #ffc107; color: #212529; }
.btn-success { background: var(--secondary); color: white; }
.btn-danger { background: #dc3545; color: white; }
.btn-primary { background: var(--primary); color: white; }

/* استجابة الشاشات الصغيرة */
@media (max-width: 768px) {
    .print-container { margin: 10px; padding: 15px; }
    .header { flex-direction: column; gap: 12px; text-align: center; }
    .header-left, .header-center, .header-right { flex: none; width: 100%; }
    .info-row { flex-direction: column; gap: 8px; }
    .items-table { display: block; overflow-x: auto; }
    .signatures-grid { grid-template-columns: 1fr; gap: 12px; }
    .btn-group { flex-direction: column; gap: 6px; }
    .btn { width: 100%; justify-content: center; }
}
</style>

<!-- زر التصدير -->
<div class="no-print" style="text-align: center; margin: 10px 0;">
    <a href="<?php echo e(route('purchase_requests.export.excel', $request->id)); ?>" class="btn btn-success">
        <i class="fas fa-file-excel"></i> تصدير إلى Excel
    </a>
</div>

<div class="print-container">
    <!-- الرأس -->
    <div class="header">
        <div class="header-left">
            <div class="number-box">
                <div class="number-label">رقم المراسلة</div>
                <div class="number-value"><?php echo e($request->reference_number ?? '—'); ?></div>
            </div>
        </div>

        <div class="header-center">
            <div style="margin-bottom: 6px;">
                <img src="<?php echo e(asset('img/logoo.png')); ?>" alt="شعار الشركة" style="max-height: 60px; max-width: 150px; display: block; margin: 0 auto;">
            </div>
            <div class="company-name"><?php echo e(config('app.company_name', 'شركتنا')); ?></div>
            <div class="document-title">طلب شراء</div>
        </div>

        <div class="header-right">
            <div class="number-box">
                <div class="number-label">رقم الطلب</div>
                <div class="number-value"><?php echo e($request->request_number); ?></div>
                <div class="date-label">تاريخ الإنشاء</div>
                <div class="date-value"><?php echo e(\Carbon\Carbon::parse($request->request_date ?: $request->created_at)->format('Y-m-d')); ?></div>
            </div>
        </div>
    </div>

    <!-- معلومات الطلب -->
    <div class="info-row">
        <div class="info-box">
            <div class="info-label">المخزن</div>
            <div class="info-value"><?php echo e($request->warehouse->name ?? 'غير محدد'); ?></div>
        </div>
        <div class="info-box">
            <div class="info-label">مقدم الطلب</div>
            <div class="info-value"><?php echo e($request->purchasing_officer ?? 'غير محدد'); ?></div>
        </div>
        <div class="info-box">
            <div class="info-label">المنشئ</div>
            <div class="info-value"><?php echo e($request->createdBy->name ?? 'غير محدد'); ?></div>
        </div>
    </div>

    <!-- حالة الطلب -->
    <div class="info-row no-print">
        <div class="info-box">
            <div class="info-label">حالة الطلب</div>
            <div class="info-value" style="font-weight: bold;">
                <?php switch($request->status):
                    case ('pending'): ?> <span style="color: #f57c00;">قيد المراجعة</span> <?php break; ?>
                    <?php case ('approved'): ?> <span style="color: #2e7d32;">معتمد</span> <?php break; ?>
                    <?php case ('executing'): ?> <span style="color: #1565c0;">تحت التنفيذ</span> <?php break; ?>
                    <?php case ('receiving'): ?> <span style="color: #3949ab;">تحت الاستلام</span> <?php break; ?>
                    <?php case ('fully_received'): ?> <span style="color: #1b5e20;">مستلم بالكامل</span> <?php break; ?>
                    <?php case ('cancelled'): ?> <span style="color: #c62828;">ملغى</span> <?php break; ?>
                <?php endswitch; ?>
            </div>
        </div>
    </div>

    <!-- إجمالي الأصناف -->
    <div class="total-items">
        إجمالي الأصناف: <?php echo e($request->items->count()); ?> صنف • إجمالي الكمية: <?php echo e(number_format($request->items->sum('quantity'), 3)); ?>

    </div>

    <!-- جدول المنتجات -->
    <div class="table-container">
        <div class="section-title">الأصناف المطلوبة</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="25%">اسم الصنف</th>
                    <th width="10%">الوحدة</th>
                    <th width="10%">الكمية</th>
                    <th width="10%">الرصيد</th>
                    <th width="30%">التوزيع</th>
                    <th width="10%">ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $request->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><strong><?php echo e($loop->iteration); ?></strong></td>
                    <td style="text-align: right; padding-right: 8px;">
                        <strong><?php echo e($item->product->name); ?></strong>
                        <?php if($item->product->category): ?>
                            <br><small style="color:#666; font-size:10px;"><?php echo e($item->product->category->name); ?></small>
                        <?php endif; ?>
                        <?php
                            $barcodes = $item->product->barcodes;
                            if (!is_array($barcodes)) {
                                $barcodes = is_string($barcodes) && $barcodes ?
                                    json_decode($barcodes, true) ?? [trim($barcodes)] : [];
                            }
                        ?>
                        <?php if(!empty($barcodes)): ?>
                            <br><small style="color:#888; font-size:9px;"><?php echo e($barcodes[0] ?? '—'); ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo e($item->product->unit ?? '—'); ?></td>
                    <td><strong><?php echo e(number_format($item->quantity, 3)); ?></strong></td>
                    <td>
                        <span style="padding: 2px 6px; border-radius: 10px; font-size: 10px; font-weight: bold;">
                            <?php echo e($item->product->current_stock ?? 0); ?>

                        </span>
                    </td>
                    <td style="text-align: right; padding-right: 6px;">
                    <?php if($item->is_allocated && $item->allocations->count() > 0): ?>
                        <div>
                            <?php $__currentLoopData = $item->allocations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $alloc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="allocation-item">
                                    <div class="allocation-row">
                                        <span class="unit-name"><?php echo e($alloc->projectUnit->unit_name ?? '—'); ?></span>
                                        <span class="allocated-qty"><?php echo e(number_format($alloc->quantity, 3)); ?></span>
                                    </div>
                                    <?php if($alloc->notes): ?>
                                        <small style="color: #666; font-size: 9px; display: block; margin-top: 1px;">
                                            <?php echo e($alloc->notes); ?>

                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <div style="margin-top: 4px; padding-top: 3px; border-top: 1px dashed #ddd; font-size: 10px;">
                                <strong>الإجمالي: <?php echo e(number_format($item->total_allocated, 3)); ?></strong>
                                <span style="padding: 1px 6px; border-radius: 8px; font-size: 9px; margin-right: 5px;
                                    <?php if(round($item->total_allocated, 3) == round($item->quantity, 3)): ?>
                                        background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7;
                                    <?php else: ?>
                                        background: #fff3e0; color: #f57c00; border: 1px solid #ffb74d;
                                    <?php endif; ?>">
                                    <?php echo e(round($item->total_allocated, 3) == round($item->quantity, 3) ? 'توزيع كامل' : 'توزيع جزئي'); ?>

                                </span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="no-allocation">
                            <i class="fas fa-globe"></i> كمية عامة
                        </div>
                    <?php endif; ?>
                    </td>
                    <td><?php echo e($item->notes ?? '—'); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <!-- الملاحظات -->
    <?php if($request->notes): ?>
    <div class="notes-section">
        <div class="notes-title">
            <i class="fas fa-sticky-note"></i> ملاحظات الطلب
        </div>
        <div style="white-space: pre-line; font-size:12px;"><?php echo e($request->notes); ?></div>
    </div>
    <?php endif; ?>

    <!-- التوقيعات -->
    <div class="signatures-grid">
        <div class="signature-box">
            <div class="signature-title">أمين المخزن</div>
            <div class="signature-line"></div>
            <div style="margin-top: 10px; font-size: 12px; color: #666;">الاسم: ________________</div>
            <div style="margin-top: 6px; font-size: 12px; color: #666;">التاريخ: ________________</div>
        </div>
        <div class="signature-box">
            <div class="signature-title">مدير المشروع</div>
            <div class="signature-line"></div>
            <div style="margin-top: 10px; font-size: 12px; color: #666;">الاسم: ________________</div>
            <div style="margin-top: 6px; font-size: 12px; color: #666;">التاريخ: ________________</div>
        </div>
    </div>

    <!-- التذييل -->
    <div class="footer">
        <div>تم الإنشاء بواسطة: <?php echo e($request->createdBy->name ?? 'نظام إدارة المخازن'); ?></div>
        <div>تاريخ الطباعة: <?php echo e(now()->format('Y-m-d H:i')); ?></div>
    </div>

    <!-- أزرار التحكم -->
    <div class="action-buttons-bottom no-print">
        <div class="btn-group">
            <a href="<?php echo e(route('purchase_requests.index')); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة للقائمة
            </a>
            <button onclick="printDocument()" class="btn btn-primary">
                <i class="fas fa-print"></i> طباعة الطلب
            </button>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('مدير المخزن')): ?>
                <?php if($request->status === 'pending'): ?>
                <a href="<?php echo e(route('purchase_requests.edit', $request->id)); ?>" class="btn btn-warning">
                    <i class="fas fa-edit"></i> تعديل الطلب
                </a>
                <form method="POST" action="<?php echo e(route('purchase_requests.destroy', $request->id)); ?>"
                    class="d-inline" id="deletePurchaseRequestForm">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button type="button" class="btn btn-danger" onclick="confirmDeletePurchaseRequest()">
                        <i class="fas fa-trash"></i> حذف الطلب
                    </button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function printDocument() {
    window.print();
}

function confirmDeletePurchaseRequest() {
    Swal.fire({
        title: 'حذف طلب الشراء؟',
        text: 'لا يمكن التراجع بعد الحذف. يتم الحذف فقط إذا كان الطلب قيد المراجعة ولم يُربط بعروض أسعار أو أوامر توريد.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'نعم، حذف',
        cancelButtonText: 'إلغاء'
    }).then(function(result) {
        if (result.isConfirmed) {
            document.getElementById('deletePurchaseRequestForm').submit();
        }
    });
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/purchase_requests/show.blade.php ENDPATH**/ ?>