

<?php $__env->startSection('title', 'مرتجع إذن الصرف #' . $return->return_number); ?>

<?php $__env->startSection('content'); ?>
<div class="container">
    <div class="invoice-container no-print" style="text-align: end; margin-bottom:20px;">
        <button onclick="window.print()" class="btn btn-primary">طباعة</button>
        <a href="<?php echo e(route('project-dispatch-returns.index')); ?>" class="btn btn-outline-secondary">رجوع</a>
    </div>

    <div class="invoice">
        <!-- Top Header Line -->
        <div class="top-header">
            <p>مرتجع مخازن – Return-07</p>
        </div>

        <!-- Main Header -->
        <div class="invoice-header">
            <div class="header-left">
                <img src="<?php echo e(asset('/img/logoo.png')); ?>" class="company-logo">
            </div>

            <div class="header-center">
                <h2 class="company-name"><?php echo e(config('app.company_name')); ?></h2>
                <h4 class="company-name-en"><?php echo e(config('app.company_name_en')); ?></h4>
            </div>

            <div class="header-right">
                <h3 class="doc-title">مرتجع إذن صرف</h3>
                <p class="doc-number">رقم: <?php echo e($return->return_number); ?></p>
                <p class="doc-date">التاريخ: <?php echo e($return->return_date->format('Y-m-d')); ?></p>
            </div>
        </div>

        <hr class="divider">

        <!-- Receipt Info -->
        <div class="info-section">
            <div class="info-box">
                <p><strong>المخزن:</strong> <?php echo e($return->warehouse->name ?? 'غير محدد'); ?></p>
                <p><strong>وحدة المشروع:</strong> <?php echo e($return->projectUnit->unit_name ?? 'غير محدد'); ?></p>
            </div>
            <div class="info-box">
                <p><strong>المنشئ:</strong> <?php echo e($return->creator->name ?? 'غير محدد'); ?></p>
                <p><strong>سبب المرتجع:</strong> <?php echo e($return->return_reason); ?></p>
            </div>
        </div>

        <!-- Items Table -->
        <table class="modern-table">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th class="text-center">كود الصنف</th>
                    <th class="text-center">الصنف</th>
                    <th class="text-center">الوحدة</th>
                    <th class="text-center">الكمية المرتجعة</th>
                    <th class="text-center">ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $return->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $product = $item->product;
                        
                        // جلب الباركود
                        $barcode = '';
                        if (!empty($product->barcodes)) {
                            if (is_string($product->barcodes)) {
                                try {
                                    $barcodes = json_decode($product->barcodes, true);
                                    if (is_array($barcodes)) {
                                        $barcode = $barcodes[0] ?? '';
                                    } else {
                                        $barcode = $product->barcodes;
                                    }
                                } catch (\Exception $e) {
                                    $barcode = $product->barcodes;
                                }
                            } elseif (is_array($product->barcodes)) {
                                $barcode = $product->barcodes[0] ?? '';
                            }
                        }
                    ?>
                    <tr>
                        <td><?php echo e($i + 1); ?></td>
                        <td><?php echo e($barcode ?: '---'); ?></td>
                        <td><?php echo e($product->name); ?></td>
                        <td><?php echo e($product->unit ?? 'وحدة'); ?></td>
                        <td><?php echo e(number_format($item->quantity_returned, 3)); ?></td>
                        <td><?php echo e($item->notes ?? '---'); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php if($return->items->count() > 0): ?>
                    <tr class="total-row">
                        <td colspan="4" class="text-end fw-bold">الإجمالي:</td>
                        <td class="text-center fw-bold"><?php echo e(number_format($return->total_quantity, 3)); ?></td>
                        <td>---</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Notes -->
        <?php if($return->notes): ?>
        <div class="notes">
            <strong>ملاحظات:</strong>
            <p><?php echo e($return->notes); ?></p>
        </div>
        <?php endif; ?>

        <!-- Signatures -->
        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                <p class="sig-title">توقيع أمين المخزن</p>
                <div class="sig-details">
                    <p><strong>الاسم:</strong>. . . . . . . . . . . . . . . . . . .</p>
                    <p><strong>التوقيع:</strong>. . . . . . . . . . . . . . . . . . .</p>
                </div>
            </div>

            <div class="sig-box">
                <div class="sig-line"></div>
                <p class="sig-title">توقيع المسؤول</p>
                <div class="sig-details">
                    <p><strong>الاسم:</strong> ........................................</p>
                    <p><strong>التوقيع:</strong> .......................................</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>رقم الإصدار : HP-RT-PR-16-07-00</p>
            <p>تاريخ الاصدار : <?php echo e($return->return_date->format('Y-m-d')); ?></p>
        </div>
    </div>
