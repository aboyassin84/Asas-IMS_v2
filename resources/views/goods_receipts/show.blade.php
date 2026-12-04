@extends('layouts.app')

@section('title', 'إذن إستلام خامات #' . $receipt->receipt_number)

@section('content')
@php
    $originalCurrency = $receipt->purchaseOrder->original_currency ?? 'LYD';
    $exchangeRate = $receipt->purchaseOrder->exchange_rate ?? 1.0;
    $hasForeignCurrency = $originalCurrency !== 'LYD';
    $hasCostPermission = auth()->user()->can('عرض التكلفة');
    $tableColspan = $hasCostPermission ? 10 : 8;

    $additionalCosts = $receipt->additionalCosts ?? collect();
    $discounts = $receipt->discounts ?? collect();
    $orderDiscountPercentage = $receipt->purchaseOrder->discount_value ?? 0;
    $orderDiscountFixed = $receipt->purchaseOrder->discount_amount ?? 0;

    $cancelledItems = collect($groupedItems)->filter(function($item) {
        return ($item['is_cancelled'] ?? false) && $item['quantity_ordered'] > 0;
    });
@endphp

<div class="receipt-page">
    <div class="invoice-container no-print" style="text-align: end; margin-bottom:20px;">
        <button type="button" onclick="printReceipt()" class="btn btn-primary">طباعة</button>
        <a href="{{ route('goods-receipts.export.excel', $receipt->id) }}" class="btn btn-success">
            <i class="fas fa-file-excel"></i> تصدير إلى Excel
        </a>
        @can('goods_receipts.update')
        <button type="button" class="btn btn-danger" onclick="confirmDelete({{ $receipt->id }})">
            <i class="fas fa-trash-alt me-1"></i> حذف الإذن
        </button>
        @endcan
        <a href="{{ route('goods-receipts.list') }}" class="btn btn-outline-secondary">رجوع</a>
    </div>

    <div id="screen-receipt" class="print-container">
        <div id="receipt-doc-header">
        <div class="top-header">
            <p>إجراء مخازن – Store-3</p>
        </div>

        <div class="header">
            <div class="header-left">
                <div class="number-box">
                    <div class="number-label">أمر التوريد</div>
                    <div class="number-value">{{ $receipt->purchaseOrder->order_number ?? '—' }}</div>
                </div>
            </div>

            <div class="header-center">
                <img src="{{ asset('img/logoo.png') }}" alt="شعار الشركة" class="receipt-logo">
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
        </div>

        <div id="receipt-doc-body">
        @if($hasForeignCurrency)
        <div class="currency-info-section">
            <div class="info-row" style="margin: 0;">
                <div class="info-box">
                    <div class="info-label">العملة الأصلية</div>
                    <div class="info-value">{{ $originalCurrency }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">سعر الصرف</div>
                    <div class="info-value">1 {{ $originalCurrency }} = {{ number_format($exchangeRate, 4) }} LYD</div>
                </div>
                <div class="info-box">
                    <div class="info-label">الإجمالي بالعملة الأصلية</div>
                    <div class="info-value">{{ number_format($receipt->total_amount ?? 0, 3) }} {{ $originalCurrency }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">الإجمالي بالدينار</div>
                    <div class="info-value">{{ number_format($receipt->total_amount_lyd ?? 0, 3) }} LYD</div>
                </div>
            </div>
        </div>
        @endif

        <div class="section-title">الأصناف المستلمة</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>الكود</th>
                    <th>اسم الصنف</th>
                    <th>الوحدة</th>
                    <th>المطلوب</th>
                    <th>المستلم</th>
                    <th>التوزيع</th>
                    <th>ملاحظات</th>
                    @can('عرض التكلفة')
                    <th>سعر الوحدة (LYD)</th>
                    <th>الإجمالي (LYD)</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @php
                    $itemNumber = 1;
                    $totalReceivedItems = 0;
                    $totalReceivedQty = 0;
                    $totalAmountLYD = 0;
                    $activeGroupedItems = collect($groupedItems)->filter(function($item) {
                        return !($item['is_cancelled'] ?? false);
                    });
                @endphp

                @foreach ($activeGroupedItems as $item)
                    @php
                        $totalReceivedItems++;
                        $totalReceivedQty += $item['quantity_received'];
                        $totalAmountLYD += $item['total_price_lyd'];
                        $hasMultipleOriginals = ($item['original_items_count'] ?? 1) > 1;
                        $distributions = [];
                        foreach (($item['original_items'] ?? []) as $originalItem) {
                            if (!$originalItem->allocations || $originalItem->allocations->count() == 0) {
                                continue;
                            }
                            foreach ($originalItem->allocations as $allocation) {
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
                    <tr>
                        <td><strong>{{ $itemNumber++ }}</strong></td>
                        <td>
                            @php
                                $barcode = is_array($item['product']->barcodes ?? null)
                                    ? ($item['product']->barcodes[0] ?? '—')
                                    : ($item['product']->barcodes ?? '—');
                            @endphp
                            {{ $barcode }}
                        </td>
                        <td style="text-align: right; padding-right: 8px;">
                            <strong>{{ $item['product']->name ?? 'غير محدد' }}</strong>
                        </td>
                        <td>{{ $item['unit'] }}</td>
                        <td>
                            @if($hasMultipleOriginals)
                                <span class="text-muted">متعدد</span>
                            @else
                                {{ number_format($item['original_items'][0]->quantity_ordered ?? 0, 3) }}
                            @endif
                        </td>
                        <td>
                            <strong style="color: #e74c3c;">{{ number_format($item['quantity_received'], 3) }}</strong>
                        </td>
                        <td style="text-align: right; padding-right: 6px;">
                            @if(count($distributions) > 0)
                                @foreach($distributions as $dist)
                                    <div class="allocation-item">
                                        <div class="allocation-row">
                                            <span class="unit-name">{{ $dist['unit_name'] }}</span>
                                            <span class="allocated-qty">{{ number_format($dist['quantity'], 3) }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="no-allocation">
                                    <i class="fas fa-globe"></i> بدون توزيع
                                </div>
                            @endif
                        </td>
                        <td>{{ $item['notes'] ?? '—' }}</td>
                        @can('عرض التكلفة')
                        <td>{{ number_format($item['unit_price_lyd'], 3) }}</td>
                        <td>{{ number_format($item['total_price_lyd'], 3) }}</td>
                        @endcan
                    </tr>

                    @if(!empty($item['details']) || $hasMultipleOriginals)
                        @php $details = $item['details'] ?? []; @endphp
                        <tr class="item-details">
                            <td colspan="{{ $tableColspan }}" style="text-align: right; padding-right: 15px;">
                                @if($hasMultipleOriginals && !empty($item['original_items']))
                                    <span style="margin-left: 15px;">
                                        <strong>عدد الإدخالات:</strong> {{ $item['original_items_count'] }}
                                    </span>
                                @endif
                                @foreach($details as $detail)
                                    @if(!empty($detail))
                                        <span style="margin-left: 15px;">{{ $detail }}</span>
                                    @endif
                                @endforeach
                            </td>
                        </tr>
                    @endif
                @endforeach

                @if($totalReceivedItems == 0)
                    <tr>
                        <td colspan="{{ $tableColspan }}" class="text-center" style="padding: 20px; color: #999;">
                            <i class="fas fa-box"></i> لا توجد أصناف مستلمة في هذا الإذن
                        </td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                @if($totalReceivedItems > 0)
                <tr class="table-total">
                    <td colspan="5" style="text-align: right; padding: 8px; font-weight: bold;">إجمالي الكمية المستلمة:</td>
                    <td style="font-weight: bold; color: #e74c3c;">{{ number_format($totalReceivedQty, 3) }}</td>
                    <td colspan="{{ $hasCostPermission ? 4 : 2 }}"></td>
                </tr>
                @can('عرض التكلفة')
                <tr class="table-total">
                    <td colspan="8" style="text-align: right; padding: 8px; font-weight: bold;">إجمالي الأصناف:</td>
                    <td colspan="2" style="font-weight: bold;">{{ number_format($totalAmountLYD, 3) }} LYD</td>
                </tr>
                @endcan
                @endif
            </tfoot>
        </table>

        @if($cancelledItems->count() > 0)
        <div class="cancelled-section">
            <div class="cancelled-title">
                <i class="fas fa-exclamation-triangle"></i>
                الأصناف الملغية (التي لم تصل)
            </div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الكود</th>
                        <th>الصنف</th>
                        <th>الوحدة</th>
                        <th>الكمية المطلوبة</th>
                        <th>سبب الإلغاء</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cancelledItems as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            @php
                                $barcode = is_array($item['product']->barcodes ?? null)
                                    ? ($item['product']->barcodes[0] ?? '—')
                                    : ($item['product']->barcodes ?? '—');
                            @endphp
                            {{ $barcode }}
                        </td>
                        <td>{{ $item['product']->name ?? 'غير محدد' }}</td>
                        <td>{{ $item['unit'] }}</td>
                        <td>{{ number_format($item['quantity_ordered'], 3) }}</td>
                        <td>{{ $item['cancellation_reason'] ?? 'لم يذكر سبب' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="cancelled-note">
                <i class="fas fa-info-circle"></i> هذه الأصناف لم ترد من المورد وتم إلغاؤها من إذن الاستلام.
            </div>
        </div>
        @endif

        <div class="financial-summary-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <div class="notes-title" style="margin: 0;">
                    <i class="fas fa-calculator"></i> حساب الصافي النهائي
                </div>
                @if($receipt->is_first_receipt)
                <span class="badge bg-info" style="font-size: 12px;">
                    <i class="fas fa-star me-1"></i>أول استلام
                </span>
                @endif
            </div>

            <div class="summary-row">
                <div>إجمالي الأصناف</div>
                <div>{{ number_format($stats['total_amount_lyd'], 3) }} LYD</div>
            </div>

            @if(!empty($stats['additional_costs_details']))
            <div style="margin-top: 10px;">
                <div class="summary-subtitle extra">
                    <i class="fas fa-plus-circle"></i> المصاريف الإضافية
                    @if($receipt->is_first_receipt)
                    <small>(تطبيق كامل في أول استلام)</small>
                    @endif
                </div>
                @foreach($stats['additional_costs_details'] as $cost)
                <div class="summary-row nested">
                    <span>{{ $cost['name'] ?? 'مصروف إضافي' }}</span>
                    <span>+ {{ number_format($cost['amount_lyd'] ?? 0, 3) }} LYD</span>
                </div>
                @endforeach
                <div class="summary-row subtotal">
                    <span>إجمالي المصاريف</span>
                    <span>+ {{ number_format($stats['additional_costs'], 3) }} LYD</span>
                </div>
            </div>
            @elseif($stats['additional_costs'] > 0)
            <div class="summary-row">
                <div>المصاريف الإضافية</div>
                <div>+ {{ number_format($stats['additional_costs'], 3) }} LYD</div>
            </div>
            @else
            <div class="summary-row muted">
                <div>المصاريف الإضافية</div>
                <div>0.000 LYD</div>
            </div>
            @endif

            @if(!empty($stats['discounts_details']))
            <div style="margin-top: 10px;">
                <div class="summary-subtitle discount">
                    <i class="fas fa-minus-circle"></i> الخصومات
                    @if($stats['order_discount_type'] === 'percentage')
                        <small>(نسبة {{ $stats['order_discount_value'] }}% على الأصناف فقط)</small>
                    @elseif($stats['order_discount_type'] === 'fixed')
                        <small>(خصم ثابت - تطبيق كامل في أول استلام)</small>
                    @endif
                </div>
                @foreach($stats['discounts_details'] as $discount)
                <div class="summary-row nested discount-box">
                    <span>
                        @if($discount['type'] === 'percentage')
                            خصم نسبة {{ $discount['value'] ?? 0 }}%
                        @else
                            خصم ثابت
                        @endif
                    </span>
                    <span>- {{ number_format($discount['amount_lyd'] ?? 0, 3) }} LYD</span>
                </div>
                @endforeach
                <div class="summary-row subtotal">
                    <span>إجمالي الخصومات</span>
                    <span style="color: #c0392b;">- {{ number_format($stats['total_discounts'], 3) }} LYD</span>
                </div>
            </div>
            @elseif($stats['total_discounts'] > 0)
            <div class="summary-row">
                <div style="color: #c0392b;">الخصومات</div>
                <div style="color: #c0392b;">- {{ number_format($stats['total_discounts'], 3) }} LYD</div>
            </div>
            @endif

            <div class="summary-net">
                <div>الصافي النهائي</div>
                <div>{{ number_format($stats['net_amount'], 3) }} LYD</div>
            </div>

            <div class="system-notes">
                <i class="fas fa-info-circle"></i>
                <div>
                    <strong>ملاحظات النظام:</strong>
                    <ul>
                        @if($receipt->is_first_receipt)
                        <li>تم تطبيق <strong>جميع المصاريف الإضافية</strong> بالكامل في هذا الاستلام الأول</li>
                        <li>تم تطبيق <strong>الخصم الثابت</strong> بالكامل في هذا الاستلام الأول</li>
                        @else
                        <li>لا توجد مصاريف إضافية أو خصم ثابت في الاستلامات اللاحقة</li>
                        @endif
                        @if($stats['order_discount_type'] === 'percentage')
                        <li>يتم تطبيق <strong>الخصم النسبي ({{ $stats['order_discount_value'] }}%)</strong> على كل استلام حسب قيمته</li>
                        @endif
                        @if($cancelledItems->count() > 0)
                        <li>تم إلغاء <strong>{{ $cancelledItems->count() }} صنف</strong> من الاستلام (لم تصل من المورد)</li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        @if ($receipt->notes || $receipt->delivery_notes)
        <div class="notes-section">
            <div class="notes-title">
                <i class="fas fa-sticky-note"></i> ملاحظات
            </div>
            @if($receipt->notes)
                <div style="white-space: pre-line;">{{ $receipt->notes }}</div>
            @endif
            @if($receipt->delivery_notes)
                <div style="margin-top: 5px;"><strong>ملاحظات التسليم:</strong> {{ $receipt->delivery_notes }}</div>
            @endif
        </div>
        @endif

        <div class="signatures-grid">
            <div class="signature-box">
                <div class="signature-title">أمين المخزن</div>
                <div class="signature-line"></div>
                <div class="signature-meta">الاسم: ________________</div>
                <div class="signature-meta">التاريخ: ________________</div>
            </div>
            <div class="signature-box">
                <div class="signature-title">رئيس قسم المخازن</div>
                <div class="signature-line"></div>
                <div class="signature-meta">الاسم: ________________</div>
                <div class="signature-meta">التاريخ: ________________</div>
            </div>
        </div>

        <div class="footer">
            <div>رقم الإصدار: HP-ST-PR-16-03-00</div>
            <div>تاريخ الإصدار: {{ $receipt->receipt_date->format('Y-m-d') }}</div>
        </div>
        </div>
    </div>
    <div id="print-pages-root"></div>
</div>

<form id="deleteForm" action="{{ route('goods-receipts.destroy', ':id') }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<style>
.receipt-page {
    --gold: #d4af37;
    --gold-dark: #8b6f00;
    --accent: #e74c3c;
    --border: #dee2e6;
    --bg-light: #f8f9fa;
}

.print-container {
    max-width: 1200px;
    margin: 0 auto;
    background: white;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    border-radius: 8px;
    padding: 10px 14px;
    direction: rtl;
    color: #333;
}

.top-header {
    text-align: right;
    font-size: 11px;
    color: var(--gold-dark);
    font-weight: bold;
    margin-bottom: 6px;
    padding-bottom: 3px;
    border-bottom: 1px solid var(--gold);
}

.header {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: 8px;
    border-bottom: 2px solid var(--gold);
    padding-bottom: 6px;
    margin-bottom: 8px;
}

.header-left, .header-right { min-width: 0; }
.header-center { text-align: center; padding: 0 8px; }
.receipt-logo {
    max-height: 52px;
    max-width: 140px;
    display: block;
    margin: 0 auto 2px;
}
.company-name { font-size: 15px; font-weight: bold; color: var(--gold-dark); margin-bottom: 1px; }
.company-name-en { font-size: 10px; color: #555; margin-bottom: 1px; }
.document-title { font-size: 13px; color: #000; font-weight: bold; margin: 2px 0 0; }

.number-box {
    padding: 4px 8px;
    background: var(--bg-light);
    border: 1px solid var(--border);
    border-radius: 6px;
    text-align: center;
    margin-bottom: 0;
}
.number-label { font-weight: bold; color: #555; font-size: 12px; margin-bottom: 2px; }
.number-value { font-size: 12px; font-weight: bold; color: var(--gold-dark); }
.date-label { font-size: 10px; color: #7f8c8d; margin-top: 3px; }
.date-value { font-size: 11px; font-weight: bold; color: var(--gold-dark); }

.info-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    margin: 6px 0;
    gap: 8px;
}
.info-box { min-width: 0; }
.info-label { font-weight: bold; color: #555; font-size: 11px; margin-bottom: 2px; }
.info-value {
    padding: 3px 8px;
    background: var(--bg-light);
    border: 1px solid var(--border);
    border-radius: 4px;
    font-size: 11px;
    min-height: 22px;
    display: flex;
    align-items: center;
}

.section-title {
    text-align: center;
    color: #000;
    margin: 8px 0 6px;
    padding: 3px;
    font-size: 13px;
    font-weight: bold;
}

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
.table-total { background: #fff3cd !important; font-weight: bold; }

.allocation-item {
    margin: 3px 0;
    padding: 3px 6px;
    background: var(--bg-light);
    border-radius: 4px;
    border-right: 3px solid var(--gold);
    font-size: 11px;
}
.allocation-row { display: flex; justify-content: space-between; align-items: center; }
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

.item-details td {
    background: var(--bg-light) !important;
    font-size: 11px;
    padding: 4px 8px;
    border-top: none;
}

.currency-info-section {
    background: #fff9e6;
    padding: 12px 14px;
    margin: 12px 0;
    border-right: 4px solid var(--gold);
    border-radius: 6px;
}

.cancelled-section {
    margin-top: 20px;
    background: #fff3cd;
    border-right: 4px solid #ffc107;
    border-radius: 6px;
    padding: 14px;
}
.cancelled-title {
    color: #856404;
    font-weight: bold;
    margin-bottom: 10px;
    font-size: 14px;
}
.cancelled-note { margin-top: 10px; color: #856404; font-size: 12px; }

.notes-section {
    margin-top: 15px;
    padding: 12px 14px;
    background: var(--bg-light);
    border: 1px solid var(--border);
    border-radius: 6px;
    border-right: 4px solid var(--gold);
    font-size: 12px;
}
.notes-title {
    color: var(--gold-dark);
    margin-bottom: 6px;
    font-size: 13px;
    font-weight: bold;
}

.financial-summary-section {
    margin: 10px 0;
    padding: 8px 12px;
    background: var(--bg-light);
    border-radius: 6px;
    border-right: 4px solid var(--gold);
    font-size: 12px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    border-bottom: 1px dashed #ddd;
    font-weight: 600;
}
.summary-row.nested {
    padding: 4px 10px;
    font-size: 13px;
    font-weight: 500;
    border-bottom: none;
}
.summary-row.subtotal {
    padding: 6px 0;
    margin-top: 5px;
    border-top: 1px dashed #ccc;
    border-bottom: none;
}
.summary-row.muted { color: #666; border-bottom: none; }
.summary-row.discount-box {
    background: #fff0f0;
    border-radius: 4px;
    color: #c0392b;
    font-weight: bold;
}
.summary-subtitle { font-weight: 600; margin-bottom: 4px; }
.summary-subtitle.extra { color: #8b6f00; }
.summary-subtitle.discount { color: #c0392b; }
.summary-subtitle small { font-size: 11px; color: #28a745; }
.summary-net {
    display: flex;
    justify-content: space-between;
    margin-top: 8px;
    background: #f9fcf9;
    border-top: 2px solid #4a6;
    border-radius: 5px;
    padding: 8px 12px;
    font-weight: 700;
    font-size: 15px;
}
.summary-net div:last-child { font-size: 16px; color: #006400; }
.system-notes {
    margin-top: 8px;
    padding: 8px;
    background: #e8f4fd;
    border-radius: 5px;
    font-size: 11px;
    display: flex;
    gap: 8px;
}
.system-notes ul { margin: 5px 0 0 15px; padding: 0; }

.signatures-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-top: 12px;
    padding: 8px 0 0 0;
    border-top: 2px dashed var(--border);
}
.signature-box {
    text-align: center;
    padding: 8px 10px;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: #fafafa;
}
.signature-title { font-weight: bold; color: var(--gold-dark); font-size: 13px; }
.signature-line { border-bottom: 1px solid #333; margin: 14px auto 6px; width: 80%; }
.signature-meta { margin-top: 4px; font-size: 11px; color: #666; }

.footer {
    margin-top: 10px;
    padding-top: 6px;
    border-top: 2px dashed var(--border);
    color: #666;
    font-size: 10px;
    text-align: center;
    line-height: 1.5;
}

#print-pages-root { display: none; }

@media print {
    @page {
        size: A4 portrait;
        margin: 0;
    }

    html, body {
        background: white !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    nav, .sidebar, .sidebar-toggle, footer, .app-footer, .no-print,
    header, .navbar {
        display: none !important;
    }

    .card, .container, main, .flex-grow-1, .row, .col-12 {
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    #screen-receipt { display: none !important; }
    #print-pages-root {
        display: block !important;
        width: 100% !important;
    }

    .a4-sheet {
        box-sizing: border-box;
        padding: 8mm 10mm;
        break-after: page;
        page-break-after: always;
    }
    .a4-sheet:last-child {
        break-after: auto;
        page-break-after: auto;
    }
    .a4-sheet .page-folio {
        text-align: center;
        font-size: 11px;
        font-weight: bold;
        color: #555;
        margin-top: 6px;
        padding-top: 4px;
        border-top: 1px solid #ddd;
    }

    .top-header {
        font-size: 9px !important;
        margin-bottom: 4px !important;
        padding-bottom: 2px !important;
    }
    .header {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr) !important;
        flex-direction: row !important;
        padding-bottom: 4px !important;
        margin-bottom: 6px !important;
        align-items: center !important;
    }
    .header-left, .header-center, .header-right {
        width: auto !important;
        flex: unset !important;
    }
    .receipt-logo { max-height: 42px !important; max-width: 120px !important; margin-bottom: 1px !important; }
    .company-name { font-size: 13px !important; margin-bottom: 0 !important; }
    .company-name-en { font-size: 9px !important; }
    .document-title { font-size: 12px !important; margin: 1px 0 0 !important; }
    .number-box { padding: 3px 6px !important; }
    .number-label, .date-label { font-size: 8px !important; }
    .number-value, .date-value { font-size: 9px !important; }

    .info-row {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        flex-direction: row !important;
        margin: 3px 0 !important;
        gap: 6px !important;
    }
    .info-label { font-size: 9px !important; margin-bottom: 1px !important; }
    .info-value { padding: 2px 6px !important; font-size: 9.5px !important; min-height: 18px !important; }
    .section-title { margin: 5px 0 !important; padding: 2px !important; font-size: 11px !important; }

    .items-table { display: table !important; font-size: 9px !important; width: 100% !important; }
    .items-table th { padding: 3px 2px !important; font-size: 8.5px !important; }
    .items-table td { padding: 2px 2px !important; font-size: 9px !important; }

    .financial-summary-section { margin: 6px 0 !important; padding: 6px 8px !important; font-size: 10px !important; }
    .summary-row { padding: 2px 0 !important; }
    .summary-net { margin-top: 4px !important; padding: 6px 8px !important; font-size: 12px !important; }
    .system-notes { margin-top: 4px !important; padding: 5px !important; font-size: 9px !important; }
    .signatures-grid {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        margin-top: 8px !important;
        padding-top: 4px !important;
        gap: 10px !important;
    }
    .signature-box { padding: 4px !important; }
    .footer { margin-top: 6px !important; padding-top: 4px !important; font-size: 8px !important; }

    .items-table th,
    .table-total,
    .currency-info-section,
    .cancelled-section,
    .financial-summary-section {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}

@media screen and (max-width: 768px) {
    .header { grid-template-columns: 1fr; gap: 12px; text-align: center; }
    .info-row { grid-template-columns: 1fr; gap: 8px; }
    .items-table { display: block; overflow-x: auto; }
    .signatures-grid { grid-template-columns: 1fr; }
}
</style>

<script>
function buildReceiptPrintPages() {
    const headerSrc = document.getElementById('receipt-doc-header');
    const bodySrc = document.getElementById('receipt-doc-body');
    const root = document.getElementById('print-pages-root');
    if (!headerSrc || !bodySrc || !root) return;

    root.innerHTML = '';

    const measure = document.createElement('div');
    measure.style.cssText = 'position:absolute;left:-9999px;top:0;width:198mm;visibility:hidden;';
    document.body.appendChild(measure);

    const mmToPx = function(mm) { return mm * 96 / 25.4; };
    const pageInner = mmToPx(297 - 12);
    const folioH = 28;
    measure.appendChild(headerSrc.cloneNode(true));
    const headerH = measure.offsetHeight || 120;
    measure.innerHTML = '';
    const maxContent = Math.max(180, pageInner - headerH - folioH - 8);

    function heightOf(node) {
        measure.innerHTML = '';
        measure.appendChild(node.cloneNode(true));
        return measure.offsetHeight;
    }

    const pages = [[]];
    let used = 0;

    function pushNode(node) {
        let h = heightOf(node);
        if (h > maxContent) h = maxContent;
        if (used > 0 && used + h > maxContent) {
            pages.push([]);
            used = 0;
        }
        pages[pages.length - 1].push(node);
        used += h;
    }

    Array.from(bodySrc.children).forEach(function(child) {
        if (child.matches && child.matches('table.items-table')) {
            const title = child.previousElementSibling && child.previousElementSibling.classList.contains('section-title')
                ? child.previousElementSibling
                : null;
            const thead = child.querySelector('thead');
            const tfoot = child.querySelector('tfoot');
            const rows = Array.from(child.querySelectorAll('tbody tr'));

            function makePartial(rowSet, withFoot) {
                const wrap = document.createElement('div');
                if (title) wrap.appendChild(title.cloneNode(true));
                const table = child.cloneNode(false);
                if (thead) table.appendChild(thead.cloneNode(true));
                const tbody = document.createElement('tbody');
                rowSet.forEach(function(row) { tbody.appendChild(row.cloneNode(true)); });
                table.appendChild(tbody);
                if (withFoot && tfoot) table.appendChild(tfoot.cloneNode(true));
                wrap.appendChild(table);
                return wrap;
            }

            if (title) {
                /* title is a sibling already in children loop; skip duplicate when we hit the table */
            }

            let bucket = [];
            rows.forEach(function(row, idx) {
                const trial = makePartial(bucket.concat([row]), false);
                const h = heightOf(trial);
                if (bucket.length && h > maxContent) {
                    pushNode(makePartial(bucket, false));
                    bucket = [row];
                } else {
                    bucket.push(row);
                }
                if (idx === rows.length - 1 && bucket.length) {
                    pushNode(makePartial(bucket, true));
                }
            });
            if (!rows.length) {
                pushNode(child.cloneNode(true));
            }
            return;
        }

        if (child.classList.contains('section-title') && child.nextElementSibling && child.nextElementSibling.matches('table.items-table')) {
            return;
        }

        pushNode(child.cloneNode(true));
    });

    const total = pages.length || 1;
    pages.forEach(function(nodes, i) {
        const sheet = document.createElement('div');
        sheet.className = 'a4-sheet';
        const head = headerSrc.cloneNode(true);
        const content = document.createElement('div');
        nodes.forEach(function(n) { content.appendChild(n); });
        const folio = document.createElement('div');
        folio.className = 'page-folio';
        folio.textContent = (i + 1) + '/' + total;
        sheet.appendChild(head);
        sheet.appendChild(content);
        sheet.appendChild(folio);
        root.appendChild(sheet);
    });

    measure.remove();
}

function teardownReceiptPrintPages() {
    const root = document.getElementById('print-pages-root');
    if (root) root.innerHTML = '';
}

function printReceipt() {
    buildReceiptPrintPages();
    window.print();
}

window.addEventListener('beforeprint', function() {
    const root = document.getElementById('print-pages-root');
    if (root && !root.children.length) {
        buildReceiptPrintPages();
    }
});
window.addEventListener('afterprint', teardownReceiptPrintPages);

function confirmDelete(receiptId) {
    Swal.fire({
        title: 'هل أنت متأكد؟',
        html: `
            <div class="text-start">
                <p class="fw-bold text-danger mb-2">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    تحذير: هذا الإجراء لا يمكن التراجع عنه!
                </p>
                <hr>
                <p><strong>رقم الإذن:</strong> {{ $receipt->receipt_number }}</p>
                <p><strong>تاريخ الاستلام:</strong> {{ $receipt->receipt_date->format('Y-m-d') }}</p>
                <p><strong>المورد:</strong> {{ $receipt->supplier->name ?? 'غير محدد' }}</p>
                <hr>
                <p class="text-danger small">سيتم:</p>
                <ul class="text-danger small">
                    <li>طرح الكميات من المخزون (إذا تمت إضافتها)</li>
                    <li>إعادة حساب متوسط أسعار المنتجات</li>
                    <li>تحديث حالة أمر التوريد وطلب الشراء</li>
                </ul>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'نعم، احذف الإذن',
        cancelButtonText: 'إلغاء',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.getElementById('deleteForm');
            form.action = form.action.replace(':id', receiptId);
            form.submit();
        }
    });
}
</script>
@endsection
