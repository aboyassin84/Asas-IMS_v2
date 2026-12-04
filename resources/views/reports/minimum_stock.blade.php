@extends('layouts.app')

@section('title', 'إدارة الحد الأدنى للمخزون')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">إدارة الحد الأدنى للمخزون</h4>
            </div>
            <div class="card-body" id="container">
                <form action="{{ route('minimum_stock.update') }}" method="POST">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="warehouse_id" class="form-label">المخزن</label>
                            <select name="warehouse_id" id="warehouse_id" class="form-select select2" required>
                                <option value="">اختر المخزن</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered text-center" id="stock_table">
                            <thead class="table-success">
                                <tr>
                                    <th>الصنف</th>
                                    <th>الرصيد الحالي</th>
                                    <th>الحد الأدنى الحالي</th>
                                    <th>تحديث الحد الأدنى</th>
                                </tr>
                            </thead>
                            <tbody id="stock_table_body">
                                <!-- سيتم ملؤها عبر AJAX بناءً على اختيار المخزن -->
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-3">
                        <a href="{{ route('stock_alerts') }}" class="btn btn-secondary me-2">العودة</a>
                        @can('minimum_stock.update')
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                        @endcan
                    </div>

                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });

            $('#warehouse_id').change(function() {
                let warehouseId = $(this).val();
                if (warehouseId) {
                    $.ajax({
                        url: "{{ route('get_warehouse_stocks') }}",
                        type: "GET",
                        data: {
                            warehouse_id: warehouseId
                        },
                        success: function(data) {
                            let tbody = $('#stock_table_body');
                            tbody.empty();
                            $.each(data, function(index, stock) {
                                tbody.append(`
                                    <tr>
                                        <td>${stock.product.name}</td>
                                        <td>${stock.stock}</td>
                                        <td>${stock.minimum_stock}</td>
                                        <td>
                                            <input type="number" name="stocks[${stock.product_id}][minimum_stock]" 
                                                   class="form-control text-center" min="0" 
                                                   value="${stock.minimum_stock}">
                                        </td>
                                    </tr>
                                `);
                            });
                        },
                        error: function() {
                            alert('حدث خطأ أثناء جلب بيانات المخزون.');
                        }
                    });
                } else {
                    $('#stock_table_body').empty();
                }
            });
        });
    </script>
@endsection
