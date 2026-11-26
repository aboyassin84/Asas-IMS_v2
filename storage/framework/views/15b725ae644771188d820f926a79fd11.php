

<?php $__env->startSection('title', 'إنشاء إذن صرف - النظام الجديد'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-truck me-2"></i> إنشاء إذن صرف مشروع (النظام الجديد)</h4>
                    <small class="opacity-75">كل إذن صرف خاص بوحدة مشروع واحدة</small>
                </div>
                <a href="<?php echo e(route('project-dispatches.index')); ?>" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> العودة
                </a>
            </div>
        </div>

        <form action="<?php echo e(route('project-dispatches.store')); ?>" method="POST" id="dispatchForm">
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
                        <label class="form-label fw-bold">تاريخ الصرف <span class="text-danger">*</span></label>
                        <input type="date" name="dispatch_date" class="form-control" value="<?php echo e(date('Y-m-d')); ?>" required>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">اسم المقاول</label>
                        <div class="input-group">
                            <input type="text"name="contractor_name"id="contractorName"class="form-control"placeholder="أدخل اسم المقاول">
                            <button type="button" class="btn btn-secondary">
                                <i class="fas fa-user"></i>
                            </button>
                        </div>
                    </div>

                </div>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <label class="form-label fw-bold">ملاحظات عامة</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="ملاحظات على إذن الصرف..."></textarea>
                    </div>
                </div>

                <!-- الأصناف -->
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-boxes me-2"></i> الأصناف المصروفة</h5>
                        <button type="button" class="btn btn-light btn-sm" id="addItemBtn" disabled>
                            <i class="fas fa-plus me-1"></i> إضافة صنف
                        </button>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="35%">الصنف</th>
                                        <th width="15%">المتاح</th>
                                        <th width="15%">الكمية</th>
                                        <th width="20%">ملاحظات</th>
                                        <th width="10%">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4" id="emptyTableMessage">
                                            <i class="fas fa-box-open fa-2x mb-2"></i><br>
                                            لم تتم إضافة أي أصناف بعد<br>
                                            <small class="text-primary">يجب اختيار وحدة المشروع أولاً</small>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="alert alert-info mb-0">
                                    <strong><i class="fas fa-info-circle me-1"></i> ملاحظة:</strong> 
                                    الكمية المتاحة تعتمد على وحدة المشروع المحددة فقط.
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <div class="alert alert-light border mb-0">
                                    <strong><i class="fas fa-calculator me-1"></i> إجمالي الأصناف:</strong>
                                    <span id="totalItemsCount" class="badge bg-primary ms-2">0</span>
                                    <span class="mx-2">|</span>
                                    <strong>إجمالي الكمية:</strong>
                                    <span id="totalQuantity" class="badge bg-success ms-2">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الأزرار -->
                <div class="text-center pt-3 border-top">
                    <button type="submit" class="btn btn-primary btn-lg px-5" id="submitBtn" disabled>
                        <i class="fas fa-save me-2"></i> حفظ إذن الصرف
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-lg px-5 ms-2" onclick="resetForm()">
                        <i class="fas fa-redo me-2"></i> إعادة تعيين
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- مودال تفاصيل التوزيع -->
<div class="modal fade" id="distributionsModal" tabindex="-1" aria-labelledby="distributionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="distributionsModalLabel">
                    <i class="fas fa-chart-pie me-2"></i> تفاصيل توزيعات الصنف
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="alert alert-light border">
                            <h5 id="modalProductTitle" class="mb-1"></h5>
                            <p class="mb-0">
                                <span id="modalProductBarcode" class="badge bg-info"></span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- إضافة الصف الجديد للمطلوب والمستلم -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-clipboard-list"></i> المطلوب</h6>
                                <h3 id="totalRequested" class="mb-0">0</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-truck-loading"></i> المستلم</h6>
                                <h3 id="totalAllocated" class="mb-0">0</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-truck"></i> المصروف</h6>
                                <h3 id="totalDispatched" class="mb-0">0</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-undo"></i> المرتجع</h6>
                                <h3 id="totalReturned" class="mb-0">0</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h6 class="card-title"><i class="fas fa-check-circle"></i> المتاح</h6>
                                <h3 id="totalAvailable" class="mb-0">0</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="distributionsTable">
                        <thead class="table-dark">
                            <tr>
                                <th width="20%">الوحدة</th>
                                <th width="12%" class="text-center">المطلوب</th>
                                <th width="12%" class="text-center">المستلم</th>
                                <th width="12%" class="text-center">المصروف</th>
                                <th width="12%" class="text-center">المرتجع</th>
                                <th width="12%" class="text-center">تحويلات</th>
                                <th width="12%" class="text-center">المتاح</th>
                                <th width="8%" class="text-center">الاستلام %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- سيتم ملؤه بالبيانات -->
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    <div class="alert alert-secondary">
                        <h6 class="mb-2"><i class="fas fa-chart-bar me-2"></i> ملخص التوزيع:</h6>
                        <div id="distributionSummary"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <div>
                    <button type="button" class="btn btn-primary" onclick="printModal()" id="printBtn">
                        <i class="fas fa-print me-1"></i> طباعة التقرير
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="printModalSimple()">
                        <i class="fas fa-file-alt me-1"></i> طباعة مختصرة
                    </button>
                </div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> إغلاق
                </button>
            </div>
        </div>
    </div>
</div>
<!-- روابط مكتبات -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
.select2-container--bootstrap-5 .select2-selection {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    min-height: 38px;
}

.select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
    padding-right: 10px;
    text-align: right;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

.table tbody tr.new-row {
    background-color: #e8f5e9;
    transition: background-color 0.5s ease;
}

.quantity-input:invalid {
    border-color: #dc3545;
}

.quantity-input:valid {
    border-color: #28a745;
}

.available-badge {
    font-family: 'Courier New', monospace;
    font-size: 0.9em;
}

.barcode-indicator {
    font-family: 'Courier New', monospace;
    font-size: 0.8em;
    background-color: #e9ecef;
}

#emptyTableMessage {
    background-color: #f8f9fa;
}

.distributions-btn {
    padding: 2px 8px;
    font-size: 0.8rem;
}

/* تحسين Select2 */
.select2-results__option {
    padding: 8px 12px;
    text-align: right;
}

.select2-results__option--highlighted {
    background-color: #0d6efd !important;
    color: white !important;
}

.select2-results__option[aria-selected=true] {
    background-color: #0d6efd !important;
}

.badge.bg-info {
    color: white;
    font-size: 0.8em;
}

.table-success {
    background-color: #d1e7dd !important;
    transition: background-color 0.5s ease;
}

/* تحسين المودال */
#distributionsTable tbody tr:hover {
    background-color: #f8f9fa;
    cursor: pointer;
}

.card .card-title {
    font-size: 0.9rem;
}

.card .card-body h3 {
    font-size: 1.5rem;
}

