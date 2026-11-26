@extends('layouts.app')

@section('title', 'تعديل عرض السعر - ' . $quotation->quotation_number)

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
        <div class="card-body p-4">
            
            <!-- رأس الصفحة - تعديل -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="mb-1" style="color: #e74c3c; font-weight: bold;">
                        <i class="fas fa-edit me-2"></i>تعديل عرض السعر
                    </h3>
                    <p class="text-muted mb-0">
                        <span class="badge bg-secondary">رقم العرض: {{ $quotation->quotation_number }}</span>
                        
                        {{-- ✅ تعديل: عرض طلبات الشراء المتعددة --}}
                        <span class="badge bg-info ms-2">
                            طلبات شراء: 
                            @foreach($quotation->purchaseRequests as $index => $pr)
                                {{ $pr->request_number }}@if(!$loop->last), @endif
                            @endforeach
                        </span>
                        
                        {{-- عرض عدد الطلبات --}}
                        <span class="badge bg-primary ms-2">
                            <i class="fas fa-copy me-1"></i>
                            {{ $quotation->purchaseRequests->count() }} طلب
                        </span>
                    </p>
                </div>
                <div>
                    <span class="badge bg-{{ $quotation->status == 'complete' ? 'success' : 'warning' }} px-3 py-2">
                        {{ $quotation->status == 'complete' ? 'عرض مكتمل' : 'عرض غير مكتمل' }}
                    </span>
                    <span class="badge bg-{{ $quotation->type == 'multi' ? 'info' : 'secondary' }} px-3 py-2 ms-2">
                        {{ $quotation->type == 'multi' ? 'عرض متعدد' : 'عرض فردي' }}
                    </span>
                </div>
            </div>

            <!-- رسالة توضيحية - تعديل الموردين فقط -->
            <div class="alert alert-warning border-0 border-end border-4 border-warning mb-4" style="background-color: #fff3cd;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-info-circle fa-2x me-3"></i>
                    <div>
                        <h5 class="alert-heading mb-1">تعديل الموردين فقط</h5>
                        <p class="mb-0">يمكنك إضافة أو إزالة الموردين في هذا العرض. الأصناف والكميات غير قابلة للتعديل.</p>
                    </div>
                </div>
            </div>

            <!-- معلومات العرض -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="info-box">
                        <div class="info-label">المخزن</div>
                        <div class="info-value">{{ $quotation->warehouse->name }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-box">
                        <div class="info-label">تاريخ الإنشاء</div>
                        <div class="info-value">{{ $quotation->created_at->format('Y-m-d') }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-box">
                        <div class="info-label">المنشئ</div>
                        <div class="info-value">{{ $quotation->createdBy->name ?? 'نظام إدارة المخازن' }}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-box">
                        <div class="info-label">عدد الموردين</div>
                        <div class="info-value" id="suppliersCount">{{ $quotation->suppliers->count() }}</div>
                    </div>
                </div>
            </div>

            <!-- نموذج التعديل - الموردين فقط -->
            <form action="{{ route('quotations.update', $quotation->id) }}" method="POST" id="editQuotationForm">
                @csrf
                @method('PUT')
                
                <!-- ========== قسم الموردين - قابل للتعديل ========== -->
                <div class="suppliers-section mb-4">
                    <div class="section-title d-flex justify-content-between align-items-center">
                        <span>🏢 الموردين <span class="text-danger">*</span></span>
                        <small class="text-white-50">يمكنك اختيار أكثر من مورد</small>
                    </div>
                    
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <select name="suppliers[]" id="suppliersSelect" class="form-select select2" multiple required>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" 
                                        {{ in_array($supplier->id, $currentSupplierIds) ? 'selected' : '' }}
                                        data-phone="{{ $supplier->phone }}"
                                        data-email="{{ $supplier->email }}">
                                        {{ $supplier->name }}
                                        @if($supplier->phone || $supplier->email)
                                            ({{ $supplier->phone ?? '' }} {{ $supplier->email ? '| ' . $supplier->email : '' }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        اضغط Ctrl لتحديد أكثر من مورد
                                    </small>
                                </div>
                                <span class="badge bg-primary" id="selectedCount">
                                    المختار: {{ count($currentSupplierIds) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== قسم الأصناف - للعرض فقط ========== -->
                <div class="table-section mb-4">
                    <div class="section-title d-flex justify-content-between align-items-center">
                        <span>📦 الأصناف المطلوبة</span>
                        <small class="text-white-50">
                            إجمالي الكميات: {{ number_format($stats['total_quantity'], 3) }}
                        </small>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th width="4%">#</th>
                                    <th width="35%">اسم الصنف</th>
                                    <th width="10%">الكمية</th>
                                    <th width="8%">الوحدة</th>
                                    <th width="25%">طلب الشراء</th>
                                    <th width="18%">ملاحظات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupedItems as $index => $item)
                                <tr>
                                    <td class="text-center"><strong>{{ $index + 1 }}</strong></td>
                                    <td style="text-align: right; padding-right: 15px;">
                                        <strong>{{ $item['product']->name ?? 'غير محدد' }}</strong>
                                        @if($item['product'] && $item['product']->code)
                                        <br>
                                        <small class="text-muted">كود: {{ $item['product']->code }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <strong style="color: #e74c3c; font-size: 1.1rem;">
                                            {{ number_format($item['quantity'], 3) }}
                                        </strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">
                                            {{ $item['unit'] }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; padding-right: 15px;">
                                        <span class="badge bg-info">
                                            {{ $item['purchase_request_number'] }}
                                        </span>
                                        @if(isset($item['purchase_request_items']) && count($item['purchase_request_items']) > 0)
                                            @foreach($item['purchase_request_items'] as $prItem)
                                                <div class="small text-muted mt-1">
                                                    طلب: {{ number_format($prItem->quantity, 3) }}
                                                </div>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td>
                                        @if($item['notes'])
                                            <small class="text-muted">{{ $item['notes'] }}</small>
                                        @else
                                            <small class="text-muted">-</small>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background-color: #e8f5e8; font-weight: bold;">
                                    <td colspan="2" class="text-center">الإجمالي</td>
                                    <td class="text-center" style="color: #2e7d32; font-size: 1.2rem;">
                                        {{ number_format($stats['total_quantity'], 3) }}
                                    </td>
                                    <td class="text-center">-</td>
                                    <td class="text-center" colspan="2">
                                        <small>
                                            {{ $stats['total_original_items'] }} سطر
                                            ← 
                                            {{ $stats['total_items'] }} صنف
                                        </small>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- ========== الملاحظات - اختياري ========== -->
                <div class="additional-info mb-4">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="notes-card">
                                <div class="notes-title">📝 ملاحظات التعديل</div>
                                <div class="notes-body">
                                    <textarea name="notes[]" class="form-control" rows="2" 
                                              placeholder="أدخل أي ملاحظات إضافية (اختياري)..."></textarea>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-lightbulb"></i>
                                        هذه الملاحظة ستظهر في سجل التعديلات
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== أوامر الشراء المرتبطة (عرض فقط) ========== -->
                @if($quotation->purchaseOrders && $quotation->purchaseOrders->count() > 0)
                <div class="related-orders mb-4">
                    <div class="section-title d-flex justify-content-between align-items-center">
                        <span>📋 أوامر الشراء المرتبطة</span>
                        <small class="text-white-50">{{ $quotation->purchaseOrders->count() }} أمر</small>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>رقم أمر الشراء</th>
                                    <th>المورد</th>
                                    <th>تاريخ الطلب</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($quotation->purchaseOrders as $order)
                                <tr>
                                    <td class="text-center">
                                        <strong class="text-primary">{{ $order->order_number }}</strong>
                                    </td>
                                    <td class="text-center">{{ $order->supplier->name }}</td>
                                    <td class="text-center">{{ $order->order_date->format('Y-m-d') }}</td>
                                    <td class="text-center">
                                        @php
                                            $orderStatusColors = [
                                                'pending' => 'warning',
                                                'approved' => 'info',
                                                'partially_received' => 'primary',
                                                'fully_received' => 'success',
                                                'cancelled' => 'danger'
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $orderStatusColors[$order->status] ?? 'secondary' }}">
                                            {{ $order->status }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <!-- ========== أزرار التحكم ========== -->
                <div class="control-buttons mt-5 text-center">
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <button type="submit" class="btn btn-warning btn-lg px-5" id="submitBtn">
                            <i class="fas fa-save me-2"></i>
                            حفظ تحديث الموردين
                        </button>
                        <a href="{{ route('quotations.show', $quotation->id) }}" class="btn btn-secondary btn-lg px-5">
                            <i class="fas fa-times me-2"></i>
                            إلغاء
                        </a>
                        <a href="{{ route('quotations.print', $quotation->id) }}" class="btn btn-outline-primary px-4" target="_blank">
                            <i class="fas fa-print me-2"></i>
                            طباعة
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* نفس الأنماط السابقة مع إضافة تحسينات بسيطة */
.header-section {
    border-bottom: 2px solid #2c3e50;
    padding-bottom: 20px;
}
.company-name {
    font-size: 1.5rem;
    font-weight: bold;
    color: #2c3e50;
}
.document-title {
    font-size: 2rem;
    color: #e74c3c;
    font-weight: bold;
}
.info-section .info-box {
    margin-bottom: 0;
}
.info-box .info-label {
    font-weight: bold;
    color: #555;
    font-size: 0.9rem;
    margin-bottom: 5px;
}
.info-box .info-value {
    padding: 10px 12px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    font-size: 0.95rem;
    min-height: 45px;
    display: flex;
    align-items: center;
}
.section-title {
    text-align: center;
    color: #2c3e50;
    margin: 20px 0 15px 0;
    padding: 12px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 8px;
    font-size: 1.2rem;
    font-weight: bold;
}
.items-table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0;
    font-size: 0.95rem;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.items-table th {
    background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
    color: white;
    padding: 12px 8px;
    text-align: center;
    border: 1px solid #ddd;
    font-weight: bold;
}
.items-table td {
    padding: 10px 8px;
    border: 1px solid #ddd;
    text-align: center;
    vertical-align: middle;
}
.items-table tr:nth-child(even) {
    background-color: #f8f9fa;
}
.items-table tr:hover {
    background-color: #e3f2fd;
}
.notes-card {
    background: white;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.notes-title {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    color: white;
    padding: 12px 15px;
    font-weight: bold;
    font-size: 1rem;
    text-align: center;
}
.notes-body {
    padding: 15px;
}

/* تحسينات Select2 */
.select2-container--default .select2-selection--multiple {
    border: 2px solid #dee2e6;
    border-radius: 8px;
    min-height: 100px;
    padding: 8px;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border: none;
    border-radius: 20px;
    padding: 6px 15px;
    margin: 5px;
    font-size: 0.95rem;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: white;
    margin-right: 8px;
    font-size: 1.1rem;
}
.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #ffc107;
    background: transparent;
}
.select2-container--default.select2-container--focus .select2-selection--multiple {
    border-color: #ffc107;
    box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25);
}

/* تحسينات للجوال */
@media (max-width: 768px) {
    .items-table {
        font-size: 0.85rem;
    }
    .control-buttons .btn {
        margin-bottom: 10px;
        width: 100%;
    }
}
</style>

<script>
$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        width: '100%',
        dir: 'rtl',
        placeholder: '-- اختر الموردين --',
        allowClear: true,
        language: {
            noResults: function() { return "لا يوجد نتائج"; }
        }
    });
    
    // تحديث عداد المختارين
    $('#suppliersSelect').on('change', function() {
        const count = $(this).val()?.length || 0;
        $('#selectedCount').text(`المختار: ${count}`);
        $('#suppliersCount').text(count);
        
        // تفعيل/تعطيل زر الحفظ
        if (count === 0) {
            $('#submitBtn').prop('disabled', true);
            $('#submitBtn').addClass('btn-secondary').removeClass('btn-warning');
        } else {
            $('#submitBtn').prop('disabled', false);
            $('#submitBtn').addClass('btn-warning').removeClass('btn-secondary');
        }
    }).trigger('change');
    
    // تأكيد التعديل
    $('#editQuotationForm').on('submit', function(e) {
        const selectedSuppliers = $('#suppliersSelect').val() || [];
        const currentCount = {{ count($currentSupplierIds) }};
        const newCount = selectedSuppliers.length;
        
        let message = '';
        if (newCount > currentCount) {
            message = `✅ سيتم إضافة ${newCount - currentCount} مورد جديد. هل أنت متأكد؟`;
        } else if (newCount < currentCount) {
            message = `⚠️ سيتم إزالة ${currentCount - newCount} مورد. هل أنت متأكد؟`;
        } else {
            message = 'لم يتغير الموردين. هل تريد حفظ التعديلات؟';
        }
        
        if (!confirm(message)) {
            e.preventDefault();
            return false;
        }
        
        $('#submitBtn').prop('disabled', true);
        $('#submitBtn').html('<span class="spinner-border spinner-border-sm me-2"></span> جاري الحفظ...');
    });
});
</script>
@endsection