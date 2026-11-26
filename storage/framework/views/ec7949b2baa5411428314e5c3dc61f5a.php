
<?php $__env->startSection('title', 'أمر توريد - ' . $order->order_number); ?>
<?php $__env->startSection('content'); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }
        
        body {
            padding: 20px;
            color: #333;
            font-size: 16px; /* تكبير الخط */
            line-height: 1.5;
        }
        
        .print-container {
            padding: 25px;
            background: #fff;
        }
        
        /* الرأس */
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #2c3e50;
            padding-bottom: 20px;
        }
        
        .header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px; /* تكبير */
            font-weight: bold;
        }
        
        .header .order-number {
            color: #e74c3c;
            font-weight: bold;
            font-size: 20px; /* تكبير */
            margin: 5px 0;
        }
        
        .header .company-name {
            color: #666;
            font-size: 16px;
            margin-top: 10px;
        }
        
        /* المعلومات الأساسية */
        .basic-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin-bottom: 25px;
            font-size: 14px; /* تكبير */
        }
        
        .info-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        
        .info-label {
            color: #6c757d;
            font-size: 13px; /* تكبير */
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .info-value {
            font-weight: bold;
            color: #2c3e50;
            font-size: 15px; /* تكبير */
        }
        
        /* جدول الأصناف */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 14px; /* تكبير */
        }
        
        .items-table th {
            background: #2c3e50;
            color: white;
            padding: 12px 8px; /* تكبير */
            text-align: center;
            border: 1px solid #444;
            font-size: 15px; /* تكبير */
            font-weight: bold;
        }
        
        .items-table td {
            padding: 10px 8px; /* تكبير */
            border: 1px solid #dee2e6;
            text-align: center;
            vertical-align: middle;
        }
        
        .items-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .items-table tr:hover {
            background-color: #e3f2fd;
        }
        
        /* المصاريف الإضافية */
        .additional-costs {
            margin: 20px 0;
            border: 2px solid #ff9800;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .additional-costs .title {
           
            padding: 6px 10px;
            font-weight: bold;
            font-size: 14px; /* تكبير */
        }
        
        .cost-item {
            padding: 12px 15px;
            border-bottom: 1px solid #ffcc80;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 15px; /* تكبير */
        }
        
        .cost-item:last-child {
            border-bottom: none;
        }
        
        .cost-item:nth-child(even) {
            background: #fff8e1;
        }
        
        .cost-name {
            font-weight: bold;
            color: #e65100;
        }
        
        .cost-notes {
            color: #666;
            font-size: 13px;
            margin-top: 3px;
        }
        
        .cost-amount {
            font-weight: bold;
            color: #2e7d32;
        }
        
        /* الحسابات النهائية */
        .calculations {
            margin: 15px 0;
            background: #e8f5e8;
            border: 2px solid #4caf50;
            border-radius: 8px;
            padding: 15px;
            font-size: 14px; /* تكبير */
        }
        
        .calculation-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #a5d6a7;
            align-items: center;
        }
        
        .calculation-row:last-child {
            border-bottom: none;
            border-top: 3px solid #4caf50;
            margin-top: 12px;
            padding-top: 12px;
            font-size: 15px; /* تكبير */
            font-weight: bold;
            color: #2e7d32;
        }
        
        .calculation-label {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .calculation-value {
            font-weight: bold;
        }
        
        /* ملاحظات */
        .notes {
            margin: 20px 0;
            padding: 15px;
            background: #e3f2fd;
            border: 2px solid #2196f3;
            border-radius: 8px;
        }
        
        .notes h3 {
            color: #1976d2;
            margin-bottom: 12px;
            font-size: 18px; /* تكبير */
            border-bottom: 2px solid #2196f3;
            padding-bottom: 8px;
        }
        
        .notes-list {
            margin-right: 25px;
        }
        
        .notes-list li {
            margin-bottom: 10px;
            padding-right: 10px;
            font-size: 15px; /* تكبير */
        }
        
        /* العملة */
        .currency-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
        }
        
        .currency-lyd {
            background: #4caf50;
            color: white;
        }
        
        .currency-other {
            background: #ff9800;
            color: white;
        }
        
       

        /* أزرار التحكم مخفية */
        .no-display {
            display: none !important;
        }

    </style>

    <div class="print-container">
        <!-- الرأس -->
        <div class="header">
            <h1>أمر توريد</h1>
            <div class="order-number"><?php echo e($order->order_number); ?></div>
            <div class="company-name"><?php echo e(config('app.company_name', 'شركتنا')); ?></div>
            <div style="margin-top: 10px; color: #666; font-size: 14px;">
                <?php echo e(now()->format('Y-m-d H:i')); ?>

            </div>
        </div>

        <!-- المعلومات الأساسية -->
        <div class="basic-info">
            <div class="info-item">
                <div class="info-label">المخزن</div>
                <div class="info-value"><?php echo e($order->warehouse->name); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">المورد</div>
                <div class="info-value"><?php echo e($order->supplier->name); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">تاريخ الأمر</div>
                <div class="info-value"><?php echo e($order->order_date->format('Y-m-d')); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">الحالة</div>
                <div class="info-value">
                    <?php if($order->status == 'approved'): ?>
                        <span style="color: #4caf50;">معتمد</span>
                    <?php elseif($order->status == 'pending'): ?>
                        <span style="color: #ff9800;">قيد الانتظار</span>
                    <?php else: ?>
                        <?php echo e($order->status); ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- الأصناف -->
        <h2 style="color: #2c3e50; margin: 20px 0 15px 0; padding-bottom: 10px; border-bottom: 2px solid #dee2e6;">الأصناف المطلوبة</h2>
        <table class="items-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="25%">الصنف</th>
                    <th width="15%">الكمية</th>
                    <th width="15%">السعر</th>
                    <th width="15%">الإجمالي</th>
                    <th width="10%">العملة</th>
                    <th width="15%">التحويل</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td style="font-weight: bold; font-size: 15px;"><?php echo e($index + 1); ?></td>
                    
                    <!-- اسم الصنف والوحدة -->
                    <td style="text-align: right; padding-right: 15px;">
                        <div style="font-weight: bold; color: #2c3e50; margin-bottom: 5px; font-size: 16px;">
                            <?php echo e($item->product->name ?? 'غير محدد'); ?>

                        </div>
                        <?php if($item->product->unit ?? false): ?>
                        <div style="color: #666; font-size: 14px;">
                            الوحدة: <span style="font-weight: bold; color: #e74c3c;"><?php echo e($item->product->unit); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if($item->product->code ?? false): ?>
                        <div style="color: #666; font-size: 13px;">
                            الكود: <?php echo e($item->product->code); ?>

                        </div>
                        <?php endif; ?>
                        <?php if($item->notes ?? false): ?>
                        <div style="color: #666; font-size: 13px; margin-top: 5px; font-style: italic;">
                            <?php echo e($item->notes); ?>

                        </div>
                        <?php endif; ?>
                    </td>
                    
                    <!-- الكمية -->
                    <td style="font-weight: bold; color: #e74c3c; font-size: 16px;">
                        <?php echo e(number_format($item->ordered_quantity, 3)); ?>

                    </td>
                    
                    <!-- السعر -->
                    <td style="font-weight: bold; color: #1976d2; font-size: 15px;">
                        <?php echo e(number_format($item->unit_price, 3)); ?>

                        <?php if($item->currency !== 'LYD'): ?>
                        <br>
                        <small style="font-size: 13px; color: #666;">(<?php echo e($item->currency); ?>)</small>
                        <?php endif; ?>
                    </td>
                    
                    <!-- الإجمالي -->
                    <td style="font-weight: bold; color: #4caf50; font-size: 16px;">
                        <?php echo e(number_format($item->total_price, 3)); ?>

                        <?php if($item->currency !== 'LYD'): ?>
                        <br>
                        <small style="font-size: 13px; color: #666;"><?php echo e(number_format($item->total_price_lyd, 3)); ?> LYD</small>
                        <?php endif; ?>
                    </td>
                    
                    <!-- العملة -->
                    <td>
                        <?php if($item->currency == 'LYD'): ?>
                        <span class="currency-badge currency-lyd">LYD</span>
                        <?php else: ?>
                        <span class="currency-badge currency-other"><?php echo e($item->currency); ?></span>
                        <?php endif; ?>
                    </td>
                    
                    <!-- التحويل -->
                    <td>
                        <?php if($item->currency !== 'LYD'): ?>
                        <div style="font-size: 13px; color: #666;">
                            <div>الصرف: <?php echo e(number_format($item->exchange_rate, 4)); ?></div>
                            <div style="margin-top: 3px; font-weight: bold; color: #2e7d32;">
                                = <?php echo e(number_format($item->total_price_lyd, 3)); ?> LYD
                            </div>
                        </div>
                        <?php else: ?>
                        <div style="color: #4caf50; font-weight: bold;">مباشر</div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
            <tfoot style="background: #2c3e50; color: white;">
                <tr>
                    <td colspan="2" style="text-align: left; padding-left: 15px; font-weight: bold;">المجموع</td>
                    <td style="font-weight: bold; color: #ffcc00;"><?php echo e(number_format($order->items->sum('ordered_quantity'), 3)); ?></td>
                    <td style="font-weight: bold; color: #ffcc00;">-</td>
                    <td style="font-weight: bold; color: #ffcc00;">
                        <?php echo e(number_format($order->items->sum('total_price'), 3)); ?>

                        <?php if($order->original_currency !== 'LYD'): ?>
                        <br>
                        <small style="font-size: 12px;"><?php echo e($order->original_currency); ?></small>
                        <?php endif; ?>
                    </td>
                    <td colspan="2" style="font-weight: bold; color: #ffcc00;">
                        <?php echo e(number_format($itemsTotalLYD, 3)); ?> LYD
                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- المصاريف الإضافية -->
        <?php if(!empty($additionalCosts) && count($additionalCosts) > 0): ?>
        <div class="additional-costs">
            <div class="title">💰 المصاريف الإضافية</div>
            <?php $__currentLoopData = $additionalCosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cost): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="cost-item">
                <div>
                    <div class="cost-name"><?php echo e($cost['name'] ?? 'مصروف إضافي'); ?></div>
                    <?php if(!empty($cost['notes'])): ?>
                    <div class="cost-notes"><?php echo e($cost['notes']); ?></div>
                    <?php endif; ?>
                </div>
                <div style="text-align: left;">
                    <div class="cost-amount">
                        <?php echo e(number_format($cost['amount'], 3)); ?> <?php echo e($cost['currency'] ?? 'LYD'); ?>

                    </div>
                    <?php if($cost['currency'] !== 'LYD'): ?>
                    <div style="font-size: 14px; color: #2e7d32; margin-top: 3px; font-weight: bold;">
                        = <?php echo e(number_format($cost['amount_lyd'], 3)); ?> LYD
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <div style=" padding: 8px 10px; font-weight: bold; font-size: 14px; text-align: center;">
                إجمالي المصاريف: <?php echo e(number_format($additionalCostsTotalLYD, 3)); ?> LYD
            </div>
        </div>
        <?php endif; ?>

        <!-- الحسابات النهائية -->
        <div class="calculations">
            <div class="calculation-row">
                <span class="calculation-label">إجمالي الأصناف:</span>
                <span class="calculation-value" style="color: #1976d2;"><?php echo e(number_format($itemsTotalLYD, 3)); ?> LYD</span>
            </div>
            
            <?php if($additionalCostsTotalLYD > 0): ?>
            <div class="calculation-row">
                <span class="calculation-label">+ المصاريف الإضافية:</span>
                <span class="calculation-value" style="color: #ff9800;">+ <?php echo e(number_format($additionalCostsTotalLYD, 3)); ?> LYD</span>
            </div>
            <?php endif; ?>
            
            <div class="calculation-row">
                <span class="calculation-label" style="color: #e91e63;">= الإجمالي قبل الخصم:</span>
                <span class="calculation-value" style="color: #e91e63; font-weight: bold;"><?php echo e(number_format($subtotal, 3)); ?> LYD</span>
            </div>
            
            <?php if($discountAmount > 0): ?>
            <div class="calculation-row">
                <span class="calculation-label">- الخصم:</span>
                <span class="calculation-value" style="color: #e53935; font-weight: bold;">- <?php echo e(number_format($discountAmount, 3)); ?> LYD</span>
            </div>
            <?php endif; ?>
            
            <div class="calculation-row">
                <span class="calculation-label">الإجمالي النهائي:</span>
                <span class="calculation-value" style="color: #2e7d32; font-size: 20px;"><?php echo e(number_format($finalTotal, 3)); ?> LYD</span>
            </div>
        </div>

        <!-- تفاصيل الخصم -->
        <?php if($order->discount_type !== 'none' && $order->discount_amount > 0): ?>
        <div style="margin: 15px 0; padding: 12px; background: #fce4ec; border: 1px solid #e91e63; border-radius: 6px; font-size: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong style="color: #c2185b;">تفاصيل الخصم:</strong>
                    <div style="color: #666; margin-top: 5px;">
                        <?php if($order->discount_type === 'percentage'): ?>
                        <span>نسبة مئوية (<?php echo e(number_format($order->discount_value, 2)); ?>%)</span>
                        <?php elseif($order->discount_type === 'fixed'): ?>
                        <span>مبلغ ثابت</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="color: #c2185b; font-weight: bold; font-size: 16px;">
                    - <?php echo e(number_format($order->discount_amount, 3)); ?> LYD
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ملاحظات -->
        <?php if($order->quotation_notes): ?>
        <div class="notes">
            <h3>📝 ملاحظات أمر التوريد</h3>
            <?php
                $notes = $order->quotation_notes;
                if (is_string($notes)) {
                    $notes = json_decode($notes, true) ?? [$notes];
                }
            ?>
            
            <?php if(is_array($notes) && count($notes) > 0): ?>
                <ol class="notes-list">
                    <?php $__currentLoopData = $notes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $note): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($note); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>
            <?php elseif(is_string($notes) && !empty($notes)): ?>
                <p><?php echo e($notes); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- معلومات إضافية -->
        <div class="basic-info" style="margin-top: 30px;">
            <?php if($order->expected_delivery_date): ?>
            <div class="info-item">
                <div class="info-label">📅 تاريخ التسليم المتوقع</div>
                <div class="info-value" style="color: #2196f3;"><?php echo e($order->expected_delivery_date->format('Y-m-d')); ?></div>
            </div>
            <?php endif; ?>
            
            <?php
    // لطلبات الشراء المتعددة
    $purchaseRequests = $order->purchaseRequests ?? collect();
    $requestsCount = $purchaseRequests->count();
