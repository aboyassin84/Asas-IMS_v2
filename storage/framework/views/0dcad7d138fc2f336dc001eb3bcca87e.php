

<?php $__env->startSection('title', 'إنشاء عرض سعر جديد'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <h4 class="mb-0">📄 إنشاء عرض سعر جديد (متعدد الطلبات)</h4>
        </div>
        <div class="card-body">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <form action="<?php echo e(route('quotations.store')); ?>" method="POST" id="quotationForm">
                <?php echo csrf_field(); ?>

                <!-- اختيار المخزن -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <label class="form-label fw-bold">المخزن <span class="text-danger">*</span></label>
                        <select name="warehouse_id" id="warehouseSelect" class="form-select select2" required>
                            <option value="">اختر المخزن</option>
                            <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <small class="text-muted">يجب أن تنتمي جميع طلبات الشراء المختارة لهذا المخزن</small>
                    </div>
                </div>

                <!-- اختيار طلبات الشراء -->
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">📋 اختيار طلبات الشراء</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">طلبات الشراء <span class="text-danger">*</span></label>
                                <select name="selected_requests[]" id="purchaseRequestsSelect" 
                                        class="form-select select2" multiple required>
                                    <?php $__currentLoopData = $purchaseRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $req): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($req->id); ?>"
                                                <?php echo e($selectedRequests->contains('id', $req->id) ? 'selected' : ''); ?>

                                                data-warehouse="<?php echo e($req->warehouse_id); ?>">
                                            <?php echo e($req->request_number); ?> 
                                            (<?php echo e($req->remaining_items_count); ?> صنف متبقي)
                                            <?php if($req->quoted_items_count > 0): ?>
                                                <small class="text-muted">
                                                    - لديه <?php echo e($req->quoted_items_count); ?> عرض سعر سابق
                                                </small>
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <small class="text-muted">يمكنك اختيار أكثر من طلب شراء</small>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="button" id="loadItemsBtn" class="btn btn-primary">
                                <i class="fas fa-sync-alt"></i> تحميل الأصناف من الطلبات المختارة
                            </button>
                        </div>
                    </div>
                </div>

                <!-- اختيار الموردين -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <label class="form-label fw-bold">الموردين <span class="text-danger">*</span></label>
                        <select name="suppliers[]" id="suppliersSelect" class="form-select select2" multiple required>
                            <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $supplier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($supplier->id); ?>"><?php echo e($supplier->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <small class="text-muted">يمكنك اختيار أكثر من مورد</small>
                    </div>
                </div>

                <!-- الأصناف المتبقية -->
                <div class="card border-info mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">🛒 الأصناف المتبقية من الطلبات المختارة</h5>
                    </div>
                    <div class="card-body">
                        <?php if($pendingItems->count() > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-success">
                                        <tr>
                                            <th width="5%">
                                                <input type="checkbox" id="selectAllItems" checked>
                                            </th>
                                            <th width="10%">طلب الشراء</th>
                                            <th width="40%">الصنف</th>
                                            <th width="15%">الكمية</th>
                                            <th width="10%">الوحدة</th>
                                            <th width="20%">مواصفات إضافية</th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemsTableBody">
                                        <?php $__currentLoopData = $pendingItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr class="item-row" data-item-id="<?php echo e($item->id); ?>" 
                                                data-pr-id="<?php echo e($item->purchase_request_id); ?>">
                                                <td class="text-center">
                                                    <input type="checkbox" name="selected_items[]"
                                                           value="<?php echo e($item->id); ?>" class="item-checkbox" checked>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary">
                                                        <?php echo e($item->purchase_request_number ?? 'غير معروف'); ?>

                                                    </span>
                                                </td>
                                                <td>
                                                    <strong><?php echo e($item->product->name); ?></strong>
                                                    <div class="d-flex flex-column small">
                                                        <?php if($item->quoted_quantity > 0): ?>
                                                            <span class="text-warning">
                                                                <i class="fas fa-info-circle"></i>
                                                                تم عرض سعر <?php echo e(number_format($item->quoted_quantity, 3)); ?>

                                                                من <?php echo e(number_format($item->original_quantity, 3)); ?>

                                                            </span>
                                                        <?php endif; ?>
                                                        <span class="text-muted">
                                                            الكمية الأصلية: <?php echo e(number_format($item->original_quantity, 3)); ?>

                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number"
                                                               name="quantities[]"
                                                               class="form-control quantity-input text-center"
                                                               value="<?php echo e($item->remaining_quantity); ?>"
                                                               min="0.001"
                                                               max="<?php echo e($item->remaining_quantity); ?>"
                                                               step="0.001"
                                                               data-original-qty="<?php echo e($item->remaining_quantity); ?>"
                                                               required>
                                                        <span class="input-group-text bg-light">
                                                            <?php if($item->quoted_quantity > 0): ?>
                                                                <span class="text-warning" title="تم تغطية جزئية">⚡</span>
                                                            <?php endif; ?>
                                                        </span>
                                                    </div>
                                                    <div class="mt-1 text-center">
                                                        <span class="badge bg-light text-dark border">
                                                            متبقي: <?php echo e(number_format($item->remaining_quantity, 3)); ?>

                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="text-center align-middle">
                                                    <span class="badge bg-secondary">
                                                        <?php echo e($item->product->unit ?? 'غير محدد'); ?>

                                                    </span>
                                                </td>
                                                <td>
                                                    <input type="text" name="specifications[]" class="form-control spec-input"
                                                           placeholder="مواصفات إضافية...">
                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- معلومات مختصرة -->
                            <div class="alert alert-info mt-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <i class="fas fa-list"></i>
                                        <strong>عدد الطلبات:</strong> <?php echo e($selectedRequests->count()); ?>

                                    </div>
                                    <div class="col-md-4">
                                        <i class="fas fa-boxes"></i>
                                        <strong>عدد الأصناف:</strong> <?php echo e($pendingItems->count()); ?>

                                    </div>
                                    <div class="col-md-4">
                                        <i class="fas fa-calculator"></i>
                                        <strong>إجمالي الكمية:</strong> 
                                        <?php echo e(number_format($pendingItems->sum('remaining_quantity'), 3)); ?>

                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info text-center py-5">
                                <i class="fas fa-box-open fa-3x mb-3"></i>
                                <h5>لا توجد أصناف متبقية</h5>
                                <p>إما أنك لم تختر أي طلبات شراء، أو أن جميع الأصناف تم تغطيتها بعروض أسعار سابقة.</p>
                                <button type="button" id="reloadBtn" class="btn btn-primary mt-3">
                                    <i class="fas fa-redo"></i> إعادة تحميل
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ملاحظات عرض السعر -->
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <span>📝 ملاحظات عرض السعر</span>
                        <button type="button" class="btn btn-sm btn-light" id="addNoteRow">➕ إضافة سطر</button>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered" id="notesTable">
                            <thead class="table-success">
                                <tr>
                                    <th width="85%">الملاحظة</th>
                                    <th width="15%">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody id="notesTableBody">
                                <tr>
                                    <td><input type="text" name="notes[]" class="form-control" placeholder="أدخل ملاحظة..."></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-danger remove-note" disabled>🗑️</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- أزرار الحفظ -->
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg px-5">
                        <i class="fas fa-save"></i> حفظ عرض السعر
                    </button>
                    <a href="<?php echo e(route('quotations.index')); ?>" class="btn btn-secondary btn-lg px-5">
                        <i class="fas fa-times"></i> إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script>
$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        width: '100%',
        dir: 'rtl',
        placeholder: 'اختر...',
        language: {
            noResults: function() {
                return "لم يتم العثور على نتائج";
            }
        }
    });

    // عند تغيير طلبات الشراء → تحديث المخزن
    $('#purchaseRequestsSelect').on('change', function() {
        const selectedOptions = $(this).find('option:selected');
        if (selectedOptions.length > 0) {
            const firstWarehouseId = $(selectedOptions[0]).data('warehouse');
            $('#warehouseSelect').val(firstWarehouseId).trigger('change');
        }
    });

    // زر تحميل الأصناف
    $('#loadItemsBtn').on('click', function() {
        const selectedRequests = $('#purchaseRequestsSelect').val();
        const warehouseId = $('#warehouseSelect').val();
        
        if (!selectedRequests || selectedRequests.length === 0) {
            alert('يرجى اختيار طلب شراء واحد على الأقل');
            return;
        }
        
        if (!warehouseId) {
            alert('يرجى اختيار المخزن أولاً');
            return;
        }
        
        // التحقق من أن جميع الطلبات تنتمي لنفس المخزن
        let allSameWarehouse = true;
        let firstWarehouse = null;
        
        $('#purchaseRequestsSelect option:selected').each(function() {
            const whId = $(this).data('warehouse');
            if (!firstWarehouse) {
                firstWarehouse = whId;
            } else if (whId != firstWarehouse) {
                allSameWarehouse = false;
                return false;
            }
        });
        
        if (!allSameWarehouse) {
            alert('جميع طلبات الشراء المختارة يجب أن تنتمي لنفس المخزن');
            $('#warehouseSelect').val('').trigger('change');
            return;
        }
        
        // توجيه المستخدم للصفحة مع الطلبات المختارة
        window.location.href = '<?php echo e(route("quotations.create")); ?>?selected_requests=' + selectedRequests.join(',');
    });

    // زر إعادة التحميل
    $('#reloadBtn').on('click', function() {
        window.location.reload();
    });

    // اختيار/إلغاء اختيار جميع الأصناف
    $('#selectAllItems').on('change', function() {
        $('.item-checkbox').prop('checked', this.checked).trigger('change');
    });

    // تأثير إلغاء اختيار الصنف
    $(document).on('change', '.item-checkbox', function() {
        const row = $(this).closest('.item-row');
        if ($(this).is(':checked')) {
            row.removeClass('unchecked-row');
            row.find('.quantity-input, .spec-input').prop('disabled', false);
        } else {
            row.addClass('unchecked-row');
            row.find('.quantity-input, .spec-input').prop('disabled', true);
        }
    });

    // إضافة سطر ملاحظة جديد
    $('#addNoteRow').on('click', function() {
        $('#notesTableBody').append(`
            <tr>
                <td><input type="text" name="notes[]" class="form-control" placeholder="أدخل ملاحظة..."></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-note">🗑️</button></td>
            </tr>
        `);
        if ($('#notesTableBody tr').length > 1) {
            $('.remove-note').prop('disabled', false);
        }
    });

    // حذف سطر ملاحظة
    $(document).on('click', '.remove-note', function() {
        $(this).closest('tr').remove();
        if ($('#notesTableBody tr').length === 1) {
            $('.remove-note').prop('disabled', true);
        }
    });

    // التحقق النهائي قبل الحفظ
    $('#quotationForm').on('submit', function(e) {
        const selectedItems = $('.item-checkbox:checked').length;
        const selectedRequests = $('#purchaseRequestsSelect').val();
        const suppliers = $('#suppliersSelect').val();
        const warehouseId = $('#warehouseSelect').val();

        if (!warehouseId) {
            e.preventDefault();
            alert('يرجى اختيار المخزن!');
            return false;
        }

        if (!selectedRequests || selectedRequests.length === 0) {
            e.preventDefault();
            alert('يرجى اختيار طلب شراء واحد على الأقل!');
            return false;
        }

        if (!suppliers || suppliers.length === 0) {
            e.preventDefault();
            alert('يجب اختيار مورد واحد على الأقل!');
            return false;
        }

        if (selectedItems === 0) {
            e.preventDefault();
            alert('يجب اختيار صنف واحد على الأقل!');
            return false;
        }

        // التحقق من صحة الكميات
        let quantityError = false;
        $('.quantity-input:enabled').each(function() {
            const qty = parseFloat($(this).val()) || 0;
            const max = parseFloat($(this).attr('max'));
            
            if (qty <= 0) {
                alert('الكمية يجب أن تكون أكبر من صفر!');
                quantityError = true;
                return false;
            }
            
            if (qty > max + 0.001) {
                alert(`الكمية (${qty}) تتجاوز الكمية المتبقية (${max})`);
                quantityError = true;
                return false;
            }
        });
        
        if (quantityError) {
            e.preventDefault();
            return false;
        }

        // تأكيد الحفظ
        const isMulti = selectedRequests.length > 1;
        const confirmMessage = isMulti 
            ? `هل أنت متأكد من حفظ عرض السعر لـ ${selectedRequests.length} طلبات شراء؟`
            : 'هل أنت متأكد من حفظ عرض السعر؟';
            
        if (!confirm(confirmMessage)) {
            e.preventDefault();
            return false;
        }
    });

    // تشغيل الأحداث الأولية
    $('.item-checkbox').trigger('change');
    
    // إذا كان هناك طلبات مختارة، حدد المخزن تلقائياً
    <?php if($selectedRequests->isNotEmpty()): ?>
        $('#warehouseSelect').val('<?php echo e($selectedRequests->first()->warehouse_id); ?>').trigger('change');
    <?php endif; ?>
});
</script>

<style>
.unchecked-row {
    background-color: #f8f9fa !important;
    opacity: 0.6;
}

.unchecked-row td {
    color: #6c757d !important;
}

.select2-container--default .select2-selection--multiple {
    min-height: 38px;
}

.badge {
    font-size: 0.8em;
    font-weight: 500;
}

.quantity-input {
    max-width: 120px;
    margin: 0 auto;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.card-header {
    font-weight: 600;
}

.alert {
    border-radius: 0.5rem;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/quotations/create.blade.php ENDPATH**/ ?>