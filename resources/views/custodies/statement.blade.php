@extends('layouts.app')

@section('title', 'كشف حساب العهد')

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>كشف حساب العهد</h4>
            <p>عهد الشخص وما تبقى منها، والحركات التي تمت عليها.</p>
        </div>
    </div>
    @include('partials.alerts')

    <div class="c-panel">
        <form method="GET" class="c-filter">
            <div>
                <label>الشخص</label>
                <select name="holder_id" class="form-select" required>
                    <option value="">اختر</option>
                    @foreach($holders as $person)
                        <option value="{{ $person->id }}" @selected(optional($holder)->id === $person->id)>{{ $person->name }} — {{ $person->identifier }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary">عرض الكشف</button>
        </form>
    </div>

    @if($holder)
        <div class="c-panel">
            <div class="c-panel-head">{{ $holder->name }} — {{ $holder->type_label }}</div>
            <table id="statementItemsTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>العهدة</th>
                        <th>الصنف</th>
                        <th>صدر</th>
                        <th>المتبقي</th>
                        <th>القيمة المتبقية</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><a class="c-link" href="{{ route('custodies.show', $item->custody) }}">{{ $item->custody->custody_number }}</a></td>
                            <td>{{ $item->product->name }}</td>
                            <td data-order="{{ $item->quantity }}">{{ number_format($item->quantity, 3) }}</td>
                            <td data-order="{{ $item->remaining }}">{{ number_format($item->remaining, 3) }}</td>
                            <td data-order="{{ $item->remaining * $item->unit_cost }}">{{ number_format($item->remaining * $item->unit_cost, 3) }}</td>
                            <td>@include('custodies._status', ['status' => $item->line_status, 'label' => $item->line_status_label])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="c-panel">
            <div class="c-panel-head">الحركات</div>
            <table id="statementMovesTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>الرقم</th>
                        <th>النوع</th>
                        <th>التاريخ</th>
                        <th>إلى</th>
                        <th>القيمة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($movements as $movement)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><a class="c-link" href="{{ route('custody_returns.show', $movement) }}">{{ $movement->movement_number }}</a></td>
                            <td>{{ $movement->type_label }}</td>
                            <td data-order="{{ $movement->movement_date->format('Ymd') }}"><span class="c-ltr">{{ $movement->movement_date->format('Y-m-d') }}</span></td>
                            <td>{{ $movement->toHolder->name ?? '—' }}</td>
                            <td data-order="{{ $movement->total_cost }}">{{ number_format($movement->total_cost, 3) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
