@extends('layouts.app')

@section('title', 'إذن إستلام خامات #' . $receipt->receipt_number)

@section('content')
    <div class="invoice-container no-print" style="text-align: end; margin-bottom:20px;">
        <button onclick="window.print()" class="btn btn-primary">طباعة</button>
         @cannot('goods_receipts.update')
        <a href="{{ route('goods-receipts.list') }}" class="btn btn-outline-secondary">رجوع</a>
        @endcannot
    </div>

    <div class="invoice">
        <!-- Top Header Line -->
        <div class="top-header">
            <p>إجراء مخازن – Store-3</p>
        </div>

        <!-- Main Header -->
        <div class="invoice-header">
            <div class="header-left">
                <img src="{{ asset('/img/logoo.png') }}" class="company-logo">
            </div>

            <div class="header-center">
                <h2 class="company-name">{{ config('app.company_name') }}</h2>
                <h4 class="company-name-en">{{ config('app.company_name_en') }}</h4>
            </div>

            <div class="header-right">
                <h3 class="doc-title">إذن إستلام خامات</h3>
                <p class="doc-number">رقم: {{ $receipt->receipt_number }}</p>
                <p class="doc-date">التاريخ: {{ $receipt->receipt_date->format('Y-m-d') }}</p>
            </div>
        </div>

        <hr class="divider">

        <!-- Receipt Info -->
        <div class="info-section">
            <div class="info-box">
                <p><strong>المخزن:</strong> {{ $receipt->warehouse->name ?? 'غير محدد' }}</p>
                <p><strong>المورد:</strong> {{ $receipt->supplier->name ?? 'غير محدد' }}</p>
                
                @if(!empty($receipt->receiving_protocol_number))
                    <p>
                        <strong>رقم فاتورة استلام المورد:</strong>
                        {{ $receipt->receiving_protocol_number }}
                    </p>
                @endif
                                
            </div>
            <div class="info-box">
                <p><strong>أمر التوريد:</strong> {{ $receipt->purchaseOrder->order_number ?? 'غير محدد' }}</p>

                 @if(!empty($receipt->project_name))
                    <p>
                        <strong>اسم المشروع:</strong>
                        {{ $receipt->project_name }}
                    </p>
                @endif
                @if(!empty($receipt->inventory_protocol_number))
                    <p><strong>رقم محضر الفحص:</strong> {{ $receipt->inventory_protocol_number }}</p>
                @endif
            </div>
        </div>

        <!-- Currency Section (ONLY IF NOT LYD) -->
        @php
            $originalCurrency = $receipt->purchaseOrder->original_currency ?? 'LYD';
            $exchangeRate = $receipt->purchaseOrder->exchange_rate ?? 1.0;
            $hasForeignCurrency = $originalCurrency !== 'LYD';
        @endphp
        
        @if($hasForeignCurrency)
        <div class="currency-info-section" style="background: #fff9e6; padding: 15px; margin: 20px 0; border-right: 3px solid #d4af37; border-radius: 5px;">
            <div class="info-section" style="justify-content: space-between;">
                <div class="info-box">
                    <p><strong>العملة الأصلية:</strong> {{ $originalCurrency }}</p>
                    <p><strong>سعر الصرف المستخدم:</strong> 1 {{ $originalCurrency }} = {{ number_format($exchangeRate, 4) }} LYD</p>
                </div>
                <div class="info-box">
                    <p><strong>الإجمالي بالعملة الأصلية:</strong> {{ number_format($receipt->total_amount ?? 0, 3) }} {{ $originalCurrency }}</p>
                    <p><strong>الإجمالي بالدينار الليبي:</strong> {{ number_format($receipt->total_amount_lyd ?? 0, 3) }} LYD</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Items Table -->
        <table class="modern-table">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th class="text-center">الكود</th>
                    <th class="text-center">الصنف</th>
                    <th class="text-center">الوحدة</th>
                    <th class="text-center">المطلوب</th>
                    <th class="text-center">المستلم</th>
                    @can('عرض التكلفة')
                    <th class="text-center">سعر الوحدة</th>
                    <th class="text-center">الإجمالي</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @php 
                    $itemNumber = 1; 
                    $totalReceivedItems = 0;
                    $totalReceivedQty = 0;
                    $totalAmountLYD = 0;
                    $totalAmountOriginal = 0;
                @endphp
                
                @foreach ($receipt->items as $item)
                    @if(!$item->is_cancelled && $item->quantity_received > 0)
                        @php
                            $itemOriginalCurrency = $receipt->purchaseOrder->original_currency ?? 'LYD';
                            $itemExchangeRate = $receipt->purchaseOrder->exchange_rate ?? 1.0;
                            $isForeignCurrency = $itemOriginalCurrency !== 'LYD';
                            
                            // حساب القيم بالدينار الليبي
                            $unitPriceLYD = $item->unit_price_lyd ?? 0;
                            $totalPriceLYD = $item->total_price_lyd ?? 0;
                            
                            $totalReceivedItems++;
                            $totalReceivedQty += $item->quantity_received;
                            $totalAmountLYD += $totalPriceLYD;
                            $totalAmountOriginal += $item->total_price;
                        @endphp
                        
                        <tr>
                            <td>{{ $itemNumber }}</td>
                            <td>
                                @php
                                    $barcode = is_array($item->product->barcodes ?? null) ? 
                                        ($item->product->barcodes[0] ?? '---') : 
                                        ($item->product->barcodes ?? '---');
                                @endphp
                                {{ $barcode }}
                            </td>
                            <td>{{ $item->product->name ?? 'غير محدد' }}</td>
                            <td>{{ $item->product->unit ?? 'وحدة' }}</td>
                            <td>{{ number_format($item->quantity_ordered, 3) }}</td>
                            <td>{{ number_format($item->quantity_received, 3) }}</td>
                            
                            @can('عرض التكلفة')
                            <td class="text-center" style="white-space: nowrap;">
                                <div style="display: inline-block; text-align: left;">
                                    <div style="font-weight: bold;">
                                        {{ number_format($item->unit_price, 3) }} {{ $itemOriginalCurrency }}
                                    </div>
                                    @if($isForeignCurrency)
                                        <div style="font-size: 11px; color: #28a745;">
                                            {{ number_format($unitPriceLYD, 3) }} LYD
                                        </div>
                                    @endif
                                </div>
                            </td>
                            
                            <td class="text-center" style="white-space: nowrap;">
                                <div style="display: inline-block; text-align: left;">
                                    <div style="font-weight: bold;">
                                        {{ number_format($item->total_price, 3) }} {{ $itemOriginalCurrency }}
                                    </div>
                                    @if($isForeignCurrency)
                                        <div style="font-size: 11px; color: #28a745;">
                                            {{ number_format($totalPriceLYD, 3) }} LYD
                                        </div>
                                    @endif
                                </div>
                            </td>
                            @endcan
                        </tr>
                        
                        <!-- تفاصيل إضافية -->
                        @if($item->batch_number || $item->storage_location || $item->expiry_date || $item->notes || $isForeignCurrency)
                            @php
                                $hasCostPermission = auth()->user()->can('عرض التكلفة');
                            @endphp
                            <tr class="item-details">
                                <td colspan="{{ $hasCostPermission ? '8' : '6' }}" 
                                    style="font-size: 12px; padding: 5px 10px; background-color: #f9f9f9; border-top: none;">
                                    @if($item->batch_number)
                                        <span style="margin-right: 15px;"><strong>الدفعة:</strong> {{ $item->batch_number }}</span>
                                    @endif
                                    
                                    @if($item->storage_location)
                                        <span style="margin-right: 15px;">|<strong> موقع التخزين:</strong> {{ $item->storage_location }}</span>
                                    @endif
                                    
                                    @if($item->expiry_date)
                                        <span style="margin-right: 15px;">|<strong> تاريخ الانتهاء:</strong> {{ $item->expiry_date->format('Y-m-d') }}</span>
                                    @endif
                                    
                                    @if($item->notes)
                                        <span style="margin-right: 15px;">|<strong> ملاحظات:</strong> {{ $item->notes }}</span>
                                    @endif
                                    
                                    @if($isForeignCurrency)
                                        <span style="margin-right: 15px; color: #d4af37;">
                                            |<strong> سعر الصرف:</strong> 1 {{ $itemOriginalCurrency }} = {{ number_format($itemExchangeRate, 4) }} LYD
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                        
                        @php $itemNumber++; @endphp
                    @endif
                @endforeach
                
                <!-- إذا لم توجد أصناف مستلمة -->
                @if($totalReceivedItems == 0)
                    @php
                        $hasCostPermission = auth()->user()->can('عرض التكلفة');
                    @endphp
                    <tr>
                        <td colspan="{{ $hasCostPermission ? '8' : '6' }}" class="text-center py-4 text-muted">
                            <i class="fas fa-box me-2"></i>
                            لا توجد أصناف مستلمة في هذا الإذن
                        </td>
                    </tr>
                @endif
            </tbody>
            
            @can('عرض التكلفة')
            <tfoot>
                @if($totalReceivedItems > 0)
                    <!-- الإجماليات -->
                    @if($hasForeignCurrency)
                        <!-- الحالة: هناك عملة أجنبية -->
                        <tr class="table-total">
                            <td colspan="6" class="text-end" style="font-weight: bold; padding: 10px;">
                                إجمالي الأصناف بالعملة الأصلية ({{ $originalCurrency }}):
                            </td>
                            <td colspan="2" class="text-center" style="font-weight: bold; padding: 10px; background-color: #f8f9fa;">
                                <div style="font-size: 15px; color: #000;">
                                    {{ number_format($totalAmountOriginal, 3) }} {{ $originalCurrency }}
                                </div>
                                <div style="font-size: 14px; color: #28a745; margin-top: 5px;">
                                    = {{ number_format($totalAmountLYD, 3) }} LYD
                                </div>
                            </td>
                        </tr>
                    @else
                        <!-- الحالة: الدينار الليبي فقط -->
                        <tr class="table-total">
                            <td colspan="6" class="text-end" style="font-weight: bold; padding: 10px;">
                                إجمالي الأصناف:
                            </td>
                            <td colspan="2" class="text-center" style="font-weight: bold; padding: 10px; background-color: #f8f9fa;">
                                <div style="font-size: 15px; color: #000;">
                                    {{ number_format($totalAmountLYD, 3) }} LYD
                                </div>
                            </td>
                        </tr>
                    @endif
                    
                    <!-- إجمالي الكميات -->
                    <tr class="table-total" style="background: #e9ecef;">
                        <td colspan="6" class="text-end" style="font-weight: bold; padding: 5px;">
                            إجمالي الكميات المستلمة:
                        </td>
                        <td colspan="2" class="text-center" style="font-weight: bold; padding: 5px;">
                            {{ number_format($totalReceivedQty, 3) }} وحدة
                            <br>
                            <small class="text-muted">({{ $totalReceivedItems }} صنف)</small>
                        </td>
                    </tr>
                @endif
            </tfoot>
            @endcan
        </table>

        <!-- ⭐⭐ قسم المصاريف والخصومات - النسخة المعدلة حسب النظام الجديد ⭐⭐ -->
        @php
            // استخدام العلاقات الجديدة
            $additionalCosts = $receipt->additionalCosts ?? collect();
            $discounts = $receipt->discounts ?? collect();
            
            // استخدام الدوال المحسوبة في الموديل
            $itemsTotalLYD = $receipt->total_amount_lyd ?? 0;
            $totalAdditionalCosts = $receipt->additional_costs_total_lyd ?? 0;
            $totalDiscounts = $receipt->discounts_total_lyd ?? 0;
            $netAmount = $receipt->net_amount_lyd ?? $itemsTotalLYD;
            
            $hasAdditionalCosts = $additionalCosts->count() > 0;
            $hasDiscounts = $discounts->count() > 0;
            
            // الحصول على نسب الخصومات من أمر الشراء
            $orderDiscountPercentage = $receipt->purchaseOrder->discount_value ?? 0;
            $orderDiscountFixed = $receipt->purchaseOrder->discount_amount ?? 0;
        @endphp

        <!-- ⭐⭐ قسم حساب الصافي النهائي ⭐⭐ -->
        <div style="margin: 25px 0 30px; padding: 20px; background: #f8f9fa; border-radius: 8px; border-right: 4px solid #d4af37;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <h5 style="color: #d4af37; font-weight: bold;">
                    <i class="fas fa-calculator me-2"></i>حساب الصافي النهائي
                </h5>
                @if($receipt->is_first_receipt)
                <span class="badge bg-info" style="font-size: 12px;">
                    <i class="fas fa-star me-1"></i>أول استلام
                </span>
                @endif
            </div>

            <!-- الصف الأول: إجمالي الأصناف -->
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #ddd;">
                <div style="font-weight: 600;">إجمالي الأصناف</div>
                <div style="font-weight: 700;">{{ number_format($itemsTotalLYD, 3) }} LYD</div>
            </div>

            <!-- الصف الثاني: المصاريف الإضافية (فقط في أول استلام) -->
            @if($hasAdditionalCosts)
            <div style="margin-top: 10px;">
                <div style="font-weight: 600; color: #8b6f00; margin-bottom: 4px;">
                    <i class="fas fa-plus-circle me-2"></i>المصاريف الإضافية
                    @if($receipt->is_first_receipt)
                    <small style="font-size: 11px; color: #28a745;">(تطبيق كامل في أول استلام)</small>
                    @endif
                </div>
                @foreach($additionalCosts as $cost)
                <div style="display: flex; justify-content: space-between; padding: 4px 10px; font-size: 14px;">
                    <span>{{ $cost->name }}</span>
                    <span>+ {{ number_format($cost->amount_lyd, 3) }} LYD</span>
                </div>
                @endforeach
                <div style="display: flex; justify-content: space-between; padding: 6px 0; margin-top: 5px; border-top: 1px dashed #ccc; font-weight: 600;">
                    <span>إجمالي المصاريف</span>
                    <span>+ {{ number_format($totalAdditionalCosts, 3) }} LYD</span>
                </div>
            </div>
            @endif

            @php
    // ⭐⭐ تصحيح: حساب القيم من العلاقات مباشرة
    $itemsTotalLYD = $receipt->items->where('is_cancelled', false)->sum('total_price_lyd');
    $totalAdditionalCosts = $receipt->additionalCosts->sum('amount_lyd');
    $totalDiscounts = $receipt->discounts->sum('amount_lyd');
    $netAmount = $itemsTotalLYD + $totalAdditionalCosts - $totalDiscounts;
    
    // ⭐⭐ للحصول على نوع الخصم
    $discount = $receipt->discounts->first();
