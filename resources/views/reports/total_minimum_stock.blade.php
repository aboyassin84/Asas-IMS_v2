@extends('layouts.app')

@section('title', 'إدارة الحد الأدنى الإجمالي للمنتجات')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">إدارة الحد الأدنى الإجمالي للمنتجات</h4>
            </div>
            <div class="card-body" id="container">
                <form action="{{ route('total_minimum_stock.update') }}" method="POST">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-bordered text-center DataTable" id="stock_table">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">الصنف</th>
                                    <th class="text-center">إجمالي الرصيد الحالي</th>
                                    <th class="text-center">الحد الأدنى الإجمالي الحالي</th>
                                    <th class="text-center">تحديث الحد الأدنى الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    <tr>
                                        <td>{{ $product->name }}</td>
                                        <td>{{ $product->total_stock }}</td>
                                        <td>{{ $product->total_minimum_stock ?? 0 }}</td>
                                        <td>
                                            <input type="number" name="products[{{ $product->id }}][total_minimum_stock]"
                                                class="form-control text-center" min="0"
                                                value="{{ $product->total_minimum_stock ?? 0 }}">
                                        </td>
                                    </tr>
                                @endforeach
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
@endsection
