{{-- resources/views/purchase_orders/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'تعديل أمر توريد')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-warning text-white">
            <h4 class="mb-0">✏️ تعديل أمر توريد: {{ $order->order_number }}</h4>
            <small class="text-light">يمكنك تعديل المورد والأسعار والملاحظات والخصومات والمصاريف</small>
        </div>
        <div class="card-body">
            @include('partials.alerts')
            
            <!-- ====== التحقق من وجود استلامات ====== -->
            @php
                $hasReceipts = $order->goodsReceipts()->exists();
                $receiptsCount = $order->goodsReceipts()->count();
            @endphp
            
            @if($hasReceipts)
                <div class="alert alert-danger">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div>
                            <h5 class="mb-1 text-danger">⚠️ لا يمكن تعديل هذا الأمر</h5>
                            <p class="mb-0">
                                يوجد <strong>{{ $receiptsCount }}</strong> سند استلام مرتبط بهذا الأمر.
                                <br>
                                <small class="text-muted">لا يمكن تعديل أمر التوريد بعد بدء عملية الاستلام.</small>
                            </p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('purchase_orders.show', $order->id) }}" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-1"></i> العودة للعرض
                        </a>
                        <a href="{{ route('goods-receipts.track', $order->id) }}" class="btn btn-info">
                            <i class="fas fa-eye me-1"></i> متابعة الاستلام
                        </a>
                    </div>
                </div>
            @endif
            
            <!-- معلومات أساسية للعرض فقط -->
            <div class="alert alert-info">
                <div class="row">
                    <div class="col-md-3">
                        <strong>رقم الأمر:</strong> {{ $order->order_number }}
                    </div>
                    <div class="col-md-3">
                        <strong>المخزن:</strong> {{ $order->warehouse->name }}
                    </div>
                    <div class="col-md-3">
                        <strong>الحالة:</strong> 
                        <span class="badge bg-{{ $order->status == 'approved' ? 'warning' : ($order->status == 'partially_received' ? 'info' : 'secondary') }}">
                            {{ __('purchase_orders.status.' . $order->status) }}
                        </span>
                    </div>
                    <div class="col-md-3">
                        <strong>عرض السعر:</strong> {{ $order->quotation->quotation_number ?? 'غير مرتبط' }}
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <strong>تاريخ الإنشاء:</strong> {{ $order->order_date->format('Y-m-d') }}
                    </div>
                    <div class="col-md-4">
                        <strong>تم الإنشاء بواسطة:</strong> {{ $order->createdBy->name ?? 'غير معروف' }}
                    </div>
                    <div class="col-md-4">
                        <strong>عدد سندات الاستلام:</strong> 
                        <span class="badge bg-{{ $hasReceipts ? 'danger' : 'success' }}">
                            {{ $receiptsCount }}
                        </span>
                    </div>
                </div>
            </div>
            
            @if(!$hasReceipts)
            <form action="{{ route('purchase_orders.update', $order->id) }}" method="POST" id="editOrderForm">
                @csrf
                @method('PUT')
                
                <!-- الحقول المخفية -->
                <input type="hidden" name="additional_costs" id="additionalCostsInput" value="{{ json_encode($order->additional_costs ?? []) }}">
                <input type="hidden" name="exchange_rate" id="exchangeRateInput" value="{{ $order->exchange_rate }}">
                <input type="hidden" name="quotation_notes_json" id="quotationNotesJson" value="{{ json_encode($quotationNotes ?? []) }}">
                <input type="hidden" name="order_id" id="orderId" value="{{ $order->id }}">

                <!-- اختيار المورد -->
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">🏢 المورد</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">المورد الحالي</label>
                                <div class="form-control bg-light">
                                    {{ $order->supplier->name ?? 'غير محدد' }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">تغيير المورد</label>
                                <select name="supplier_id" id="supplierSelect" class="form-select">
                                    <option value="{{ $order->supplier_id }}" selected>
                                        {{ $order->supplier->name ?? 'اختر مورداً' }}
                                    </option>
                                    @foreach($availableSuppliers as $supplier)
                                        @if($supplier->id != $order->supplier_id)
                                            <option value="{{ $supplier->id }}">
                                                {{ $supplier->name }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @if($availableSuppliers->count() <= 1)
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        لا يوجد موردين آخرين متاحين لهذا العرض
                                    </small>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الأصناف الحالية -->
                <div class="card border-success mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">🛒 الأصناف المطلوبة</h5>
                        <small class="text-light">يمكنك تقليل الكمية فقط (الحد الأقصى هو الكمية الأصلية)</small>
                    </div>
                    <div class="card-body">
                        <div id="loadingPrices" class="alert alert-info d-none">
                            <i class="fas fa-spinner fa-spin me-2"></i>
                            جاري تحميل أسعار المورد الجديد...
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-success">
                                    <tr>
                                        <th class="text-center" width="5%">#</th>
                                        <th class="text-center" width="20%">الصنف</th>
                                        <th class="text-center" width="12%">الكمية المطلوبة</th>
                                        <th class="text-center" width="8%">الوحدة</th>
                                        <th class="text-center" width="15%">سعر الوحدة</th>
                                        <th class="text-center" width="8%">العملة</th>
                                        <th class="text-center" width="12%">الإجمالي (LYD)</th>
                                        <th class="text-center" width="20%">ملاحظات الصنف</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    @php $counter = 1; @endphp
                                    @foreach($groupedItems as $group)
                                        @foreach($group['original_items'] as $index => $item)
                                            @php
                                                $maxQty = $item->ordered_quantity;
                                            @endphp
                                            <tr class="item-row" data-item-id="{{ $item->id }}" data-product-id="{{ $item->product_id }}" data-quotation-item-id="{{ $item->quotation_item_id }}">
                                                <td class="text-center">
                                                    <span class="badge bg-secondary">{{ $counter }}</span>
                                                    <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                                                    <input type="hidden" name="items[{{ $item->id }}][product_id]" value="{{ $item->product_id }}">
                                                    <input type="hidden" name="items[{{ $item->id }}][quotation_item_id]" value="{{ $item->quotation_item_id }}">
                                                </td>
                                                <td>
                                                    <strong>{{ $item->product->name ?? 'غير محدد' }}</strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        كود: {{ $item->product->barcodes[0] ?? '---' }}
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" name="items[{{ $item->id }}][quantity]" 
                                                               class="form-control text-center quantity-input" 
                                                               value="{{ number_format($item->ordered_quantity, 3) }}"
                                                               step="0.001" min="0.001" 
                                                               max="{{ number_format($item->ordered_quantity, 3) }}"
                                                               required
                                                               data-item-id="{{ $item->id }}"
                                                               data-original-quantity="{{ $item->ordered_quantity }}"
                                                               data-product-name="{{ $item->product->name ?? 'غير محدد' }}"
                                                               onchange="validateQuantity(this)">
                                                    </div>
                                                    <small class="text-muted" style="font-size: 11px; display: block; margin-top: 3px;">
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        الحد الأقصى: {{ number_format($item->ordered_quantity, 3) }}
                                                    </small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-info">{{ $item->product->unit ?? 'قطعة' }}</span>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="number" name="items[{{ $item->id }}][unit_price]" 
                                                               class="form-control text-center price-input" 
                                                               value="{{ number_format($item->unit_price, 3) }}"
                                                               step="0.001" min="0.001" required
                                                               data-item-id="{{ $item->id }}"
                                                               data-original-price="{{ $item->unit_price }}">
                                                        <span class="input-group-text currency-label">
                                                            {{ $item->currency }}
                                                        </span>
                                                    </div>
                                                    <input type="hidden" name="items[{{ $item->id }}][currency]" class="currency-input" value="{{ $item->currency }}">
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-warning currency-badge">{{ $item->currency }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-success item-total" id="itemTotal_{{ $item->id }}">
                                                        {{ number_format($item->total_price_lyd, 3) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <textarea name="items[{{ $item->id }}][notes]" 
                                                              class="form-control form-control-sm item-notes" 
                                                              rows="2">{{ $item->notes }}</textarea>
                                                </td>
                                            </tr>
                                            @php $counter++; @endphp
                                        @endforeach
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="6" class="text-end fw-bold">إجمالي الأصناف:</td>
                                        <td class="text-center fw-bold" id="itemsTotalDisplay">
                                            {{ number_format($itemsTotalLYD, 3) }} LYD
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- المصاريف الإضافية -->
                <div class="card border-warning mb-3">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-money-bill-wave me-2"></i> المصاريف الإضافية
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            يمكنك إضافة أو تعديل مصاريف إضافية على الفاتورة.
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
                                    @if(!empty($order->additional_costs))
                                        @foreach($order->additional_costs as $cost)
                                            <tr class="cost-row" data-cost-id="{{ $loop->index }}">
                                                <td>
                                                    <select class="form-select cost-type" data-cost-id="{{ $loop->index }}">
                                                        @foreach($costTypes as $key => $name)
                                                            <option value="{{ $key }}" {{ $cost['type'] == $key ? 'selected' : '' }}>
                                                                {{ $name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @if($cost['type'] === 'other' && !empty($cost['custom_name']))
                                                        <div class="mt-2 custom-name-container" id="customNameContainer_{{ $loop->index }}">
                                                            <input type="text" class="form-control form-control-sm custom-name-input" 
                                                                   value="{{ $cost['custom_name'] }}" data-cost-id="{{ $loop->index }}">
                                                        </div>
                                                    @else
                                                        <div class="mt-2 custom-name-container d-none" id="customNameContainer_{{ $loop->index }}">
                                                            <input type="text" class="form-control form-control-sm custom-name-input" 
                                                                   placeholder="اكتب اسم المصروف المخصص..." data-cost-id="{{ $loop->index }}">
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control cost-amount" 
                                                           value="{{ $cost['amount'] }}" step="0.001" min="0.001"
                                                           data-cost-id="{{ $loop->index }}">
                                                </td>
                                                <td>
                                                    <select class="form-select cost-currency" data-cost-id="{{ $loop->index }}">
                                                        <option value="LYD" {{ $cost['currency'] == 'LYD' ? 'selected' : '' }}>LYD</option>
                                                        <option value="USD" {{ $cost['currency'] == 'USD' ? 'selected' : '' }}>USD</option>
                                                        <option value="EUR" {{ $cost['currency'] == 'EUR' ? 'selected' : '' }}>EUR</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control cost-notes" 
                                                           value="{{ $cost['notes'] ?? '' }}" data-cost-id="{{ $loop->index }}">
                                                </td>
                                                <td class="text-center align-middle">
                                                    <span class="badge bg-warning cost-lyd-amount" id="costLYD_{{ $loop->index }}">
                                                        {{ number_format($cost['amount_lyd'], 3) }}
                                                    </span>
                                                </td>
                                                <td class="text-center align-middle">
                                                    <button type="button" class="btn btn-sm btn-danger remove-cost-btn" 
                                                            data-cost-id="{{ $loop->index }}">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr class="no-costs-row">
                                            <td colspan="6" class="text-center text-muted py-4">
                                                <i class="fas fa-plus-circle me-2"></i>
                                                لا توجد مصاريف إضافية
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">إجمالي المصاريف الإضافية:</td>
                                        <td class="text-center fw-bold" id="totalAdditionalCostsLYD">
                                            {{ number_format($additionalCostsTotalLYD, 3) }}
                                        </td>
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
                <div class="card border-success mb-3">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-percentage me-2"></i> الخصم</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">نوع الخصم</label>
                                <select name="discount_type" id="discountType" class="form-select">
                                    <option value="none" {{ $order->discount_type == 'none' ? 'selected' : '' }}>لا يوجد خصم</option>
                                    <option value="percentage" {{ $order->discount_type == 'percentage' ? 'selected' : '' }}>نسبة مئوية %</option>
                                    <option value="fixed" {{ $order->discount_type == 'fixed' ? 'selected' : '' }}>مبلغ ثابت</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">قيمة الخصم</label>
                                <div class="input-group">
                                    <input type="number" name="discount_value" id="discountValue" 
                                           class="form-control" value="{{ $order->discount_value ?? 0 }}" 
                                           step="0.001" min="0" {{ $order->discount_type == 'none' ? 'disabled' : '' }}>
                                    <span class="input-group-text" id="discountUnit">
                                        @if($order->discount_type == 'percentage')
                                            %
                                        @elseif($order->discount_type == 'fixed')
                                            {{ $order->original_currency }}
                                        @else
                                            --
                                        @endif
                                    </span>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">مبلغ الخصم</label>
                                <input type="text" id="discountAmountDisplay" 
                                       class="form-control bg-light fw-bold" 
                                       value="{{ number_format($order->discount_amount, 3) }}" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ملخص الإجماليات -->
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-calculator me-2"></i> ملخص الفاتورة</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <small class="text-muted">إجمالي الأصناف</small>
                                <h4 class="mb-0 text-primary" id="itemsTotalDisplay2">
                                    {{ number_format($itemsTotalLYD, 3) }} LYD
                                </h4>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted">+ المصاريف الإضافية</small>
                                <h4 class="mb-0 text-warning" id="costsTotalDisplay">
                                    {{ number_format($additionalCostsTotalLYD, 3) }} LYD
                                </h4>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted">- الخصم</small>
                                <h4 class="mb-0 text-danger" id="discountTotalDisplay">
                                    {{ number_format($order->discount_amount, 3) }} LYD
                                </h4>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted">الإجمالي النهائي</small>
                                <h3 class="mb-0 text-success fw-bold" id="finalTotalDisplay">
                                    {{ number_format($order->final_amount, 3) }} LYD
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- ملاحظات أمر التوريد -->
                <div class="card border-secondary mb-3">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-sticky-note me-2"></i> ملاحظات أمر التوريد</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            يمكنك إضافة أو تعديل ملاحظات أمر التوريد. كل سطر يعتبر ملاحظة منفصلة.
                        </div>
                        
                        <table class="table table-bordered" id="notesTable">
                            <thead class="table-success">
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="85%">الملاحظة</th>
                                    <th width="10%">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody id="notesTableBody">
                                @if(!empty($quotationNotes) && count($quotationNotes) > 0)
                                    @foreach($quotationNotes as $index => $note)
                                        @if(!empty(trim($note)))
                                            <tr class="note-row">
                                                <td class="text-center align-middle">
                                                    <span class="note-number">{{ $index + 1 }}</span>
                                                </td>
                                                <td>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control note-input" 
                                                               value="{{ $note }}" data-note-id="{{ $index }}">
                                                        <button type="button" class="btn btn-outline-secondary copy-note-btn" title="نسخ الملاحظة">
                                                            <i class="fas fa-copy"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                                <td class="text-center align-middle">
                                                    <button type="button" class="btn btn-sm btn-danger remove-note-btn">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                @else
                                    <tr class="no-notes-row">
                                        <td colspan="3" class="text-center text-muted py-3">
                                            <i class="fas fa-plus-circle me-2"></i>
                                            لا توجد ملاحظات
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                        
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-sm btn-primary" id="addNoteRow">
                                <i class="fas fa-plus me-1"></i> إضافة سطر
                            </button>
                            <button type="button" class="btn btn-sm btn-danger" id="clearNotesBtn">
                                <i class="fas fa-trash-alt me-1"></i> مسح الكل
                            </button>
                        </div>
                    </div>
                </div>

                <!-- أزرار الحفظ والإلغاء -->
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg px-5" id="submitBtn">
                        <i class="fas fa-save me-2"></i> حفظ التعديلات
                    </button>
                    <a href="{{ route('purchase_orders.show', $order->id) }}" class="btn btn-secondary btn-lg px-5">
                        <i class="fas fa-times me-2"></i> إلغاء
                    </a>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>

<!-- البرامج النصية -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
<script>
$(document).ready(function() {
    // ========== تهيئة المتغيرات ==========
    let noteCounter = {{ count($quotationNotes) > 0 ? count($quotationNotes) : 1 }};
    let costCounter = {{ !empty($order->additional_costs) ? count($order->additional_costs) : 1 }};
    let isUpdatingPrices = false;
    
    const costTypes = @json($costTypes);
    const orderId = $('#orderId').val();
    const supplierPrices = @json($supplierPrices);
    const currentSupplierId = {{ $order->supplier_id }};

    // ========== التحقق من الكمية (منع الزيادة) ==========
    function validateQuantity(input) {
        const maxQuantity = parseFloat($(input).attr('max')) || 0;
        const currentValue = parseFloat($(input).val()) || 0;
        const productName = $(input).data('product-name') || 'غير محدد';
        const itemId = $(input).data('item-id');
        
        // إذا كانت الكمية أكبر من الحد الأقصى
        if (currentValue > maxQuantity) {
            Swal.fire({
                icon: 'warning',
                title: '⚠️ كمية غير مسموحة',
                html: `
                    <div class="text-start">
                        <p><strong>الصنف:</strong> ${productName}</p>
                        <p><strong>الكمية المدخلة:</strong> ${currentValue.toFixed(3)}</p>
                        <p><strong>الحد الأقصى المسموح:</strong> ${maxQuantity.toFixed(3)}</p>
                        <hr>
                        <p class="text-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            لا يمكن زيادة الكمية عن الكمية الأصلية في أمر التوريد.
                        </p>
                    </div>
                `,
                confirmButtonText: 'حسناً',
                confirmButtonColor: '#d33'
            });
            
            $(input).val(maxQuantity.toFixed(3));
            $(input).addClass('is-invalid');
            calculateItemTotal(itemId);
            calculateFinalTotal();
            
            setTimeout(() => {
                $(input).removeClass('is-invalid');
            }, 3000);
            
            return false;
        }
        
        // إذا كانت الكمية أقل من الصفر
        if (currentValue <= 0) {
            Swal.fire({
                icon: 'error',
                title: '❌ كمية غير صالحة',
                text: `الكمية للصنف "${productName}" يجب أن تكون أكبر من صفر`,
                confirmButtonText: 'حسناً'
            });
            
            $(input).val('0.001');
            $(input).addClass('is-invalid');
            
            setTimeout(() => {
                $(input).removeClass('is-invalid');
            }, 3000);
            
            return false;
        }
        
        $(input).removeClass('is-invalid');
        
        if (parseFloat($(input).data('original-quantity')) !== currentValue) {
            $(input).addClass('bg-warning-subtle');
            setTimeout(() => {
                $(input).removeClass('bg-warning-subtle');
            }, 2000);
        }
        
        calculateItemTotal(itemId);
        calculateFinalTotal();
        
        return true;
    }

    // ========== ربط الحدث مع حقل الكمية ==========
    $(document).on('input', '.quantity-input', function() {
        const maxQuantity = parseFloat($(this).attr('max')) || 0;
        const currentValue = parseFloat($(this).val()) || 0;
        
        if (currentValue > maxQuantity) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    $(document).on('change', '.quantity-input', function() {
        validateQuantity(this);
    });

    // ========== تغيير الكمية (حدث إضافي) ==========
    $(document).on('input', '.quantity-input', function() {
        const itemId = $(this).data('item-id');
        // نستخدم setTimeout لتجنب التداخل مع التحقق
        setTimeout(() => {
            calculateItemTotal(itemId);
            calculateFinalTotal();
        }, 100);
    });

    // ========== تغيير المورد ==========
    $('#supplierSelect').on('change', function() {
        const newSupplierId = $(this).val();
        const oldSupplierId = currentSupplierId;
        
        if (newSupplierId == oldSupplierId) {
            restoreOriginalPrices();
            return;
        }
        
        $('#loadingPrices').removeClass('d-none');
        isUpdatingPrices = true;
        
        $.ajax({
            url: '{{ route("purchase_orders.get_supplier_prices") }}',
            type: 'POST',
            data: {
                order_id: orderId,
                supplier_id: newSupplierId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                $('#loadingPrices').addClass('d-none');
                isUpdatingPrices = false;
                
                if (response.success) {
                    updateItemPrices(response.data.items);
                    showToast('تم تحديث أسعار المورد بنجاح', 'success');
                } else {
                    showToast(response.message || 'حدث خطأ في جلب الأسعار', 'error');
                    $('#supplierSelect').val(oldSupplierId);
                    restoreOriginalPrices();
                }
            },
            error: function(xhr) {
                $('#loadingPrices').addClass('d-none');
                isUpdatingPrices = false;
                
                let errorMsg = 'حدث خطأ في جلب الأسعار';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                showToast(errorMsg, 'error');
                $('#supplierSelect').val(oldSupplierId);
                restoreOriginalPrices();
            }
        });
    });

    /**
     * تحديث أسعار الأصناف من بيانات المورد الجديد
     */
    function updateItemPrices(itemsData) {
        const newPrices = {};
        itemsData.forEach(function(item) {
            newPrices[item.item_id] = {
                price: item.unit_price,
                currency: item.currency,
                notes: item.notes || ''
            };
        });
        
        $('.item-row').each(function() {
            const itemId = $(this).data('item-id');
            const priceData = newPrices[itemId];
            
            if (priceData) {
                const priceInput = $(`input[name="items[${itemId}][unit_price]"]`);
                const oldPrice = parseFloat(priceInput.val()) || 0;
                const newPrice = priceData.price;
                
                priceInput.data('original-price', oldPrice);
                priceInput.val(newPrice.toFixed(3));
                
                const currencyInput = $(`input[name="items[${itemId}][currency]"]`);
                currencyInput.val(priceData.currency);
                
                const currencyBadge = $(this).find('.currency-badge');
                currencyBadge.text(priceData.currency);
                
                const currencyLabel = $(this).find('.currency-label');
                currencyLabel.text(priceData.currency);
                
                if (priceData.notes) {
                    const notesTextarea = $(`textarea[name="items[${itemId}][notes]"]`);
                    const oldNotes = notesTextarea.val() || '';
                    if (oldNotes && !oldNotes.includes(priceData.notes)) {
                        notesTextarea.val(oldNotes + ' | ' + priceData.notes);
                    } else if (!oldNotes) {
                        notesTextarea.val(priceData.notes);
                    }
                }
                
                calculateItemTotal(itemId);
                
                const priceInputField = $(`input[name="items[${itemId}][unit_price]"]`);
                priceInputField.addClass('bg-warning-subtle');
                setTimeout(function() {
                    priceInputField.removeClass('bg-warning-subtle');
                }, 3000);
            }
        });
        
        calculateFinalTotal();
    }

    /**
     * استعادة الأسعار الأصلية
     */
    function restoreOriginalPrices() {
        $('.item-row').each(function() {
            const itemId = $(this).data('item-id');
            const priceInput = $(`input[name="items[${itemId}][unit_price]"]`);
            const originalPrice = priceInput.data('original-price');
            
            if (originalPrice !== undefined) {
                priceInput.val(originalPrice);
                calculateItemTotal(itemId);
            }
        });
        
        calculateFinalTotal();
        showToast('تم استعادة الأسعار الأصلية', 'info');
    }

    // ========== دوال حساب الإجماليات ==========
    function calculateItemTotal(itemId) {
        const quantity = parseFloat($(`input[name="items[${itemId}][quantity]"]`).val()) || 0;
        const price = parseFloat($(`input[name="items[${itemId}][unit_price]"]`).val()) || 0;
        const currency = $(`input[name="items[${itemId}][currency]"]`).val() || 'LYD';
        const exchangeRate = parseFloat($('#exchangeRateInput').val()) || 1;
        
        let totalLYD = quantity * price;
        if (currency !== 'LYD') {
            totalLYD = totalLYD * exchangeRate;
        }
        
        $(`#itemTotal_${itemId}`).text(totalLYD.toFixed(3));
    }

    function calculateItemsTotal() {
        let total = 0;
        $('.price-input').each(function() {
            const itemId = $(this).data('item-id');
            const rowTotal = parseFloat($(`#itemTotal_${itemId}`).text()) || 0;
            total += rowTotal;
        });
        
        $('#itemsTotalDisplay').text(total.toFixed(3) + ' LYD');
        $('#itemsTotalDisplay2').text(total.toFixed(3) + ' LYD');
        return total;
    }

    function calculateFinalTotal() {
        const itemsTotal = calculateItemsTotal();
        const costsTotal = parseFloat($('#totalAdditionalCostsLYD').text()) || 0;
        const discountAmount = parseFloat($('#discountAmountDisplay').val()) || 0;
        
        const finalTotal = Math.max(0, (itemsTotal - discountAmount) + costsTotal);
        $('#finalTotalDisplay').text(finalTotal.toFixed(3) + ' LYD');
    }

    // ========== إدارة المصاريف الإضافية ==========
    $('#addCostRow').on('click', function() {
        if ($('.no-costs-row').length > 0) {
            $('.no-costs-row').remove();
        }
        
        const selectedCurrency = '{{ $order->original_currency }}';
        const newRow = $(`
            <tr class="cost-row" data-cost-id="${costCounter}">
                <td>
                    <select class="form-select cost-type" data-cost-id="${costCounter}">
                        @foreach($costTypes as $key => $name)
                            <option value="{{ $key }}">{{ $name }}</option>
                        @endforeach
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
                    <button type="button" class="btn btn-sm btn-danger remove-cost-btn" 
                            data-cost-id="${costCounter}" title="حذف المصروف">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `);
        
        $('#additionalCostsBody').append(newRow);
        costCounter++;
        updateCostsSummary();
        saveCostsToJson();
    });
    
    $(document).on('click', '.remove-cost-btn', function() {
        const costId = $(this).data('cost-id');
        Swal.fire({
            title: 'تأكيد الحذف',
            text: 'هل أنت متأكد من حذف هذا المصروف؟',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'نعم، احذف',
            cancelButtonText: 'إلغاء'
        }).then((result) => {
            if (result.isConfirmed) {
                $(`.cost-row[data-cost-id="${costId}"]`).fadeOut(300, function() {
                    $(this).remove();
                    
                    if ($('.cost-row').length === 0) {
                        $('#additionalCostsBody').html(`
                            <tr class="no-costs-row">
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="fas fa-plus-circle me-2"></i>
                                    لا توجد مصاريف إضافية
                                </td>
                            </tr>
                        `);
                        costCounter = 1;
                    }
                    
                    updateCostsSummary();
                    saveCostsToJson();
                    calculateFinalTotal();
                });
            }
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
        calculateFinalTotal();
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
        const exchangeRate = parseFloat($('#exchangeRateInput').val()) || 1;
        
        let amountLYD = amount;
        if (currency !== 'LYD') {
            amountLYD = amount * exchangeRate;
        }
        
        $(`#costLYD_${costId}`).text(amountLYD.toFixed(3));
        updateCostsSummary();
    }

    function updateCostsSummary() {
        let totalLYD = 0;
        $('.cost-lyd-amount').each(function() {
            totalLYD += parseFloat($(this).text()) || 0;
        });
        
        $('#totalAdditionalCostsLYD').text(totalLYD.toFixed(3));
        $('#costsTotalDisplay').text(totalLYD.toFixed(3) + ' LYD');
        $('#clearCostsBtn').prop('disabled', $('.cost-row').length === 0);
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
                const amountLYD = parseFloat($(`#costLYD_${costId}`).text()) || 0;
                costs.push({
                    id: costId,
                    type: type,
                    name: name,
                    custom_name: type === 'other' ? customName : null,
                    amount: amount,
                    currency: currency,
                    notes: notes,
                    amount_lyd: amountLYD,
                    created_at: new Date().toISOString()
                });
            }
        });
        
        $('#additionalCostsInput').val(costs.length > 0 ? JSON.stringify(costs) : '[]');
    }

    // ========== إدارة الخصم ==========
    $('#discountType').on('change', function() {
        const type = $(this).val();
        const discountValue = $('#discountValue');
        const selectedCurrency = '{{ $order->original_currency }}';
        
        if (type === 'none') {
            discountValue.prop('disabled', true).val('0');
            $('#discountUnit').text('--');
        } else if (type === 'percentage') {
            discountValue.prop('disabled', false)
                .attr('placeholder', 'النسبة المئوية')
                .attr('max', '100')
                .val('{{ $order->discount_type == "percentage" ? $order->discount_value : 0 }}');
            $('#discountUnit').text('%');
        } else if (type === 'fixed') {
            discountValue.prop('disabled', false)
                .attr('placeholder', 'المبلغ')
                .removeAttr('max')
                .val('{{ $order->discount_type == "fixed" ? $order->discount_value : 0 }}');
            $('#discountUnit').text(selectedCurrency);
        }
        
        calculateDiscount();
    });
    
    $('#discountValue').on('input', function() {
        calculateDiscount();
    });

    function calculateDiscount() {
        const type = $('#discountType').val();
        const value = parseFloat($('#discountValue').val()) || 0;
        const itemsTotal = calculateItemsTotal();
        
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

    // ========== إدارة الملاحظات ==========
    $('#addNoteRow').on('click', function() {
        if ($('.no-notes-row').length > 0) {
            $('.no-notes-row').remove();
        }
        
        const newRow = $(`
            <tr class="note-row">
                <td class="text-center align-middle">
                    <span class="note-number">${noteCounter}</span>
                </td>
                <td>
                    <div class="input-group">
                        <input type="text" class="form-control note-input" 
                               placeholder="أدخل ملاحظة هنا..." data-note-id="${noteCounter}">
                        <button type="button" class="btn btn-outline-secondary copy-note-btn" 
                                title="نسخ الملاحظة" data-note-id="${noteCounter}">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-sm btn-danger remove-note-btn" 
                            title="حذف الملاحظة">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `);
        
        $('#notesTableBody').append(newRow);
        noteCounter++;
        saveNotesToJson();
    });
    
    $(document).on('click', '.remove-note-btn', function() {
        const row = $(this).closest('.note-row');
        Swal.fire({
            title: 'تأكيد الحذف',
            text: 'هل أنت متأكد من حذف هذه الملاحظة؟',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'نعم، احذف',
            cancelButtonText: 'إلغاء'
        }).then((result) => {
            if (result.isConfirmed) {
                row.fadeOut(300, function() {
                    $(this).remove();
                    
                    if ($('.note-row').length === 0) {
                        $('#notesTableBody').html(`
                            <tr class="no-notes-row">
                                <td colspan="3" class="text-center text-muted py-3">
                                    <i class="fas fa-plus-circle me-2"></i>
                                    لا توجد ملاحظات
                                </td>
                            </tr>
                        `);
                        noteCounter = 1;
                    }
                    
                    saveNotesToJson();
                });
            }
        });
    });
    
    $(document).on('input', '.note-input', function() {
        saveNotesToJson();
    });
    
    $(document).on('click', '.copy-note-btn', function() {
        const noteId = $(this).data('note-id');
        const noteText = $(`.note-input[data-note-id="${noteId}"]`).val();
        
        if (noteText.trim()) {
            navigator.clipboard.writeText(noteText).then(() => {
                showToast('تم نسخ الملاحظة إلى الحافظة', 'success');
            }).catch(() => {
                showToast('فشل في نسخ الملاحظة', 'error');
            });
        }
    });
    
    $('#clearNotesBtn').on('click', function() {
        if ($('.note-row').length === 0) return;
        
        Swal.fire({
            title: 'تأكيد مسح الكل',
            text: 'هل أنت متأكد من مسح جميع الملاحظات؟',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'نعم، امسح الكل',
            cancelButtonText: 'إلغاء'
        }).then((result) => {
            if (result.isConfirmed) {
                $('.note-row').fadeOut(300, function() {
                    $('#notesTableBody').html(`
                        <tr class="no-notes-row">
                            <td colspan="3" class="text-center text-muted py-3">
                                <i class="fas fa-plus-circle me-2"></i>
                                لا توجد ملاحظات
                            </td>
                        </tr>
                    `);
                    noteCounter = 1;
                    saveNotesToJson();
                });
            }
        });
    });

    function saveNotesToJson() {
        const notes = [];
        $('.note-input').each(function() {
            const noteText = $(this).val().trim();
            if (noteText) {
                notes.push(noteText);
            }
        });
        
        $('#quotationNotesJson').val(notes.length > 0 ? JSON.stringify(notes) : '[]');
    }

    // ========== دوال مساعدة ==========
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

    // ========== معالجة إرسال النموذج ==========
    $('#editOrderForm').on('submit', function(e) {
        e.preventDefault();
        
        saveNotesToJson();
        saveCostsToJson();
        
        let hasError = false;
        let errorMessages = [];
        
        // التحقق من الكميات (مع منع الزيادة)
        $('.item-row').each(function() {
            const quantity = parseFloat($(this).find('.quantity-input').val()) || 0;
            const maxQuantity = parseFloat($(this).find('.quantity-input').attr('max')) || 0;
            const price = parseFloat($(this).find('.price-input').val()) || 0;
            const productName = $(this).find('strong').text().trim();
            
            if (quantity <= 0) {
                errorMessages.push(`الكمية للصنف "${productName}" يجب أن تكون أكبر من صفر`);
                hasError = true;
                $(this).find('.quantity-input').addClass('is-invalid');
            } else if (quantity > maxQuantity) {
                errorMessages.push(`الكمية للصنف "${productName}" (${quantity.toFixed(3)}) تتجاوز الحد الأقصى (${maxQuantity.toFixed(3)})`);
                hasError = true;
                $(this).find('.quantity-input').addClass('is-invalid');
            } else {
                $(this).find('.quantity-input').removeClass('is-invalid');
            }
            
            if (price <= 0) {
                errorMessages.push(`سعر الصنف "${productName}" يجب أن يكون أكبر من صفر`);
                hasError = true;
                $(this).find('.price-input').addClass('is-invalid');
            } else {
                $(this).find('.price-input').removeClass('is-invalid');
            }
        });
        
        // التحقق من الخصم
        const discountType = $('#discountType').val();
        const discountValue = parseFloat($('#discountValue').val()) || 0;
        
        if (discountType === 'percentage' && (discountValue < 0 || discountValue > 100)) {
            errorMessages.push('نسبة الخصم يجب أن تكون بين 0 و 100');
            hasError = true;
            $('#discountValue').addClass('is-invalid');
        } else if (discountType === 'fixed' && discountValue < 0) {
            errorMessages.push('قيمة الخصم الثابتة يجب أن تكون أكبر من أو تساوي صفر');
            hasError = true;
            $('#discountValue').addClass('is-invalid');
        } else {
            $('#discountValue').removeClass('is-invalid');
        }
        
        if (hasError) {
            const errorHtml = errorMessages.map(msg => `<li>${msg}</li>`).join('');
            Swal.fire({
                icon: 'error',
                title: 'خطأ في البيانات',
                html: `<div class="text-start"><ul>${errorHtml}</ul></div>`,
                confirmButtonText: 'حسناً'
            });
            return false;
        }
        
        Swal.fire({
            title: 'تأكيد التعديل',
            html: `
                <div class="text-start">
                    <p>هل أنت متأكد من حفظ التعديلات؟</p>
                    <div class="alert alert-light border">
                        <strong>ملخص التعديلات:</strong><br>
                        • إجمالي الأصناف: <strong>${$('#itemsTotalDisplay').text()}</strong><br>
                        • المصاريف الإضافية: <strong>${$('#costsTotalDisplay').text()}</strong><br>
                        • الخصم: <strong>${$('#discountTotalDisplay').text()}</strong><br>
                        • الإجمالي النهائي: <strong>${$('#finalTotalDisplay').text()}</strong>
                    </div>
                    <small class="text-muted d-block mt-2">
                        <i class="fas fa-info-circle me-1"></i>
                        سيتم تحديث الكميات والأسعار والملاحظات والخصومات والمصاريف.
                    </small>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'نعم، حفظ التعديلات',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            width: '600px'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#submitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> جاري الحفظ...');
                this.submit();
            }
        });
        
        return false;
    });

    // ========== تهيئة أولية ==========
    setTimeout(function() {
        $('.price-input').each(function() {
            calculateItemTotal($(this).data('item-id'));
        });
        
        updateCostsSummary();
        calculateFinalTotal();
        saveNotesToJson();
        saveCostsToJson();
        
        console.log('تم تحميل صفحة التعديل بنجاح', {
            orderId: orderId,
            currentSupplierId: currentSupplierId,
            itemsCount: $('.item-row').length,
            hasReceipts: {{ $hasReceipts ? 'true' : 'false' }}
        });
    }, 300);
});
</script>

<style>
/* تحسينات CSS */
.price-input:focus, .quantity-input:focus {
    border-color: #0d6efd;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

.price-input.is-invalid, .quantity-input.is-invalid {
    border-color: #dc3545;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
}

.item-total {
    font-size: 1rem;
    font-weight: bold;
    padding: 5px 10px;
}

.cost-lyd-amount {
    font-size: 0.9rem;
    font-weight: bold;
    padding: 5px 8px;
}

#finalTotalDisplay {
    font-size: 1.5rem;
    font-weight: bold;
}

.custom-name-container {
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.remove-cost-btn:hover, .remove-note-btn:hover {
    transform: scale(1.1);
    transition: transform 0.2s;
}

.copy-note-btn:hover {
    background-color: #6c757d;
    color: white;
    transition: all 0.2s;
}

.table td, .table th {
    vertical-align: middle;
}

.table tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
}

.btn-warning {
    background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
    border: none;
}

.btn-danger {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    border: none;
}

.bg-warning-subtle {
    background-color: #fff3cd !important;
    transition: background-color 0.5s;
}

#loadingPrices {
    border-right: 4px solid #0d6efd;
}

/* تحسينات للهواتف */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.9rem;
    }
    
    .btn-lg {
        padding: 0.5rem 1.5rem;
        font-size: 1rem;
    }
    
    .alert-info .row {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>
@endsection