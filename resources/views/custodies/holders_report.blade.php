@extends('layouts.app')

@section('title', 'تقرير حاملي العهد')

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>تقرير حاملي العهد</h4>
            <p>رصيد كل شخص: الأسطر المفتوحة، الكمية المتبقية، والمتأخر.</p>
        </div>
        <div class="c-hero-actions">
            <a href="{{ route('custodies.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')
    <div class="c-panel">
        <table id="holdersReportTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الشخص</th>
                    <th>الرقم</th>
                    <th>النوع</th>
                    <th>أسطر مفتوحة</th>
                    <th>كمية متبقية</th>
                    <th>متأخر</th>
                    <th>القيمة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a class="c-link" href="{{ route('custodies.statement_page', ['holder_id' => $row['holder']->id]) }}">{{ $row['holder']->name }}</a></td>
                        <td>{{ $row['holder']->identifier }}</td>
                        <td>{{ $row['holder']->type_label }}</td>
                        <td data-order="{{ $row['lines'] }}">{{ $row['lines'] }}</td>
                        <td data-order="{{ $row['quantity'] }}">{{ number_format($row['quantity'], 3) }}</td>
                        <td data-order="{{ $row['overdue'] }}" class="{{ $row['overdue'] ? 'text-danger fw-bold' : '' }}">{{ $row['overdue'] }}</td>
                        <td data-order="{{ $row['value'] }}">{{ number_format($row['value'], 3) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