@endphp

<!-- في قسم الخصومات -->
@if($discount)
<div style="margin-top: 10px;">
    <div style="font-weight: 600; color: #c0392b; margin-bottom: 5px;">
        <i class="fas fa-minus-circle me-2"></i>الخصومات
        @if($discount->type === 'percentage')
            <small style="font-size: 11px; color: #28a745;">
                (نسبة {{ $discount->value }}% على الأصناف فقط)
            </small>
        @elseif($discount->type === 'fixed')
            <small style="font-size: 11px; color: #28a745;">
                (خصم ثابت - تطبيق كامل في أول استلام)
            </small>
        @endif
    </div>
    
    <div style="display: flex; justify-content: space-between; padding: 8px 10px; background: #fff0f0; border-radius: 4px;">
        <span>
            @if($discount->type === 'percentage')
                خصم نسبة {{ $discount->value }}%
            @else
                خصم ثابت
            @endif
        </span>
        <span style="font-weight: bold; color: #c0392b;">
            - {{ number_format($discount->amount_lyd, 3) }} LYD
        </span>
    </div>
    
    <div style="display: flex; justify-content: space-between; padding: 6px 0; margin-top: 8px; 
                border-top: 1px dashed #ccc; font-weight: 600;">
        <span>إجمالي الخصومات</span>
        <span style="color: #c0392b;">- {{ number_format($totalDiscounts, 3) }} LYD</span>
    </div>
