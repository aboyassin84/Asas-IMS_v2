@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">تقرير تنبيهات المخزون</h4>
            </div>
            <div class="card-body" id="container">
                <form id="filter_form" method="GET" action="{{ route('stock_alerts') }}">
                    <div class="row mb-3">
                        <div class="col-md-6">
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
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered text-center">
                        <thead class="table-success">
                            <tr>
                                <th>الصنف</th>
                                <th>المخزن</th>
                                <th>الرصيد الحالي</th>
                                <th>الحد الأدنى</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($alerts as $alert)
                                <tr class="{{ $alert->stock_status == 'out_of_stock' ? 'table-danger' : 'table-warning' }}">
                                    <td>{{ $alert->product->name }}</td>
                                    <td>{{ $alert->warehouse->name }}</td>
                                    <td>{{ $alert->stock }}</td>
                                    <td>{{ $alert->minimum_stock }}</td>
                                    <td>{{ $alert->stock_status == 'out_of_stock' ? 'نفد المخزون' : 'أقل من الحد الأدنى' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center">لا توجد تنبيهات حاليًا</td>
                                </tr>
                            @endforelse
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
            // تهيئة Select2 مع ضمان تحديد القيمة الممررة
            $('#warehouse_id').select2({
                width: '100%',
                placeholder: "اختر المخزن",
                allowClear: true
            });

            // تعيين القيمة المحددة يدويًا لـ Select2
            $('#warehouse_id').val('{{ $selectedWarehouse }}').trigger('change');

            // إرسال النموذج عند التغيير
            $('#warehouse_id').on('change', function() {
                $('#filter_form').submit();
            });
        });
    </script>
@endsection