.progress {
    height: 20px;
    margin-bottom: 5px;
}
/* تنسيقات الطباعة للمودال */
@media print {
    .modal {
        position: absolute !important;
        left: 0;
        top: 0;
        margin: 0;
        padding: 0;
        width: 100% !important;
        height: 100% !important;
    }
    
    .modal-dialog {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
    }
    
    .modal-content {
        border: none !important;
        box-shadow: none !important;
    }
    
    .modal-header,
    .modal-footer {
        display: none !important;
    }
    
    .modal-body {
        padding: 20px !important;
    }
    
    .btn,
    .no-print {
        display: none !important;
    }
    
    /* تنسيقات خاصة للتقرير */
    .distribution-report {
        font-family: 'Arial', 'Tahoma', sans-serif;
    }
    
    .report-header {
        text-align: center;
        border-bottom: 2px solid #333;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    
    .report-header h3 {
        color: #2c3e50;
        margin-bottom: 10px;
    }
    
    .product-info {
        background-color: #f8f9fa;
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 5px;
    }
    
    .summary-cards-print {
        display: flex;
        justify-content: space-around;
        margin: 20px 0;
    }
    
    .card-print {
        text-align: center;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 5px;
        min-width: 150px;
    }
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// ====================================================
// متغيرات عامة
// ====================================================
let currentProductIndex = 0;
let allProducts = <?php echo json_encode($products); ?>;
let barcodeMap = {};
let addedProductIds = new Set();
let currentWarehouseId = null;
let currentProjectUnitId = null;
let currentDistributionsModalData = null;

// ====================================================
// دالة: تهيئة خريطة الباركود
// ====================================================
function initBarcodeMap() {
    barcodeMap = {};
    
    if (!allProducts || !Array.isArray(allProducts)) return;
    
    allProducts.forEach(product => {
        try {
            if (!product || !product.id) return;
            
            let barcodes = product.barcodes;
            if (!barcodes) return;
            
            if (typeof barcodes === 'string') {
                try {
                    barcodes = JSON.parse(barcodes);
                } catch (e) {
                    barcodes = barcodes.trim() ? [barcodes.trim()] : [];
                }
            }
            
            if (!Array.isArray(barcodes)) {
                barcodes = [barcodes];
            }
            
            barcodes.forEach(barcode => {
                if (barcode === null || barcode === undefined) return;
                const barcodeStr = String(barcode).trim();
                if (barcodeStr) {
                    barcodeMap[barcodeStr] = product.id;
                }
            });
            
        } catch (error) {
            console.error('خطأ في معالجة الباركود:', error);
        }
    });
}

// ====================================================
// دالة: البحث عن المنتجات (بما في ذلك الباركود)
// ====================================================
function searchProducts(term) {
    term = term.toLowerCase().trim();
    
    if (!allProducts || !Array.isArray(allProducts)) return [];
    
    if (!term) {
        return allProducts.map(product => ({
            id: product.id,
            text: formatProductDisplay(product),
            product: product
        }));
    }
    
    const results = [];
    const seenIds = new Set();
    
    // 1. البحث بالباركود أولاً (أكثر دقة)
    Object.keys(barcodeMap).forEach(barcode => {
        if (barcode.toLowerCase().includes(term)) {
            const productId = barcodeMap[barcode];
            if (seenIds.has(productId)) return;
            
            const product = allProducts.find(p => p.id == productId);
            if (product) {
                seenIds.add(productId);
                results.push({
                    id: product.id,
                    text: formatProductDisplay(product) + ' <span class="badge bg-info ms-2">باركود: ' + barcode + '</span>',
                    product: product,
                    score: 100,
                    barcode: barcode
                });
            }
        }
    });
    
    // 2. البحث بالاسم
    allProducts.forEach(product => {
        if (seenIds.has(product.id)) return;
        
        const name = product.name ? product.name.toLowerCase() : '';
        const code = product.barcodes ? product.barcodes.toLowerCase() : '';
        const productId = product.id.toString();
        
        let score = 0;
        if (name.includes(term)) score += 50;
        if (code && code.includes(term)) score += 40;
        if (productId.includes(term)) score += 30;
        
        if (score > 0) {
            seenIds.add(product.id);
            results.push({
                id: product.id,
                text: formatProductDisplay(product),
                product: product,
                score: score
            });
        }
    });
    
    // 3. البحث في الباركود كـ JSON string
    allProducts.forEach(product => {
        if (seenIds.has(product.id)) return;
        
        if (product.barcodes) {
            try {
                let barcodes = product.barcodes;
                if (typeof barcodes === 'string') {
                    try {
                        barcodes = JSON.parse(barcodes);
                    } catch (e) {
                        barcodes = [barcodes];
                    }
                }
                
                if (Array.isArray(barcodes)) {
                    const found = barcodes.some(barcode => {
                        return barcode && String(barcode).toLowerCase().includes(term);
                    });
                    
                    if (found) {
                        seenIds.add(product.id);
                        results.push({
                            id: product.id,
                            text: formatProductDisplay(product) + ' <span class="badge bg-warning ms-2">يحتوي على باركود مطابق</span>',
                            product: product,
                            score: 80
                        });
                    }
                }
            } catch (error) {
                // تجاهل الأخطاء
            }
        }
    });
    
    return results
        .sort((a, b) => b.score - a.score)
        .map(item => ({
            id: item.id,
            text: item.text,
            product: item.product
        }));
}

// ====================================================
// دالة: تنسيق عرض المنتج
// ====================================================
function formatProductDisplay(product) {
    if (!product) return 'غير معروف';
    
    let display = product.name || 'بدون اسم';
    
    // التحقق إذا كان المنتج مضافاً
    const isAdded = isProductAdded(product.id);
    
    if (isAdded) {
        display += ' <span class="badge bg-danger ms-2">مضاف</span>';
    }
    
    return display;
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
            return false; // break the loop
        }
    });
    return found;
}

