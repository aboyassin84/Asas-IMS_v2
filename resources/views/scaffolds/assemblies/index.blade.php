@extends('layouts.app')
@section('title', 'تركيبات السقالات')

@section('content')
@include('scaffolds._theme')
<div class="sc-shell">
    <div class="sc-hero">
        <div>
            <h4>تركيبات السقالات</h4>
            <p>تعريف الصنف المركب ومكوناته (BOM).</p>
        </div>
        <div class="sc-hero-actions">
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#assemblyModal" onclick="openCreate()"><i class="fas fa-plus me-1"></i> تركيبة جديدة</button>
            <a href="{{ route('scaffolds.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @include('partials.alerts')

    <div class="sc-panel">
        <div class="sc-panel-head">التركيبات المعرفة</div>
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-dark">
                <tr><th>#</th><th>الاسم</th><th>النوع</th><th>المكونات</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($assemblies as $assembly)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $assembly->name }}</strong><br><small class="text-muted">{{ $assembly->code }}</small></td>
                        <td>{{ $assembly->isScaffold() ? 'سقالة' : 'جاكة' }}</td>
                        <td>
                            @foreach($assembly->components as $bom)
                                <div>{{ $bom->component->name ?? '—' }} × {{ $bom->quantity }}</div>
                            @endforeach
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="openEdit({{ $assembly->id }})">تعديل</button>
                            <button class="btn btn-sm btn-danger" onclick="destroyAssembly({{ $assembly->id }})">حذف</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">لا توجد تركيبات بعد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="assemblyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a2029;color:#fff;">
                <h5 class="modal-title" id="assemblyModalTitle">تركيبة جديدة</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="assemblyId">
                <div class="mb-3"><label class="form-label">اسم التركيبة</label><input id="assemblyName" class="form-control"></div>
                <div class="mb-3"><label class="form-label">النوع</label>
                    <select id="assemblyCategory" class="form-select">
                        <option value="scaffold">سقالة</option>
                        <option value="other">جاكة / أخرى</option>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">الوصف</label><textarea id="assemblyDescription" class="form-control" rows="2"></textarea></div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>المكونات</strong>
                    <button type="button" class="btn btn-sm sc-btn-gold" onclick="addRow()">إضافة مكون</button>
                </div>
                <div id="componentRows"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button class="btn sc-btn-navy" onclick="saveAssembly()">حفظ</button>
            </div>
        </div>
    </div>
</div>

<script>
const allScaffolds = @json($allScaffolds->map(fn ($s) => ['id' => $s->id, 'name' => $s->name]));
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function componentSelect(selected) {
    return allScaffolds.map(s => `<option value="${s.id}" ${String(s.id)===String(selected)?'selected':''}>${s.name}</option>`).join('');
}
function addRow(id, qty) {
    const wrap = document.getElementById('componentRows');
    const div = document.createElement('div');
    div.className = 'row g-2 mb-2 component-row';
    div.innerHTML = `<div class="col-md-8"><select class="form-select comp-id">${componentSelect(id||'')}</select></div>
        <div class="col-md-3"><input type="number" min="1" class="form-control comp-qty" value="${qty||1}"></div>
        <div class="col-md-1"><button type="button" class="btn btn-outline-danger" onclick="this.closest('.component-row').remove()">×</button></div>`;
    wrap.appendChild(div);
}
function openCreate() {
    document.getElementById('assemblyId').value = '';
    document.getElementById('assemblyModalTitle').textContent = 'تركيبة جديدة';
    document.getElementById('assemblyName').value = '';
    document.getElementById('assemblyDescription').value = '';
    document.getElementById('componentRows').innerHTML = '';
    addRow();
}
function openEdit(id) {
    fetch(`{{ url('/scaffolds/assemblies') }}/${id}/json`).then(r => r.json()).then(res => {
        const a = res.assembly;
        document.getElementById('assemblyId').value = a.id;
        document.getElementById('assemblyModalTitle').textContent = 'تعديل التركيبة';
        document.getElementById('assemblyName').value = a.name;
        document.getElementById('assemblyCategory').value = a.category;
        document.getElementById('assemblyDescription').value = a.description || '';
        document.getElementById('componentRows').innerHTML = '';
        (a.components || []).forEach(c => addRow(c.component_id, c.quantity));
        new bootstrap.Modal(document.getElementById('assemblyModal')).show();
    });
}
function payload() {
    const components = [...document.querySelectorAll('.component-row')].map(row => ({
        id: row.querySelector('.comp-id').value,
        quantity: row.querySelector('.comp-qty').value
    }));
    return {
        assembly_name: document.getElementById('assemblyName').value,
        assembly_category: document.getElementById('assemblyCategory').value,
        assembly_description: document.getElementById('assemblyDescription').value,
        components
    };
}
function saveAssembly() {
    const id = document.getElementById('assemblyId').value;
    const url = id ? `{{ url('/scaffolds/assemblies/update') }}/${id}` : '{{ route('scaffolds.assemblies.store') }}';
    const method = id ? 'PUT' : 'POST';
    fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: JSON.stringify(payload())
    }).then(r => r.json()).then(res => {
        if (res.success) { location.reload(); }
        else if (window.toastr) toastr.error(res.message || 'تعذر الحفظ');
    }).catch(() => { if (window.toastr) toastr.error('تعذر الحفظ'); });
}
function destroyAssembly(id) {
    if (!confirm('حذف هذه التركيبة؟')) return;
    fetch(`{{ url('/scaffolds/assemblies/delete') }}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
    }).then(r => r.json()).then(res => { if (res.success) location.reload(); });
}
</script>
@endsection
