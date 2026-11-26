

<?php $__env->startSection('title', 'إنشاء تحويل بين وحدات'); ?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .target-units-container {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
        margin-top: 20px;
    }
    
    .target-unit-row {
        background: white;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        border: 1px solid #e9ecef;
        position: relative;
    }
    
    .remove-unit-btn {
        position: absolute;
        left: 15px;
        top: 15px;
        color: #dc3545;
        background: none;
        border: none;
        cursor: pointer;
        z-index: 10;
    }
    
    .total-summary {
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        border: 2px solid #2196f3;
        border-radius: 10px;
        padding: 15px;
        margin-top: 20px;
    }
    
    .quantity-input {
        height: 50px;
        font-size: 18px;
        text-align: center;
        font-weight: bold;
    }
    
    .select2-container {
        width: 100% !important;
    }
    
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid #ced4da;
        border-radius: 8px;
        padding: 8px;
        min-height: 45px;
    }
    
    .available-qty-box {
        background: #f8fff9;
        border: 1px solid #c3e6cb;
        border-radius: 8px;
        padding: 10px;
        margin-top: 5px;
    }
    
    .alert-border {
        border: 2px solid #dc3545 !important;
    }
</style>

<?php $__env->startSection('content'); ?>
<div class="container-fluid py-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-exchange-alt me-2"></i> إنشاء تحويل إلى عدة وحدات</h4>
                    <p class="mb-0 opacity-75">يمكنك التحويل من وحدة واحدة إلى عدة وحدات مع تحديد كمية لكل وحدة</p>
                </div>
                <div>
                    <a href="<?php echo e(route('project-unit-transfers.index')); ?>" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-right me-1"></i> رجوع للقائمة
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card-body">
            <form action="<?php echo e(route('project-unit-transfers.store')); ?>" method="POST" id="transferForm">
                <?php echo csrf_field(); ?>
                
                <div class="row g-3">
                    <!-- الصنف -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold">الصنف <span class="text-danger">*</span></label>
                        <select name="product_id" id="product_id" class="form-control select2" required>
                            <option value="">-- اختر الصنف --</option>
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($p->id); ?>" data-unit="<?php echo e($p->unit ?? 'وحدة'); ?>">
                                    <?php echo e($p->name); ?> (<?php echo e($p->barcodes[0] ?? 'بدون كود'); ?>)
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    
                    <!-- المخزن -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold">المخزن <span class="text-danger">*</span></label>
                        <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                            <option value="">-- اختر المخزن --</option>
                            <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($w->id); ?>"><?php echo e($w->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    
                    <!-- الوحدة المصدر -->
                    <div class="col-md-12">
                        <label class="form-label fw-bold">الوحدة المصدر <span class="text-danger">*</span></label>
                        <select name="from_project_unit_id" id="from_project_unit_id" 
                                class="form-control select2" required disabled>
                            <option value="">اختر المخزن أولاً</option>
                        </select>
                        <div id="from-available-box" class="available-qty-box" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-boxes text-success me-2"></i>
                                    <span class="fw-bold">الرصيد المتاح:</span>
                                </div>
                                <div>
                                    <span id="from-available-qty" class="fw-bold fs-5 text-success">0.000</span>
                                    <span id="from-unit-text" class="text-muted ms-2"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- الوحدات الهدف -->
                <div class="target-units-container mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0 text-primary">
                            <i class="fas fa-list me-2"></i> الوحدات الهدف
                        </h5>
                        <button type="button" class="btn btn-success btn-sm" id="add-unit-btn">
                            <i class="fas fa-plus me-1"></i> إضافة وحدة
                        </button>
                    </div>
                    
                    <!-- حاوية لحقول الـ hidden -->
                    <div id="hidden-fields-container"></div>
                    
                    <div id="target-units-list">
                        <!-- سيتم إضافتها ديناميكياً -->
                    </div>
                    
                    <div class="text-center mt-3" id="no-units-message" style="display: none;">
                        <i class="fas fa-info-circle text-muted fa-2x mb-2"></i>
                        <p class="text-muted">لم تتم إضافة أي وحدة هدف بعد</p>
                    </div>
                </div>
                
                <!-- الملخص -->
                <div class="total-summary mt-4">
                    <div class="row">
                        <div class="col-md-6 text-center">
                            <h6 class="text-primary mb-2">
                                <i class="fas fa-balance-scale me-2"></i> الكمية الإجمالية المحولة
                            </h6>
                            <h2 id="total-quantity" class="text-primary">0.000</h2>
                            <small class="text-muted" id="total-unit-text">وحدة</small>
                        </div>
                        <div class="col-md-6 text-center">
                            <h6 class="text-info mb-2">
                                <i class="fas fa-layer-group me-2"></i> عدد الوحدات الهدف
                            </h6>
                            <h2 id="total-units" class="text-info">0</h2>
                            <small class="text-muted">وحدة</small>
                        </div>
                    </div>
                </div>
                
                <!-- الملاحظات والحفظ -->
                <div class="mt-4 pt-4 border-top">
                    <div class="mb-4">
                        <label class="form-label fw-bold">
                            <i class="fas fa-sticky-note me-2"></i> ملاحظات التحويل
                        </label>
                        <textarea name="notes" class="form-control" rows="3" 
                                  placeholder="سبب التحويل أو أي ملاحظات..."></textarea>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-lg px-5" id="submit-btn" disabled>
                            <i class="fas fa-save me-2"></i> حفظ التحويل
                        </button>
                        <a href="<?php echo e(route('project-unit-transfers.index')); ?>" class="btn btn-outline-secondary btn-lg px-5">
                            <i class="fas fa-times me-2"></i> إلغاء
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر...',
        allowClear: true
    });

    let unitCounter = 0;
    let availableUnits = [];
    let fromAvailable = 0;
    let selectedUnit = 'وحدة';
    
    // عند اختيار الصنف - حفظ اسم الوحدة
    $('#product_id').on('change', function() {
        let selectedOption = $(this).find('option:selected');
        selectedUnit = selectedOption.data('unit') || 'وحدة';
        $('#total-unit-text').text(selectedUnit);
        
        // تحديث الرصيد إذا كانت الوحدة المختارة
        let productId = $(this).val();
        let unitId = $('#from_project_unit_id').val();
        
        if (productId && unitId) {
            getAvailableQuantity(productId, unitId, 'from');
        }
    });
    
    // جلب الوحدات عند اختيار المخزن
    $('#warehouse_id').on('change', function() {
        let warehouseId = $(this).val();
        
        if (!warehouseId) {
            $('#from_project_unit_id').html('<option value="">اختر المخزن أولاً</option>')
                .prop('disabled', true)
                .trigger('change.select2');
            $('#from-available-box').hide();
            return;
        }
        
        // عرض تحميل
        $('#from_project_unit_id').html('<option value="">جاري تحميل الوحدات...</option>')
            .prop('disabled', true)
            .trigger('change.select2');
        
        $.ajax({
            url: '<?php echo e(url("project-dispatches/warehouse-units")); ?>/' + warehouseId,
            method: 'GET',
            success: function(units) {
                availableUnits = units;
                
                let options = '<option value="">اختر الوحدة المصدر</option>';
                units.forEach(unit => {
                    options += `<option value="${unit.id}">${unit.unit_name}</option>`;
                });
                
                $('#from_project_unit_id').html(options)
                    .prop('disabled', false)
                    .trigger('change.select2');
                
                // تحديث قوائم الوحدات الهدف
                updateTargetUnitsDropdowns();
            },
            error: function() {
                $('#from_project_unit_id').html('<option value="">خطأ في التحميل</option>')
                    .trigger('change.select2');
            }
        });
    });
    
    // تحديث الرصيد عند اختيار الوحدة المصدر
    $('#from_project_unit_id').on('change', function() {
        let productId = $('#product_id').val();
        let unitId = $(this).val();
        
        if (productId && unitId) {
            getAvailableQuantity(productId, unitId, 'from');
        } else {
            $('#from-available-box').hide();
        }
        
        validateForm();
    });
    
    // دالة لجلب الرصيد المتاح
    function getAvailableQuantity(productId, unitId, type) {
        $.ajax({
            url: '<?php echo e(route("project-unit-transfers.available-quantity")); ?>',
            method: 'GET',
            data: { 
                product_id: productId, 
                project_unit_id: unitId 
            },
            beforeSend: function() {
                if (type === 'from') {
                    $('#from-available-qty').text('جاري التحميل...');
                    $('#from-available-box').show();
                }
            },
            success: function(response) {
                if (response.success) {
                    if (type === 'from') {
                        fromAvailable = response.available;
                        $('#from-available-qty').text(response.formatted);
                        $('#from-unit-text').text(response.unit);
                        $('#from-available-box').show();
                    }
                    validateForm();
                }
            },
            error: function() {
                if (type === 'from') {
                    $('#from-available-box').hide();
                }
            }
        });
    }
    
    // إضافة وحدة هدف جديدة
    $('#add-unit-btn').click(function() {
        unitCounter++;
        
        // إضافة حقول hidden
        $('#hidden-fields-container').append(`
            <input type="hidden" name="to_units[${unitCounter}][unit_id]" id="hidden_unit_${unitCounter}" value="">
            <input type="hidden" name="to_units[${unitCounter}][quantity]" id="hidden_qty_${unitCounter}" value="">
        `);
        
        // إضافة واجهة المستخدم
        let html = `
        <div class="target-unit-row" id="unit-row-${unitCounter}" data-id="${unitCounter}">
            <button type="button" class="remove-unit-btn" onclick="removeUnit(${unitCounter})">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">الوحدة الهدف</label>
                    <select class="form-control target-unit-select select2" 
                            data-id="${unitCounter}" required>
                        <option value="">اختر الوحدة</option>
                        ${getUnitsOptions()}
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">الكمية <small class="text-muted">(${selectedUnit})</small></label>
                    <input type="number" 
                           class="form-control target-unit-qty quantity-input" 
                           data-id="${unitCounter}"
                           step="0.001" 
                           min="0.001" 
                           placeholder="0.000" 
                           required>
                </div>
            </div>
        </div>
        `;
        
        $('#target-units-list').append(html);
        $('#no-units-message').hide();
        
        // تهيئة Select2 للوحدة المضافة
        $(`#unit-row-${unitCounter} .select2`).select2({
            theme: 'bootstrap-5',
            dir: 'rtl',
            placeholder: 'اختر الوحدة...'
        });
        
        // ربط حدث التغيير
        $(`#unit-row-${unitCounter} .target-unit-select`).on('change', function() {
            updateHiddenField($(this).data('id'));
            updateTotals();
        });
        
        $(`#unit-row-${unitCounter} .target-unit-qty`).on('input', function() {
            updateHiddenField($(this).data('id'));
            updateTotals();
        });
        
        updateTotals();
    });
    
    // دالة للحصول على خيارات الوحدات
    function getUnitsOptions() {
        let options = '';
        if (availableUnits.length > 0) {
            availableUnits.forEach(unit => {
                options += `<option value="${unit.id}">${unit.unit_name}</option>`;
            });
        }
        return options;
    }
    
    // تحديث القوائم المنسدلة للوحدات
    function updateTargetUnitsDropdowns() {
        $('.target-unit-select').each(function() {
            let currentVal = $(this).val();
            let select2Instance = $(this).data('select2');
            
            $(this).html('<option value="">اختر الوحدة</option>' + getUnitsOptions());
            $(this).val(currentVal);
            
            // تحديث Select2 إذا كان موجوداً
            if (select2Instance) {
                $(this).trigger('change.select2');
            }
        });
    }
    
    // تحديث حقل hidden عند التغيير
    function updateHiddenField(id) {
        let unitId = $(`#unit-row-${id} .target-unit-select`).val();
        let qty = parseFloat($(`#unit-row-${id} .target-unit-qty`).val()) || 0;
        
        $(`#hidden_unit_${id}`).val(unitId);
        $(`#hidden_qty_${id}`).val(qty);
    }
    
    // إزالة وحدة
    window.removeUnit = function(id) {
        $(`#unit-row-${id}`).remove();
        $(`#hidden_unit_${id}, #hidden_qty_${id}`).remove();
        
        // إعادة ترقيم الحقول
        renumberFields();
        
        // إظهار رسالة إذا لم تبق وحدات
        if ($('.target-unit-row').length === 0) {
            $('#no-units-message').show();
        }
        
        updateTotals();
    };
    
    // إعادة ترقيم الحقول
    function renumberFields() {
        let index = 0;
        $('.target-unit-row').each(function() {
            index++;
            let oldId = $(this).data('id');
            let newId = index;
            
            if (oldId !== newId) {
                // تحديث data-id
                $(this).data('id', newId);
                $(this).attr('id', `unit-row-${newId}`);
                
                // تحديث الأزرار
                $(this).find('.remove-unit-btn').attr('onclick', `removeUnit(${newId})`);
                $(this).find('.target-unit-select, .target-unit-qty').data('id', newId);
                
                // تحديث حقول hidden
                $(`#hidden_unit_${oldId}`).attr('id', `hidden_unit_${newId}`);
                $(`#hidden_unit_${newId}`).attr('name', `to_units[${newId}][unit_id]`);
                
                $(`#hidden_qty_${oldId}`).attr('id', `hidden_qty_${newId}`);
                $(`#hidden_qty_${newId}`).attr('name', `to_units[${newId}][quantity]`);
            }
        });
        unitCounter = index;
    }
    
    // تحديث المجاميع
    function updateTotals() {
        let totalQty = 0;
        let unitCount = 0;
        
        $('.target-unit-row').each(function() {
            let qty = parseFloat($(this).find('.target-unit-qty').val()) || 0;
            totalQty += qty;
            unitCount++;
        });
        
        $('#total-quantity').text(totalQty.toFixed(3));
        $('#total-units').text(unitCount);
        
        validateForm();
    }
    
    // التحقق من صحة النموذج
    function validateForm() {
        let isValid = true;
        let productId = $('#product_id').val();
        let warehouseId = $('#warehouse_id').val();
        let fromUnitId = $('#from_project_unit_id').val();
        let totalQty = parseFloat($('#total-quantity').text()) || 0;
        
        // التحقق من البيانات الأساسية
        if (!productId || !warehouseId || !fromUnitId || totalQty <= 0) {
            isValid = false;
        }
        
        // التحقق من أن الكمية الإجمالية لا تتجاوز المتاح
        if (totalQty > fromAvailable + 0.001) { // هامش خطأ بسيط
            isValid = false;
            $('#total-quantity').addClass('text-danger');
            $('#from-available-box').addClass('alert-border');
        } else {
            $('#total-quantity').removeClass('text-danger');
            $('#from-available-box').removeClass('alert-border');
        }
        
        // التحقق من أن هناك وحدات هدف
        if ($('.target-unit-row').length === 0) {
            isValid = false;
        }
        
        // التحقق من أن كل وحدة لديها بيانات صحيحة
        let hasDuplicate = false;
        let unitIds = [];
        
        $('.target-unit-row').each(function() {
            let unitId = $(this).find('.target-unit-select').val();
            let qty = parseFloat($(this).find('.target-unit-qty').val());
            
            if (!unitId || qty <= 0) {
                isValid = false;
                $(this).addClass('border border-danger');
            } else {
                $(this).removeClass('border border-danger');
            }
            
            // التحقق من التكرار
            if (unitId) {
                if (unitIds.includes(unitId)) {
                    hasDuplicate = true;
                    $(this).find('.target-unit-select').addClass('is-invalid');
                } else if (unitId == fromUnitId) {
                    isValid = false; // نفس الوحدة المصدر
                    $(this).find('.target-unit-select').addClass('is-invalid');
                } else {
                    $(this).find('.target-unit-select').removeClass('is-invalid');
                }
                unitIds.push(unitId);
            }
        });
        
        if (hasDuplicate) {
            isValid = false;
        }
        
        $('#submit-btn').prop('disabled', !isValid);
        
        // تغيير لون الزر حسب الحالة
        if (isValid) {
            $('#submit-btn').removeClass('btn-secondary').addClass('btn-primary');
        } else {
            $('#submit-btn').removeClass('btn-primary').addClass('btn-secondary');
        }
        
        return isValid;
    }
    
    // إضافة أول وحدة تلقائياً
    setTimeout(function() {
        $('#add-unit-btn').click();
    }, 500);
    
    // منع إرسال النموذج إذا لم يكن صالحاً
    $('#transferForm').on('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يرجى التحقق من جميع البيانات المدخلة',
                confirmButtonColor: '#28a745'
            });
        }
    });
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_unit_transfers/create.blade.php ENDPATH**/ ?>