@extends('layouts.app')

@section('title', 'تقرير التلفيات')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0">📊 تقرير التلفيات</h4>
        </div>
        <div class="card-body" id="container">
            <form method="GET" action="{{ route('damaged_items.report') }}">
                <div class="row">
                    <div class="col-md-4">
                        <label><b>المخزن:</b></label>
                        <select name="warehouse_id" class="form-control select2">
                            <option value="">اختر المخزن</option>
                            @foreach ($userWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ $selected_warehouse_id == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label><b>من تاريخ:</b></label>
                        <input type="date" name="start_date" class="form-control" value="{{ $start_date }}">
                    </div>
                    <div class="col-md-3">
                        <label><b>إلى تاريخ:</b></label>
                        <input type="date" name="end_date" class="form-control" value="{{ $end_date }}">
                    </div>
                    <div class="col-md-2">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">🔍 بحث</button>
                    </div>
                </div>
            </form>

            @if ($report)
            <div class="mt-4">
                <h5>تقرير التلفيات للمخزن: {{ $report['warehouse_name'] }}</h5>
                <p>عدد السجلات: {{ $report['items_count'] }}</p>
                <p>الكمية الإجمالية: {{ $report['total_quantity'] }}</p>
                <p>القيمة الإجمالية: {{ number_format($report['total_value'], 2) }} دينار</p>

                <table class="table table-bordered table-striped">
                    <thead class="table-success">
                        <tr>
                            <th>اسم المنتج</th>
                            <th>الكمية</th>
                            <th>القيمة (دينار)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['items'] as $item)
                        <tr>
                            <td>{{ $item['product_name'] }}</td>
                            <td>{{ $item['quantity'] }}</td>
                            <td>{{ number_format($item['total_cost'], 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection