
<?php $__env->startSection('title', 'إنشاء طلب مواد جديد'); ?>
<?php $__env->startSection('content'); ?>
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%) !important;">
            <h4 class="mb-0"><i class="fas fa-file-alt me-2"></i>إنشاء طلب مواد جديد</h4>
        </div>
        <div class="card-body">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <form action="<?php echo e(route('purchase_requests.store')); ?>" method="POST" id="purchaseRequestForm">
                <?php echo csrf_field(); ?>

                <!-- الجزء العلوي -->
                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold"><i class="fas fa-warehouse me-1"></i>المخزن <span class="text-danger">*</span></label>
                        <select name="warehouse_id" class="form-select select2 warehouse-select" required>
                            <option value="">اختر المخزن</option>
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>" <?php echo e(old('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                    <?php echo e($warehouse->name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold"><i class="fas fa-calendar-day me-1"></i>تاريخ الطلب</label>
                        <input type="date" name="request_date" class="form-control bg-light" value="<?php echo e(old('request_date', date('Y-m-d'))); ?>" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-hashtag me-1"></i>رقم المراسلة</label>
                        <input type="text" name="reference_number" class="form-control" value="<?php echo e(old('reference_number')); ?>" placeholder="رقم المراسلة">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-user-tie me-1"></i>المهندس (طالب التوريد)</label>
                        <input type="text" name="purchasing_officer" class="form-control bg-light" value="<?php echo e(old('purchasing_officer')); ?>" placeholder="المهندس المسئول">
                    </div>
                </div>
                <div class="row g-3 mb-2">
                    <div class="col-md-8 mx-auto">
                        <textarea name="notes" rows="2" class="form-control bg-light" placeholder="ملاحظات عامة..."><?php echo e(old('notes')); ?></textarea>
                    </div>
                </div>

                <!-- جدول المنتجات -->
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;">
                        <h5 class="mb-0"><i class="fas fa-boxes me-2"></i>المنتجات المطلوبة</h5>
                        <button type="button" class="btn btn-light btn-sm" id="addProduct" style="border-radius: 20px; font-weight: bold;">
                            <i class="fas fa-plus-circle me-1"></i>إضافة صنف جديد
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <select id="categoryFilter" class="form-select">
                                    <option value="">جميع الفئات</option>
                                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($category->id); ?>"><?php echo e($category->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="globalSearch" class="form-control" placeholder="بحث عام في الأصناف...">
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="productsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="2%">#</th>
                                        <th width="28%"><i class="fas fa-cube me-1"></i>الصنف</th>
                                        <th width="12%"><i class="fas fa-barcode me-1"></i>الباركود</th>
                                        <th width="8%"><i class="fas fa-ruler me-1"></i>الوحدة</th>
                                        <th width="10%"><i class="fas fa-box me-1"></i>الرصيد</th>
                                        <th width="10%"><i class="fas fa-sort-amount-up me-1"></i>الكمية</th>
                                        <th width="15%"><i class="fas fa-project-diagram me-1"></i>التوزيع</th>
                                        <th width="13%"><i class="fas fa-comment me-1"></i>ملاحظات</th>
                                        <th width="2%"><i class="fas fa-tools me-1"></i></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <div id="noProductsMessage" class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>اضغط على "إضافة صنف جديد" لبدء الإدخال
                        </div>

                        <!-- حالة التوزيع -->
                        <div id="validationStatus" class="d-none mt-3"></div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg px-5 d-none">حفظ طلب المواد</button>
                    <button type="button" id="validateAndSubmit" class="btn btn-secondary btn-lg px-5" disabled>
                        <i class="fas fa-plus-circle me-2"></i>أضف أصناف أولاً
                    </button>
                    <a href="<?php echo e(route('purchase_requests.index')); ?>" class="btn btn-outline-secondary btn-lg px-5">
                        <i class="fas fa-times-circle me-2"></i>إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Template للصف الجديد -->
