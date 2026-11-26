

<?php $__env->startSection('title', 'إنشاء مرتجع إذن صرف'); ?>

<?php $__env->startSection('content'); ?>
<!-- روابط مكتبات Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    /* تخصيص Select2 */
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
        min-height: 38px;
    }
    
    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        padding-right: 10px;
        text-align: right;
    }
    
    .select2-results__option {
        padding: 8px 12px;
        text-align: right;
    }
    
    .select2-results__option--highlighted {
        background-color: #0d6efd !important;
        color: white !important;
    }
    
    .table tbody tr:hover {
        background-color: #f8f9fa;
    }
    
    .badge.bg-warning {
        color: #212529;
    }
    
    .quantity-input:invalid {
        border-color: #dc3545;
    }
    
    .quantity-input:valid {
        border-color: #28a745;
    }
    
    #emptyTableMessage {
        background-color: #f8f9fa;
    }
    
    .new-row {
        background-color: #fff3cd;
        animation: highlight 1s ease;
    }
    
    @keyframes highlight {
        from { background-color: #fff3cd; }
        to { background-color: transparent; }
    }
    
    .table-success {
        background-color: #d1e7dd !important;
    }
    
    .barcode-indicator {
        font-family: 'Courier New', monospace;
        font-size: 0.8em;
        background-color: #e9ecef;
        padding: 2px 6px;
        border-radius: 3px;
        margin-top: 3px;
    }
    
    .product-name {
        font-weight: 500;
        margin-bottom: 2px;
    }
   
    
    .btn[disabled] {
        cursor: not-allowed;
    }
    
    .notes-section {
        position: relative;
    }
    
    .add-item-btn-container {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
    }
</style>



<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-warning text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-undo me-2"></i> إنشاء مرتجع إذن صرف</h4>
                    <small class="opacity-75">إرجاع الأصناف المصروفة للمخزن</small>
                </div>
                <a href="<?php echo e(route('project-dispatch-returns.index')); ?>" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> العودة
                </a>
            </div>
        </div>

        <form action="<?php echo e(route('project-dispatch-returns.store')); ?>" method="POST" id="returnForm">
            <?php echo csrf_field(); ?>
            <div class="card-body">
                <!-- معلومات أساسية -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">المخزن <span class="text-danger">*</span></label>
                        <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                            <option value="">اختر المخزن</option>
                            <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">وحدة المشروع <span class="text-danger">*</span></label>
                        <select name="project_unit_id" id="project_unit_id" class="form-control select2" required disabled>
                            <option value="">اختر المخزن أولاً</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">تاريخ المرتجع <span class="text-danger">*</span></label>
                        <input type="date" name="return_date" class="form-control" value="<?php echo e(date('Y-m-d')); ?>" required>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">سبب المرتجع <span class="text-danger">*</span></label>
                        <select name="return_reason" id="return_reason" class="form-control" required>
                            <option value="">اختر سبب المرتجع</option>
                            <option value="زيادة في الطلب">زيادة في الطلب</option>
                            <option value="خطأ في الكمية">خطأ في الكمية</option>
                            <option value="تغير متطلبات المشروع">تغير متطلبات المشروع</option>
                            <option value="جودة غير مقبولة">جودة غير مقبولة</option>
                            <option value="إرجاع لعدم الاستخدام">إرجاع لعدم الاستخدام</option>
                            <option value="أخرى">أخرى</option>
                        </select>
                    </div>
                </div>

               <div class="row mb-4 align-items-end">
    <div class="col-md-9 notes-section">
        <label class="form-label fw-bold">ملاحظات</label>
        <textarea name="notes" class="form-control" rows="2" placeholder="ملاحظات إضافية..."></textarea>
    </div>

    <div class="col-md-3">
        <button type="button" class="btn btn-success w-100" id="addItemBtn" disabled>
            <i class="fas fa-plus me-1"></i> إضافة صنف يدوي
        </button>
    </div>
</div>


                <!-- جدول الأصناف -->
                <div class="card border-warning mb-4">
                    <div class="card-header bg-warning text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-boxes me-2"></i> الأصناف المرتجعة</h5>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center"  width="5%">#</th>
                                        <th class="text-center" width="25%">الصنف</th>
                                        <th class="text-center" width="5%">الوحدة</th>
                                        <th class="text-center" width="15%">المصروف</th>
                                        <th class="text-center" width="15%">المرتجع سابقاً</th>
                                        <th class="text-center" width="15%">القابل للإرجاع</th>
                                        <th class="text-center" width="15%">الكمية المرتجعة</th>
                                        <th class="text-center" width="5%">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4" id="emptyTableMessage">
                                            <i class="fas fa-box-open fa-2x mb-2"></i><br>
                                            لم تتم إضافة أي أصناف بعد<br>
                                            <small class="text-warning">يجب اختيار وحدة المشروع أولاً</small>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="alert alert-warning mb-0">
                                    <strong><i class="fas fa-info-circle me-1"></i> ملاحظة:</strong> 
                                    يمكن إرجاع أي صنف تم صرفه مسبقاً لهذه الوحدة.
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <div class="alert alert-light border mb-0">
                                    <strong><i class="fas fa-calculator me-1"></i> إجمالي الأصناف:</strong>
                                    <span id="totalItemsCount" class="badge bg-warning ms-2">0</span>
                                    <span class="mx-2">|</span>
                                    <strong>إجمالي المرتجع:</strong>
                                    <span id="totalReturnQuantity" class="badge bg-success ms-2">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الأزرار -->
                <div class="text-center pt-3 border-top">
                    <button type="submit" class="btn btn-warning btn-lg px-5" id="submitBtn" disabled>
                        <i class="fas fa-save me-2"></i> حفظ المرتجع
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-lg px-5 ms-2" onclick="resetForm()">
                        <i class="fas fa-redo me-2"></i> إعادة تعيين
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// ====================================================
// متغيرات عامة
// ====================================================
let currentItemIndex = 0;
let allProducts = <?php echo json_encode($products); ?>;
let currentWarehouseId = null;
let currentProjectUnitId = null;

// ====================================================
// دالة: تحديث زر الإرسال (مبسطة)
// ====================================================
function updateSubmitButton() {
    const hasItems = $('#itemsTable tbody tr').length > 0;
    let hasValidQuantities = false;
    
    // التحقق من الكميات
    $('#itemsTable tbody tr').each(function() {
        const qty = parseFloat($(this).find('.quantity-input').val()) || 0;
        const productId = $(this).data('product-id');
        
        if (productId && qty > 0) {
            hasValidQuantities = true;
            return false;
        }
    });
    
    // التحقق من سبب المرتجع
    const returnReasonSelect = document.getElementById('return_reason');
    const hasReturnReason = returnReasonSelect && returnReasonSelect.value !== '';
    
    const shouldEnable = hasItems && hasValidQuantities && hasReturnReason;
    $('#submitBtn').prop('disabled', !shouldEnable);
    
    // تحديث الإحصائيات
    updateStatistics();
    
    return shouldEnable;
}

// ====================================================
// دالة: تحديث الإحصائيات
// ====================================================
function updateStatistics() {
    const itemCount = $('#itemsTable tbody tr').length;
    let totalQty = 0;
    
    $('#itemsTable tbody tr').each(function() {
        const qty = parseFloat($(this).find('.quantity-input').val()) || 0;
        totalQty += qty;
    });
    
    $('#totalItemsCount').text(itemCount);
    $('#totalReturnQuantity').text(totalQty.toFixed(3));
    
    // إظهار/إخفاء رسالة الجدول الفارغ
    if (itemCount === 0) {
        $('#itemsTable tfoot').show();
    } else {
        $('#itemsTable tfoot').hide();
    }
}

// ====================================================
// دالة: التحقق من صحة الكمية
// ====================================================
function validateQuantity(input) {
    const maxQty = parseFloat($(input).attr('data-max')) || 0;
    const currentQty = parseFloat(input.value) || 0;
    
    if (currentQty > maxQty + 0.001) {
        Swal.fire({
            icon: 'warning',
            title: 'تجاوز الحد المسموح',
            html: `الحد الأقصى: <strong>${maxQty.toFixed(3)}</strong><br>سيتم تعديل الكمية تلقائياً`,
            timer: 2000,
            showConfirmButton: false
        });
        input.value = maxQty.toFixed(3);
    } else if (currentQty < 0) {
        input.value = '0';
    }
    
    updateSubmitButton();
}

// ====================================================
// دالة: إضافة صف منتج من القائمة التلقائية
// ====================================================
function addProductRow(product) {
    const index = currentItemIndex++;
    
    // 🔴 مهم: استخدام الأسماء الجديدة من الـ controller
    const row = `
        <tr data-index="${index}" data-product-id="${product.id}" class="new-row">
            <td class="text-center align-middle">${$('#itemsTable tbody tr').length + 1}</td>
            <td>
                <div class="product-name">${product.name || 'بدون اسم'}</div>
                >
                ${product.barcode ? '<div class="barcode-indicator">باركود: ' + product.barcode + '</div>' : ''}
            </td>
            <td class="text-center align-middle">${product.unit || 'وحدة'}</td>
            <td class="text-center align-middle">
                <span class="badge bg-primary">${parseFloat(product.dispatched || 0).toFixed(3)}</span>
            </td>
            <td class="text-center align-middle">
                <span class="badge bg-secondary">${parseFloat(product.returned || 0).toFixed(3)}</span>
            </td>
            <td class="text-center align-middle">
                <span class="badge bg-success">${parseFloat(product.returnable || 0).toFixed(3)}</span>
            </td>
            <td>
                <input type="number" class="form-control quantity-input text-center" 
                       value="0" 
                       step="0.001" min="0" max="${product.returnable}"
                       data-max="${product.returnable}"
                       onchange="validateQuantity(this)"
                       oninput="updateSubmitButton()"
                       required>
            </td>
            <td class="text-center align-middle">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeItemRow(${index})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>`;
    
    $('#itemsTable tbody').append(row);
    
    updateSubmitButton();
    
    // إزالة class new-row بعد 1.5 ثانية
    setTimeout(() => {
        $(`tr[data-index="${index}"]`).removeClass('new-row');
    }, 1500);
}

// ====================================================
// دالة: إضافة صف فارغ
// ====================================================
function addEmptyItemRow() {
    if (!currentProjectUnitId) {
        Swal.fire({
            icon: 'error',
            title: 'خطأ',
            text: 'يجب اختيار وحدة المشروع أولاً',
            confirmButtonText: 'حسناً'
        });
        return;
    }
    
    const index = currentItemIndex++;
    
    const row = `
        <tr data-index="${index}" class="new-row">
            <td class="text-center align-middle">${$('#itemsTable tbody tr').length + 1}</td>
            <td>
                <select class="form-control product-select" style="width: 100%">
                    <option value="">اختر الصنف...</option>
                </select>
            </td>
            <td class="text-center align-middle">
                <span class="unit-badge badge bg-secondary">---</span>
            </td>
            <td class="text-center align-middle">
                <span class="dispatched-badge badge bg-primary">---</span>
            </td>
            <td class="text-center align-middle">
                <span class="returned-badge badge bg-secondary">---</span>
            </td>
            <td class="text-center align-middle">
                <span class="returnable-badge badge bg-success">---</span>
            </td>
            <td>
                <input type="number" class="form-control quantity-input text-center" 
                       value="0" step="0.001" min="0" disabled
                       onchange="validateQuantity(this)"
                       oninput="updateSubmitButton()"
                       required>
            </td>
            <td class="text-center align-middle">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeItemRow(${index})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>`;
    
    $('#itemsTable tbody').append(row);
    
    // تحضير البيانات لـ Select2
    const select2Data = allProducts.map(product => ({
        id: product.id,
        text: product.name + (product.barcode ? ' (' + product.barcode + ')' : ''),
        product: product
    }));
    
    // تهيئة Select2 للصنف فقط
    const select = $(`tr[data-index="${index}"] .product-select`);
    select.select2({
        theme: 'bootstrap-5',
        width: '100%',
        dir: 'rtl',
        placeholder: 'ابحث بالاسم، الكود، أو ID...',
        allowClear: true,
        minimumInputLength: 0,
        data: select2Data,
        templateResult: function(data) {
            if (!data.id || !data.product) return data.text;
            
            let text = data.product.name || 'بدون اسم';
            if (data.product.barcode) {
                text += ' <small class="text-info">(' + data.product.barcode + ')</small>';
            }
            
            if (isProductAdded(data.id)) {
                text += ' <span class="badge bg-danger ms-2">مضاف</span>';
            }
            
            return $('<span>' + text + '</span>');
        }
    });
    
    select.on('change', function() {
        const productId = $(this).val();
        const row = $(this).closest('tr');
        const qtyInput = row.find('.quantity-input');
        
        if (productId) {
            // التحقق من التكرار
            if (isProductAdded(productId)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'مضاف مسبقاً',
                    text: 'هذا الصنف مضاف بالفعل إلى الجدول',
                    confirmButtonText: 'حسناً'
                });
                $(this).val('').trigger('change');
                return;
            }
            
            row.data('product-id', productId);
            
            // تحميل معلومات المنتج
            loadProductInfo(productId, function(product) {
                if (product && product.returnable > 0) {
                    // 🔴 استخدام الأسماء الجديدة التي يرجعها الـ controller
                    row.find('.unit-badge').text(product.unit || 'وحدة');
                    row.find('.dispatched-badge').text(parseFloat(product.dispatched || 0).toFixed(3));
                    row.find('.returned-badge').text(parseFloat(product.returned || 0).toFixed(3));
                    row.find('.returnable-badge').text(parseFloat(product.returnable || 0).toFixed(3));
                    
                    qtyInput.prop('disabled', false)
                           .attr('max', product.returnable)
                           .attr('data-max', product.returnable)
                           .val('0');
                    
                    // تحديث عرض المنتج
                    select.parent().html(`
                        <div class="product-name">${product.name}</div>
                        
                        ${product.barcode ? '<div class="barcode-indicator">باركود: ' + product.barcode + '</div>' : ''}
                    `);
                    
                    updateSubmitButton();
                } else {
                    let message = 'هذا الصنف لا يمكن إرجاعه';
                    if (product) {
                        message += `<br><small>المصروف: ${parseFloat(product.dispatched || 0).toFixed(3)}</small>`;
                        message += `<br><small>المرتجع سابقاً: ${parseFloat(product.returned || 0).toFixed(3)}</small>`;
                        message += `<br><small>القابل للإرجاع: ${parseFloat(product.returnable || 0).toFixed(3)}</small>`;
                    }
                    
                    Swal.fire({
                        icon: 'warning',
                        title: 'غير قابل للإرجاع',
                        html: message,
                        confirmButtonText: 'حسناً'
                    });
                    $(this).val('').trigger('change');
                }
            });
        } else {
            qtyInput.prop('disabled', true).val('0');
            updateSubmitButton();
        }
    });
    
    updateSubmitButton();
}

