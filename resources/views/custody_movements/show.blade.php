@extends('layouts.app')

@section('title', $movement->movement_number)

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>{{ $movement->movement_number }}</h4>
            <p>{{ $movement->type_label }} — <span class="c-ltr">{{ $movement->movement_date->format('Y-m-d') }}</span></p>
        </div>
        <div class="c-hero-actions">
            <a href="{{ route('custody_returns.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div><div class="c-stat-label">من</div><div class="c-stat-value" style="font-size:1rem">{{ $movement->holder->name }}</div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user-check"></i></span>
            <div><div class="c-stat-label">إلى</div><div class="c-stat-value" style="font-size:1rem">{{ $movement->toHolder->name ?? '—' }}</div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-warehouse"></i></span>
            <div><div class="c-stat-label">المخزن</div><div class="c-stat-value" style="font-size:1rem">{{ $movement->warehouse->name }}</div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div><div class="c-stat-label">القيمة</div><div class="c-stat-value">{{ number_format($movement->total_cost, 3) }}</div></div>
        </div>
    </div>

    @if($movement->resultingCustody)
        <div class="c-panel"><div class="c-panel-body">فُتحت عهدة جديدة للمستلم: <a class="c-link" href="{{ route('custodies.show', $movement->resultingCustody) }}">{{ $movement->resultingCustody->custody_number }}</a></div></div>
    @endif

    <div class="c-panel">
        <div class="c-panel-head">الأصناف</div>
        <table id="movementItemsTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>العهدة</th>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>سعر الوحدة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($movement->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a class="c-link" href="{{ route('custodies.show', $item->custodyItem->custody) }}">{{ $item->custodyItem->custody->custody_number }}</a></td>
                        <td>{{ $item->product->name }}</td>
                        <td data-order="{{ $item->quantity }}">{{ number_format($item->quantity, 3) }}</td>
                        <td data-order="{{ $item->unit_cost }}">{{ number_format($item->unit_cost, 3) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