?>

<?php if($requestsCount > 0): ?>
    <div class="info-item">
        <div class="info-label">
            <?php if($requestsCount > 1): ?>
                📋 طلبات الشراء (<?php echo e($requestsCount); ?>)
            <?php else: ?>
                📄 طلب الشراء
            <?php endif; ?>
        </div>
        <div class="info-value">
            <?php if($requestsCount === 1): ?>
                <?php echo e($purchaseRequests->first()->request_number ?? 'غير محدد'); ?>

            <?php else: ?>
                <?php
                    $requestNumbers = $purchaseRequests->pluck('request_number')->filter()->toArray();
                    $displayText = implode(' ـــ ', array_slice($requestNumbers, 0, 2));
                    if (count($requestNumbers) > 2) {
                        $displayText .= ' + ' . (count($requestNumbers) - 2) . ' أخرى';
                    }
                ?>
                <?php echo e($displayText); ?>

            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
            
            <?php if($order->site_order_number ?? false): ?>
            <div class="info-item">
                <div class="info-label">🏗️ طلبية الموقع</div>
                <div class="info-value"><?php echo e($order->site_order_number); ?></div>
            </div>
            <?php endif; ?>
            
            <div class="info-item">
                <div class="info-label">👤 المنشئ</div>
                <div class="info-value"><?php echo e($order->createdBy->name ?? 'نظام'); ?></div>
            </div>
        </div>

        <!-- معلومات العملة إذا كانت غير LYD -->
        <?php if($order->original_currency !== 'LYD'): ?>
        <div style="margin: 20px 0; padding: 15px; background: #fff8e1; border: 2px solid #ff9800; border-radius: 8px; font-size: 15px;">
            <div style="text-align: center; font-weight: bold; color: #e65100; margin-bottom: 10px;">💱 تفاصيل العملة</div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                <div style="text-align: center;">
                    <div style="color: #666; font-size: 13px;">العملة الأصلية</div>
                    <div style="font-weight: bold; color: #e65100; font-size: 16px;"><?php echo e($order->original_currency); ?></div>
                </div>
                <div style="text-align: center;">
                    <div style="color: #666; font-size: 13px;">سعر الصرف</div>
                    <div style="font-weight: bold; color: #e65100; font-size: 16px;">
                        1 <?php echo e($order->original_currency); ?> = <?php echo e(number_format($order->exchange_rate, 4)); ?> LYD
                    </div>
                </div>
                <div style="text-align: center;">
                    <div style="color: #666; font-size: 13px;">الإجمالي الأصلي</div>
                    <div style="font-weight: bold; color: #2e7d32; font-size: 16px;">
                        <?php echo e(number_format($order->total_amount, 3)); ?> <?php echo e($order->original_currency); ?>

                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('تعديل')): ?>
                  <!-- في قسم الإجراءات داخل الحلقة -->
            <?php if(in_array($order->status, ['pending', 'approved', 'partially_received'])): ?>
                <a href="<?php echo e(route('purchase_orders.edit', $order->id)); ?>" 
                   class="btn btn-sm btn-warning" title="تعديل الأسعار والخصومات">
                    <i class="fas fa-edit"></i>
                </a>
            <?php endif; ?>

        <?php endif; ?>
        
       <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('مدير التوريدات')): ?>
    <?php
        $canDelete = in_array($order->status, ['pending', 'approved', 'partially_received']) 
                     && $order->goodsReceipts->count() == 0;
    ?>
    
    <?php if($canDelete): ?>
        <form action="<?php echo e(route('purchase_orders.destroy', $order->id)); ?>" 
              method="POST" 
              class="d-inline"
              onsubmit="return confirm('⚠️ تحذير: هل أنت متأكد من حذف أمر التوريد رقم <?php echo e($order->order_number); ?>؟\n\nسيؤدي هذا إلى:\n• حذف جميع الأصناف\n• فك الارتباط بطلبات الشراء والعروض\n• تحديث حالة طلب الشراء\n\nلا يمكن التراجع عن هذا الإجراء!');">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-trash"></i> حذف الأمر
            </button>
        </form>
    <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled>
            <i class="fas fa-trash"></i> حذف الأمر (غير متاح)
        </button>
        <?php if($order->goodsReceipts->count() > 0): ?>
            <small class="text-muted d-block">⚠️ لا يمكن الحذف لوجود سندات استلام مرتبطة.</small>
        <?php elseif(!in_array($order->status, ['pending', 'approved', 'partially_received'])): ?>
            <small class="text-muted d-block">⚠️ لا يمكن الحذف بعد بدء الاستلام.</small>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
    </div>
    
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/purchase_orders/show.blade.php ENDPATH**/ ?>