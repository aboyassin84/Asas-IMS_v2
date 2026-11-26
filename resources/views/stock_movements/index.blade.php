@extends('layouts.app')

@section('title', 'الحركات المخزنية')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-10 mx-auto">
            <div class="card shadow-sm">
                <!-- رأس البطاقة -->
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📦 الحركات المخزنية</h4>
                </div>

                <div class="card-body" id="container">
                    {{-- رسائل النجاح والخطأ --}}
                    @include('partials.alerts')

                    <!-- أزرار العمليات -->
                    <div class="d-flex mb-3">
                        <a href="{{ route('stock_movements.initial_balance') }}" class="btn btn-primary me-2 w-50">
                            إضافة رصيد أول المدة
                        </a>
                        <a href="{{ route('stock_movements.create') }}" class="btn btn-primary w-50">
                            تصحيح جرد المخزن
                        </a>
                    </div>

                    <!-- زر الطباعة -->
                    <div class="d-flex justify-content-end mb-3">
                        <button onclick="printStockMovements()" class="btn btn-success">🖨️ طباعة</button>
                    </div>

                    <!-- نموذج الفلترة -->
                    <form method="GET" action="{{ route('stock_movements.index') }}" class="mb-4">
                        <div class="row g-3">
                            <!-- اختيار المخزن -->
                            <div class="col-md-3">
                                <label for="warehouse_id" class="form-label">المخزن</label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select select2">
                                    <option value="">اختر المخزن</option>
                                    @foreach ($userWarehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- اختيار الصنف -->
                            <div class="col-md-4">
                                <label for="product_id" class="form-label">الصنف</label>
                                <select name="product_id" id="product_id" class="form-select select2">
                                    <option value="">اختر الصنف</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}"
                                            {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ Str::limit($product->name, 30) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- من تاريخ -->
                            <div class="col-md-2">
                                <label for="from_date" class="form-label">من تاريخ</label>
                                <input type="date" name="from_date" id="from_date" class="form-control"
                                    value="{{ request('from_date') }}">
                            </div>

                            <!-- إلى تاريخ -->
                            <div class="col-md-2">
                                <label for="to_date" class="form-label">إلى تاريخ</label>
                                <input type="date" name="to_date" id="to_date" class="form-control"
                                    value="{{ request('to_date', now()->toDateString()) }}">
                            </div>
                        </div>

                        <!-- زر التصفية -->
                        <div class="row mt-4">
                            <div class="col-12 d-flex justify-content-center">
                                <button type="submit" class="btn btn-primary">🔍 تصفية</button>
                            </div>
                        </div>
                    </form>

                    <!-- جدول الحركات المخزنية -->
                    <div class="table-responsive">
                        <table id="stockMovementsTable" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">تاريخ الحركة</th>
                                    <th class="text-center">المنتج</th>
                                    <th class="text-center">الرصيد قبل</th>
                                    <th class="text-center">الكمية</th>
                                    <th class="text-center">الرصيد بعد</th>
                                    <th class="text-center">نوع الحركة</th>
                                    <th class="text-center">المخزن</th>
                                    <th class="text-center">رقم الفاتورة</th>
                                    <th class="text-center">المورد</th>
                                    <th class="text-center">المستخدم</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movements as $index => $movement)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $movement->movement_date->format('y-m-d') }}</td>
                                        <td>
                                            <div>{{ $movement->product->name }}</div>
                                            <div class="text-danger small">{{ !empty($movement->product->barcodes) ? implode(' - ', $movement->product->barcodes) : 'غير محدد' }}</div>
                                        </td>
                                        <td>{{ floatval($movement->balance_before) }}</td>
                                        <td>{{ floatval($movement->quantity) }}</td>
                                        <td>{{ floatval($movement->balance_after) }}</td>
                                        <td>
                                            @switch($movement->movement_type)
                                                @case('initial')
                                                    رصيد أول المدة
                                                @break

                                                @case('adjustment')
                                                    تصحيح جرد المخزن
                                                @break

                                                @case('incoming')
                                                    تحويل من مخزن
                                                @break

                                                @case('outgoing')
                                                    تحويل إلى مخزن
                                                @break

                                                @case('Sales Adjustment')
                                                    تعديل ف . بيع
                                                @break

                                                @case('Sales')
                                                    ف . بيع
                                                @break

                                                @case('Sales Deletion')
                                                    حذف ف . بيع
                                                @break

                                                @case('Sales Reversal')
                                                    الإلغاء من ف . البيع
                                                @break

                                                @case('Purchase Reversal Adjustment')
                                                    تعديل ف . شراء
                                                @break

                                                @case('Purchase Reversal')
                                                    الإلغاء من ف . الشراء
                                                @break

                                                @case('Purchases Adjustment')
                                                    تعديل ف . شراء
                                                @break

                                                @case('Purchases')
                                                    ف . شراء
                                                @break

                                                @case('Purchases Deletion')
                                                    حذف ف . شراء
                                                @break

                                                @case('Sales (Composite)')
                                                    ف . بيع (مجمع)
                                                @break

                                                @case('Sales Adjustment (Composite)')
                                                    تعديل ف . بيع (مجمع)
                                                @break

                                                @case('dispatch')
                                                    صرف لأذن
                                                @break

                                                @case('Custody')
                                                    صرف عهدة
                                                @break

                                                @case('CustodyReturn')
                                                    مرتجع عهدة
                                                @break

                                                @case('Dispatch')
                                                    إذن صرف
                                                @break

                                                @case('Dispatch Adjustment')
                                                    تعديل إذن صرف
                                                @break

                                                @case('Dispatch Reversal')
                                                    حذف من إذن صرف
                                                @break

                                                @case('Purchase Return')
                                                    مرتجع شراء
                                                @break

                                                @case('Purchase Return Reversal')
                                                    حذف مرتجع الشراء
                                                @break

                                                @default
                                                    {{ $movement->movement_type }}
                                            @endswitch
                                        </td>
                                        <td>
                                            {{ $movement->warehouse->name }}

                                            @if ($movement->projectUnit)
                                                <br>
                                                <small class="text-danger">
                                                    ( {{ $movement->projectUnit->unit_name }} )
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($movement->goods_receipt_id)
                                                @php
                                                    $receipt = $movement->goodsReceipt;
                                                @endphp
                                                @if ($receipt)
                                                    <a href="{{ route('goods-receipts.show', $movement->goods_receipt_id) }}"
                                                        class="no-print text-decoration-underline text-primary ">
                                                        {{ $receipt->receipt_number }}
                                                    </a>
                                                    <span class="print-only">{{ $receipt->receipt_number }}</span>
                                                @else
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                @endif
                                            @elseif ($movement->project_dispatch_id)
                                                @php
                                                    $note = $movement->projectDispatch;
                                                @endphp
                                                @if ($note)
                                                    <a href="{{ route('project-dispatches.show', $movement->project_dispatch_id) }}"
                                                        class="no-print text-decoration-underline text-danger ">
                                                        {{ $note->dispatch_number }}
                                                    </a>
                                                    <span class="print-only">{{ $note->dispatch_number }}</span>
                                                @else
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                @endif
                                            @elseif ($movement->custody_id)
                                                @php
                                                    $custody = \App\Models\Custody::find($movement->custody_id);
                                                @endphp
                                                @if ($custody)
                                                    <a href="{{ route('custodies.show', $movement->custody_id) }}"
                                                        class="no-print text-decoration-underline text-warning ">
                                                        {{ $custody->custody_number }}
                                                    </a>
                                                    <span class="print-only">{{ $custody->custody_number }}</span>
                                                @else
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                @endif
                                            @elseif ($movement->transfer_id)
                                                @php
                                                    $transfer = \App\Models\WarehouseTransfer::find(
                                                        $movement->transfer_id,
                                                    );
                                                @endphp
                                                @if ($transfer)
                                                    <a href="{{ route('warehouse_transfers.show', $movement->transfer_id) }}"
                                                        class="no-print text-decoration-underline text-info ">
                                                        {{ $transfer->invoice_number }}
                                                    </a>
                                                    <span class="print-only">{{ $transfer->invoice_number }}</span>
                                                @else
                                                    <span class="print-only">غير متوفر</span>
                                                    <span class="no-print">غير متوفر</span>
                                                @endif
                                            @else
                                                <span class="print-only">ــــــ</span>
                                                <span class="no-print">ــــــ</span>
                                            @endif
                                        </td>
                                        
                                        <!-- العمود الجديد: المورد -->
                                        <td>
                                            @if ($movement->goodsReceipt)
                                                @php
                                                    $supplier = $movement->goodsReceipt->supplier;
                                                @endphp
                                                @if ($supplier)
                                                    <span class="no-print">{{ $supplier->name }}</span>
                                                    <span class="print-only">{{ $supplier->name }}</span>
                                                @else
                                                    <span class="print-only">ــــــ</span>
                                                    <span class="no-print">ــــــ</span>
                                                @endif
                                            @else
                                                <span class="print-only">ــــــ</span>
                                                <span class="no-print">ــــــ</span>
                                            @endif
                                        </td>
                                        <td>{{ $movement->user?->name ?? 'نظام' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- أنماط الطباعة -->
    <style>
        .no-print {
            display: inline;
        }

        .print-only {
            display: none;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            #container,
            #container * {
                visibility: visible;
            }

            #container {
                position: absolute;
                left: 0;
                top: 120px;
                width: 100%;
                font-size: 12px;
                direction: rtl;
                margin: 0;
                padding: 0;
            }

            .table {
                width: 100% !important;
                border-collapse: collapse;
                margin-top: 0;
            }

            .table thead {
                display: table-header-group;
            }

            .table th,
            .table td {
                padding: 6px !important;
                border: 1px solid #ddd !important;
            }

            .table th {
                background-color: #f8f9fa !important;
                color: #000 !important;
                position: sticky;
                top: 150px;
                z-index: 10;
            }

            .no-print {
                display: none !important;
            }

            .print-only {
                display: inline !important;
            }

            .card-header,
            .card-body> :not(#stockMovementsTable),
            .btn,
            .DataTable_info,
            .DataTable_paginate {
                display: none !important;
            }

            @page {
                size: auto;
                margin: 20px;
            }

            /* رأس الطباعة */
            .print-header {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                text-align: center;
                padding: 10px 0;
                background-color: #fff;
                z-index: 100;
                border-bottom: 1px solid #ddd;
                height: 150px;
                box-sizing: border-box;
            }

            .company-logo {
                height: 80px;
                margin-bottom: 5px;
            }

            .company-name {
                font-size: 18px;
                font-weight: bold;
                margin: 0;
                color: #333;
            }

            .report-title {
                font-size: 15px;
                margin: 10px 0;
                color: #555;
            }
        }

        /* إخفاء رأس الطباعة في العرض العادي */
        .print-header {
            display: none;
        }
    </style>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- دالة الطباعة -->
    <script>
        function printStockMovements() {
            const printWindow = window.open('', '_blank');
            const table = document.getElementById('stockMovementsTable');
            const tableContent = table.outerHTML;

            const printContent = `
                <!DOCTYPE html>
                <html dir="rtl">
                <head>
                    <meta charset="UTF-8">
                    <title>تقرير الحركات المخزنية</title>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            margin: 0;
                            padding: 0;
                            direction: rtl;
                            background-color: #fff;
                        }
                        .print-header {
                            position: fixed;
                            top: 0;
                            left: 0;
                            width: 100%;
                            text-align: center;
                            padding: 10px 0;
                            background-color: #fff;
                            z-index: 100;
                            border-bottom: 1px solid #ddd;
                            height: 150px;
                            box-sizing: border-box;
                        }
                        .company-logo {
                            height: 80px;
                            margin-bottom: 5px;
                        }
                        .company-name {
                            font-size: 18px;
                            font-weight: bold;
                            margin: 0;
                            color: #333;
                        }
                        .report-title {
                            font-size: 15px;
                            margin: 10px 0;
                            color: #555;
                        }
                        table {
                            width: 100%;
                            border-collapse: collapse;
                            font-size: 12px;
                            margin-top: 150px;
                        }
                        table thead {
                            display: table-header-group;
                        }
                        th, td {
                            border: 1px solid #ddd;
                            padding: 6px;
                            text-align: center;
                        }
                        th {
                            background-color: #f2f2f2 !important;
                            font-weight: bold;
                            position: sticky;
                            top: 150px;
                            z-index: 10;
                        }
                        .no-print {
                            display: none;
                        }
                        .print-only {
                            display: inline;
                        }
                        @page {
                            size: auto;
                            margin: 20px;
                        }
                    </style>
                </head>
                <body>
                    <div class="print-header">
                        <img src="{{ asset('img/logoo.png') }}" class="company-logo" alt="شعار الشركة">
                        <div class="company-name">{{ config('app.company_name') }}</div>
                        <div class="report-title">تقرير الحركات المخزنية</div>
                    </div>
                    ${tableContent}
                    <script>
                        window.onload = function() {
                            setTimeout(() => {
                                window.print();
                                setTimeout(() => window.close(), 500);
                            }, 500);
                        };
                    <\/script>
                </body>
                </html>
            `;

            printWindow.document.open();
            printWindow.document.write(printContent);
            printWindow.document.close();
        }
    </script>
@endsection
