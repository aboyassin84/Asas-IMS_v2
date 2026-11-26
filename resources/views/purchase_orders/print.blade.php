<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة أمر توريد - {{ $order->order_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
       
        body {
            font-family: 'Segoe UI', 'Arial', sans-serif;
            line-height: 1.3;
            color: #2c3e50;
            background: #fff;
            margin: 0;
            padding: 10px;
            font-size: 12px;
        }
       
        .print-container {
            width: 980px;
            max-width: 95%;
            margin: 0 auto;
            border: 1px solid #ccc;
            padding: 20px 25px;
            background: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .print-table {
            width: 100%;
            max-width: 980px;
            margin: 0 auto;
            border: none;
        }
       
        @media print {
            @page {
                margin: 8mm 6mm 8mm 6mm !important;
                size: A4;
            }
           
            body {
                margin: 0 !important;
                padding: 0 !important;
                font-size: 11px !important;
                width: 100% !important;
            }
           
            .print-table {
                width: 100%;
                border: none;
            }

            .print-table thead {
                display: table-header-group;
            }

            .print-table tbody {
                display: table-row-group;
            }

            .header-spacer {
                height: 70px;
            }

            .print-header-fixed {
                display: block !important;
                position: fixed !important;
                top: 0;
                left: 0;
                right: 0;
                height: 65px;
                background: white;
                z-index: 1000;
                padding: 2px 0;
                border-bottom: 2px solid #2c3e50;
                box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            }
           
            .content-start {
                padding-top: 0 !important;
                margin-top: 0 !important;
            }
           
            .page-break {
                page-break-before: always !important;
                margin-top: 0 !important;
                padding-top: 0 !important;
            }
           
            .page-break .content-start {
                padding-top: 0 !important;
                margin-top: 0 !important;
            }
           
            .regular-header {
                display: none !important;
            }
           
            .print-container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 6mm 6mm 6mm !important;
                border: none !important;
                box-shadow: none !important;
            }
           
            .items-table thead {
                display: table-header-group !important;
                background: #34495e !important;
            }
           
            .items-table tr {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
           
            .signature-section {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                margin-top: 4px !important;
                padding-top: 4px !important;
            }
           
            .notes-section {
                margin-top: 4px !important;
                padding: 5px 8px !important;
            }

            .footer {
                margin-top: 6px !important;
                padding-top: 4px !important;
            }
           
            .no-print, .watermark {
                display: none !important;
            }
           
            img {
                max-width: 100% !important;
            }
           
            .print-header-fixed img {
                max-height: 40px !important;
                max-width: 90px !important;
            }
           
            .print-header-fixed .company-name-print {
                font-size: 13px !important;
                font-weight: bold !important;
            }
           
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
           
            thead {
                display: table-header-group;
            }
           
            tfoot {
                display: table-footer-group;
            }
        }
       
        .regular-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 15px;
            margin-bottom: 15px;
            width: 100%;
        }
       
        .print-header-fixed {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: white;
            z-index: 1000;
            padding: 2px 0;
            border-bottom: 2px solid #2c3e50;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
       
        .header-left, .header-right {
            flex: 0 0 200px;
        }
       
        .header-center {
            flex: 1;
            text-align: center;
            padding: 15px 15px;
        }
       
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
       
        .document-title {
            font-size: 18px;
            color: #2c3e50;
            font-weight: bold;
            margin: 5px 0;
        }
       
        .number-box {
            padding: 6px 10px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            margin: 5px auto;
            text-align: center;
            width: 180px;
        }
       
        .number-label {
            font-weight: bold;
            color: #555;
            font-size: 12px;
            margin-bottom: 2px;
        }
       
        .number-value {
            font-size: 13px;
            font-weight: bold;
            color: #e74c3c;
        }
       
        .signature-section {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            margin-top: 6px !important;
        }
       
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 10px 0;
        }
       
        .info-column {
            background: #fbfcfd;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 8px 10px;
        }
       
        .info-row-simple {
            display: flex;
            justify-content: space-between;
            margin: 4px 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 4px;
        }
       
        .info-row-simple:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
       
        .info-label-simple {
            font-weight: bold;
            color: #555;
            font-size: 11px;
            width: 110px;
            text-align: right;
            padding-left: 8px;
        }
       
        .info-value-simple {
            flex: 1;
            text-align: right;
            font-size: 11px;
            color: #333;
        }
       
        .table-container {
            margin: 10px 0;
        }
       
        .total-items {
            text-align: center;
            margin: 8px 0;
            padding: 5px;
            background: #e8f5e8;
            border: 1px solid #4caf50;
            border-radius: 6px;
            font-size: 11px;
            font-weight: bold;
            color: #2e7d32;
        }
       
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 11px;
        }
       
        .items-table th {
            background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
            color: white;
            padding: 6px 3px;
            text-align: center;
            border: 1px solid #ddd;
            font-weight: bold;
            font-size: 10px;
        }
       
        .items-table td {
            padding: 4px 3px;
            border: 1px solid #ddd;
            text-align: center;
            vertical-align: middle;
            font-size: 11px;
        }
       
        .items-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        .simple-calculations {
            margin: 10px 0;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 10px;
            font-size: 12px;
        }
        
        .simple-calculation-row {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            align-items: center;
        }
        
        .simple-calculation-row:last-child {
            border-top: 1px solid #ccc;
            margin-top: 6px;
            padding-top: 6px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .simple-calculation-label {
            font-weight: 500;
            color: #555;
        }
        
        .simple-calculation-value {
            font-weight: 600;
        }
        
        .simple-costs {
            margin: 8px 0;
            font-size: 12px;
        }
        
        .simple-cost-item {
            display: flex;
            justify-content: space-between;
            padding: 3px 0;
            border-bottom: 1px dashed #eee;
        }
        
        .simple-cost-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .simple-discount {
            margin: 6px 0;
            padding: 6px;
            background: #f8f9fa;
            border: 1px dashed #e0a800;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .notes-section {
            margin-top: 8px;
            padding: 8px 10px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            border-right: 4px solid #3498db;
        }
       
        .notes-title {
            color: #2c3e50;
            margin-bottom: 4px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        } 
        
        .notes-title::before {
            content: "📝";
            font-size: 13px; 
        }
       
        .footer {
            margin-top: 10px;
            text-align: center;
            border-top: 1px dashed #ddd;
            padding-top: 6px;
            color: #666;
            font-size: 9px;
        }
       
        .logo-container img {
            max-height: 60px;
            max-width: 120px;
            display: block;
        }
       
        .company-name-print {
            font-size: 15px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 3px;
        }
       
        .company-details {
            color: #666;
            font-size: 10px;
            line-height: 1.3;
        }
       
        .currency-badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            background: #f39c12;
            color: white;
            margin-right: 4px;
        }
       
        .priority-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            margin-right: 4px;
        }
       
        .priority-high {
            background: linear-gradient(135deg, #ff6b6b, #c92a2a);
            color: white;
            border: 1px solid #c92a2a;
        }
       
        .priority-normal {
            background: linear-gradient(135deg, #4dabf7, #1864ab);
            color: white;
            border: 1px solid #1864ab;
        }
       
        .site-order-number {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            font-weight: bold;
            color: #2c3e50;
            direction: ltr;
            text-align: left;
            display: inline-block;
        }
       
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
       
        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 780px;
            margin: 0 auto;
            padding: 2px 12px;
        }
       
        .page-break {
            page-break-before: always;
        }
       
        @media print {
            .no-print {
                display: none !important;
            }
        }
        
        .total-final {
            font-weight: bold;
            font-size: 13px;
            color: #2e7d32;
        }
    </style>
</head>
<body>

    <div class="no-print" style="text-align: center; margin: 15px 0 20px 0;">
        <button onclick="window.history.back()" style="padding: 8px 16px; background: #6c757d; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; margin: 0 8px;">
            ↩ الرجوع
        </button>
        <button onclick="printDocument()" style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; margin: 0 8px;">
            🖨 طباعة
        </button>
    </div>
    
    <table class="print-table">
        <thead>
            <tr>
                <td>
                    <div class="header-spacer"></div>
                </td>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="print-container">

                        <div class="print-header-fixed">
                            <div class="header-inner">
                                <div style="flex: 0 0 100px;">
                                    <img src="{{ asset('img/logoo.png') }}" alt="شعار الشركة" style="max-height: 40px; max-width: 90px;">
                                </div>
                               
                                <div style="flex: 1; text-align: center; padding: 0 8px;">
                                    <div style="font-size: 14px; font-weight: bold; color: #2c3e50; margin: 1px 0;">أمر توريد</div>
                                    <div style="padding: 2px 8px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; margin: 2px auto; width: 140px;">
                                        <div style="font-weight: bold; color: #555; font-size: 9px;">رقم الأمر</div>
                                        <div style="font-size: 12px; font-weight: bold; color: #e74c3c;">{{ $order->order_number }}</div>
                                    </div>
                                </div>
                               
                                <div style="flex: 0 0 150px; text-align: right;">
                                    <div style="font-size: 13px; font-weight: bold; color: #2c3e50; margin-bottom: 2px;">{{ config('app.company_name', 'شركتنا') }}</div>
                                    <div style="color: #666; font-size: 9px; line-height: 1.2;">
                                        {{ config('app.company_address', 'ليبيا - بنغازي - القوارشة') }}<br>
                                        هاتف: {{ config('app.company_phone', '+218914999999') }}<br>
                                        البريد: {{ config('app.company_email', 'info@highpeaksco.com ') }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="content-start">

                            <div class="watermark">أمر توريد</div>

                            <div class="info-grid">
                                <div class="info-column">
                                    @if($order->warehouse)
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">كود المشروع:</div>
                                        <div class="info-value-simple">
                                            {{ $order->warehouse->name }}
                                        </div>
                                    </div>
                                    @endif
                                    @if($order->supplier)
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">المورد:</div>
                                        <div class="info-value-simple">
                                            {{ $order->supplier->name }}
                                        </div>
                                    </div>
                                    @endif
                                    @php
    $purchaseRequests = $order->purchaseRequests ?? collect();
    $requestsCount = $purchaseRequests->count();
    $firstThreeRequests = $purchaseRequests->take(3);
@endphp

@if($requestsCount > 0)
    <div class="info-row-simple">
        <div class="info-label-simple">
            @if($requestsCount == 1)
                📄 طلب الشراء
            @else
                📋 طلبات الشراء ({{ $requestsCount }})
            @endif
        </div>
        <div class="info-value-simple">
            @foreach($firstThreeRequests as $index => $request)
                <div style="margin-bottom: 2px;">
                    {{ $request->request_number }}
                    @if($request->items()->count() > 0)
                        <small style="color: #666; font-size: 9px;">
                            ({{ $request->items()->count() }} صنف)
                        </small>
                    @endif
                </div>
            @endforeach
            
            @if($requestsCount > 3)
                <div style="margin-top: 2px;">
                    <span style="background: #6c757d; color: white; padding: 1px 6px; border-radius: 10px; font-size: 9px;">
                        + {{ $requestsCount - 3 }} أخرى
                    </span>
                </div>
            @endif
        </div>
    </div>
@endif
                                    @if(!empty($order->site_order_number))
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">رقم طلبية الموقع:</div>
                                        <div class="info-value-simple">
                                            <span class="site-order-number">
                                                {{ $order->site_order_number }}
                                            </span>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                               
                                <div class="info-column">
                                    @if($order->created_at)
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">تاريخ أمر التوريد:</div>
                                        <div class="info-value-simple">
                                            {{ $order->created_at->format('Y-m-d') }}
                                        </div>
                                    </div>
                                    @endif
                                    @if($order->expected_delivery_date)
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">تاريخ التوريد:</div>
                                        <div class="info-value-simple">
                                            {{ \Carbon\Carbon::parse($order->expected_delivery_date)->format('Y-m-d') }}
                                        </div>
                                    </div>
                                    @endif
                                    @if(!empty($order->original_currency))
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">العملة:</div>
                                        <div class="info-value-simple">
                                            <span class="currency-badge currency-{{ strtolower($order->original_currency) }}">
                                                {{ $order->original_currency }}
                                            </span>
                                        </div>
                                    </div>
                                    @endif
                                    @if(!empty($order->priority))
                                    <div class="info-row-simple">
                                        <div class="info-label-simple">الأولوية:</div>
                                        <div class="info-value-simple">
                                            <span class="priority-badge priority-{{ $order->priority }}">
                                                {{ $order->priority == 'high' ? 'هام' : 'عادي' }}
                                            </span>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <div class="table-container">
                                <div style="text-align: center; margin: 10px 0; color: #2c3e50; font-weight: bold; font-size: 12px;">
                                    تحية طيبة وبعد،،،<br>
                                    برجاء التكرم بتوريد الآتي حسب المواصفات والشروط المذكورة أدناه
                                </div>
                               
                                <div class="total-items">
                                    🛍️ إجمالي الأصناف: <strong>{{ $groupedItems->count() }}</strong> صنف
                                </div>
                               
                                <table class="items-table">
                                    <thead>
                                        <tr>
                                            <th width="3%">#</th>
                                            <th width="30%">اسم الصنف</th>
                                            <th width="15%">الكود</th>
                                            <th width="10%">الوحدة</th>
                                            <th width="10%">الكمية</th>
                                            <th width="15%">سعر الصنف</th>
                                            <th width="17%">الإجمالي</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $grandTotal = 0;
                                            $itemCount = 0;
                                        @endphp
                                        @foreach($groupedItems as $index => $item)
                                            @php
                                                $itemTotal = $item['total_price'];
                                                $grandTotal += $itemTotal;
                                                $itemCount++;
                                               
                                                $currencySymbol = $item['currency'] ?? 'LYD';
                                                $hasMultipleOriginals = ($item['original_items_count'] ?? 1) > 1;
                                            @endphp
                                            <tr>
                                                <td><strong>{{ $index + 1 }}</strong></td>
                                                <td style="text-align: right; padding-right: 6px;">
                                                    <div style="font-weight: bold;">{{ $item['product']->name ?? 'غير محدد' }}</div>
                                                    @if($item['notes'])
                                                        <br>
                                                        <small style="color: #666; font-size: 9px;">{{ $item['notes'] }}</small>
                                                    @endif
                                                </td>
                                                <td style="text-align: right; padding-right: 6px;">
                                                    @if($item['product'] && $item['product']->barcodes)
                                                        @if(is_array($item['product']->barcodes))
                                                            {{ $item['product']->barcodes[0] ?? '---' }}
                                                        @else
                                                            {{ $item['product']->barcodes ?? '---' }}
                                                        @endif
                                                    @else
                                                        ---
                                                    @endif
                                                </td>
                                                <td>{{ $item['unit'] }}</td>
                                                <td>
                                                    <strong>{{ number_format($item['ordered_quantity'], 2) }}</strong>
                                                </td>
                                                <td>
                                                    {{ number_format($item['unit_price'], 3) }}
                                                    <span class="currency-badge" style="font-size: 9px; padding: 1px 3px; margin-right: 2px;">
                                                        {{ $currencySymbol }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong>{{ number_format($itemTotal, 3) }}</strong>
                                                    <span class="currency-badge" style="font-size: 9px; padding: 1px 3px; margin-right: 2px;">
                                                        {{ $currencySymbol }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr style="background-color: #e8f5e8; font-weight: bold; font-size: 11px;">
                                            <td colspan="3" style="text-align: center;">الإجمالي النهائي</td>
                                            <td style="text-align: center;">-</td>
                                            <td style="text-align: center;">
                                                {{ number_format($groupedItems->sum('ordered_quantity'), 2) }}
                                            </td>
                                            <td style="text-align: center;">-</td>
                                            <td style="text-align: center; color: #2e7d32; font-size: 12px;">
                                                {{ number_format($grandTotal, 3) }}
                                                <span class="currency-badge" style="font-size: 10px; padding: 1px 5px; margin-right: 4px;">
                                                    {{ $order->original_currency ?? 'LYD' }}
                                                </span>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            @if(isset($additionalCosts) && count($additionalCosts) > 0)
                            <div class="simple-costs">
                                <div style="font-weight: bold; color: #555; margin-bottom: 6px; font-size: 11px; border-bottom: 1px solid #eee; padding-bottom: 3px;">
                                    المصاريف الإضافية:
                                </div>
                                @foreach($additionalCosts as $cost)
                                <div class="simple-cost-item">
                                    <span>{{ $cost['name'] ?? 'مصروف إضافي' }}</span>
                                    <span style="font-weight: 600;">
                                        {{ number_format($cost['amount'], 3) }} {{ $cost['currency'] ?? 'LYD' }}
                                        @if(isset($cost['currency']) && $cost['currency'] !== 'LYD')
                                        <small style="color: #666; font-size: 10px; margin-right: 4px;">
                                            ({{ number_format($cost['amount_lyd'] ?? $cost['amount'], 3) }} LYD)
                                        </small>
                                        @endif
                                    </span>
                                </div>
                                @endforeach
                                <div class="simple-cost-item" style="margin-top: 6px; border-top: 1px dashed #ccc; padding-top: 6px; font-weight: bold;">
                                    <span>إجمالي المصاريف:</span>
                                    <span>{{ number_format($additionalCostsTotalLYD ?? 0, 3) }} LYD</span>
                                </div>
                            </div>
                            @endif

                            <div class="simple-calculations">
                                <div class="simple-calculation-row">
                                    <span class="simple-calculation-label">إجمالي الأصناف:</span>
                                    <span class="simple-calculation-value">
                                        {{ number_format($itemsTotalLYD ?? $grandTotal, 3) }} LYD
                                    </span>
                                </div>
                                
                                @if(($additionalCostsTotalLYD ?? 0) > 0)
                                <div class="simple-calculation-row">
                                    <span class="simple-calculation-label">+ المصاريف الإضافية:</span>
                                    <span class="simple-calculation-value" style="color: #666;">
                                        + {{ number_format($additionalCostsTotalLYD ?? 0, 3) }} LYD
                                    </span>
                                </div>
                                @endif
                                
                                @if(($order->discount_amount ?? 0) > 0)
                                <div class="simple-calculation-row">
                                    <span class="simple-calculation-label" style="color: #666;">= الإجمالي قبل الخصم:</span>
                                    <span class="simple-calculation-value" style="color: #666;">
                                        {{ number_format(($itemsTotalLYD ?? $grandTotal) + ($additionalCostsTotalLYD ?? 0), 3) }} LYD
                                    </span>
                                </div>
                                @endif
                                
                                @if(($order->discount_amount ?? 0) > 0)
                                <div class="simple-calculation-row">
                                    <span class="simple-calculation-label">- الخصم:</span>
                                    <span class="simple-calculation-value" style="color: #e53935;">
                                        - {{ number_format($order->discount_amount ?? 0, 3) }} LYD
                                    </span>
                                </div>
                                
                                <div class="simple-discount">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="font-size: 11px; color: #666;">
                                            @if($order->discount_type === 'percentage')
                                            خصم نسبة ({{ number_format($order->discount_value ?? 0, 2) }}%)
                                            @elseif($order->discount_type === 'fixed')
                                            خصم مبلغ ثابت
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                @endif
                                
                                <div class="simple-calculation-row total-final">
                                    <span class="simple-calculation-label">الإجمالي النهائي:</span>
                                    <span class="simple-calculation-value">
                                        @php
                                            $subtotal = ($itemsTotalLYD ?? $grandTotal) + ($additionalCostsTotalLYD ?? 0);
                                            $final = $subtotal - ($order->discount_amount ?? 0);
                                        @endphp
                                        {{ number_format($final, 3) }} LYD
                                    </span>
                                </div>
                            </div>

                            @php
                                $quotationNotes = [];
                                if (!empty($order->quotation_notes)) {
                                    if (is_string($order->quotation_notes)) {
                                        $quotationNotes = json_decode($order->quotation_notes, true) ?? [$order->quotation_notes];
                                    } elseif (is_array($order->quotation_notes)) {
                                        $quotationNotes = $order->quotation_notes;
                                    }
                                   
                                    $quotationNotes = array_filter($quotationNotes, function($note) {
                                        return trim($note ?? '') !== '';
                                    });
                                }
                            @endphp
                            @if(!empty($quotationNotes))
                                <div class="notes-section">
                                    <div class="notes-title">شروط أمر التوريد</div>
                                   
                                    <ol style="margin-right:15px; list-style-type:none; line-height: 1.35; font-size: 11px; margin-top: 3px;">
                                        @foreach($quotationNotes as $note)
                                            <li style="margin-bottom: 0px; padding: 0;">
                                                <strong style="color:#e74c3c;">{!! $loop->iteration !!}_</strong>
                                                {{ $note }}
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif

                            @if($order->notes)
                                <div class="notes-section" style="margin-top: 6px;">
                                    <div class="notes-title">ملاحظات أمر التوريد</div>
                                    <div style="white-space: pre-line; font-size: 11px; padding-right: 6px; line-height: 1.4;">
                                        {{ $order->notes }}
                                    </div>
                                </div>
                            @endif
                           
                            <div class="signature-section">
                                <div style="margin-top: 6px; padding-top: 5px; border-top: 1px solid #ddd;">
                                    <div style="display: flex; justify-content: space-between; gap: 15px;">
                                        <div style="flex: 1; text-align: center;">
                                            <div style="border: 1px solid #ccc; padding: 6px 6px; min-height: 45px; border-radius: 5px; background: #f8f9fa;">
                                                <div style="margin-bottom: 0px; color: #666; font-size: 9px;">التوقيع</div>
                                                <div style="height: 1px; background: #ccc; margin: 3px 0 5px 0;"></div>
                                                <div style="font-weight: bold; color: #2c3e50; font-size: 10px;">مدير المشتريات</div>
                                                <div style="font-size: 9px; color: #999; margin-top: 19px;  margin-bottom: 8px;">. . . . . . . . . . . . . . . .</div>
                                            </div>
                                        </div>
                                       
                                        <div style="flex: 1; text-align: center;">
                                            <div style="border: 1px solid #ccc; padding: 6px 6px; min-height: 45px; border-radius: 5px; background: #f8f9fa;">
                                                <div style="margin-bottom: 0px; color: #666; font-size: 9px;">التوقيع</div>
                                                <div style="height: 1px; background: #ccc; margin: 3px 0 5px 0;"></div>
                                                <div style="font-weight: bold; color: #2c3e50; font-size: 10px;">مدير المشروع</div>
                                                <div style="font-size: 9px; color: #999; margin-top: 19px; margin-bottom: 8px;">. . . . . . . . . . . . . . . .</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="footer">
                                <div>🌐 {{ Auth::user()->email }}</div>
                                <div>تم الإنشاء بواسطة: {{ $order->createdBy->name ?? 'نظام إدارة المخازن' }} | تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
                            </div>

                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <script>
        function printDocument() {
            document.body.classList.add('printing');
            window.print();
            setTimeout(() => {
                document.body.classList.remove('printing');
            }, 500);
        }

        window.addEventListener('beforeprint', function() {
            document.querySelectorAll('.no-print, .watermark').forEach(el => {
                el.style.display = 'none';
            });
            document.querySelector('.print-header-fixed').style.display = 'block';
        });

        window.addEventListener('afterprint', function() {
            document.querySelectorAll('.no-print, .watermark').forEach(el => {
                el.style.display = '';
            });
            document.querySelector('.print-header-fixed').style.display = 'none';
        });
    </script>
</body>
</html>