@extends('layouts.app')
@section('title', 'تقرير صافي استهلاك الوحدات')
@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">📊 تقرير صافي استهلاك الوحدات</h4>
                <small class="opacity-75">تحليل استهلاك المواد لكل وحدة</small>
            </div>
            <div>
                <a href="{{ route('stock_movements.index') }}" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-right"></i> العودة للحركات
                </a>
            </div>
        </div>
        
        <div class="card-body">
            <!-- فلترة التقرير -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i>فلترة التقرير</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('stock_movements.unit-consumption-report') }}" id="filterForm">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label"><strong>المخزن:</strong></label>
                                <select name="warehouse_id" id="warehouseFilter" class="form-control" onchange="this.form.submit()">
                                    <option value="">اختر المخزن</option>
                                    @foreach($userWarehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" 
                                            {{ $warehouseId == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label"><strong>الوحدة:</strong></label>
                                <select name="project_unit_id" class="form-control" {{ !$warehouseId ? 'disabled' : '' }}>
                                    <option value="">جميع الوحدات</option>
                                    @if($warehouseId && $availableUnits->count() > 0)
                                        @foreach($availableUnits as $unit)
                                            <option value="{{ $unit->id }}" 
                                                {{ $projectUnitId == $unit->id ? 'selected' : '' }}>
                                                {{ $unit->unit_name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                @if(!$warehouseId)
                                    <small class="text-muted">اختر المخزن أولاً</small>
                                @endif
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label"><strong>القسم:</strong></label>
                                <select name="category_id" class="form-control">
                                    <option value="">جميع الأقسام</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" 
                                            {{ $categoryId == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label"><strong>من تاريخ:</strong></label>
                                <input type="date" name="from_date" class="form-control" value="{{ $fromDate }}">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label"><strong>إلى تاريخ:</strong></label>
                                <input type="date" name="to_date" class="form-control" value="{{ $toDate }}">
                            </div>
                            
                            <div class="col-md-12 mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> تطبيق الفلترة
                                </button>
                                <a href="{{ route('stock_movements.unit-consumption-report') }}" class="btn btn-secondary">
                                    <i class="fas fa-redo me-1"></i> إعادة تعيين
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- عرض البيانات -->
            @if(!empty($unitReports) && count($unitReports) > 0)
                <!-- ملخص الإجماليات -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center p-3">
                                <h5 class="mb-1">عدد الوحدات</h5>
                                <h2 class="mb-0">{{ $totalSummary['units_count'] ?? 0 }}</h2>
                                <small class="opacity-75">وحدة</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center p-3">
                                <h5 class="mb-1">الكمية الصافية</h5>
                                <h2 class="mb-0">{{ number_format($totalSummary['total_quantity'] ?? 0, 3) }}</h2>
                                <small class="opacity-75">وحدة قياس</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center p-3">
                                <h5 class="mb-1">التكلفة الإجمالية</h5>
                                <h2 class="mb-0">{{ number_format($totalSummary['total_cost'] ?? 0, 3) }} LYD</h2>
                                <small class="opacity-75">دينار ليبي</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center p-3">
                                <h5 class="mb-1">الحركات</h5>
                                <h2 class="mb-0">{{ $totalSummary['movements_count'] ?? 0 }}</h2>
                                <small class="opacity-75">حركة صرف ومرتجع</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- تقرير الوحدات -->
                @foreach($unitReports as $index => $unit)
                <div class="card mb-4">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <span class="badge bg-primary me-2">{{ $index + 1 }}</span>
                                <strong>{{ $unit['unit_name'] }}</strong>
                                <small class="text-muted ms-2">({{ $unit['warehouse_name'] }})</small>
                            </h5>
                        </div>
                        <div>
                            <span class="badge bg-info me-2">{{ $unit['products_count'] }} منتج</span>
                            <span class="badge bg-success me-2">{{ number_format($unit['total_quantity'], 3) }} كمية</span>
                            <span class="badge bg-primary">{{ number_format($unit['total_cost'], 3) }} LYD</span>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="25%">الصنف</th>
                                        <th width="10%">الكود</th>
                                        <th width="10%">القسم</th>
                                        <th width="10%">الوحدة</th>
                                        <th width="10%">سعر الشراء</th>
                                        <th width="10%">الصافي</th>
                                        <th width="15%">التكلفة</th>
                                        <th width="5%">الحركات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($unit['products'] as $pIndex => $product)
                                    <tr>
                                        <td>{{ $pIndex + 1 }}</td>
                                        <td>
                                            <strong>{{ $product['product_name'] }}</strong>
                                           
                                            
                                        </td>
                                        <td>{{ $product['product_code'][0] ?? '' }}</td>
                                        <td>{{ $product['category_name'] }}</td>
                                        <td>{{ $product['unit'] }}</td>
                                        <td class="text-end">{{ number_format($product['purchase_price'], 3) }} LYD</td>
                                        <td class="text-end">
                                            @if($product['net_quantity'] > 0)
                                                <span class="badge bg-success">{{ number_format($product['net_quantity'], 3) }}</span>
                                            @elseif($product['net_quantity'] < 0)
                                                <span class="badge bg-danger">{{ number_format($product['net_quantity'], 3) }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ number_format($product['net_quantity'], 3) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <strong class="text-primary">{{ number_format($product['total_cost'], 3) }} LYD</strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info">{{ $product['movements_count'] }}</span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="5" class="text-end">إجمالي الوحدة:</th>
                                        <th class="text-end">-</th>
                                        <th class="text-end">{{ number_format($unit['total_quantity'], 3) }}</th>
                                        <th class="text-end">{{ number_format($unit['total_cost'], 3) }} LYD</th>
                                        <th class="text-center">-</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                @endforeach
                
                <!-- ملخص عام -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>ملخص عام للتقرير</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <th width="50%">عدد الوحدات</th>
                                            <td class="text-end">{{ $totalSummary['units_count'] }} وحدة</td>
                                        </tr>
                                        <tr>
                                            <th>إجمالي المنتجات المختلفة</th>
                                            <td class="text-end">{{ $totalSummary['products_count'] }} منتج</td>
                                        </tr>
                                        <tr>
                                            <th>متوسط التكلفة للوحدة</th>
                                            <td class="text-end">
                                                @if($totalSummary['units_count'] > 0)
                                                    {{ number_format($totalSummary['total_cost'] / $totalSummary['units_count'], 3) }} LYD
                                                @else
                                                    0 LYD
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tbody>
                                        <tr>
                                            <th width="50%">إجمالي الكمية الصافية</th>
                                            <td class="text-end">{{ number_format($totalSummary['total_quantity'], 3) }}</td>
                                        </tr>
                                        <tr>
                                            <th>إجمالي التكلفة الكلية</th>
                                            <td class="text-end text-primary">
                                                <strong>{{ number_format($totalSummary['total_cost'], 3) }} LYD</strong>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>الفترة الزمنية</th>
                                            <td class="text-end">{{ $fromDate }} إلى {{ $toDate }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
            @else
                <!-- رسالة عدم وجود بيانات -->
                <div class="alert alert-info text-center">
                    <h5><i class="fas fa-info-circle me-2"></i>لا توجد بيانات للعرض</h5>
                    <p class="mb-0">
                        لم يتم العثور على حركات صرف للوحدات بناءً على الفلاتر المحددة.
                        @if($warehouseId)
                            <br><small>المخزن المحدد: {{ \App\Models\Warehouse::find($warehouseId)->name ?? 'غير محدد' }}</small>
                        @endif
                        @if($projectUnitId)
                            <br><small>الوحدة المحددة: {{ \App\Models\ProjectUnit::find($projectUnitId)->unit_name ?? 'غير محدد' }}</small>
                        @endif
                    </p>
                    
                    <div class="mt-3 text-start">
                        <strong>نصائح:</strong>
                        <ul class="mb-0">
                            <li>تأكد من وجود حركات صرف للوحدات في الفترة المحددة</li>
                            <li>جرب توسيع نطاق التاريخ (اختر فترة أطول)</li>
                            <li>تأكد من اختيار مخزن يحتوي على وحدات نشطة</li>
                            <li>تحقق من أن حركات الصرف مسجلة في جدول stock_movements</li>
                        </ul>
                    </div>
                </div>
            @endif
        </div>
        
        <!-- التذييل -->
        <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        تاريخ التقرير: {{ now()->format('Y-m-d H:i') }}
                    </small>
                </div>
                <div>
                    <button class="btn btn-success" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> طباعة التقرير
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// تفعيل/تعطيل اختيار الوحدة بناءً على المخزن
document.getElementById('warehouseFilter').addEventListener('change', function() {
    const unitSelect = document.querySelector('select[name="project_unit_id"]');
    if (this.value) {
        unitSelect.disabled = false;
    } else {
        unitSelect.disabled = true;
        unitSelect.innerHTML = '<option value="">جميع الوحدات</option>';
    }
});

// طباعة التقرير
function printReport() {
    window.print();
}
</script>

<style>
@media print {
    .card-header, .card-footer, .btn, .form-control, .alert {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .table th {
        background-color: #f8f9fa !important;
        color: #000 !important;
        border: 1px solid #dee2e6 !important;
    }
    
    h4, h5 {
        color: #000 !important;
    }
}

.card {
    margin-bottom: 20px;
    border-width: 2px;
}

.table th {
    font-size: 0.9rem;
    padding: 8px;
}

.table td {
    font-size: 0.9rem;
    padding: 8px;
    vertical-align: middle;
}

.badge {
    font-size: 0.8rem;
    padding: 4px 8px;
}
</style>
@endsection