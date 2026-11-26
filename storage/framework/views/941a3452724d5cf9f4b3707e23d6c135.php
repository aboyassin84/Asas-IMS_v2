

<?php $__env->startSection('title', 'إدارة استرجاع العهد'); ?>

<?php $__env->startSection('content'); ?>
    <style>
        /* ✅ تنسيق الفلتر */
        .filter-card {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #e9ecef;
        }

        .filter-card .form-label {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .filter-card .form-control,
        .filter-card .select2-container {
            font-size: 13px;
        }

        .filter-card .btn {
            font-size: 13px;
            padding: 6px 12px;
        }

        /* ✅ تنسيق بطاقات الإحصائيات */
        .stats-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            cursor: default;
        }

        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .stats-card .stats-number {
            font-size: 22px;
            font-weight: 700;
            line-height: 1.2;
        }

        .stats-card .stats-label {
            font-size: 12px;
            opacity: 0.9;
            font-weight: 500;
        }

        .stats-card .stats-icon {
            font-size: 18px;
            opacity: 0.8;
            margin-left: 4px;
        }

        .stats-card.bg-primary {
            background: linear-gradient(135deg, #4e73df, #224abe) !important;
        }

        .stats-card.bg-success {
            background: linear-gradient(135deg, #1cc88a, #13855c) !important;
        }

        .stats-card.bg-info {
            background: linear-gradient(135deg, #36b9cc, #258391) !important;
        }

        .stats-card.bg-warning {
            background: linear-gradient(135deg, #f6c23e, #dda20a) !important;
        }

        .stats-card.bg-danger {
            background: linear-gradient(135deg, #e74a3b, #be2617) !important;
        }

        .stats-card.bg-secondary {
            background: linear-gradient(135deg, #858796, #5a5c69) !important;
        }

        .stats-card.bg-purple {
            background: linear-gradient(135deg, #6f42c1, #4a1a8a) !important;
        }

        /* ✅ تنسيق المودال */
        .modal-lg {
            max-width: 900px !important;
        }

        /* ✅ إصلاح مشكلة Select2 في المودال */
        .select2-container--default .select2-selection--single {
            height: 38px !important;
            padding: 5px 0 !important;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
        }
        
        /* ✅ التأكد من ظهور القائمة فوق المودال */
        .select2-dropdown {
            z-index: 1051 !important;
        }
        
        .select2-container--open {
            z-index: 1051 !important;
        }

        /* ✅ تنسيق حقول التاريخ في الفلتر */
        .date-range-input {
            font-size: 13px !important;
            padding: 6px 10px !important;
        }
    </style>

    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-body" id="container">
                        <div class="alert text-white text-center fw-bold bg-dark mb-0 d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">📋 إدارة استرجاع العهد</h4>
                            <a href="<?php echo e(route('custodies.index')); ?>" class="btn btn-secondary btn-sm">إدارة العهد</a>
                        </div>

                        <!-- ✅ فلتر المشروع والفترة (من - إلى) -->
                        <div class="row mb-3 mt-3 no-print">
                            <div class="col-md-12">
                                <div class="filter-card">
                                    <form method="GET" action="<?php echo e(route('custody_returns.index')); ?>"
                                        class="row g-3 align-items-end">
                                        <div class="col-md-3">
                                            <label class="form-label">🏢 المشروع</label>
                                            <select name="warehouse_id" class="form-control select2" style="width: 100%;">
                                                <option value="">جميع المشاريع</option>
                                                <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($warehouse->id); ?>"
                                                        <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                                        <?php echo e($warehouse->name); ?>

                                                    </option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">📅 من تاريخ</label>
                                            <input type="date" name="from_date" class="form-control date-range-input"
                                                value="<?php echo e(request('from_date', $fromDate ?? now()->subMonth()->startOfMonth()->format('Y-m-d'))); ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">📅 إلى تاريخ</label>
                                            <input type="date" name="to_date" class="form-control date-range-input"
                                                value="<?php echo e(request('to_date', $toDate ?? now()->format('Y-m-d'))); ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary flex-grow-1">
                                                    <i class="fas fa-search"></i> بحث
                                                </button>
                                                <a href="<?php echo e(route('custody_returns.index')); ?>" class="btn btn-secondary">
                                                    <i class="fas fa-undo"></i>
                                                </a>
                                                <span class="badge bg-info text-dark fs-6 p-2 d-flex align-items-center">
                                                    <i class="fas fa-file-alt me-1"></i> <?php echo e($returns->count()); ?>

                                                </span>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- ✅ الإحصائيات -->
                        <div class="row mb-3 no-print">
                            <div class="col-md-12">
                                <div class="row g-2">
                                    <div class="col-md-2">
                                        <div class="card stats-card bg-primary text-white p-2 text-center h-100">
                                            <div class="card-body p-1">
                                                <div class="stats-number"><?php echo e($stats['total_returns'] ?? 0); ?></div>
                                                <div class="stats-label"><i class="fas fa-undo-alt stats-icon"></i> عدد
                                                    الاسترجاعات</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card stats-card bg-success text-white p-2 text-center h-100">
                                            <div class="card-body p-1">
                                                <div class="stats-number"><?php echo e($stats['total_items'] ?? 0); ?></div>
                                                <div class="stats-label"><i class="fas fa-boxes stats-icon"></i> عدد
                                                    الأصناف</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card stats-card bg-info text-white p-2 text-center h-100">
                                            <div class="card-body p-1">
                                                <div class="stats-number"><?php echo e(number_format($stats['total_quantity'] ?? 0, 0)); ?>

                                                </div>
                                                <div class="stats-label"><i class="fas fa-cubes stats-icon"></i> إجمالي
                                                    الكميات</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card stats-card bg-warning text-dark p-2 text-center h-100">
                                            <div class="card-body p-1">
                                                <div class="stats-number">
                                                    <?php echo e(number_format($stats['total_value'] ?? 0, 0)); ?></div>
                                                <div class="stats-label"><i class="fas fa-money-bill-wave stats-icon"></i>
                                                    القيمة الإجمالية</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card stats-card bg-danger text-white p-2 text-center h-100">
                                            <div class="card-body p-1">
                                                <div class="stats-number"><?php echo e($stats['total_holders'] ?? 0); ?></div>
                                                <div class="stats-label"><i class="fas fa-users stats-icon"></i> عدد
                                                    المستفيدين</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card stats-card bg-secondary text-white p-2 text-center h-100">
                                            <div class="card-body p-1">
                                                <div class="stats-number">
                                                    <?php echo e($returns->where('return_date', '>=', now()->startOfMonth())->count()); ?>

                                                </div>
                                                <div class="stats-label"><i class="fas fa-calendar-day stats-icon"></i>
                                                    هذا الشهر</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mb-3">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                                <button class="btn btn-primary" data-bs-toggle="modal"
                                    data-bs-target="#createCustodyReturnModal">إضافة استرجاع عهدة</button>
                            <?php endif; ?>
                        </div>

                        <table class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-primary">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">الموظف/المقاول</th>
                                    <th class="text-center">المخزن</th>
                                    <th class="text-center">رقم العملية</th>
                                    <th class="text-center">تاريخ الاسترجاع</th>
                                    <th class="text-center">إجمالي التكلفة</th>
                                    <th class="text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $returns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $return): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr>
                                        <td><?php echo e($loop->iteration); ?></td>
                                        <td><?php echo e($return->custodyHolder->name ?? 'غير معروف'); ?></td>
                                        <td><?php echo e($return->warehouse->name ?? 'غير معروف'); ?></td>
                                        <td><?php echo e($return->return_number ?? 'غير معروف'); ?></td>
                                        <td><?php echo e($return->return_date); ?></td>
                                        <td><?php echo e(number_format($return->total_cost, 2)); ?></td>
                                        <td>
                                            <a href="<?php echo e(route('custody_returns.show', $return->id)); ?>"
                                                style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                class="btn btn-info btn-xs">عرض</a>
                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('تعديل')): ?>
                                                <a href="<?php echo e(route('custody_returns.edit', $return->id)); ?>"
                                                    style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                    class="btn btn-warning btn-xs">تعديل</a>
                                            <?php endif; ?>
                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('حذف')): ?>
                                                <form action="<?php echo e(route('custody_returns.destroy', $return->id)); ?>"
                                                    method="POST" style="display:inline;">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('DELETE'); ?>
                                                    <button type="submit" class="btn btn-danger btn-xs"
                                                        style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                        onclick="return confirm('هل أنت متأكد؟')">حذف</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                            لا توجد استرجاعات مسجلة في هذه الفترة
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <!-- مودال إنشاء استرجاع العهد -->
                        <div class="modal fade" id="createCustodyReturnModal" tabindex="-1"
                            aria-labelledby="createCustodyReturnModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <form class="modal-content" id="createCustodyReturnForm"
                                    action="<?php echo e(route('custody_returns.store')); ?>" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <div class="modal-header py-2">
                                        <h5 class="modal-title" id="createCustodyReturnModalLabel">إضافة استرجاع عهدة</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="إغلاق"></button>
                                    </div>
                                    <div class="modal-body py-2">
                                        <!-- المخزن والموظف/المقاول -->
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">المخزن</label>
                                                <select name="warehouse_id" id="warehouse_id" class="form-control select2-modal"
                                                    required>
                                                    <option value="">اختر المخزن</option>
                                                    <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?>

                                                        </option>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label mb-0 me-2">الموظف/المقاول</label>
                                                <select name="custody_holder_id" id="custody_holder_id"
                                                    class="form-control select2-modal" required>
                                                    <option value="">اختر الموظف/المقاول</option>
                                                    <?php $__currentLoopData = $custodyHolders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $holder): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <option value="<?php echo e($holder->id); ?>"><?php echo e($holder->name); ?>

                                                            (<?php echo e($holder->type === 'employee' ? 'موظف' : 'مقاول'); ?>)
                                                        </option>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                            </div>
                                        </div>
                                        <!-- التاريخ والملاحظات -->
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">تاريخ الاسترجاع</label>
                                                <input type="date" name="return_date" class="form-control"
                                                    value="<?php echo e(now()->format('Y-m-d')); ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">ملاحظات</label>
                                                <textarea name="notes" class="form-control" rows="1"></textarea>
                                            </div>
                                        </div>
                                        <!-- جدول الأصناف المسترجعة -->
                                        <div class="mb-3">
                                            <label class="form-label">الأصناف المسترجعة</label>
                                            <table class="table table-bordered text-center" id="items-table"
                                                style="background-color: #f0f8ff;">
                                                <thead class="table-info">
                                                    <tr>
                                                        <th style="width: 30%;">المنتج</th>
                                                        <th style="width: 20%;">الكمية المتبقية</th>
                                                        <th style="width: 15%;">الكمية المسترجعة</th>
                                                        <th style="width: 25%;">الوحدة المستفيدة</th>
                                                        <th style="width: 10%;">إجراء</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- سيتم ملؤها ديناميكيًا -->
                                                </tbody>
                                            </table>
                                            <button type="button" class="btn btn-success btn-sm mt-2 add-item">إضافة
                                                صنف</button>
                                        </div>
                                    </div>
                                    <div class="modal-footer py-2">
                                        <button type="button" class="btn btn-secondary"
                                            data-bs-dismiss="modal">إغلاق</button>
                                        <button type="submit" class="btn btn-primary">حفظ</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <script>
        $(document).ready(function() {
            // ✅ دالة تهيئة Select2 مع تحديد dropdownParent بشكل صحيح
            function initializeSelect2(element, modalId = null) {
                var options = {
                    placeholder: 'اختر',
                    allowClear: true,
                    width: '100%',
                    language: {
                        noResults: function() {
                            return "لا توجد نتائج";
                        },
                        searching: function() {
                            return "جارٍ البحث...";
                        }
                    }
                };

                // ✅ تحديد dropdownParent إذا كان العنصر داخل مودال
                if (modalId) {
                    options.dropdownParent = $(modalId);
                }

                element.select2(options);
            }

            // ✅ تهيئة Select2 للفلتر (خارج المودال)
            $('.filter-card .select2').each(function() {
                initializeSelect2($(this));
            });

            // ✅ تهيئة Select2 داخل المودال عند فتحه
            $('#createCustodyReturnModal').on('shown.bs.modal', function() {
                // تهيئة Select2 للعناصر داخل المودال
                $(this).find('.select2-modal').each(function() {
                    var $this = $(this);
                    // التحقق إذا كان Select2 مهيأ مسبقاً
                    if ($this.hasClass('select2-hidden-accessible')) {
                        $this.select2('destroy');
                    }
                    initializeSelect2($this, '#createCustodyReturnModal');
                });
            });

            // ✅ إعادة تهيئة Select2 عند إغلاق المودال (لتنظيف)
            $('#createCustodyReturnModal').on('hidden.bs.modal', function() {
                $(this).find('.select2-modal').each(function() {
                    var $this = $(this);
                    if ($this.hasClass('select2-hidden-accessible')) {
                        $this.select2('destroy');
                    }
                });
            });

            let remainingItems = [];
            let itemIndex = 0;

            // تحميل الأصناف المتبقية
            $('#warehouse_id, #custody_holder_id').on('change', function() {
                let warehouseId = $('#warehouse_id').val();
                let custodyHolderId = $('#custody_holder_id').val();

                if (warehouseId && custodyHolderId) {
                    loadRemainingItems(warehouseId, custodyHolderId);
                } else {
                    remainingItems = [];
                    $('#items-table tbody').empty();
                    $('.add-item').prop('disabled', true);
                }
            });

            function loadRemainingItems(warehouseId, custodyHolderId) {
                $.ajax({
                    url: '<?php echo e(route('custody_returns.get_remaining_items')); ?>',
                    method: 'GET',
                    data: {
                        warehouse_id: warehouseId,
                        custody_holder_id: custodyHolderId
                    },
                    success: function(data) {
                        remainingItems = Array.isArray(data) ? data : [];
                        $('.add-item').prop('disabled', remainingItems.length === 0);
                        updateSelectOptions();
                    },
                    error: function(xhr) {
                        console.error('Error loading remaining items:', xhr.responseJSON);
                        alert('حدث خطأ أثناء تحميل الأصناف المتبقية');
                        $('.add-item').prop('disabled', true);
                    }
                });
            }

            // تحميل الوحدات
            function loadUnitsForSelect(selectElement, warehouseId) {
                $.ajax({
                    url: '<?php echo e(url('custodies/get-units')); ?>/' + warehouseId,
                    method: 'GET',
                    success: function(data) {
                        selectElement.empty().append('<option value="">اختر الوحدة</option>');
                        data.forEach(function(unit) {
                            selectElement.append(
                                `<option value="${unit.id}">${unit.unit_name}</option>`
                            );
                        });
                        // ✅ إعادة تهيئة Select2 للعنصر الجديد مع تحديد المودال
                        if (selectElement.hasClass('select2-hidden-accessible')) {
                            selectElement.select2('destroy');
                        }
                        initializeSelect2(selectElement, '#createCustodyReturnModal');
                    },
                    error: function(xhr) {
                        console.error('Error loading units:', xhr);
                    }
                });
            }

            // إضافة صنف جديد
            $('#createCustodyReturnForm').on('click', '.add-item', function(e) {
                e.preventDefault();
                if (remainingItems.length === 0) {
                    alert('لا توجد أصناف متبقية للإضافة.');
                    return;
                }

                let usedProductIds = getUsedProductIds();
                let availableItems = remainingItems.filter(item => !usedProductIds.includes(item.id));

                if (availableItems.length === 0) {
                    alert('تم إضافة جميع الأصناف المتبقية بالفعل.');
                    return;
                }

                let warehouseId = $('#warehouse_id').val();

                const newRow = `
                        <tr>
                            <td>
                                <select name="items[${itemIndex}][product_id]" class="form-control select2-modal product-select" required>
                                    <option value="">اختر المنتج</option>
                                    ${availableItems.map(item => `<option value="${item.id}" data-max="${item.remaining_quantity}">${item.name} (متبقي: ${item.remaining_quantity})</option>`).join('')}
                                </select>
                            </td>
                            <td class="remaining-quantity"></td>
                            <td>
                                <input type="number" name="items[${itemIndex}][quantity]" class="form-control quantity-input" min="0.001" step="0.001" value="1" required>
                                <div class="invalid-feedback"></div>
                            </td>
                            <td>
                                <select name="items[${itemIndex}][project_unit_id]" class="form-control select2-modal unit-select" required>
                                    <option value="">اختر الوحدة</option>
                                </select>
                            </td>
                            <td><button type="button" class="btn btn-danger btn-sm remove-item">إزالة</button></td>
                        </tr>
                    `;
                $('#items-table tbody').append(newRow);

                setTimeout(() => {
                    let newSelect = $('#items-table tbody').find('.product-select').last();
                    let newUnitSelect = $('#items-table tbody').find('.unit-select').last();

                    // ✅ تهيئة Select2 للعناصر الجديدة مع تحديد المودال
                    initializeSelect2(newSelect, '#createCustodyReturnModal');
                    
                    if (warehouseId) {
                        loadUnitsForSelect(newUnitSelect, warehouseId);
                    } else {
                        initializeSelect2(newUnitSelect, '#createCustodyReturnModal');
                    }

                    newSelect.on('change', updateRemainingQuantity);
                }, 0);
                itemIndex++;
            });

            // إزالة صنف
            $('#items-table').on('click', '.remove-item', function(e) {
                e.preventDefault();
                $(this).closest('tr').remove();
                reindexRows();
                updateSelectOptions();
            });

            function updateRemainingQuantity() {
                let select = $(this);
                let productId = select.val();
                let row = select.closest('tr');
                let quantityInput = row.find('.quantity-input');
                let remainingQuantityCell = row.find('.remaining-quantity');
                let product = remainingItems.find(p => p.id == productId);

                if (product) {
                    remainingQuantityCell.text(product.remaining_quantity);
                    quantityInput.attr('max', product.remaining_quantity);
                    quantityInput.val(1);
                } else {
                    remainingQuantityCell.text('');
                    quantityInput.removeAttr('max');
                    quantityInput.val('');
                }
                updateSelectOptions();
            }

            function reindexRows() {
                let rows = $('#items-table tbody tr');
                itemIndex = 0;
                rows.each(function() {
                    let row = $(this);
                    row.find('.product-select').attr('name', `items[${itemIndex}][product_id]`);
                    row.find('.quantity-input').attr('name', `items[${itemIndex}][quantity]`);
                    row.find('.unit-select').attr('name', `items[${itemIndex}][project_unit_id]`);
                    itemIndex++;
                });
            }

            function getUsedProductIds() {
                let usedProductIds = [];
                $('#items-table tbody tr').each(function() {
                    let productId = $(this).find('.product-select').val();
                    if (productId) {
                        usedProductIds.push(parseInt(productId));
                    }
                });
                return usedProductIds;
            }

            function updateSelectOptions() {
                let usedProductIds = getUsedProductIds();
                $('#items-table tbody tr').each(function() {
                    let row = $(this);
                    let select = row.find('.product-select');
                    let currentValue = select.val();

                    let options = `<option value="">اختر المنتج</option>`;
                    let availableItems = remainingItems.filter(item => !usedProductIds.includes(item.id) ||
                        item.id == currentValue);
                    options += availableItems.map(item =>
                        `<option value="${item.id}" data-max="${item.remaining_quantity}">${item.name} (متبقي: ${item.remaining_quantity})</option>`
                    ).join('');

                    select.html(options);
                    select.val(currentValue);
                    select.trigger('change.select2');
                });
            }

            // التحقق قبل الإرسال
            $('#createCustodyReturnForm').on('submit', function(e) {
                let isValid = true;
                let rows = $('#items-table tbody tr');
                let usedProductIds = [];

                rows.each(function() {
                    let row = $(this);
                    let productSelect = row.find('.product-select');
                    let quantityInput = row.find('.quantity-input');
                    let unitSelect = row.find('.unit-select');

                    if (!productSelect.val() || !quantityInput.val() || !unitSelect.val()) {
                        row.remove();
                    }
                });

                reindexRows();

                rows = $('#items-table tbody tr');
                if (rows.length === 0) {
                    isValid = false;
                    alert('يجب إضافة صنف واحد على الأقل.');
                } else {
                    rows.each(function() {
                        let row = $(this);
                        let productSelect = row.find('.product-select');
                        let quantityInput = row.find('.quantity-input');
                        let unitSelect = row.find('.unit-select');
                        let productId = productSelect.val();
                        let quantity = parseFloat(quantityInput.val()) || 0;
                        let unitId = unitSelect.val();
                        let product = remainingItems.find(p => p.id == productId);

                        if (!productId) {
                            isValid = false;
                            productSelect.addClass('is-invalid');
                        } else if (usedProductIds.includes(productId)) {
                            isValid = false;
                            productSelect.addClass('is-invalid');
                            productSelect.next('.invalid-feedback').remove();
                            productSelect.after(
                                '<div class="invalid-feedback">هذا المنتج تم اختياره بالفعل.</div>'
                            );
                        } else if (product && quantity > product.remaining_quantity) {
                            isValid = false;
                            quantityInput.addClass('is-invalid');
                            quantityInput.next('.invalid-feedback').text(
                                `الكمية المسترجعة أكبر من الكمية المتبقية (${product.remaining_quantity} وحدة)`
                            );
                        } else {
                            usedProductIds.push(productId);
                            productSelect.removeClass('is-invalid');
                            quantityInput.removeClass('is-invalid');
                            productSelect.next('.invalid-feedback').remove();
                            quantityInput.next('.invalid-feedback').remove();
                        }

                        if (!unitId) {
                            isValid = false;
                            unitSelect.addClass('is-invalid');
                        } else {
                            unitSelect.removeClass('is-invalid');
                        }
                    });
                }

                if (!isValid) {
                    e.preventDefault();
                    alert('يرجى تصحيح الأخطاء في النموذج.');
                }
            });
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custody_returns/index.blade.php ENDPATH**/ ?>