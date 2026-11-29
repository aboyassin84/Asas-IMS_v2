@extends('layouts.app')
@section('title', 'إدارة السقالات والجكات')

@section('content')
@include('scaffolds._theme')
<div class="sc-shell">
    <div class="sc-hero">
        <div>
            <h4>إدارة السقالات والجكات</h4>
            <p>أرصدة الأصناف حسب المخزن، مع النقل والحركات والتركيبات.</p>
        </div>
        <div class="sc-hero-actions">
            @can('scaffolds.create')
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="fas fa-plus me-1"></i> إضافة صنف</button>
            @endcan
            <a href="{{ route('scaffolds.assemblies.index') }}" class="btn btn-ghost">التركيبات</a>
            <a href="{{ route('scaffolds.report') }}" class="btn btn-ghost">تقرير الأرصدة</a>
        </div>
    </div>
    @include('partials.alerts')

    <div class="sc-stats">
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-layer-group"></i></span><div><div class="sc-stat-label">إجمالي الأصناف</div><div class="sc-stat-value">{{ $scaffolds->count() }}</div></div></div>
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-helmet-safety"></i></span><div><div class="sc-stat-label">سقالات</div><div class="sc-stat-value">{{ $scaffolds->where('category', 'scaffold')->count() }}</div></div></div>
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-screwdriver-wrench"></i></span><div><div class="sc-stat-label">جكات / أخرى</div><div class="sc-stat-value">{{ $scaffolds->where('category', 'other')->count() }}</div></div></div>
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-warehouse"></i></span><div><div class="sc-stat-label">مخازن بها رصيد</div><div class="sc-stat-value">{{ $warehousesWithBalance }}</div></div></div>
    </div>

    <div class="sc-panel">
        <div class="sc-filter">
            <div><label class="form-label">بحث</label><input type="text" id="searchInput" class="form-control" placeholder="اسم أو كود..."></div>
            <div><label class="form-label">النوع</label>
                <select id="categoryFilter" class="form-select">
                    <option value="">الكل</option>
                    <option value="scaffold">سقالات</option>
                    <option value="other">جكات / أخرى</option>
                </select>
            </div>
        </div>
        <table class="table table-bordered table-hover align-middle mb-0" id="scaffoldsTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الكود</th>
                    <th>النوع</th>
                    <th>الاسم</th>
                    <th>الأبعاد</th>
                    <th>إجمالي الرصيد</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($scaffolds as $item)
                    @php $total = $item->balances->sum('quantity'); @endphp
                    <tr data-category="{{ $item->category }}">
                        <td>{{ $loop->iteration }}</td>
                        <td><span class="c-ltr">{{ $item->code }}</span></td>
                        <td>
                            @if($item->isScaffold())
                                <span class="badge" style="background:#1a2029;">سقالة</span>
                            @else
                                <span class="badge" style="background:#d4a856;color:#1a2029;">جاكة</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $item->name }}</strong>
                            @if($item->description)<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($item->description, 40) }}</small>@endif
                        </td>
                        <td>{{ $item->dimensions }}</td>
                        <td>
                            <strong>{{ number_format($total) }}</strong>
                            @can('scaffolds.update')
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#balanceModal{{ $item->id }}" title="تحديث الرصيد"><i class="fas fa-chart-line"></i></button>
                            @endcan
                        </td>
                        <td class="sc-actions">
                            @can('scaffolds.update')
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->id }}" title="تعديل"><i class="fas fa-pen"></i></button>
                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#transferModal{{ $item->id }}" title="نقل"><i class="fas fa-right-left"></i></button>
                            @endcan
                            <a href="{{ route('scaffolds.movements', $item->id) }}" class="btn btn-sm btn-info text-white" title="الحركات"><i class="fas fa-clock-rotate-left"></i></a>
                            @can('scaffolds.update')
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $item->id }}" title="حذف"><i class="fas fa-trash"></i></button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a2029;color:#fff;">
                <h5 class="modal-title">إضافة صنف جديد</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('scaffolds.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">النوع</label>
                        <select name="category" id="addCategory" class="form-select" required>
                            <option value="scaffold">سقالة</option>
                            <option value="other">جاكة / أخرى</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الاسم</label><input type="text" name="name" class="form-control" required></div>
                    <div id="addDimensionsDiv" class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">الطول (م)</label><input type="number" step="0.01" name="length" class="form-control"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">العرض (م)</label><input type="number" step="0.01" name="width" class="form-control"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">الارتفاع (م)</label><input type="number" step="0.01" name="height" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">الوصف</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn sc-btn-gold">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($scaffolds as $item)
<div class="modal fade" id="editModal{{ $item->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#d4a856;"><h5 class="modal-title">تعديل: {{ $item->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="{{ route('scaffolds.update', $item->id) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">النوع</label>
                        <select name="category" class="form-select" required>
                            <option value="scaffold" @selected($item->category === 'scaffold')>سقالة</option>
                            <option value="other" @selected($item->category === 'other')>جاكة / أخرى</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الاسم</label><input type="text" name="name" class="form-control" value="{{ $item->name }}" required></div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">الطول</label><input type="number" step="0.01" name="length" class="form-control" value="{{ $item->length }}"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">العرض</label><input type="number" step="0.01" name="width" class="form-control" value="{{ $item->width }}"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">الارتفاع</label><input type="number" step="0.01" name="height" class="form-control" value="{{ $item->height }}"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">الوصف</label><textarea name="description" class="form-control" rows="2">{{ $item->description }}</textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-warning">تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal{{ $item->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white"><h5 class="modal-title">تأكيد الحذف</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p>حذف <strong>{{ $item->name }}</strong>؟</p>
                @if($item->balances->sum('quantity') > 0)
                    <div class="alert alert-warning">لا يمكن الحذف: الرصيد الحالي {{ number_format($item->balances->sum('quantity')) }}.</div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                @if($item->balances->sum('quantity') == 0)
                    <form action="{{ route('scaffolds.destroy', $item->id) }}" method="POST">@csrf @method('DELETE')<button class="btn btn-danger">حذف</button></form>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="balanceModal{{ $item->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a2029;color:#fff;"><h5 class="modal-title">تحديث رصيد: {{ $item->name }}</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <form action="{{ route('scaffolds.update-balance') }}" method="POST">
                @csrf
                <input type="hidden" name="scaffold_id" value="{{ $item->id }}">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">المخزن</label>
                        <select name="warehouse_id" class="form-select" required>
                            <option value="">— اختر —</option>
                            @foreach($warehouses as $warehouse)
                                @php $qty = $item->balances->where('warehouse_id', $warehouse->id)->first()?->quantity ?? 0; @endphp
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }} (الحالي: {{ number_format($qty) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الكمية الجديدة</label><input type="number" name="quantity" class="form-control" min="0" required></div>
                    <div class="mb-3"><label class="form-label">السبب</label><textarea name="reason" class="form-control" rows="2"></textarea></div>
                    <div class="mb-3"><label class="form-label">اسم المستلم</label><input type="text" name="receiver_name" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn sc-btn-gold">تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transferModal{{ $item->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background:#198754;color:#fff;"><h5 class="modal-title">نقل: {{ $item->name }}</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <form action="{{ route('scaffolds.transfer') }}" method="POST">
                @csrf
                <input type="hidden" name="scaffold_id" value="{{ $item->id }}">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">من مخزن</label>
                        <select name="from_warehouse_id" class="form-select" required>
                            <option value="">— اختر —</option>
                            @foreach($warehouses as $warehouse)
                                @php $qty = $item->balances->where('warehouse_id', $warehouse->id)->first()?->quantity ?? 0; @endphp
                                @if($qty > 0)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }} ({{ number_format($qty) }})</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">إلى مخزن</label>
                        <select name="to_warehouse_id" class="form-select" required>
                            <option value="">— اختر —</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الكمية</label><input type="number" name="quantity" class="form-control" min="1" required></div>
                    <div class="mb-3"><label class="form-label">السبب</label><textarea name="reason" class="form-control" rows="2"></textarea></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">المسلّم</label><input type="text" name="delivered_by" class="form-control"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">المستلِم</label><input type="text" name="received_by" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success">نقل</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<script>
document.getElementById('searchInput')?.addEventListener('keyup', function () {
    var value = this.value.toLowerCase();
    document.querySelectorAll('#scaffoldsTable tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(value) ? '' : 'none';
    });
});
document.getElementById('categoryFilter')?.addEventListener('change', function () {
    var category = this.value;
    document.querySelectorAll('#scaffoldsTable tbody tr').forEach(function (row) {
        row.style.display = !category || row.dataset.category === category ? '' : 'none';
    });
});
document.getElementById('addCategory')?.addEventListener('change', function () {
    document.getElementById('addDimensionsDiv').style.display = this.value === 'scaffold' ? '' : 'none';
});
</script>
@endsection
