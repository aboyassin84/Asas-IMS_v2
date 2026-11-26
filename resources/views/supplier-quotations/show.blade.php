@extends('layouts.app')

@section('title', 'إدخال عرض المورد')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">💰 إدخال عرض المورد</h4>
            <a href="{{ route('supplier-quotations.index', $quotation->id) }}" class="btn btn-light btn-sm">
                ↩ العودة للعروض
            </a>
        </div>
        
        <div class="card-body">
            <!-- معلومات الأساسية -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card border-info">
                        <div class="card-body">
                            <h6 class="card-title text-info">📋 معلومات العرض</h6>
                            <p class="mb-1"><strong>رقم العرض:</strong> {{ $quotation->quotation_number }}</p>
                            <p class="mb-1"><strong>المخزن:</strong> {{ $quotation->warehouse->name }}</p>
                            <p class="mb-0"><strong>عدد الأصناف:</strong> {{ $quotation->items->count() }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card border-success">
                        <div class="card-body">
                            <h6 class="card-title text-success">👥 معلومات المورد</h6>
                            <p class="mb-1"><strong>اسم المورد:</strong> {{ $supplierResponse->supplier->name }}</p>
                            <p class="mb-1"><strong>الحالة:</strong>
                                <span class="badge bg-{{ $supplierResponse->status === 'submitted' ? 'success' : 'warning' }}">
                                    {{ $supplierResponse->status === 'submitted' ? 'تم الإدخال' : 'قيد الإدخال' }}
                                </span>
                            </p>
                            <p class="mb-0">
                                <strong>آخر تحديث:</strong>
                                {{ $supplierResponse->updated_at ? $supplierResponse->updated_at->format('Y-m-d H:i') : 'لم يتم بعد' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- نموذج إدخال الأسعار -->
            <form id="supplierOfferForm" method="POST" 
                  action="{{ route('supplier-quotations.store', ['quotation' => $quotation->id, 'supplier' => $supplierResponse->supplier_id]) }}">
                @csrf
                
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">📝 إدخال الأسعار</h5>
                    </div>
                    <div class="card-body">
                        @if(!$quotation->isComparisonOpen())
                            <div class="alert alert-danger">
                                <i class="fas fa-lock me-2"></i>
                                المقارنة مغلقة! لا يمكن إضافة أو تعديل العروض بعد إنشاء أمر توريد.
                            </div>
                        @endif
                        
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-success">
                                    <tr>
                                        <th width="35%">الصنف</th>
                                        <th width="15%">الكمية</th>
                                        <th width="15%">الوحدة</th>
                                        <th width="15%">السعر</th>
                                        <th width="10%">العملة</th>
                                        <th width="10%">ملاحظات</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTable">
                                    @foreach($items as $index => $item)
                                    <tr>
                                        <td>
                                            <strong>{{ $item['product_name'] }}</strong>
                                            <input type="hidden" name="items[{{ $index }}][quotation_item_id]" 
                                                   value="{{ $item['id'] }}">
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary">{{ number_format($item['quantity'], 3) }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $item['unit'] }}</span>
                                        </td>
                                        <td>
                                            <input type="number" 
                                                   name="items[{{ $index }}][unit_price]" 
                                                   class="form-control text-center price-input" 
                                                   value="{{ $item['unit_price'] ?? '' }}"
                                                   step="0.001" 
                                                   min="0"
                                                   placeholder="0.000"
                                                   {{ !$quotation->isComparisonOpen() ? 'readonly' : '' }}>
                                        </td>
                                        <td>
                                            <select name="items[{{ $index }}][currency]" 
                                                    class="form-control currency-select">
                                                @foreach($currencies as $currency)
                                                <option value="{{ $currency }}" 
                                                        {{ ($item['currency'] ?? 'LYD') == $currency ? 'selected' : '' }}>
                                                    {{ $currency }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   name="items[{{ $index }}][notes]" 
                                                   class="form-control notes-input" 
                                                   value="{{ $item['notes'] ?? '' }}"
                                                   placeholder="ملاحظات..."
                                                   {{ !$quotation->isComparisonOpen() ? 'readonly' : '' }}>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- ملاحظات عامة -->
                        <div class="mb-3">
                            <label class="form-label">ملاحظات عامة على العرض</label>
                            <textarea name="general_notes" class="form-control" rows="2" 
                                      {{ !$quotation->isComparisonOpen() ? 'readonly' : '' }}
                                      placeholder="أدخل أي ملاحظات عامة من المورد...">{{ $supplierResponse->notes }}</textarea>
                        </div>
                    </div>
                </div>
                
                <!-- أزرار الحفظ -->
                <div class="text-center mt-4">
                    @if($quotation->isComparisonOpen())
                    <button type="submit" class="btn btn-success btn-lg px-5">
                        💾 حفظ عرض المورد
                    </button>
                    @endif
                    
                    <a href="{{ route('supplier-quotations.index', $quotation->id) }}" 
                       class="btn btn-secondary btn-lg px-5">
                        ↩ إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    // عند تغيير السعر، تحديث التنسيق
    $('.price-input').on('change', function() {
        let value = parseFloat($(this).val());
        if (!isNaN(value) && value >= 0) {
            $(this).val(value.toFixed(3));
        } else {
            $(this).val('');
        }
    });
    
    // التحقق قبل الإرسال
    $('#supplierOfferForm').on('submit', function(e) {
        if (!confirm('هل تريد حفظ عرض المورد؟')) {
            e.preventDefault();
            return false;
        }
        
        // التحقق من إدخال سعر واحد على الأقل
        let hasPrice = false;
        $('.price-input').each(function() {
            if ($(this).val().trim() !== '') {
                hasPrice = true;
                return false; // break
            }
        });
        
        if (!hasPrice) {
            e.preventDefault();
            alert('يرجى إدخال سعر واحد على الأقل!');
            return false;
        }
    });
});
</script>
@endsection