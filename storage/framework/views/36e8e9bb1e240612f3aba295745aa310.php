


<?php $__env->startSection('title', 'إنشاء أمر توريد جديد'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <h4 class="mb-0">📦 إنشاء أمر توريد جديد من عرض سعر</h4>
        </div>
        <div class="card-body">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <form action="<?php echo e(route('purchase_orders.store')); ?>" method="POST" id="purchaseOrderForm">
                <?php echo csrf_field(); ?>
                
                <!-- الحقول المخفية المهمة -->
                <input type="hidden" name="additional_costs" id="additionalCostsInput" value="[]">
                <input type="hidden" name="exchange_rate" id="exchangeRateInput" value="1">
                <input type="hidden" name="quotation_notes_json" id="quotationNotesJson" value="[]">

                <!-- المعلومات الأساسية -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">عرض السعر <span class="text-danger">*</span></label>
                        <select name="quotation_id" id="quotationSelect" class="form-select select2" required>
                            <option value="">اختر عرض السعر</option>
                            <?php $__currentLoopData = $quotations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $quote): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $availableCount = $quote->items->filter(function($item) {
                                        $reserved = \App\Models\PurchaseOrderItem::where('quotation_item_id', $item->id)->sum('ordered_quantity');
                                        return ($item->quantity - $reserved) > 0;
                                    })->count();
                                ?>
                                <option value="<?php echo e($quote->id); ?>"
                                        <?php echo e($selectedQuotation && $selectedQuotation->id == $quote->id ? 'selected' : ''); ?>

                                        data-warehouse="<?php echo e($quote->warehouse->name ?? ''); ?>"
                                        data-request="<?php echo e($quote->purchaseRequest->request_number ?? ''); ?>"
                                        data-suppliers="<?php echo e($quote->responded_suppliers_count ?? 0); ?>">
                                    <?php echo e($quote->quotation_number); ?> 
                                    (<?php echo e($availableCount); ?> صنف، <?php echo e($quote->responded_suppliers_count ?? 0); ?> مورد)
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <small class="text-muted">يتم عرض فقط العروض التي بها ردود من الموردين</small>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-bold">المورد <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <select name="supplier_id" id="supplierSelect" class="form-select select2" required>
                                <option value="">اختر المورد</option>
                                <?php if($selectedQuotation && $suppliers->count() > 0): ?>
                                    <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $response = $selectedQuotation->supplierQuotationResponses
                                                ->where('supplier_id', $supplier->id)
                                                ->first();
                                            
                                            $currency = 'LYD';
                                            $itemsCount = 0;
                                            
                                            if ($response) {
                                                $itemsWithPrices = $response->items->whereNotNull('unit_price');
                                                $firstItem = $itemsWithPrices->first();
                                                $currency = $firstItem ? $firstItem->currency : 'LYD';
                                                $itemsCount = $itemsWithPrices->count();
                                            }
                                        ?>
                                        <option value="<?php echo e($supplier->id); ?>" 
                                                data-currency="<?php echo e($currency); ?>"
                                                data-items-count="<?php echo e($itemsCount); ?>"
                                                <?php if($response && $itemsCount > 0): ?> data-has-prices="true" <?php endif; ?>>
                                            <?php echo e($supplier->name); ?> 
                                            <?php if($itemsCount > 0): ?>
                                                (<?php echo e($itemsCount); ?> صنف، <?php echo e($currency); ?>)
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php endif; ?>
                            </select>
                            <button type="button" class="btn btn-outline-info" id="loadSupplierPricesBtn">
                                <i class="fas fa-sync-alt"></i> جلب الأسعار
                            </button>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold">تاريخ الأمر</label>
                        <input type="date" name="order_date" class="form-control" value="<?php echo e(date('Y-m-d')); ?>" required>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold">تاريخ التسليم المتوقع</label>
                        <input type="date" name="expected_delivery_date" class="form-control">
                    </div>
                </div>

                <!-- معلومات إضافية -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">ملاحظات عامة</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="ملاحظات إضافية على أمر التوريد..."></textarea>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold">أولوية الأمر</label>
                        <select name="priority" class="form-select" required>
                            <option value="normal">عادي</option>
                            <option value="high">هام</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold">رقم طلبية الموقع</label>
                        <input type="text" name="site_order_number" class="form-control" placeholder="اختياري">
                        <small class="text-muted">(اختياري، غير مكرر)</small>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-bold">العملة وسعر الصرف</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="text" id="selectedCurrency" class="form-control bg-light" readonly value="LYD">
                                <input type="hidden" id="originalCurrency" value="LYD">
                            </div>
                            <div class="col-6">
                                <div class="input-group">
                                    <input type="number" id="exchangeRate" class="form-control" value="1" 
                                           step="0.001" min="0.001" disabled>
                                    <span class="input-group-text">
                                        <i class="fas fa-exchange-alt"></i>
                                    </span>
                                </div>
                                <small class="text-muted" id="exchangeRateInfo">LYD → LYD</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- معلومات المخزن -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">المخزن</label>
                        <input type="text" id="warehouseInfo" class="form-control bg-light" 
                               value="<?php echo e($selectedQuotation->warehouse->name ?? ''); ?>" readonly>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-bold">طلب الشراء</label>
                        <input type="text" id="requestNumber" class="form-control bg-light" 
                               value="<?php echo e($selectedQuotation->purchaseRequest->request_number ?? ''); ?>" readonly>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label fw-bold">عدد الموردين المستجيبين</label>
                        <input type="text" id="suppliersCount" class="form-control bg-light" 
                               value="<?php echo e($respondedSuppliersCount ?? 0); ?> مورد" readonly>
                    </div>
                </div>

                <!-- الأصناف المتاحة من العرض -->
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">🛒 الأصناف المتاحة من عرض السعر</h5>
                    </div>
                    
                    <div class="card-body">
                        <!-- رسالة عدم اختيار عرض -->
                        <div id="noQuotationMessage" class="alert alert-info text-center <?php echo e($selectedQuotation ? 'd-none' : ''); ?>">
                            <i class="fas fa-info-circle me-2"></i> اختر عرض سعر لعرض الأصناف المتاحة
                        </div>

                        <!-- معلومات العرض المختار -->
                        <?php if($selectedQuotation): ?>
                        <div class="alert alert-light border mb-3" id="quotationInfo">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <strong>عرض السعر:</strong> <?php echo e($selectedQuotation->quotation_number); ?><br>
                                    
                                    <?php if($selectedQuotation->purchaseRequests->count() > 1): ?>
                                        <strong>طلبات الشراء:</strong>
                                        <span class="badge bg-warning text-dark ms-1">
                                            <?php echo e($selectedQuotation->purchaseRequests->count()); ?> طلبات
                                        </span>
                                        <br>
                                        <small class="text-muted">
                                            <?php
                                                $requestNumbers = $selectedQuotation->purchaseRequests->pluck('request_number')->toArray();
                                                $displayRequests = implode(', ', array_slice($requestNumbers, 0, 2));
                                                if (count($requestNumbers) > 2) {
                                                    $displayRequests .= ' + ' . (count($requestNumbers) - 2) . ' أخرى';
                                                }
                                            ?>
                                            <?php echo e($displayRequests); ?>

                                        </small>
                                    <?php else: ?>
                                        <strong>طلب الشراء:</strong> 
                                        <?php echo e($selectedQuotation->purchaseRequests->first()->request_number ?? 'غير محدد'); ?>

                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6 text-end">
                                    <strong>الأصناف المتاحة:</strong> <?php echo e($availableItems->count()); ?><br>
                                    <strong>الموردين المستجيبين:</strong> <?php echo e($respondedSuppliersCount ?? 0); ?>

                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- جدول الأصناف -->
                        <div class="table-responsive <?php echo e($selectedQuotation && $availableItems->count() > 0 ? '' : 'd-none'); ?>" id="itemsTableContainer">
                            <table class="table table-bordered align-middle" id="itemsTable">
                                <thead class="table-success">
                                    <tr>
                                        <th width="5%"><input type="checkbox" id="selectAllItems" checked></th>
                                        <th class="text-center" width="25%">الصنف</th>
                                        <th class="text-center" width="9%">الرصيد المتاح</th>
                                        <th class="text-center" width="10%">الكمية المطلوبة</th>
                                        <th class="text-center" width="8%">الوحدة</th>
                                        <th class="text-center" width="20%">سعر الوحدة</th>
                                        <th class="text-center" width="8%">العملة</th>
                                        <th class="text-center" width="15%">الإجمالي (LYD)</th>
                                        <th class="text-center" width="10%">ملاحظات</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    <?php if($selectedQuotation && $availableItems->count() > 0): ?>
                                        <?php $__currentLoopData = $availableItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php
                                                $availableQty = $item->available_quantity;
                                                $supplierPrices = $item->supplier_prices ?? [];
                                            ?>
                                            <tr class="item-row" data-item-id="<?php echo e($item->id); ?>" data-product-id="<?php echo e($item->product_id); ?>" data-available="<?php echo e($availableQty); ?>">
                                                <td class="text-center">
                                                    <input type="checkbox" name="selected_items[]" value="<?php echo e($item->id); ?>" class="item-checkbox" checked>
                                                </td>
                                                <td>
                                                    <strong><?php echo e($item->product->name ?? 'غير محدد'); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php if($item->product->barcodes ?? false): ?>
                                                            باركود: <?php echo e(is_array($item->product->barcodes) ? ($item->product->barcodes[0] ?? '---') : ($item->product->barcodes ?? '---')); ?>

                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-success available-qty"><?php echo e(number_format($availableQty, 3)); ?></span>
                                                </td>
                                                <td>
                                                    <input type="number" name="quantities[]" class="form-control text-center quantity-input"
                                                           value="<?php echo e($availableQty); ?>" min="0.001" step="0.001" max="<?php echo e($availableQty); ?>" required
                                                           data-original-qty="<?php echo e($availableQty); ?>">
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-secondary"><?php echo e($item->product->unit ?? '-'); ?></span>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" name="unit_prices[]" class="form-control text-center price-input"
                                                               min="0" step="0.001" placeholder="أدخل السعر" required
                                                               data-product-id="<?php echo e($item->product_id); ?>" data-item-id="<?php echo e($item->id); ?>" data-original-price="">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm get-price-btn"
                                                                data-item-id="<?php echo e($item->id); ?>" title="جلب السعر من المورد">
                                                            <i class="fas fa-download"></i>
                                                        </button>
                                                    </div>
                                                    <small class="text-muted d-block text-center mt-1 original-price-display" id="originalPrice_<?php echo e($item->id); ?>">
                                                        <?php if($item->product && $item->product->purchase_price > 0): ?>
                                                            سعر الشراء: <?php echo e(number_format($item->product->purchase_price, 3)); ?> LYD
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-info currency-badge" id="currency_<?php echo e($item->id); ?>">LYD</span>
                                                    <input type="hidden" name="currencies[]" class="currency-input" value="LYD">
                                                </td>
                                                <td class="text-center total-cell">
                                                    <span class="badge bg-info item-total">0.000</span>
                                                    <br>
                                                    <small class="text-muted converted-total-display" id="convertedTotal_<?php echo e($item->id); ?>"></small>
                                                </td>
                                                <td>
                                                    <input type="text" name="item_notes[]" class="form-control item-notes-input" placeholder="ملاحظات الصنف">
                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    <?php else: ?>
                                        <tr id="noItemsRow">
                                            <td colspan="9" class="text-center text-muted py-5">
                                                <?php if($selectedQuotation): ?>
                                                    لا توجد أصناف متاحة للتوريد في هذا العرض
                                                <?php else: ?>
                                                    اختر عرض سعر أولاً لرؤية الأصناف المتاحة
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                
                                <?php if($selectedQuotation && $availableItems->count() > 0): ?>
                                <tfoot class="table-dark">
                                    <tr>
                                        <td colspan="6" class="text-end fw-bold">المجموع الكلي:</td>
                                        <td class="text-center">
                                            <span id="totalCurrency" class="badge bg-secondary">LYD</span>
                                        </td>
                                        <td class="text-center">
                                            <span id="grandTotal" class="badge bg-success fs-5">0.000</span>
                                            <br>
                                            <small class="text-white" id="convertedGrandTotal"></small>
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ملخص الإجماليات -->
                <div class="row mb-4" id="summarySection" style="display: none;">
                    <div class="col-md-12">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white py-2">
                                <h6 class="mb-0"><i class="fas fa-calculator me-2"></i> ملخص الفاتورة</h6>
                            </div>
                            <div class="card-body py-2">
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <small class="text-muted">إجمالي الأصناف</small>
                                        <h5 class="mb-0" id="itemsTotalDisplay">0.000 LYD</h5>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">+ المصاريف الإضافية</small>
                                        <h5 class="mb-0 text-warning" id="costsTotalDisplay">0.000 LYD</h5>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">= مجموع الأصناف والمصاريف</small>
                                        <h5 class="mb-0 text-primary" id="subtotalDisplay">0.000 LYD</h5>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">- الخصم</small>
                                        <h5 class="mb-0 text-danger" id="discountTotalDisplay">0.000 LYD</h5>
                                        <small class="text-muted">= (الأصناف - الخصم) + المصاريف</small>
                                    </div>
                                </div>
                                <hr class="my-2">
                                <div class="row text-center">
                                    <div class="col-md-12">
                                        <small class="text-muted">الإجمالي النهائي</small>
                                        <h4 class="mb-0 text-success fw-bold" id="finalTotalDisplay">0.000 LYD</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ملاحظات أمر التوريد -->
                <div class="card border-secondary mb-3 collapsed-card" id="notesCard">
                    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center collapsed-pointer" style="cursor: pointer;">
                        <h5 class="mb-0">
                            <i class="fas fa-sticky-note me-2"></i> شروط وملاحظات أمر التوريد 
                            <span class="badge bg-light text-dark ms-2" id="notesCount">1</span>
                        </h5>
                        <div>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                    </div>
                    
                    <div class="card-body collapse">
                        <div class="alert alert-info mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            اكتب ملاحظتك مباشرة، أو اختر من الشروط الجاهزة (يختفي الشرط بعد اختياره).
                        </div>

                        <?php
                            $projectName = $selectedQuotation->warehouse->name ?? 'المشروع';
                            $presetNotes = [
                                'الدفع تحويل مصرفي',
                                'البضاعة جاهزة للتوريد والاستلام',
                                'الاستلام مخازن المورد',
                                "الاستلام مخازن الموقع - ({$projectName})",
                                'يتم التوريد طبقاً للعينة المطلوبة - المورد مسئول مسئولية كاملة في حالة عدم الالتزام بشروط التوريد',
                                'عرض السعر جزء لا يتجزأ من أمر التوريد',
                                'المستندات المطلوبة (أصل الفاتورة + إذن الاستلام)',
                                'تم الدفع من حساب القمم العالية القابضة',
                                'الاستلام في وجود إدارة المخازن - إدارة الجودة',
                                'يتم الحساب على الكميات الفعلية التي تم توريدها في الموقع',
                            ];
                        ?>

                        <script type="application/json" id="presetNotesData"><?php echo json_encode(array_values($presetNotes), JSON_UNESCAPED_UNICODE); ?></script>

                        <table class="table table-bordered" id="notesTable">
                            <thead class="table-success">
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="85%">الملاحظة</th>
                                    <th width="10%">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody id="notesTableBody">
                                <tr class="note-row" data-row-id="1">
                                    <td class="text-center align-middle">
                                        <span class="note-number">1</span>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input type="text" class="form-control note-input" placeholder="اكتب ملاحظة أو اختر من القائمة..." data-note-id="1">
                                            <button type="button" class="btn btn-outline-primary preset-dropdown-btn" data-note-id="1" title="اختيار من الشروط الجاهزة">
                                                <i class="fas fa-list"></i> اختيار
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <button type="button" class="btn btn-sm btn-danger remove-note-btn" title="حذف السطر">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div class="text-center mt-2">
                            <button type="button" class="btn btn-sm btn-primary" id="addNoteRow">
                                <i class="fas fa-plus me-1"></i> إضافة سطر
                            </button>
                            <button type="button" class="btn btn-sm btn-danger" id="clearNotesBtn">
                                <i class="fas fa-trash-alt me-1"></i> مسح الكل
                            </button>
                        </div>
                    </div>
                </div>

                <!-- المصاريف الإضافية -->
                <div class="card border-warning mb-3 collapsed-card" id="costsCard">
                    <div class="card-header bg-warning text-white d-flex justify-content-between align-items-center collapsed-pointer" style="cursor: pointer;">
                        <h5 class="mb-0">
                            <i class="fas fa-money-bill-wave me-2"></i> المصاريف الإضافية
                            <span class="badge bg-light text-dark ms-2" id="additionalCostsCount">0</span>
                        </h5>
                        <div>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                    </div>
                    
                    <div class="card-body collapse">
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            يمكنك إضافة مصاريف إضافية على الفاتورة مثل: نقل، تركيب، مصنعية، تأمين، أو أي مصاريف أخرى.
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="additionalCostsTable">
                                <thead class="table-warning">
                                    <tr>
                                        <th width="25%">نوع المصروف</th>
                                        <th width="15%">المبلغ</th>
                                        <th width="10%">العملة</th>
                                        <th width="30%">ملاحظات</th>
                                        <th width="10%">المبلغ (LYD)</th>
                                        <th width="10%">إجراء</th>
                                    </tr>
                                </thead>
                                <tbody id="additionalCostsBody">
                                    <tr class="no-costs-row">
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="fas fa-plus-circle me-2"></i>
                                            لا توجد مصاريف إضافية. انقر على "إضافة مصروف" لإضافة أول مصروف.
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">إجمالي المصاريف الإضافية:</td>
                                        <td class="text-center fw-bold" id="totalAdditionalCostsLYD">0.000</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-sm btn-warning" id="addCostRow">
                                <i class="fas fa-plus me-1"></i> إضافة مصروف
                            </button>
                            <button type="button" class="btn btn-sm btn-danger" id="clearCostsBtn">
                                <i class="fas fa-trash-alt me-1"></i> مسح الكل
                            </button>
                        </div>
                    </div>
                </div>

                <!-- الخصم -->
                <div class="card border-success mb-3 collapsed-card" id="discountCard">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center collapsed-pointer" style="cursor: pointer;">
                        <h5 class="mb-0"><i class="fas fa-percentage me-2"></i> الخصم</h5>
                        <div>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                    </div>
                    
                    <div class="card-body collapse">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">نوع الخصم</label>
                                <select name="discount_type" id="discountType" class="form-select">
                                    <option value="none">لا يوجد خصم</option>
                                    <option value="percentage">نسبة مئوية %</option>
                                    <option value="fixed">مبلغ ثابت</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">قيمة الخصم</label>
                                <div class="input-group">
                                    <input type="number" name="discount_value" id="discountValue" class="form-control" min="0" step="0.001" placeholder="القيمة" disabled value="0">
                                    <span class="input-group-text" id="discountUnit">--</span>
                                </div>
                                <small class="text-muted" id="discountHelp"></small>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">مبلغ الخصم</label>
                                <input type="text" id="discountAmountDisplay" class="form-control bg-light fw-bold" readonly value="0.000">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- أزرار الحفظ -->
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg px-5">
                        <i class="fas fa-save me-2"></i> حفظ أمر التوريد
                    </button>
                    <a href="<?php echo e(route('purchase_orders.index')); ?>" class="btn btn-secondary btn-lg px-5">
                        <i class="fas fa-times me-2"></i> إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- الروابط والبرامج النصية -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
