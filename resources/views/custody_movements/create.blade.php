@extends('layouts.app')

@section('title', 'حركة عهدة')

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>حركة على العهدة</h4>
            <p>إرجاع للمخزن، أو نقل العهدة لشخص آخر، أو تسجيل تلف.</p>
        </div>
        <div class="c-hero-actions">
            <a href="{{ route('custody_returns.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')

    <form method="GET" class="c-panel mb-3">
        <div class="c-panel-head">اختيار الشخص</div>
        <div class="c-panel-body row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">الشخص</label>
                <select name="holder_id" class="form-select" required>
                    <option value="">اختر</option>
                    @foreach($holders as $person)
                        <option value="{{ $person->id }}" @selected(optional($holder)->id === $person->id)>{{ $person->name }} — {{ $person->identifier }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-primary">عرض المتبقي</button>
            </div>
        </div>
    </form>

    @if($holder)
        <form method="POST" action="{{ route('custody_returns.store') }}" class="c-panel">
            @csrf
            <input type="hidden" name="custody_holder_id" value="{{ $holder->id }}">
            <div class="c-panel-head">تسجيل الحركة — {{ $holder->name }}</div>
            <div class="c-panel-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label">نوع الحركة</label>
                        <select name="type" id="movement-type" class="form-select" required>
                            <option value="return">إرجاع للمخزن</option>
                            <option value="transfer">نقل العهدة لشخص آخر</option>
                            <option value="damage">تلف أو فقد</option>
                        </select>
                    </div>
                    <div class="col-md-3" id="to-holder-wrap" hidden>
                        <label class="form-label">تنقل إلى</label>
                        <select name="to_holder_id" class="form-select">
                            <option value="">اختر</option>
                            @foreach($holders as $person)
                                @if($person->id !== $holder->id)
                                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">التاريخ</label>
                        <input type="date" name="movement_date" class="form-control" required value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">ملاحظة</label>
                        <input name="notes" class="form-control">
                    </div>
                </div>

                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>العهدة</th>
                            <th>الصنف</th>
                            <th>المتبقي</th>
                            <th style="width:160px">الكمية</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lines as $index => $line)
                            <tr>
                                <td>{{ $line->custody->custody_number }}</td>
                                <td>{{ $line->product->name }}<div class="small text-muted">{{ $line->projectUnit->unit_name }}</div></td>
                                <td>{{ number_format($line->remaining, 3) }}</td>
                                <td>
                                    <input type="hidden" name="lines[{{ $index }}][custody_item_id]" value="{{ $line->id }}">
                                    <input type="number" name="lines[{{ $index }}][quantity]" class="form-control" min="0" max="{{ $line->remaining }}" step="0.001" value="0">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">لا توجد كمية متبقية على هذا الشخص.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($lines->isNotEmpty())
                <div class="card-footer text-end">
                    <button class="btn btn-primary">تسجيل الحركة</button>
                </div>
            @endif
        </form>
    @endif
</div>
<script>
const typeSelect = document.getElementById('movement-type');
const wrap = document.getElementById('to-holder-wrap');
function toggleHolder() {
    if (!typeSelect || !wrap) return;
    wrap.hidden = typeSelect.value !== 'transfer';
}
if (typeSelect) {
    typeSelect.addEventListener('change', toggleHolder);
    toggleHolder();
}
</script>
@endsection
