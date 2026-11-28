@extends('layouts.app')

@section('title', 'حركات العهد')

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>حركات العهد</h4>
            <p>إرجاع، نقل عهدة، أو تلف. سند الإصدار يبقى كما هو.</p>
        </div>
        <div class="c-hero-actions">
            <a href="{{ route('custody_damages.report') }}" class="btn btn-ghost">تقرير التوالف</a>
            <a href="{{ route('custody_returns.create') }}" class="btn btn-light">حركة جديدة</a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="c-panel">
        <form method="GET" class="c-filter">
            <div>
                <label>من</label>
                <input type="date" name="from" class="form-control" value="{{ $from }}">
            </div>
            <div>
                <label>إلى</label>
                <input type="date" name="to" class="form-control" value="{{ $to }}">
            </div>
            <div>
                <label>النوع</label>
                <select name="type" class="form-select">
                    <option value="">كل الحركات</option>
                    <option value="return" @selected($type === 'return')>إرجاع</option>
                    <option value="transfer" @selected($type === 'transfer')>نقل عهدة</option>
                    <option value="damage" @selected($type === 'damage')>تلف</option>
                </select>
            </div>
            <button class="btn btn-primary">عرض</button>
        </form>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">الحركات من <span class="c-ltr">{{ $from }}</span> إلى <span class="c-ltr">{{ $to }}</span></div>
        <table id="custodyMovementsTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الرقم</th>
                    <th>النوع</th>
                    <th>التاريخ</th>
                    <th>من</th>
                    <th>إلى</th>
                    <th>المخزن</th>
                    <th>القيمة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($movements as $movement)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a class="c-link" href="{{ route('custody_returns.show', $movement) }}">{{ $movement->movement_number }}</a></td>
                        <td>@include('custodies._status', ['status' => $movement->type, 'label' => $movement->type_label])</td>
                        <td data-order="{{ $movement->movement_date->format('Ymd') }}"><span class="c-ltr">{{ $movement->movement_date->format('Y-m-d') }}</span></td>
                        <td>{{ $movement->holder->name }}</td>
                        <td>{{ $movement->toHolder->name ?? '—' }}</td>
                        <td>{{ $movement->warehouse->name }}</td>
                        <td data-order="{{ $movement->total_cost }}">{{ number_format($movement->total_cost, 3) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
