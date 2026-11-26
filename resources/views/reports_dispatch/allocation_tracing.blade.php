@extends('layouts.app')

@section('title', 'تقرير تتبع التوزيعات')

@section('styles')
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<style>
    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }
    .status-pending { background-color: #f8d7da; color: #721c24; }
    .status-partial { background-color: #fff3cd; color: #856404; }
    .status-received { background-color: #d1ecf1; color: #0c5460; }
    .status-available { background-color: #d4edda; color: #155724; }
    .status-consumed { background-color: #e2e3e5; color: #383d41; }
    
    .stat-card {
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .stat-value {
        font-size: 24px;
        font-weight: bold;
        margin: 5px 0;
    }
    
    .stat-label {
        font-size: 14px;
        color: #6c757d;
    }
    
    .progress-thin {
        height: 8px;
        margin-top: 5px;
    }
    
    .filter-card {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <!-- رأس التقرير -->
    <div class="card shadow-lg mb-4">
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-project-diagram me-2"></i> تقرير تتبع التوزيعات</h4>
                    <p class="mb-0 opacity-75">تتبع كامل لرحلة الكميات من الطلب إلى الاستهلاك</p>
                </div>
                <div class="btn-group">
                    <a href="{{ route('reports.allocation_tracing.export', request()->all()) }}" 
                       class="btn btn-light btn-sm">
                        <i class="fas fa-file-excel me-1"></i> تصدير Excel
                    </a>
                    <button class="btn btn-light btn-sm" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> طباعة
                    </button>
                </div>
            </div>
        </div>
        
        <!-- فلترة التقرير -->
        <div class="card-body">
            <form method="GET" action="{{ route('reports.allocation_tracing') }}" id="filterForm">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">المخزن</label>
                        <select name="warehouse_id" class="form-control select2">
                            <option value="">جميع المخازن</option>
                            @foreach($filterData['warehouses'] as $warehouse)
                                <option value="{{ $warehouse->id }}" 
                                    {{ $filters['warehouse_id'] == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label class="form-label fw-bold">من تاريخ</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="{{ $filters['date_from'] }}">
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label class="form-label fw-bold">إلى تاريخ</label>
                        <input type="date" name="date_to" class="form-control" 
                               value="{{ $filters['date_to'] }}">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">الصنف</label>
                        <select name="product_id" class="form-control select2">
                            <option value="">جميع الأصناف</option>
                            @foreach($filterData['products'] as $product)
                                <option value="{{ $product->id }}" 
                                    {{ $filters['product_id'] == $product->id ? 'selected' : '' }}>
                                    {{ $product->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label class="form-label fw-bold">الحالة</label>
                        <select name="status" class="form-control">
                            <option value="all" {{ $filters['status'] == 'all' ? 'selected' : '' }}>الجميع</option>
                            <option value="pending" {{ $filters['status'] == 'pending' ? 'selected' : '' }}>معلق</option>
                            <option value="partial" {{ $filters['status'] == 'partial' ? 'selected' : '' }}>جزئي</option>
                            <option value="completed" {{ $filters['status'] == 'completed' ? 'selected' : '' }}>مكتمل</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold">وحدة المشروع</label>
                        <select name="project_unit_id" class="form-control select2">
                            <option value="">جميع الوحدات</option>
                            @foreach($filterData['projectUnits'] as $unit)
                                <option value="{{ $unit->id }}" 
                                    {{ $filters['project_unit_id'] == $unit->id ? 'selected' : '' }}>
                                    {{ $unit->unit_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">بحث</label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="ابحث برقم الطلب، اسم الصنف..." 
                               value="{{ $filters['search'] }}">
                    </div>
                    
                    <div class="col-md-5 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i> تطبيق الفلاتر
                        </button>
                        <a href="{{ route('reports.allocation_tracing') }}" class="btn btn-secondary">
                            <i class="fas fa-redo me-1"></i> إعادة تعيين
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- الإحصائيات الرئيسية -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card bg-light">
                <div class="stat-label">إجمالي التوزيعات</div>
                <div class="stat-value text-primary">{{ number_format($summaryStats['total_allocations']) }}</div>
                <div class="small text-muted">توزيع</div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card bg-light">
                <div class="stat-label">الكمية المطلوبة</div>
                <div class="stat-value text-info">{{ number_format($summaryStats['total_requested'], 2) }}</div>
                <div class="progress progress-thin">
                    <div class="progress-bar bg-info" style="width: 100%"></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card bg-light">
                <div class="stat-label">المستلم فعلياً</div>
                <div class="stat-value text-success">{{ number_format($summaryStats['total_received'], 2) }}</div>
                <div class="progress progress-thin">
                    <div class="progress-bar bg-success" 
                         style="width: {{ $summaryStats['avg_receipt_rate'] }}%">
                    </div>
                </div>
                <small>{{ number_format($summaryStats['avg_receipt_rate'], 1) }}%</small>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card bg-light">
                <div class="stat-label">الرصيد الحالي</div>
                <div class="stat-value text-warning">{{ number_format($summaryStats['total_balance'], 2) }}</div>
                <div class="small text-muted">متاح للصرف</div>
            </div>
        </div>
    </div>
    
    <!-- جدول البيانات -->
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="allocationTable">
                    <thead class="table-light">
                        <tr>
                            <th width="120">رقم الطلب</th>
                            <th width="100">التاريخ</th>
                            <th>المخزن</th>
                            <th>الصنف</th>
                            <th width="150">الوحدة</th>
                            <th width="100" class="text-end">المطلوب</th>
                            <th width="100" class="text-end">المستلم</th>
                            <th width="100" class="text-end">المصروف</th>
                            <th width="100" class="text-end">المرتجع</th>
                            <th width="100" class="text-end">متبقي</th>
                            <th width="100" class="text-end">رصيد</th>
                            <th width="80">% استلام</th>
                            <th width="80">% صرف</th>
                            <th width="100">الحالة</th>
                            <th width="80">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportData as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->request_number }}</strong>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($item->request_date)->format('d/m/Y') }}</td>
                                <td>{{ $item->warehouse_name }}</td>
                                <td>
                                    <div>{{ $item->product_name }}</div>
                                    <small class="text-muted">{{ $item->product_code }}</small>
                                </td>
                                <td>
                                    @if($item->project_unit_id)
                                        {{ $item->unit_name }}
                                    @else
                                        <span class="text-muted">عام</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <span class="badge bg-dark">{{ number_format($item->original_quantity, 2) }}</span>
                                </td>
                                <td class="text-end">
                                    <span class="badge bg-info">{{ number_format($item->received_quantity, 2) }}</span>
                                </td>
                                <td class="text-end">
                                    <span class="badge bg-primary">{{ number_format($item->dispatched_quantity, 2) }}</span>
                                </td>
                                <td class="text-end">
                                    <span class="badge bg-warning">{{ number_format($item->returned_quantity, 2) }}</span>
                                </td>
                                <td class="text-end">
                                    @if($item->pending_receipt > 0)
                                        <span class="badge bg-danger">{{ number_format($item->pending_receipt, 2) }}</span>
                                    @else
                                        <span class="badge bg-success">0.00</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($item->current_balance > 0)
                                        <span class="badge bg-success">{{ number_format($item->current_balance, 2) }}</span>
                                    @else
                                        <span class="badge bg-secondary">0.00</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1 me-2" style="height: 6px">
                                            <div class="progress-bar bg-info" style="width: {{ $item->receipt_percentage }}%"></div>
                                        </div>
                                        <span class="small">{{ number_format($item->receipt_percentage, 0) }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1 me-2" style="height: 6px">
                                            <div class="progress-bar bg-primary" style="width: {{ $item->dispatch_percentage }}%"></div>
                                        </div>
                                        <span class="small">{{ number_format($item->dispatch_percentage, 0) }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-{{ $item->status_class }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-info" 
                                            onclick="showDetails({{ $item->purchase_request_id }}, {{ $item->product_id }})"
                                            title="تفاصيل">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-3"></i>
                                    <br>
                                    لا توجد بيانات لعرضها مع الفلاتر المحددة
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($reportData) > 0)
                        <tfoot class="table-dark">
                            <tr>
                                <td colspan="5" class="text-end"><strong>المجموع:</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($reportData)->sum('original_quantity'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($reportData)->sum('received_quantity'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($reportData)->sum('dispatched_quantity'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($reportData)->sum('returned_quantity'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($reportData)->sum('pending_receipt'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($reportData)->sum('current_balance'), 2) }}</strong></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            
            <!-- الترقيم -->
            @if($reportData instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="mt-3">
                    {{ $reportData->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>
    
    <!-- ملاحظات -->
    <div class="alert alert-info mt-4">
        <h6><i class="fas fa-info-circle me-2"></i> دليل الحالات:</h6>
        <div class="row mt-2">
            <div class="col-md-3">
                <span class="status-badge status-danger me-2">معلق</span>
                <small>لم يتم استلام أي كمية</small>
            </div>
            <div class="col-md-3">
                <span class="status-badge status-warning me-2">جزئي</span>
                <small>تم استلام جزء من الكمية</small>
            </div>
            <div class="col-md-3">
                <span class="status-badge status-success me-2">رصيد متاح</span>
                <small>مستلم وبه رصيد للصرف</small>
            </div>
            <div class="col-md-3">
                <span class="status-badge status-secondary me-2">مستهلك</span>
                <small>تم صرف الكمية بالكامل</small>
            </div>
        </div>
    </div>
</div>

<!-- مودال التفاصيل -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-chart-line me-2"></i> تفاصيل التتبع
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsModalBody">
                <!-- سيتم تحميل المحتوى بالـ AJAX -->
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">جاري تحميل البيانات...</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        placeholder: 'اختر...',
        allowClear: true
    });
    
    // تهيئة DataTable
    $('#allocationTable').DataTable({
        pageLength: 25,
        order: [[1, 'desc']],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/ar.json'
        },
        dom: '<"row"<"col-md-6"l><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>'
    });
    
    // فلترة تلقائية عند تغيير بعض الفلاتر
    $('select[name="status"], select[name="warehouse_id"]').on('change', function() {
        $('#filterForm').submit();
    });
});

function showDetails(requestId, productId) {
    $('#detailsModal').modal('show');
    
    // هنا يمكنك عمل AJAX لجلب تفاصيل إضافية
    // loadDetails(requestId, productId);
}

function loadDetails(requestId, productId) {
    $.ajax({
        url: '/api/reports/allocation-details',
        method: 'GET',
        data: {
            request_id: requestId,
            product_id: productId
        },
        success: function(response) {
            $('#detailsModalBody').html(response.html);
        },
        error: function() {
            $('#detailsModalBody').html('<div class="alert alert-danger">خطأ في تحميل البيانات</div>');
        }
    });
}
</script>
@endsection