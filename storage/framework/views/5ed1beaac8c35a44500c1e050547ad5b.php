

<?php $__env->startSection('title', 'إذن الصرف #' . $dispatch->dispatch_number); ?>

<?php $__env->startSection('content'); ?>
<!-- أزرار التحكم (تظهر فقط على الشاشة) -->
<div class="invoice-container no-print text-end mb-4">
    <button onclick="window.print()" class="btn btn-primary">طباعة</button>
    <a href="<?php echo e(route('project-dispatches.index')); ?>" class="btn btn-outline-secondary">رجوع</a>
    <?php if(!empty($canDelete)): ?>
    <form method="POST" action="<?php echo e(route('project-dispatches.destroy', $dispatch->id)); ?>"
        class="d-inline" id="deleteProjectDispatchForm">
        <?php echo csrf_field(); ?>
        <?php echo method_field('DELETE'); ?>
        <button type="button" class="btn btn-danger" onclick="confirmDeleteProjectDispatch()">
            <i class="fas fa-trash"></i> حذف الإذن
        </button>
    </form>
    <?php endif; ?>
</div>

<!-- عرض الشاشة -->
<div class="screen-wrapper">
    <div class="screen-page">
        <!-- الهيدر العلوي - إجراء مخازن -->
        <div class="screen-top-header">
            <p>إجراء مخازن – Store-07</p>
        </div>

        <!-- الهيدر -->
        <div class="screen-header">
            <div class="screen-header-left">
                <img src="<?php echo e(asset('/img/logoo.png')); ?>" class="screen-logo">
            </div>
            <div class="screen-header-center">
                <h1 class="screen-company-name"><?php echo e(config('app.company_name')); ?></h1>
                <h4 class="screen-company-name-en"><?php echo e(config('app.company_name_en')); ?></h4>
            </div>
            <div class="screen-header-right">
                <h2 class="screen-doc-title">إذن صرف</h2>
                <p class="screen-doc-number">رقم: <?php echo e($dispatch->dispatch_number); ?></p>
                <p class="screen-doc-date">التاريخ: <?php echo e($dispatch->dispatch_date->format('Y-m-d')); ?></p>
            </div>
        </div>

        <hr class="screen-divider">

        <!-- معلومات أساسية -->
        <div class="screen-info">
            <div class="screen-info-grid">
                <div class="screen-info-item">
                    <span class="screen-label">المخزن:</span>
                    <span class="screen-value"><?php echo e($dispatch->warehouse->name ?? 'غير محدد'); ?></span>
                </div>
                <div class="screen-info-item">
                    <span class="screen-label">وحدة المشروع:</span>
                    <span class="screen-value"><?php echo e($dispatch->projectUnit->unit_name ?? 'غير محدد'); ?></span>
                </div>
                <div class="screen-info-item">
                    <span class="screen-label">اسم المقاول:</span>
                    <span class="screen-value"><?php echo e($dispatch->contractor_name ?? ' '); ?></span>
                </div>
            </div>
        </div>

        <!-- جدول الأصناف -->
        <div class="screen-table-wrapper">
            <table class="screen-table">
                <thead>
                    <tr>
                        <th style="width:5%;">#</th>
                        <th style="width:15%;">كود الصنف</th>
                        <th style="width:40%;">الصنف</th>
                        <th style="width:15%;">الوحدة</th>
                        <th style="width:15%;">الكمية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $dispatch->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $product = $item->product;
                            $barcode = '';
                            
                            if (!empty($product->barcodes)) {
                                if (is_string($product->barcodes)) {
                                    try {
                                        $barcodes = json_decode($product->barcodes, true);
                                        if (is_array($barcodes) && count($barcodes) > 0) {
                                            $barcode = $barcodes[0];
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
                            <td class="screen-text-right"><?php echo e($product->name); ?></td>
                            <td><?php echo e($product->unit ?? 'وحدة'); ?></td>
                            <td><?php echo e(number_format($item->quantity_dispatched, 3)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>

        <!-- ملاحظات -->
        <?php if($dispatch->notes): ?>
        <div class="screen-notes">
            <strong>ملاحظات:</strong>
            <p><?php echo e($dispatch->notes); ?></p>
        </div>
        <?php endif; ?>

        <!-- التوقيعات -->
        <div class="screen-signatures">
            <div class="screen-sig-box">
                <div class="screen-sig-line"></div>
                <p class="screen-sig-title">توقيع أمين المخزن</p>
                <div class="screen-sig-details">
                    <p><strong>الاسم:</strong> . . . . . . . . . . . . . . . . . . . .</p>
                    <p><strong>التوقيع:</strong> . . . . . . . . . . . . . . . . . . .</p>
                </div>
            </div>

            <div class="screen-sig-box">
                <div class="screen-sig-line"></div>
                <p class="screen-sig-title">توقيع المستلم</p>
                <div class="screen-sig-details">
                    <p><strong>الاسم:</strong> . . . . . . . . . . . . . . . . . . . .</p>
                    <p><strong>التوقيع:</strong> . . . . . . . . . . . . . . . . . . .</p>
                </div>
            </div>
        </div>

        <!-- الفوتر -->
        <div class="screen-footer">
            <p>رقم الإصدار : HP-ST-PR-16-07-00</p>
            <p>تاريخ الاصدار : <?php echo e($dispatch->dispatch_date->format('Y-m-d')); ?></p>
        </div>
    </div>
</div>

<!-- محتوى الطباعة المنفصل -->
<div class="print-wrapper">
    <div class="print-page">
        <!-- الهيدر العلوي - إجراء مخازن -->
        <div class="print-top-header">
            <p>إجراء مخازن – Store-07</p>
        </div>

        <!-- الهيدر -->
        <div class="print-header">
            <div class="print-header-left">
                <img src="<?php echo e(asset('/img/logoo.png')); ?>" class="print-logo">
            </div>
            <div class="print-header-center">
                <h1 class="print-company-name"><?php echo e(config('app.company_name')); ?></h1>
                <h4 class="print-company-name-en"><?php echo e(config('app.company_name_en')); ?></h4>
            </div>
            <div class="print-header-right">
                <h2 class="print-doc-title">إذن صرف</h2>
                <p class="print-doc-number">رقم: <?php echo e($dispatch->dispatch_number); ?></p>
                <p class="print-doc-date">التاريخ: <?php echo e($dispatch->dispatch_date->format('Y-m-d')); ?></p>
            </div>
        </div>

        <hr class="print-divider">

        <!-- معلومات أساسية -->
        <div class="print-info">
            <div class="print-info-grid">
                <div class="print-info-item">
                    <span class="print-label">المخزن:</span>
                    <span class="print-value"><?php echo e($dispatch->warehouse->name ?? 'غير محدد'); ?></span>
                </div>
                <div class="print-info-item">
                    <span class="print-label">وحدة المشروع:</span>
                    <span class="print-value"><?php echo e($dispatch->projectUnit->unit_name ?? 'غير محدد'); ?></span>
                </div>
                <div class="print-info-item">
                    <span class="print-label">اسم المقاول:</span>
                    <span class="print-value"><?php echo e($dispatch->contractor_name ?? ' '); ?></span>
                </div>
            </div>
        </div>

        <!-- جدول الأصناف -->
        <div class="print-table-wrapper">
            <table class="print-table">
                <thead>
                    <tr>
                        <th style="width:5%;">#</th>
                        <th style="width:15%;">كود الصنف</th>
                        <th style="width:40%;">الصنف</th>
                        <th style="width:15%;">الوحدة</th>
                        <th style="width:15%;">الكمية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $dispatch->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $product = $item->product;
                            $barcode = '';
                            
                            if (!empty($product->barcodes)) {
                                if (is_string($product->barcodes)) {
                                    try {
                                        $barcodes = json_decode($product->barcodes, true);
                                        if (is_array($barcodes) && count($barcodes) > 0) {
                                            $barcode = $barcodes[0];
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
                            <td class="print-text-right"><?php echo e($product->name); ?></td>
                            <td><?php echo e($product->unit ?? 'وحدة'); ?></td>
                            <td><?php echo e(number_format($item->quantity_dispatched, 3)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>

        <!-- ملاحظات -->
        <?php if($dispatch->notes): ?>
        <div class="print-notes">
            <strong>ملاحظات:</strong>
            <p><?php echo e($dispatch->notes); ?></p>
        </div>
        <?php endif; ?>

        <!-- التوقيعات -->
        <div class="print-signatures">
            <div class="print-sig-box">
                <div class="print-sig-line"></div>
                <p class="print-sig-title">توقيع أمين المخزن</p>
                <div class="print-sig-details">
                    <p><strong>الاسم:</strong> . . . . . . . . . . . . . . . . . . . .</p>
                    <p><strong>التوقيع:</strong> . . . . . . . . . . . . . . . . . . .</p>
                </div>
            </div>

            <div class="print-sig-box">
                <div class="print-sig-line"></div>
                <p class="print-sig-title">توقيع المستلم</p>
                <div class="print-sig-details">
                    <p><strong>الاسم:</strong> . . . . . . . . . . . . . . . . . . . .</p>
                    <p><strong>التوقيع:</strong> . . . . . . . . . . . . . . . . . . .</p>
                </div>
            </div>
        </div>

        <!-- الفوتر -->
        <div class="print-footer">
            <p>رقم الإصدار : HP-ST-PR-16-07-00</p>
            <p>تاريخ الاصدار : <?php echo e($dispatch->dispatch_date->format('Y-m-d')); ?></p>
        </div>
    </div>
</div>

<style>
/* ==========================================================
   تصميم الشاشة (يظهر على المتصفح)
   ========================================================== */
.invoice-container {
    background: white;
    padding: 15px;
    border-bottom: 1px solid #ddd;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.screen-wrapper {
    padding: 20px;
    background: #f0f2f5;
    min-height: calc(100vh - 100px);
    display: flex;
    justify-content: center;
    align-items: flex-start;
}

.screen-page {
    width: 210mm;
    min-height: 297mm;
    background: white;
    padding: 10mm 12mm 8mm;
    border: 1px solid #ddd;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    border-radius: 4px;
    display: flex;
    flex-direction: column;
}

/* الهيدر العلوي - إجراء مخازن */
.screen-top-header {
    text-align: right;
    font-size: 13px;
    color: #8b6f00;
    font-weight: bold;
    margin-bottom: 10px;
    padding-bottom: 5px;
    border-bottom: 1px solid #d4af37;
    font-family: "Cairo", sans-serif;
    flex-shrink: 0;
}

/* الهيدر */
.screen-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    flex-shrink: 0;
}

.screen-header-left {
    flex: 1;
}

.screen-header-center {
    flex: 2;
    text-align: center;
}

.screen-header-right {
    flex: 1;
    text-align: left;
}

.screen-logo {
    width: 80px;
    height: auto;
}

.screen-company-name {
    font-size: 22px;
    font-weight: bold;
    color: #d4af37;
    margin: 0;
    font-family: "Cairo", sans-serif;
}

.screen-company-name-en {
    font-size: 14px;
    color: #222;
    margin: 2px 0 0;
    font-family: "Cairo", sans-serif;
}

.screen-doc-title {
    font-size: 20px;
    font-weight: bold;
    color: #000;
    margin: 0;
    font-family: "Cairo", sans-serif;
}

.screen-doc-number,
.screen-doc-date {
    font-size: 13px;
    color: #333;
    margin: 2px 0;
    text-align: right;
    font-family: "Cairo", sans-serif;
}

.screen-divider {
    border: none;
    border-top: 2px solid #d4af37;
    margin: 5px 0 10px;
    flex-shrink: 0;
}

/* معلومات */
.screen-info {
    margin: 5px 0 12px;
    padding: 10px 15px;
    background: #f9f9f9;
    border-right: 4px solid #d4af37;
    border-radius: 4px;
    flex-shrink: 0;
}

.screen-info-grid {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
}

.screen-info-item {
    font-size: 14px;
    font-family: "Cairo", sans-serif;
}

.screen-label {
    font-weight: bold;
    color: #333;
}

.screen-value {
    color: #555;
}

/* الجدول - الحل الجديد */
.screen-table-wrapper {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100px;
}

.screen-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    font-family: "Cairo", sans-serif;
}

.screen-table thead {
    display: table-header-group;
}

.screen-table th {
    background: #d4af37;
    color: white;
    padding: 8px 6px;
    text-align: center;
    border: 1px solid #c19b2e;
    font-weight: bold;
}

.screen-table td {
    padding: 6px 6px;
    border: 1px solid #ddd;
    text-align: center;
}

.screen-table tr:nth-child(even) {
    background-color: #f9f9f9;
}

.screen-table tr:hover {
    background-color: #f0f0f0;
}

.screen-text-right {
    text-align: right !important;
}

/* ملاحظات */
.screen-notes {
    margin: 10px 0;
    padding: 10px 15px;
    background: #fff8e1;
    border-right: 4px solid #ffc107;
    border-radius: 4px;
    flex-shrink: 0;
}

.screen-notes strong {
    display: block;
    margin-bottom: 3px;
    color: #8b6f00;
    font-size: 13px;
    font-family: "Cairo", sans-serif;
}

.screen-notes p {
    margin: 0;
    font-size: 13px;
    line-height: 1.5;
    font-family: "Cairo", sans-serif;
}

/* التوقيعات */
.screen-signatures {
    margin-top: 15px;
    margin-bottom: 15px;
    display: flex;
    justify-content: space-between;
    padding-top: 12px;
    border-top: 1px dashed #ccc;
    flex-shrink: 0;
}

.screen-sig-box {
    width: 45%;
    text-align: center;
}

.screen-sig-line {
    border-bottom: 1px solid #333;
    height: 1px;
    margin: 12px auto 15px;
    width: 80%;
}

.screen-sig-title {
    font-size: 15px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #333;
    font-family: "Cairo", sans-serif;
}

.screen-sig-details {
    font-size: 13px;
    text-align: center;
    font-family: "Cairo", sans-serif;
}

.screen-sig-details p {
    margin: 4px 0;
}

/* الفوتر */
.screen-footer {
    margin-top: auto;
    text-align: center;
    font-size: 11px;
    color: #8b6f00;
    font-weight: bold;
    padding-top: 8px;
    border-top: 1px solid #d4af37;
    flex-shrink: 0;
    font-family: "Cairo", sans-serif;
}

.screen-footer p {
    margin: 2px 0;
    line-height: 1.3;
}

/* ==========================================================
   تصميم الطباعة المنفصل (يظهر فقط عند الطباعة)
   ========================================================== */
.print-wrapper {
    display: none;
}

@media print {
    /* إخفاء كل شيء غير متعلق بالطباعة */
    body * {
        visibility: hidden;
    }
    
    .print-wrapper,
    .print-wrapper * {
        visibility: visible;
    }
    
    .print-wrapper {
        display: block !important;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: white;
        z-index: 99999;
        overflow: visible;
    }
    
    /* إعدادات الصفحة */
    @page {
        size: A4;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    body {
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
    }
    
    /* صفحة الطباعة */
    .print-page {
        width: 100%;
        min-height: 100vh;
        padding: 8mm 10mm 6mm;
        background: white;
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
    }
    
    /* الهيدر العلوي - إجراء مخازن */
    .print-top-header {
        text-align: right;
        font-size: 10pt;
        color: #8b6f00;
        font-weight: bold;
        margin-bottom: 6px;
        padding-bottom: 4px;
        border-bottom: 1px solid #d4af37;
        font-family: "Cairo", sans-serif;
        flex-shrink: 0;
    }
    
    /* الهيدر */
    .print-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
        flex-shrink: 0;
    }
    
    .print-header-left {
        flex: 1;
    }
    
    .print-header-center {
        flex: 2;
        text-align: center;
    }
    
    .print-header-right {
        flex: 1;
        text-align: center;
    }
    
    .print-logo {
        width: 60px;
        height: auto;
    }
    
    .print-company-name {
        font-size: 16pt;
        font-weight: bold;
        color: #d4af37;
        margin: 0;
        font-family: "Cairo", sans-serif;
    }
    
    .print-company-name-en {
        font-size: 10pt;
        color: #222;
        margin: 2px 0 0;
        font-family: "Cairo", sans-serif;
    }
    
    .print-doc-title {
        font-size: 14pt;
        font-weight: bold;
        color: #000;
        margin: 0;
        font-family: "Cairo", sans-serif;
    }
    
    .print-doc-number,
    .print-doc-date {
        font-size: 9pt;
        color: #333;
        margin: 2px 0;
        text-align: center;
        font-family: "Cairo", sans-serif;
    }
    
    .print-divider {
        border: none;
        border-top: 2px solid #d4af37;
        margin: 4px 0 8px;
        flex-shrink: 0;
    }
    
    /* معلومات */
    .print-info {
        margin: 4px 0 8px;
        padding: 6px 10px;
        background: #f9f9f9;
        border-right: 4px solid #d4af37;
        flex-shrink: 0;
    }
    
    .print-info-grid {
        display: flex;
        gap: 25px;
        flex-wrap: wrap;
    }
    
    .print-info-item {
        font-size: 9pt;
        font-family: "Cairo", sans-serif;
    }
    
    .print-label {
        font-weight: bold;
        color: #333;
    }
    
    .print-value {
        color: #555;
    }
    
    /* الجدول - الحل الجديد للطباعة */
    .print-table-wrapper {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 80px;
    }
    
    .print-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8pt;
        font-family: "Cairo", sans-serif;
    }
    
    .print-table thead {
        display: table-header-group;
    }
    
    .print-table th {
        background: #d4af37 !important;
        color: white !important;
        padding: 4px 3px;
        text-align: center;
        border: 1px solid #c19b2e;
        font-weight: bold;
        -webkit-print-color-adjust: exact !important;
        color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    .print-table td {
        padding: 3px 3px;
        border: 1px solid #ddd;
        text-align: center;
    }
    
    .print-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    
    .print-table tr {
        page-break-inside: avoid;
    }
    
    .print-text-right {
        text-align: right !important;
    }
    
    /* ملاحظات */
    .print-notes {
        margin: 6px 0;
        padding: 6px 10px;
        background: #fff8e1;
        border-right: 4px solid #ffc107;
        flex-shrink: 0;
    }
    
    .print-notes strong {
        display: block;
        margin-bottom: 2px;
        color: #8b6f00;
        font-size: 9pt;
        font-family: "Cairo", sans-serif;
    }
    
    .print-notes p {
        margin: 0;
        font-size: 8pt;
        line-height: 1.3;
        font-family: "Cairo", sans-serif;
    }
    
    /* التوقيعات */
    .print-signatures {
        margin-top: 12px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        padding-top: 10px;
        border-top: 1px dashed #ccc;
        flex-shrink: 0;
    }
    
    .print-sig-box {
        width: 45%;
        text-align: center;
    }
    
    .print-sig-line {
        border-bottom: 1px solid #333;
        height: 1px;
        margin: 10px auto 12px;
        width: 80%;
    }
    
    .print-sig-title {
        font-size: 10pt;
        font-weight: bold;
        margin-bottom: 6px;
        color: #333;
        font-family: "Cairo", sans-serif;
    }
    
    .print-sig-details {
        font-size: 9pt;
        text-align: center;
        font-family: "Cairo", sans-serif;
    }
    
    .print-sig-details p {
        margin: 3px 0;
    }
    
    /* الفوتر */
    .print-footer {
        margin-top: auto;
        text-align: center;
        font-size: 7pt;
        color: #8b6f00;
        font-weight: bold;
        padding-top: 6px;
        border-top: 1px solid #d4af37;
        flex-shrink: 0;
        font-family: "Cairo", sans-serif;
    }
    
    .print-footer p {
        margin: 2px 0;
        line-height: 1.2;
    }
    
    /* إخفاء أزرار التحكم */
    .no-print {
        display: none !important;
    }
    
    /* إخفاء عناصر الشاشة أثناء الطباعة */
    .screen-wrapper {
        display: none !important;
    }
    
    * {
        -webkit-print-color-adjust: exact !important;
        color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

/* ==========================================================
   التجاوب مع الشاشات الصغيرة
   ========================================================== */
@media screen and (max-width: 768px) {
    .screen-page {
        width: 100%;
        min-height: auto;
        padding: 15px;
    }
    
    .screen-header {
        flex-direction: column;
        text-align: center;
    }
    
    .screen-header-left,
    .screen-header-center,
    .screen-header-right {
        width: 100%;
        margin-bottom: 10px;
        text-align: center;
    }
    
    .screen-header-right {
        text-align: center;
    }
    
    .screen-info-grid {
        flex-direction: column;
        gap: 10px;
    }
    
    .screen-signatures {
        flex-direction: column;
    }
    
    .screen-sig-box {
        width: 100%;
        margin-bottom: 15px;
    }
}
</style>
<script>
function confirmDeleteProjectDispatch() {
    Swal.fire({
        title: 'حذف إذن الصرف؟',
        text: 'سيتم إرجاع الكميات للمخزن وحذف حركات هذا الإذن. لا يمكن التراجع.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'نعم، حذف',
        cancelButtonText: 'إلغاء'
    }).then(function(result) {
        if (result.isConfirmed) {
            document.getElementById('deleteProjectDispatchForm').submit();
        }
    });
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_dispatches/show.blade.php ENDPATH**/ ?>