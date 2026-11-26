@extends('layouts.app')

@section('title', 'تقرير ملخص الكميات')

@section('styles')
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<style>
    .balance-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }
    .balance-high { background-color: #d4edda; color: #155724; }
    .balance-medium { background-color: #d1ecf1; color: #0c5460; }
    .balance-low { background-color: #fff3cd; color: #856404; }
    .balance-very-low { background-color: #f8d7da; color: #721c24; }
    .balance-empty { background-color: #e2e3e5; color: #383d41; }
    .balance-undefined { background-color: #f8f9fa; color: #6c757d; }
    
    .summary-card {
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }
    
    .summary-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    
    .summary-value {
        font-size: 24px;
        font-weight: bold;
        margin: 5px 0;
    }
    
    .summary-label {
        font-size: 14px;
        color: #6c757d;
        margin-bottom: 5px;
    }
    
    .percentage-badge {
        font-size: 11px;
        padding: 2px 6px;
        border-radius: 3px;
    }
    
    .chart-container {
        height: 300px;
        position: relative;
    }
    
    .group-badge {
        background: linear-gradient(45deg, #6f42c1, #e83e8c);
        color: white;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 12px;
        display: inline-block;
        margin-bottom: 10px;
    }
    
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
        cursor: pointer;
    }
    
    .metric-card {
        border-left: 4px solid;
        padding-left: 15px;
    }
    
    .metric-requested { border-color: #6c757d; }
    .metric-received { border-color: #17a2b8; }
    .metric-dispatched { border-color: #007bff; }
    .metric-returned { border-color: #ffc107; }
    .metric-balance { border-color: #28a745; }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <!-- رأس التقرير -->
    <div class="card shadow-lg mb-4">
        <div class="card-header bg-success text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><i class="fas fa-calculator me-2"></i> تقرير ملخص الكميات</h4>
                    <p class="mb-0 opacity-75">نظرة شاملة على الكميات المطلوبة والمستلمة والمصروفة</p>
                </div>
                <div class="btn-group">
                    <a href="{{ route('reports.quantities_summary.export', array_merge(request()->all(), ['group_by' => $filters['group_by']])) }}" 
                       class="btn btn-light btn-sm">
                        <i class="fas fa-file-excel me-1"></i> تصدير Excel
                    </a>
                    <button class="btn btn-light btn-sm" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> طباعة
                    </button>
                    <button class="btn btn-light btn-sm" onclick="toggleCharts()">
                        <i class="fas fa-chart-bar me-1"></i> الرسوم البيانية
                    </button>
                </div>
            </div>
        </div>
        
        <!-- فلترة التقرير -->
        <div class="card-body">
            <form method="GET" action="{{ route('reports.quantities_summary') }}" id="filterForm">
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
                        <label class="form-label fw-bold">التجميع حسب</label>
                        <select name="group_by" class="form-control" onchange="updateGroupBy()">
                            <option value="product" {{ $filters['group_by'] == 'product' ? 'selected' : '' }}>الصنف</option>
                            <option value="project_unit" {{ $filters['group_by'] == 'project_unit' ? 'selected' : '' }}>وحدة المشروع</option>
                            <option value="warehouse" {{ $filters['group_by'] == 'warehouse' ? 'selected' : '' }}>المخزن</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="showZeroBalance" 
                                   name="show_zero_balance" value="1"
                                   {{ $filters['show_zero_balance'] ? 'checked' : '' }}>
                            <label class="form-check-label" for="showZeroBalance">
                                إظهار الأرصدة الصفرية
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-10 d-flex align-items-end">
                        <button type="submit" class="btn btn-success me-2">
                            <i class="fas fa-chart-pie me-1"></i> توليد التقرير
                        </button>
                        <a href="{{ route('reports.quantities_summary') }}" class="btn btn-secondary">
                            <i class="fas fa-redo me-1"></i> إعادة تعيين
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- الرسوم البيانية (مخفي افتراضياً) -->
    <div class="card shadow mb-4" id="chartsSection" style="display: none;">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i> الرسوم البيانية التحليلية</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="chart-container">
                        <canvas id="balanceChart"></canvas>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="chart-container">
                        <canvas id="ratesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- الإحصائيات الرئيسية -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="summary-card metric-card metric-requested">
                <div class="summary-label">المطلوب</div>
                <div class="summary-value text-secondary">{{ number_format($totalStats['total_requested'], 2) }}</div>
                <div class="small text-muted">كمية مطلوبة</div>
            </div>
        </div>
        
        <div class="col-md-2">
            <div class="summary-card metric-card metric-received">
                <div class="summary-label">المستلم</div>
                <div class="summary-value text-info">{{ number_format($totalStats['total_received'], 2) }}</div>
                <div class="small text-muted">
                    {{ number_format($totalStats['completion_rate'], 1) }}% من المطلوب
                </div>
            </div>
        </div>
        
        <div class="col-md-2">
            <div class="summary-card metric-card metric-dispatched">
                <div class="summary-label">المصروف</div>
                <div class="summary-value text-primary">{{ number_format($totalStats['total_dispatched'], 2) }}</div>
                <div class="small text-muted">
                    @php
                        $dispatchRate = $totalStats['total_received'] > 0 
                            ? ($totalStats['total_dispatched'] / $totalStats['total_received']) * 100 
                            : 0;
                    @endphp
                    {{ number_format($dispatchRate, 1) }}% من المستلم
                </div>
            </div>
        </div>
        
        <div class="col-md-2">
            <div class="summary-card metric-card metric-returned">
                <div class="summary-label">المرتجع</div>
                <div class="summary-value text-warning">{{ number_format($totalStats['total_returned'], 2) }}</div>
                <div class="small text-muted">
                    @php
                        $returnRate = $totalStats['total_dispatched'] > 0 
                            ? ($totalStats['total_returned'] / $totalStats['total_dispatched']) * 100 
                            : 0;
                    @endphp
                    {{ number_format($returnRate, 1) }}% من المصروف
                </div>
            </div>
        </div>
        
        <div class="col-md-2">
            <div class="summary-card metric-card metric-balance">
                <div class="summary-label">الرصيد</div>
                <div class="summary-value text-success">{{ number_format($totalStats['total_balance'], 2) }}</div>
                <div class="small text-muted">متاح للصرف</div>
            </div>
        </div>
        
        <div class="col-md-2">
            <div class="summary-card bg-light">
                <div class="summary-label">نسبة التنفيذ</div>
                <div class="summary-value" style="color: #6f42c1;">
                    {{ number_format($totalStats['completion_rate'], 1) }}%
                </div>
                <div class="progress" style="height: 6px; margin-top: 8px;">
                    <div class="progress-bar bg-purple" style="width: {{ $totalStats['completion_rate'] }}%"></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- بطاقة المجموعة -->
    <div class="card shadow mb-4">
        <div class="card-header bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="group-badge">
                        @switch($filters['group_by'])
                            @case('product')
                                <i class="fas fa-box me-1"></i> التجميع حسب الصنف
                                @break
                            @case('project_unit')
                                <i class="fas fa-building me-1"></i> التجميع حسب وحدة المشروع
                                @break
                            @case('warehouse')
                                <i class="fas fa-warehouse me-1"></i> التجميع حسب المخزن
                                @break
                        @endswitch
                    </span>
                    <span class="ms-2">إجمالي {{ count($summaryData) }} سجل</span>
                </div>
                <div class="text-muted small">
                    تاريخ التقرير: {{ \Carbon\Carbon::now()->format('d/m/Y h:i A') }}
                </div>
            </div>
        </div>
        
        <!-- جدول البيانات -->
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="summaryTable">
                    <thead class="table-light">
                        <tr>
                            @switch($filters['group_by'])
                                @case('product')
                                    <th width="200">الصنف</th>
                                    <th width="100">الكود</th>
                                    <th width="80">الوحدة</th>
                                    <th width="100">التصنيف</th>
                                    @break
                                
                                @case('project_unit')
                                    <th width="250">وحدة المشروع</th>
                                    <th width="150">المخزن</th>
                                    @break
                                
                                @case('warehouse')
                                    <th width="300">المخزن</th>
                                    @break
                            @endswitch
                            
                            <th width="100" class="text-end">المطلوب</th>
                            <th width="100" class="text-end">المستلم</th>
                            <th width="100" class="text-end">المصروف</th>
                            <th width="100" class="text-end">المرتجع</th>
                            <th width="100" class="text-end">الرصيد</th>
                            <th width="80" class="text-center">% استلام</th>
                            <th width="80" class="text-center">% صرف</th>
                            <th width="80" class="text-center">% إرجاع</th>
                            <th width="120">حالة الرصيد</th>
                            <th width="80">تفاصيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summaryData as $item)
                            <tr>
                                @switch($filters['group_by'])
                                    @case('product')
                                        <td>
                                            <strong>{{ $item->name ?? $item->product_name }}</strong>
                                            @if(isset($item->category_name))
                                                <br>
                                                <small class="text-muted">{{ $item->category_name }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $item->code ?? $item->product_code ?? '-' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $item->unit ?? $item->product_unit ?? '-' }}</span>
                                        </td>
                                        <td>
                                            @if(isset($item->category_name))
                                                <span class="badge bg-info">{{ $item->category_name }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        @break
                                    
                                    @case('project_unit')
                                        <td>
                                            <strong>{{ $item->unit_name ?? 'وحدة عامة' }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-dark">{{ $item->warehouse_name }}</span>
                                        </td>
                                        @break
                                    
                                    @case('warehouse')
                                        <td>
                                            <strong>{{ $item->name ?? 'مخزن غير معروف' }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $item->address ?? 'بدون عنوان' }}</small>
                                        </td>
                                        @break
                                @endswitch
                                
                                <!-- الأرقام -->
                                <td class="text-end">
                                    <span class="badge bg-dark">{{ number_format($item->requested, 2) }}</span>
                                </td>
                                
                                <td class="text-end">
                                    <span class="badge bg-info">{{ number_format($item->received, 2) }}</span>
                                </td>
                                
                                <td class="text-end">
                                    <span class="badge bg-primary">{{ number_format($item->dispatched, 2) }}</span>
                                </td>
                                
                                <td class="text-end">
                                    <span class="badge bg-warning">{{ number_format($item->returned, 2) }}</span>
                                </td>
                                
                                <td class="text-end">
                                    @if($item->balance > 0)
                                        <span class="badge bg-success">{{ number_format($item->balance, 2) }}</span>
                                    @else
                                        <span class="badge bg-secondary">0.00</span>
                                    @endif
                                </td>
                                
                                <!-- النسب المئوية -->
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="small fw-bold {{ $item->receipt_rate >= 90 ? 'text-success' : ($item->receipt_rate >= 50 ? 'text-warning' : 'text-danger') }}">
                                            {{ number_format($item->receipt_rate, 1) }}%
                                        </span>
                                        <div class="progress w-100" style="height: 4px;">
                                            <div class="progress-bar bg-info" style="width: {{ min($item->receipt_rate, 100) }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="small fw-bold {{ $item->dispatch_rate >= 90 ? 'text-success' : ($item->dispatch_rate >= 50 ? 'text-warning' : 'text-danger') }}">
                                            {{ number_format($item->dispatch_rate, 1) }}%
                                        </span>
                                        <div class="progress w-100" style="height: 4px;">
                                            <div class="progress-bar bg-primary" style="width: {{ min($item->dispatch_rate, 100) }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                
                                <td class="text-center">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="small fw-bold {{ $item->return_rate <= 5 ? 'text-success' : ($item->return_rate <= 15 ? 'text-warning' : 'text-danger') }}">
                                            {{ number_format($item->return_rate, 1) }}%
                                        </span>
                                        <div class="progress w-100" style="height: 4px;">
                                            <div class="progress-bar bg-warning" style="width: {{ min($item->return_rate, 100) }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- حالة الرصيد -->
                                <td>
                                    <span class="balance-badge balance-{{ $item->balance_class }}">
                                        {{ $item->balance_status }}
                                    </span>
                                    @if($item->balance > 0 && $item->requested > 0)
                                        <br>
                                        <small class="text-muted">
                                            {{ number_format(($item->balance / $item->requested) * 100, 1) }}% من المطلوب
                                        </small>
                                    @endif
                                </td>
                                
                                <!-- تفاصيل -->
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-info" 
                                            onclick="showItemDetails('{{ $filters['group_by'] }}', {{ json_encode($item) }})"
                                            title="عرض التفاصيل">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center py-5 text-muted">
                                    <i class="fas fa-chart-pie fa-2x mb-3"></i>
                                    <br>
                                    لا توجد بيانات لعرضها
                                    @if(!$filters['show_zero_balance'])
                                        <br>
                                        <small class="text-warning">(جرب تفعيل خيار إظهار الأرصدة الصفرية)</small>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    
                    @if(count($summaryData) > 0)
                        <tfoot class="table-dark">
                            <tr>
                                @switch($filters['group_by'])
                                    @case('product')
                                        <td colspan="4" class="text-end"><strong>المجموع:</strong></td>
                                        @break
                                    @case('project_unit')
                                        <td colspan="2" class="text-end"><strong>المجموع:</strong></td>
                                        @break
                                    @case('warehouse')
                                        <td colspan="1" class="text-end"><strong>المجموع:</strong></td>
                                        @break
                                @endswitch
                                
                                <td class="text-end"><strong>{{ number_format(collect($summaryData)->sum('requested'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($summaryData)->sum('received'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($summaryData)->sum('dispatched'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($summaryData)->sum('returned'), 2) }}</strong></td>
                                <td class="text-end"><strong>{{ number_format(collect($summaryData)->sum('balance'), 2) }}</strong></td>
                                <td colspan="4"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            
            <!-- تحليل الرصيد -->
            @if(count($summaryData) > 0)
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white py-2">
                                <h6 class="mb-0"><i class="fas fa-analytics me-2"></i> تحليل توزيع الرصيد</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    @php
                                        $balanceAnalysis = [
                                            'high' => collect($summaryData)->filter(fn($item) => $item->balance_status == 'مرتفع')->count(),
                                            'medium' => collect($summaryData)->filter(fn($item) => $item->balance_status == 'متوسط')->count(),
                                            'low' => collect($summaryData)->filter(fn($item) => $item->balance_status == 'منخفض')->count(),
                                            'very_low' => collect($summaryData)->filter(fn($item) => $item->balance_status == 'شبه منتهي')->count(),
                                            'empty' => collect($summaryData)->filter(fn($item) => $item->balance_status == 'منتهي')->count(),
                                        ];
                                    @endphp
                                    
                                    <div class="col-md-2 text-center">
                                        <div class="display-4 text-success">{{ $balanceAnalysis['high'] }}</div>
                                        <span class="balance-badge balance-high">مرتفع</span>
                                        <small class="d-block text-muted">رصيد > 80%</small>
                                    </div>
                                    
                                    <div class="col-md-2 text-center">
                                        <div class="display-4 text-info">{{ $balanceAnalysis['medium'] }}</div>
                                        <span class="balance-badge balance-medium">متوسط</span>
                                        <small class="d-block text-muted">50% - 80%</small>
                                    </div>
                                    
                                    <div class="col-md-2 text-center">
                                        <div class="display-4 text-warning">{{ $balanceAnalysis['low'] }}</div>
                                        <span class="balance-badge balance-low">منخفض</span>
                                        <small class="d-block text-muted">20% - 50%</small>
                                    </div>
                                    
                                    <div class="col-md-2 text-center">
                                        <div class="display-4 text-danger">{{ $balanceAnalysis['very_low'] }}</div>
                                        <span class="balance-badge balance-very-low">شبه منتهي</span>
                                        <small class="d-block text-muted">1% - 20%</small>
                                    </div>
                                    
                                    <div class="col-md-2 text-center">
                                        <div class="display-4 text-secondary">{{ $balanceAnalysis['empty'] }}</div>
                                        <span class="balance-badge balance-empty">منتهي</span>
                                        <small class="d-block text-muted">0%</small>
                                    </div>
                                    
                                    <div class="col-md-2 text-center">
                                        @php
                                            $totalItems = count($summaryData);
                                            $itemsWithBalance = $balanceAnalysis['high'] + $balanceAnalysis['medium'] + $balanceAnalysis['low'] + $balanceAnalysis['very_low'];
                                            $balancePercentage = $totalItems > 0 ? ($itemsWithBalance / $totalItems) * 100 : 0;
                                        @endphp
                                        <div class="display-4" style="color: #6f42c1;">
                                            {{ number_format($balancePercentage, 1) }}%
                                        </div>
                                        <span class="badge bg-purple">تحتاج إعادة طلب</span>
                                        <small class="d-block text-muted">نسبة ما يحتاج طلب</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
    
    <!-- ملاحظات التقرير -->
    <div class="alert alert-warning mt-4">
        <h6><i class="fas fa-lightbulb me-2"></i> تفسير المؤشرات:</h6>
        <div class="row mt-2">
            <div class="col-md-4">
                <strong>نسبة الاستلام:</strong>
                <ul class="mb-0">
                    <li><span class="text-success">≥ 90%</span> ممتاز</li>
                    <li><span class="text-warning">50% - 90%</span> مقبول</li>
                    <li><span class="text-danger">≤ 50%</span> يحتاج متابعة</li>
                </ul>
            </div>
            <div class="col-md-4">
                <strong>نسبة الإرجاع:</strong>
                <ul class="mb-0">
                    <li><span class="text-success">≤ 5%</span> طبيعي</li>
                    <li><span class="text-warning">5% - 15%</span> مرتفع</li>
                    <li><span class="text-danger">≥ 15%</span> يحتاج تحقيق</li>
                </ul>
            </div>
            <div class="col-md-4">
                <strong>حالة الرصيد:</strong>
                <ul class="mb-0">
                    <li><span class="balance-badge balance-high">مرتفع</span> لا يحتاج طلب</li>
                    <li><span class="balance-badge balance-low">منخفض</span> يحتاج متابعة</li>
                    <li><span class="balance-badge balance-very-low">شبه منتهي</span> طلب عاجل</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- مودال التفاصيل -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="detailsModalTitle">
                    <i class="fas fa-search me-2"></i> تفاصيل الصنف
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsModalBody">
                <!-- سيتم تعبئته بالـ JavaScript -->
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
    $('#summaryTable').DataTable({
        pageLength: 25,
        order: [[5, 'desc']], // الترتيب حسب الرصيد افتراضياً
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/ar.json'
        },
        dom: '<"row"<"col-md-6"l><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>'
    });
    
    // فلترة تلقائية
    $('select[name="group_by"], select[name="warehouse_id"]').on('change', function() {
        $('#filterForm').submit();
    });
    
    // توليد الرسوم البيانية
    generateCharts();
});

function updateGroupBy() {
    // إظهار تحذير إذا كان هناك بيانات غير محفوظة
    if($('#summaryTable tbody tr').length > 0) {
        if(confirm('سيتم إعادة توليد التقرير حسب التجميع الجديد. هل تريد المتابعة؟')) {
            $('#filterForm').submit();
        }
    } else {
        $('#filterForm').submit();
    }
}

function toggleCharts() {
    $('#chartsSection').toggle();
    if($('#chartsSection').is(':visible')) {
        generateCharts();
    }
}

function generateCharts() {
    // بيانات الرصيد
    const balanceCtx = document.getElementById('balanceChart').getContext('2d');
    
    @php
        $topItems = collect($summaryData)->sortByDesc('balance')->take(10);
        $labels = $topItems->pluck(function($item) use ($filters) {
            if($filters['group_by'] == 'product') {
                return $item->name ?? $item->product_name;
            } elseif($filters['group_by'] == 'project_unit') {
                return $item->unit_name;
            } else {
                return $item->name;
            }
        })->toArray();
        
        $balances = $topItems->pluck('balance')->toArray();
        $colors = ['#28a745', '#20c997', '#17a2b8', '#007bff', '#6f42c1', '#e83e8c', '#fd7e14', '#ffc107', '#dc3545', '#6c757d'];
    @endphp
    
    new Chart(balanceCtx, {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [{
                label: 'أعلى 10 أرصدة',
                data: @json($balances),
                backgroundColor: @json($colors),
                borderColor: @json($colors),
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'أعلى 10 أرصدة',
                    font: {
                        size: 14
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'الكمية'
                    }
                }
            }
        }
    });
    
    // بيانات النسب
    const ratesCtx = document.getElementById('ratesChart').getContext('2d');
    
    @php
        $receiptRates = $topItems->pluck('receipt_rate')->toArray();
        $dispatchRates = $topItems->pluck('dispatch_rate')->toArray();
    @endphp
    
    new Chart(ratesCtx, {
        type: 'line',
        data: {
            labels: @json($labels),
            datasets: [
                {
                    label: 'نسبة الاستلام %',
                    data: @json($receiptRates),
                    borderColor: '#17a2b8',
                    backgroundColor: 'rgba(23, 162, 184, 0.1)',
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'نسبة الصرف %',
                    data: @json($dispatchRates),
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    fill: true,
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'مقارنة نسب الأداء',
                    font: {
                        size: 14
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'النسبة المئوية %'
                    }
                }
            }
        }
    });
}

function showItemDetails(groupBy, itemData) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    const title = document.getElementById('detailsModalTitle');
    const body = document.getElementById('detailsModalBody');
    
    // تحديد العنوان حسب نوع المجموعة
    switch(groupBy) {
        case 'product':
            title.innerHTML = `<i class="fas fa-box me-2"></i> تفاصيل الصنف: ${itemData.name || itemData.product_name}`;
            break;
        case 'project_unit':
            title.innerHTML = `<i class="fas fa-building me-2"></i> تفاصيل الوحدة: ${itemData.unit_name}`;
            break;
        case 'warehouse':
            title.innerHTML = `<i class="fas fa-warehouse me-2"></i> تفاصيل المخزن: ${itemData.name}`;
            break;
    }
    
    // بناء محتوى المودال
    let content = `
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-light">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>المطلوب:</strong>
                            <div class="h4 text-secondary">${parseFloat(itemData.requested).toFixed(2)}</div>
                        </div>
                        <div class="col-md-3">
                            <strong>المستلم:</strong>
                            <div class="h4 text-info">${parseFloat(itemData.received).toFixed(2)}</div>
                        </div>
                        <div class="col-md-3">
                            <strong>المصروف:</strong>
                            <div class="h4 text-primary">${parseFloat(itemData.dispatched).toFixed(2)}</div>
                        </div>
                        <div class="col-md-3">
                            <strong>الرصيد:</strong>
                            <div class="h4 ${itemData.balance > 0 ? 'text-success' : 'text-secondary'}">
                                ${parseFloat(itemData.balance).toFixed(2)}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-truck-loading me-2"></i> مؤشرات الأداء</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>نسبة الاستلام:</strong>
                            <div class="d-flex align-items-center">
                                <div class="progress flex-grow-1 me-2">
                                    <div class="progress-bar bg-info" style="width: ${Math.min(itemData.receipt_rate, 100)}%"></div>
                                </div>
                                <span class="fw-bold">${parseFloat(itemData.receipt_rate).toFixed(1)}%</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <strong>نسبة الصرف:</strong>
                            <div class="d-flex align-items-center">
                                <div class="progress flex-grow-1 me-2">
                                    <div class="progress-bar bg-primary" style="width: ${Math.min(itemData.dispatch_rate, 100)}%"></div>
                                </div>
                                <span class="fw-bold">${parseFloat(itemData.dispatch_rate).toFixed(1)}%</span>
                            </div>
                        </div>
                        
                        <div>
                            <strong>نسبة الإرجاع:</strong>
                            <div class="d-flex align-items-center">
                                <div class="progress flex-grow-1 me-2">
                                    <div class="progress-bar bg-warning" style="width: ${Math.min(itemData.return_rate, 100)}%"></div>
                                </div>
                                <span class="fw-bold">${parseFloat(itemData.return_rate).toFixed(1)}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i> التوزيع النسبي</h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="itemChart" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <h6 class="mb-0"><i class="fas fa-clipboard-list me-2"></i> توصيات</h6>
                    </div>
                    <div class="card-body">
                        <ul class="mb-0">
    `;
    
    // إضافة توصيات بناءً على البيانات
    if(itemData.receipt_rate < 50) {
        content += `<li class="text-danger">⚠️ <strong>تحذير:</strong> نسبة الاستلام منخفضة جداً (${parseFloat(itemData.receipt_rate).toFixed(1)}%)</li>`;
    }
    
    if(itemData.return_rate > 15) {
        content += `<li class="text-danger">⚠️ <strong>تحذير:</strong> نسبة الإرجاع مرتفعة جداً (${parseFloat(itemData.return_rate).toFixed(1)}%)</li>`;
    }
    
    if(itemData.balance_status === 'شبه منتهي' || itemData.balance_status === 'منتهي') {
        content += `<li class="text-danger">🚨 <strong>عاجل:</strong> الرصيد ${itemData.balance_status}، يلزم إعادة طلب</li>`;
    } else if(itemData.balance_status === 'منخفض') {
        content += `<li class="text-warning">⚠️ <strong>تنبيه:</strong> الرصيد منخفض، يلزم متابعة</li>`;
    }
    
    content += `
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    body.innerHTML = content;
    
    // رسم مخطط دائري للكميات
    setTimeout(() => {
        const ctx = document.getElementById('itemChart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['مستلم', 'مصروف', 'مرتجع', 'رصيد'],
                datasets: [{
                    data: [
                        parseFloat(itemData.received),
                        parseFloat(itemData.dispatched),
                        parseFloat(itemData.returned),
                        parseFloat(itemData.balance)
                    ],
                    backgroundColor: [
                        '#17a2b8',
                        '#007bff',
                        '#ffc107',
                        '#28a745'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        rtl: true
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const total = itemData.requested;
                                const percentage = total > 0 ? (value / total * 100).toFixed(1) : 0;
                                return `${context.label}: ${value.toFixed(2)} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }, 100);
    
    modal.show();
}
</script>
@endsection