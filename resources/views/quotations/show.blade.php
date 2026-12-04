@extends('layouts.app')

@section('title', 'عرض السعر - ' . $quotation->quotation_number)

@section('content')
<div class="container-fluid">
    <!-- بطاقة العرض الرئيسية -->
    <div class="card shadow-sm border-0" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
        <div class="card-body p-4">
           
            <!-- الرأس -->
            <div class="header-section mb-4">
                <div class="row align-items-center">
                    <!-- الشعار واسم الشركة -->
                    <div class="col-md-4 text-center">
                        <div class="mb-3">
                            <img src="{{ asset('img/logoo.png') }}"
                                 alt="شعار الشركة"
                                 style="max-height: 80px; max-width: 200px;">
                        </div>
                        <h5 class="company-name mb-0" style="color: #2c3e50; font-weight: bold;">
                            {{ config('app.company_name', 'شركتنا') }}
                        </h5>
                    </div>
                   
                    <!-- عنوان المستند -->
                    <div class="col-md-4 text-center">
                        <h3 class="document-title mb-2" style="color: #e74c3c; font-weight: bold;">
                            عرض سعر
                        </h3>
                        <div class="document-subtitle" style="color: #7f8c8d; font-size: 1.1rem;">
                            Quotation
                        </div>
                    </div>
                   
                     <!-- الأرقام -->
                    <div class="col-md-4">
                        <div class="number-boxes">
                            <div class="number-box mb-3">
                                <div class="number-label">
                                    @if($quotation->is_multi)
                                        طلبات الشراء
                                    @else
                                        طلب الشراء
                                    @endif
                                </div>
                                <div class="number-value">
                                    @if($quotation->display_purchase_requests->count() > 0)
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($quotation->display_purchase_requests as $pr)
                                                <span class="badge bg-primary me-1 mb-1">
                                                    <a href="{{ route('purchase_requests.show', $pr->id) }}" 
                                                       class="text-white text-decoration-none">
                                                        {{ $pr->request_number }}
                                                    </a>
                                                </span>
                                            @endforeach
                                        </div>
                                        
                                        @if($quotation->is_multi)
                                            <small class="text-muted d-block mt-1">
                                                <i class="fas fa-layer-group"></i>
                                                {{ $quotation->display_purchase_requests->count() }} طلب
                                            </small>
                                        @endif
                                    @else
                                        <span class="text-muted">غير محدد</span>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="number-box">
                                <div class="number-label">رقم العرض</div>
                                <div class="number-value">{{ $quotation->quotation_number }}</div>
                                @if($quotation->is_multi)
                                    <small class="text-muted d-block mt-1">
                                        <i class="fas fa-tags"></i> عرض متعدد
                                    </small>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- معلومات العرض -->
            <div class="info-section mb-4">
                <div class="row g-3">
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
                            <div class="info-label">الحالة</div>
                            <div class="info-value">
                                @php
                                    $statusColors = [
                                        'partial' => 'warning',
                                        'complete' => 'success'
                                    ];
                                    $statusTexts = [
                                        'partial' => 'عرض غير مكتمل',
                                        'complete' => 'عرض مكتمل'
                                    ];
                                @endphp
                                <span class="badge bg-{{ $statusColors[$quotation->status] ?? 'secondary' }}">
                                    {{ $statusTexts[$quotation->status] ?? $quotation->status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- الموردين -->
            <div class="suppliers-section mb-4">
                <div class="section-title">🏢 الموردين</div>
                <div class="row g-2">
                    @foreach($quotation->suppliers as $supplier)
                    <div class="col-md-4">
                        <div class="supplier-card">
                            <div class="supplier-name">{{ $supplier->name }}</div>
                            @if($supplier->phone || $supplier->email)
                            <div class="supplier-contact">
                                @if($supplier->phone)
                                <span class="contact-item">📞 {{ $supplier->phone }}</span>
                                @endif
                                @if($supplier->email)
                                <span class="contact-item">📧 {{ $supplier->email }}</span>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- إجمالي الأصناف -->
            <!-- إجمالي الأصناف -->
<div class="total-items mb-3">
    🛍️ إجمالي الأصناف: 
    <strong>{{ $groupedItems->count() }}</strong> صنف 
    <small class="text-muted">
        ({{ $stats['total_original_items'] ?? $quotation->items->count() }} سطر في الأصل)
    </small>
</div>

<!-- جدول الأصناف -->
<div class="table-section mb-4">
    <div class="section-title">📦 الأصناف المطلوبة (مجمعة)</div>
    <div class="table-responsive">
        <table class="items-table">
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="40%">اسم الصنف</th>
                    <th width="15%">الكمية الإجمالية</th>
                    <th width="15%">الوحدة</th>
                    <th width="26%">تفاصيل الطلب</th>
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
                        @if($item['product'] && $item['product']->barcodes)
                        <br>
                        <small class="text-muted">
                            باركود: 
                            @if(is_array($item['product']->barcodes))
                                {{ $item['product']->barcodes[0] ?? '---' }}
                            @else
                                {{ $item['product']->barcodes ?? '---' }}
                            @endif
                        </small>
                        @endif
                    </td>
                    <td class="text-center">
                        <strong style="color: #e74c3c; font-size: 1.1rem;">
                            {{ number_format($item['quantity'], 3) }}
                        </strong>
                        @if(isset($item['purchase_request_items']) && count($item['purchase_request_items']) > 1)
                        <br>
                        <small class="text-muted">
                            ({{ count($item['purchase_request_items']) }} سطور مجمعة)
                        </small>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge bg-secondary">
                            {{ $item['unit'] }}
                        </span>
                    </td>
                    <td style="text-align: right; padding-right: 15px;">
                        @if(isset($item['purchase_request_items']) && count($item['purchase_request_items']) > 0)
                        <div style="font-size: 0.85rem;">
                            @foreach($item['purchase_request_items'] as $prItem)
                            <div style="border-bottom: 1px dotted #eee; padding: 3px 0; margin-bottom: 3px;">
                                <small>
                                    <strong>طلب:</strong> {{ $prItem->quantity ?? 0 }}
                                    <span class="mx-1">|</span>
                                    @if($prItem->notes)
                                    <strong>ملاحظة:</strong> {{ Str::limit($prItem->notes, 30) }}
                                    @endif
                                </small>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <small class="text-muted">-</small>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            <!-- إجمالي الكميات -->
            <tfoot>
                <tr style="background-color: #e8f5e8; font-weight: bold;">
                    <td colspan="2" class="text-center">الإجمالي</td>
                    <td class="text-center" style="color: #2e7d32; font-size: 1.2rem;">
                        {{ number_format($stats['total_quantity'] ?? $quotation->items->sum('quantity'), 3) }}
                    </td>
                    <td class="text-center">-</td>
                    <td class="text-center">
                        <small>
                            {{ $quotation->items->count() }} سطر
                            → 
                            {{ $groupedItems->count() }} صنف
                        </small>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

            <!-- ملاحظات إضافية -->
            <div class="additional-info mb-4">
                <div class="row">

                    <!-- الملاحظات -->
                    <div class="col-md-6">
                        @if($quotation->notes && is_array($quotation->notes))
                            @php
                                $filteredNotes = array_filter($quotation->notes, function($note) {
                                    return !empty(trim($note ?? ''));
                                });
                            @endphp
                            @if(count($filteredNotes) > 0)
                            <div class="notes-card">
                                <div class="notes-title">📝 ملاحظات العرض</div>
                                <div class="notes-body">
                                    <ol class="notes-list">
                                        @foreach($filteredNotes as $note)
                                        <li>
                                            <strong style="color: #e74c3c;">{{ $loop->iteration }}_</strong>
                                            {{ $note }}
                                        </li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                            @endif
                        @elseif(!empty($quotation->notes))
                        <div class="notes-card">
                            <div class="notes-title">📝 ملاحظات العرض</div>
                            <div class="notes-body">
                                <div style="white-space: pre-line; padding: 10px;">
                                    {{ $quotation->notes }}
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- أوامر الشراء المرتبطة -->
            @if($quotation->purchaseOrders && $quotation->purchaseOrders->count() > 0)
            <div class="related-orders mb-4">
                <div class="section-title">📋 أوامر الشراء المرتبطة</div>
                <div class="table-responsive">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th width="25%">رقم أمر الشراء</th>
                                <th width="25%">المورد</th>
                                <th width="20%">تاريخ الطلب</th>
                                <th width="15%">الحالة</th>
                                <th width="15%">الإجراءات</th>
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
                                        $orderStatusTexts = [
                                            'pending' => 'قيد الانتظار',
                                            'approved' => 'معتمد',
                                            'partially_received' => 'مستلم جزئياً',
                                            'fully_received' => 'مستلم بالكامل',
                                            'cancelled' => 'ملغي'
                                        ];
                                    @endphp
                                    <span class="badge bg-{{ $orderStatusColors[$order->status] ?? 'secondary' }}">
                                        {{ $orderStatusTexts[$order->status] ?? $order->status }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('purchase_orders.show', $order->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        عرض
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- أزرار التحكم السفلية -->
            <div class="control-buttons mt-4 text-center">
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    @php
                        $canEdit = true;
                        
                        // التحقق من أوامر الشراء المرتبطة
                        foreach($quotation->purchaseOrders ?? [] as $po) {
                            // إذا كان الأمر معتمداً أو مستلماً، لا يمكن التعديل
                            if (in_array($po->status, ['approved', 'fully_received', 'partially_received'])) {
                                $canEdit = false;
                                break;
                            }
                        }
                        
                        // تحقق إضافي: إذا كان فيه أوامر توريد بشكل عام والعرض متعدد
                        if ($canEdit && $quotation->purchaseOrders->count() > 0) {
                            // يمكن ترك رسالة تحذيرية صغيرة
                            $editWarning = true;
                        }
                    @endphp
                    
                    @if($canEdit)
                        <a href="{{ route('quotations.edit', $quotation->id) }}" 
                           class="btn btn-warning px-4 {{ isset($editWarning) ? 'position-relative' : '' }}">
                            <i class="fas fa-edit me-1"></i> تعديل الموردين
                            @if(isset($editWarning))
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" 
                                      style="font-size: 0.6rem;">
                                    <i class="fas fa-exclamation"></i>
                                </span>
                            @endif
                        </a>
                    @endif
                    <a href="{{ route('quotations.print', $quotation->id) }}"
                       class="btn btn-primary px-4" target="_blank">
                        🖨 طباعة العرض
                    </a>
                    <a href="{{ route('quotations.index') }}" class="btn btn-secondary px-4">
                        ↩ العودة للقائمة
                    </a>
                    
            <a href="{{ route('supplier-quotations.compare', $quotation->id) }}" 
               class="btn btn-info">
                📊 عرض المقارنة
            </a>
@can('quotations.update')
    @php
        // ✅ التحقق من وجود أوامر توريد واستلامات
        $hasOrders = $quotation->purchaseOrders()->exists();
        $hasReceipts = false;
        if ($hasOrders) {
            foreach ($quotation->purchaseOrders as $order) {
                if ($order->goodsReceipts()->exists()) {
                    $hasReceipts = true;
                    break;
                }
            }
        }
        $canDelete = !$hasOrders && !$hasReceipts;
    @endphp
    
    @if($canDelete)
        <form action="{{ route('quotations.destroy', $quotation->id) }}" 
              method="POST" 
              class="d-inline"
              onsubmit="return confirm('⚠️ تحذير: هل أنت متأكد من حذف عرض السعر رقم {{ $quotation->quotation_number }}؟\n\nسيؤدي هذا إلى:\n• حذف جميع أصناف العرض\n• فك الارتباط بطلبات الشراء\n• فك الارتباط بالموردين\n• حذف ردود الموردين\n\nلا يمكن التراجع عن هذا الإجراء!');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-trash"></i> حذف العرض
            </button>
        </form>
    @else
        <button type="button" class="btn btn-secondary" disabled>
            <i class="fas fa-trash"></i> حذف العرض (غير متاح)
        </button>
        @if($hasReceipts)
            <small class="text-muted d-block">
                ⚠️ لا يمكن الحذف لوجود أوامر توريد تم استلامها.
            </small>
        @elseif($hasOrders)
            <small class="text-muted d-block">
                ⚠️ لا يمكن الحذف لوجود أوامر توريد مرتبطة.
            </small>
        @endif
    @endif
@endcan
</div>
            </div>
        </div>
    </div>
</div>

<style>
/* أنماط مشابهة لتصميم الطباعة */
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
.number-boxes .number-box {
    padding: 12px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    text-align: center;
}
.number-box .number-label {
    font-weight: bold;
    color: #555;
    font-size: 0.9rem;
    margin-bottom: 5px;
}
.number-box .number-value {
    font-size: 1.1rem;
    font-weight: bold;
    color: #e74c3c;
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
.supplier-card {
    padding: 15px;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    border-left: 4px solid #28a745;
    transition: all 0.3s ease;
}
.supplier-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.supplier-name {
    font-weight: bold;
    color: #2c3e50;
    font-size: 1rem;
    margin-bottom: 8px;
}
.supplier-contact {
    margin-bottom: 8px;
}
.contact-item {
    display: block;
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 3px;
}
.total-items {
    text-align: center;
    margin: 20px 0;
    padding: 12px;
    background: #e8f5e8;
    border: 1px solid #4caf50;
    border-radius: 6px;
    font-size: 1.1rem;
    font-weight: bold;
    color: #2e7d32;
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
    font-size: 0.9rem;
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
.items-table tfoot tr {
    background-color: #e8f5e8 !important;
}
/* بطاقات الإحصائيات والملاحظات */
.stats-card, .notes-card {
    background: white;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    height: 100%;
}
.stats-title, .notes-title {
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    color: white;
    padding: 12px 15px;
    font-weight: bold;
    font-size: 1rem;
    text-align: center;
}
.stats-body, .notes-body {
    padding: 15px;
}
.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px dotted #eee;
}
.stat-item:last-child {
    border-bottom: none;
}
.stat-label {
    color: #555;
    font-weight: 500;
}
.stat-value {
    color: #2c3e50;
    font-weight: bold;
    background: #f8f9fa;
    padding: 4px 10px;
    border-radius: 4px;
    min-width: 80px;
    text-align: center;
}
.notes-list {
    margin-right: 20px;
    list-style-type: none;
    padding: 0;
}
.notes-list li {
    padding: 8px 0;
    margin-bottom: 8px;
    border-bottom: 1px dotted #ddd;
    font-size: 0.95rem;
}
.control-buttons .btn {
    font-weight: bold;
    padding: 10px 25px;
    border-radius: 6px;
    transition: all 0.3s ease;
}
.control-buttons .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
/* تحسينات التجاوب */
@media (max-width: 768px) {
    .header-section .row {
        text-align: center;
    }
   
    .number-boxes {
        margin-top: 20px;
    }
   
    .info-section .col-md-3 {
        margin-bottom: 15px;
    }
   
    .items-table {
        font-size: 0.85rem;
    }
   
    .additional-info .row > div {
        margin-bottom: 20px;
    }
   
    .control-buttons .btn {
        margin-bottom: 10px;
        width: 100%;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const supplierCards = document.querySelectorAll('.supplier-card');
   
    supplierCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px)';
            this.style.boxShadow = '0 6px 20px rgba(0,0,0,0.15)';
        });
       
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
});
</script>
@endsection