// ====================================================
// دالة: تحديث حالة النموذج
// ====================================================
function updateFormState() {
    const hasItems = $('#itemsTable tbody tr').length > 0;
    const hasWarehouse = !!currentWarehouseId;
    const hasProjectUnit = !!currentProjectUnitId;
    
    $('#submitBtn').prop('disabled', !(hasItems && hasWarehouse && hasProjectUnit));
    $('#emptyTableMessage').toggle(!hasItems);
    
    updateStatistics();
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
    $('#totalQuantity').text(totalQty.toFixed(3));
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
        cancelButtonText: 'إلغاء'
    }).then((result) => {
        if (result.isConfirmed) {
            $('#itemsTable tbody').empty();
            addedProductIds.clear();
            updateFormState();
            
            Swal.fire({
                icon: 'success',
                title: 'تمت إعادة التعيين',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}

// ====================================================
// دالة: جلب وحدات المشروع للمخزن
// ====================================================
function loadProjectUnits(warehouseId) {
    if (!warehouseId) {
        $('#project_unit_id').html('<option value="">اختر المخزن أولاً</option>').prop('disabled', true).trigger('change');
        return;
    }
    
    $('#project_unit_id').html('<option value="">جاري التحميل...</option>').prop('disabled', true);
    
    const url = "<?php echo e(route('project-dispatches.warehouse-units', ['warehouseId' => ':warehouseId'])); ?>".replace(':warehouseId', warehouseId);
    
    $.ajax({
        url: url,
        method: 'GET',
        success: function(units) {
            let options = '<option value="">اختر وحدة المشروع</option>';
            units.forEach(unit => {
                options += `<option value="${unit.id}">${unit.full_name}</option>`;
            });
            
            $('#project_unit_id').html(options).prop('disabled', false).trigger('change');
            
            $('#itemsTable tbody').empty();
            addedProductIds.clear();
            updateFormState();
        },
        error: function(xhr, status, error) {
            console.error('Error loading units:', error);
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'فشل في جلب وحدات المشروع',
                confirmButtonText: 'حسناً'
            });
            $('#project_unit_id').html('<option value="">خطأ في التحميل</option>').prop('disabled', true);
        }
    });
}

// ====================================================
// دالة: جلب الكمية المتاحة للصنف
// ====================================================
function loadProductAvailability(productId, rowElement) {
    if (!currentProjectUnitId) return;
    
    const url = "<?php echo e(route('project-dispatches.product-availability', ['productId' => ':productId', 'projectUnitId' => ':unitId'])); ?>"
        .replace(':productId', productId)
        .replace(':unitId', currentProjectUnitId);
    
    $.ajax({
        url: url,
        method: 'GET',
        success: function(data) {
            const row = $(rowElement).closest('tr');
            
            if (data.error) {
                row.find('.available-badge').text('0.000').removeClass('bg-info').addClass('bg-danger');
                return;
            }
            
            row.data('distributions', data.distributions);
            row.data('product-name', data.product_name);
            row.data('product-code', data.product_code);
            row.data('product-barcode', data.barcode);
            
            row.find('.available-badge').text(data.available.toFixed(3)).removeClass('bg-danger').addClass('bg-info');
            
            const qtyInput = row.find('.quantity-input');
            qtyInput.attr('max', data.available);
            qtyInput.attr('data-max', data.available);
            
            const barcodeBadge = row.find('.barcode-indicator');
            if (data.barcode) {
                barcodeBadge.text(`باركود: ${data.barcode}`).removeClass('d-none');
            } else {
                barcodeBadge.addClass('d-none');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading availability:', error);
            const row = $(rowElement).closest('tr');
            row.find('.available-badge').text('0.000').removeClass('bg-info').addClass('bg-danger');
        }
    });
}

// ====================================================
// دالة: إضافة صنف بالباركود
// ====================================================
function addProductByBarcode(barcode) {
    const productId = barcodeMap[barcode];
    
    if (!productId) {
        Swal.fire({
            icon: 'error',
            title: 'باركود غير معروف',
            text: `الباركود "${barcode}" غير مسجل في النظام`,
            confirmButtonText: 'حسناً'
        });
        return false;
    }
    
    // التحقق إذا كان المنتج مضافاً بالفعل
    if (isProductAdded(productId)) {
        const existingRow = $(`tr[data-product-id="${productId}"]`);
        if (existingRow.length > 0) {
            const qtyInput = existingRow.find('.quantity-input');
            const currentQty = parseFloat(qtyInput.val()) || 0;
            const maxQty = parseFloat(qtyInput.attr('data-max')) || 0;
            const newQty = currentQty + 1;
            
            if (newQty > maxQty) {
                Swal.fire({
                    icon: 'warning',
                    title: 'تجاوز الحد المتاح',
                    text: `لا يمكن زيادة الكمية أكثر من ${maxQty.toFixed(3)}`,
                    confirmButtonText: 'حسناً'
                });
                return false;
            }
            
            qtyInput.val(newQty.toFixed(3)).trigger('change');
            existingRow.addClass('table-success');
            setTimeout(() => existingRow.removeClass('table-success'), 1000);
            return true;
        }
    }
    
    const product = allProducts.find(p => p.id == productId);
    if (product) {
        addProductRow(product);
        return true;
    }
    
    return false;
}

// ====================================================
// دالة: إضافة صف صنف جديد
// ====================================================
function addProductRow(product) {
    const index = currentProductIndex++;
    
    const row = `
        <tr data-index="${index}" data-product-id="${product.id}" class="new-row">
            <td class="text-center align-middle">${$('#itemsTable tbody tr').length + 1}</td>
            <td>
                <select class="form-control product-select" required>
                    <option value="${product.id}" selected>
                        ${product.name} (ID: ${product.id})
                    </option>
                </select>
                <div class="barcode-indicator text-muted small mt-1 d-none"></div>
            </td>
            <td class="text-center align-middle">
                <span class="available-badge badge bg-info text-white">جاري التحميل...</span>
            </td>
            <td>
                <input type="number" class="form-control quantity-input text-center" 
                       value="1" step="0.001" min="0.001" required
                       onchange="validateQuantity(this)">
            </td>
            <td>
                <textarea class="form-control notes-input" rows="1" placeholder="ملاحظات..."></textarea>
            </td>
            <td class="text-center align-middle">
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-info distributions-btn" 
                            onclick="showDistributions(${index})" title="عرض التوزيعات">
                        <i class="fas fa-chart-pie"></i>
                    </button>
                    <button type="button" class="btn btn-danger" onclick="removeProductRow(${index}, ${product.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>`;
    
    $('#itemsTable tfoot').hide();
    $('#itemsTable tbody').append(row);
    
    const newRow = $(`tr[data-index="${index}"]`);
    loadProductAvailability(product.id, newRow.find('.product-select'));
    
    // إعداد event handler للتغيير
    newRow.find('.product-select').on('change', function() {
        const newProductId = $(this).val();
        const oldProductId = newRow.data('product-id');
        
        if (newProductId && newProductId !== oldProductId) {
            // التحقق من التكرار
            if (isProductAdded(newProductId)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'منتج مكرر',
                    text: 'هذا المنتج مضاف بالفعل في جدول الأصناف',
                    confirmButtonText: 'حسناً'
                });
                $(this).val(oldProductId).trigger('change');
                return;
            }
            
            newRow.data('product-id', newProductId);
            loadProductAvailability(newProductId, this);
        }
    });
    
    updateFormState();
}

// ====================================================
// دالة: عرض توزيعات الصنف
// ====================================================
function showDistributions(rowIndex) {
    const row = $(`tr[data-index="${rowIndex}"]`);
    const productId = row.data('product-id');
    const productName = row.data('product-name') || row.find('.product-select option:selected').text();
    const productBarcode = row.data('product-barcode') || '';
    const distributions = row.data('distributions') || [];
    
    currentDistributionsModalData = {
        productId: productId,
        productName: productName,
        productBarcode: productBarcode,
        distributions: distributions
    };
    
    updateDistributionsModal();
    $('#distributionsModal').modal('show');
}
function updateDistributionsModal() {
    if (!currentDistributionsModalData) return;

    const data = currentDistributionsModalData;

    // تحديث عنوان المنتج
    $('#modalProductTitle').text(data.productName || 'غير معروف');
    $('#modalProductBarcode').text(data.productBarcode ? `باركود: ${data.productBarcode}` : '');

    // حساب الإجماليات الكاملة
    let totalRequested = 0;
    let totalAllocated = 0;
    let totalDispatched = 0;
    let totalReturned = 0;
    let totalTransferredIn = 0;
    let totalTransferredOut = 0;
    let totalAvailable = 0;

    data.distributions.forEach(dist => {
        totalRequested += dist.requested || 0;
        totalAllocated += dist.allocated || 0;
        totalDispatched += dist.dispatched || 0;
        totalReturned += dist.returned || 0;
        totalTransferredIn += dist.transferred_in || 0;
        totalTransferredOut += dist.transferred_out || 0;
        totalAvailable += dist.available || 0;
    });

    // عرض الإجماليات في الكروت
    $('#totalRequested').text(totalRequested.toFixed(3));
    $('#totalAllocated').text(totalAllocated.toFixed(3));
    $('#totalDispatched').text(totalDispatched.toFixed(3));
    $('#totalReturned').text(totalReturned.toFixed(3));
    $('#totalAvailable').text(totalAvailable.toFixed(3));

    // حساب نسبة الاستلام الكلية
    const totalReceiptPercentage = totalRequested > 0 
        ? (totalAllocated / totalRequested * 100).toFixed(1) 
        : (totalAllocated > 0 ? '100.0' : '0.0');
    
    $('#totalRequested').append(`<br><small class="text-light opacity-75">نسبة الاستلام: ${totalReceiptPercentage}%</small>`);

    const tbody = $('#distributionsTable tbody');
    tbody.empty();

    if (data.distributions.length === 0) {
        tbody.append(`
            <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                    <i class="fas fa-info-circle fa-3x mb-3"></i><br>
                    لا توجد توزيعات أو تحويلات لهذا الصنف
                </td>
            </tr>
        `);
        return;
    }

    data.distributions.forEach(dist => {
        const netTransfer = (dist.transferred_in || 0) - (dist.transferred_out || 0);
        let transferDisplay = '0.000';
        let transferClass = 'text-muted';
        let arrow = '';

        if (netTransfer > 0.001) {
            transferDisplay = `+${netTransfer.toFixed(3)}`;
            transferClass = 'text-success fw-bold';
            arrow = '<i class="fas fa-arrow-up me-1"></i>';
        } else if (netTransfer < -0.001) {
            transferDisplay = netTransfer.toFixed(3);
            transferClass = 'text-danger fw-bold';
            arrow = '<i class="fas fa-arrow-down me-1"></i>';
        }

        let rowClass = '';
        if (dist.available <= 0) rowClass = 'table-danger';
        else if (dist.available < dist.allocated * 0.3) rowClass = 'table-warning';

        // تحديد لون شريط النسبة حسب نسبة الاستلام
        let progressBarClass = 'bg-success';
        if (dist.receipt_percentage < 50) progressBarClass = 'bg-danger';
        else if (dist.receipt_percentage < 100) progressBarClass = 'bg-warning';

        const row = `
            <tr class="${rowClass}">
                <td><strong>${dist.unit_name}</strong><br><small class="text-muted">${dist.project_name || ''}</small></td>
                <td class="text-center"><span class="badge bg-secondary" title="المطلوب في طلب الشراء">${dist.requested.toFixed(3)}</span></td>
                <td class="text-center"><span class="badge bg-success" title="المستلم فعلياً">${dist.allocated.toFixed(3)}</span></td>
                <td class="text-center"><span class="badge bg-primary">${dist.dispatched.toFixed(3)}</span></td>
                <td class="text-center"><span class="badge bg-warning">${dist.returned.toFixed(3)}</span></td>
                <td class="text-center ${transferClass}">${arrow}${transferDisplay}</td>
                <td class="text-center"><span class="badge bg-info fs-6">${dist.available.toFixed(3)}</span></td>
                <td class="text-center">
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar ${progressBarClass}" role="progressbar" 
                             style="width: ${Math.min(dist.receipt_percentage, 100)}%" 
                             aria-valuenow="${dist.receipt_percentage}" aria-valuemin="0" aria-valuemax="100">
                            ${dist.receipt_percentage.toFixed(1)}%
                        </div>
                    </div>
                    <small class="text-muted d-block">${dist.allocated.toFixed(3)} من ${dist.requested.toFixed(3)}</small>
                </td>
            </tr>
        `;

        tbody.append(row);
    });

    updateDistributionSummary(data);
}

// دالة تحديث الملخص
function updateDistributionSummary(data) {
    const summaryDiv = $('#distributionSummary');
    summaryDiv.empty();
    
    if (!data.distributions || data.distributions.length === 0) {
        summaryDiv.html('<p class="text-muted mb-0">لا توجد بيانات للتوزيع</p>');
        return;
    }
    
    let totalRequested = 0;
    let totalAllocated = 0;
    let totalAvailable = 0;
    
    data.distributions.forEach(dist => {
        totalRequested += dist.requested || 0;
        totalAllocated += dist.allocated || 0;
        totalAvailable += dist.available || 0;
    });
    
    const totalUsed = totalAllocated - totalAvailable;
    const usagePercentage = totalAllocated > 0 
        ? (totalUsed / totalAllocated * 100).toFixed(1) 
        : 0;
    
    const receiptPercentage = totalRequested > 0 
        ? (totalAllocated / totalRequested * 100).toFixed(1) 
        : (totalAllocated > 0 ? '100.0' : '0.0');
    
    const summaryHTML = `
        <div class="row">
            <div class="col-md-6">
                <p class="mb-2"><i class="fas fa-clipboard-list me-2"></i> <strong>إجمالي المطلوب:</strong> ${totalRequested.toFixed(3)} وحدة</p>
                <p class="mb-2"><i class="fas fa-truck-loading me-2"></i> <strong>إجمالي المستلم:</strong> ${totalAllocated.toFixed(3)} وحدة</p>
                <p class="mb-2"><i class="fas fa-chart-line me-2"></i> <strong>نسبة الاستلام:</strong> ${receiptPercentage}%</p>
            </div>
            <div class="col-md-6">
                <p class="mb-2"><i class="fas fa-warehouse me-2"></i> <strong>عدد الوحدات:</strong> ${data.distributions.length} وحدة</p>
                <p class="mb-2"><i class="fas fa-check-circle me-2"></i> <strong>المتاح فعلياً:</strong> ${totalAvailable.toFixed(3)} وحدة</p>
                <p class="mb-2"><i class="fas fa-truck me-2"></i> <strong>نسبة الاستخدام:</strong> ${usagePercentage}%</p>
            </div>
        </div>
        <div class="mt-3">
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="fas fa-chart-pie me-2"></i> توزيع الاستلام:</h6>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: ${receiptPercentage}%" 
                             title="مستلم: ${receiptPercentage}%">
                            ${receiptPercentage}% مستلم
                        </div>
                        <div class="progress-bar bg-secondary" role="progressbar" 
                             style="width: ${100 - receiptPercentage}%" 
                             title="غير مستلم: ${100 - receiptPercentage}%">
                            ${(100 - receiptPercentage).toFixed(1)}% غير مستلم
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6><i class="fas fa-chart-bar me-2"></i> توزيع الاستخدام:</h6>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-primary" role="progressbar" 
                             style="width: ${usagePercentage}%" 
                             title="مستخدم: ${usagePercentage}%">
                            ${usagePercentage}% مستخدم
                        </div>
                        <div class="progress-bar bg-info" role="progressbar" 
                             style="width: ${100 - usagePercentage}%" 
                             title="متبقي: ${100 - usagePercentage}%">
                            ${(100 - usagePercentage).toFixed(1)}% متبقي
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    summaryDiv.html(summaryHTML);
}
// دالة: تحديث ملخص التوزيع
function updateDistributionSummary(data) {
    const summaryDiv = $('#distributionSummary');
    summaryDiv.empty();
    
    if (!data.distributions || data.distributions.length === 0) {
        summaryDiv.html('<p class="text-muted mb-0">لا توجد بيانات للتوزيع</p>');
        return;
    }
    
    let totalAllocated = 0;
    let totalAvailable = 0;
    data.distributions.forEach(dist => {
        totalAllocated += dist.allocated || 0;
        totalAvailable += dist.available || 0;
    });
    
    const usedPercentage = totalAllocated > 0 ? 
        ((totalAllocated - totalAvailable) / totalAllocated * 100).toFixed(1) : 0;
    
    const summaryHTML = `
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><i class="fas fa-cube me-2"></i> <strong>الإجمالي المخصص:</strong> ${totalAllocated.toFixed(3)} وحدة</p>
                <p class="mb-1"><i class="fas fa-check-circle me-2"></i> <strong>الإجمالي المتاح:</strong> ${totalAvailable.toFixed(3)} وحدة</p>
                <p class="mb-1"><i class="fas fa-chart-line me-2"></i> <strong>نسبة الاستخدام:</strong> ${usedPercentage}%</p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><i class="fas fa-warehouse me-2"></i> <strong>عدد الوحدات:</strong> ${data.distributions.length} وحدة</p>
                <p class="mb-1"><i class="fas fa-truck me-2"></i> <strong>المصروف فعلياً:</strong> ${(totalAllocated - totalAvailable).toFixed(3)} وحدة</p>
                <p class="mb-1"><i class="fas fa-sync-alt me-2"></i> <strong>نسبة التوزيع:</strong> ${data.distributions.length} توزيع</p>
            </div>
        </div>
        <div class="mt-2">
            <div class="progress" style="height: 20px;">
                <div class="progress-bar bg-success" role="progressbar" 
                     style="width: ${usedPercentage}%" 
                     aria-valuenow="${usedPercentage}" aria-valuemin="0" aria-valuemax="100">
                    ${usedPercentage}% مستخدم
                </div>
                <div class="progress-bar bg-info" role="progressbar" 
                     style="width: ${100 - usedPercentage}%" 
                     aria-valuenow="${100 - usedPercentage}" aria-valuemin="0" aria-valuemax="100">
                    ${(100 - usedPercentage).toFixed(1)}% متبقي
                </div>
            </div>
        </div>
    `;
    
    summaryDiv.html(summaryHTML);
}
// ====================================================
// دالة: التحقق من صحة الكمية
// ====================================================
function validateQuantity(input) {
    const row = $(input).closest('tr');
    const maxQty = parseFloat(row.find('.quantity-input').attr('data-max')) || 0;
    const currentQty = parseFloat(input.value) || 0;
    
    if (currentQty > maxQty + 0.001) {
        Swal.fire({
            icon: 'warning',
            title: 'تجاوز الحد المتاح',
            html: `الحد الأقصى: <strong>${maxQty.toFixed(3)}</strong><br>سيتم تعديل الكمية تلقائياً`,
            timer: 2000,
            showConfirmButton: false
        });
        input.value = maxQty.toFixed(3);
        input.classList.add('is-invalid');
        setTimeout(() => input.classList.remove('is-invalid'), 2000);
    } else if (currentQty <= 0) {
        input.value = '0.001';
    }
    
    updateStatistics();
}

// ====================================================
// دالة: إزالة صف صنف
// ====================================================
function removeProductRow(index, productId) {
    const row = $(`tr[data-index="${index}"]`);
    const actualProductId = productId || row.data('product-id');
    const productName = row.find('.product-select option:selected').text().split('(')[0].trim();
    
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
                renumberRows();
                updateFormState();
                
                if ($('#itemsTable tbody tr').length === 0) {
                    $('#itemsTable tfoot').show();
                }
            });
        }
    });
}

// ====================================================
// دالة: إعادة ترقيم الصفوف
// ====================================================
function renumberRows() {
    $('#itemsTable tbody tr').each(function(index) {
        $(this).find('td:first').text(index + 1);
        $(this).attr('data-index', index);
    });
}

// ====================================================
// دالة: إعداد النموذج قبل الإرسال
// ====================================================
function prepareFormData() {
    $('input[name^="items["]').remove();
    
    $('#itemsTable tbody tr').each(function(index) {
        const productId = $(this).find('.product-select').val();
        const quantity = $(this).find('.quantity-input').val();
        const notes = $(this).find('.notes-input').val();
        
        $(`<input type="hidden" name="items[${index}][product_id]" value="${productId}">`).appendTo('#dispatchForm');
        $(`<input type="hidden" name="items[${index}][quantity]" value="${quantity}">`).appendTo('#dispatchForm');
        $(`<input type="hidden" name="items[${index}][notes]" value="${notes || ''}">`).appendTo('#dispatchForm');
    });
}

// ====================================================
// تهيئة الصفحة
// ====================================================
$(document).ready(function() {
    // التحقق من البيانات
    console.log('تهيئة الصفحة...');
    console.log('عدد المنتجات:', allProducts?.length || 0);
    
    if (!allProducts || !Array.isArray(allProducts) || allProducts.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'تحذير',
            text: 'لم يتم تحميل المنتجات. تأكد من اتصال الإنترنت وحاول مرة أخرى.',
            confirmButtonText: 'حسناً'
        });
    }
    
    // تهيئة Select2
    $('#warehouse_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'اختر المخزن',
        allowClear: true
    });
    
    $('#project_unit_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'اختر وحدة المشروع',
        allowClear: true
    });
    
    // تهيئة خريطة الباركود
    initBarcodeMap();
    
    // عند تغيير المخزن
    $('#warehouse_id').on('change', function() {
        currentWarehouseId = $(this).val();
        $('#addItemBtn').prop('disabled', !currentWarehouseId);
        loadProjectUnits(currentWarehouseId);
    });
    
    // عند تغيير وحدة المشروع
    $('#project_unit_id').on('change', function() {
        const newUnitId = $(this).val();
        
        if ($('#itemsTable tbody tr').length > 0 && newUnitId !== currentProjectUnitId) {
            Swal.fire({
                title: 'تغيير وحدة المشروع',
                text: 'سيتم حذف جميع الأصناف المضافة. هل تريد المتابعة؟',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، تابع',
                cancelButtonText: 'إلغاء'
            }).then((result) => {
                if (result.isConfirmed) {
                    currentProjectUnitId = newUnitId;
                    $('#itemsTable tbody').empty();
                    updateFormState();
                } else {
                    $(this).val(currentProjectUnitId || '').trigger('change');
                }
            });
        } else {
            currentProjectUnitId = newUnitId;
            updateFormState();
        }
    });
    
    // البحث بالباركود
    $('#barcodeSearch').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            const barcode = $(this).val().trim();
            if (barcode) {
                if (!currentProjectUnitId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ',
                        text: 'يجب اختيار وحدة المشروع أولاً',
                        confirmButtonText: 'حسناً'
                    });
                    return;
                }
                
                if (addProductByBarcode(barcode)) {
                    $(this).val('');
                    $(this).addClass('is-valid');
                    setTimeout(() => $(this).removeClass('is-valid'), 1000);
                }
            }
        }
    });
    
    // زر المسح الضوئي
    $('#scanBarcodeBtn').on('click', function() {
        $('#barcodeSearch').focus().select();
    });
    
    // إضافة صنف يدوي
    $('#addItemBtn').on('click', function() {
        if (!currentProjectUnitId) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب اختيار وحدة المشروع أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        const index = currentProductIndex++;
        
        const row = `
            <tr data-index="${index}" class="new-row">
                <td class="text-center align-middle">${$('#itemsTable tbody tr').length + 1}</td>
                <td>
                    <select class="form-control product-select" required>
                        <option value="">اختر الصنف...</option>
                    </select>
                    <div class="barcode-indicator text-muted small mt-1 d-none"></div>
                </td>
                <td class="text-center align-middle">
                    <span class="available-badge badge bg-secondary">---</span>
                </td>
                <td>
                    <input type="number" class="form-control quantity-input text-center" 
                           value="1" step="0.001" min="0.001" required disabled
                           onchange="validateQuantity(this)">
                </td>
                <td>
                    <textarea class="form-control notes-input" rows="1" placeholder="ملاحظات..."></textarea>
                </td>
                <td class="text-center align-middle">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-info distributions-btn" 
                                onclick="showDistributions(${index})" title="عرض التوزيعات" disabled>
                            <i class="fas fa-chart-pie"></i>
                        </button>
                        <button type="button" class="btn btn-danger" onclick="removeProductRow(${index}, null)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>`;
        
        $('#itemsTable tfoot').hide();
        $('#itemsTable tbody').append(row);
        
        const select = $(`tr[data-index="${index}"] .product-select`);
        
        // تحضير البيانات
        const select2Data = allProducts.map(product => ({
            id: product.id,
            text: product.name || 'بدون اسم',
            product: product
        }));
        
        // تهيئة Select2 مع البحث المتقدم
        select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dir: 'rtl',
            placeholder: 'ابحث بالاسم، الكود، ID، أو الباركود...',
            allowClear: true,
            minimumInputLength: 0,
            data: select2Data,
            matcher: function(params, data) {
                if (!params.term || params.term.trim() === '') {
                    return data;
                }
                
                const term = params.term.toLowerCase().trim();
                if (!data.product) return null;
                
                // البحث في الاسم
                if (data.product.name && data.product.name.toLowerCase().includes(term)) {
                    return data;
                }
                
                // البحث في الكود
                if (data.product.code && data.product.code.toLowerCase().includes(term)) {
                    return data;
                }
                
                // البحث في ID
                if (data.id && data.id.toString().toLowerCase().includes(term)) {
                    return data;
                }
                
                // البحث في الباركود
                if (data.product.barcodes) {
                    try {
                        let barcodes = data.product.barcodes;
                        if (typeof barcodes === 'string') {
                            try {
                                barcodes = JSON.parse(barcodes);
                            } catch (e) {
                                barcodes = [barcodes];
                            }
                        }
                        
                        if (Array.isArray(barcodes)) {
                            for (let barcode of barcodes) {
                                if (barcode && String(barcode).toLowerCase().includes(term)) {
                                    return data;
                                }
                            }
                        }
                    } catch (error) {
                        // تجاهل الأخطاء
                    }
                }
                
                return null;
            },
            templateResult: function(data) {
                if (!data.id || !data.product) return data.text;
                
                let text = data.product.name || 'بدون اسم';
                if (data.product.barcodes) {
                    text += ' <small class="text-info">(' + data.product.barcodes + ')</small>';
                }
                
                // التحقق إذا كان المنتج مضافاً
                if (isProductAdded(data.id)) {
                    text += ' <span class="badge bg-danger ms-2">مضاف</span>';
                }
                
                return $('<span>' + text + '</span>');
            },
            templateSelection: function(data) {
                if (!data.id || !data.product) return data.text;
                let text = data.product.name || 'بدون اسم';
                if (data.product.barcodes) {
                    text += ' (' + data.product.barcodes + ')';
                }
                return text;
            }
        });
        
        // event handler للتغيير
        select.on('change', function() {
            const productId = $(this).val();
            const row = $(this).closest('tr');
            const qtyInput = row.find('.quantity-input');
            const distributionsBtn = row.find('.distributions-btn');
            
            if (productId) {
                // التحقق من التكرار
                if (isProductAdded(productId)) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'منتج مكرر',
                        text: 'هذا المنتج مضاف بالفعل في جدول الأصناف',
                        confirmButtonText: 'حسناً'
                    });
                    $(this).val('').trigger('change');
                    return;
                }
                
                row.data('product-id', productId);
                qtyInput.prop('disabled', false);
                distributionsBtn.prop('disabled', false);
                loadProductAvailability(productId, this);
            } else {
                qtyInput.prop('disabled', true);
                distributionsBtn.prop('disabled', true);
                row.removeData('product-id');
            }
        });
        
        updateFormState();
    });
    
    // التحقق من صحة النموذج قبل الإرسال
    $('#dispatchForm').on('submit', function(e) {
        e.preventDefault();
        
        if (!currentWarehouseId || !currentProjectUnitId) {
            Swal.fire({
                icon: 'error',
                title: 'بيانات ناقصة',
                text: 'يجب اختيار المخزن ووحدة المشروع',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        if ($('#itemsTable tbody tr').length === 0) {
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
            const productId = $(this).find('.product-select').val();
            const quantity = parseFloat($(this).find('.quantity-input').val()) || 0;
            const maxQty = parseFloat($(this).find('.quantity-input').attr('data-max')) || 0;
            const productName = $(this).find('.product-select option:selected').text().split('(')[0].trim();
            
            if (!productId) {
                hasErrors = true;
                errorMessages.push(`الصف ${index + 1}: يجب اختيار صنف`);
            }
            
            if (quantity <= 0) {
                hasErrors = true;
                errorMessages.push(`الصف ${index + 1}: الكمية يجب أن تكون أكبر من صفر`);
            }
            
            if (quantity > maxQty + 0.001) {
                hasErrors = true;
                errorMessages.push(`الصف ${index + 1}: الكمية تتجاوز الحد المتاح (${maxQty.toFixed(3)}) للصنف "${productName}"`);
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
        
        const itemCount = $('#itemsTable tbody tr').length;
        const totalQty = $('#totalQuantity').text();
        const projectUnitName = $('#project_unit_id option:selected').text();
        
        Swal.fire({
            title: 'تأكيد حفظ إذن الصرف',
            html: `
                <div class="text-start">
                    <p><strong>وحدة المشروع:</strong> ${projectUnitName}</p>
                    <p><strong>عدد الأصناف:</strong> ${itemCount}</p>
                    <p><strong>إجمالي الكمية:</strong> ${totalQty}</p>
                    <p class="text-muted"><small>سيتم خصم الكميات من المخزون العام</small></p>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، احفظ',
            cancelButtonText: 'مراجعة',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                prepareFormData();
                this.submit();
            }
        });
    });
});
function printModal() {
    if (!currentDistributionsModalData) {
        Swal.fire({
            icon: 'warning',
            title: 'لا توجد بيانات',
            text: 'لم يتم تحميل بيانات التوزيع بعد',
            confirmButtonText: 'حسناً'
        });
        return;
    }

    const data = currentDistributionsModalData;
    
    // حساب الإجماليات
    let totalRequested = 0;
    let totalAllocated = 0;
    let totalDispatched = 0;
    let totalReturned = 0;
    let totalAvailable = 0;

    data.distributions.forEach(dist => {
        totalRequested += dist.requested || 0;
        totalAllocated += dist.allocated || 0;
        totalDispatched += dist.dispatched || 0;
        totalReturned += dist.returned || 0;
        totalAvailable += dist.available || 0;
    });

    const receiptPercentage = totalRequested > 0 
        ? (totalAllocated / totalRequested * 100).toFixed(1) 
        : (totalAllocated > 0 ? '100.0' : '0.0');

    const userName = "<?php echo e(auth()->user()->name ?? 'غير معروف'); ?>";
    const printDate = new Date().toLocaleString('ar-EG', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });

    // بناء جدول الطباعة
    let tableRows = '';
    data.distributions.forEach(dist => {
        const netTransfer = (dist.transferred_in || 0) - (dist.transferred_out || 0);
        let transferDisplay = '0.000';
        if (netTransfer > 0.001) transferDisplay = `+${netTransfer.toFixed(3)}`;
        else if (netTransfer < -0.001) transferDisplay = netTransfer.toFixed(3);

        tableRows += `
            <tr>
                <td>${dist.unit_name}<br><small>${dist.project_name || ''}</small></td>
                <td class="text-center">${dist.requested.toFixed(3)}</td>
                <td class="text-center">${dist.allocated.toFixed(3)}</td>
                <td class="text-center">${dist.dispatched.toFixed(3)}</td>
                <td class="text-center">${dist.returned.toFixed(3)}</td>
                <td class="text-center">${transferDisplay}</td>
                <td class="text-center">${dist.available.toFixed(3)}</td>
                <td class="text-center">${dist.receipt_percentage.toFixed(1)}%</td>
            </tr>
        `;
    });

    const printContent = `
        <div style="font-family:Tahoma; text-align:right; padding:20px; max-width:800px; margin:0 auto;">
            <div style="text-align:center; border-bottom:3px solid #2c3e50; padding-bottom:15px; margin-bottom:20px;">
                <h1 style="color:#2c3e50; margin-bottom:10px;">تقرير تفاصيل توزيعات الصنف</h1>
                <h3 style="color:#3498db; margin-bottom:5px;">${data.productName || 'غير معروف'}</h3>
                <p style="color:#666;">${data.productBarcode ? `باركود: ${data.productBarcode}` : ''}</p>
            </div>
            
            <div style="background:#f8f9fa; padding:15px; margin:15px 0; border-radius:5px; border:1px solid #ddd;">
                <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:10px;">
                    <div style="text-align:center; padding:10px; background:#6c757d; color:white; border-radius:5px;">
                        <h4 style="margin:0 0 5px 0; font-size:14px;">المطلوب</h4>
                        <h3 style="margin:0; color:white;">${totalRequested.toFixed(3)}</h3>
                    </div>
                    <div style="text-align:center; padding:10px; background:#28a745; color:white; border-radius:5px;">
                        <h4 style="margin:0 0 5px 0; font-size:14px;">المستلم</h4>
                        <h3 style="margin:0; color:white;">${totalAllocated.toFixed(3)}</h3>
                    </div>
                    <div style="text-align:center; padding:10px; background:#007bff; color:white; border-radius:5px;">
                        <h4 style="margin:0 0 5px 0; font-size:14px;">المصروف</h4>
                        <h3 style="margin:0; color:white;">${totalDispatched.toFixed(3)}</h3>
                    </div>
                    <div style="text-align:center; padding:10px; background:#ffc107; color:white; border-radius:5px;">
                        <h4 style="margin:0 0 5px 0; font-size:14px;">المرتجع</h4>
                        <h3 style="margin:0; color:white;">${totalReturned.toFixed(3)}</h3>
                    </div>
                    <div style="text-align:center; padding:10px; background:#17a2b8; color:white; border-radius:5px;">
                        <h4 style="margin:0 0 5px 0; font-size:14px;">المتاح</h4>
                        <h3 style="margin:0; color:white;">${totalAvailable.toFixed(3)}</h3>
                    </div>
                </div>
                <p style="text-align:center; margin-top:10px; color:#666;">
                    <strong>نسبة الاستلام الكلية:</strong> ${receiptPercentage}%
                </p>
            </div>
            
            <div style="margin:20px 0;">
                <h3 style="color:#2c3e50; border-bottom:2px solid #3498db; padding-bottom:5px;">
                    تفاصيل التوزيع على الوحدات
                </h3>
                <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                    <thead>
                        <tr style="background-color:#2c3e50; color:white;">
                            <th style="padding:10px; border:1px solid #ddd;">الوحدة</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">المطلوب</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">المستلم</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">المصروف</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">المرتجع</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">تحول</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">المتاح</th>
                            <th style="padding:10px; border:1px solid #ddd; text-align:center;">الاستلام %</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${tableRows}
                    </tbody>
                </table>
            </div>
            
            <div style="text-align:center; margin-top:30px; color:#666; font-size:12px; border-top:1px solid #ddd; padding-top:15px;">
                <p style="margin:5px 0;">تم الطباعة بواسطة: <strong>${userName}</strong></p>
                <p style="margin:5px 0;">تاريخ الطباعة: <strong>${printDate}</strong></p>
                <p style="margin:5px 0;">نظام إدارة المخازن - تقرير توزيعات الصنف</p>
            </div>
        </div>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <title>تقرير توزيعات الصنف - ${data.productName || 'غير معروف'}</title>
            <style>
                @media print {
                    @page { 
                        size: A4 landscape;
                        margin: 10mm;
                    }
                    body { 
                        font-family: Tahoma, sans-serif; 
                        margin: 0;
                        -webkit-print-color-adjust: exact;
                        color-adjust: exact;
                    }
                    .no-print { display: none; }
                }
                body { padding: 10px; }
                table { font-size: 11px; }
                th { font-size: 12px; }
            </style>
        </head>
        <body>${printContent}</body>
        </html>
    `);
    
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
        setTimeout(() => {
            printWindow.close();
        }, 500);
    }, 500);
}
function printModalSimple() {
    if (!currentDistributionsModalData) {
        Swal.fire({
            icon: 'warning',
            title: 'لا توجد بيانات',
            text: 'لم يتم تحميل بيانات التوزيع بعد',
            confirmButtonText: 'حسناً'
        });
        return;
    }

    const data = currentDistributionsModalData;
    
    // حساب الإجماليات
    let totalAllocated = 0;
    let totalDispatched = 0;
    let totalReturned = 0;
    let totalTransferredIn = 0;
    let totalTransferredOut = 0;
    let totalAvailable = 0;

    data.distributions.forEach(dist => {
        totalAllocated += dist.allocated || 0;
        totalDispatched += dist.dispatched || 0;
        totalReturned += dist.returned || 0;
        totalTransferredIn += dist.transferred_in || 0;
        totalTransferredOut += dist.transferred_out || 0;
        totalAvailable += dist.available || 0;
    });

    const userName = "<?php echo e(auth()->user()->name ?? 'غير معروف'); ?>";
    const printDate = new Date().toLocaleString('ar-EG', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });

    const printContent = `
        <div style="font-family:Tahoma; text-align:right; padding:20px; max-width:800px; margin:0 auto;">
            <h2 style="color:#2c3e50; border-bottom:2px solid #3498db; padding-bottom:10px; text-align:center;">
                ملخص توزيعات الصنف
            </h2>
            
            <div style="background:#f8f9fa; padding:15px; margin:15px 0; border-radius:5px; border:1px solid #ddd;">
                <h3 style="margin-top:0; color:#2c3e50;">${data.productName || 'غير معروف'}</h3>
                <p style="margin:5px 0;"><strong>باركود:</strong> ${data.productBarcode || 'غير محدد'}</p>
            </div>
            
            <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:15px; margin:20px 0;">
                <div style="text-align:center; padding:15px; border:2px solid #28a745; border-radius:8px; background-color:#f8f9fa;">
                    <h4 style="color:#28a745; margin-bottom:10px;">المخصص</h4>
                    <h3 style="color:#28a745; margin:0;">${totalAllocated.toFixed(3)}</h3>
                </div>
                <div style="text-align:center; padding:15px; border:2px solid #007bff; border-radius:8px; background-color:#f8f9fa;">
                    <h4 style="color:#007bff; margin-bottom:10px;">المصروف</h4>
                    <h3 style="color:#007bff; margin:0;">${totalDispatched.toFixed(3)}</h3>
                </div>
                <div style="text-align:center; padding:15px; border:2px solid #ffc107; border-radius:8px; background-color:#f8f9fa;">
                    <h4 style="color:#ffc107; margin-bottom:10px;">المرتجع</h4>
                    <h3 style="color:#ffc107; margin:0;">${totalReturned.toFixed(3)}</h3>
                </div>
                <div style="text-align:center; padding:15px; border:2px solid #17a2b8; border-radius:8px; background-color:#f8f9fa;">
                    <h4 style="color:#17a2b8; margin-bottom:10px;">المتاح</h4>
                    <h3 style="color:#17a2b8; margin:0;">${totalAvailable.toFixed(3)}</h3>
                </div>
            </div>
            
            <div style="margin:30px 0; padding:15px; background-color:#f0f8ff; border-radius:5px; border:1px solid #cce5ff;">
                <h4 style="color:#004085; margin-top:0;">معلومات التقرير:</h4>
                <p style="margin:5px 0;"><strong>عدد الوحدات:</strong> ${data.distributions.length}</p>
                <p style="margin:5px 0;"><strong>الكمية المستخدمة:</strong> ${(totalAllocated - totalAvailable).toFixed(3)}</p>
                <p style="margin:5px 0;"><strong>نسبة الاستخدام:</strong> ${totalAllocated > 0 ? ((totalAllocated - totalAvailable) / totalAllocated * 100).toFixed(1) : 0}%</p>
            </div>
            
            <div style="text-align:center; margin-top:30px; color:#666; font-size:12px; border-top:1px solid #ddd; padding-top:15px;">
                <p style="margin:5px 0;">تم الطباعة بواسطة: <strong>${userName}</strong></p>
                <p style="margin:5px 0;">تاريخ الطباعة: <strong>${printDate}</strong></p>
                <p style="margin:5px 0;">نظام إدارة المخازن - تقرير توزيعات الصنف</p>
            </div>
        </div>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <title>ملخص التوزيع - ${data.productName || 'الصنف'}</title>
            <style>
                @media print {
                    @page { 
                        size: A4 portrait;
                        margin: 15mm;
                    }
                    body { 
                        font-family: Tahoma, sans-serif; 
                        margin: 0;
                        -webkit-print-color-adjust: exact;
                        color-adjust: exact;
                    }
                    .no-print { display: none; }
                }
                body { padding: 20px; }
            </style>
        </head>
        <body>${printContent}</body>
        </html>
    `);
    
    printWindow.document.close();
    
    // تأخير الطباعة قليلاً لضمان تحميل المحتوى
    setTimeout(() => {
        printWindow.print();
        // إغلاق النافذة بعد الطباعة
        setTimeout(() => {
            printWindow.close();
        }, 500);
    }, 500);
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_dispatches/create.blade.php ENDPATH**/ ?>