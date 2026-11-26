@extends('layouts.app')

@section('title', 'تقرير العملاء والموردين')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">تقرير العملاء والموردين</h4>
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
                    <button id="customers_btn" class="btn btn-primary me-2" data-report-type="customers">أكثر العملاء
                        مسحوبات</button>
                    @can('عرض التكلفة')
                        <button id="suppliers_btn" class="btn btn-secondary" data-report-type="suppliers">أكثر الموردين
                            مشتريات</button>
                    @endcan
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered text-center" id="data_table">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">الاسم</th>
                                <th class="text-center">عدد الفواتير</th>
                                <th class="text-center">إجمالي الكمية</th>
                                <th class="text-center">إجمالي المبلغ</th>
                            </tr>
                        </thead>
                        <tbody id="data_table_body">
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

            function fetchData(reportType) {
                let warehouseId = $('#warehouse_id').val();
                let startDate = $('#start_date').val();
                let endDate = $('#end_date').val();

                $.ajax({
                    url: "{{ route('fetch_customers_suppliers_data') }}",
                    method: 'POST',
                    data: {
                        warehouse_id: warehouseId,
                        start_date: startDate,
                        end_date: endDate,
                        report_type: reportType,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        let tbody = $('#data_table_body');
                        tbody.empty();

                        if (response.error) {
                            tbody.append(
                                `<tr><td colspan="5" class="text-center text-danger">${response.error}</td></tr>`
                            );
                        } else if (response.data.length > 0) {
                            $.each(response.data, function(index, item) {
                                tbody.append(`
                                    <tr>
                                        <td>${index + 1}</td>
                                        <td>${item.name}</td>
                                        <td>${item.invoice_count}</td>
                                        <td>${item.total_quantity}</td>
                                        <td>${parseFloat(item.total_amount).toFixed(2)}</td>
                                    </tr>
                                `);
                            });
                        } else {
                            tbody.append(
                                '<tr><td colspan="5" class="text-center">لا توجد بيانات للعرض</td></tr>'
                            );
                        }

                        // تحديث عنوان الجدول بناءً على نوع التقرير
                        let title = response.report_type === 'customers' ? 'أكثر العملاء مسحوبات' :
                            'أكثر الموردين مشتريات';
                        $('.card-header h4').text(`تقرير ${title}`);
                    },
                    error: function(xhr) {
                        let errorMsg = xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON
                            .error : 'حدث خطأ غير معروف أثناء جلب البيانات';
                        $('#data_table_body').html(
                            `<tr><td colspan="5" class="text-center text-danger">${errorMsg}</td></tr>`
                        );
                    }
                });
            }

            $('#customers_btn').on('click', function() {
                fetchData('customers');
                $(this).addClass('btn-primary').removeClass('btn-secondary');
                $('#suppliers_btn').addClass('btn-secondary').removeClass('btn-primary');
            });

            $('#suppliers_btn').on('click', function() {
                fetchData('suppliers');
                $(this).addClass('btn-primary').removeClass('btn-secondary');
                $('#customers_btn').addClass('btn-secondary').removeClass('btn-primary');
            });

            $('#warehouse_id, #start_date, #end_date').on('change', function() {
                let activeReportType = $('#customers_btn').hasClass('btn-primary') ? 'customers' :
                    'suppliers';
                fetchData(activeReportType);
            });

            // تحميل بيانات العملاء افتراضيًا
            fetchData('customers');
        });
    </script>
@endsection