<template id="productRowTemplate">
    <tr class="product-row">
        <td class="row-number text-center fw-bold"></td>
        <td>
            <select name="product_ids[]" class="form-select product-select2" required style="width:100%">
                <option value="">اختر الصنف...</option>
                <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $barcodes = is_array($p->barcodes) ? implode(' ', $p->barcodes) : $p->barcodes;
                        $searchText = $p->name . ' ' . $barcodes;
                    ?>
                    <option value="<?php echo e($p->id); ?>"
                            data-barcodes="<?php echo e($barcodes); ?>"
                            data-unit="<?php echo e($p->unit ?? 'غير محدد'); ?>"
                            data-category-id="<?php echo e($p->category_id); ?>"
                            data-search="<?php echo e(strtolower($searchText)); ?>">
                        <?php echo e($p->name); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </td>
        <td class="barcodes-cell text-center">-</td>
        <td class="unit-cell text-center">-</td>
        <td class="stock-cell text-center"><span class="text-muted">اختر المخزن</span></td>
        <td>
            <input type="number" name="quantities[]" class="form-control text-center quantity-input"
                   min="0.001" step="0.001" value="1" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-primary btn-sm open-allocation-modal">
                <i class="fas fa-project-diagram me-1"></i>توزيع
                <span class="badge bg-success allocated-badge d-none">0</span>
            </button>
            <input type="hidden" name="allocations_raw[]" class="allocation-data" value="">
        </td>
        <td>
            <input type="text" name="item_notes[]" class="form-control" placeholder="ملاحظات">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm remove-row">
                <i class="fas fa-trash-alt"></i>
            </button>
        </td>
    </tr>
</template>

