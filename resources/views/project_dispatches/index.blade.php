@extends('layouts.app')

@section('title', 'إذونات صرف المشاريع')

@section('content')
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-success text-white py-3 d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="fas fa-truck me-2"></i> إذونات صرف المشاريع</h4>
            <div class="btn-group">
                @can('project_dispatches.create')
                    <a href="{{ route('project-dispatches.create') }}" class="btn btn-light btn-sm me-2">
                        <i class="fas fa-plus me-1"></i> إذن صرف عادي
                    </a>
                    <a href="{{ route('project-multi-dispatches.create') }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-layer-group me-1"></i> إذن صرف مجمع
                    </a>
                    
                @endcan
            </div>
        </div>

        <div class="card-body">
            <!-- فلاتر البحث -->
            <form method="GET" action="{{ route('project-dispatches.index') }}" class="mb-4">
                @csrf
                <div class="row g-3">
                    <div class="col-md-2">
                        <input type="date" name="from_date" class="form-control" 
                               value="{{ request('from_date', date('Y-m-01')) }}">
                    </div>
                    <div class="col-md-2">
                        <input type="date" name="to_date" class="form-control" 
                               value="{{ request('to_date', date('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <select name="warehouse_id" class="form-control select2">
                            <option value="">كل المخازن</option>
                            @foreach(auth()->user()->warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="dispatch_type" class="form-control select2">
                            <option value="">كل الأنواع</option>
                            <option value="regular" {{ request('dispatch_type') == 'regular' ? 'selected' : '' }}>عادي</option>
                            <option value="multi" {{ request('dispatch_type') == 'multi' ? 'selected' : '' }}>مجمع</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search"></i> بحث
                        </button>
                    </div>
                </div>
            </form>

            <!-- جدول الإذونات -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">#</th>
                            <th class="text-center">رقم الإذن</th>
                            <th class="text-center">التاريخ</th>
                            <th class="text-center">المخزن</th>
                            <th class="text-center">الوحدات</th>
                            <th class="text-center">الأصناف</th>
                            <th class="text-center">الكمية</th>
                            <th class="text-center">أنشئ بواسطة</th>
                            <th class="text-center">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dispatches as $index => $dispatch)
                            @php
                                $units = [];
                                
                                if($dispatch->dispatch_type == 'regular') {
                                    if(isset($dispatch->project_unit_id) && $dispatch->project_unit_id) {
                                        $projectUnit = \App\Models\ProjectUnit::find($dispatch->project_unit_id);
                                        if($projectUnit) {
                                            $units[] = $projectUnit->unit_name;
                                        }
                                    }
                                } else {
                                    try {
                                        $unitData = \DB::table('project_multi_dispatch_items as items')
                                            ->join('project_multi_dispatch_distributions as dist', 'items.id', '=', 'dist.project_multi_dispatch_item_id')
                                            ->join('project_units as units', 'dist.project_unit_id', '=', 'units.id')
                                            ->where('items.project_multi_dispatch_id', $dispatch->id)
                                            ->select('units.id', 'units.unit_name')
                                            ->distinct()
                                            ->get()
                                            ->pluck('unit_name')
                                            ->toArray();
                                        
                                        $units = $unitData;
                                    } catch (\Exception $e) {
                                        // تجاهل الخطأ
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>
                                    <strong>{{ $dispatch->dispatch_number }}</strong>
                                    @if($dispatch->dispatch_type == 'multi')
                                        <br><small class="text-warning">(مجمع)</small>
                                    @endif
                                </td>
                                <td class="text-center">{{ $dispatch->dispatch_date->format('d/m/Y') }}</td>
                                <td>
                                    {{ $dispatch->warehouse->name ?? 'غير محدد' }}
                                    @if($dispatch->dispatch_type == 'regular' && !empty($units))
                                        <br><small class="text-primary"><i class="fas fa-building"></i> {{ $units[0] }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($dispatch->dispatch_type == 'multi')
                                        @if(!empty($units))
                                            <button type="button" 
                                                    class="btn btn-sm btn-warning view-units-btn" 
                                                    data-units="{{ rawurlencode(json_encode($units)) }}"
                                                    data-dispatch-number="{{ $dispatch->dispatch_number }}">
                                                <i class="fas fa-layer-group me-1"></i> {{ count($units) }} وحدة
                                            </button>
                                        @else
                                            <span class="badge bg-secondary">لا توجد وحدات</span>
                                        @endif
                                    @else
                                        @if(!empty($units))
                                            <span class="badge bg-primary">{{ $units[0] }}</span>
                                        @else
                                            <span class="badge bg-secondary">غير محدد</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">
                                    {{ $dispatch->items->count() }}
                                </td>
                                <td class="text-center">
                                    @if($dispatch->dispatch_type == 'multi')
                                        {{ number_format($dispatch->items->sum('quantity_total'), 3) }}
                                    @else
                                        {{ number_format($dispatch->items->sum('quantity_dispatched'), 3) }}
                                    @endif
                                </td>
                                <td>{{ $dispatch->creator->name ?? 'غير معروف' }}</td>
                                <td class="text-center">
                                    @if($dispatch->dispatch_type == 'multi')
                                        <a href="{{ route('project-multi-dispatches.show', $dispatch->id) }}" 
                                           class="btn btn-sm btn-info" title="عرض الإذن المجمع">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('project-dispatches.show', $dispatch->id) }}" 
                                           class="btn btn-sm btn-info" title="عرض الإذن العادي">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal لعرض وحدات الإذن المجمع -->
<div class="modal fade" id="unitsModal" tabindex="-1" aria-labelledby="unitsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="unitsModalLabel">
                    <i class="fas fa-layer-group me-2"></i> وحدات الإذن المجمع
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <span id="unitsCountText">اختر إذن لرؤية الوحدات</span>
                </div>
                <ul class="list-group" id="unitsList">
                    <li class="list-group-item text-center text-muted">
                        <i class="fas fa-info-circle me-2"></i>
                        لم يتم تحديد إذن بعد
                    </li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    $(document).ready(function() {

        // تفعيل select2
        $('.select2').select2({
            width: '100%',
            dir: 'rtl',
            placeholder: 'اختر...'
        });

        // معالجة عرض وحدات الإذن المجمع
        $(document).on('click', '.view-units-btn', function(e) {
            e.preventDefault();

            const unitsEncoded = $(this).data('units');
            const dispatchNumber = $(this).data('dispatch-number');
            
            
            
            // فك الترميز
            try {
                const unitsJson = decodeURIComponent(unitsEncoded);

                const unitsArray = JSON.parse(unitsJson);

                // عرض البيانات في المودال
                let unitsHtml = '';
                
                if (Array.isArray(unitsArray) && unitsArray.length > 0) {
                    $('#unitsCountText').html('الوحدات المستهدفة في إذن <strong>' + dispatchNumber + '</strong> (' + unitsArray.length + ' وحدة):');
                    
                    unitsArray.forEach(function(unit, index) {
                        unitsHtml += '<li class="list-group-item d-flex justify-content-between align-items-center">';
                        unitsHtml += '<div><i class="fas fa-building text-primary me-2"></i><strong>' + unit + '</strong></div>';
                        unitsHtml += '<span class="badge bg-primary rounded-pill">' + (index + 1) + '</span>';
                        unitsHtml += '</li>';
                    });
                } else {
                    $('#unitsCountText').html('لا توجد وحدات مسجلة في إذن <strong>' + dispatchNumber + '</strong>');
                    unitsHtml = '<li class="list-group-item text-center text-muted"><i class="fas fa-exclamation-circle me-2"></i>لا توجد وحدات مسجلة</li>';
                }
                
                $('#unitsList').html(unitsHtml);
                
                // فتح المودال باستخدام Bootstrap
                var unitsModal = new bootstrap.Modal(document.getElementById('unitsModal'));
                unitsModal.show();
                
            } catch (e) {
                alert('حدث خطأ في تحميل الوحدات. الرجاء المحاولة مرة أخرى.');
            }
        });

        
    });
</script>

<style>
    .view-units-btn {
        transition: all 0.3s ease;
        font-size: 0.85rem;
        padding: 0.25rem 0.5rem;
        cursor: pointer;
    }
    
    .view-units-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        background-color: #ffc107 !important;
        border-color: #ffc107 !important;
    }
    
    .badge {
        font-size: 0.85em;
        padding: 0.4em 0.8em;
    }
    
    .modal-header {
        border-bottom: 2px solid #ffc107;
    }
    
    .modal-body {
        max-height: 400px;
        overflow-y: auto;
    }
</style>
@endsection