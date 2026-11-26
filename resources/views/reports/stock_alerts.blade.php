@extends('layouts.app')

@section('title', 'تقرير تنبيهات المخزون')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">تقرير تنبيهات المخزون</h4>
            </div>
            <div class="card-body" id="container">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="warehouse_id" class="form-label">المخزن</label>
                        <select name="warehouse_id" id="warehouse_id" class="form-select select2">
                            <option value="" {{ $selectedWarehouse === '' ? 'selected' : '' }}>كل المخازن</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}"
                                    {{ $selectedWarehouse == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="{{ route('stock_alerts') }}?alert_type=per_warehouse&warehouse_id={{ $selectedWarehouse }}"
                            class="btn {{ $alertType === 'per_warehouse' ? 'btn-primary' : 'btn-secondary' }} me-2">
                            تنبيهات لكل مخزن
                        </a>
                        <a href="{{ route('stock_alerts') }}?alert_type=total_stock&warehouse_id={{ $selectedWarehouse }}"
                            class="btn {{ $alertType === 'total_stock' ? 'btn-primary' : 'btn-secondary' }}">
                            تنبيهات الإجمالي
                        </a>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12 text-end">
                        @if ($alertType === 'per_warehouse')
                            <a href="{{ route('minimum_stock') }}" class="btn btn-primary me-2">تعديل الحد الأدنى
                                للمخزون</a>
                        @else
                            <a href="{{ route('total_minimum_stock') }}" class="btn btn-primary">تعديل الحد الأدنى
                                الإجمالي</a>
                        @endif
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="stockAlertsTable" class="table table-bordered text-center">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">الصنف</th>
                                @if ($alertType === 'per_warehouse')
                                    <th class="text-center">المخزن</th>
                                    <th class="text-center">رصيد المخزن</th>
                                    <th class="text-center">الحد الأدنى للمخزن</th>
                                    <th class="text-center">الحالة</th>
                                @else
                                    <th class="text-center">إجمالي الرصيد</th>
                                    <th class="text-center">الحد الأدنى الإجمالي</th>
                                    <th class="text-center">الحالة</th>
                                    <th class="text-center">التفاصيل</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @if ($alertType === 'per_warehouse')
                                @foreach ($alerts as $index => $alert)
                                    <tr class="{{ $alert->stock == 0 ? 'table-danger' : 'table-warning' }}">
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $alert->product->name ?? 'غير معروف' }}</td>
                                        <td>{{ $alert->warehouse->name ?? 'غير معروف' }}</td>
                                        <td>{{ $alert->stock ?? 0 }}</td>
                                        <td>{{ $alert->minimum_stock ?? 0 }}</td>
                                        <td>
                                            @if ($alert->stock == 0)
                                                <span class="badge bg-danger">نفد المخزون</span>
                                            @else
                                                <span class="badge bg-warning">أقل من الحد الأدنى</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                @foreach ($alerts as $productId => $alert)
                                    <tr
                                        class="{{ $alert['total_stock'] <= $alert['total_minimum_stock'] ? 'table-warning' : '' }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $alert['stocks'][0]->product->name ?? 'غير معروف' }}</td>
                                        <td>{{ $alert['total_stock'] }}</td>
                                        <td>{{ $alert['total_minimum_stock'] }}</td>
                                        <td>
                                            @if ($alert['total_stock'] == 0)
                                                <span class="badge bg-danger">نفد المخزون</span>
                                            @elseif ($alert['total_stock'] <= $alert['total_minimum_stock'])
                                                <span class="badge bg-warning">إجمالي أقل من الحد الأدنى</span>
                                            @else
                                                <span class="badge bg-warning">مخزن أقل من الحد الأدنى</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $stockData = $alert['stocks']->map(function ($stock) {
                                                    return [
                                                        'warehouse_name' => $stock->warehouse->name ?? 'غير معروف',
                                                        'stock' => $stock->stock ?? 0,
                                                        'minimum_stock' => $stock->minimum_stock ?? 0,
                                                    ];
                                                });
                                            @endphp

                                            <button type="button" class="btn btn-sm btn-info view-warehouse-details"
                                                data-bs-toggle="modal" data-bs-target="#warehouseModal"
                                                data-stocks="{{ $stockData->toJson() }}">
                                                عرض المخازن
                                            </button>


                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if ($alertType === 'total_stock')
        <!-- Modal for Warehouse Details -->
        <div class="modal fade" id="warehouseModal" tabindex="-1" aria-labelledby="warehouseModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="warehouseModalLabel">تفاصيل المخازن</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="error-message" class="alert alert-danger d-none"></div>
                        <div class="table-responsive">
                            <table class="table table-bordered text-center" id="warehouseDetailsTable">
                                <thead class="table-success">
                                    <tr>
                                        <th class="text-center">المخزن</th>
                                        <th class="text-center">رصيد المخزن</th>
                                        <th class="text-center">الحد الأدنى للمخزن</th>
                                        <th class="text-center">الحالة</th>
                                    </tr>
                                </thead>
                                <tbody id="warehouseDetailsBody"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- CSS and JS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                width: '100%',
                placeholder: 'اختر المخزن',
                allowClear: true
            });

            // Set selected warehouse
            $('#warehouse_id').val('{{ $selectedWarehouse }}').trigger('change');

            // Initialize DataTable
            let table = $('#stockAlertsTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Arabic.json"
                },
                "pageLength": 10,
                "order": [
                    [0, 'asc']
                ],
                "columnDefs": [{
                    "orderable": false,
                    "targets": [0
                        @if ($alertType === 'per_warehouse')
                            , 5
                        @else
                            , 4, 5
                        @endif
                    ]
                }],
                "dom": '<"top-bar d-flex justify-content-between align-items-center mb-3"lfB>rt<"bottom-bar d-flex justify-content-between align-items-center mt-3"ip>',
                "buttons": [{
                        extend: 'excelHtml5',
                        text: 'تصدير Excel',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'print',
                        text: 'طباعة',
                        exportOptions: {
                            columns: ':visible'
                        },
                        customize: function(win) {
                            // اتجاه الصفحة للعربية
                            $(win.document.body).css('direction', 'rtl');

                            // هوامش الطباعة
                            $(win.document.body).css('padding', '20mm 25mm');

                            // تنسيق الجدول
                            $(win.document.body).find('table')
                                .addClass('display')
                                .css('width', '100%')
                                .css('font-size', '14px')
                                .css('border-collapse', 'collapse');

                            // تنسيق الخلايا
                            $(win.document.body).find('table th, table td')
                                .css('padding', '8px')
                                .css('border', '1px solid #ccc');
                        }
                    }
                ]
            });

            // Reload page on warehouse change
            $('#warehouse_id').on('change', function() {
                let warehouseId = $(this).val();
                let alertType = '{{ $alertType }}';
                window.location.href = "{{ route('stock_alerts') }}?alert_type=" + alertType +
                    "&warehouse_id=" + warehouseId;
            });

            @if ($alertType === 'total_stock')
                // Populate modal with warehouse details
                $('.view-warehouse-details').on('click', function() {
                    let stocks = $(this).data('stocks') || [];
                    let errorMessage = $('#error-message');
                    let tbody = $('#warehouseDetailsBody');

                    // Reset modal
                    errorMessage.addClass('d-none');
                    tbody.empty();

                    if (stocks.length > 0) {
                        stocks.forEach(function(stock) {
                            let status = stock.stock == 0 ?
                                '<span class="badge bg-danger">نفد المخزون</span>' :
                                stock.stock <= stock.minimum_stock ?
                                '<span class="badge bg-warning">أقل من الحد الأدنى</span>' :
                                '<span class="badge bg-success">طبيعي</span>';
                            tbody.append(`
                            <tr>
                                <td>${stock.warehouse_name || 'غير معروف'}</td>
                                <td>${stock.stock || 0}</td>
                                <td>${stock.minimum_stock || 0}</td>
                                <td>${status}</td>
                            </tr>
                        `);
                        });
                    } else {
                        errorMessage.text('لا توجد بيانات مخازن لهذا الصنف.').removeClass('d-none');
                    }
                });
            @endif
        });
    </script>
@endsection