</div>
@endif

            <!-- ⭐⭐ الصف النهائي: الصافي النهائي ⭐⭐ -->
            <div style="display: flex; justify-content: space-between; padding: 12px 0; margin-top: 15px; 
                       border-top: 2px solid #4a6; background: #f9fcf9; border-radius: 5px; padding: 15px;">
                <div style="font-weight: 700; font-size: 18px;">الصافي النهائي</div>
                <div style="font-weight: 700; font-size: 20px; color: #006400;">
                    {{ number_format($netAmount, 3) }} LYD
                </div>
            </div>

            <!-- ⭐⭐ ملاحظات النظام الجديد ⭐⭐ -->
            <div style="margin-top: 15px; padding: 10px; background: #e8f4fd; border-radius: 5px; font-size: 12px;">
                <div style="display: flex; align-items: center;">
                    <i class="fas fa-info-circle me-2" style="color: #007bff;"></i>
                    <div>
                        <strong>ملاحظات النظام الجديد:</strong>
                        <ul style="margin: 5px 0 0 15px; padding: 0;">
                            @if($receipt->is_first_receipt)
                            <li>تم تطبيق <strong>جميع المصاريف الإضافية</strong> بالكامل في هذا الاستلام الأول</li>
                            <li>تم تطبيق <strong>الخصم الثابت</strong> بالكامل في هذا الاستلام الأول</li>
                            @else
                            <li>لا توجد مصاريف إضافية أو خصم ثابت في الاستلامات اللاحقة</li>
                            @endif
                            <li>يتم تطبيق <strong>الخصم النسبي ({{ $orderDiscountPercentage }}%)</strong> على كل استلام حسب قيمته</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes -->
        @if ($receipt->notes)
        <div class="notes no-print">
            <strong>ملاحظات:</strong>
            <p>{{ $receipt->notes }}</p>
        </div>
        @endif

        <!-- Signatures -->
        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                <p class="sig-title">توقيع أمين المخزن</p>
                <div class="sig-details">
                   <p><strong>الاسم:</strong> ................................................</p>
                    <p><strong>التوقيع:</strong> ........................................</p>
                </div>
            </div>

            <div class="sig-box">
                <div class="sig-line"></div>
                <p class="sig-title">رئيس قسم المخازن</p>
                <div class="sig-details">
                    <p><strong>الاسم:</strong> ................................................</p>
                    <p><strong>التوقيع:</strong> .......................................</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>رقم الإصدار : HP-ST-PR-16-03-00</p>
            <p>تاريخ الاصدار : {{ $receipt->receipt_date->format('Y-m-d') }}</p>
        </div>
    </div>

