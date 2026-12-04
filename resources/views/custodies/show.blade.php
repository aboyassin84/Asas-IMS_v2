@extends('layouts.app')

@section('title', $custody->custody_number)

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>{{ $custody->custody_number }}</h4>
            <p>{{ $custody->origin_label }} — <span class="c-ltr">{{ $custody->custody_date->format('Y-m-d') }}</span></p>
        </div>
        <div class="c-hero-actions">
            <a href="{{ route('custodies.print', $custody) }}" class="btn btn-ghost">طباعة الإقرار</a>
            @if($custody->status !== 'closed')
                @can('custody_movements.create')
                    <a href="{{ route('custody_returns.create', ['holder_id' => $custody->custody_holder_id]) }}" class="btn btn-light">حركة على العهدة</a>
                @endcan
            @endif
            <a href="{{ route('custodies.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div>
                <div class="c-stat-label">الشخص</div>
                <div class="c-stat-value" style="font-size:1rem">{{ $custody->custodyHolder->name }}</div>
                <div class="c-muted">{{ $custody->custodyHolder->identifier }}</div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-warehouse"></i></span>
            <div>
                <div class="c-stat-label">المخزن / الوحدة</div>
                <div class="c-stat-value" style="font-size:1rem">{{ $custody->warehouse->name }}</div>
                <div class="c-muted">{{ $custody->projectUnit->unit_name }}</div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-tag"></i></span>
            <div>
                <div class="c-stat-label">الحالة</div>
                <div class="mt-1">@include('custodies._status', ['status' => $custody->status, 'label' => $custody->status_label])</div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div>
                <div class="c-stat-label">القيمة عند الخروج</div>
                <div class="c-stat-value">{{ number_format($custody->total_cost, 3) }}</div>
            </div>
        </div>
    </div>

    @if($custody->notes)
        <div class="c-panel"><div class="c-panel-body">{{ $custody->notes }}</div></div>
    @endif

    <div class="c-panel">
        <div class="c-panel-head">الأسطر</div>
        <table id="custodyLinesTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>مرتجع</th>
                    <th>تالف</th>
                    <th>منقول</th>
                    <th>المتبقي</th>
                    <th>سعر الوحدة</th>
                    <th>موعد الرجوع</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($custody->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->product->name }}</td>
                        <td data-order="{{ $item->quantity }}">{{ number_format($item->quantity, 3) }}</td>
                        <td data-order="{{ $item->returned_qty }}">{{ number_format($item->returned_qty, 3) }}</td>
                        <td data-order="{{ $item->damaged_qty }}">{{ number_format($item->damaged_qty, 3) }}</td>
                        <td data-order="{{ $item->transferred_qty }}">{{ number_format($item->transferred_qty, 3) }}</td>
                        <td data-order="{{ $item->remaining }}">{{ number_format($item->remaining, 3) }}</td>
                        <td data-order="{{ $item->unit_cost }}">{{ number_format($item->unit_cost, 3) }}</td>
                        <td data-order="{{ $item->expected_return_date->format('Ymd') }}"><span class="c-ltr">{{ $item->expected_return_date->format('Y-m-d') }}</span></td>
                        <td>@include('custodies._status', ['status' => $item->line_status, 'label' => $item->line_status_label])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">الحركات اللاحقة</div>
        <table id="custodyLaterMovesTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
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
                @foreach($custody->movements as $movement)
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
</div>
@endsection