<!-- Modal التوزيع -->
<div class="modal fade" id="allocationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;">
                <h5 class="modal-title"><i class="fas fa-project-diagram me-2"></i>توزيع الكمية على وحدات المشروع</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3 text-center" style="background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%); border: none;">
                    <div class="row">
                        <div class="col-4"><i class="fas fa-sort-amount-up me-1"></i><strong>المطلوب:</strong> <span id="modal-total-qty" class="fw-bold">0</span></div>
                        <div class="col-4"><i class="fas fa-check-circle me-1"></i><strong>موزع:</strong> <span id="modal-allocated" class="fw-bold">0</span></div>
                        <div class="col-4"><i class="fas fa-clock me-1"></i><strong>متبقي:</strong> <span id="modal-remaining" class="fw-bold text-danger">0</span></div>
                    </div>
                </div>
                <div id="allocationError" class="alert alert-danger d-none text-center">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>خطأ:</strong> يجب توزيع الكمية كاملة بالضبط (لا أقل ولا أكثر)
                </div>
                <table class="table table-bordered" id="allocationTable">
                    <thead class="table-light">
                        <tr>
                            <th width="45%"><i class="fas fa-building me-1"></i>الوحدة</th>
                            <th width="20%"><i class="fas fa-sort-amount-up me-1"></i>الكمية</th>
                            <th width="30%"><i class="fas fa-comment me-1"></i>ملاحظة</th>
                            <th width="5%"><i class="fas fa-tools me-1"></i></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <button type="button" class="btn btn-outline-success btn-sm" id="addAllocationRow">
                    <i class="fas fa-plus-circle me-1"></i>إضافة وحدة
                </button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="saveAllocation" disabled>
                    <i class="fas fa-save me-2"></i>حفظ التوزيع
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>إغلاق
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    /* ===== تحسينات عامة ===== */
    .card {
        border-radius: 15px !important;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important;
    }
    
    .card-body {
        background: #f8f9fa;
    }
    
    /* ===== تحسينات الباركود ===== */
    .barcodes-cell {
        font-family: 'Courier New', monospace;
        font-weight: bold;
        color: #2d7d46 !important;
        background: #e8f5e9 !important;
        border-radius: 5px;
        letter-spacing: 1px;
        padding: 5px 10px !important;
        font-size: 13px;
    }
    
    /* ===== تحسينات الأزرار ===== */
    #addProduct {
        transition: all 0.3s ease;
        box-shadow: 0 2px 10px rgba(255,255,255,0.3);
    }
    
    #addProduct:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(255,255,255,0.4);
    }
    
    .open-allocation-modal {
        transition: all 0.3s ease;
        border-radius: 20px !important;
        padding: 5px 15px !important;
    }
    
    .open-allocation-modal:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
    }
    
    /* ===== تحسينات الجدول ===== */
    #productsTable th {
        font-size: 13px;
        text-align: center;
        vertical-align: middle;
        padding: 10px 5px;
    }
    
    #productsTable td {
        vertical-align: middle;
        padding: 8px 5px;
    }
    
    #productsTable tbody tr {
        transition: all 0.3s ease;
    }
    
    #productsTable tbody tr:hover {
        background-color: rgba(102, 126, 234, 0.05) !important;
        transform: scale(1.002);
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    /* ===== تحسينات المدخلات ===== */
    .quantity-input {
        border-radius: 10px !important;
        border: 2px solid #e0e0e0 !important;
        transition: all 0.3s ease;
        font-weight: bold;
        color: #333;
    }
    
    .quantity-input:focus {
        border-color: #667eea !important;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
    }
    
    .quantity-input:hover {
        border-color: #764ba2 !important;
    }
    
    .form-control {
        border-radius: 10px !important;
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        border-color: #667eea !important;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
    }
    
    /* ===== تحسينات التوزيع ===== */
    .allocated-badge {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
        font-size: 0.7rem;
        padding: 4px 8px !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
    }
    
    /* ===== تلوين الصفوف ===== */
    .row-not-allocated {
        background: linear-gradient(90deg, #fff3cd 0%, #ffeaa7 100%) !important;
        border-left: 4px solid #ffc107 !important;
        transition: all 0.3s ease;
    }
    
    .row-allocated {
        background: linear-gradient(90deg, #d4edda 0%, #a8e6cf 100%) !important;
        border-left: 4px solid #28a745 !important;
        transition: all 0.3s ease;
    }
    
    .required-badge {
        animation: pulse 1.5s infinite;
        font-size: 14px;
        padding: 4px 8px;
        background: linear-gradient(135deg, #dc3545 0%, #ff6b6b 100%) !important;
        box-shadow: 0 2px 10px rgba(220, 53, 69, 0.4);
        border-radius: 12px !important;
    }
    
    @keyframes pulse {
        0%, 100% { 
            transform: scale(1);
            opacity: 1;
        }
        50% { 
            transform: scale(1.15);
            opacity: 0.8;
        }
    }
    
    /* ===== تحسينات زر الحفظ ===== */
    #validateAndSubmit {
        border-radius: 50px !important;
        padding: 12px 40px !important;
        font-weight: bold !important;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    #validateAndSubmit:not(:disabled):hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 25px rgba(40, 167, 69, 0.4);
    }
    
    #validateAndSubmit:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    #validateAndSubmit.btn-success {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
        border: none !important;
    }
    
    #validateAndSubmit.btn-warning {
        background: linear-gradient(135deg, #ffc107 0%, #f39c12 100%) !important;
        border: none !important;
        color: #333 !important;
    }
    
    #validateAndSubmit.btn-secondary {
        background: linear-gradient(135deg, #6c757d 0%, #495057 100%) !important;
        border: none !important;
    }
    
    /* ===== تحسينات أزرار الإلغاء ===== */
    .btn-outline-secondary {
        border-radius: 50px !important;
        padding: 12px 40px !important;
        font-weight: bold !important;
        transition: all 0.3s ease;
    }
    
    .btn-outline-secondary:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 25px rgba(108, 117, 125, 0.3);
    }
    
    /* ===== تحسينات المودال ===== */
    .modal-content {
        border-radius: 20px !important;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }
    
    .modal-header {
        border-bottom: none !important;
        padding: 20px 25px;
    }
    
    .modal-footer {
        border-top: none !important;
        padding: 20px 25px;
        background: #f8f9fa;
    }
    
    /* ===== تحسينات الـ Select2 ===== */
    .select2-container--default .select2-selection--single {
        border-radius: 10px !important;
        border: 2px solid #e0e0e0 !important;
        height: 38px !important;
        transition: all 0.3s ease;
    }
    
    .select2-container--default .select2-selection--single:hover {
        border-color: #764ba2 !important;
    }
    
    .select2-container--default .select2-selection--single:focus {
        border-color: #667eea !important;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        color: #333 !important;
        font-weight: 500;
    }
    
    .select2-dropdown {
        border-radius: 10px !important;
        border: 2px solid #667eea !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    /* ===== تحسينات الـ Badge ===== */
    .badge {
        font-weight: 600 !important;
        letter-spacing: 0.5px;
    }
    
    /* ===== تحسينات الـ Alert ===== */
    .alert-info {
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%) !important;
        border: none !important;
        border-radius: 15px !important;
        color: #0d47a1 !important;
    }
    
    .alert-warning {
        background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%) !important;
        border: none !important;
        border-radius: 15px !important;
        color: #e65100 !important;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%) !important;
        border: none !important;
        border-radius: 15px !important;
        color: #1b5e20 !important;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, #fbe9e7 0%, #ffcdd2 100%) !important;
        border: none !important;
        border-radius: 15px !important;
    }
    
    /* ===== تحسينات الأيقونات ===== */
    .fas {
        transition: all 0.3s ease;
    }
    
    .btn:hover .fas {
        transform: scale(1.1);
    }
    
    /* ===== تحسينات التمرير ===== */
    .table-responsive::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }
    
    .table-responsive::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    .table-responsive::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 10px;
    }
    
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #764ba2;
    }
    
    /* ===== تحسينات الحقول ===== */
    textarea {
        border-radius: 12px !important;
        transition: all 0.3s ease;
    }
    
    textarea:focus {
        border-color: #667eea !important;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25) !important;
    }
    
    /* ===== تحسينات رقمية ===== */
    .row-number {
        font-size: 16px;
        color: #764ba2;
        font-weight: bold;
    }
    
    /* ===== تحسينات خلية الرصيد ===== */
    .stock-cell {
        font-weight: bold;
        color: #2d7d46;
        background: rgba(40, 167, 69, 0.1) !important;
        border-radius: 8px !important;
        padding: 5px 10px !important;
    }
    
    /* ===== تحسينات خلية الوحدة ===== */
    .unit-cell {
        font-weight: 600;
        color: #6c757d;
        background: rgba(108, 117, 125, 0.1) !important;
        border-radius: 8px !important;
        padding: 5px 10px !important;
    }
    
    /* ===== تأثيرات خلفية ===== */
    .card-header {
        position: relative;
        overflow: hidden;
    }
    
    .card-header::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: shimmer 3s infinite;
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
        100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
    }
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script>
$(document).ready(function () {
    let currentRow = null;
    let currentWarehouseId = null;
    const allocationModal = new bootstrap.Modal('#allocationModal');

    function updateRowNumbers() {
        $('#productsTable tbody tr').each(function(i) {
            $(this).find('.row-number').text(i + 1);
        });
        $('#noProductsMessage').toggle($('#productsTable tbody tr').length === 0);
        validateAllProducts();
    }

    function addProductRow() {
        const tpl = $('#productRowTemplate')[0].content.cloneNode(true);
        $('#productsTable tbody').append(tpl);
        const $newRow = $('#productsTable tbody tr:last');

        $newRow.find('.product-select2').select2({
            width: '100%',
            dir: 'rtl',
            placeholder: 'ابحث بالاسم أو الباركود...',
            allowClear: true,
            matcher: function(params, data) {
                if ($.trim(params.term) === '') return data;
                const term = params.term.toLowerCase();
                const searchText = $(data.element).data('search') || data.text.toLowerCase();
                return searchText.includes(term) ? data : null;
            }
        }).on('select2:select', function (e) {
            const $option = $(e.params.data.element);
            const $row = $(this).closest('tr');
            $row.find('.barcodes-cell').text($option.data('barcodes') || '-');
            $row.find('.unit-cell').text($option.data('unit') || '-');
            updateStock($row);
            setTimeout(validateAllProducts, 300);
        }).on('select2:clear', function() {
            const $row = $(this).closest('tr');
            $row.find('.barcodes-cell').text('-');
            $row.find('.unit-cell').text('-');
            $row.find('.stock-cell').html('<span class="text-muted">اختر المخزن</span>');
            $row.find('.allocation-data').val('');
            $row.find('.allocated-badge').addClass('d-none');
            setTimeout(validateAllProducts, 300);
        });

        updateRowNumbers();
    }

    function updateStock($row) {
        const productId = $row.find('.product-select2').val();
        const $stockCell = $row.find('.stock-cell');
        if (!productId || !currentWarehouseId) {
            $stockCell.html('<span class="text-muted">اختر المخزن</span>');
            return;
        }
        
        $.ajax({
            url: '<?php echo e(route("get.product.stock")); ?>',
            method: 'GET',
            data: { product_id: productId, warehouse_id: currentWarehouseId },
            success: function(res) {
                $stockCell.text(parseFloat(res.stock).toFixed(3));
            },
            error: function() {
                $stockCell.html('<span class="text-danger">خطأ</span>');
            }
        });
    }

    function validateAllProducts() {
        let allValid = true;
        let hasProducts = false;
        let invalidCount = 0;
        let totalProducts = 0;
        
        $('#productsTable tbody tr').each(function() {
            const $row = $(this);
            const productSelect = $row.find('.product-select2').val();
            
            if (productSelect && productSelect !== '') {
                hasProducts = true;
                totalProducts++;
                const allocations = $row.find('.allocation-data').val();
                
                if (!allocations || allocations === '[]' || allocations === '') {
                    allValid = false;
                    invalidCount++;
                    $row.removeClass('row-allocated').addClass('row-not-allocated');
                    
                    if ($row.find('.required-badge').length === 0) {
                        $row.find('td:first').append('<span class="badge bg-danger ms-2 required-badge">!</span>');
                    }
                } else {
                    $row.removeClass('row-not-allocated').addClass('row-allocated');
                    $row.find('.required-badge').remove();
                }
            } else {
                $row.removeClass('row-not-allocated row-allocated');
                $row.find('.required-badge').remove();
            }
        });
        
        const $submitBtn = $('#validateAndSubmit');
        const $statusDiv = $('#validationStatus');
        
        if (hasProducts && !allValid) {
            $submitBtn.prop('disabled', true);
            $submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i>انتظر التوزيع الكامل');
            $submitBtn.removeClass('btn-success btn-secondary').addClass('btn-warning');
            
            $statusDiv.removeClass('d-none').html(`
                <div class="alert alert-warning mb-0">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>تنبيه:</strong> هناك <span class="badge bg-danger">${invalidCount}</span> صنف/أصناف غير موزعة من أصل ${totalProducts}. 
                    يرجى توزيع الكميات على وحدات المشروع.
                </div>
            `);
        } else if (hasProducts && allValid) {
            $submitBtn.prop('disabled', false);
            $submitBtn.html('<i class="fas fa-check-circle me-2"></i>التحقق من التوزيع وحفظ الطلب');
            $submitBtn.removeClass('btn-warning btn-secondary').addClass('btn-success');
            
            $statusDiv.removeClass('d-none').html(`
                <div class="alert alert-success mb-0">
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>تم التوزيع:</strong> جميع الأصناف (${totalProducts}) موزعة بشكل صحيح. 
                    يمكنك الآن حفظ الطلب.
                </div>
            `);
        } else {
            $submitBtn.prop('disabled', true);
            $submitBtn.html('<i class="fas fa-plus-circle me-2"></i>أضف أصناف أولاً');
            $submitBtn.removeClass('btn-success btn-warning').addClass('btn-secondary');
            $statusDiv.addClass('d-none').html('');
        }
    }

    function addAllocationRow(data = {}) {
        const row = `
            <tr>
                <td>
                    <select class="form-select alloc-unit-select" style="width:100%">
                        <option value="">اختر الوحدة...</option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control text-center alloc-qty" min="0.001" step="0.001"
                           value="${data.quantity || ''}" placeholder="0.000">
                </td>
                <td>
                    <input type="text" class="form-control alloc-note" value="${data.notes || ''}">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-allocation-row">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            </tr>`;
        $('#allocationTable tbody').append(row);

        const $select = $('#allocationTable tbody tr:last .alloc-unit-select');
        loadUnitsForSelect($select, data.project_unit_id);
    }

    function loadUnitsForSelect($select, selectedId = null) {
        const selectedUnitsInOtherRows = $('#allocationTable .alloc-unit-select')
            .not($select)
            .map(function() { return $(this).val(); })
            .get()
            .filter(Boolean);

        $.ajax({
            url: '<?php echo e(route("purchase_requests.project_units")); ?>',
            method: 'GET',
            data: { warehouse_id: currentWarehouseId },
            success: function(units) {
                let options = '<option value="">اختر الوحدة...</option>';

                units.forEach(u => {
                    const name = u.warehouse ? `${u.unit_name} (${u.warehouse.name})` : u.unit_name;
                    const unitId = String(u.id);

                    const isDisabled = selectedUnitsInOtherRows.includes(unitId);
                    const disabledAttr = isDisabled ? 'disabled style="color:#999;"' : '';

                    options += `<option value="${unitId}" ${disabledAttr}>${name}</option>`;
                });

                $select.html(options);

                $select.select2({
                    width: '100%',
                    dir: 'rtl',
                    placeholder: 'اكتب للبحث في الوحدات...',
                    dropdownParent: $('#allocationModal'),
                    matcher: function(params, data) {
                        if ($.trim(params.term) === '') return data;
                        const term = params.term.toLowerCase();
                        const text = (data.text || '').toLowerCase();
                        return text.includes(term) ? data : null;
                    }
                });

                if (selectedId) {
                    $select.val(selectedId).trigger('change');
                }
            },
            error: function() {
                $select.html('<option value="">فشل تحميل الوحدات</option>');
            }
        });
    }

    function updateModalSummary() {
        const total = parseFloat($('#modal-total-qty').text()) || 0;
        let allocated = 0;
        $('.alloc-qty').each(function() { 
            allocated += parseFloat($(this).val()) || 0; 
        });

        $('#modal-allocated').text(allocated.toFixed(3));
        const remaining = total - allocated;
        $('#modal-remaining').text(remaining.toFixed(3));

        const diff = Math.abs(remaining);
        const $error = $('#allocationError');
        const $save = $('#saveAllocation');

        if (diff < 0.001) {
            $error.addClass('d-none');
            $save.prop('disabled', false);
            $save.html('<i class="fas fa-save me-2"></i>حفظ التوزيع');
        } else if (allocated > total) {
            $error.removeClass('d-none').html('<i class="fas fa-exclamation-circle me-2"></i><strong>خطأ:</strong> الكمية الموزعة أكبر من المطلوب!');
            $save.prop('disabled', true);
            $save.html('<i class="fas fa-exclamation-triangle me-2"></i>كمية زائدة');
        } else {
            $error.addClass('d-none');
            $save.prop('disabled', false);
            $save.html('<i class="fas fa-save me-2"></i>حفظ التوزيع');
        }
    }

    // Events
    $('#addProduct').click(addProductRow);

    $(document).on('click', '.remove-row', function() {
        const $row = $(this).closest('tr');
        const hasProduct = $row.find('.product-select2').val() && $row.find('.product-select2').val() !== '';
        
        if (hasProduct) {
            if (!confirm('هل أنت متأكد من حذف هذا الصنف؟')) {
                return;
            }
        }
        
        if ($('#productsTable tbody tr').length <= 1) {
            $row.find('.product-select2').val(null).trigger('change');
            $row.find('.barcodes-cell').text('-');
            $row.find('.unit-cell').text('-');
            $row.find('.stock-cell').html('<span class="text-muted">اختر المخزن</span>');
            $row.find('.allocation-data').val('');
            $row.find('.allocated-badge').addClass('d-none');
            $row.removeClass('row-not-allocated row-allocated');
            $row.find('.required-badge').remove();
            updateRowNumbers();
            return;
        }
        
        $row.remove();
        updateRowNumbers();
    });

    $('.warehouse-select').on('change', function() {
        currentWarehouseId = $(this).val();
        $('#productsTable tbody tr').each(function() {
            $(this).find('.allocation-data').val('');
            $(this).find('.allocated-badge').addClass('d-none');
            $(this).removeClass('row-allocated row-not-allocated');
            $(this).find('.required-badge').remove();
            updateStock($(this));
        });
        setTimeout(validateAllProducts, 300);
    });

    $(document).on('change', '.quantity-input', function() {
        const $row = $(this).closest('tr');
        const allocations = $row.find('.allocation-data').val();
        if (allocations && allocations !== '[]' && allocations !== '') {
            if (confirm('⚠️ تغيير الكمية سيؤدي إلى إلغاء التوزيع الحالي. هل تريد المتابعة؟')) {
                $row.find('.allocation-data').val('');
                $row.find('.allocated-badge').addClass('d-none');
                $row.removeClass('row-allocated');
                validateAllProducts();
            }
        }
    });

    $('#globalSearch').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('#productsTable tbody tr').each(function() {
            const $row = $(this);
            const productName = $row.find('.product-select2 option:selected').text().toLowerCase();
            const barcodes = $row.find('.barcodes-cell').text().toLowerCase();
            const match = productName.includes(searchTerm) || barcodes.includes(searchTerm);
            $row.toggle(match);
        });
    });

    $('#categoryFilter').on('change', function() {
        const categoryId = $(this).val();
        $('#productsTable tbody tr').each(function() {
            const $select = $(this).find('.product-select2');
            if (categoryId) {
                $select.find('option').each(function() {
                    const $opt = $(this);
                    if ($opt.val() && $opt.data('category-id') != categoryId) {
                        $opt.hide();
                    } else {
                        $opt.show();
                    }
                });
                if ($select.val()) {
                    const $selected = $select.find('option:selected');
                    if ($selected.data('category-id') != categoryId) {
                        $select.val(null).trigger('change');
                        const $row = $(this);
                        $row.find('.barcodes-cell').text('-');
                        $row.find('.unit-cell').text('-');
                        $row.find('.stock-cell').html('<span class="text-muted">اختر المخزن</span>');
                    }
                }
            } else {
                $select.find('option').show();
            }
            $select.trigger('change.select2');
        });
        setTimeout(validateAllProducts, 300);
    });

    $(document).on('click', '.open-allocation-modal', function () {
        if (!currentWarehouseId) {
            alert('⚠️ يرجى اختيار المخزن أولاً');
            return;
        }
        currentRow = $(this).closest('tr');
        const totalQty = parseFloat(currentRow.find('.quantity-input').val()) || 0;
        if (totalQty <= 0) {
            alert('⚠️ الكمية يجب أن تكون أكبر من صفر');
            return;
        }

        $('#modal-total-qty').text(totalQty.toFixed(3));
        $('#allocationTable tbody').empty();
        $('#allocationError').addClass('d-none');
        $('#saveAllocation').prop('disabled', true);
        $('#saveAllocation').html('<i class="fas fa-spinner fa-spin me-2"></i>جاري التحقق...');

        const saved = currentRow.find('.allocation-data').val();
        if (saved && saved !== '' && saved !== '[]') {
            try {
                JSON.parse(saved).forEach(alloc => addAllocationRow(alloc));
            } catch(e) { 
                addAllocationRow(); 
            }
        } else {
            addAllocationRow();
        }

        updateModalSummary();
        allocationModal.show();
    });

    $('#addAllocationRow').click(function() {
        addAllocationRow();
        updateModalSummary();
    });

    $(document).on('click', '.remove-allocation-row', function() {
        $(this).closest('tr').remove();
        updateModalSummary();
    });

    $(document).on('input', '.alloc-qty', updateModalSummary);

    $('#saveAllocation').click(function() {
        const totalQty = parseFloat($('#modal-total-qty').text());
        let totalAllocated = 0;
        const allocations = [];

        $('#allocationTable tbody tr').each(function() {
            const unitId = $(this).find('.alloc-unit-select').val();
            const qty = parseFloat($(this).find('.alloc-qty').val()) || 0;
            if (unitId && qty > 0) {
                allocations.push({ 
                    project_unit_id: unitId, 
                    quantity: qty, 
                    notes: $(this).find('.alloc-note').val() 
                });
                totalAllocated += qty;
            }
        });

        if (allocations.length === 0) {
            alert('⚠️ يجب إضافة وحدة واحدة على الأقل');
            return;
        }

        if (Math.abs(totalAllocated - totalQty) > 0.001) {
            alert('⚠️ يجب توزيع الكمية كاملة بالضبط (المطلوب: ' + totalQty.toFixed(3) + '، الموزع: ' + totalAllocated.toFixed(3) + ')');
            return;
        }

        currentRow.find('.allocation-data').val(JSON.stringify(allocations));
        const $badge = currentRow.find('.allocated-badge');
        $badge.text(totalAllocated.toFixed(3)).removeClass('d-none');
        
        allocationModal.hide();
        validateAllProducts();
    });

    $('#allocationModal').on('hidden.bs.modal', function() {
        validateAllProducts();
    });

    $('#validateAndSubmit').click(function(e) {
        e.preventDefault();
        
        validateAllProducts();
        
        if ($(this).prop('disabled')) {
            alert('⚠️ لا يمكن حفظ الطلب حتى يتم توزيع جميع الأصناف');
            return false;
        }
        
        $('input[name^="allocations["]').remove();
        $('input[name="allocations_raw[]"]').each(function(idx) {
            const val = $(this).val();
            if (val && val !== '[]') {
                JSON.parse(val).forEach((a, i) => {
                    $('<input>').attr({
                        type: 'hidden',
                        name: `allocations[${idx}][${i}][project_unit_id]`,
                        value: a.project_unit_id
                    }).appendTo('form');
                    $('<input>').attr({
                        type: 'hidden',
                        name: `allocations[${idx}][${i}][quantity]`,
                        value: a.quantity
                    }).appendTo('form');
                    $('<input>').attr({
                        type: 'hidden',
                        name: `allocations[${idx}][${i}][notes]`,
                        value: a.notes || ''
                    }).appendTo('form');
                });
            }
        });
        $('input[name="allocations_raw[]"]').remove();
        
        $('#purchaseRequestForm')[0].submit();
    });

    // =============================================
    // التهيئة - لا نضيف أي صف تلقائياً
    // =============================================
    $('#validateAndSubmit').prop('disabled', true);
    $('#validateAndSubmit').html('<i class="fas fa-plus-circle me-2"></i>أضف أصناف أولاً');
    $('#noProductsMessage').show();
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/purchase_requests/create.blade.php ENDPATH**/ ?>