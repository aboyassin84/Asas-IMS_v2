@extends('layouts.app')

@section('title', 'التقرير العام لحركة الأصناف')

@section('content')
    <style>
        .card {
            border-radius: 12px;
            background: #f8f9fa;
        }

        .card>.alert {
            border-radius: 12px 12px 0 0;
            font-size: 1.3rem;
            letter-spacing: 1px;
            background-color: #343a40 !important;
        }

        form#reportFilterForm .row>div {
            margin-bottom: 1rem;
        }

        label.form-label {
            font-weight: 600;
            color: #495057;
            min-width: 80px;
        }

        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 1rem;
            color: #495057;
        }

        button.btn-primary {
            font-weight: 600;
            font-size: 1.1rem;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }

        button.btn-primary:hover {
            background-color: #0056b3;
        }

        table#reportTable,
        table#categorySummaryTable {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgb(0 0 0 / 0.1);
            font-size: 0.95rem;
        }

        table thead th {
            background-color: #198754;
            color: white;
            font-weight: 700;
            border: none;
            text-align: center;
            vertical-align: middle;
        }

        table tbody tr:nth-child(even) {
            background-color: #e9f7ef;
        }

        table tbody tr:hover {
            background-color: #d1e7dd;
        }

        table td,
        table th {
            padding: 10px 12px;
            vertical-align: middle;
        }

        .alert-info {
            font-size: 1.05rem;
            background-color: #d1ecf1 !important;
            color: #0c5460 !important;
            border-radius: 8px;
            padding: 15px;
        }

        .alert-warning {
            font-size: 1.1rem;
            border-radius: 8px;
            padding: 15px;
            background-color: #fff3cd !important;
            color: #856404 !important;
            font-weight: 600;
        }

        .report-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a202c;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 20px;
        }

        .print-btn {
            background-color: #0d6efd;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 1.1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .print-btn:hover {
            background-color: #0b5ed7;
        }

        .print-btn i {
            font-size: 1.2rem;
        }

        @media print {
            @page {
                margin: 0.5cm;
                size: A4;
            }

            body * {
                visibility: hidden;
                color-adjust: exact !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            #print-section,
            #print-section * {
                visibility: visible;
                color-adjust: exact !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            #print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100% !important;
                margin: 0 !important;
                padding: 30px !important;
                box-sizing: border-box;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }

            .print-header {
                text-align: center;
                margin-bottom: 15px;
            }

            .print-header img {
                max-height: 90px;
                margin: 0 auto 8px;
                display: block;
            }

            .print-header h3 {
                margin: 5px 0;
                font-size: 1.6rem;
                color: #1a202c;
                font-weight: bold;
            }

            .print-header p {
                margin: 3px 0;
                font-size: 14px;
                color: #4a5568;
            }

            .no-print {
                display: none !important;
            }

            .table-responsive {
                overflow: visible !important;
            }

            table {
                width: 100% !important;
                border-collapse: collapse;
                margin: 0 !important;
                background-color: #ffffff;
                font-size: 9pt !important;
            }

            th,
            td {
                font-size: 9pt !important;
                padding: 4px 6px !important;
                border: 1px solid #2d3748 !important;
                background-color: #ffffff !important;
                word-wrap: break-word;
                word-break: break-word;
            }

            th {
                background-color: #198754 !important;
                color: white !important;
                font-weight: bold !important;
            }

            tr:nth-child(even) td {
                background-color: #f0f8f5 !important;
            }

            .card,
            .container,
            .alert,
            .form-control,
            .btn {
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
            }

            #print-table-container {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            #print-table-container table {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                table-layout: auto !important;
            }

            html,
            body {
                height: auto !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            #print-section,
            #print-section table {
                page-break-inside: auto !important;
            }

            #print-section tr {
                page-break-inside: avoid !important;
                page-break-after: auto !important;
            }

            .dataTables_wrapper,
            .dataTables_length,
            .dataTables_filter,
            .dataTables_info,
            .dataTables_paginate,
            .dataTables_processing {
                display: none !important;
            }
        }
    </style>

    <div class="container">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark mb-0">
                <h4 class="mb-0">📊 التقرير العام لحركة الأصناف</h4>
            </div>
            <div class="card-body" id="container">
                <form id="reportFilterForm" method="GET" action="{{ route('reports.purchase_dispatch') }}">
                    <div class="row mb-4">
                        <div class="col-md-6 d-flex align-items-center mb-3">
                            <label class="form-label me-2"><b>المخزن:</b></label>
                            <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                                <option value="">اختر المخزن</option>
                                <option value="all" {{ $selectedWarehouse == 'all' ? 'selected' : '' }}>كل المخازن
                                </option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}"
                                        {{ $selectedWarehouse == $warehouse->id ? 'selected' : '' }}>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 d-flex align-items-center mb-3">
                            <label class="form-label me-2"><b>الفئة:</b></label>
                            <select name="category_id" id="category_id" class="form-control select2">
                                <option value="">جميع الفئات</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ $selectedCategory == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 d-flex align-items-center mb-3">
                            <label class="form-label me-2"><b>الصنف (اختياري):</b></label>
                            <select name="product_id" id="product_id" class="form-control select2">
                                <option value="">جميع الأصناف</option>
                                @if ($selectedCategory)
                                    @foreach (App\Models\Product::where('category_id', $selectedCategory)->get() as $product)
                                        <option value="{{ $product->id }}"
                                            {{ $selectedProduct == $product->id ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-6 d-flex align-items-center mb-3">
                            <label class="form-label me-2"><b>وحدة المشروع (اختياري):</b></label>
                            <select name="project_unit_id" id="project_unit_id" class="form-control select2">
                                <option value="">اختر وحدة المشروع</option>
                                @foreach (($allProjectUnits ?? $projectUnits ?? []) as $unit)
                                    <option value="{{ $unit->id }}"
                                        data-warehouse-id="{{ $unit->warehouse_id }}"
                                        {{ $selectedUnit == $unit->id ? 'selected' : '' }}>
                                        {{ $unit->unit_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @php
                            use Carbon\Carbon;
                            $startDate = old(
                                'start_date',
                                request('start_date', Carbon::now()->startOfMonth()->toDateString()),
                            );
                            $endDate = old('end_date', request('end_date', Carbon::now()->toDateString()));
                        @endphp

                        <div class="col-md-6 d-flex align-items-center mb-3">
                            <label class="form-label me-2"><b>من تاريخ:</b></label>
                            <input type="date" name="start_date" class="form-control" value="{{ $startDate }}"
                                required>
                        </div>
                        <div class="col-md-6 d-flex align-items-center mb-3">
                            <label class="form-label me-2"><b>إلى تاريخ:</b></label>
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate }}"
                                required>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary w-100">🔍 عرض التقرير</button>
                            </div>
                            <div class="col-md-6 text-end no-print">
                                <button type="button" onclick="printReport()" class="btn btn-secondary w-100">
                                    <i class="fas fa-print"></i> طباعة التقرير
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                @if (isset($summary) && !empty($summary))
                    <div class="alert alert-info text-center mb-4">
                        <strong>الإجماليات:</strong><br>
                        الكمية المشتراة:
                        {{ $summary['total_quantity_purchased'] > 0.0 ? number_format($summary['total_quantity_purchased'], 2) : '___' }}
                        -
                        تكلفة المشتريات:
                        {{ $summary['total_cost_purchased'] > 0.0 ? number_format($summary['total_cost_purchased'], 2) : '___' }}
                        د.ل<br>
                        الكمية المنصرفة:
                        {{ $summary['total_quantity_dispatched'] > 0.0 ? number_format($summary['total_quantity_dispatched'], 2) : '___' }}
                        -
                        تكلفة المنصرف:
                        {{ $summary['total_cost_dispatched'] > 0.0 ? number_format($summary['total_cost_dispatched'], 2) : '___' }}
                        د.ل
                    </div>
                @endif

                @if (empty($selectedCategory) && isset($categorySummaries) && count($categorySummaries) > 0.0)
                    <div class="report-title">
                        📊 إجماليات الفئات
                        @if ($warehouse_name)
                            - مخزن: {{ $warehouse_name }}
                        @endif
                        @if ($unit_name && $unit_name !== 'جميع الوحدات')
                            - وحدة: {{ $unit_name }}
                        @endif
                    </div>

                    <div class="table-responsive mb-4">
                        <table id="categorySummaryTable"
                            class="table table-bordered table-hover table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">اسم الفئة</th>
                                    <th class="text-center">الكمية المشتراة</th>
                                    <th class="text-center">تكلفة المشتريات</th>
                                    <th class="text-center">الكمية المنصرفة</th>
                                    <th class="text-center">تكلفة المنصرف</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categorySummaries as $index => $category)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td class="text-start">{{ $category['category_name'] }}</td>
                                        <td>{{ $category['total_quantity_purchased'] > 0.0 ? number_format($category['total_quantity_purchased'], 2) : '___' }}
                                        </td>
                                        <td>{{ $category['total_cost_purchased'] > 0.0 ? number_format($category['total_cost_purchased'], 2) : '___' }}
                                        </td>
                                        <td>{{ $category['total_quantity_dispatched'] > 0.0 ? number_format($category['total_quantity_dispatched'], 2) : '___' }}
                                        </td>
                                        <td>{{ $category['total_cost_dispatched'] > 0.0 ? number_format($category['total_cost_dispatched'], 2) : '___' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif (isset($data) && !empty($data))
                    <div class="report-title">
                        📊 تقرير المشتريات والمنصرف
                        @if ($warehouse_name)
                            - مخزن: {{ $warehouse_name }}
                        @endif
                        @if ($category_name)
                            - فئة: {{ $category_name }}
                        @endif
                        @if ($unit_name && $unit_name !== 'جميع الوحدات')
                            - وحدة: {{ $unit_name }}
                        @endif
                    </div>

                    <div class="table-responsive mb-4">
                        <table id="reportTable"
                            class="table table-bordered table-hover table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">اسم الصنف</th>
                                    <th class="text-center">الباركود</th>
                                    <th class="text-center">الكمية المشتراة</th>
                                    <th class="text-center">تكلفة المشتريات</th>
                                    <th class="text-center">الكمية المنصرفة</th>
                                    <th class="text-center">تكلفة المنصرف</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td class="text-start">{{ $item['product_name'] }}</td>
                                        <td class="text-start">
                                            @if (is_array($item['barcodes']) && !empty($item['barcodes']))
                                                {{ implode(' - ', $item['barcodes']) }}
                                            @else
                                                {{ $item['barcodes'] ?? 'غير محدد' }}
                                            @endif
                                        </td>
                                        <td>{{ $item['quantity_purchased'] > 0.0 ? number_format($item['quantity_purchased'], 2) : '___' }}
                                        </td>
                                        <td>{{ $item['cost_purchased'] > 0.0 ? number_format($item['cost_purchased'], 2) : '___' }}
                                        </td>
                                        <td>{{ $item['quantity_dispatched'] > 0.0 ? number_format($item['quantity_dispatched'], 2) : '___' }}
                                        </td>
                                        <td>{{ $item['cost_dispatched'] > 0.0 ? number_format($item['cost_dispatched'], 2) : '___' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($selectedWarehouse && $startDate && $endDate)
                    <div class="alert alert-warning text-center mt-4">
                        لا توجد بيانات متاحة لهذا الفلتر!
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div id="print-section" style="display: none;">
        <div class="print-header">
            <img src="{{ asset('img/logoo.png') }}" alt="اللوجو">
            <h3 class="fw-bold text-dark">{{ config('app.company_name') }} </h3>
            <h5 class="fw-bold text-danger">{{ config('app.company_name_en') }} </h5>
            <p id="print-title"></p>
            <p>من: <span id="print-start-date"></span> - إلى: <span id="print-end-date"></span></p>
        </div>

        @if (isset($summary) && !empty($summary))
            <div style="text-align: center; font-weight: bold; margin-bottom: 15px; font-size: 10pt;">
                <strong>الاجماليــات خلال الفترة:</strong><br>
                الكمية المشتراة:
                {{ $summary['total_quantity_purchased'] > 0.0 ? number_format($summary['total_quantity_purchased'], 2) : '___' }}
                -
                تكلفة المشتريات:
                {{ $summary['total_cost_purchased'] > 0.0 ? number_format($summary['total_cost_purchased'], 2) : '___' }}
                د.ل<br>
                الكمية المنصرفة:
                {{ $summary['total_quantity_dispatched'] > 0.0 ? number_format($summary['total_quantity_dispatched'], 2) : '___' }}
                -
                تكلفة المنصرف:
                {{ $summary['total_cost_dispatched'] > 0.0 ? number_format($summary['total_cost_dispatched'], 2) : '___' }}
                د.ل
            </div>
        @endif

        <div id="print-table-container"></div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: "اختر",
                allowClear: true
            });


            $('#category_id').on('change', function() {
                let categoryId = $(this).val();
                let $productSelect = $('#product_id');
                $productSelect.empty().append('<option value="">جميع الأصناف</option>');

                if (categoryId) {
                    let form = $('#reportFilterForm');
                    form.submit();
                }
            });

            var allProjectUnits = @json(($allProjectUnits ?? collect())->values());

            function filterPurchaseDispatchUnits() {
                var warehouseId = String($('#warehouse_id').val() || '');
                var $unitSelect = $('#project_unit_id');
                var current = String($unitSelect.val() || '');
                $unitSelect.prop('disabled', false);
                $unitSelect.empty().append('<option value="">اختر وحدة المشروع</option>');
                if (!warehouseId) {
                    $unitSelect.trigger('change.select2');
                    return;
                }
                allProjectUnits.forEach(function(unit) {
                    if (warehouseId === 'all' || String(unit.warehouse_id) === warehouseId) {
                        var selected = String(unit.id) === current ? ' selected' : '';
                        $unitSelect.append(
                            '<option value="' + unit.id + '"' + selected + '>' + unit.unit_name + '</option>'
                        );
                    }
                });
                $unitSelect.trigger('change.select2');
            }

            $('#warehouse_id').on('change', filterPurchaseDispatchUnits);
            filterPurchaseDispatchUnits();
        });

        function printReport() {
            const printSection = document.getElementById('print-section');
            const printTableContainer = document.getElementById('print-table-container');
            const printTitle = document.getElementById('print-title');
            const printStartDate = document.getElementById('print-start-date');
            const printEndDate = document.getElementById('print-end-date');

            let tableId = null;
            let titleText = '';
            let tableData = [];

            const categoryTable = $('#categorySummaryTable').DataTable();
            const reportTable = $('#reportTable').DataTable();

            // تحديد الجدول المرئي
            if ($('#categorySummaryTable').is(':visible') && categoryTable.data().any()) {
                tableId = 'categorySummaryTable';
                titleText = 'تقرير إجماليات الفئات';
                tableData = categoryTable.data().toArray();
            } else if ($('#reportTable').is(':visible') && reportTable.data().any()) {
                tableId = 'reportTable';
                titleText = 'تقرير المشتريات والمنصرف';
                tableData = reportTable.data().toArray();
            }

            if (!tableId || tableData.length === 0) {
                alert('لا توجد بيانات لطباعتها!');
                return;
            }

            // إنشاء جدول جديد للطباعة
            const tableClone = document.createElement('table');
            tableClone.style.width = '100%';
            tableClone.style.borderCollapse = 'collapse';
            tableClone.style.fontSize = '9pt';
            tableClone.style.tableLayout = 'auto';

            // إنشاء رأس الجدول
            const thead = document.createElement('thead');
            const headerRow = document.createElement('tr');
            const headers = tableId === 'categorySummaryTable' ? ['#', 'اسم الفئة', 'الكمية المشتراة', 'تكلفة المشتريات',
                'الكمية المنصرفة', 'تكلفة المنصرف'
            ] : ['#', 'اسم الصنف', 'الكمية المشتراة', 'تكلفة المشتريات', 'الكمية المنصرفة', 'تكلفة المنصرف'];

            headers.forEach(headerText => {
                const th = document.createElement('th');
                th.textContent = headerText;
                th.style.border = '1px solid #2d3748';
                th.style.padding = '4px 6px';
                th.style.fontSize = '9pt';
                th.style.backgroundColor = '#198754';
                th.style.color = 'white';
                th.style.fontWeight = 'bold';
                th.style.textAlign = 'center';
                headerRow.appendChild(th);
            });
            thead.appendChild(headerRow);
            tableClone.appendChild(thead);

            // إنشاء جسم الجدول
            const tbody = document.createElement('tbody');
            tableData.forEach((rowData, index) => {
                const row = document.createElement('tr');
                rowData.forEach((cellData, cellIndex) => {
                    const td = document.createElement('td');
                    td.textContent = cellData === 0 || cellData === '0.00' ? '___' : cellData;
                    td.style.border = '1px solid #2d3748';
                    td.style.padding = '4px 6px';
                    td.style.fontSize = '9pt';
                    td.style.backgroundColor = index % 2 === 0 ? '#f0f8f5' : '#ffffff';
                    td.style.wordWrap = 'break-word';
                    td.style.wordBreak = 'break-word';
                    if (cellIndex === 1) { // اسم الفئة أو الصنف
                        td.style.textAlign = 'right';
                    } else {
                        td.style.textAlign = 'center';
                    }
                    row.appendChild(td);
                });
                tbody.appendChild(row);
            });
            tableClone.appendChild(tbody);

            // الحصول على التواريخ
            const startDate = document.querySelector('input[name="start_date"]').value;
            const endDate = document.querySelector('input[name="end_date"]').value;

            // تعيين العناوين
            // جلب القيم من الواجهة
            const selectedWarehouseText = $('#warehouse_id option:selected').text().trim();
            const selectedCategoryText = $('#category_id option:selected').text().trim();
            const selectedUnitText = $('#project_unit_id option:selected').text().trim();

            // بناء عنوان الطباعة — كل جزء في سطر جديد
            let fullTitle = titleText;

            if (selectedWarehouseText && selectedWarehouseText !== 'اختر المخزن') {
                fullTitle += `<br>• ${selectedWarehouseText}`;
            }

            if (selectedCategoryText && selectedCategoryText !== 'جميع الفئات' && selectedCategoryText !== 'اختر') {
                fullTitle += `<br>• فئة: ${selectedCategoryText}`;
            }

            if (selectedUnitText && selectedUnitText !== 'اختر وحدة المشروع' && selectedUnitText !== 'جميع الوحدات') {
                fullTitle += `<br>• وحدة: ${selectedUnitText}`;
            }

            // استخدم innerHTML لدعم <br>
            printTitle.innerHTML = fullTitle;
            printStartDate.textContent = startDate;
            printEndDate.textContent = endDate;

            // وضع الجدول في قسم الطباعة
            printTableContainer.innerHTML = '';
            printTableContainer.appendChild(tableClone);

            // إظهار قسم الطباعة
            printSection.style.display = 'block';

            // تأخير الطباعة قليلاً للتأكد من التحميل
            setTimeout(() => {
                window.print();

                // إخفاء قسم الطباعة بعد الطباعة
                setTimeout(() => {
                    printSection.style.display = 'none';
                }, 1000);
            }, 500);
        }
    </script>
@endsection