</div>

<style>
/******************************
  GENERAL STYLES
******************************/
.invoice {
    width: 21cm;
    min-height: 29.7cm;
    margin: 0 auto;
    padding: 1.5cm;
    background: #fff;
    border: 1px solid #ddd;
    font-family: "Cairo", sans-serif;
    direction: rtl;
}

.top-header {
    text-align: right;
    font-size: 12px;
    color: #8b6f00;
    font-weight: bold;
    margin-bottom: 15px;
    border-bottom: 1px solid #d4af37;
    padding-bottom: 5px;
}

.company-logo {
    width: 110px;
}

.divider {
    border-top: 2px solid #d4af37; /* لون ذهبي */
    margin: 10px 0 20px 0;
}

/******************************
  HEADER
******************************/
.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.company-name {
    font-size: 22px;
    font-weight: bold;
    color: #d4af37; /* لون ذهبي */
    text-align: center;
}

.company-name-en {
    font-size: 14px;
    color: #222;
    text-align: center;
}

.doc-title {
    font-size: 22px;
    font-weight: bold;
    color: #000;
    text-align: center;
}

.doc-number,
.doc-date {
    font-size: 13px;
    color: #333;
    text-align: center;
    margin: 10px 0 0px 0;
}

/******************************
  INFO BOXES
******************************/
.info-section {
    display: flex;
    justify-content: space-between;
    margin: 20px 0;
    gap: 20px;
}

.info-box {
    flex: 1;
}

.info-box p {
    margin: 5px 0;
    font-size: 15px;
    line-height: 1.5;
}

/******************************
  TABLE
******************************/
.modern-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    margin-bottom: 20px;
}

.modern-table th {
    background: #d4af37; /* لون ذهبي */
    color: white;
    padding: 10px;
    font-size: 15px;
}

.modern-table td {
    padding: 8px;
    border: 1px solid #ccc;
    text-align: center;
    font-size: 14px;
}

.total-row {
    background-color: #f8f9fa;
    font-weight: bold;
}

.total-row td {
    border-top: 2px solid #333;
}

/******************************
  NOTES
******************************/
.notes {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-right: 4px solid #d4af37;
    border-radius: 5px;
}

.notes strong {
    color: #333;
    font-size: 15px;
}

.notes p {
    margin: 5px 0 0 0;
    font-size: 14px;
    line-height: 1.5;
}

/******************************
  SIGNATURES
******************************/
.signatures {
    margin-top: 50px;
    display: flex;
    justify-content: space-between;
}

.sig-box {
    text-align: center;
    width: 45%;
}

.sig-line {
    border-bottom: 1px solid #000;
    height: 10px;
    margin-top: 0px;
}

.sig-title {
    margin: 10px 0;
    font-weight: bold;
    font-size: 16px;
}

.sig-details p {
    margin: 5px 0;
    font-size: 14px;
    text-align: right;
    direction: rtl;
}

/******************************
  FOOTER
******************************/
.footer {
    margin-top: 30px;
    text-align: right;
    font-size: 10px;
    color: #8b6f00;
    line-height: 0.7;
    font-weight: bold;
}

/******************************
  PRINT STYLES
******************************/
@media print {
    .no-print {
        display: none !important;
    }

    .invoice {
        border: none;
        box-shadow: none;
        margin: 0;
        width: 100%;
        padding: 0.7cm;
    }

    .modern-table th {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background: #d4af37 !important;
    }
    
    body * {
        visibility: hidden;
    }
    
    .invoice, .invoice * {
        visibility: visible;
    }
    
    .invoice {
        position: absolute;
        left: 0;
        top: 0;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // حفظ العناصر الأصلية
    const originalBodyClasses = document.body.className;
    const originalSidebar = document.querySelector('#sidebar');
    const originalFooter = document.querySelector('#footer');
    
    window.onbeforeprint = function() {
        // إخفاء العناصر غير المرغوبة
        document.body.classList.add('print-mode');
        
        if (originalSidebar) originalSidebar.style.display = 'none';
        if (originalFooter) originalFooter.style.display = 'none';
        
        // إخفاء أي عناصر أخرى
        document.querySelectorAll('header, nav, .navbar, .sidebar').forEach(el => {
            el.style.display = 'none';
        });
    };
    
    window.onafterprint = function() {
        // استعادة العناصر بعد الطباعة
        document.body.classList.remove('print-mode');
        
        if (originalSidebar) originalSidebar.style.display = '';
        if (originalFooter) originalFooter.style.display = '';
        
        document.querySelectorAll('header, nav, .navbar, .sidebar').forEach(el => {
            el.style.display = '';
        });
    };
});
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_dispatch_returns/show.blade.php ENDPATH**/ ?>