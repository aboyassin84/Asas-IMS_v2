@extends('layouts.app')
@section('title', 'تقرير مقارونة سعر التكلفة')
@section('content')
<div class="container-fluid">
    <div class="col-lg-12 col-md-12 mx-auto">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark">
                <h4 class="mb-0">📊 تقرير أسعار الأصناف</h4>
                <small class="d-block mt-1">مقارنة سعر الشراء الحالي مع آخر سعر شراء (للأصناف التي لها رصيد)</small>
            </div>
            <div class="card-body">
                @include('partials.alerts')
                
                <!-- ✅ الفلاتر -->
                <div class="row mb-4 g-2">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">📋 المشروع</label>
                        <select id="projectFilter" class="form-select">
                            <option value="all" {{ $projectName == 'all' ? 'selected' : '' }}>📦 جميع المشاريع</option>
                            @foreach($projects as $project)
                                <option value="{{ $project }}" {{ $projectName == $project ? 'selected' : '' }}>
                                    {{ $project }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold">📌 الحالة</label>
                        <select id="statusFilter" class="form-select">
                            <option value="active" {{ $statusFilter == 'active' ? 'selected' : '' }}>✅ نشط</option>
                            <option value="inactive" {{ $statusFilter == 'inactive' ? 'selected' : '' }}>❌ غير نشط</option>
                            <option value="all" {{ $statusFilter == 'all' ? 'selected' : '' }}>📋 الكل</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label fw-bold">🏷️ النوع</label>
                        <select id="commodityFilter" class="form-select">
                            <option value="all" {{ $commodityFilter == 'all' ? 'selected' : '' }}>📦 الكل</option>
                            <option value="commodity" {{ $commodityFilter == 'commodity' ? 'selected' : '' }}>🏷️ سلعي</option>
                            <option value="non_commodity" {{ $commodityFilter == 'non_commodity' ? 'selected' : '' }}>🔧 غير سلعي</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="{{ route('products.price.report') }}" class="btn btn-warning w-100">
                            🧹 مسح الفلاتر
                        </a>
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button onclick="window.print()" class="btn btn-secondary flex-grow-1">
                            🖨️ طباعة
                        </button>
                        <button id="exportExcelBtn" class="btn btn-success flex-grow-1">
                            📊 Excel
                        </button>
                    </div>
                </div>
                
                <!-- ✅ الإحصائيات -->
                <div class="row mb-4 g-2">
                    <div class="col-md-2">
                        <div class="card bg-primary text-white text-center p-2">
                            <h5 class="mb-0">{{ $stats['total_products'] }}</h5>
                            <small>إجمالي الأصناف</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-info text-white text-center p-2">
                            <h5 class="mb-0">{{ $stats['with_history'] }}</h5>
                            <small>لها سجل شراء</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white text-center p-2">
                            <h5 class="mb-0">{{ $stats['without_history'] }}</h5>
                            <small>بدون سجل شراء</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-dark text-center p-2">
                            <h5 class="mb-0">{{ $stats['zero_avg'] }}</h5>
                            <small>⚠️ سعر شراء = صفر</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-danger text-white text-center p-2">
                            <h5 class="mb-0">{{ $stats['zero_last'] }}</h5>
                            <small>❌ آخر سعر = صفر</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white text-center p-2">
                            <h5 class="mb-0">{{ $stats['increased'] }}</h5>
                            <small>⬆ سعر ارتفع</small>
                        </div>
                    </div>
                </div>
                
                <!-- ✅ التبويبات (Tabs) مع الأعداد الصحيحة -->
                <ul class="nav nav-tabs nav-fill mb-4" id="reportTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'all'])) }}" 
                           class="nav-link {{ $tabFilter == 'all' ? 'active' : '' }}">
                            📊 الكل <span class="badge bg-secondary">{{ $stats['total_products'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'zero_last'])) }}" 
                           class="nav-link {{ $tabFilter == 'zero_last' ? 'active' : '' }}">
                            ❌ آخر سعر صفر <span class="badge bg-danger">{{ $stats['zero_last'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'zero_avg'])) }}" 
                           class="nav-link {{ $tabFilter == 'zero_avg' ? 'active' : '' }}">
                            ⚠️ سعر شراء صفر <span class="badge bg-warning">{{ $stats['zero_avg'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'increased'])) }}" 
                           class="nav-link {{ $tabFilter == 'increased' ? 'active' : '' }}">
                            ⬆ زيادة فقط <span class="badge bg-success">{{ $stats['increased'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'decreased'])) }}" 
                           class="nav-link {{ $tabFilter == 'decreased' ? 'active' : '' }}">
                            ⬇ نقصان فقط <span class="badge bg-danger">{{ $stats['decreased'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'no_change'])) }}" 
                           class="nav-link {{ $tabFilter == 'no_change' ? 'active' : '' }}">
                            ➖ لا يوجد فرق <span class="badge bg-secondary">{{ $stats['no_change'] }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a href="?{{ http_build_query(array_merge(request()->query(), ['tab' => 'no_history'])) }}" 
                           class="nav-link {{ $tabFilter == 'no_history' ? 'active' : '' }}">
                            🚫 لا يوجد سجل شراء <span class="badge bg-dark">{{ $stats['without_history'] }}</span>
                        </a>
                    </li>
                </ul>
                
                <!-- ✅ الجدول -->
                <div class="table-responsive">
                    <table id="priceReportTable" class="table table-bordered table-striped text-center">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">اسم الصنف</th>
                                <th class="text-center">الفئة</th>
                                <th class="text-center">الوحدة</th>
                                <th class="text-center">سعر التكلفة الحالي</th>
                                <th class="text-center">آخر سعر شراء</th>
                                <th class="text-center">رقم الفاتورة</th>
                                <th class="text-center">تاريخ الشراء</th>
                                <th class="text-center">الرصيد الكلي</th>
                                <th class="text-center">الفرق</th>
                                <th class="text-center">نسبة التغير</th>
                                <th class="text-center">الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($filteredProducts as $index => $item)
                                @php
                                    $product = $item['product'];
                                    $difference = $item['difference'];
                                    $percent = $item['difference_percent'];
                                    $hasHistory = $item['has_purchase_history'];
                                    $source = $item['source'];
                                    $documentNumber = $item['document_number'];
                                    $category = $item['category'];
                                    $currentPrice = $item['current_price'];
                                    $lastPrice = $item['last_price'];
                                    
                                    // ✅ حساب الرصيد الكلي
                                    $totalStock = $product->warehouseStocks->sum('stock') ?? 0;
                                    
                                    // تحديد لون المصدر
                                    $sourceBadge = '';
                                    if ($source === 'إذن استلام') {
                                        $sourceBadge = '<span class="badge bg-primary">📋 إذن استلام</span>';
                                    } elseif ($source === 'فاتورة شراء') {
                                        $sourceBadge = '<span class="badge bg-warning text-dark">🧾 فاتورة شراء</span>';
                                    } else {
                                        $sourceBadge = '<span class="badge bg-secondary">-</span>';
                                    }
                                    
                                    // تحديد لون الفرق
                                    $diffClass = '';
                                    $diffIcon = '';
                                    if ($difference > 0) {
                                        $diffClass = 'text-danger';
                                    } elseif ($difference < 0) {
                                        $diffClass = 'text-success';
                                    } else {
                                        $diffClass = 'text-secondary';
                                    }
                                    
                                    // حالة السعر
                                    $statusBadge = '';
                                    if (!$hasHistory) {
                                        $statusBadge = '<span class="badge bg-dark">🚫 لا يوجد سجل</span>';
                                    } elseif ($category === 'zero_avg') {
                                        $statusBadge = '<span class="badge bg-warning text-dark">⚠️ سعر شراء صفر</span>';
                                    } elseif ($category === 'zero_last') {
                                        $statusBadge = '<span class="badge bg-danger">❌ آخر سعر صفر</span>';
                                    } elseif ($difference > 0) {
                                        $statusBadge = '<span class="badge bg-success">⬆ ارتفع السعر</span>';
                                    } elseif ($difference < 0) {
                                        $statusBadge = '<span class="badge bg-danger">⬇ انخفض السعر</span>';
                                    } else {
                                        $statusBadge = '<span class="badge bg-secondary">➖ ثابت</span>';
                                    }
                                    
                                    // إضافة صف مميز للحالات الخاصة
                                    $rowClass = '';
                                    if ($category === 'zero_avg') {
                                        $rowClass = 'table-warning';
                                    } elseif ($category === 'zero_last') {
                                        $rowClass = 'table-danger';
                                    } elseif (!$hasHistory) {
                                        $rowClass = 'table-secondary';
                                    }
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="text-end">{{ $product->name }}
                                    <br><br>
                                    {{ $product->id }}
                                    </td>
                                    <td>{{ $product->category->name ?? '-' }}</td>
                                    <td>{{ $product->unit ?? '-' }}</td>
                                    <td>
                                        <strong>
                                            @if($currentPrice == 0)
                                                <span class="text-warning">{{ number_format($currentPrice, 3) }}</span>
                                            @else
                                                {{ number_format($currentPrice, 3) }}
                                            @endif
                                        </strong>
                                    </td>
                                    <td>
                                        @if($hasHistory)
                                            <strong>
                                                @if($lastPrice == 0)
                                                    <span class="text-danger">{{ number_format($lastPrice, 3) }}</span>
                                                @else
                                                    {{ number_format($lastPrice, 3) }}
                                                @endif
                                            </strong>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($hasHistory && $documentNumber)
                                            <span class="badge bg-dark">{{ $documentNumber }}
                                            </span>
                                            <br><br>
                                            {!! $sourceBadge !!}
                                            
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($hasHistory && $item['last_date'])
                                            {{ \Carbon\Carbon::parse($item['last_date'])->format('Y-m-d') }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                   
                                    <td>
                                        <strong class="text-primary">
                                            {{ number_format($totalStock, 2) }}
                                        </strong>
                                    </td>
                                    <td class="{{ $diffClass }} fw-bold">
                                        {{ $hasHistory ? number_format($difference, 3) : '-' }}
                                        {{ $diffIcon }}
                                    </td>
                                    <td>
                                        @if($hasHistory)
                                            <span class="{{ $diffClass }}">
                                                {{ $percent > 0 ? '+' : '' }}{{ number_format($percent, 2) }}%
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{!! $statusBadge !!}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="14" class="text-center text-muted py-4">
                                        لا توجد أصناف متطابقة مع الفلاتر المحددة
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <!-- عرض عدد النتائج -->
                <div class="mt-2 text-muted">
                    <small>عرض {{ $filteredProducts->count() }} من {{ $stats['total_products'] }} صنف</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ✅ Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

<script>
$(document).ready(function() {
    // ✅ تهيئة DataTables
    $('#priceReportTable').DataTable({
        "pageLength": 100,
        "lengthMenu": [[10, 25, 50, 100, 250, -1], [10, 25, 50, 100, 250, "الكل"]],
        "language": {
            "lengthMenu": "عرض _MENU_ بالصفحة",
            "zeroRecords": "لا توجد سجلات متاحة",
            "info": "عرض _START_ إلى _END_ من _TOTAL_ سجل",
            "infoEmpty": "لا توجد سجلات متاحة",
            "infoFiltered": "",
            "paginate": {
                "first": "الأولى",
                "last": "الأخيرة",
                "next": "التالية",
                "previous": "السابقة"
            },
            "search": "بحث:"
        },
        "dom": '<"top-bar d-flex justify-content-between align-items-center mb-3"lfB>rt<"bottom-bar d-flex justify-content-between align-items-center mt-3"ip>',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '📊 تصدير Excel',
                exportOptions: { columns: ':visible' }
            },
            {
                extend: 'print',
                text: '🖨️ طباعة',
                exportOptions: { columns: ':visible' }
            }
        ],
        "order": [[0, 'asc']]
    });
    
    // ✅ فلتر المشروع
    $('#projectFilter').on('change', function() {
        applyFilters();
    });
    
    // ✅ فلتر الحالة
    $('#statusFilter').on('change', function() {
        applyFilters();
    });
    
    // ✅ فلتر السلعي/غير السلعي
    $('#commodityFilter').on('change', function() {
        applyFilters();
    });
    
    function applyFilters() {
        const project = $('#projectFilter').val();
        const status = $('#statusFilter').val();
        const commodity = $('#commodityFilter').val();
        const tab = '{{ $tabFilter }}';
        
        let url = '{{ route("products.price.report") }}?';
        url += 'project_name=' + project;
        url += '&status=' + status;
        url += '&commodity=' + commodity;
        url += '&tab=' + tab;
        
        window.location.href = url;
    }
    
    // ✅ تصدير Excel
    $('#exportExcelBtn').on('click', function() {
        $('.buttons-excel').click();
    });
});
</script>

<style>
    .table-secondary td {
        opacity: 0.7;
    }
    .table-warning td {
        background-color: #fff3cd !important;
    }
    .table-danger td {
        background-color: #f8d7da !important;
    }
    .dataTables_filter input {
        margin-right: 10px;
    }
    .card.bg-primary, .card.bg-info, .card.bg-secondary, .card.bg-success, .card.bg-danger, .card.bg-warning {
        border-radius: 10px;
    }
    .card.bg-warning {
        color: #212529 !important;
    }
    .nav-tabs .nav-link {
        font-weight: bold;
        color: #495057;
    }
    .nav-tabs .nav-link.active {
        color: #0d6efd;
        background-color: #e7f1ff;
        border-color: #0d6efd #0d6efd #fff;
    }
    .nav-tabs .nav-link .badge {
        margin-right: 5px;
    }
    @media print {
        .btn, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dataTables_buttons, .nav-tabs {
            display: none !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }
        .table {
            font-size: 12px !important;
        }
        .badge {
            border: 1px solid #ccc !important;
        }
    }
</style>
@endsection