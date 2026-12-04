@extends('layouts.app')

@section('title', 'وحدات المشروع')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">📂 إدارة وحدات المشروع</h4>
                    <span class="badge bg-light text-dark">
                        إجمالي الوحدات: {{ $warehousesWithUnits->sum(fn($w) => $w->projectUnits->count()) }}
                    </span>
                </div>
                
                <div class="card-body">
                    @include('partials.alerts')

                    <!-- شريط البحث والفلترة -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <form method="GET" action="{{ route('project_units.index') }}" class="d-flex gap-2">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" name="search" class="form-control" 
                                        placeholder="🔍 ابحث عن وحدة..." value="{{ request('search') }}">
                                </div>
                                <button type="submit" class="btn btn-primary">بحث</button>
                                @if(request('search'))
                                    <a href="{{ route('project_units.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> إلغاء
                                    </a>
                                @endif
                            </form>
                        </div>
                        <div class="col-md-4 text-end">
                            @can('project_units.create')
                                <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#addProjectUnitModal">
                                    <i class="fas fa-plus-circle me-2"></i>إضافة وحدة جديدة
                                </button>
                            @endcan
                        </div>
                    </div>

                    @if($warehousesWithUnits->isEmpty())
                        <div class="alert alert-info text-center py-5">
                            <i class="fas fa-warehouse fa-3x mb-3 d-block"></i>
                            <h5>لا توجد مخازن أو وحدات لعرضها</h5>
                            <p class="mb-0">قم بإضافة مخزن جديد أو وحدة جديدة للبدء</p>
                        </div>
                    @else
                        <!-- عرض الأكورديون -->
                        <div class="accordion" id="warehouseAccordion">
                            @foreach($warehousesWithUnits as $index => $warehouse)
                                @php
                                    $unitsCount = $warehouse->projectUnits->count();
                                    $hasUnits = $unitsCount > 0;
                                    $isOpen = $loop->first || $unitsCount > 0;
                                @endphp
                                
                                <div class="accordion-item mb-3 border rounded">
                                    <h2 class="accordion-header" id="heading{{ $warehouse->id }}">
                                        <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" 
                                            type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#collapse{{ $warehouse->id }}" 
                                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                                            aria-controls="collapse{{ $warehouse->id }}">
                                            <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                                <div>
                                                    <i class="fas fa-warehouse me-2 text-primary"></i>
                                                    <strong>{{ $warehouse->name }}</strong>
                                                </div>
                                                <div class="d-flex gap-3">
                                                    <span class="badge {{ $hasUnits ? 'bg-success' : 'bg-secondary' }}">
                                                        <i class="fas fa-cubes me-1"></i>
                                                        {{ $unitsCount }} وحدة
                                                    </span>
                                                    @if(!$hasUnits)
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                                            فارغ
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    
                                    <div id="collapse{{ $warehouse->id }}" 
                                        class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}"
                                        aria-labelledby="heading{{ $warehouse->id }}" 
                                        data-bs-parent="#warehouseAccordion">
                                        <div class="accordion-body p-0">
                                            @if($hasUnits)
                                                <div class="table-responsive">
                                                    <table class="table table-hover mb-0">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th width="50">#</th>
                                                                <th>اسم الوحدة</th>
                                                                <th>الوصف</th>
                                                                <th width="200">الإجراءات</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($warehouse->projectUnits as $unitIndex => $projectUnit)
                                                                <tr>
                                                                    <td class="text-center">{{ $unitIndex + 1 }}</td>
                                                                    <td>
                                                                        <span class="fw-bold">
                                                                            <i class="fas fa-cube text-primary me-2"></i>
                                                                            {{ $projectUnit->unit_name }}
                                                                        </span>
                                                                    </td>
                                                                    <td>{{ $projectUnit->description ?? '—' }}</td>
                                                                    <td>
                                                                        <div class="btn-group btn-group-sm" role="group">
                                                                            @can('project_units.update')
                                                                                <button class="btn btn-warning" 
                                                                                    data-bs-toggle="modal"
                                                                                    data-bs-target="#editProjectUnitModal{{ $projectUnit->id }}">
                                                                                    <i class="fas fa-edit"></i>
                                                                                </button>
                                                                            @endcan
                                                                            @can('project_units.update')
                                                                                <form action="{{ route('project_units.destroy', $projectUnit->id) }}"
                                                                                    method="POST" class="d-inline">
                                                                                    @csrf
                                                                                    @method('DELETE')
                                                                                    <button type="submit" class="btn btn-danger" 
                                                                                        onclick="return confirm('هل أنت متأكد من حذف الوحدة: {{ $projectUnit->unit_name }}؟')">
                                                                                        <i class="fas fa-trash"></i>
                                                                                    </button>
                                                                                </form>
                                                                            @endcan
                                                                        </div>
                                                                    </td>
                                                                </tr>

                                                                <!-- مودال تعديل الوحدة -->
                                                                <div class="modal fade" id="editProjectUnitModal{{ $projectUnit->id }}" tabindex="-1">
                                                                    <div class="modal-dialog">
                                                                        <div class="modal-content">
                                                                            <div class="modal-header">
                                                                                <h5 class="modal-title">
                                                                                    <i class="fas fa-edit me-2"></i>تعديل الوحدة
                                                                                </h5>
                                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                            </div>
                                                                            <div class="modal-body">
                                                                                <form action="{{ route('project_units.update', $projectUnit->id) }}" method="POST">
                                                                                    @csrf
                                                                                    @method('PUT')
                                                                                    <div class="mb-3">
                                                                                        <label class="form-label fw-bold">المخزن</label>
                                                                                        <select name="warehouse_id" class="form-select" required>
                                                                                            @foreach($warehouses as $warehouseOption)
                                                                                                <option value="{{ $warehouseOption->id }}"
                                                                                                    {{ $projectUnit->warehouse_id == $warehouseOption->id ? 'selected' : '' }}>
                                                                                                    {{ $warehouseOption->name }}
                                                                                                </option>
                                                                                            @endforeach
                                                                                        </select>
                                                                                    </div>
                                                                                    <div class="mb-3">
                                                                                        <label class="form-label fw-bold">اسم الوحدة</label>
                                                                                        <input type="text" name="unit_name" class="form-control"
                                                                                            value="{{ $projectUnit->unit_name }}" required>
                                                                                    </div>
                                                                                    <div class="mb-3">
                                                                                        <label class="form-label fw-bold">الوصف</label>
                                                                                        <textarea name="description" class="form-control" rows="3">{{ $projectUnit->description }}</textarea>
                                                                                    </div>
                                                                                    <div class="d-flex gap-2">
                                                                                        <button type="submit" class="btn btn-success flex-grow-1">
                                                                                            <i class="fas fa-save me-2"></i>حفظ
                                                                                        </button>
                                                                                        <button type="button" class="btn btn-secondary flex-grow-1" data-bs-dismiss="modal">
                                                                                            <i class="fas fa-times me-2"></i>إلغاء
                                                                                        </button>
                                                                                    </div>
                                                                                </form>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <div class="text-center py-4">
                                                    <i class="fas fa-box-open fa-2x text-muted mb-2 d-block"></i>
                                                    <p class="text-muted mb-0">لا توجد وحدات في هذا المخزن</p>
                                                    @can('project_units.create')
                                                        <button class="btn btn-sm btn-outline-primary mt-2" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#addProjectUnitModal"
                                                            onclick="document.querySelector('[name=warehouse_id]').value = {{ $warehouse->id }}">
                                                            <i class="fas fa-plus me-1"></i>إضافة وحدة
                                                        </button>
                                                    @endcan
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- مودال إضافة وحدة جديدة -->
<div class="modal fade" id="addProjectUnitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle me-2"></i>إضافة وحدة جديدة
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('project_units.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">المخزن</label>
                        <select name="warehouse_id" class="form-select" required>
                            <option value="">-- اختر المخزن --</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">اسم الوحدة</label>
                        <input type="text" name="unit_name" class="form-control" placeholder="أدخل اسم الوحدة" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الوصف</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="وصف الوحدة (اختياري)"></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="fas fa-check me-2"></i>إضافة
                        </button>
                        <button type="button" class="btn btn-secondary flex-grow-1" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .accordion-button:not(.collapsed) {
        background-color: #f8f9fa;
        color: #0d6efd;
        box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
    }
    .accordion-button:focus {
        box-shadow: none;
        border-color: rgba(0,0,0,.125);
    }
    .accordion-item {
        border: 1px solid rgba(0,0,0,.125);
        border-radius: 0.5rem !important;
        overflow: hidden;
    }
    .accordion-item:last-child {
        margin-bottom: 0 !important;
    }
    .table th {
        border-top: none;
    }
    .badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.8rem;
    }
    .btn-group .btn {
        padding: 0.25rem 0.5rem;
    }
</style>
@endpush

@push('scripts')
<script>
    // جاهزية الصفحة
    document.addEventListener('DOMContentLoaded', function() {
        // إذا كان هناك بحث، قم بفتح جميع الأكورديونات
        @if(request('search'))
            document.querySelectorAll('.accordion-collapse').forEach(el => {
                el.classList.add('show');
            });
            document.querySelectorAll('.accordion-button').forEach(el => {
                el.classList.remove('collapsed');
            });
        @endif
        
        // تفعيل الإضافة السريعة للوحدة من داخل المخزن
        document.querySelectorAll('[data-bs-toggle="modal"][data-bs-target="#addProjectUnitModal"]').forEach(btn => {
            btn.addEventListener('click', function() {
                const warehouseId = this.getAttribute('onclick')?.match(/\d+/)?.[0];
                if (warehouseId) {
                    setTimeout(() => {
                        document.querySelector('[name="warehouse_id"]').value = warehouseId;
                    }, 100);
                }
            });
        });
    });
</script>
@endpush
@endsection