<style>
.financial-summary {
    margin: 15px 0 !important;
    padding: 8px !important;
}
.financial-summary div, .financial-summary span {
    line-height: 1.3 !important;
}
/******************************
  GENERAL STYLES
******************************/
.invoice {
    width: 21cm;
    min-height: 29.7cm;
    margin: 0 auto;
    padding: .5cm;
    background: #fff;
    border: 1px solid #ddd;
    font-family: "Cairo", sans-serif;
    direction: rtl;
}

.top-header {
    text-align: right;
    font-size: 12px;
    color: #8b6f00;
    font-weight: bold;
    margin-bottom: 15px;
    border-bottom: 1px solid #d4af37;
    padding-bottom: 5px;
}

.company-logo {
    width: 110px;
}

.divider {
    border-top: 2px solid #d4af37;
    margin: 10px 0 20px 0;
}

/******************************
  HEADER
******************************/
.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.company-name {
    font-size: 22px;
    font-weight: bold;
    color: #d4af37;
    text-align: center;
}

.company-name-en {
    font-size: 14px;
    color: #222;
    text-align: center;
}

.doc-title {
    font-size: 22px;
    font-weight: bold;
    color: #000;
    text-align: center;
}

.doc-number,
.doc-date {
    font-size: 13px;
    color: #333;
    text-align: center;
    margin: 10px 0 0px 0;
}

