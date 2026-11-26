@extends('layouts.app')

@section('title', 'إقرار ' . $custody->custody_number)

@section('content')
<div class="container pb-4">
    <div class="d-print-none d-flex justify-content-between mb-3">
        <a href="{{ route('custodies.show', $custody) }}" class="btn btn-outline-secondary">رجوع</a>
        <button class="btn btn-dark" onclick="window.print()">طباعة</button>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="text-center mb-4">
                <h4 class="mb-1">إقرار استلام عهدة</h4>
                <div>{{ $custody->custody_number }} — {{ $custody->custody_date->format('Y-m-d') }}</div>
            </div>
            <p>
                أقر أنا <strong>{{ $custody->custodyHolder->name }}</strong>
                ({{ $custody->custodyHolder->type_label }} — {{ $custody->custodyHolder->identifier }})
                باستلام الأصناف التالية من {{ $custody->warehouse->name }} / {{ $custody->projectUnit->unit_name }}
                على أن أُعيدها في المواعيد المبينة، وأتحمل ما يتلف أو يُفقد منها.
            </p>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>الصنف</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                        <th>موعد الرجوع</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($custody->items as $item)
                        <tr>
                            <td>{{ $item->product->name }}</td>
                            <td>{{ number_format($item->quantity, 3) }}</td>
                            <td>{{ number_format($item->unit_cost, 3) }}</td>
                            <td>{{ number_format($item->quantity * $item->unit_cost, 3) }}</td>
                            <td>{{ $item->expected_return_date->format('Y-m-d') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="row mt-5 text-center">
                <div class="col-6">توقيع المستلم<br><br>____________________</div>
                <div class="col-6">أمين المخزن<br><br>____________________</div>
            </div>
        </div>
    </div>
</div>
@endsection
