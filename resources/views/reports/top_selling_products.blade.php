@extends('layouts.app')

@section('title', 'تقرير المبيعات')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">تقرير المبيعات</h4>
            </div>
            <div class="card-body" id="container">
                <form id="filter_form">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="warehouse_id" class="form-label">المخزن</label>
                            <select name="warehouse_id" id="warehouse_id" class="form-select select2">
                                <option value="" {{ $selectedWarehouse === '' ? 'selected' : '' }}>جميع المخازن
                                </option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}"
                                        {{ $selectedWarehouse == $warehouse->id ? 'selected' : '' }}>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="start_date" class="form-label">من تاريخ</label>
                            <input type="date" name="start_date" id="start_date" class="form-control"
                                value="{{ $startDate }}">
                        </div>
                        <div class="col-md-4">
                            <label for="end_date" class="form-label">إلى تاريخ</label>
                            <input type="date" name="end_date" id="end_date" class="form-control"
                                value="{{ $endDate }}">
                        </div>
                    </div>
                </form>

                <div class="mb-3 text-center">
                    <button id="top_selling_btn" class="btn btn-primary me-2" data-report-type="top_selling">الأصناف الأكثر
                        مبيعًا</button>
                    <button id="stagnant_btn" class="btn btn-secondary" data-report-type="stagnant">الأصناف الراكدة</button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered text-center" id="products_table">
                        <thead class="table-success">
                            <tr>
                                <th>#</th>
                                <th>اسم الصنف</th>
                                <th class="warehouse-column">المخزن</th>
                                <th>الكمية المباعة</th>
                                <th>إجمالي المبيعات</th>
                            </tr>
                        </thead>
                        <tbody id="products_table_body">
                            <tr>
                                <td colspan="5" class="text-center">جارٍ تحميل البيانات...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: "اختر المخزن",
                allowClear: true
            });

            let activeReportType = 'top_selling';

            function fetchProducts() {
                let warehouseId = $('#warehouse_id').val();
                let startDate = $('#start_date').val();
                let endDate = $('#end_date').val();

                $.ajax({
                    url: "{{ route('fetch_product_sales_data') }}",
                    method: 'POST',
                    data: {
                        warehouse_id: warehouseId,
                        start_date: startDate,
                        end_date: endDate,
                        report_type: activeReportType,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        let tbody = $('#products_table_body');
                        tbody.empty();

                        // إخفاء أو إظهار عمود المخزن بناءً على is_all_warehouses
                        if (response.is_all_warehouses) {
                            $('.warehouse-column').hide();
                        } else {
                            $('.warehouse-column').show();
                        }

                        if (response.error) {
                            tbody.append(
                                `<tr><td colspan="5" class="text-center text-danger">${response.error}</td></tr>`
                            );
                        } else if (response.products.length > 0) {
                            $.each(response.products, function(index, product) {
                                let row = `
                                    <tr>
                                        <td>${index + 1}</td>
                                        <td>${product.product_name}</td>
                                `;
                                if (!response.is_all_warehouses) {
                                    row += `<td>${product.warehouse_name}</td>`;
                                }
                                row += `
                                        <td>${product.total_quantity}</td>
                                        <td>${parseFloat(product.total_sales).toFixed(2)}</td>
                                    </tr>
                                `;
                                tbody.append(row);
                            });
                        } else {
                            tbody.append(
                                '<tr><td colspan="5" class="text-center">لا توجد بيانات للعرض</td></tr>'
                            );
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON
                            .error : 'حدث خطأ غير معروف أثناء جلب البيانات';
                        $('#products_table_body').html(
                            `<tr><td colspan="5" class="text-center text-danger">${errorMsg}</td></tr>`
                        );
                    }
                });
            }

            $('#top_selling_btn').on('click', function() {
                activeReportType = 'top_selling';
                fetchProducts();
                $(this).addClass('btn-primary').removeClass('btn-secondary');
                $('#stagnant_btn').addClass('btn-secondary').removeClass('btn-primary');
            });

            $('#stagnant_btn').on('click', function() {
                activeReportType = 'stagnant';
                fetchProducts();
                $(this).addClass('btn-primary').removeClass('btn-secondary');
                $('#top_selling_btn').addClass('btn-secondary').removeClass('btn-primary');
            });

            $('#warehouse_id, #start_date, #end_date').on('change', function() {
                fetchProducts();
            });

            fetchProducts();
        });
    </script>
@endsection
