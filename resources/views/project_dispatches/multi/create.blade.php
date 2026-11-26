@extends('layouts.app')

@section('title', 'إنشاء إذن صرف مجمع - وحدات متعددة')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0">إنشاء إذن صرف مجمع (وحدات متعددة)</h4>
        </div>
        <div class="card-body">
            @include('partials.alerts')
            <form action="{{ route('project-multi-dispatches.store') }}" method="POST" id="multiDispatchForm">
                @csrf

                <!-- المعلومات الأساسية -->
                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">المخزن <span class="text-danger">*</span></label>
                        <select name="warehouse_id" id="warehouse_id" class="form-select select2 warehouse-select" required>
                            <option value="">اختر المخزن</option>
                            @foreach ($userWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">تاريخ الصرف</label>
                        <input type="date" name="dispatch_date" class="form-control bg-light" 
                               value="{{ old('dispatch_date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">اسم المقاول / الجهة المستلمة</label>
                        <input type="text" name="contractor_name" class="form-control" 
                               value="{{ old('contractor_name') }}" placeholder="اسم المقاول أو الجهة المستلمة">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-12">
                        <textarea name="notes" rows="2" class="form-control bg-light" 
                                  placeholder="ملاحظات عامة على إذن الصرف...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <!-- جدول الأصناف المصروفة -->
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">الأصناف المصروفة (متعدد الوحدات)</h5>
                        <button type="button" class="btn btn-light btn-sm" id="addProduct">
                            <i class="fas fa-plus me-1"></i> إضافة صنف جديد
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="productsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="text-center" width="4%">#</th>
                                        <th class="text-center" width="25%">الصنف</th>
                                        <th class="text-center" width="12%">الباركود</th>
                                        <th class="text-center" width="9%">الوحدة</th>
                                        <th class="text-center" width="10%">الكمية الإجمالية</th>
                                        <th class="text-center" width="22%">التوزيع على الوحدات</th>
                                        <th class="text-center" width="16%">ملاحظات</th>
                                        <th class="text-center" width="2%">إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <div id="noProductsMessage" class="alert alert-info text-center">
                            <i class="fas fa-box-open fa-2x mb-2"></i><br>
                            اضغط على "إضافة صنف جديد" لبدء الإدخال
                        </div>
                    </div>
                </div>

                <!-- ملخص الإذن -->
                <div class="card border-secondary mt-3">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i> ملخص إذن الصرف</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="alert alert-light border">
                                    <h6 class="mb-1">عدد الأصناف</h6>
                                    <h3 id="totalProductsCount" class="mb-0 text-primary">0</h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="alert alert-light border">
                                    <h6 class="mb-1">إجمالي الكمية</h6>
                                    <h3 id="totalQuantity" class="mb-0 text-success">0.000</h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="alert alert-light border">
                                    <h6 class="mb-1">إجمالي التوزيعات</h6>
                                    <h3 id="totalDistributionsCount" class="mb-0 text-info">0</h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="alert alert-light border">
                                    <h6 class="mb-1">الحالة</h6>
                                    <h3 id="statusBadge" class="mb-0">
                                        <span class="badge bg-secondary">غير جاهز</span>
                                    </h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- أزرار الحفظ -->
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg px-5" id="submitBtn" disabled>
                        <i class="fas fa-save me-2"></i> حفظ إذن الصرف المجمع
                    </button>
                    <a href="{{ route('project-dispatches.index') }}" class="btn btn-secondary btn-lg px-5">
                        <i class="fas fa-times me-2"></i> إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Template للصف الجديد -->
<template id="productRowTemplate">
    <tr class="product-row" data-product-id="">
        <td class="row-number text-center fw-bold"></td>
        <td>
            <select class="form-select product-select" required style="width:100%">
                <option value="">اختر الصنف...</option>
                @foreach($products as $p)
                    <?php
                        $barcodes = $p->barcodes;
                        if (is_array($barcodes)) {
                            $barcodes = implode(' ', $barcodes);
                        } elseif (is_string($barcodes)) {
                            $decoded = json_decode($barcodes, true);
                            if (is_array($decoded)) {
                                $barcodes = implode(' ', $decoded);
                            }
                        }
                        $searchText = $p->name . ' ' . ($barcodes ?? '');
                    ?>
                    <option value="{{ $p->id }}"
                            data-barcodes="{{ $barcodes ?? '' }}"
                            data-unit="{{ $p->unit ?? 'غير محدد' }}"
                            data-price="{{ $p->purchase_price ?? 0 }}"
                            data-search="{{ strtolower($searchText) }}">
                        {{ $p->name }}
                    </option>
                @endforeach
            </select>
        </td>
        <td class="barcodes-cell text-center">-</td>
        <td class="unit-cell text-center">-</td>
        <td>
            <div class="input-group">
                <input type="number" class="form-control text-center total-quantity-input"
                       min="0.001" step="0.001" value="" 
                       placeholder="0.000" required>
            </div>
            <small class="text-muted d-block text-center mt-1 quantity-validation-msg"></small>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-primary btn-sm open-distribution-modal" disabled>
                <i class="fas fa-project-diagram"></i> توزيع
                <span class="badge bg-success distributed-badge d-none" title="عدد التوزيعات">0</span>
            </button>
            <input type="hidden" class="distribution-data" value="">
        </td>
        <td>
            <input type="text" class="form-control item-notes-input" placeholder="ملاحظات على الصنف">
        </td>
        <td class="text-center">
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-info btn-sm view-availability" title="عرض التوافر">
                    <i class="fas fa-chart-bar"></i>
                </button>
                <button type="button" class="btn btn-danger btn-sm remove-row">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </td>
    </tr>
</template>

<!-- Modal التوزيع على الوحدات -->
<div class="modal fade" id="distributionModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-project-diagram me-2"></i> توزيع الكمية على وحدات المشروع
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- رسالة توجيهية -->
                <div class="alert alert-warning mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>تنبيه:</strong> يمكنك إضافة نفس الوحدة أكثر من مرة ببنود أعمال مختلفة. كل توزيع سيتم حفظه منفصلاً.
                </div>

                <!-- معلومات المنتج -->
                <div class="alert alert-info mb-3">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <strong>الصنف:</strong> <span id="modal-product-name" class="fw-bold">-</span>
                        </div>
                        <div class="col-md-4">
                            <strong>الوحدة:</strong> <span id="modal-product-unit" class="fw-bold">-</span>
                        </div>
                        <div class="col-md-4">
                            <strong>الباركود:</strong> <span id="modal-product-barcode" class="fw-bold">-</span>
                        </div>
                    </div>
                </div>

                <!-- إحصائيات التوزيع -->
                <div class="alert alert-light border mb-3 text-center">
                    <div class="row">
                        <div class="col-3">
                            <strong>المخزون العام:</strong> 
                            <span id="modal-warehouse-stock" class="fw-bold text-info">0.000</span>
                        </div>
                        <div class="col-3">
                            <strong>الكمية المطلوبة:</strong> 
                            <span id="modal-target-qty" class="fw-bold text-primary">0.000</span>
                        </div>
                        <div class="col-3">
                            <strong>تم التوزيع:</strong> 
                            <span id="modal-allocated" class="fw-bold text-success">0.000</span>
                        </div>
                        <div class="col-3">
                            <strong>المتبقي:</strong> 
                            <span id="modal-remaining" class="fw-bold text-danger">0.000</span>
                        </div>
                    </div>
                </div>

                <!-- رسالة الخطأ -->
                <div id="distributionError" class="alert alert-danger d-none text-center">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <span id="error-message"></span>
                </div>

                <!-- جدول توزيع الوحدات -->
                <div class="table-responsive">
                    <table class="table table-bordered" id="distributionTable">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-center" width="35%">وحدة المشروع</th>
                                <th class="text-center" width="15%">المتاح للوحدة</th>
                                <th class="text-center" width="20%">الكمية المراد صرفها</th>
                                <th class="text-center" width="25%">بند الأعمال</th>
                                <th class="text-center" width="5%"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- زر إضافة وحدة -->
                <div class="text-center mt-2">
                    <button type="button" class="btn btn-outline-success btn-sm" id="addDistributionRow">
                        <i class="fas fa-plus me-1"></i> إضافة توزيع جديد
                    </button>
                </div>

                <!-- ملاحظات مهمة -->
                <div class="alert alert-secondary mt-3">
                    <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i> ملاحظات:</h6>
                    <ul class="mb-0">
                        <li>يمكن إضافة نفس الوحدة أكثر من مرة ببنود أعمال مختلفة</li>
                        <li>كل توزيع سيتم حفظه منفصلاً كما تم إدخاله</li>
                        <li>الكمية في كل صف يجب أن تكون أقل من أو تساوي "المتاح للوحدة"</li>
                        <li>إجمالي الكمية الموزعة يجب أن يساوي "الكمية المطلوبة" تماماً</li>
                        <li>لن يتم تجميع كميات نفس الوحدة عند الحفظ</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="saveDistribution" disabled>
                    <i class="fas fa-save me-1"></i> حفظ التوزيع
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> إلغاء
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal عرض التوافر -->
<div class="modal fade" id="availabilityModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-chart-bar me-2"></i> توافر الصنف</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="availabilityContent">
                    <!-- سيتم تحميل المحتوى عبر AJAX -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<style>
.modal-body {
    max-height: calc(100vh - 200px);
    overflow-y: auto;
}
.product-row:hover {
    background-color: #f8f9fa;
}
.distributed-badge {
    font-size: 0.7rem;
    margin-left: 5px;
}
.text-danger {
    color: #dc3545 !important;
}
.text-success {
    color: #198754 !important;
}
.stock-available {
    color: #198754;
    font-weight: bold;
}
.stock-low {
    color: #ffc107;
    font-weight: bold;
}
.stock-unavailable {
    color: #dc3545;
    font-weight: bold;
}
.quantity-validation-msg {
    font-size: 0.8rem;
}
.unit-allocation-warning {
    background-color: #fff3cd !important;
}
.unit-allocation-error {
    background-color: #f8d7da !important;
}
.duplicate-product {
    background-color: #f8d7da !important;
    border: 2px solid #dc3545 !important;
}
.duplicate-product td {
    background-color: #f8d7da !important;
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script>
$(document).on('select2:selecting', function (e) {
    if (!e.originalEvent) {
        e.preventDefault();
    }
});

$(document).ready(function () {
    let currentRow = null;
    let currentWarehouseId = null;
    let currentProductId = null;
    let warehouseStock = 0;
    let allProducts = @json($products);
    
    const distributionModal = new bootstrap.Modal('#distributionModal');
    const availabilityModal = new bootstrap.Modal('#availabilityModal');
    
    // ==========================================
    // 🔒 التحقق من تكرار المنتج
    // ==========================================
    
    function checkDuplicateProduct(productId, excludeRowIndex = -1) {
        let isDuplicate = false;
        let duplicateMessage = '';
        let existingRowNumber = 0;
        
        $('#productsTable tbody tr').each(function(index) {
            if (index === excludeRowIndex) return true;
            
            const $row = $(this);
            const existingProductId = $row.data('product-id');
            
            if (existingProductId == productId) {
                isDuplicate = true;
                existingRowNumber = index + 1;
                const productName = $row.find('.product-select option:selected').text();
                duplicateMessage = `المنتج "${productName}" مضاف مسبقاً في الصف رقم ${existingRowNumber}`;
                return false;
            }
        });
        
        return { isDuplicate, message: duplicateMessage };
    }
    
    // ==========================================
    // دالة للتحقق من الكمية الإجمالية
    // ==========================================
    
    function validateTotalQuantity($input) {
        const $row = $input.closest('tr');
        const $msg = $row.find('.quantity-validation-msg');
        const quantity = parseFloat($input.val()) || 0;
        const productId = $row.data('product-id');
        
        const $distributeBtn = $row.find('.open-distribution-modal');
        
        if (quantity <= 0) {
            $input.addClass('is-invalid');
            $msg.text('يجب إدخال كمية أكبر من صفر').addClass('text-danger').removeClass('text-success');
            $distributeBtn.prop('disabled', true);
            return false;
        }
        
        if (currentWarehouseId && productId) {
            $.ajax({
                url: "{{ route('get.product.stock') }}",
                data: {
                    product_id: productId,
                    warehouse_id: currentWarehouseId
                },
                success: function(res) {
                    const availableStock = res.stock || 0;
                    
                    if (quantity > availableStock + 0.001) {
                        $input.addClass('is-invalid');
                        $msg.text(`المخزون المتاح: ${availableStock.toFixed(3)}`).addClass('text-danger').removeClass('text-success');
                        $distributeBtn.prop('disabled', true);
                    } else {
                        $input.removeClass('is-invalid');
                        $msg.text(`المخزون المتاح: ${availableStock.toFixed(3)}`).addClass('text-success').removeClass('text-danger');
                        $distributeBtn.prop('disabled', false);
                    }
                    updateSubmitButton();
                }
            });
        } else {
            $input.removeClass('is-invalid');
            $msg.text('حدد المخزن أولاً').removeClass('text-danger text-success');
            $distributeBtn.prop('disabled', false);
        }
        
        return true;
    }
    
    // ==========================================
    // تحديث أرقام الصفوف
    // ==========================================
    
    function updateRowNumbers() {
        // 🔒 التحقق من التكرارات
        const seenProducts = {};
        
        $('#productsTable tbody tr').each(function(i) {
            $(this).find('.row-number').text(i + 1);
            
            const productId = $(this).data('product-id');
            
            // إعادة تعيين حالة التكرار
            $(this).removeClass('duplicate-product');
            
            // 🔒 التحقق من تكرار المنتج
            if (productId) {
                if (seenProducts[productId]) {
                    $(this).addClass('duplicate-product');
                    const $msg = $(this).find('.quantity-validation-msg');
                    $msg.text('⚠️ هذا المنتج مكرر!').addClass('text-danger');
                } else {
                    seenProducts[productId] = true;
                }
            }
            
            // تحديث بادج التوزيعات
            const distributionData = $(this).find('.distribution-data').val();
            const $badge = $(this).find('.distributed-badge');
            
            if (distributionData && distributionData !== '[]') {
                try {
                    const dists = JSON.parse(distributionData);
                    $badge.text(dists.length).removeClass('d-none');
                } catch (e) {
                    $badge.addClass('d-none');
                }
            } else {
                $badge.addClass('d-none');
            }
        });
        
        $('#noProductsMessage').toggle($('#productsTable tbody tr').length === 0);
        updateSummary();
    }
    
    // ==========================================
    // تحديث الملخص
    // ==========================================
    
    function updateSummary() {
        const productCount = $('#productsTable tbody tr').length;
        let totalQuantity = 0;
        let totalDistributions = 0;
        let allValid = true;
        let hasDuplicates = false;
        
        // 🔒 التحقق من التكرارات
        const seenProducts = {};
        
        $('#productsTable tbody tr').each(function() {
            const productId = $(this).data('product-id');
            
            // 🔒 التحقق من تكرار المنتج
            if (productId) {
                if (seenProducts[productId]) {
                    hasDuplicates = true;
                    allValid = false;
                } else {
                    seenProducts[productId] = true;
                }
            }
            
            const $qtyInput = $(this).find('.total-quantity-input');
            const totalQty = parseFloat($qtyInput.val()) || 0;
            totalQuantity += totalQty;
            
            if (totalQty <= 0) {
                allValid = false;
            }
            
            const distributionData = $(this).find('.distribution-data').val();
            if (distributionData && distributionData !== '[]') {
                try {
                    const dists = JSON.parse(distributionData);
                    totalDistributions += dists.length;
                } catch (e) {
                    console.error('Error parsing distribution data:', e);
                }
            } else {
                if (totalQty > 0) {
                    allValid = false;
                }
            }
        });
        
        $('#totalProductsCount').text(productCount);
        $('#totalQuantity').text(totalQuantity.toFixed(3));
        $('#totalDistributionsCount').text(totalDistributions);
        
        updateSubmitButton();
        
        const $statusBadge = $('#statusBadge .badge');
        if (productCount === 0) {
            $statusBadge.removeClass('bg-success bg-warning bg-danger').addClass('bg-secondary').text('غير جاهز');
        } else if (hasDuplicates) {
            $statusBadge.removeClass('bg-success bg-secondary bg-warning').addClass('bg-danger').text('⚠️ يوجد تكرار!');
        } else if (!allValid) {
            $statusBadge.removeClass('bg-success bg-secondary bg-danger').addClass('bg-warning').text('تحتاج مراجعة');
        } else {
            $statusBadge.removeClass('bg-warning bg-secondary bg-danger').addClass('bg-success').text('جاهز للحفظ');
        }
    }
    
    // ==========================================
    // تحديث زر الحفظ
    // ==========================================
    
    function updateSubmitButton() {
        const productCount = $('#productsTable tbody tr').length;
        let allValid = true;
        let hasDuplicates = false;
        
        if (productCount === 0) {
            $('#submitBtn').prop('disabled', true);
            return;
        }
        
        // 🔒 التحقق من التكرارات
        const seenProducts = {};
        
        $('#productsTable tbody tr').each(function() {
            const productId = $(this).data('product-id');
            const $qtyInput = $(this).find('.total-quantity-input');
            const quantity = parseFloat($qtyInput.val()) || 0;
            const distributionData = $(this).find('.distribution-data').val();
            
            // 🔒 التحقق من تكرار المنتج
            if (productId) {
                if (seenProducts[productId]) {
                    hasDuplicates = true;
                    return false;
                }
                seenProducts[productId] = true;
            }
            
            if (quantity <= 0 || !distributionData || distributionData === '[]') {
                allValid = false;
                return false;
            }
        });
        
        // 🔒 منع الحفظ في حالة وجود تكرار
        $('#submitBtn').prop('disabled', !allValid || hasDuplicates);
    }
    
    // ==========================================
    // إضافة صف منتج جديد
    // ==========================================
    
    function addProductRow(productId = null) {
        const tpl = $('#productRowTemplate')[0].content.cloneNode(true);
        $('#productsTable tbody').append(tpl);
        const $newRow = $('#productsTable tbody tr:last');
        const rowIndex = $newRow.index();
        
        $newRow.find('.product-select').select2({
            width: '100%',
            dir: 'rtl',
            placeholder: 'ابحث بالاسم أو الباركود...',
            minimumResultsForSearch: 0,
            dropdownAutoWidth: true,
            dropdownParent: $('#productsTable')
        }).on('select2:select', function(e) {
            const selectedProductId = $(this).val();
            const $row = $(this).closest('tr');
            const currentRowIndex = $row.index();
            
            // 🔒 التحقق من تكرار المنتج
            const check = checkDuplicateProduct(selectedProductId, currentRowIndex);
            if (check.isDuplicate) {
                Swal.fire({
                    icon: 'error',
                    title: '⚠️ ممنوع تكرار المنتج!',
                    html: `
                        <div class="text-start">
                            <p class="text-danger fw-bold">لا يمكن إضافة نفس المنتج أكثر من مرة!</p>
                            <p>${check.message}</p>
                            <p class="text-muted">الرجاء إضافة منتج آخر أو تعديل الكمية في الصف الموجود</p>
                        </div>
                    `,
                    confirmButtonText: 'حسناً',
                    confirmButtonColor: '#d33'
                }).then(() => {
                    // إلغاء التحديد
                    $(this).val('').trigger('change');
                    $row.find('.barcodes-cell').text('-');
                    $row.find('.unit-cell').text('-');
                    $row.data('product-id', '');
                    $row.find('.total-quantity-input').val('').prop('disabled', true);
                    $row.find('.quantity-validation-msg').text('');
                    $row.find('.open-distribution-modal').prop('disabled', true);
                    updateRowNumbers();
                });
                return;
            }
            
            const product = allProducts.find(p => p.id == selectedProductId);
            
            if (product) {
                $row.find('.barcodes-cell').text(product.barcodes || '-');
                $row.find('.unit-cell').text(product.unit || '-');
                $row.data('product-id', selectedProductId);
                
                $row.find('.distribution-data').val('');
                $row.find('.distributed-badge').addClass('d-none');
                $row.find('.total-quantity-input').val('');
                $row.find('.quantity-validation-msg').text('');
                
                $row.find('.total-quantity-input').prop('disabled', false).focus();
            }
            
            updateRowNumbers();
        });
        
        if (productId) {
            const product = allProducts.find(p => p.id == productId);
            if (product) {
                $newRow.find('.product-select').val(productId).trigger('change');
            }
        }
        
        $newRow.find('.total-quantity-input').on('input', function() {
            validateTotalQuantity($(this));
            updateRowNumbers();
        });
        
        updateRowNumbers();
    }

    // ==========================================
    // زر إضافة منتج
    // ==========================================
    
    $('#addProduct').click(function() {
        if (!currentWarehouseId) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب اختيار المخزن أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        addProductRow();
    });
    
    // ==========================================
    // عند تغيير المخزن
    // ==========================================
    
    $('#warehouse_id').on('change', function() {
        currentWarehouseId = $(this).val();
        
        if ($('#productsTable tbody tr').length > 0) {
            Swal.fire({
                title: 'تغيير المخزن',
                text: 'سيتم حذف جميع الأصناف المضافة. هل تريد المتابعة؟',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، تابع',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33'
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#productsTable tbody').empty();
                    updateRowNumbers();
                } else {
                    $(this).val('').trigger('change');
                }
            });
        }
    });
    
    // ==========================================
    // حذف صف
    // ==========================================
    
    $(document).on('click', '.remove-row', function() {
        const $row = $(this).closest('tr');
        
        Swal.fire({
            title: 'تأكيد الحذف',
            text: 'هل تريد حذف هذا الصنف؟',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'نعم، احذف',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33'
        }).then((result) => {
            if (result.isConfirmed) {
                $row.remove();
                updateRowNumbers();
            }
        });
    });
    
    // ==========================================
    // تحديث ملخص التوزيع
    // ==========================================
    
    function updateDistributionSummary() {
        const targetQty = parseFloat($('#modal-target-qty').text()) || 0;
        let totalAllocated = 0;
        let hasErrors = false;
        let errorMessage = '';
        
        // التحقق من كل صف منفرداً
        $('#distributionTable tbody tr').each(function() {
            const $row = $(this);
            const unitId = $row.find('.unit-select').val();
            const qty = parseFloat($row.find('.quantity-input').val()) || 0;
            const $availableEl = $row.find('.available-qty');
            const availableText = $availableEl.text();
            const available = availableText === '0.000' ? 
                parseFloat($availableEl.data('original-available') || 0) : 
                parseFloat(availableText);
            
            // إعادة تعيين حالة الخطأ
            $row.removeClass('unit-allocation-warning unit-allocation-error');
            $row.find('.quantity-input').removeClass('is-invalid');
            
            // التحقق الأساسي
            if (!unitId && qty > 0) {
                hasErrors = true;
                errorMessage = 'يجب اختيار وحدة أولاً';
                $row.addClass('unit-allocation-error');
                $row.find('.quantity-input').addClass('is-invalid');
            } else if (unitId && qty <= 0) {
                hasErrors = true;
                errorMessage = 'يجب إدخال كمية أكبر من صفر';
                $row.addClass('unit-allocation-error');
                $row.find('.quantity-input').addClass('is-invalid');
            } else if (unitId && qty > 0) {
                if (qty > available + 0.001) {
                    hasErrors = true;
                    errorMessage = `الكمية (${qty.toFixed(3)}) تتجاوز الرصيد المتاح (${available.toFixed(3)})`;
                    $row.addClass('unit-allocation-error');
                    $row.find('.quantity-input').addClass('is-invalid');
                } else {
                    totalAllocated += qty;
                }
            }
        });
        
        const remaining = targetQty - totalAllocated;
        
        $('#modal-allocated').text(totalAllocated.toFixed(3));
        $('#modal-remaining').text(remaining.toFixed(3));
        
        updateSaveButtonState(hasErrors, errorMessage, remaining, totalAllocated);
    }
    
    // ==========================================
    // تحديث حالة زر الحفظ
    // ==========================================
    
    function updateSaveButtonState(hasErrors, errorMessage, remaining, totalAllocated) {
        const targetQty = parseFloat($('#modal-target-qty').text()) || 0;
        
        const $errorDiv = $('#distributionError');
        const $saveBtn = $('#saveDistribution');
        
        if (hasErrors) {
            $errorDiv.removeClass('d-none').find('#error-message').text(errorMessage);
            $saveBtn.prop('disabled', true);
        } else if (Math.abs(remaining) > 0.001) {
            $errorDiv.removeClass('d-none').find('#error-message')
                .text(`يجب توزيع الكمية بالكامل! الموزع: ${totalAllocated.toFixed(3)} | المطلوب: ${targetQty.toFixed(3)}`);
            $saveBtn.prop('disabled', true);
        } else if (totalAllocated > warehouseStock + 0.001) {
            $errorDiv.removeClass('d-none').find('#error-message').text('الكمية الموزعة تتجاوز المخزون العام!');
            $saveBtn.prop('disabled', true);
        } else {
            $errorDiv.addClass('d-none');
            $saveBtn.prop('disabled', false);
        }
    }
    
    $(document).on('select2:opening', function (e) {
        const $search = $('.select2-search__field');
        setTimeout(() => $search.trigger('focus'), 0);
    });
    
    // ==========================================
    // فتح مودال التوزيع
    // ==========================================
    
    $(document).on('click', '.open-distribution-modal', function() {
        if (!currentWarehouseId) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب اختيار المخزن أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        currentRow = $(this).closest('tr');
        currentProductId = currentRow.data('product-id');
        
        if (!currentProductId) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب اختيار صنف أولاً',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        const $quantityInput = currentRow.find('.total-quantity-input');
        const totalQty = parseFloat($quantityInput.val()) || 0;
        
        if (totalQty <= 0) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب إدخال كمية إجمالية أولاً',
                confirmButtonText: 'حسناً'
            });
            $quantityInput.focus().addClass('is-invalid');
            return;
        }
        
        $quantityInput.removeClass('is-invalid');
        
        const product = allProducts.find(p => p.id == currentProductId);
        if (!product) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'المنتج غير موجود',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        // تحديث معلومات المنتج
        $('#modal-product-name').text(product.name);
        $('#modal-product-unit').text(product.unit || '-');
        $('#modal-product-barcode').text(product.barcodes || '-');
        $('#modal-target-qty').text(totalQty.toFixed(3));
        
        // جلب المخزون العام
        $.ajax({
            url: "{{ route('get.product.stock') }}",
            data: {
                product_id: currentProductId,
                warehouse_id: currentWarehouseId
            },
            success: function(res) {
                warehouseStock = res.stock || 0;
                $('#modal-warehouse-stock').text(warehouseStock.toFixed(3));
                
                // تحميل بيانات التوزيع المحفوظة
                $('#distributionTable tbody').empty();
                $('#distributionError').addClass('d-none');
                $('#saveDistribution').prop('disabled', true);
                
                const saved = currentRow.find('.distribution-data').val();
                
                if (saved && saved !== '' && saved !== '[]') {
                    try {
                        const distributions = JSON.parse(saved);
                        if (distributions.length > 0) {
                            distributions.forEach(dist => {
                                addDistributionRow(dist);
                            });
                        } else {
                            addDistributionRow();
                        }
                    } catch(e) {
                        console.error('Error parsing saved distribution:', e);
                        addDistributionRow();
                    }
                } else {
                    addDistributionRow();
                }
                
                updateDistributionSummary();
            }
        });
        
        distributionModal.show();
    });
    
    // ==========================================
    // إضافة صف توزيع جديد
    // ==========================================
    
    function addDistributionRow(data = {}) {
        const row = `
            <tr class="distribution-row">
                <td>
                    <select class="form-select unit-select" style="width:100%" required>
                        <option value="">اختر وحدة المشروع...</option>
                    </select>
                </td>
                <td class="text-center">
                    <span class="available-qty">0.000</span>
                </td>
                <td>
                    <input type="number" class="form-control text-center quantity-input" 
                           min="0.001" step="0.001" value="${data.quantity || ''}" 
                           placeholder="0.000" required>
                </td>
                <td>
                    <input type="text" class="form-control note-input" 
                           value="${data.notes || ''}" placeholder="بند الأعمال">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-distribution-row">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        $('#distributionTable tbody').append(row);
        
        const $row = $('#distributionTable tbody tr:last');
        const $select = $row.find('.unit-select');
        
        // جلب الوحدات
        $.ajax({
            url: "{{ route('project-multi-dispatches.warehouse-units', ['warehouseId' => '__ID__']) }}".replace('__ID__', currentWarehouseId),
            success: function(units) {
                let options = '<option value="">اختر وحدة المشروع...</option>';
                
                units.forEach(unit => {
                    const selected = (data.project_unit_id == unit.id) ? 'selected' : '';
                    options += `<option value="${unit.id}" ${selected}>
                        ${unit.full_name || unit.unit_name}
                    </option>`;
                });
                
                $select.html(options);
                
                $select.select2({
                    width: '100%',
                    dir: 'rtl',
                    placeholder: 'ابحث في وحدات المشروع...',
                    dropdownParent: $('#distributionModal'),
                    closeOnSelect: true
                }).on('select2:select', function(e) {
                    updateUnitAvailability($row);
                });
                
                if (data.project_unit_id) {
                    $select.val(data.project_unit_id).trigger('change');
                    updateUnitAvailability($row);
                }
            }
        });
        
        $row.find('.quantity-input').on('input', updateDistributionSummary);
    }
    
    // ==========================================
    // تحديث المتاح للوحدة
    // ==========================================
    
    function updateUnitAvailability($row) {
        const unitId = $row.find('.unit-select').val();
        if (!unitId || !currentProductId) return;
        
        $.ajax({
            url: "{{ route('project-multi-dispatches.product-availability', ['productId' => '__PID__', 'projectUnitId' => '__UID__']) }}"
                .replace('__PID__', currentProductId)
                .replace('__UID__', unitId),
            success: function(res) {
                if (res.error) {
                    $row.find('.available-qty').text('0.000')
                        .addClass('stock-unavailable')
                        .data('original-available', 0);
                } else {
                    const available = res.available || 0;
                    $row.find('.available-qty').text(available.toFixed(3))
                        .data('original-available', available);
                    
                    $row.find('.available-qty')
                        .removeClass('stock-available stock-low stock-unavailable');
                    
                    if (available <= 0) {
                        $row.find('.available-qty').addClass('stock-unavailable');
                    } else if (available < 10) {
                        $row.find('.available-qty').addClass('stock-low');
                    } else {
                        $row.find('.available-qty').addClass('stock-available');
                    }
                }
                updateDistributionSummary();
            },
            error: function() {
                $row.find('.available-qty').text('0.000')
                    .addClass('stock-unavailable')
                    .data('original-available', 0);
                updateDistributionSummary();
            }
        });
    }
    
    // ==========================================
    // زر إضافة وحدة توزيع
    // ==========================================
    
    $('#addDistributionRow').click(function() {
        addDistributionRow();
    });
    
    // ==========================================
    // إزالة صف توزيع
    // ==========================================
    
    $(document).on('click', '.remove-distribution-row', function() {
        $(this).closest('tr').remove();
        updateDistributionSummary();
    });
    
    // ==========================================
    // حفظ التوزيع
    // ==========================================
    
    $('#saveDistribution').click(function() {
        const targetQty = parseFloat($('#modal-target-qty').text()) || 0;
        const distributions = [];
        let totalAllocated = 0;
        
        // جمع التوزيعات من كل صف منفصلاً
        $('#distributionTable tbody tr').each(function() {
            const unitId = $(this).find('.unit-select').val();
            const qty = parseFloat($(this).find('.quantity-input').val()) || 0;
            const note = $(this).find('.note-input').val() || '';
            
            if (unitId && qty > 0) {
                distributions.push({
                    project_unit_id: parseInt(unitId),
                    quantity: qty,
                    notes: note
                });
                totalAllocated += qty;
            }
        });
        
        if (distributions.length === 0) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب إدخال توزيع واحد على الأقل',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        if (Math.abs(totalAllocated - targetQty) > 0.001) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: `يجب توزيع الكمية بالكامل! الموزع: ${totalAllocated.toFixed(3)} | المطلوب: ${targetQty.toFixed(3)}`,
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        // حفظ البيانات
        currentRow.find('.distribution-data').val(JSON.stringify(distributions));
        
        // تحديث البادج ليعرض عدد التوزيعات المنفصلة
        const distributionCount = distributions.length;
        currentRow.find('.distributed-badge').text(distributionCount).removeClass('d-none');
        
        distributionModal.hide();
        updateRowNumbers();
        
        currentRow.addClass('table-success');
        setTimeout(() => currentRow.removeClass('table-success'), 1000);
    });
    
    // ==========================================
    // إعداد البيانات قبل إرسال النموذج
    // ==========================================
    
    $('#multiDispatchForm').on('submit', function(e) {
        e.preventDefault();
        
        if ($('#productsTable tbody tr').length === 0) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب إضافة صنف واحد على الأقل',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        // 🔒 التحقق من التكرارات قبل الحفظ
        const seenProducts = {};
        let hasDuplicates = false;
        let duplicateMessage = '';
        
        $('#productsTable tbody tr').each(function() {
            const productId = $(this).data('product-id');
            const productName = $(this).find('.product-select option:selected').text();
            
            if (productId) {
                if (seenProducts[productId]) {
                    hasDuplicates = true;
                    duplicateMessage = `المنتج "${productName}" مكرر في الإذن. الرجاء إزالة التكرار.`;
                    return false;
                }
                seenProducts[productId] = true;
            }
        });
        
        if (hasDuplicates) {
            Swal.fire({
                icon: 'error',
                title: '⚠️ ممنوع تكرار المنتج!',
                html: `
                    <div class="text-start">
                        <p class="text-danger fw-bold">لا يمكن حفظ الإذن بوجود منتجات مكررة!</p>
                        <p>${duplicateMessage}</p>
                        <p class="text-muted">الرجاء حذف المنتج المكرر أو تعديل الكمية في الصف الموجود</p>
                    </div>
                `,
                confirmButtonText: 'حسناً',
                confirmButtonColor: '#d33'
            });
            return;
        }
        
        let hasInvalidQuantities = false;
        $('#productsTable tbody tr').each(function() {
            const quantity = parseFloat($(this).find('.total-quantity-input').val()) || 0;
            if (quantity <= 0) {
                hasInvalidQuantities = true;
                $(this).find('.total-quantity-input').addClass('is-invalid');
            }
        });
        
        if (hasInvalidQuantities) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب إدخال كمية إجمالية صحيحة لكل صنف',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        let hasUnallocatedItems = false;
        $('#productsTable tbody tr').each(function() {
            const distributionData = $(this).find('.distribution-data').val();
            const quantity = parseFloat($(this).find('.total-quantity-input').val()) || 0;
            
            if (quantity > 0 && (!distributionData || distributionData === '[]')) {
                hasUnallocatedItems = true;
                $(this).addClass('table-danger');
            }
        });
        
        if (hasUnallocatedItems) {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: 'يجب توزيع جميع الأصناف على الوحدات',
                confirmButtonText: 'حسناً'
            });
            return;
        }
        
        $('input[name^="items["]').remove();
        
        $('#productsTable tbody tr').each(function(index) {
            const productId = $(this).data('product-id');
            const distributionData = $(this).find('.distribution-data').val();
            const itemNotes = $(this).find('.item-notes-input').val();
            
            if (productId && distributionData && distributionData !== '[]') {
                $('<input>').attr({
                    type: 'hidden',
                    name: `items[${index}][product_id]`,
                    value: productId
                }).appendTo('#multiDispatchForm');
                
                $('<input>').attr({
                    type: 'hidden',
                    name: `items[${index}][notes]`,
                    value: itemNotes || ''
                }).appendTo('#multiDispatchForm');
                
                try {
                    const distributions = JSON.parse(distributionData);
                    distributions.forEach((dist, distIndex) => {
                        $('<input>').attr({
                            type: 'hidden',
                            name: `items[${index}][distributions][${distIndex}][project_unit_id]`,
                            value: dist.project_unit_id
                        }).appendTo('#multiDispatchForm');
                        
                        $('<input>').attr({
                            type: 'hidden',
                            name: `items[${index}][distributions][${distIndex}][quantity]`,
                            value: dist.quantity
                        }).appendTo('#multiDispatchForm');
                        
                        if (dist.notes && dist.notes.trim() !== '') {
                            $('<input>').attr({
                                type: 'hidden',
                                name: `items[${index}][distributions][${distIndex}][notes]`,
                                value: dist.notes
                            }).appendTo('#multiDispatchForm');
                        }
                    });
                } catch (e) {
                    console.error('Error parsing distribution data:', e);
                }
            }
        });
        
        const productCount = $('#totalProductsCount').text();
        const totalQuantity = $('#totalQuantity').text();
        const distributionsCount = $('#totalDistributionsCount').text();
        
        Swal.fire({
            title: 'تأكيد حفظ إذن الصرف',
            html: `
                <div class="text-start">
                    <p><strong>عدد الأصناف:</strong> ${productCount}</p>
                    <p><strong>إجمالي الكمية:</strong> ${totalQuantity}</p>
                    <p><strong>عدد التوزيعات المنفصلة:</strong> ${distributionsCount}</p>
                    <p class="text-success mt-3"><small>✅ تم التحقق: لا يوجد تكرار للمنتجات</small></p>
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
                $(this).off('submit').submit();
            } else {
                $('#productsTable tbody tr').removeClass('table-danger');
            }
        });
    });
    
    // ==========================================
    // تهيئة أولية
    // ==========================================
    
    updateRowNumbers();
});
</script>
@endsection