$(document).ready(function() {
    let noteCounter = 2;
    let costCounter = 1;
    let usedPresets = []; // الشروط الجاهزة المستخدمة حالياً
    
    const costTypes = {
        'shipping': 'مصروفات نقل',
        'installation': 'مصروفات تركيب', 
        'manufacturing': 'مصروفات مصنعية',
        'insurance': 'مصروفات تأمين',
        'other': 'مصاريف أخرى'
    };
    
    // تحميل الشروط الجاهزة من JSON
    const presetNotesData = JSON.parse(document.getElementById('presetNotesData').textContent || '[]');
    
    // ========== تهيئة Select2 ==========
    $('.select2').select2({
        width: '100%',
        dir: 'rtl',
        placeholder: 'اختر...'
    });

    // ========== دالة لعرض رسائل ==========
    function showToast(message, type = 'info') {
        const bgColor = type === 'error' ? '#dc3545' : 
                       type === 'success' ? '#28a745' : 
                       type === 'warning' ? '#ffc107' : '#17a2b8';
        
        Toastify({
            text: message,
            duration: 3000,
            gravity: "top",
            position: "left",
            backgroundColor: bgColor,
            stopOnFocus: true,
        }).showToast();
    }

    // ========== عند تغيير عرض السعر ==========
    $('#quotationSelect').on('change', function() {
        const id = $(this).val();
        if (id) {
            window.location.href = '<?php echo e(route("purchase_orders.create")); ?>?quotation_id=' + id;
        }
    });

    // ========== دالة لحساب الإجمالي للصف ==========
    function calculateRowTotal(row) {
        const qty = parseFloat(row.find('.quantity-input').val()) || 0;
        const price = parseFloat(row.find('.price-input').val()) || 0;
        const currency = row.find('.currency-input').val() || 'LYD';
        const exchangeRate = parseFloat($('#exchangeRate').val()) || 1;
        
        const originalTotal = qty * price;
        const convertedTotal = originalTotal * exchangeRate;
        
        row.find('.item-total').text(convertedTotal.toFixed(3));
        
        const convertedDisplay = row.find('.converted-total-display');
        if (currency !== 'LYD') {
            convertedDisplay.text(`${originalTotal.toFixed(3)} ${currency}`);
        } else {
            convertedDisplay.text('');
        }
        
        calculateGrandTotal();
    }

    // ========== دالة لحساب المجموع الكلي ==========
    function calculateGrandTotal() {
        let total = 0;
        let originalTotal = 0;
        const selectedCurrency = $('#selectedCurrency').val() || 'LYD';
        
        $('.item-row').each(function() {
            if ($(this).find('.item-checkbox').is(':checked')) {
                const rowTotal = parseFloat($(this).find('.item-total').text()) || 0;
                const currency = $(this).find('.currency-input').val() || 'LYD';
                const exchangeRate = parseFloat($('#exchangeRate').val()) || 1;
                
                const qty = parseFloat($(this).find('.quantity-input').val()) || 0;
                const price = parseFloat($(this).find('.price-input').val()) || 0;
                const rowOriginalTotal = qty * price;
                
                total += rowTotal;
                originalTotal += (currency === selectedCurrency ? rowOriginalTotal : rowOriginalTotal * exchangeRate);
            }
        });
        
        $('#grandTotal').text(total.toFixed(3));
        
        if (selectedCurrency !== 'LYD') {
            $('#convertedGrandTotal').text(`(${originalTotal.toFixed(3)} ${selectedCurrency})`);
        } else {
            $('#convertedGrandTotal').text('');
        }
        
        if (total > 0) {
            $('#summarySection').fadeIn();
        }
        
        calculateFinalTotal();
    }

    // ========== جلب سعر الصرف ==========
    function loadExchangeRateFromDB(fromCurrency, toCurrency = 'LYD') {
        if (fromCurrency === toCurrency) {
            $('#exchangeRate').val(1).prop('disabled', true);
            $('#exchangeRateInfo').text(`${fromCurrency} → ${toCurrency}`);
            return;
        }
        
        const url = '<?php echo e(route("exchange-rate.get", [":fromCurrency", ":toCurrency"])); ?>'
            .replace(':fromCurrency', fromCurrency)
            .replace(':toCurrency', toCurrency);
        
        $.ajax({
            url: url,
            method: 'GET',
            beforeSend: function() {
                $('#exchangeRate').val('جاري الجلب...').prop('disabled', true);
                $('#exchangeRateInfo').text(`${fromCurrency} → ${toCurrency}`);
            },
            success: function(response) {
                if (response.success && response.rate && response.rate !== 1.0) {
                    const rate = parseFloat(response.rate).toFixed(3);
                    $('#exchangeRate').val(rate).prop('disabled', false);
                    $('#exchangeRateInput').val(rate);
                    $('#exchangeRateInfo').text(`${fromCurrency} → ${toCurrency} (من قاعدة البيانات)`);
                    
                    $('.item-row').each(function() {
                        calculateRowTotal($(this));
                    });
                    calculateGrandTotal();
                    updateCostsCurrency();
                } else {
                    $('#exchangeRate').val(1).prop('disabled', false);
                    $('#exchangeRateInput').val(1);
                    $('#exchangeRateInfo').text(`${fromCurrency} → ${toCurrency} (القيمة الافتراضية)`);
                    showToast(response.message || 'استخدمت القيمة الافتراضية لسعر الصرف', 'warning');
                }
            },
            error: function(xhr) {
                console.error('Error fetching exchange rate:', xhr.responseText);
                $('#exchangeRate').val(1).prop('disabled', false);
                $('#exchangeRateInput').val(1);
                $('#exchangeRateInfo').text(`${fromCurrency} → ${toCurrency} (القيمة الافتراضية)`);
                showToast('خطأ في جلب سعر الصرف، استخدمت القيمة الافتراضية', 'error');
            }
        });
    }

    function updateCostsCurrency() {
        const selectedCurrency = $('#selectedCurrency').val();
        
        if ($('#discountType').val() === 'fixed') {
            $('#discountUnit').text(selectedCurrency);
        }
        
        $('.cost-currency').each(function() {
            $(this).val(selectedCurrency);
            const costId = $(this).data('cost-id');
            calculateCostLYD(costId);
        });
    }

    // ========== جلب أسعار المورد ==========
    function loadSupplierPrices(supplierId) {
        if (!supplierId) {
            showToast('يرجى اختيار مورد أولاً', 'warning');
            return;
        }
        
        const quotationId = $('#quotationSelect').val();
        if (!quotationId) {
            showToast('يرجى اختيار عرض سعر أولاً', 'warning');
            return;
        }
        
        const supplierName = $('#supplierSelect option:selected').text();
        const supplierCurrency = $('#supplierSelect option:selected').data('currency') || 'LYD';
        const hasPrices = $('#supplierSelect option:selected').data('has-prices') || false;
        
        $('#selectedCurrency').val(supplierCurrency);
        $('#originalCurrency').val(supplierCurrency);
        $('#totalCurrency').text(supplierCurrency);
        
        if (supplierCurrency !== 'LYD') {
            loadExchangeRateFromDB(supplierCurrency, 'LYD');
        } else {
            $('#exchangeRate').val(1).prop('disabled', true);
            $('#exchangeRateInfo').text('LYD → LYD');
        }
        
        if (!hasPrices) {
            showToast(`المورد ${supplierName} ليس لديه أسعار مسجلة`, 'warning');
            return;
        }
        
        showToast(`جاري تحميل أسعار ${supplierName}...`, 'info');
        
        const url = '<?php echo e(route("purchase_orders.get-supplier-prices", [":quotation", ":supplier"])); ?>'
            .replace(':quotation', quotationId)
            .replace(':supplier', supplierId);
        
        $.ajax({
            url: url,
            method: 'GET',
            success: function(response) {
                if (response.success && response.data && response.data.prices) {
                    const prices = response.data.prices;
                    let loadedCount = 0;
                    
                    $('.item-row').each(function() {
                        const checkbox = $(this).find('.item-checkbox');
                        if (!checkbox.is(':checked')) return;
                        
                        const itemId = $(this).data('item-id');
                        const priceInput = $(this).find('.price-input');
                        const currencyBadge = $(this).find('.currency-badge');
                        const currencyInput = $(this).find('.currency-input');
                        
                        if (prices[itemId]) {
                            const priceData = prices[itemId];
                            const price = parseFloat(priceData.price).toFixed(3);
                            
                            priceInput.val(price)
                                .data('original-price', price)
                                .removeClass('bg-warning bg-danger')
                                .addClass('bg-success');
                            
                            const currency = priceData.currency || 'LYD';
                            currencyBadge.text(currency)
                                .removeClass('bg-info')
                                .addClass('bg-success');
                            
                            currencyInput.val(currency);
                            
                            $(`#originalPrice_${itemId}`).text(`سعر المورد: ${price} ${currency}`);
                            
                            if (priceData.notes) {
                                priceInput.attr('title', priceData.notes);
                            }
                            
                            calculateRowTotal($(this));
                            loadedCount++;
                        }
                    });
                    
                    if (loadedCount > 0) {
                        showToast(`تم تحميل ${loadedCount} سعر من ${supplierName}`, 'success');
                    } else {
                        showToast(`لم يتم العثور على أسعار متطابقة للأصناف المختارة`, 'warning');
                    }
                } else {
                    showToast('لا توجد أسعار مسجلة لهذا المورد', 'warning');
                }
            },
            error: function(xhr) {
                console.error('Error:', xhr.responseText);
                showToast('حدث خطأ في جلب الأسعار', 'error');
            }
        });
    }

    // ========== أحداث جلب الأسعار ==========
    $('#supplierSelect').on('change', function() {
        const supplierId = $(this).val();
        if (supplierId) {
            setTimeout(() => {
                loadSupplierPrices(supplierId);
            }, 500);
        }
    });
    
    $('#loadSupplierPricesBtn').on('click', function() {
        const supplierId = $('#supplierSelect').val();
        loadSupplierPrices(supplierId);
    });
    
    // ========== أحداث الإدخال للحقول ==========
    $(document).on('input change', '.quantity-input, .price-input', function() {
        const row = $(this).closest('.item-row');
        calculateRowTotal(row);
    });
    
    $('#exchangeRate').on('change', function() {
        const rate = $(this).val();
        $('#exchangeRateInput').val(rate);
        $('.item-row').each(function() {
            calculateRowTotal($(this));
        });
        calculateGrandTotal();
    });
    
    // ========== اختيار/إلغاء جميع الأصناف ==========
    $('#selectAllItems').on('change', function() {
        const isChecked = $(this).prop('checked');
        $('.item-checkbox').prop('checked', isChecked).trigger('change');
    });
    
    $(document).on('change', '.item-checkbox', function() {
        const row = $(this).closest('.item-row');
        const checked = $(this).is(':checked');
        const qtyInput = row.find('.quantity-input');
        const priceInput = row.find('.price-input');
        const notesInput = row.find('.item-notes-input');
        const available = parseFloat(qtyInput.data('original-qty'));
    
        if (checked) {
            row.removeClass('opacity-50 bg-light');
            qtyInput.prop('disabled', false);
            priceInput.prop('disabled', false);
            notesInput.prop('disabled', false);
            qtyInput.val(available);
            calculateRowTotal(row);
        } else {
            row.addClass('opacity-50 bg-light');
            qtyInput.prop('disabled', true);
            priceInput.prop('disabled', true);
            notesInput.prop('disabled', true);
            qtyInput.val(0);
            priceInput.val('');
            row.find('.item-total').text('0.000');
            calculateGrandTotal();
        }
    });

    // ========== نظام فتح/إغلاق البطاقات ==========
    $('.collapsed-pointer').on('click', function() {
        const card = $(this).closest('.card');
        const cardBody = card.find('.card-body');
        const toggleIcon = $(this).find('.toggle-icon');
        
        cardBody.collapse('toggle');
        
        if (toggleIcon.hasClass('fa-chevron-down')) {
            toggleIcon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
        } else {
            toggleIcon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
        }
    });

    // ========== نظام إدارة الملاحظات (إنبوت عادي + زر اختيار) ==========

    // فتح قائمة الشروط الجاهزة عند الضغط على زر "اختيار"
    $(document).on('click', '.preset-dropdown-btn', function(e) {
        e.preventDefault();
        const noteId = $(this).data('note-id');
        const input = $(`.note-input[data-note-id="${noteId}"]`);
        
        // إغلاق أي قائمة مفتوحة
        $('.preset-dropdown').remove();
        
        // الشروط المتاحة = كل الشروط ناقص المستخدمة
        const availablePresets = presetNotesData.filter(preset => !usedPresets.includes(preset));
        
        if (availablePresets.length === 0) {
            showToast('تم استخدام جميع الشروط الجاهزة', 'info');
            return;
        }
        
        // إنشاء القائمة المنسدلة
        const dropdown = $(`
            <div class="preset-dropdown" style="position: absolute; z-index: 9999; background: white; border: 1px solid #dee2e6; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); max-height: 350px; overflow-y: auto; min-width: 400px; max-width: 600px;">
                <div style="padding: 8px 12px; background: #f8f9fa; border-bottom: 1px solid #dee2e6; font-weight: bold; color: #2c3e50;">
                    <i class="fas fa-list me-2"></i> اختر شرطاً من القائمة (${availablePresets.length} متاح)
                </div>
                <div class="preset-list">
                    ${availablePresets.map((preset, idx) => `
                        <div class="preset-item" data-preset="${encodeURIComponent(preset)}" style="padding: 10px 12px; cursor: pointer; border-bottom: 1px solid #f0f0f0; transition: background 0.2s;">
                            <span style="color: #0d6efd; font-weight: bold; margin-left: 8px;">${idx + 1}.</span>
                            ${preset}
                        </div>
                    `).join('')}
                </div>
            </div>
        `);
        
        // إضافة للصفحة
        $('body').append(dropdown);
        
        // تحديد الموقع
        const btnRect = this.getBoundingClientRect();
        dropdown.css({
            top: btnRect.bottom + window.scrollY + 5,
            left: Math.max(10, btnRect.right + window.scrollX - 500)
        });
        
        // تأثير hover
        dropdown.find('.preset-item').on('mouseenter', function() {
            $(this).css('background', '#e3f2fd');
        }).on('mouseleave', function() {
            $(this).css('background', 'white');
        });
        
        // اختيار شرط
        dropdown.find('.preset-item').on('click', function() {
            const selectedText = decodeURIComponent($(this).data('preset'));
            
            // تعبئة الإنبوت
            input.val(selectedText);
            
            // إضافة للقائمة المستخدمة
            usedPresets.push(selectedText);
            
            // إغلاق القائمة
            dropdown.remove();
            
            // تحديث الحالة
            updateNotesCount();
            saveNotesToJson();
            
            showToast('تم إضافة الشرط', 'success');
        });
    });
    
    // إغلاق القائمة عند النقر خارجها
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.preset-dropdown, .preset-dropdown-btn').length) {
            $('.preset-dropdown').remove();
        }
    });

    // إضافة سطر جديد
    $('#addNoteRow').on('click', function() {
        const newRow = $(`
            <tr class="note-row" data-row-id="${noteCounter}">
                <td class="text-center align-middle">
                    <span class="note-number"></span>
                </td>
                <td>
                    <div class="input-group">
                        <input type="text" class="form-control note-input" placeholder="اكتب ملاحظة أو اختر من القائمة..." data-note-id="${noteCounter}">
                        <button type="button" class="btn btn-outline-primary preset-dropdown-btn" data-note-id="${noteCounter}" title="اختيار من الشروط الجاهزة">
                            <i class="fas fa-list"></i> اختيار
                        </button>
                    </div>
                </td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-sm btn-danger remove-note-btn" title="حذف السطر">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `);
        
        $('#notesTableBody').append(newRow);
        noteCounter++;
        updateNotesCount();
        saveNotesToJson();
    });
    
    // حذف سطر
    $(document).on('click', '.remove-note-btn', function() {
        const row = $(this).closest('.note-row');
        const inputVal = row.find('.note-input').val().trim();
        
        // استعادة الشرط من القائمة المستخدمة
        if (inputVal && usedPresets.includes(inputVal)) {
            usedPresets = usedPresets.filter(p => p !== inputVal);
        }
        
        row.fadeOut(200, function() {
            $(this).remove();
            // إذا لم يتبقَ سطور، أضف سطر فارغ
            if ($('.note-row').length === 0) {
                $('#addNoteRow').trigger('click');
            }
            updateNotesCount();
            saveNotesToJson();
        });
    });
    
    // تحديث عند الكتابة في الإنبوت
    $(document).on('input', '.note-input', function() {
        saveNotesToJson();
    });
    
    // مسح الكل
    $('#clearNotesBtn').on('click', function() {
        if (confirm('هل تريد مسح جميع الملاحظات؟')) {
            $('#notesTableBody').empty();
            usedPresets = [];
            noteCounter = 1;
            $('#addNoteRow').trigger('click');
            updateNotesCount();
            saveNotesToJson();
        }
    });
    
    // تحديث عدد الملاحظات
    function updateNotesCount() {
        const count = $('.note-row').length;
        $('#notesCount').text(count);
        
        // ترقيم الصفوف
        $('.note-row').each(function(index) {
            $(this).find('.note-number').text(index + 1);
        });
    }
    
    // حفظ الملاحظات في JSON
    function saveNotesToJson() {
        const notes = [];
        $('.note-input').each(function() {
            const noteText = $(this).val().trim();
            if (noteText) {
                notes.push(noteText);
            }
        });
        
        $('#quotationNotesJson').val(JSON.stringify(notes));
        updateNotesCount();
    }

    // ========== نظام إدارة المصاريف الإضافية ==========
    $('#addCostRow').on('click', function() {
        if ($('.no-costs-row').length > 0) {
            $('.no-costs-row').remove();
        }
        
        const selectedCurrency = $('#selectedCurrency').val();
        
        const newRow = $(`
            <tr class="cost-row" data-cost-id="${costCounter}">
                <td>
                    <select class="form-select cost-type" data-cost-id="${costCounter}">
                        <option value="shipping">مصروفات نقل</option>
                        <option value="installation">مصروفات تركيب</option>
                        <option value="manufacturing">مصروفات مصنعية</option>
                        <option value="insurance">مصروفات تأمين</option>
                        <option value="other">مصاريف أخرى</option>
                    </select>
                    <div class="mt-2 custom-name-container d-none" id="customNameContainer_${costCounter}">
                        <input type="text" class="form-control form-control-sm custom-name-input" 
                               placeholder="اكتب اسم المصروف المخصص..." data-cost-id="${costCounter}">
                    </div>
                </td>
                <td>
                    <input type="number" class="form-control cost-amount" 
                           min="0.001" step="0.001" placeholder="المبلغ" 
                           data-cost-id="${costCounter}" value="0">
                </td>
                <td>
                    <select class="form-select cost-currency" data-cost-id="${costCounter}">
                        <option value="LYD" ${selectedCurrency === 'LYD' ? 'selected' : ''}>LYD</option>
                        <option value="USD" ${selectedCurrency === 'USD' ? 'selected' : ''}>USD</option>
                        <option value="EUR" ${selectedCurrency === 'EUR' ? 'selected' : ''}>EUR</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control cost-notes" 
                           placeholder="ملاحظات (اختياري)" data-cost-id="${costCounter}">
                </td>
                <td class="text-center align-middle">
                    <span class="badge bg-warning cost-lyd-amount" id="costLYD_${costCounter}">0.000</span>
                </td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-sm btn-danger remove-cost-btn" data-cost-id="${costCounter}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `);
        
        $('#additionalCostsBody').append(newRow);
        costCounter++;
        updateCostsSummary();
        saveCostsToJson();
        
        if ($('.cost-row').length === 1) {
            $('#costsCard .card-body').collapse('show');
            $('#costsCard .toggle-icon').removeClass('fa-chevron-down').addClass('fa-chevron-up');
        }
    });
    
    $('#clearCostsBtn').on('click', function() {
        if (confirm('هل تريد مسح جميع المصاريف الإضافية؟')) {
            $('#additionalCostsBody').html(`
                <tr class="no-costs-row">
                    <td colspan="6" class="text-center text-muted py-4">
                        <i class="fas fa-plus-circle me-2"></i>
                        لا توجد مصاريف إضافية. انقر على "إضافة مصروف" لإضافة أول مصروف.
                    </td>
                </tr>
            `);
            costCounter = 1;
            $('#additionalCostsInput').val('[]');
            updateCostsSummary();
            calculateFinalTotal();
        }
    });
    
    $(document).on('click', '.remove-cost-btn', function() {
        const costId = $(this).data('cost-id');
        $(`.cost-row[data-cost-id="${costId}"]`).fadeOut(300, function() {
            $(this).remove();
            updateCostsSummary();
            saveCostsToJson();
            calculateFinalTotal();
        });
    });
    
    $(document).on('change', '.cost-type', function() {
        const costId = $(this).data('cost-id');
        const selectedType = $(this).val();
        const customNameContainer = $(`#customNameContainer_${costId}`);
        
        if (selectedType === 'other') {
            customNameContainer.removeClass('d-none');
        } else {
            customNameContainer.addClass('d-none');
            $(`#customNameContainer_${costId} .custom-name-input`).val('');
        }
        
        saveCostsToJson();
    });
    
    $(document).on('input change', '.cost-amount, .cost-currency, .cost-notes, .custom-name-input', function() {
        const costId = $(this).data('cost-id');
        calculateCostLYD(costId);
        saveCostsToJson();
        calculateFinalTotal();
    });
    
    function calculateCostLYD(costId) {
        const amount = parseFloat($(`.cost-amount[data-cost-id="${costId}"]`).val()) || 0;
        const currency = $(`.cost-currency[data-cost-id="${costId}"]`).val();
        const exchangeRate = parseFloat($('#exchangeRate').val()) || 1;
        
        let amountLYD = amount;
        if (currency !== 'LYD') {
            amountLYD = amount * exchangeRate;
        }
        
        $(`#costLYD_${costId}`).text(amountLYD.toFixed(3));
        updateCostsSummary();
    }
    
    function updateCostsSummary() {
        const costsCount = $('.cost-row').length;
        $('#additionalCostsCount').text(costsCount);
        
        let totalLYD = 0;
        $('.cost-lyd-amount').each(function() {
            totalLYD += parseFloat($(this).text()) || 0;
        });
        
        $('#totalAdditionalCostsLYD').text(totalLYD.toFixed(3));
        $('#costsTotalDisplay').text(totalLYD.toFixed(3) + ' LYD');
        $('#clearCostsBtn').prop('disabled', costsCount === 0);
    }
    
    function saveCostsToJson() {
        const costs = [];
        
        $('.cost-row').each(function() {
            const costId = $(this).data('cost-id');
            const type = $(`.cost-type[data-cost-id="${costId}"]`).val();
            const amount = parseFloat($(`.cost-amount[data-cost-id="${costId}"]`).val()) || 0;
            const currency = $(`.cost-currency[data-cost-id="${costId}"]`).val();
            const notes = $(`.cost-notes[data-cost-id="${costId}"]`).val() || '';
            const customName = $(`.custom-name-input[data-cost-id="${costId}"]`).val() || '';
            
            let name = costTypes[type] || 'مصروف إضافي';
            if (type === 'other' && customName) {
                name = customName;
            }
            
            if (amount > 0) {
                costs.push({
                    id: costId,
                    type: type,
                    name: name,
                    custom_name: type === 'other' ? customName : null,
                    amount: amount,
                    currency: currency,
                    notes: notes
                });
            }
        });
        
        $('#additionalCostsInput').val(JSON.stringify(costs));
    }

    // ========== نظام إدارة الخصم ==========
    $('#discountType').on('change', function() {
        const type = $(this).val();
        const discountValue = $('#discountValue');
        const selectedCurrency = $('#selectedCurrency').val();
        
        if (type === 'none') {
            discountValue.prop('disabled', true).val('');
            $('#discountUnit').text('--');
            $('#discountHelp').text('');
            $('#discountAmountDisplay').val('0.000');
        } else if (type === 'percentage') {
            discountValue.prop('disabled', false)
                .attr('placeholder', 'النسبة المئوية')
                .attr('max', '100');
            $('#discountUnit').text('%');
            $('#discountHelp').text('القيمة من 0 إلى 100%');
        } else if (type === 'fixed') {
            discountValue.prop('disabled', false)
                .attr('placeholder', 'المبلغ')
                .removeAttr('max');
            $('#discountUnit').text(selectedCurrency);
            $('#discountHelp').text('المبلغ');
        }
        
        calculateDiscount();
        
        if (type !== 'none') {
            $('#discountCard .card-body').collapse('show');
            $('#discountCard .toggle-icon').removeClass('fa-chevron-down').addClass('fa-chevron-up');
        }
    });
    
    $('#discountValue').on('input', function() {
        calculateDiscount();
    });
    
    function calculateDiscount() {
        const type = $('#discountType').val();
        const value = parseFloat($('#discountValue').val()) || 0;
        const itemsTotal = parseFloat($('#grandTotal').text()) || 0;
        
        let discountAmount = 0;
        
        if (type === 'percentage' && value > 0 && value <= 100) {
            discountAmount = itemsTotal * (value / 100);
        } else if (type === 'fixed' && value > 0) {
            discountAmount = Math.min(value, itemsTotal);
        }
        
        $('#discountAmountDisplay').val(discountAmount.toFixed(3));
        $('#discountTotalDisplay').text(discountAmount.toFixed(3) + ' LYD');
        calculateFinalTotal();
    }

    function calculateFinalTotal() {
        const itemsTotal = parseFloat($('#grandTotal').text()) || 0;
        const costsTotal = parseFloat($('#totalAdditionalCostsLYD').text()) || 0;
        const discountAmount = parseFloat($('#discountAmountDisplay').val()) || 0;
        
        const finalTotal = Math.max(0, (itemsTotal - discountAmount) + costsTotal);
        
        $('#itemsTotalDisplay').text(itemsTotal.toFixed(3) + ' LYD');
        $('#subtotalDisplay').text((itemsTotal + costsTotal).toFixed(3) + ' LYD');
        $('#finalTotalDisplay').text(finalTotal.toFixed(3) + ' LYD');
    }

    // ========== التحقق من النموذج قبل الإرسال ==========
    $('#purchaseOrderForm').on('submit', function(e) {
        let hasError = false;
        let errorMessages = [];
        
        if (!$('#supplierSelect').val()) {
            errorMessages.push('يرجى اختيار المورد');
            hasError = true;
        }
        
        if ($('.item-checkbox:checked').length === 0) {
            errorMessages.push('يرجى اختيار صنف واحد على الأقل');
            hasError = true;
        }
        
        $('.item-row').each(function() {
            const checked = $(this).find('.item-checkbox').is(':checked');
            if (!checked) return;
            
            const qty = parseFloat($(this).find('.quantity-input').val()) || 0;
            const price = parseFloat($(this).find('.price-input').val()) || 0;
            const productName = $(this).find('strong').text().trim();
            
            if (qty <= 0) {
                errorMessages.push(`الكمية يجب أن تكون أكبر من صفر للصنف: ${productName}`);
                hasError = true;
            }
            
            if (price <= 0) {
                errorMessages.push(`السعر يجب أن يكون أكبر من صفر للصنف: ${productName}`);
                hasError = true;
            }
        });
        
        if (hasError) {
            e.preventDefault();
            const errorHtml = errorMessages.map(msg => `<li>${msg}</li>`).join('');
            Swal.fire({
                icon: 'error',
                title: 'خطأ في البيانات',
                html: `<div class="text-start"><ul>${errorHtml}</ul></div>`,
                confirmButtonText: 'حسناً'
            });
            return false;
        }
        
        e.preventDefault();
        Swal.fire({
            title: 'تأكيد إنشاء أمر التوريد',
            html: `
                <div class="text-start">
                    <p>هل أنت متأكد من إنشاء أمر التوريد؟</p>
                    <div class="alert alert-light">
                        <strong>ملخص الفاتورة:</strong><br>
                        • إجمالي الأصناف: <strong>${$('#itemsTotalDisplay').text()}</strong><br>
                        • المصاريف الإضافية: <strong>${$('#costsTotalDisplay').text()}</strong><br>
                        • الخصم: <strong>${$('#discountTotalDisplay').text()}</strong><br>
                        • الإجمالي النهائي: <strong>${$('#finalTotalDisplay').text()}</strong>
                    </div>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، إنشاء',
            cancelButtonText: 'إلغاء'
        }).then((result) => {
            if (result.isConfirmed) {
                $('.item-checkbox:not(:checked)').closest('tr').find('input[name^="quantities"], input[name^="unit_prices"], input[name^="item_notes"]').prop('disabled', true);
                $(this).off('submit').submit();
            }
        });
        
        return false;
    });

    // ========== تهيئة أولية ==========
    <?php if($selectedQuotation && $availableItems->count() > 0): ?>
        setTimeout(() => {
            $('.quantity-input').each(function() {
                const row = $(this).closest('.item-row');
                calculateRowTotal(row);
            });
            calculateFinalTotal();
        }, 500);
    <?php endif; ?>
    
    <?php if($selectedQuotation && $availableItems->count() > 0): ?>
        setTimeout(() => {
            if (parseFloat($('#grandTotal').text()) > 0) {
                $('#summarySection').fadeIn();
            }
        }, 1000);
    <?php endif; ?>
    
    updateNotesCount();
});
</script>

<style>
.item-row.opacity-50 { opacity: 0.6; }
.item-row:hover { background-color: #f0f7ff !important; }
.item-total { font-size: 1rem; font-weight: bold; padding: 5px 10px; }
#grandTotal { font-size: 1.1rem; padding: 8px 15px; }
.available-qty { font-size: 1rem; font-weight: bold; }
.table td, .table th { vertical-align: middle; }
.price-input.bg-success { background-color: #d4edda !important; }
.price-input.bg-warning { background-color: #fff3cd !important; }
.price-input.bg-danger { background-color: #f8d7da !important; }
.currency-badge.bg-success { background-color: #198754 !important; }
.get-price-btn:hover { background-color: #6c757d; color: white; }
#loadSupplierPricesBtn:hover { background-color: #0dcaf0; color: white; }
#selectedCurrency { font-weight: bold; text-align: center; }
#exchangeRate:disabled { background-color: #e9ecef; cursor: not-allowed; }
#exchangeRateInfo { font-size: 0.85rem; }
.select2-container--default .select2-selection--single { height: 38px; padding: 5px; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 28px; }
.spinner-border { width: 3rem; height: 3rem; }
#additionalCostsTable th { background-color: #fff3cd !important; color: #856404; }
.cost-lyd-amount { font-size: 0.9rem; font-weight: bold; }
#finalTotalDisplay { font-size: 1.2rem; font-weight: bold; }
#discountAmountDisplay { font-weight: bold; }
#itemsTotalDisplay, #costsTotalDisplay, #subtotalDisplay, #discountTotalDisplay { font-size: 1.1rem; }
.custom-name-container { animation: fadeIn 0.3s ease-in; }
.collapsed-pointer:hover { opacity: 0.9; }
.toggle-icon { transition: transform 0.3s ease; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

/* قائمة الشروط الجاهزة المنسدلة */
.preset-dropdown .preset-item:last-child {
    border-bottom: none;
}

.preset-dropdown .preset-item:hover {
    background: #e3f2fd !important;
}

.preset-dropdown::-webkit-scrollbar {
    width: 8px;
}

.preset-dropdown::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.preset-dropdown::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

.preset-dropdown::-webkit-scrollbar-thumb:hover {
    background: #555;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/purchase_orders/create.blade.php ENDPATH**/ ?>