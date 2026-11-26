<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة إذن استلام خامات - {{ $receipt->receipt_number }}</title>
    <style>
        /* نفس الأنماط من صفحة show بإذن الاستلام */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            line-height: 1.4;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 15px;
            font-size: 13px;
        }
        
        .print-container {
            width: 21cm;
            min-height: 29.7cm;
            margin: 0 auto;
            padding: 1.5cm;
            background: #fff;
            border: 1px solid #ddd;
        }
        
        /* Top Header Line */
        .top-header {
            text-align: right;
            font-size: 12px;
            color: #8b6f00;
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid #d4af37;
            padding-bottom: 5px;
        }
        
        /* Main Header */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .company-logo {
            width: 110px;
        }
        
        .header-center {
            text-align: center;
        }
        
        .company-name {
            font-size: 22px;
            font-weight: bold;
            color: #d4af37;
            text-align: center;
            margin-bottom: 5px;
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
            margin-bottom: 5px;
        }
        
        .doc-number,
        .doc-date {
            font-size: 13px;
            color: #333;
            text-align: center;
            margin: 2px 0;
        }
        
        .divider {
            border-top: 2px solid #d4af37;
            margin: 10px 0 20px 0;
        }
        
        /* Info Section */
        .info-section {
            display: flex;
            justify-content: space-between;
            margin: 20px 0;
        }
        
        .info-box {
            width: 48%;
        }
        
        .info-box p {
            margin: 3px 0;
            font-size: 14px;
        }
        
        /* Table Styles */
        .modern-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 12px;
        }
        
        .modern-table th {
            background: #d4af37;
            color: white;
            padding: 10px;
            font-size: 13px;
            text-align: center;
            font-weight: bold;
        }
        
        .modern-table td {
            padding: 8px;
            border: 1px solid #ccc;
            text-align: center;
            vertical-align: middle;
        }
        
        .table-total {
            background-color: #f5f5f5;
            font-size: 14px;
        }
        
        /* Unit Distribution Styles */
        .unit-distribution {
            background: #fff;
            border-radius: 4px;
            padding: 5px;
            text-align: right;
        }
        
        .unit-item {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
           border-bottom: 2px dashed #ccc;
            font-size: 11px;
        }
        
        .unit-item:last-child {
            border-bottom: none;
        }
        
        .unit-name {
            color: #2c3e50;
            font-weight: 500;
        }
        
        .unit-qty {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .item-details td {
            border-top: none;
            border-bottom: 1px solid #e0e0e0;
            font-size: 11px;
            padding: 5px 10px;
            background-color: #f9f9f9;
        }
        
        /* Notes */
        .notes {
            margin-top: 20px;
            font-size: 14px;
            padding: 10px;
            background-color: #fff9e6;
            border-right: 3px solid #ffcc00;
        }
        
        /* Signatures */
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
            width: 200px;
            margin: 0 auto;
        }
        
        .sig-title {
            margin-top: 10px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .sig-details {
            margin-top: 10px;
            font-size: 12px;
        }
        
        /* Footer */
        .footer {
            margin-top: 40px;
            text-align: right;
            font-size: 10px;
            color: #8b6f00;
            line-height: 1.5;
            font-weight: bold;
        }
        
        /* تحسينات الطباعة */
        @media print {
            .no-print {
                display: none !important;
            }
            
            body {
                padding: 0px;
                font-size: 11px;
            }
            
            .print-container {
                border: none;
                padding: 0.2cm;
                width: 100%;
                min-height: auto;
            }
            
            .modern-table th {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                background: #d4af37 !important;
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
        }
        
        /* علامة مائية */
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(0,0,0,0.03);
            z-index: -1;
            font-weight: bold;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <!-- علامة مائية -->
    <div class="watermark">إذن استلام</div>
    
    <div class="print-container">
        <!-- أزرار التحكم -->
        <div class="no-print" style="text-align: left; margin-bottom: 15px; display: flex; gap: 10px;">
            <button onclick="window.history.back()" style="padding: 8px 16px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px;">
                ↩ الرجوع
            </button>
            <button onclick="window.print()" style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px;">
                🖨 طباعة
            </button>
        </div>

        <!-- Top Header -->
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
                <p><strong>أمر التوريد:</strong> {{ $receipt->purchaseOrder->order_number ?? 'غير محدد' }}</p>
                @if(!empty($receipt->receiving_protocol_number))
                    <p><strong>رقم فاتورة المورد:</strong> {{ $receipt->receiving_protocol_number }}</p>
                @endif
            </div>
            
            <div class="info-box">
                @if(!empty($receipt->project_name))
                    <p><strong>اسم المشروع:</strong> {{ $receipt->project_name }}</p>
                @endif
                @if(!empty($receipt->inventory_protocol_number))
                    <p><strong>رقم محضر الفحص:</strong> {{ $receipt->inventory_protocol_number }}</p>
                @endif
                @if(!empty($receipt->vehicle_number))
                    <p><strong>رقم المركبة:</strong> {{ $receipt->vehicle_number }}</p>
                @endif
                @if(!empty($receipt->driver_name))
                    <p><strong>اسم السائق:</strong> {{ $receipt->driver_name }}</p>
                @endif
                <p><strong>المستلم بواسطة:</strong> {{ $receipt->deliveredBy->name ?? 'غير محدد' }}</p>
            </div>
        </div>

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
                    <th class="text-center">التوزيع على الوحدات</th>
                </tr>
            </thead>
            <tbody>
                @php $itemNumber = 1; @endphp
                @foreach ($receipt->items as $item)
                    @if(!$item->is_cancelled && $item->quantity_received > 0)
                        <tr>
                            <td>{{ $itemNumber }}</td>
                             <td>
                                {{ is_array($item->product->barcodes ?? null) ? 
                                   ($item->product->barcodes[0] ?? '---') : 
                                   ($item->product->barcodes ?? '---') }}
                            </td>
                            <td style="text-align: right;">
                                <strong>{{ $item->product->name ?? 'غير محدد' }}</strong>
                            </td>
                           
                            <td>{{ $item->product->unit ?? 'وحدة' }}</td>
                            <td>{{ number_format($item->quantity_ordered, 3) }}</td>
                            <td>
                                <strong style="color: #e74c3c;">
                                    {{ number_format($item->quantity_received, 3) }}
                                </strong>
                            </td>
                            
                            <!-- التوزيع على الوحدات -->
                            <td>
                                @php
                                    // جلب توزيعات الاستلام لهذا الصنف
                                    $distributions = [];
                                    if ($item->allocations && $item->allocations->count() > 0) {
                                        foreach ($item->allocations as $allocation) {
                                            $unitName = '';
                                            $quantity = $allocation->quantity ?? 0;
                                            
                                            // حاول الحصول على اسم الوحدة من العلاقات المختلفة
                                            if ($allocation->allocation && $allocation->allocation->projectUnit) {
                                                $unitName = $allocation->allocation->projectUnit->unit_name ?? 
                                                           $allocation->allocation->projectUnit->name ?? 'وحدة';
                                            } 
                                            elseif ($allocation->purchaseRequestAllocation && $allocation->purchaseRequestAllocation->projectUnit) {
                                                $unitName = $allocation->purchaseRequestAllocation->projectUnit->unit_name ?? 
                                                           $allocation->purchaseRequestAllocation->projectUnit->name ?? 'وحدة';
                                            }
                                            elseif ($allocation->originalAllocation && $allocation->originalAllocation->projectUnit) {
                                                $unitName = $allocation->originalAllocation->projectUnit->unit_name ?? 
                                                           $allocation->originalAllocation->projectUnit->name ?? 'وحدة';
                                            }
                                            else {
                                                // إذا لم نتمكن من جلب اسم الوحدة
                                                $unitName = 'وحدة الاستلام';
                                            }
                                            
                                            if ($unitName && $quantity > 0) {
                                                $distributions[] = [
                                                    'unit_name' => $unitName,
                                                    'quantity' => $quantity
                                                ];
                                            }
                                        }
                                    }
                                @endphp
                                
                                @if(count($distributions) > 0)
                                    <div class="unit-distribution">
                                        @foreach($distributions as $dist)
                                            <div class="unit-item">
                                                <span class="unit-name">{{ $dist['unit_name'] }}</span>
                                                <span class="unit-qty">{{ number_format($dist['quantity'], 3) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div style="text-align: center; color: #999; font-size: 11px;">
                                        <i class="fas fa-info-circle"></i> بدون توزيع
                                    </div>
                                @endif
                            </td>
                        </tr>
                        
                        <!-- تفاصيل إضافية -->
                        @if($item->batch_number || $item->storage_location || $item->expiry_date || $item->notes)
                            <tr class="item-details">
                                <td colspan="7" style="text-align: right; padding-right: 15px;">
                                    @if($item->batch_number)
                                        <strong>الدفعة:</strong> {{ $item->batch_number }} 
                                    @endif
                                    @if($item->storage_location)
                                        | <strong>موقع التخزين:</strong> {{ $item->storage_location }}
                                    @endif
                                    @if($item->expiry_date)
                                        | <strong>تاريخ الانتهاء:</strong> {{ $item->expiry_date->format('Y-m-d') }}
                                    @endif
                                    @if($item->notes)
                                        | <strong>ملاحظات:</strong> {{ $item->notes }}
                                    @endif
                                </td>
                            </tr>
                        @endif
                        
                        @php $itemNumber++; @endphp
                    @endif
                @endforeach
                
                <!-- إذا لم توجد أصناف مستلمة -->
                @if($itemNumber == 1)
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-box me-2"></i>
                            لا توجد أصناف مستلمة في هذا الإذن
                        </td>
                    </tr>
                @endif
            </tbody>
            <!-- المجموع بدون أسعار -->
            <tfoot>
                <tr class="table-total">
                    <td colspan="5" class="text-end" style="font-weight: bold;">إجمالي الكمية المستلمة:</td>
                    <td class="text-center" style="font-weight: bold; color: #e74c3c;">
                        {{ number_format($receipt->items->where('is_cancelled', false)->sum('quantity_received'), 3) }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Notes -->
        @if ($receipt->notes || $receipt->delivery_notes)
        <div class="notes">
            <strong>ملاحظات:</strong>
            @if($receipt->notes)
                <p>{{ $receipt->notes }}</p>
            @endif
            @if($receipt->delivery_notes)
                <p><strong>ملاحظات التسليم:</strong> {{ $receipt->delivery_notes }}</p>
            @endif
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
            <p>تم الطباعة بواسطة: {{ auth()->user()->name ?? 'النظام' }} | تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</p>
        </div>
    </div>

    <!-- إضافة Font Awesome للرموز -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <script>
        // طباعة تلقائية (اختياري)
        window.onload = function() {
            // لإلغاء الطباعة التلقائية، اترك السطر التالي مُعلقاً
            // window.print();
        };

        // تحسينات للطباعة
        window.addEventListener('beforeprint', function() {
            document.body.style.fontSize = '11px';
        });

        window.addEventListener('afterprint', function() {
            document.body.style.fontSize = '13px';
        });
    </script>
</body>
</html>