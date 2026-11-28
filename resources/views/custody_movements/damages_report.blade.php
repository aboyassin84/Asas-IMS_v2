@extends('layouts.app')

@section('title', 'تقرير توالف العهد')

@section('content')
@include('custodies._theme')
<style>
    @media print {
        .no-print, .c-filter, .c-hero-actions, .dataTables_length, .dataTables_filter,
        .dataTables_info, .dataTables_paginate, .dt-buttons, .sidebar, nav, footer {
            display: none !important;
        }
        .custody-shell { padding: 0; }
        .c-hero { box-shadow: none; }
    }
</style>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>تقرير توالف العهد</h4>
            <p>تلف أو فقد مسجّل على العهد: التاريخ، حامل العهدة، ومن قام بتسجيل التالف.</p>
        </div>
        <div class="c-hero-actions no-print">
            <button type="button" class="btn btn-light" onclick="window.print()">طباعة</button>
            <a href="{{ route('custody_returns.index', ['type' => 'damage']) }}" class="btn btn-ghost">حركات التلف</a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="c-panel no-print">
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
                <label>حامل العهدة</label>
                <select name="holder_id" class="form-select">
                    <option value="">الكل</option>
                    @foreach($holders as $holder)
                        <option value="{{ $holder->id }}" @selected((int) $holderId === (int) $holder->id)>
                            {{ $holder->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>المخزن</label>
                <select name="warehouse_id" class="form-select">
                    <option value="">كل المخازن</option>
                    @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((int) $warehouseId === (int) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary">عرض</button>
            <a href="{{ route('custody_damages.report') }}" class="btn btn-outline-primary">إعادة</a>
        </form>
    </div>

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-file-alt"></i></span>
            <div>
                <div class="c-stat-label">سندات التلف</div>
                <div class="c-stat-value">{{ $stats['movements'] }}</div>
            </div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div>
                <div class="c-stat-label">حاملي العهد</div>
                <div class="c-stat-value">{{ $stats['holders'] }}</div>
            </div>
        </div>
        <div class="c-stat warn">
            <span class="c-stat-ico"><i class="fas fa-boxes"></i></span>
            <div>
                <div class="c-stat-label">إجمالي الكمية</div>
                <div class="c-stat-value">{{ number_format($stats['quantity'], 3) }}</div>
            </div>
        </div>
        <div class="c-stat warn">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div>
                <div class="c-stat-label">إجمالي القيمة</div>
                <div class="c-stat-value">{{ number_format($stats['value'], 3) }}</div>
            </div>
        </div>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">
            توالف العهد من <span class="c-ltr">{{ $from }}</span> إلى <span class="c-ltr">{{ $to }}</span>
        </div>
        <table id="custodyDamagesTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>سند التلف</th>
                    <th>التاريخ</th>
                    <th>حامل العهدة</th>
                    <th>من سجّل التالف</th>
                    <th>رقم العهدة</th>
                    <th>المخزن</th>
                    <th>الوحدة</th>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>سعر الوحدة</th>
                    <th>القيمة</th>
                    <th>ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @php
                        $movement = $row->movement;
                        $lineValue = $row->quantity * $row->unit_cost;
                        $custodyNumber = $row->custodyItem->custody->custody_number
                            ?? $movement->custody->custody_number
                            ?? '—';
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            @if($movement)
                                <a class="c-link" href="{{ route('custody_returns.show', $movement) }}">{{ $movement->movement_number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-order="{{ optional($movement?->movement_date)->format('Ymd') }}">
                            <span class="c-ltr">{{ optional($movement?->movement_date)->format('Y-m-d') ?? '—' }}</span>
                        </td>
                        <td>
                            <div class="c-person">{{ $movement->holder->name ?? '—' }}</div>
                            @if($movement?->holder?->identifier)
                                <div class="c-muted">{{ $movement->holder->identifier }} — {{ $movement->holder->type_label }}</div>
                            @endif
                        </td>
                        <td>{{ $movement->creator->name ?? '—' }}</td>
                        <td>
                            @if($row->custodyItem?->custody)
                                <a class="c-link" href="{{ route('custodies.show', $row->custodyItem->custody) }}">{{ $custodyNumber }}</a>
                            @else
                                {{ $custodyNumber }}
                            @endif
                        </td>
                        <td>{{ $movement->warehouse->name ?? '—' }}</td>
                        <td>{{ $row->projectUnit->unit_name ?? '—' }}</td>
                        <td>{{ $row->product->name ?? '—' }}</td>
                        <td data-order="{{ $row->quantity }}">{{ number_format($row->quantity, 3) }}</td>
                        <td data-order="{{ $row->unit_cost }}">{{ number_format($row->unit_cost, 3) }}</td>
                        <td data-order="{{ $lineValue }}">{{ number_format($lineValue, 3) }}</td>
                        <td>{{ $movement->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