// ====================================================
// دالة: إزالة صف
// ====================================================
function removeItemRow(index) {
    const row = $(`tr[data-index="${index}"]`);
    const productName = row.find('.product-name').text() || row.find('.product-select option:selected').text();
    
    Swal.fire({
        title: 'تأكيد الحذف',
        html: `حذف الصنف: <strong>${productName}</strong>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'نعم، احذف',
        cancelButtonText: 'إلغاء'
    }).then((result) => {
        if (result.isConfirmed) {
            row.fadeOut(300, function() {
                $(this).remove();
                
                // إعادة ترقيم الصفوف
                $('#itemsTable tbody tr').each(function(index) {
                    $(this).find('td:first').text(index + 1);
                });
                
                updateSubmitButton();
            });
        }
    });
}

// ====================================================
// دالة: التحقق إذا كان المنتج مضافاً
// ====================================================
function isProductAdded(productId) {
    let found = false;
    $('#itemsTable tbody tr').each(function() {
        const rowProductId = $(this).data('product-id');
        if (rowProductId && parseInt(rowProductId) === parseInt(productId)) {
            found = true;
            return false;
        }
    });
    return found;
}

// ====================================================
// دالة: تحميل معلومات المنتج (النسخة النهائية)
// ====================================================
function loadProductInfo(productId, callback) {
    if (!currentProjectUnitId) {
        Swal.fire({
            icon: 'error',
            title: 'خطأ',
            text: 'يجب اختيار وحدة المشروع أولاً',
            confirmButtonText: 'حسناً'
        });
        callback(null);
        return;
    }
    
    const url = "<?php echo e(url('project-dispatch-returns/product-info')); ?>/" + productId + "/" + currentProjectUnitId;
    
    console.log('🔄 طلب معلومات المنتج:', url);
    
    $.ajax({
        url: url,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            console.log('✅ استجابة معلومات المنتج:', response);
            
            if (response.success && response.product) {
                // 🔴 مهم: استخدام الأسماء الجديدة من الـ controller
                const productData = {
                    id: response.product.id,
                    name: response.product.name,
                    unit: response.product.unit || 'وحدة',
                    barcode: response.product.barcode || null,
                    purchase_price: response.product.purchase_price || 0,
                    dispatched: response.product.dispatched || 0,      // 🔴 الاسم الجديد
                    returned: response.product.returned || 0,          // 🔴 الاسم الجديد
                    returnable: response.product.returnable || 0,
                    available_in_unit: response.product.available_in_unit || 0
                };
                
                console.log('📊 بيانات المنتج:', productData);
                callback(productData);
            } else if (response.error) {
                console.error('❌ خطأ في الاستجابة:', response.error);
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ',
                    text: response.error,
                    confirmButtonText: 'حسناً'
                });
                callback(null);
            } else {
                console.warn('⚠️ استجابة غير متوقعة:', response);
                Swal.fire({
                    icon: 'warning',
                    title: 'تنبيه',
                    text: 'لم يتم العثور على معلومات المنتج',
                    confirmButtonText: 'حسناً'
                });
                callback(null);
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ خطأ في تحميل معلومات المنتج:', error);
            console.error('📄 تفاصيل الخطأ:', xhr.responseText);
            
            let errorMessage = 'فشل في تحميل معلومات المنتج';
            try {
                const errorResponse = JSON.parse(xhr.responseText);
                errorMessage = errorResponse.error || errorMessage;
            } catch (e) {}
            
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: errorMessage,
                confirmButtonText: 'حسناً'
            });
            callback(null);
        }
    });
}

// ====================================================
// دالة: تحميل وحدات المشروع
// ====================================================
function loadProjectUnits(warehouseId) {
    if (!warehouseId) {
        $('#project_unit_id').html('<option value="">اختر المخزن أولاً</option>').prop('disabled', true);
        $('#project_unit_id').select2();
        return;
    }
    
    $('#project_unit_id').html('<option value="">جاري التحميل...</option>').prop('disabled', true);
    $('#project_unit_id').select2();
    
    const url = "<?php echo e(route('project-dispatch-returns.warehouse-units', ':warehouseId')); ?>".replace(':warehouseId', warehouseId);
    
    $.ajax({
        url: url,
        method: 'GET',
        success: function(units) {
            let options = '<option value="">اختر وحدة المشروع</option>';
            
            if (Array.isArray(units)) {
                units.forEach(unit => {
                    options += `<option value="${unit.id}">${unit.full_name || unit.unit_name}</option>`;
                });
            } else if (units.error) {
                $('#project_unit_id').html('<option value="">' + units.error + '</option>').prop('disabled', true);
                $('#project_unit_id').select2();
                return;
            }
            
            $('#project_unit_id').html(options).prop('disabled', false);
            $('#project_unit_id').select2();
        },
        error: function(xhr) {
            $('#project_unit_id').html('<option value="">خطأ في التحميل</option>').prop('disabled', true);
            $('#project_unit_id').select2();
            
            let errorMsg = 'فشل في جلب وحدات المشروع';
            try {
                const errorResponse = JSON.parse(xhr.responseText);
                errorMsg = errorResponse.error || errorMsg;
            } catch (e) {}
            
            Swal.fire('خطأ', errorMsg, 'error');
        }
    });
}

// ====================================================
// تهيئة الصفحة
// ====================================================
$(document).ready(function() {
    console.log('🚀 تهيئة صفحة المرتجع...');
    
    // تهيئة Select2 للمخزن
    $('#warehouse_id').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر المخزن',
        allowClear: false
    });
    
    // تهيئة Select2 لوحدة المشروع
    $('#project_unit_id').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر وحدة المشروع',
        allowClear: false,
        disabled: true
    });
    
    // استماع لتغيير سبب المرتجع
    $('#return_reason').on('change', updateSubmitButton);
    
    // استماع لتغيير المخزن
    $('#warehouse_id').on('change', function() {
        currentWarehouseId = $(this).val();
        console.log('🏬 المخزن المحدد:', currentWarehouseId);
        loadProjectUnits(currentWarehouseId);
        
        // إعادة تعيين وحدة المشروع
        $('#project_unit_id').val('').trigger('change');
        currentProjectUnitId = null;
        $('#addItemBtn').prop('disabled', true);
        updateSubmitButton();
    });
    
    // استماع لتغيير وحدة المشروع
    $('#project_unit_id').on('change', function() {
        const newUnitId = $(this).val();
        console.log('🏗️ وحدة المشروع المحددة:', newUnitId);
        
        // إذا تغيرت الوحدة وكان هناك أصناف مضافة
        if ($('#itemsTable tbody tr').length > 0 && newUnitId !== currentProjectUnitId) {
            Swal.fire({
                title: 'تغيير وحدة المشروع',
                text: 'سيتم حذف جميع الأصناف المضافة. هل تريد المتابعة؟',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، تابع',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d'
            }).then((result) => {
                if (result.isConfirmed) {
                    currentProjectUnitId = newUnitId;
                    $('#itemsTable tbody').empty();
                    $('#addItemBtn').prop('disabled', false);
                    updateSubmitButton();
                } else {
                    $(this).val(currentProjectUnitId || '').trigger('change');
                }
            });
        } else {
            currentProjectUnitId = newUnitId;
            $('#addItemBtn').prop('disabled', !currentProjectUnitId);
            updateSubmitButton();
        }
    });
    
    // إضافة صنف يدوي
    $('#addItemBtn').on('click', addEmptyItemRow);
    
    // استماع لتغيير الكميات
    $(document).on('input change', '.quantity-input', updateSubmitButton);
    
    // التحقق من صحة النموذج قبل الإرسال
    $('#returnForm').on('submit', function(e) {
        e.preventDefault();
        
        console.log('📤 محاولة إرسال النموذج...');
        
        // تحقق يدوي من جميع البيانات
        const returnReasonValue = $('#return_reason').val();
        if (!returnReasonValue) {
            Swal.fire({
                icon: 'error',
                title: 'بيانات ناقصة',
                text: 'يجب اختيار سبب المرتجع',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        if (!currentWarehouseId || !currentProjectUnitId) {
            Swal.fire({
                icon: 'error',
                title: 'بيانات ناقصة',
                text: 'يجب اختيار المخزن ووحدة المشروع',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        const itemCount = $('#itemsTable tbody tr').length;
        if (itemCount === 0) {
            Swal.fire({
                icon: 'error',
                title: 'لا توجد أصناف',
                text: 'يجب إضافة صنف واحد على الأقل',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        let hasErrors = false;
        let errorMessages = [];
        
        $('#itemsTable tbody tr').each(function(index) {
            const productId = $(this).data('product-id');
            const productName = $(this).find('.product-name').text() || 'صنف غير معروف';
            const quantity = parseFloat($(this).find('.quantity-input').val()) || 0;
            const maxQty = parseFloat($(this).find('.quantity-input').attr('data-max')) || 0;
            
            if (!productId) {
                hasErrors = true;
                errorMessages.push(`الصف ${index + 1}: يجب اختيار صنف`);
            }
            
            if (quantity > maxQty + 0.001) {
                hasErrors = true;
                errorMessages.push(`الصف ${index + 1}: الكمية (${quantity}) تتجاوز الحد المسموح (${maxQty}) للصنف "${productName}"`);
            }
            
            if (quantity <= 0) {
                hasErrors = true;
                errorMessages.push(`الصف ${index + 1}: الكمية يجب أن تكون أكبر من صفر للصنف "${productName}"`);
            }
        });
        
        if (hasErrors) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ في البيانات',
                html: '<div class="text-start">' + errorMessages.map(msg => `• ${msg}`).join('<br>') + '</div>',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        // إعداد البيانات
        prepareFormData();
        
        // إرسال النموذج
        submitForm();
    });
    
    // تحديث زر الحفظ عند التحميل
    setTimeout(updateSubmitButton, 500);
});

// ====================================================
// دالة: إعداد بيانات النموذج
// ====================================================
function prepareFormData() {
    console.log('📝 تحضير بيانات النموذج...');
    
    // إزالة الحقول القديمة
    $('input[name^="items["]').remove();
    
    // إضافة الحقول الجديدة
    $('#itemsTable tbody tr').each(function(index) {
        const productId = $(this).data('product-id');
        const quantity = $(this).find('.quantity-input').val();
        
        if (productId && quantity > 0) {
            $(`<input type="hidden" name="items[${index}][product_id]" value="${productId}">`).appendTo('#returnForm');
            $(`<input type="hidden" name="items[${index}][quantity_returned]" value="${quantity}">`).appendTo('#returnForm');
            console.log(`   → إضافة: منتج ${productId} كمية ${quantity}`);
        }
    });
}

// ====================================================
// دالة: إرسال النموذج
// ====================================================
function submitForm() {
    const itemCount = $('#totalItemsCount').text();
    const totalQty = $('#totalReturnQuantity').text();
    const unitName = $('#project_unit_id option:selected').text();
    const returnReason = $('#return_reason option:selected').text();
    
    Swal.fire({
        title: 'تأكيد حفظ المرتجع',
        html: `
            <div class="text-start">
                <p><strong>وحدة المشروع:</strong> ${unitName}</p>
                <p><strong>سبب المرتجع:</strong> ${returnReason}</p>
                <p><strong>عدد الأصناف:</strong> ${itemCount}</p>
                <p><strong>إجمالي الكمية المرتجعة:</strong> ${totalQty}</p>
                <p class="text-muted"><small>سيتم إضافة الكميات إلى المخزون العام</small></p>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'نعم، احفظ',
        cancelButtonText: 'مراجعة',
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d'
    }).then((result) => {
        if (result.isConfirmed) {
            console.log('🚀 إرسال النموذج...');
            $('#returnForm')[0].submit();
        }
    });
}

// ====================================================
// دالة: إعادة تعيين النموذج
// ====================================================
function resetForm() {
    Swal.fire({
        title: 'تأكيد إعادة التعيين',
        text: 'سيتم حذف جميع البيانات المدخلة. هل أنت متأكد؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'نعم، إعادة تعيين',
        cancelButtonText: 'إلغاء',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d'
    }).then((result) => {
        if (result.isConfirmed) {
            $('#warehouse_id').val('').trigger('change');
            $('#project_unit_id').val('').prop('disabled', true);
            $('#project_unit_id').select2();
            $('#return_reason').val('');
            $('textarea[name="notes"]').val('');
            $('#itemsTable tbody').empty();
            currentWarehouseId = null;
            currentProjectUnitId = null;
            currentItemIndex = 0;
            
            updateSubmitButton();
            
            Swal.fire({
                icon: 'success',
                title: 'تمت إعادة التعيين',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_dispatch_returns/create.blade.php ENDPATH**/ ?>