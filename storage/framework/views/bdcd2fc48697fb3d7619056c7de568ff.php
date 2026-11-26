

<?php $__env->startSection('title', 'الحركات المخزنية'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <div class="col-lg-12 col-md-10 mx-auto">
            <div class="card shadow-sm">
                <!-- رأس البطاقة -->
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📦 الحركات المخزنية</h4>
                </div>

                <div class="card-body" id="container">
                    
                    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                    <!-- أزرار العمليات -->
                    <div class="d-flex mb-3">
                        <a href="<?php echo e(route('stock_movements.initial_balance')); ?>" class="btn btn-primary me-2 w-50">
                            إضافة رصيد أول المدة
                        </a>
                        <a href="<?php echo e(route('stock_movements.create')); ?>" class="btn btn-primary w-50">
                            تصحيح جرد المخزن
                        </a>
                    </div>

                    <!-- زر الطباعة -->
                    <div class="d-flex justify-content-end mb-3">
                        <button onclick="printStockMovements()" class="btn btn-success">🖨️ طباعة</button>
                    </div>

                    <!-- نموذج الفلترة -->
                    <form method="GET" action="<?php echo e(route('stock_movements.index')); ?>" class="mb-4">
                        <div class="row g-3">
                            <!-- اختيار المخزن -->
                            <div class="col-md-3">
                                <label for="warehouse_id" class="form-label">المخزن</label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select select2">
                                    <option value="">اختر المخزن</option>
                                    <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($warehouse->id); ?>"
                                            <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                            <?php echo e($warehouse->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <!-- اختيار الصنف -->
                            <div class="col-md-4">
                                <label for="product_id" class="form-label">الصنف</label>
                                <select name="product_id" id="product_id" class="form-select select2">
                                    <option value="">اختر الصنف</option>
                                    <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($product->id); ?>"
                                            <?php echo e(request('product_id') == $product->id ? 'selected' : ''); ?>>
                                            <?php echo e(Str::limit($product->name, 30)); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <!-- من تاريخ -->
                            <div class="col-md-2">
                                <label for="from_date" class="form-label">من تاريخ</label>
                                <input type="date" name="from_date" id="from_date" class="form-control"
                                    value="<?php echo e(request('from_date')); ?>">
                            </div>

                            <!-- إلى تاريخ -->
                            <div class="col-md-2">
                                <label for="to_date" class="form-label">إلى تاريخ</label>
                                <input type="date" name="to_date" id="to_date" class="form-control"
                                    value="<?php echo e(request('to_date', now()->toDateString())); ?>">
                            </div>
                        </div>

                        <!-- زر التصفية -->
                        <div class="row mt-4">
                            <div class="col-12 d-flex justify-content-center">
                                <button type="submit" class="btn btn-primary">🔍 تصفية</button>
                            </div>
                        </div>
                    </form>

                    <!-- جدول الحركات المخزنية -->
                    <div class="table-responsive">
                        <table id="stockMovementsTable" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">تاريخ الحركة</th>
                                    <th class="text-center">المنتج</th>
                                    <th class="text-center">الرصيد قبل</th>
                                    <th class="text-center">الكمية</th>
                                    <th class="text-center">الرصيد بعد</th>
                                    <th class="text-center">نوع الحركة</th>
                                    <th class="text-center">المخزن</th>
                                    <th class="text-center">رقم الفاتورة</th>
                                    <th class="text-center">المورد</th>
                                    <th class="text-center">المستخدم</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($index + 1); ?></td>
                                        <td><?php echo e($movement->movement_date->format('y-m-d')); ?></td>
                                        <td>
                                            <div><?php echo e($movement->product->name); ?></div>
                                            <div class="text-danger small"><?php echo e(!empty($movement->product->barcodes) ? implode(' - ', $movement->product->barcodes) : 'غير محدد'); ?></div>
                                        </td>
                                        <td><?php echo e(floatval($movement->balance_before)); ?></td>
                                        <td><?php echo e(floatval($movement->quantity)); ?></td>
                                        <td><?php echo e(floatval($movement->balance_after)); ?></td>
                                        <td>
                                            <?php switch($movement->movement_type):
                                                case ('initial'): ?>
                                                    رصيد أول المدة
                                                <?php break; ?>

                                                <?php case ('adjustment'): ?>
                                                    تصحيح جرد المخزن
                                                <?php break; ?>

                                                <?php case ('incoming'): ?>
                                                    تحويل من مخزن
                                                <?php break; ?>

                                                <?php case ('outgoing'): ?>
                                                    تحويل إلى مخزن
                                                <?php break; ?>

                                                <?php case ('Sales Adjustment'): ?>
                                                    تعديل ف . بيع
                                                <?php break; ?>

                                                <?php case ('Sales'): ?>
                                                    ف . بيع
                                                <?php break; ?>

                                                <?php case ('Sales Deletion'): ?>
                                                    حذف ف . بيع
                                                <?php break; ?>

                                                <?php case ('Sales Reversal'): ?>
                                                    الإلغاء من ف . البيع
                                                <?php break; ?>

                                                <?php case ('Purchase Reversal Adjustment'): ?>
                                                    تعديل ف . شراء
                                                <?php break; ?>

                                                <?php case ('Purchase Reversal'): ?>
                                                    الإلغاء من ف . الشراء
                                                <?php break; ?>

                                                <?php case ('Purchases Adjustment'): ?>
                                                    تعديل ف . شراء
                                                <?php break; ?>

                                                <?php case ('Purchases'): ?>
                                                    ف . شراء
                                                <?php break; ?>

                                                <?php case ('Purchases Deletion'): ?>
                                                    حذف ف . شراء
                                                <?php break; ?>

                                                <?php case ('Sales (Composite)'): ?>
                                                    ف . بيع (مجمع)
                                                <?php break; ?>

                                                <?php case ('Sales Adjustment (Composite)'): ?>
                                                    تعديل ف . بيع (مجمع)
                                                <?php break; ?>

                                                <?php case ('dispatch'): ?>
                                                    صرف لأذن
                                                <?php break; ?>

                                                <?php case ('Custody'): ?>
                                                    صرف عهدة
                                                <?php break; ?>

                                                <?php case ('CustodyReturn'): ?>
                                                    مرتجع عهدة
                                                <?php break; ?>

                                                <?php case ('Dispatch'): ?>
                                                    إذن صرف
                                                <?php break; ?>

                                                <?php case ('Dispatch Adjustment'): ?>
                                                    تعديل إذن صرف
                                                <?php break; ?>

                                                <?php case ('Dispatch Reversal'): ?>
                                                    حذف من إذن صرف
                                                <?php break; ?>

                                                <?php case ('Purchase Return'): ?>
                                                    مرتجع شراء
                                                <?php break; ?>

                                                <?php case ('Purchase Return Reversal'): ?>
                                                    حذف مرتجع الشراء
                                                <?php break; ?>

                                                <?php default: ?>
                                                    <?php echo e($movement->movement_type); ?>

                                            <?php endswitch; ?>
                                        </td>
                                        <td>
                                            <?php echo e($movement->warehouse->name); ?>


                                            <?php if($movement->projectUnit): ?>
                                                <br>
                                                <small class="text-danger">
                                                    ( <?php echo e($movement->projectUnit->unit_name); ?> )
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($movement->goods_receipt_id): ?>
                                                <?php
                                                    $receipt = $movement->goodsReceipt;
                                                ?>
                                                <?php if($receipt): ?>
                                                    <a href="<?php echo e(route('goods-receipts.show', $movement->goods_receipt_id)); ?>"
                                                        class="no-print text-decoration-underline text-primary ">
                                                        <?php echo e($receipt->receipt_number); ?>

                                                    </a>
                                                    <span class="print-only"><?php echo e($receipt->receipt_number); ?></span>
                                                <?php else: ?>
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                <?php endif; ?>
                                            <?php elseif($movement->project_dispatch_id): ?>
                                                <?php
                                                    $note = $movement->projectDispatch;
                                                ?>
                                                <?php if($note): ?>
                                                    <a href="<?php echo e(route('project-dispatches.show', $movement->project_dispatch_id)); ?>"
                                                        class="no-print text-decoration-underline text-danger ">
                                                        <?php echo e($note->dispatch_number); ?>

                                                    </a>
                                                    <span class="print-only"><?php echo e($note->dispatch_number); ?></span>
                                                <?php else: ?>
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                <?php endif; ?>
                                            <?php elseif($movement->custody_id): ?>
                                                <?php
                                                    $custody = \App\Models\Custody::find($movement->custody_id);
                                                ?>
                                                <?php if($custody): ?>
                                                    <a href="<?php echo e(route('custodies.show', $movement->custody_id)); ?>"
                                                        class="no-print text-decoration-underline text-warning ">
                                                        <?php echo e($custody->custody_number); ?>

                                                    </a>
                                                    <span class="print-only"><?php echo e($custody->custody_number); ?></span>
                                                <?php else: ?>
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                <?php endif; ?>
                                            <?php elseif($movement->transfer_id): ?>
                                                <?php
                                                    $transfer = \App\Models\WarehouseTransfer::find(
                                                        $movement->transfer_id,
                                                    );
                                                ?>
                                                <?php if($transfer): ?>
                                                    <a href="<?php echo e(route('warehouse_transfers.show', $movement->transfer_id)); ?>"
                                                        class="no-print text-decoration-underline text-info ">
                                                        <?php echo e($transfer->invoice_number); ?>

                                                    </a>
                                                    <span class="print-only"><?php echo e($transfer->invoice_number); ?></span>
                                                <?php else: ?>
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="print-only">ــــــ</span>
                                                <span class="no-print">ــــــ</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- العمود الجديد: المورد -->
                                        <td>
                                            <?php if($movement->goodsReceipt): ?>
                                                <?php
                                                    $supplier = $movement->goodsReceipt->supplier;
                                                ?>
                                                <?php if($supplier): ?>
                                                    <span class="no-print"><?php echo e($supplier->name); ?></span>
                                                    <span class="print-only"><?php echo e($supplier->name); ?></span>
                                                <?php else: ?>
                                                    <span class="print-only">ــــــ</span>
                                                    <span class="no-print">ــــــ</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="print-only">ــــــ</span>
                                                <span class="no-print">ــــــ</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo e($movement->user?->name ?? 'نظام'); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- أنماط الطباعة -->
    <style>
        .no-print {
            display: inline;
        }

        .print-only {
            display: none;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            #container,
            #container * {
                visibility: visible;
            }

            #container {
                position: absolute;
                left: 0;
                top: 120px;
                width: 100%;
                font-size: 12px;
                direction: rtl;
                margin: 0;
                padding: 0;
            }

            .table {
                width: 100% !important;
                border-collapse: collapse;
                margin-top: 0;
            }

            .table thead {
                display: table-header-group;
            }

            .table th,
            .table td {
                padding: 6px !important;
                border: 1px solid #ddd !important;
            }

            .table th {
                background-color: #f8f9fa !important;
                color: #000 !important;
                position: sticky;
                top: 150px;
                z-index: 10;
            }

            .no-print {
                display: none !important;
            }

            .print-only {
                display: inline !important;
            }

            .card-header,
            .card-body> :not(#stockMovementsTable),
            .btn,
            .DataTable_info,
            .DataTable_paginate {
                display: none !important;
            }

            @page {
                size: auto;
                margin: 20px;
            }

            /* رأس الطباعة */
            .print-header {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                text-align: center;
                padding: 10px 0;
                background-color: #fff;
                z-index: 100;
                border-bottom: 1px solid #ddd;
                height: 150px;
                box-sizing: border-box;
            }

            .company-logo {
                height: 80px;
                margin-bottom: 5px;
            }

            .company-name {
                font-size: 18px;
                font-weight: bold;
                margin: 0;
                color: #333;
            }

            .report-title {
                font-size: 15px;
                margin: 10px 0;
                color: #555;
            }
        }

        /* إخفاء رأس الطباعة في العرض العادي */
        .print-header {
            display: none;
        }
    </style>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- دالة الطباعة -->
    <script>
        function printStockMovements() {
            const printWindow = window.open('', '_blank');
            const table = document.getElementById('stockMovementsTable');
            const tableContent = table.outerHTML;

            const printContent = `
                <!DOCTYPE html>
                <html dir="rtl">
                <head>
                    <meta charset="UTF-8">
                    <title>تقرير الحركات المخزنية</title>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            margin: 0;
                            padding: 0;
                            direction: rtl;
                            background-color: #fff;
                        }
                        .print-header {
                            position: fixed;
                            top: 0;
                            left: 0;
                            width: 100%;
                            text-align: center;
                            padding: 10px 0;
                            background-color: #fff;
                            z-index: 100;
                            border-bottom: 1px solid #ddd;
                            height: 150px;
                            box-sizing: border-box;
                        }
                        .company-logo {
                            height: 80px;
                            margin-bottom: 5px;
                        }
                        .company-name {
                            font-size: 18px;
                            font-weight: bold;
                            margin: 0;
                            color: #333;
                        }
                        .report-title {
                            font-size: 15px;
                            margin: 10px 0;
                            color: #555;
                        }
                        table {
                            width: 100%;
                            border-collapse: collapse;
                            font-size: 12px;
                            margin-top: 150px;
                        }
                        table thead {
                            display: table-header-group;
                        }
                        th, td {
                            border: 1px solid #ddd;
                            padding: 6px;
                            text-align: center;
                        }
                        th {
                            background-color: #f2f2f2 !important;
                            font-weight: bold;
                            position: sticky;
                            top: 150px;
                            z-index: 10;
                        }
                        .no-print {
                            display: none;
                        }
                        .print-only {
                            display: inline;
                        }
                        @page {
                            size: auto;
                            margin: 20px;
                        }
                    </style>
                </head>
                <body>
                    <div class="print-header">
                        <img src="<?php echo e(asset('img/logoo.png')); ?>" class="company-logo" alt="شعار الشركة">
                        <div class="company-name"><?php echo e(config('app.company_name')); ?></div>
                        <div class="report-title">تقرير الحركات المخزنية</div>
                    </div>
                    ${tableContent}
                    <script>
                        window.onload = function() {
                            setTimeout(() => {
                                window.print();
                                setTimeout(() => window.close(), 500);
                            }, 500);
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/stock_movements/index.blade.php ENDPATH**/ ?>