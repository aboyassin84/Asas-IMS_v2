{{-- resources/views/supplier-quotations/index.blade.php --}}
@extends('layouts.app')

@section('title', 'إدخال عروض الموردين')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">💰 إدخال عروض الموردين - العرض {{ $quotation->quotation_number }}</h4>
            <div>
                <a href="{{ route('quotations.show', $quotation->id) }}" class="btn btn-light btn-sm me-2">
                    ↩ العودة للعرض
                </a>
                <a href="{{ route('supplier-quotations.compare', $quotation->id) }}" class="btn btn-warning btn-sm">
                    📊 عرض المقارنة
                </a>
            </div>
        </div>
        
        <div class="card-body">
            <!-- معلومات العرض -->
            <div class="alert alert-info mb-4">
                <div class="row align-items-center">
                    <div class="col-md-2">
                        <div class="text-center">
                            <i class="fas fa-file-invoice fa-2x mb-2"></i>
                            <div>
                                <strong>رقم العرض</strong><br>
                                <span class="badge bg-primary fs-6">{{ $quotation->quotation_number }}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="text-center">
                            <i class="fas fa-warehouse fa-2x mb-2"></i>
                            <div>
                                <strong>المخزن</strong><br>
                                <span>{{ $quotation->warehouse->name }}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="text-center">
                            <i class="fas fa-boxes fa-2x mb-2"></i>
                            <div>
                                <strong>الأصناف</strong><br>
                                <span class="badge bg-info fs-6">{{ $quotation->items->count() }}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                            <div>
                                <strong>طلبات الشراء</strong><br>
                                @if($quotation->purchaseRequests->count() > 1)
                                    <span class="badge bg-warning fs-6">
                                        {{ $quotation->purchaseRequests->count() }} طلبات
                                    </span>
                                @else
                                    <span class="badge bg-secondary fs-6">طلب واحد</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <div>
                                <strong>الموردين</strong><br>
                                <span class="badge bg-success fs-6">{{ $quotation->suppliers->count() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- عرض أرقام طلبات الشراء إذا كانت متعددة -->
                @if($quotation->purchaseRequests->count() > 1)
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card border-info">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><i class="fas fa-list me-2"></i>طلبات الشراء :</strong>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($quotation->purchaseRequests as $pr)
                                            <a href="{{ route('purchase_requests.show', $pr->id) }}" 
                                               class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-file-alt me-1"></i>
                                                {{ $pr->request_number }}
                                                <span class="badge bg-light text-dark ms-1">
                                                    {{ $pr->items()->count() }}
                                                </span>
                                            </a> 
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            @if(!$quotation->isComparisonOpen())
            <div class="alert alert-danger">
                <i class="fas fa-lock me-2"></i>
                المقارنة مغلقة! لا يمكن إضافة أو تعديل العروض بعد إنشاء أمر توريد.
            </div>
            @endif
            
            <!-- أزرار اختيار الموردين -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">👥 اختيار الموردين</h5>
                </div>
                <div class="card-body">
                    <div class="row" id="suppliersTab">
                        @foreach($suppliersData as $index => $supplier)
                        <div class="col-md-3 mb-3">
                            <div class="card supplier-card 
                                {{ $supplier['has_response'] ? 'border-success' : 'border-secondary' }} 
                                {{ $loop->first ? 'active' : '' }}"
                                 data-supplier-id="{{ $supplier['id'] }}"
                                 style="cursor: pointer; transition: all 0.3s;">
                                <div class="card-body text-center p-3">
                                    <h6 class="card-title mb-2">
                                        {{ $supplier['name'] }}
                                    </h6>
                                    <div class="mb-2">
                                        <span id="supplierStatus_{{ $supplier['id'] }}" class="badge {{ $supplier['has_response'] ? 'bg-success' : 'bg-secondary' }}">
                                            @if($supplier['has_response'])
                                            ✅ تم الإدخال
                                            @else
                                            ⏳ بانتظار الإدخال
                                            @endif
                                        </span>
                                    </div>
                                    <small class="text-muted">
                                        انقر لإدخال الأسعار
                                    </small>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            
            <!-- نموذج إدخال الأسعار (يظهر للمورد المحدد) -->
            <div id="supplierFormsContainer">
                @foreach($suppliersData as $supplierIndex => $supplier)
                <div class="supplier-form card mb-4 
                     {{ $loop->first ? '' : 'd-none' }}" 
                     data-supplier-id="{{ $supplier['id'] }}">
                    
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">📝 إدخال أسعار المورد: {{ $supplier['name'] }}</h5>
                    </div>
                    
                    <div class="card-body">
                        <!-- اختيار العملة للمورد -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label class="form-label">العملة الأساسية</label>
                                <select class="form-control supplier-currency-select"
                                        id="currency_{{ $supplier['id'] }}"
                                        data-supplier-id="{{ $supplier['id'] }}"
                                        {{ $quotation->isComparisonOpen() ? '' : 'disabled' }}>
                                    @foreach($currencies as $currency)
                                        <option value="{{ $currency }}"
                                                {{ $supplier['items'][0]['currency'] == $currency ? 'selected' : '' }}>
                                            {{ $currency }} - 
                                            @if($currency == 'LYD') دينار ليبي
                                            @elseif($currency == 'USD') دولار
                                            @elseif($currency == 'EUR') يورو
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-9">
                                <div class="alert alert-info mb-0">
                                    <i class="fas fa-info-circle me-2"></i>
                                    يمكنك إدخال الأسعار لجزء من الأصناف فقط. الأصناف بدون سعر لن تؤخذ في الاعتبار.
                                </div>
                            </div>
                        </div>
                        
                        <!-- قسم المصروفات الإضافية -->
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="card border-warning">
                                    <div class="card-header bg-warning text-white py-2">
                                        <h6 class="mb-0"><i class="fas fa-truck me-2"></i> مصروفات إضافية</h6>
                                    </div>
                                    <div class="card-body py-3">
                                        <div class="row align-items-end">
                                            <div class="col-md-5">
                                                <label class="form-label fw-bold">بند المصروف</label>
                                                <input type="text" 
                                                       class="form-control expense-description"
                                                       id="expense_desc_{{ $supplier['id'] }}"
                                                       value="{{ $supplier['expense_description'] ?? '' }}"
                                                       placeholder="مثال: نقل / تخليص / تغليف ..."
                                                       {{ $quotation->isComparisonOpen() ? '' : 'readonly' }}>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold">القيمة</label>
                                                <div class="input-group">
                                                    <input type="number" 
                                                           class="form-control expense-amount"
                                                           id="expense_amount_{{ $supplier['id'] }}"
                                                           value="{{ $supplier['additional_expenses'] ?? '' }}"
                                                           step="0.001"
                                                           min="0"
                                                           placeholder="0.000"
                                                           {{ $quotation->isComparisonOpen() ? '' : 'readonly' }}>
                                                    <span class="input-group-text bg-light currency-expense">
                                                        {{ $supplier['items'][0]['currency'] ?? 'LYD' }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="alert alert-info py-2 px-3 mb-0">
                                                    <small class="d-block">الإجمالي بعد المصروفات</small>
                                                    <strong class="final-total-display" id="final_total_{{ $supplier['id'] }}">
                                                        0.000
                                                    </strong>
                                                </div>
                                            </div>
                                            <div class="col-md-2 text-end">
                                                <span class="badge bg-warning text-dark p-2">
                                                    <i class="fas fa-info-circle me-1"></i> يضاف للإجمالي
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <small class="text-muted mt-2 d-block">
                                            <i class="fas fa-lightbulb text-warning me-1"></i>
                                            هذه المصروفات ستضاف إلى إجمالي فاتورة المورد وتظهر في المقارنة
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- جدول الأصناف مع عمود الإجمالي الجديد -->
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-success">
                                    <tr>
                                        <th width="4%">#</th>
                                        <th width="24%">الصنف</th>
                                        <th width="8%">الكمية</th>
                                        <th width="8%">الكود</th>
                                        <th width="10%">السعر المسجل</th>
                                        <th width="12%">السعر المقترح</th>
                                        <th width="10%">إجمالي الصنف</th> <!-- عمود جديد -->
                                        <th width="10%">ملاحظات</th>
                                        <th width="4%" class="text-center">تعطيل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($supplier['items'] as $itemIndex => $item)
                                    <tr class="item-row {{ $item['has_price'] ? 'table-info' : '' }}" 
                                        data-quantity="{{ $item['quantity'] }}">
                                        <td>{{ $itemIndex + 1 }}</td>
                                        <td>
                                            <strong>{{ $item['product_name'] }}</strong>
                                            @if($item['purchase_request_number'])
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-file-alt me-1"></i>
                                                    طلب: {{ $item['purchase_request_number'] }}
                                                </small>
                                            @endif
                                            <input type="hidden" 
                                                   class="quotation-item-id"
                                                   value="{{ $item['id'] }}">
                                            @if(isset($item['supplier_item_id']))
                                            <input type="hidden" 
                                                   class="supplier-item-id"
                                                   value="{{ $item['supplier_item_id'] }}">
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary quantity-badge">
                                                {{ number_format($item['quantity'], 3) }} {{ $item['unit'] }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @if(!empty($item['barcodes']))
                                                @if(is_array($item['barcodes']))
                                                    @foreach(array_slice($item['barcodes'], 0, 2) as $barcode)
                                                        <span class="badge bg-dark mb-1 d-block">{{ $barcode }}</span>
                                                    @endforeach
                                                    @if(count($item['barcodes']) > 2)
                                                        <span class="badge bg-secondary" title="+{{ count($item['barcodes']) - 2 }} أكواد أخرى">...</span>
                                                    @endif
                                                @else
                                                    <span class="badge bg-dark">{{ $item['barcodes'] }}</span>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($item['purchase_price'] > 0)
                                                <div class="d-flex flex-column align-items-center">
                                                    <span class="badge bg-warning text-dark fs-6 mb-1">
                                                        {{ number_format($item['purchase_price'], 3) }}
                                                    </span>
                                                    <small class="text-muted">دينار</small>
                                                </div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <input type="number" 
                                                       class="form-control price-input text-center"
                                                       data-item-id="{{ $item['id'] }}"
                                                       value="{{ $item['unit_price'] ?? '' }}"
                                                       step="0.001"
                                                       min="0"
                                                       placeholder="0.000"
                                                       data-original-value="{{ $item['unit_price'] ?? '' }}"
                                                       {{ $quotation->isComparisonOpen() ? '' : 'readonly' }}>
                                                <span class="input-group-text bg-light currency-display">
                                                    {{ $item['currency'] }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="item-total fw-bold text-primary" 
                                                  id="item_total_{{ $item['id'] }}">
                                                0.000
                                            </span>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   class="form-control notes-input"
                                                   data-item-id="{{ $item['id'] }}"
                                                   value="{{ $item['notes'] ?? '' }}"
                                                   placeholder="ملاحظات..."
                                                   {{ $quotation->isComparisonOpen() ? '' : 'readonly' }}>
                                        </td>
                                        <td class="text-center align-middle">
                                            <div class="form-check">
                                                <input class="form-check-input item-disable-checkbox" 
                                                       type="checkbox"
                                                       data-item-id="{{ $item['id'] }}"
                                                       {{ $quotation->isComparisonOpen() ? '' : 'disabled' }}>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- ملاحظات عامة للمورد -->
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>ملاحظات عامة على عرض المورد</label>
                                    <textarea class="form-control supplier-general-notes" 
                                              id="general_notes_{{ $supplier['id'] }}"
                                              rows="2"
                                              placeholder="أدخل أي ملاحظات عامة من المورد..."
                                              {{ $quotation->isComparisonOpen() ? '' : 'readonly' }}>{{ $supplier['general_notes'] ?? '' }}</textarea>
                                </div>
                                
                                <!-- زر الحفظ الفوري (Ajax) -->
                                <div class="text-end mt-3">
                                    <button type="button" 
                                            class="btn btn-success save-supplier-btn"
                                            data-supplier-id="{{ $supplier['id'] }}"
                                            {{ $quotation->isComparisonOpen() ? '' : 'disabled' }}>
                                        💾 حفظ عرض {{ $supplier['name'] }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- رسالة نجاح -->
<div class="position-fixed top-50 start-50 translate-middle" style="z-index: 1050; display: none;" id="toastContainer">
    <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">
                <span id="toastMessage"></span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<style>
.supplier-card {
    transition: all 0.3s;
    opacity: 0.7;
}
.supplier-card.active {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    opacity: 1;
    border-width: 2px;
}
.supplier-card:hover:not(.active) {
    transform: translateY(-2px);
    opacity: 0.9;
}
.item-row.disabled {
    opacity: 0.5;
    background-color: #f8f9fa;
}
.item-row.disabled input {
    background-color: #e9ecef;
    cursor: not-allowed;
}
.item-row.disabled .item-total {
    color: #999 !important;
}
.currency-display {
    min-width: 60px;
}
.badge.bg-dark {
    font-family: 'Courier New', monospace;
    font-size: 0.8em;
}
.item-total {
    font-size: 1.1em;
    font-weight: bold;
}
.toast {
    opacity: 1 !important;
    background-color: rgba(0, 0, 0, 0.9) !important;
    color: white !important;
    font-weight: bold !important;
    font-size: 16px !important;
    border-radius: 10px !important;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3) !important;
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    // بيانات العرض
    const quotationId = {{ $quotation->id }};
    const csrfToken = '{{ csrf_token() }}';
    const isComparisonOpen = {{ $quotation->isComparisonOpen() ? 'true' : 'false' }};
    
    // تهيئة التوست
    const toastEl = $('#toastContainer .toast');
    const toast = toastEl.length ? new bootstrap.Toast(toastEl[0]) : null;
    
    // ========== دوال الحساب المصححة ==========
    
    /**
     * دالة مساعدة لاستخراج الرقم من النص
     */
    function extractNumberFromText(text) {
        if (!text) return 0;
        const numberPart = text.split(' ')[0];
        return parseFloat(numberPart.replace(/,/g, '')) || 0;
    }
    
    /**
     * حساب إجمالي صنف واحد (السعر × الكمية)
     */
   /**
 * حساب إجمالي صنف واحد (السعر × الكمية) - مصحح
 */
/**
 * حساب إجمالي صنف واحد (السعر × الكمية) - باستخدام data-quantity
 */
function calculateItemTotal(row) {
    const price = parseFloat(row.find('.price-input').val()) || 0;
    const quantity = parseFloat(row.data('quantity')) || 0;
    const itemTotal = price * quantity;
    
    row.find('.item-total').text(itemTotal.toFixed(3));
    
    return itemTotal;
}
    
    /**
     * حساب الإجمالي الكلي للمورد
     */
    function calculateSupplierTotal(supplierId) {
        let itemsTotal = 0;
        
        $(`.supplier-form[data-supplier-id="${supplierId}"] .item-row:not(.disabled)`).each(function() {
            itemsTotal += calculateItemTotal($(this));
        });
        
        const expenses = parseFloat($(`#expense_amount_${supplierId}`).val()) || 0;
        const finalTotal = itemsTotal + expenses;
        const currency = $(`#currency_${supplierId}`).val();
        
        $(`#final_total_${supplierId}`).text(finalTotal.toFixed(3) + ' ' + currency);
        
        return finalTotal;
    }
    
    // ========== Event Listeners ==========
    
    // تغيير المورد المحدد
    $('.supplier-card').on('click', function() {
        const supplierId = $(this).data('supplier-id');
        
        $('.supplier-card').removeClass('active border-primary').addClass('border-secondary');
        $(this).addClass('active border-primary').removeClass('border-secondary');
        
        $('.supplier-form:not(.d-none)').slideUp(300, function() {
            $(this).addClass('d-none');
        });
        
        const targetForm = $(`.supplier-form[data-supplier-id="${supplierId}"]`);
        targetForm
            .removeClass('d-none')
            .hide()
            .slideDown(400)
            .fadeIn(300);
    });
    
    // تغيير السعر
    $(document).on('input', '.price-input', function() {
        const row = $(this).closest('.item-row');
        const supplierForm = row.closest('.supplier-form');
        const supplierId = supplierForm.data('supplier-id');
        
        calculateItemTotal(row);
        calculateSupplierTotal(supplierId);
    });
    
    // تغيير المصروفات
    $(document).on('input', '.expense-amount', function() {
        const supplierId = $(this).attr('id').replace('expense_amount_', '');
        calculateSupplierTotal(supplierId);
    });
    
    // تغيير العملة
    $(document).on('change', '.supplier-currency-select', function() {
        const supplierId = $(this).data('supplier-id');
        const currency = $(this).val();
        
        $(`.supplier-form[data-supplier-id="${supplierId}"] .currency-display`).text(currency);
        $(`#expense_amount_${supplierId}`).siblings('.currency-expense').text(currency);
        
        calculateSupplierTotal(supplierId);
    });
    
    // تعطيل/تفعيل صنف
    $(document).on('change', '.item-disable-checkbox', function() {
        const row = $(this).closest('.item-row');
        const supplierForm = row.closest('.supplier-form');
        const supplierId = supplierForm.data('supplier-id');
        const isDisabled = $(this).is(':checked');
        
        const priceInput = row.find('.price-input');
        const notesInput = row.find('.notes-input');
        
        if (isDisabled) {
            row.addClass('disabled');
            priceInput.prop('disabled', true);
            notesInput.prop('disabled', true);
            row.find('.item-total').text('0.000');
        } else {
            row.removeClass('disabled');
            priceInput.prop('disabled', false);
            notesInput.prop('disabled', false);
            
            const originalValue = priceInput.data('original-value');
            if (originalValue) {
                priceInput.val(originalValue);
            }
            
            calculateItemTotal(row);
        }
        
        calculateSupplierTotal(supplierId);
    });
    
    // حساب الإجماليات عند تحميل الصفحة
    $('.supplier-form').each(function() {
        const supplierId = $(this).data('supplier-id');
        if (supplierId) {
            $(this).find('.item-row:not(.disabled)').each(function() {
                calculateItemTotal($(this));
            });
            calculateSupplierTotal(supplierId);
        }
    });
    
    // ========== حفظ عرض المورد ==========
    $('.save-supplier-btn').on('click', function() {
        const supplierId = $(this).data('supplier-id');
        saveSupplierOffer(supplierId);
    });
    
    function saveSupplierOffer(supplierId) {
        if (!isComparisonOpen) {
            showMessage('المقارنة مغلقة!', 'error');
            return;
        }
        
        const formData = new FormData();
        formData.append('_token', csrfToken);
        formData.append('supplier_id', supplierId);
        
        const supplierForm = $(`.supplier-form[data-supplier-id="${supplierId}"]`);
        const currency = supplierForm.find('.supplier-currency-select').val();
        const generalNotes = supplierForm.find('.supplier-general-notes').val();
        
        const expenseAmount = parseFloat($(`#expense_amount_${supplierId}`).val()) || 0;
        const expenseDescription = $(`#expense_desc_${supplierId}`).val() || '';
        
        formData.append('general_notes', generalNotes);
        formData.append('currency', currency);
        formData.append('additional_expenses', expenseAmount);
        formData.append('expense_description', expenseDescription);
        
        let items = [];
        supplierForm.find('.item-row:not(.disabled)').each(function(index) {
            const priceInput = $(this).find('.price-input');
            const notesInput = $(this).find('.notes-input');
            const quotationItemId = $(this).find('.quotation-item-id').val();
            const supplierItemId = $(this).find('.supplier-item-id').val();
            const price = priceInput.val().trim();
            
            const quantityText = $(this).find('.quantity-badge').text();
            const quantity = extractNumberFromText(quantityText);
            
            if (price) {
                items.push({
                    quotation_item_id: quotationItemId,
                    supplier_item_id: supplierItemId || null,
                    unit_price: price,
                    quantity: quantity,
                    total: price * quantity,
                    currency: currency,
                    notes: notesInput.val().trim() || null
                });
            }
        });
        
        formData.append('items', JSON.stringify(items));
        
        $.ajax({
            url: "{{ route('supplier-quotations.store', ['quotation' => $quotation->id]) }}",
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            beforeSend: function() {
                $(`.save-supplier-btn[data-supplier-id="${supplierId}"]`)
                    .prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm me-2"></span>جاري الحفظ...');
            },
            success: function(response) {
                if (response.success) {
                    showMessage('تم حفظ عرض المورد بنجاح');
                    
                    $(`#supplierStatus_${supplierId}`)
                        .removeClass('bg-secondary')
                        .addClass('bg-success')
                        .text('✅ تم الإدخال');
                    
                    $(`.supplier-card[data-supplier-id="${supplierId}"]`)
                        .removeClass('border-secondary')
                        .addClass('border-success');
                    
                    supplierForm.find('.price-input').each(function() {
                        const currentValue = $(this).val();
                        if (currentValue) {
                            $(this).data('original-value', currentValue);
                        }
                    });
                    
                    $(`#expense_amount_${supplierId}`).data('original-value', expenseAmount);
                    
                    setTimeout(() => {
                        if (toast) {
                            toast.hide();
                            $('#toastContainer').css('display', 'none');
                        }
                    }, 3000);
                    
                } else {
                    showMessage(response.message || 'حدث خطأ غير معروف', 'error');
                }
            },
            error: function(xhr) {
                let errorMessage = 'حدث خطأ أثناء الحفظ';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage += ': ' + xhr.responseJSON.message;
                }
                showMessage(errorMessage, 'error');
            },
            complete: function() {
                $(`.save-supplier-btn[data-supplier-id="${supplierId}"]`)
                    .prop('disabled', false)
                    .html('💾 حفظ عرض ' + $(`.supplier-card[data-supplier-id="${supplierId}"] .card-title`).text().trim());
            }
        });
    }
    
    // ========== عرض الرسائل ==========
    function showMessage(message, type = 'success') {
        if (!toastEl || !toast) return;
        
        $('#toastMessage').text(message);
        
        if (type === 'error') {
            toastEl.removeClass('bg-success').addClass('bg-danger');
        } else {
            toastEl.removeClass('bg-danger').addClass('bg-success');
        }
        
        $('#toastContainer').css('display', 'block');
        toast.show();
    }
    
    // إخفاء التوست عند النقر خارجها
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.toast').length && !$(e.target).closest('.save-supplier-btn').length) {
            if (toast) {
                toast.hide();
                $('#toastContainer').css('display', 'none');
            }
        }
    });
});
</script>
@endsection