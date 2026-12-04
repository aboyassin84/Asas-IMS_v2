@extends('layouts.app')

@section('title', 'سجل العهد')

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>سجل العهد</h4>
            <p>كل شخص، وما تبقى عليه، وما تأخر عن موعد الرجوع</p>
        </div>
        <div class="c-hero-actions">
            @can('custodies.create')
                <a href="{{ route('custodies.create') }}" class="btn btn-light">إصدار عهدة</a>
            @endcan
            @can('custody_movements.create')
                <a href="{{ route('custody_returns.create') }}" class="btn btn-ghost">حركة جديدة</a>
            @endcan
        </div>
    </div>

    @include('partials.alerts')

    <div class="c-stats">
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-user"></i></span>
            <div><div class="c-stat-label">الأشخاص</div><div class="c-stat-value">{{ $stats['holders'] }}</div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-box-open"></i></span>
            <div><div class="c-stat-label">أسطر مفتوحة</div><div class="c-stat-value">{{ $stats['open_lines'] }}</div></div>
        </div>
        <div class="c-stat warn">
            <span class="c-stat-ico"><i class="fas fa-clock"></i></span>
            <div><div class="c-stat-label">متأخرة</div><div class="c-stat-value">{{ $stats['overdue'] }}</div></div>
        </div>
        <div class="c-stat">
            <span class="c-stat-ico"><i class="fas fa-coins"></i></span>
            <div><div class="c-stat-label">قيمة المتبقي</div><div class="c-stat-value">{{ number_format($stats['value'], 3) }}</div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="c-panel">
                <div class="c-panel-head">تسجيل شخص</div>
                <div class="c-panel-body">
                    @can('custodies.create')
                        <form method="POST" action="{{ route('custodies.store_custody_holder') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">الاسم</label>
                                <input name="name" class="form-control" required value="{{ old('name') }}">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">النوع</label>
                                <select name="type" class="form-select" required>
                                    <option value="employee">موظف</option>
                                    <option value="contractor">مقاول</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">الرقم</label>
                                <input name="identifier" class="form-control" required placeholder="EMP-1001">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">الهاتف</label>
                                <input name="phone" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">ملاحظة</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                            <button class="btn btn-dark w-100">حفظ الشخص</button>
                        </form>
                    @else
                        <div class="text-muted">تسجيل الأشخاص متاح لمن لديه صلاحية إصدار العهد.</div>
                    @endcan
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="c-panel">
                <div class="c-panel-head">الأشخاص</div>
                <table id="custodyPeopleTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الشخص</th>
                            <th>النوع</th>
                            <th>أسطر</th>
                            <th>متأخر</th>
                            <th>القيمة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($people as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <div class="c-person">{{ $row['holder']->name }}</div>
                                    <div class="c-muted">{{ $row['holder']->identifier }}</div>
                                </td>
                                <td>{{ $row['holder']->type_label }}</td>
                                <td data-order="{{ $row['lines'] }}">{{ $row['lines'] }}</td>
                                <td data-order="{{ $row['overdue'] }}" class="{{ $row['overdue'] ? 'text-danger fw-bold' : '' }}">{{ $row['overdue'] }}</td>
                                <td data-order="{{ $row['value'] }}">{{ number_format($row['value'], 3) }}</td>
                                <td><a class="c-link" href="{{ route('custodies.statement_page', ['holder_id' => $row['holder']->id]) }}">الكشف</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="c-panel">
        <div class="c-panel-head">العهد المفتوحة</div>
        <table id="openCustodyTable" class="table table-bordered table-hover table-striped align-middle mb-0 DataTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>العهدة</th>
                    <th>الشخص</th>
                    <th>الصنف</th>
                    <th>الوحدة</th>
                    <th>المتبقي</th>
                    <th>موعد الرجوع</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($openItems as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a class="c-link" href="{{ route('custodies.show', $item->custody) }}">{{ $item->custody->custody_number }}</a></td>
                        <td>{{ $item->custody->custodyHolder->name }}</td>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ $item->projectUnit->unit_name }}</td>
                        <td data-order="{{ $item->remaining }}">{{ number_format($item->remaining, 3) }}</td>
                        <td data-order="{{ $item->expected_return_date->format('Ymd') }}"><span class="c-ltr">{{ $item->expected_return_date->format('Y-m-d') }}</span></td>
                        <td>@include('custodies._status', ['status' => $item->line_status, 'label' => $item->line_status_label])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
