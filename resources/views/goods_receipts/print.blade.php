<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة إذن استلام خامات - {{ $receipt->receipt_number }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    /* ===== الأساسيات ===== */
    :root {
        --gold: #d4af37;
        --gold-dark: #8b6f00;
        --accent: #e74c3c;
        --border: #dee2e6;
        --bg-light: #f8f9fa;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'Tajawal', 'Cairo', sans-serif;
        background: #f5f7fa;
        direction: rtl;
        line-height: 1.4;
        color: #333;
        padding: 15px;
    }

    /* ===== الحاوية ===== */
    .print-container {
        max-width: 1200px;
        margin: 0 auto;
        background: white;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        border-radius: 8px;
        padding: 20px 22px;
    }

    /* ===== شريط إجراء مخازن ===== */
    .top-header {
        text-align: right;
        font-size: 12px;
        color: var(--gold-dark);
        font-weight: bold;
        margin-bottom: 12px;
        padding-bottom: 6px;
        border-bottom: 1px solid var(--gold);
    }

    /* ===== الرأس ===== */
    .header {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
        align-items: center;
        gap: 8px;
        border-bottom: 2px solid var(--gold);
        padding-bottom: 10px;
        margin-bottom: 12px;
    }

    .header-left, .header-right { min-width: 0; }
    .header-center { text-align: center; padding: 0 10px; }

    .company-name { font-size: 18px; font-weight: bold; color: var(--gold-dark); margin-bottom: 4px; }
    .company-name-en { font-size: 12px; color: #555; margin-bottom: 4px; }
    .document-title { font-size: 16px; color: #000; font-weight: bold; margin: 6px 0; }

    .number-box {
        padding: 7px 12px;
        background: var(--bg-light);
        border: 1px solid var(--border);
        border-radius: 6px;
        text-align: center;
        margin-bottom: 6px;
    }

    .number-label { font-weight: bold; color: #555; font-size: 12px; margin-bottom: 2px; }
    .number-value { font-size: 12px; font-weight: bold; color: var(--gold-dark); }
    .date-label { font-size: 10px; color: #7f8c8d; margin-top: 3px; }
    .date-value { font-size: 11px; font-weight: bold; color: var(--gold-dark); }

    /* ===== معلومات الإذن ===== */
    .info-row {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin: 10px 0;
        gap: 12px;
    }
    .info-box { min-width: 0; }
    .info-label { font-weight: bold; color: #555; font-size: 12px; margin-bottom: 3px; }
    .info-value {
        padding: 6px 10px;
        background: var(--bg-light);
        border: 1px solid var(--border);
        border-radius: 4px;
        font-size: 12px;
        min-height: 28px;
        display: flex;
        align-items: center;
    }

    /* ===== عنوان القسم ===== */
    .section-title {
        text-align: center;
        color: #000;
        margin: 12px 0;
        padding: 6px;
        border-radius: 5px;
        font-size: 14px;
        font-weight: bold;
    }

    /* ===== الجدول ===== */
    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin: 8px 0;
        font-size: 12px;
    }

    .items-table th {
        background: var(--gold);
        color: #000;
        padding: 8px 4px;
        text-align: center;
        border: 1px solid #b8941f;
        font-weight: bold;
        font-size: 11px;
    }

    .items-table td {
        padding: 6px 4px;
        border: 1px solid #ddd;
        text-align: center;
        vertical-align: top;
    }

    .items-table tr:nth-child(even) { background-color: var(--bg-light); }

    .table-total {
        background: #fff3cd !important;
        font-weight: bold;
    }

    /* ===== التوزيعات ===== */
    .allocation-item {
        margin: 3px 0;
        padding: 3px 6px;
        background: var(--bg-light);
        border-radius: 4px;
        border-right: 3px solid var(--gold);
        font-size: 11px;
    }
    .allocation-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .unit-name { font-weight: bold; color: var(--gold-dark); }
    .allocated-qty {
        background: var(--gold);
        color: #000;
        padding: 1px 6px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: bold;
    }
    .no-allocation { color: #666; font-style: italic; font-size: 11px; }

    /* ===== تفاصيل الصنف ===== */
    .item-details td {
        background: var(--bg-light) !important;
        font-size: 11px;
        padding: 4px 8px;
        border-top: none;
    }

    /* ===== الملاحظات ===== */
    .notes-section {
        margin-top: 15px;
        padding: 12px 14px;
        background: var(--bg-light);
        border: 1px solid var(--border);
        border-radius: 6px;
        border-right: 4px solid var(--gold);
    }
    .notes-title {
        color: var(--gold-dark);
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: bold;
    }

    /* ===== التوقيعات ===== */
    .signatures-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-top: 20px;
        padding: 15px 0 0 0;
        border-top: 2px dashed var(--border);
    }
    .signature-box {
        text-align: center;
        padding: 14px 12px;
        border: 1px solid var(--border);
        border-radius: 6px;
        background: #fafafa;
    }
    .signature-title { font-weight: bold; color: var(--gold-dark); font-size: 14px; }
    .signature-line { border-bottom: 1px solid #333; margin: 20px auto 8px; width: 80%; }

    /* ===== التذييل ===== */
    .footer {
        margin-top: 20px;
        padding-top: 12px;
        border-top: 2px dashed var(--border);
        color: #666;
        font-size: 11px;
        text-align: center;
    }

    /* ===== الأزرار ===== */
    .action-buttons {
        text-align: center;
        margin: 15px 0;
        display: flex;
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 6px;
        font-family: 'Tajawal', sans-serif;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    .btn:hover { opacity: 0.9; transform: translateY(-2px); }
    .btn-secondary { background: #6c757d; color: white; }
    .btn-primary { background: var(--gold); color: #000; }
    .btn-success { background: #2e7d32; color: white; }

    /* ===== الطباعة ===== */
    @media print {
        @page {
            margin: 0;
            size: A4 portrait;
        }

        body, html {
            background: white !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 10px !important;
            width: 100% !important;
        }

        .no-print,
        .action-buttons,
        .sidebar, .navbar, .footer-app {
            display: none !important;
        }

        .print-container {
            margin: 0 !important;
            padding: 8mm 10mm !important;
            box-sizing: border-box !important;
            box-shadow: none !important;
            border: none !important;
            border-radius: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .header {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr) !important;
            flex-direction: row !important;
        }
        .header-left, .header-center, .header-right {
            width: auto !important;
            flex: unset !important;
        }
        .info-row {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            flex-direction: row !important;
        }
        .signatures-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
        }
        .items-table { display: table !important; }

        /* شريط إجراء مخازن */
        .top-header {
            font-size: 9px !important;
            margin-bottom: 4px !important;
            padding-bottom: 2px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* ضغط الرأس */
        .header {
            padding-bottom: 5px !important;
            margin-bottom: 8px !important;
        }
        .company-name { font-size: 15px !important; margin-bottom: 2px !important; }
        .company-name-en { font-size: 10px !important; }
        .document-title { font-size: 14px !important; margin: 2px 0 !important; }
        .number-box { padding: 3px 8px !important; margin-bottom: 2px !important; }
        .number-label, .date-label { font-size: 9px !important; }
        .number-value, .date-value { font-size: 10px !important; }
        .header-center img { max-height: 65px !important; max-width: 160px !important; }

        /* معلومات الإذن */
        .info-row {
            margin: 4px 0 !important;
            gap: 8px !important;
        }
        .info-label { font-size: 9.5px !important; margin-bottom: 1px !important; }
        .info-value {
            padding: 2px 6px !important;
            font-size: 10px !important;
            min-height: 20px !important;
        }

        .section-title {
            margin: 6px 0 !important;
            padding: 3px !important;
            font-size: 11px !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* الجدول */
        .items-table {
            font-size: 9.5px !important;
            width: 100% !important;
        }
        .items-table th {
            padding: 4px 2px !important;
            font-size: 9px !important;
            background: var(--gold) !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .items-table td {
            padding: 3px 2px !important;
            font-size: 9.5px !important;
            vertical-align: top !important;
        }

        /* التوزيعات مضغوطة */
        .allocation-item {
            margin: 1px 0 !important;
            padding: 2px 4px !important;
            font-size: 9px !important;
            background: var(--bg-light) !important;
            border-right: 2px solid var(--gold) !important;
            display: block !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .allocation-row {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
        }
        .unit-name { font-size: 9px !important; }
        .allocated-qty {
            background: var(--gold) !important;
            color: #000 !important;
            padding: 0 4px !important;
            border-radius: 8px !important;
            font-size: 8.5px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* منع كسر الصفوف */
        .items-table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        /* التوقيعات والملاحظات */
        .signatures-grid {
            margin-top: 10px !important;
            padding-top: 5px !important;
            gap: 15px !important;
        }
        .signature-box { padding: 5px !important; }
        .signature-line { margin: 15px auto 5px !important; }
        .notes-section {
            margin-top: 8px !important;
            padding: 5px 8px !important;
            font-size: 10px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .footer {
            margin-top: 10px !important;
            padding-top: 5px !important;
            font-size: 9px !important;
        }

        .table-total {
            background: #fff3cd !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }

    /* العلامة المائية */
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

    /* الشاشات الصغيرة */
    @media screen and (max-width: 768px) {
        .print-container { margin: 10px; padding: 15px; }
        .header { flex-direction: column; gap: 12px; text-align: center; }
        .header-left, .header-center, .header-right { flex: none; width: 100%; }
        .info-row { flex-direction: column; gap: 8px; }
        .items-table { display: block; overflow-x: auto; }
        .signatures-grid { grid-template-columns: 1fr; gap: 12px; }
        .action-buttons { flex-direction: column; }
        .btn { width: 100%; justify-content: center; }
    }
    </style>
</head>
<body>
    <!-- علامة مائية -->
    <div class="watermark">إذن استلام</div>

    <!-- أزرار التحكم -->
    <div class="no-print action-buttons">
        <button onclick="window.history.back()" class="btn btn-secondary">
            <i class="fas fa-arrow-right"></i> الرجوع
        </button>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> طباعة
        </button>
        <a href="{{ route('goods-receipts.export.excel', $receipt->id) }}" class="btn btn-success">
            <i class="fas fa-file-excel"></i> تصدير Excel
        </a>
    </div>

    <div class="print-container">
        <!-- شريط إجراء مخازن -->
        <div class="top-header">
            <p>إجراء مخازن – Store-3</p>
        </div>

        <!-- الرأس -->
        <div class="header">
            <div class="header-left">
                <div class="number-box">
                    <div class="number-label">أمر التوريد</div>
                    <div class="number-value">{{ $receipt->purchaseOrder->order_number ?? '—' }}</div>
                </div>
            </div>

            <div class="header-center">
                <div style="margin-bottom: 8px;">
                    <img src="{{ asset('img/logoo.png') }}" alt="شعار الشركة" 
                         style="max-height: 85px; max-width: 200px; display: block; margin: 0 auto;">
                </div>
                <div class="company-name">{{ config('app.company_name', 'شركتنا') }}</div>
                <div class="company-name-en">{{ config('app.company_name_en', '') }}</div>
                <div class="document-title">إذن إستلام خامات</div>
            </div>

            <div class="header-right">
                <div class="number-box">
                    <div class="number-label">رقم الإذن</div>
                    <div class="number-value">{{ $receipt->receipt_number }}</div>
                    <div class="date-label">تاريخ الاستلام</div>
                    <div class="date-value">{{ $receipt->receipt_date->format('Y-m-d') }}</div>
                </div>
            </div>
        </div>

        <!-- معلومات الإذن -->
        <div class="info-row">
            <div class="info-box">
                <div class="info-label">المخزن</div>
                <div class="info-value">{{ $receipt->warehouse->name ?? 'غير محدد' }}</div>
            </div>
            <div class="info-box">
                <div class="info-label">المورد</div>
                <div class="info-value">{{ $receipt->supplier->name ?? 'غير محدد' }}</div>
            </div>
            <div class="info-box">
                <div class="info-label">المستلم بواسطة</div>
                <div class="info-value">{{ $receipt->deliveredBy->name ?? 'غير محدد' }}</div>
            </div>
        </div>

        <div class="info-row">
            @if(!empty($receipt->receiving_protocol_number))
            <div class="info-box">
                <div class="info-label">رقم فاتورة المورد</div>
                <div class="info-value">{{ $receipt->receiving_protocol_number }}</div>
            </div>
            @endif
            @if(!empty($receipt->inventory_protocol_number))
            <div class="info-box">
                <div class="info-label">رقم محضر الفحص</div>
                <div class="info-value">{{ $receipt->inventory_protocol_number }}</div>
            </div>
            @endif
            @if(!empty($receipt->project_name))
            <div class="info-box">
                <div class="info-label">اسم المشروع</div>
                <div class="info-value">{{ $receipt->project_name }}</div>
            </div>
            @endif
        </div>

        <!-- جدول الأصناف -->
        <div class="section-title">الأصناف المستلمة</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="12%">الكود</th>
                    <th width="22%">اسم الصنف</th>
                    <th width="8%">الوحدة</th>
                    <th width="10%">المطلوب</th>
                    <th width="10%">المستلم</th>
                    <th width="23%">التوزيع</th>
                    <th width="10%">ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                @php $itemNumber = 1; @endphp
                @foreach ($receipt->items as $item)
                    @if(!$item->is_cancelled && $item->quantity_received > 0)
                        <tr>
                            <td><strong>{{ $itemNumber }}</strong></td>
                            <td>
                                {{ is_array($item->product->barcodes ?? null) ? 
                                   ($item->product->barcodes[0] ?? '—') : 
                                   ($item->product->barcodes ?? '—') }}
                            </td>
                            <td style="text-align: right; padding-right: 8px;">
                                <strong>{{ $item->product->name ?? 'غير محدد' }}</strong>
                            </td>
                            <td>{{ $item->product->unit ?? '—' }}</td>
                            <td>{{ number_format($item->quantity_ordered, 3) }}</td>
                            <td><strong style="color: #e74c3c;">{{ number_format($item->quantity_received, 3) }}</strong></td>
                            <td style="text-align: right; padding-right: 6px;">
                                @php
                                    $distributions = [];
                                    if ($item->allocations && $item->allocations->count() > 0) {
                                        foreach ($item->allocations as $allocation) {
                                            $unitName = 'وحدة';
                                            $quantity = $allocation->quantity ?? 0;

                                            if ($allocation->allocation && $allocation->allocation->projectUnit) {
                                                $unitName = $allocation->allocation->projectUnit->unit_name ?? $unitName;
                                            } elseif ($allocation->purchaseRequestAllocation && $allocation->purchaseRequestAllocation->projectUnit) {
                                                $unitName = $allocation->purchaseRequestAllocation->projectUnit->unit_name ?? $unitName;
                                            } elseif ($allocation->originalAllocation && $allocation->originalAllocation->projectUnit) {
                                                $unitName = $allocation->originalAllocation->projectUnit->unit_name ?? $unitName;
                                            }

                                            if ($quantity > 0) {
                                                $distributions[] = ['unit_name' => $unitName, 'quantity' => $quantity];
                                            }
                                        }
                                    }
                                @endphp

                                @if(count($distributions) > 0)
                                    <div>
                                        @foreach($distributions as $dist)
                                            <div class="allocation-item">
                                                <div class="allocation-row">
                                                    <span class="unit-name">{{ $dist['unit_name'] }}</span>
                                                    <span class="allocated-qty">{{ number_format($dist['quantity'], 3) }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="no-allocation">
                                        <i class="fas fa-globe"></i> بدون توزيع
                                    </div>
                                @endif
                            </td>
                            <td>{{ $item->notes ?? '—' }}</td>
                        </tr>

                        @if($item->batch_number || $item->storage_location || $item->expiry_date)
                        <tr class="item-details">
                            <td colspan="8" style="text-align: right; padding-right: 15px;">
                                @if($item->batch_number)
                                    <strong>الدفعة:</strong> {{ $item->batch_number }}
                                @endif
                                @if($item->storage_location)
                                    | <strong>موقع التخزين:</strong> {{ $item->storage_location }}
                                @endif
                                @if($item->expiry_date)
                                    | <strong>تاريخ الانتهاء:</strong> {{ $item->expiry_date->format('Y-m-d') }}
                                @endif
                            </td>
                        </tr>
                        @endif

                        @php $itemNumber++; @endphp
                    @endif
                @endforeach

                @if($itemNumber == 1)
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 20px; color: #999;">
                            <i class="fas fa-box"></i> لا توجد أصناف مستلمة في هذا الإذن
                        </td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                <tr class="table-total">
                    <td colspan="5" style="text-align: right; padding: 8px; font-weight: bold;">إجمالي الكمية المستلمة:</td>
                    <td style="font-weight: bold; color: #e74c3c;">
                        {{ number_format($receipt->items->where('is_cancelled', false)->sum('quantity_received'), 3) }}
                    </td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>

        <!-- الملاحظات -->
        @if ($receipt->notes || $receipt->delivery_notes)
        <div class="notes-section">
            <div class="notes-title">
                <i class="fas fa-sticky-note"></i> ملاحظات
            </div>
            @if($receipt->notes)
                <div style="white-space: pre-line; font-size:12px;">{{ $receipt->notes }}</div>
            @endif
            @if($receipt->delivery_notes)
                <div style="margin-top: 5px; font-size:12px;"><strong>ملاحظات التسليم:</strong> {{ $receipt->delivery_notes }}</div>
            @endif
        </div>
        @endif

        <!-- التوقيعات -->
        <div class="signatures-grid">
            <div class="signature-box">
                <div class="signature-title">أمين المخزن</div>
                <div class="signature-line"></div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">الاسم: ________________</div>
                <div style="margin-top: 6px; font-size: 12px; color: #666;">التاريخ: ________________</div>
            </div>
            <div class="signature-box">
                <div class="signature-title">رئيس قسم المخازن</div>
                <div class="signature-line"></div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">الاسم: ________________</div>
                <div style="margin-top: 6px; font-size: 12px; color: #666;">التاريخ: ________________</div>
            </div>
        </div>

        <!-- التذييل -->
        <div class="footer">
            <div>رقم الإصدار: HP-ST-PR-16-03-00</div>
            <div>تم الطباعة بواسطة: {{ auth()->user()->name ?? 'النظام' }} | تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
        </div>
    </div>

    <script>
        window.addEventListener('beforeprint', function() {
            document.body.style.fontSize = '11px';
        });
        window.addEventListener('afterprint', function() {
            document.body.style.fontSize = '13px';
        });
    </script>
</body>
</html>