/******************************
  CURRENCY INFO
******************************/
.currency-info-section .info-box {
    width: 48%;
}

.currency-info-section p {
    margin: 5px 0;
    font-size: 15px;
    color: #8b6f00;
}

/******************************
  INFO BOXES
******************************/
.info-section {
    display: flex;
    justify-content: space-between;
    margin: 20px 0;
}

.info-box {
    width: 48%;
}

.info-box p {
    margin: 2px 0;
    font-size: 15px;
}

/******************************
  TABLE
******************************/
.modern-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.modern-table th {
    background: #d4af37;
    color: white;
    padding: 12px 8px;
    font-size: 15px;
    border: 1px solid #b8941f;
}

.modern-table td {
    padding: 10px 8px;
    border: 1px solid #ddd;
    text-align: center;
    font-size: 14px;
}

.modern-table tbody tr:hover {
    background-color: #f9f9f9;
}

.table-total {
    background-color: #f5f5f5;
    font-size: 15px;
}

.item-details td {
    border-top: none;
    border-bottom: 1px solid #e0e0e0;
}

/******************************
  CURRENCY BADGES
******************************/
.currency-badge {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: bold;
    margin-right: 3px;
}

.currency-lyd {
    background: #28a745;
    color: white;
}

.currency-usd {
    background: #007bff;
    color: white;
}

