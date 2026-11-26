@extends('layouts.app')

@section('title', 'تقرير حركة صنف')

@section('content')
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="fas fa-exchange-alt me-2"></i> تقرير حركة صنف</h4>
        </div>
        <div class="card-body">
            <!-- فلترة -->
            <div class="card border-primary mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i> فلترة التقرير</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('project-stocks-reports.product-movement') }}">
                        <div class="row">
                            <!-- ✅ المشروع -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-danger">
                                    <i class="fas fa-building me-1"></i> المشروع <span class="text-danger">*</span>
                                </label>
                                <select name="project_id" id="project_filter" class="form-control select2" style="width: 100%;" required>
                                    <option value="">-- اختر مشروع --</option>
                                    @foreach($projects ?? [] as $project)
                                        <option value="{{ $project->id }}" {{ ($projectId ?? '') == $project->id ? 'selected' : '' }}>
                                            {{ $project->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- ✅ الوحدة -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-layer-group me-1"></i> الوحدة
                                </label>
                                <select name="project_unit_id" id="unit_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الوحدات</option>
                                    @foreach($projectUnits ?? [] as $unit)
                                        <option value="{{ $unit->id }}"
                                            data-warehouse-id="{{ $unit->warehouse_id }}"
                                            {{ ($projectUnitId ?? '') == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->unit_name }} ({{ $unit->warehouse->name ?? 'غير محدد' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- ✅ الصنف -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-danger">
                                    <i class="fas fa-box me-1"></i> الصنف <span class="text-danger">*</span>
                                </label>
                                <select name="product_id" class="form-control select2" style="width: 100%;" required>
                                    <option value="">-- اختر صنف --</option>
                                    @foreach($products ?? [] as $prod)
                                        <option value="{{ $prod->id }}" {{ ($product->id ?? '') == $prod->id ? 'selected' : '' }}>
                                            {{ $prod->name }} ({{ $prod->unit }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- ✅ الفترة -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-calendar me-1"></i> الفترة
                                </label>
                                <div class="row">
                                    <div class="col-6">
                                        <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
                                    </div>
                                    <div class="col-6">
                                        <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-12 mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> عرض التقرير
                                </button>
                                <a href="{{ route('project-stocks-reports.product-movement') }}" class="btn btn-outline-secondary">
                                    <i class="fas fa-redo me-1"></i> إعادة تعيين
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ✅ عرض الحركات -->
            @if(isset($error))
                <div class="alert alert-warning text-center py-4">
                    <i class="fas fa-info-circle fa-3x mb-3"></i>
                    <h4>{{ $error }}</h4>
                </div>
            @elseif(isset($product) && $product)
                <!-- عرض الملخص -->
                @if($summary)
                <div class="row mb-4" id="summaryCards">
                    <div class="col-md-2">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h6>المطلوب</h6>
                                <h3>{{ number_format($summary['total_requested'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h6>المستلم</h6>
                                <h3>{{ number_format($summary['total_received'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-danger text-white">
                            <div class="card-body text-center">
                                <h6>المصروف</h6>
                                <h3>{{ number_format($summary['total_dispatched'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h6>المرتجع</h6>
                                <h3>{{ number_format($summary['total_returned'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h6>الرصيد الحالي</h6>
                                <h3>{{ number_format($summary['current_balance'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white">
                            <div class="card-body text-center">
                                <h6>متاح للإرجاع</h6>
                                <h3>{{ number_format($summary['available_for_return'], 2) }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- جدول الحركات -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped DataTable" id="movementsTable">
                        <thead class="bg-dark text-white ">
                            <tr>
                                <th>#</th>
                                <th>التاريخ</th>
                                <th>نوع الحركة</th>
                                <th>المرجع</th>
                                <th>الوحدة</th>
                                <th class="text-center">الكمية</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movements as $index => $movement)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    {{ $movement->formatted_date ?? '' }}
                                    <br>
                                    <small class="text-muted">{{ $movement->hijri_date ?? '' }}</small>
                                </td>
                                <td>
                                    <span class="badge 
                                        @if($movement->movement_type == 'طلب شراء') bg-info
                                        @elseif($movement->movement_type == 'استلام بضاعة') bg-success
                                        @elseif($movement->movement_type == 'صرف مشروع') bg-danger
                                        @elseif($movement->movement_type == 'صرف مجمع') bg-warning
                                        @elseif($movement->movement_type == 'مرتجع صرف') bg-primary
                                        @elseif($movement->movement_type == 'تحويل صادر') bg-secondary
                                        @elseif($movement->movement_type == 'تحويل وارد') bg-secondary
                                        @else bg-dark
                                        @endif
                                    ">
                                        {{ $movement->movement_type }}
                                    </span>
                                </td>
                                <td>{{ $movement->reference ?? '-' }}</td>
                                <td>{{ $movement->unit_name ?? '-' }}</td>
                                <td class="text-center {{ $movement->quantity_class ?? '' }}">
                                    {{ $movement->quantity_display ?? number_format($movement->quantity, 2) }}
                                </td>
                                <td>{{ $movement->notes ?? '-' }}</td>
                            </tr>
                           
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- JavaScript -->
<script>
$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر...',
        allowClear: true
    });
    
    // ===== فلترة حسب المشروع لتحديث الوحدات =====
    function loadMovementUnits(projectId) {
        const $unitFilter = $('#unit_filter');
        const current = $unitFilter.val();
        $.ajax({
            url: "{{ route('project-stocks-reports.units-by-project') }}",
            method: 'GET',
            data: projectId ? { project_id: projectId } : {},
            success: function(response) {
                if (response.success) {
                    $unitFilter.empty();
                    $unitFilter.append('<option value="">جميع الوحدات</option>');
                    response.units.forEach(function(unit) {
                        $unitFilter.append(
                            `<option value="${unit.id}" data-warehouse-id="${unit.project_id || ''}">${unit.unit_name} (${unit.warehouse_name})</option>`
                        );
                    });
                    if (current && $unitFilter.find('option[value="' + current + '"]').length) {
                        $unitFilter.val(current);
                    }
                    $unitFilter.trigger('change');
                }
            },
            error: function() {
                console.error('Error loading units');
            }
        });
    }

    $('#project_filter').on('change', function() {
        loadMovementUnits($(this).val());
    });
});
</script>
@endsection