@extends('layouts.app')

@section('title', 'إصدار عهدة')

@section('content')
@include('custodies._theme')
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>إصدار عهدة</h4>
            <p>السند يُحفظ كما هو. أي رجوع أو نقل أو تلف يكون حركة جديدة.</p>
        </div>
        <div class="c-hero-actions">
            <a href="{{ route('custodies.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')

    <form method="POST" action="{{ route('custodies.store') }}" class="c-panel" id="issue-form">
        @csrf
        <div class="c-panel-head">بيانات الإصدار</div>
        <div class="c-panel-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">الشخص</label>
                    <select name="custody_holder_id" class="form-select" required>
                        <option value="">اختر</option>
                        @foreach($holders as $holder)
                            <option value="{{ $holder->id }}" @selected(old('custody_holder_id') == $holder->id)>{{ $holder->name }} — {{ $holder->identifier }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">المخزن</label>
                    <select name="warehouse_id" id="warehouse_id" class="form-select" required>
                        <option value="">اختر</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">الوحدة</label>
                    <select name="project_unit_id" id="project_unit_id" class="form-select" required>
                        <option value="">اختر المخزن أولاً</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تاريخ الإصدار</label>
                    <input type="date" name="custody_date" class="form-control" required value="{{ old('custody_date', now()->toDateString()) }}">
                </div>
                <div class="col-md-8">
                    <label class="form-label">ملاحظة</label>
                    <input name="notes" class="form-control" value="{{ old('notes') }}">
                </div>
            </div>

            <hr>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">الأصناف</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-row">سطر جديد</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle" id="items-table">
                    <thead class="table-dark">
                        <tr>
                            <th>الصنف</th>
                            <th style="width:140px">الكمية</th>
                            <th style="width:180px">موعد الرجوع</th>
                            <th style="width:70px">حذف</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <div class="c-panel-body text-end border-top">
            <button class="btn btn-primary">حفظ العهدة</button>
        </div>
    </form>
</div>

<script>
const unitsBase = @json(url('/custodies/get-units'));
const productsUrl = @json(route('custodies.get_products_by_warehouse'));
const defaultReturn = @json(now()->addDays(7)->toDateString());
const tbody = document.querySelector('#items-table tbody');
let products = [];
let rowIndex = 0;

function productOptions() {
    if (!products.length) {
        return '<option value="">لا يوجد رصيد متاح في هذه الوحدة</option>';
    }
    return '<option value="">اختر</option>' + products.map(p =>
        `<option value="${p.id}">${p.name} — المتاح ${p.available}</option>`
    ).join('');
}

function addRow() {
    const index = rowIndex++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="items[${index}][product_id]" class="form-select" required>${productOptions()}</select></td>
        <td><input name="items[${index}][quantity]" type="number" min="0.001" step="0.001" class="form-control" required></td>
        <td><input name="items[${index}][expected_return_date]" type="date" class="form-control" required value="${defaultReturn}"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-row">حذف</button></td>
    `;
    tbody.appendChild(tr);
}

document.getElementById('add-row').addEventListener('click', addRow);
tbody.addEventListener('click', (event) => {
    if (event.target.classList.contains('remove-row')) {
        event.target.closest('tr').remove();
    }
});

document.getElementById('warehouse_id').addEventListener('change', async (event) => {
    const unitSelect = document.getElementById('project_unit_id');
    unitSelect.innerHTML = '<option value="">اختر</option>';
    products = [];
    tbody.innerHTML = '';
    if (!event.target.value) return;
    const response = await fetch(`${unitsBase}/${event.target.value}`);
    const units = await response.json();
    units.forEach(unit => {
        unitSelect.insertAdjacentHTML('beforeend', `<option value="${unit.id}">${unit.unit_name}</option>`);
    });
});

document.getElementById('project_unit_id').addEventListener('change', async (event) => {
    products = [];
    tbody.innerHTML = '';
    if (!event.target.value) return;
    const response = await fetch(`${productsUrl}?project_unit_id=${event.target.value}`);
    products = await response.json();
    addRow();
});
</script>
@endsection