.currency-eur {
    background: #6f42c1;
    color: white;
}

/******************************
  NOTES
******************************/
.notes {
    margin-top: 20px;
    font-size: 15px;
    padding: 10px;
    background-color: #fff9e6;
    border-right: 3px solid #ffcc00;
}

/******************************
  SIGNATURES
******************************/
.signatures {
    margin-top: 50px;
    display: flex;
    justify-content: space-between;
}

.sig-box {
    text-align: center;
    width: 45%;
}

.sig-line {
    border-bottom: 1px solid #000;
    height: 10px;
    margin-top: 0px;
}

.sig-details {
    margin-top: 15px;
    font-size: 14px;
}

/******************************
  FOOTER
******************************/
.footer {
    margin-top: 40px;
    text-align: right;
    font-size: 10px;
    color: #8b6f00;
    line-height: 0.7; 
    font-weight: bold;
}

/******************************
  PRINT STYLES
******************************/
@media print {
    #print-btn {
        display: none !important;
    }
    .no-print {
        display: none !important;
    }

    .invoice {
        border: none;
        box-shadow: none;
        margin: 0;
        width: 100%;
        padding: 0.2cm;
    }

    .modern-table th {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background: #d4af37 !important;
    }
    
    .table-total td {
        background-color: #f8f9fa !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    .item-details td {
        background-color: #f9f9f9 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    .notes {
        background-color: #fff9e6 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    .currency-info-section {
        background-color: #fff9e6 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    /* الأنماط الجديدة للمصاريف والخصومات */
    .additional-costs, .discounts, .calculations {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    /* تنسيق قسم الحساب النهائي للطباعة */
    .financial-summary-section {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background: #f8f9fa !important;
    }
}

/******************************
  ENHANCEMENTS
******************************/
.item-details td span {
    display: inline-block;
    margin-right: 15px;
}

.item-details strong {
    color: #d4af37;
}

.modern-table td div {
    line-height: 1.4;
}

/* تنسيق قسم الحساب النهائي */
.financial-summary-section {
    margin: 25px 0 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border-right: 4px solid #d4af37;
}

.financial-total-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    margin-top: 15px;
    border-top: 2px solid #4a6;
    background: #f9fcf9;
    border-radius: 5px;
    padding: 15px;
}

.system-notes {
    margin-top: 15px;
    padding: 10px;
    background: #e8f4fd;
    border-radius: 5px;
    font-size: 12px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // حفظ العناصر الأصلية
    const originalBodyClasses = document.body.className;
    const originalSidebar = document.querySelector('#sidebar');
    const originalFooter = document.querySelector('#footer');
    
    window.onbeforeprint = function() {
        // إخفاء العناصر غير المرغوبة
        document.body.classList.add('print-mode');
        
        if (originalSidebar) originalSidebar.style.display = 'none';
        if (originalFooter) originalFooter.style.display = 'none';
        
        // إخفاء أي عناصر أخرى
        document.querySelectorAll('header, nav, .navbar, .sidebar').forEach(el => {
            el.style.display = 'none';
        });
    };
    
    window.onafterprint = function() {
        // استعادة العناصر بعد الطباعة
        document.body.classList.remove('print-mode');
        
        if (originalSidebar) originalSidebar.style.display = '';
        if (originalFooter) originalFooter.style.display = '';
        
        document.querySelectorAll('header, nav, .navbar, .sidebar').forEach(el => {
            el.style.display = '';
        });
    };
    
    // ⭐⭐ حساب وتوضيح النظام الجديد
    console.log('نظام الخصومات والمصاريف الجديد:');
    console.log('- الخصم النسبي (%): ' + {{ $orderDiscountPercentage }} + '%');
    console.log('- الخصم الثابت: ' + {{ $orderDiscountFixed }});
    console.log('- أول استلام: ' + {{ $receipt->is_first_receipt ? 'true' : 'false' }});
});
</script>

@endsection