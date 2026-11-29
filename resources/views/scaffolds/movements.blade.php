@extends('layouts.app')
@section('title', 'حركات ' . $scaffold->name)

@section('content')
@include('scaffolds._theme')
<div class="sc-shell">
    <div class="sc-hero">
        <div>
            <h4>سجل حركات: {{ $scaffold->name }}</h4>
            <p>الكود {{ $scaffold->code }} — {{ $scaffold->isScaffold() ? 'سقالة' : 'جاكة / أخرى' }}</p>
        </div>
        <div class="sc-hero-actions">
            <button class="btn btn-light" onclick="window.print()">طباعة</button>
            <a href="{{ route('scaffolds.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')
    <div class="sc-panel no-print">
        <form method="GET" class="sc-filter">
            <div><label class="form-label">من</label><input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}"></div>
            <div><label class="form-label">إلى</label><input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}"></div>
            <div><label class="form-label">المخزن</label>
                <select name="warehouse_id" class="form-select">
                    <option value="">الكل</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn sc-btn-navy">عرض</button>
        </form>
    </div>
    <div class="sc-panel">
        <div class="sc-panel-head">الحركات</div>
        <table class="table table-bordered table-hover align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>التاريخ</th>
                    <th>النوع</th>
                    <th>من مخزن</th>
                    <th>إلى مخزن</th>
                    <th>الكمية</th>
                    <th>قبل</th>
                    <th>بعد</th>
                    <th>المستلم / المسلّم</th>
                    <th>السبب</th>
                    <th>بواسطة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($movements as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->movement_date?->format('Y-m-d') }}</td>
                        <td>{{ $row->type_label }}</td>
                        <td>{{ $row->fromWarehouse->name ?? '—' }}</td>
                        <td>{{ $row->toWarehouse->name ?? '—' }}</td>
                        <td>{{ number_format($row->quantity) }}</td>
                        <td>{{ number_format($row->balance_before) }}</td>
                        <td>{{ number_format($row->balance_after) }}</td>
                        <td>{{ $row->receiver_name ?: '—' }}</td>
                        <td>{{ $row->reason ?: '—' }}</td>
                        <td>{{ $row->createdBy->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
