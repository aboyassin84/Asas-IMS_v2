<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة عرض السعر - {{ $quotation->quotation_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', 'Arial', sans-serif;
            line-height: 1.4;
            color: #2c3e50;
            background: #fff;
            margin: 0;
            padding: 15px;
            font-size: 13px;
        }
        
        .print-container {
            max-width: 780px;
            margin: 0 auto;
            border: 1px solid #ccc;
            padding: 20px;
            background: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .header-right, .header-left {
            flex: 0 0 200px;
        }
        
        .header-center {
            flex: 1;
            text-align: center;
            padding: 0 20px;
        }
        
        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .document-title {
            font-size: 18px;
            color: #e74c3c;
            font-weight: bold;
            margin: 8px 0;
        }
        
        .number-box {
            padding: 8px 12px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            margin-bottom: 8px;
            text-align: center; 
        }
        
        .number-label {
            font-weight: bold;
            color: #555;
            font-size: 13px;
            margin-bottom: 3px;
        }
        
        .number-value {
            font-size: 13px;
            font-weight: bold;
            color: #e74c3c;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 12px 0;
            gap: 15px;
        }
        
        .info-box {
            flex: 1;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
            font-size: 13px;
            margin-bottom: 4px;
        }
        
        .info-value {
            padding: 6px 8px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            font-size: 13px;
            min-height: 32px;
            display: flex;
            align-items: center;
        }
        
        .table-container {
            margin: 15px 0;
        }
        
        .section-title {
            text-align: center;
            color: #2c3e50;
            margin: 15px 0;
            padding: 8px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 13px;
        }
        
        .items-table th {
            background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
            color: white;
            padding: 8px 4px;
            text-align: center;
            border: 1px solid #ddd;
            font-weight: bold;
            font-size: 12px;
        }
        
        .items-table td {
            padding: 6px 4px;
            border: 1px solid #ddd;
            text-align: center;
            vertical-align: middle;
        }
        
        .items-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .notes-section {
            margin-top: 20px;
            padding: 12px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            border-right: 4px solid #3498db;
        }
        
        .notes-title {
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .notes-title::before {
            content: "📝";
            font-size: 16px;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            border-top: 2px dashed #ddd;
            padding-top: 15px;
            color: #666;
            font-size: 11px;
        }
        
        /* تحسينات الطباعة */
        @media print {
            body {
                padding: 5px;
                font-size: 11px;
            }
            
            .print-container {
                border: none;
                padding: 10px;
                box-shadow: none;
                max-width: 100%;
            }
            
            .no-print {
                display: none !important;
            }
            
            .header {
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            
            .items-table {
                font-size: 11px;
            }
            
            .items-table th,
            .items-table td {
                padding: 4px 2px;
            }
            
            .section-title {
                margin: 10px 0;
                padding: 6px;
            }
            
            .info-row {
                margin: 8px 0;
            }
        }
        
        /* تأثيرات بسيطة */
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
        
        .total-items {
            text-align: center;
            margin: 10px 0;
            padding: 8px 12px;
            background: #e8f5e8;
            border: 1px solid #4caf50;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
            color: #2e7d32;
        }
    </style>
</head>
<body>
    <!-- علامة مائية -->
    <div class="watermark">عرض سعر</div>
    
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

        <!-- الرأس -->
        <div class="header">
            <div class="header-left">
               <div class="number-box">
    <div class="number-label">
        @if($quotation->purchaseRequests->count() > 1)
            طلبات الشراء
        @else
            طلب الشراء
        @endif
    </div>
    <div class="number-value">
        @if($quotation->purchaseRequests->count() > 0)
            <!-- عرض طلبات متعددة -->
            <div class="d-flex flex-wrap gap-1">
                @foreach($quotation->purchaseRequests as $pr)
                    <span class="badge bg-primary mb-1">
                        <a href="{{ route('purchase_requests.show', $pr->id) }}" 
                           class="text-white text-decoration-none">
                            {{ $pr->request_number }}
                        </a>
                    </span><br>
                @endforeach
            </div>
            @if($quotation->purchaseRequests->count() > 1)
                <small class="text-muted mt-1 d-block">
                    <i class="fas fa-layer-group"></i>
                    {{ $quotation->purchaseRequests->count() }} طلب
                </small>
            @endif
        @elseif($quotation->purchaseRequest)
            <!-- عرض طلب واحد (العروض القديمة) -->
            <a href="{{ route('purchase_requests.show', $quotation->purchaseRequest->id) }}" 
               class="text-decoration-none text-primary">
                {{ $quotation->purchaseRequest->request_number }}
            </a>
        @else
            <span class="text-muted">غير مرتبط</span>
        @endif
    </div>
</div>
            </div>
            
            <div class="header-center">
                <!-- الشعار -->
                <div style="margin-bottom: 10px;">
                    <img src="{{ asset('img/logoo.png') }}" 
                         alt="شعار الشركة" 
                         style="max-height: 60px; max-width: 150px; display: block; margin: 0 auto;">
                </div>

                <!-- اسم الشركة من الإعدادات -->
                <div class="company-name">{{ config('app.company_name', 'شركتنا') }}</div>
            </div>
            
            <div class="header-right">
                <div class="number-box">
                    <div class="number-label">رقم العرض</div>
                    <div class="number-value">{{ $quotation->quotation_number }}</div>
                </div>
            </div>
        </div>

        <!-- معلومات العرض -->
        <div class="info-row">
            <div class="info-box">
                <div class="info-label">المخزن</div>
                <div class="info-value">{{ $quotation->warehouse->name }}</div>
            </div>
            
            <div class="info-box">
                <div class="info-label">تاريخ الإنشاء</div>
                <div class="info-value">{{ $quotation->created_at->format('Y-m-d') }}</div>
            </div>
            
            <div class="info-box">
                <div class="info-label">المنشئ</div>
                <div class="info-value">{{ $quotation->createdBy->name ?? 'نظام إدارة المخازن' }}</div>
            </div>
        </div>

        <!-- إجمالي الأصناف -->
        <div class="total-items">
            🛍️ إجمالي الأصناف: <strong>{{ $groupedItems->count() }}</strong> صنف
        </div>

        <!-- جدول الأصناف -->
        <div class="table-container">
            <div class="section-title">📦 الأصناف المطلوبة</div>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="45%">اسم الصنف</th>
                        <th width="20%">الباركود</th>
                        <th width="15%">الكمية</th>
                        <th width="15%">الوحدة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groupedItems as $index => $item)
                    <tr>
                        <td><strong>{{ $index + 1 }}</strong></td>
                        <td style="text-align: right; padding-right: 8px;">
                            <div style="font-weight: bold;">{{ $item['product']->name ?? 'غير محدد' }}</div>
                            @if($item['product'] && $item['product']->code)
                            <div style="font-size: 11px; color: #666;">كود: {{ $item['product']->code }}</div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            @if($item['product'] && $item['product']->barcodes)
                                @if(is_array($item['product']->barcodes))
                                    {{ $item['product']->barcodes[0] ?? '---' }}
                                @else
                                    {{ $item['product']->barcodes ?? '---' }}
                                @endif
                            @else
                                غير محدد
                            @endif
                        </td>
                        <td>
                            <strong style="color: #e74c3c; font-size: 14px;">
                                {{ number_format($item['quantity'], 3) }}
                            </strong>
                        </td>
                        <td>{{ $item['unit'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <!-- إجمالي الكميات -->
                <tfoot>
                    <tr style="background-color: #e8f5e8; font-weight: bold;">
                        <td colspan="3" style="text-align: center;">الإجمالي</td>
                        <td style="text-align: center; color: #2e7d32; font-size: 14px;">
                            {{ number_format($quotation->items->sum('quantity'), 3) }}
                        </td>
                        <td style="text-align: center;">-</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- الملاحظات -->
        @if($quotation->notes && is_array($quotation->notes))
            @php
                $filteredNotes = array_filter($quotation->notes, function($note) {
                    return !empty(trim($note ?? ''));
                });
            @endphp
            
            @if(!empty($filteredNotes))
            <div class="notes-section">
                <div class="notes-title">ملاحظات العرض</div>
                <ol style="margin-right:20px; list-style-type:none;">
                    @foreach($filteredNotes as $note)
                        <li>
                            <strong style="color:#e74c3c;">
                                {{ $loop->iteration }}_
                            </strong>
                            {{ $note }}
                        </li>
                    @endforeach
                </ol>
            </div>
            @endif
        @elseif(!empty($quotation->notes))
        <div class="notes-section">
            <div class="notes-title">ملاحظات العرض</div>
            <div style="white-space: pre-line; font-size: 13px;">{{ $quotation->notes }}</div>
        </div>
        @endif

        <!-- التذييل -->
        <div class="footer">
            <div>🌐 {{ $quotation->createdBy->email ?? 'النظام' }}</div>
            <div>تم الإنشاء بواسطة: {{ $quotation->createdBy->name ?? 'نظام إدارة المخازن' }} | تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
        </div>
    </div>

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