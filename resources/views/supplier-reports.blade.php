{{-- resources/views/reports.blade.php --}}
@extends('layouts.app')

@section('title', 'تقرير شامل بكل التعديلات')

@section('styles')
<style>
    .old-value {
        background-color: #f8d7da;
        color: #721c24;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 0.9em;
        display: inline-block;
    }
    .new-value {
        background-color: #d4edda;
        color: #155724;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 0.9em;
        display: inline-block;
    }
    .field-name {
        font-weight: bold;
        color: #495057;
    }
    .arrow-icon {
        color: #6c757d;
        font-size: 1.2em;
        margin: 0 10px;
    }
    .change-row {
        transition: all 0.3s ease;
    }
    .change-row:hover {
        background-color: #f8f9fa;
    }
    .filter-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 30px;
        color: white;
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-primary shadow-lg border-0">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <h1 class="text-white mb-2">
                                <i class="fas fa-history me-2"></i>
                                تقرير شامل لتعديلات الموردين
                            </h1>
                            <p class="text-white opacity-8 mb-0">
                                آخر تحديث: {{ now()->format('Y-m-d H:i:s') }}
                            </p>
                        </div>
                        <div class="col-lg-4">
                            <div class="d-flex justify-content-end">
                                <a href="{{ route('suppliers.index') }}" class="btn btn-light me-2">
                                    <i class="fas fa-arrow-right me-1"></i>
                                    رجوع
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="filter-section mb-4">
        <div class="row">
            <div class="col-md-3">
                <label class="text-white mb-2"><i class="fas fa-calendar me-1"></i> من تاريخ</label>
                <input type="date" id="fromDate" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="text-white mb-2"><i class="fas fa-calendar me-1"></i> إلى تاريخ</label>
                <input type="date" id="toDate" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="text-white mb-2"><i class="fas fa-user me-1"></i> المستخدم</label>
                <select id="userFilter" class="form-control">
                    <option value="">الكل</option>
                    @php
                        $users = collect($allLogs)->pluck('user')->unique();
                    @endphp
                    @foreach($users as $user)
                        <option value="{{ $user }}">{{ $user }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="text-white mb-2"><i class="fas fa-filter me-1"></i> نوع العملية</label>
                <select id="actionFilter" class="form-control">
                    <option value="">الكل</option>
                    <option value="إضافة">إضافة</option>
                    <option value="تعديل">تعديل</option>
                    <option value="حذف">حذف</option>
                    <option value="استرجاع">استرجاع</option>
                </select>
            </div>
        </div>
    </div>

    @if(empty($allLogs))
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-info-circle fa-3x mb-3"></i>
            <h4>لا يوجد تعديلات حتى الآن</h4>
        </div>
    @else
        {{-- Statistics Cards --}}
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white text-uppercase mb-2">إجمالي العمليات</h6>
                                <h2 class="mb-0">{{ count($allLogs) }}</h2>
                            </div>
                            <i class="fas fa-chart-bar fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white text-uppercase mb-2">إضافات</h6>
                                <h2 class="mb-0">{{ collect($allLogs)->where('action','إضافة')->count() }}</h2>
                            </div>
                            <i class="fas fa-plus-circle fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-warning text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white text-uppercase mb-2">تعديلات</h6>
                                <h2 class="mb-0">{{ collect($allLogs)->where('action','تعديل')->count() }}</h2>
                            </div>
                            <i class="fas fa-edit fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-danger text-white h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white text-uppercase mb-2">حذف</h6>
                                <h2 class="mb-0">{{ collect($allLogs)->where('action','حذف')->count() }}</h2>
                            </div>
                            <i class="fas fa-trash fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Detailed Report Table --}}
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0">
                    <i class="fas fa-list-alt me-2"></i>
                    تفاصيل التعديلات
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0 DataTable" id="reportTable">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">التاريخ</th>
                                <th class="text-center">المورد</th>
                                <th class="text-center">المستخدم</th>
                                <th class="text-center">العملية</th>
                                <th class="text-center">الحقل</th>
                                <th class="text-center">القيمة القديمة</th>
                                <th class="text-center">القيمة الجديدة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allLogs as $index => $log)
                                @php
                                    // Parse التعديلات
                                    if($log['action'] == 'تعديل' && isset($log['details'])) {
                                        $details = $log['details'];
                                        $changes = [];
                                        
                                        // تقسيم التفاصيل إلى أجزاء
                                        $parts = explode(' | ', $details);
                                        foreach($parts as $part) {
                                            if(preg_match('/([^:]+):\s*([^←]+)\s*←\s*(.+)/u', $part, $matches)) {
                                                $changes[] = [
                                                    'field' => trim($matches[1]),
                                                    'old' => trim($matches[2]),
                                                    'new' => trim($matches[3])
                                                ];
                                            }
                                        }
                                    } else {
                                        $changes = [];
                                    }
                                @endphp
                                
                                @if($log['action'] == 'تعديل' && count($changes) > 0)
                                    {{-- عرض كل تغيير في صف منفصل --}}
                                    @foreach($changes as $change)
                                        <tr class="change-row">
                                            <td class="text-center align-middle">{{ $index + 1 }}</td>
                                            <td class="text-center align-middle">{{ $log['date'] }}</td>
                                            <td class="align-middle">
                                                <a href="{{ route('suppliers.show', $log['supplier_id']) }}" class="fw-bold text-primary">
                                                    {{ $log['supplier_name'] }}
                                                </a>
                                            </td>
                                            <td class="align-middle">
                                                <i class="fas fa-user-circle me-1"></i>
                                                {{ $log['user'] }}
                                            </td>
                                            <td class="text-center align-middle">
                                                <span class="badge bg-warning rounded-pill px-3 py-2">
                                                    <i class="fas fa-edit me-1"></i> تعديل
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <span class="field-name">{{ $change['field'] }}</span>
                                            </td>
                                            <td class="align-middle">
                                                <span class="old-value">{{ $change['old'] }}</span>
                                            </td>
                                            <td class="align-middle">
                                                <span class="new-value">{{ $change['new'] }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    {{-- عرض العمليات الأخرى (إضافة/حذف/استرجاع) --}}
                                    <tr>
                                        <td class="text-center align-middle">{{ $index + 1 }}</td>
                                        <td class="text-center align-middle">{{ $log['date'] }}</td>
                                        <td class="align-middle">
                                            <a href="{{ route('suppliers.show', $log['supplier_id']) }}" class="fw-bold text-primary">
                                                {{ $log['supplier_name'] }}
                                            </a>
                                        </td>
                                        <td class="align-middle">
                                            <i class="fas fa-user-circle me-1"></i>
                                            {{ $log['user'] }}
                                        </td>
                                        <td class="text-center align-middle">
                                            @if($log['action'] == 'إضافة')
                                                <span class="badge bg-success rounded-pill px-3 py-2">
                                                    <i class="fas fa-plus-circle me-1"></i> إضافة
                                                </span>
                                            @elseif($log['action'] == 'حذف')
                                                <span class="badge bg-danger rounded-pill px-3 py-2">
                                                    <i class="fas fa-trash me-1"></i> حذف
                                                </span>
                                            @elseif($log['action'] == 'استرجاع')
                                                <span class="badge bg-info rounded-pill px-3 py-2">
                                                    <i class="fas fa-undo me-1"></i> استرجاع
                                                </span>
                                            @endif
                                        </td>
                                        <td colspan="3" class="text-center text-muted">
                                            <em>{{ $log['details'] }}</em>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Filter functionality
    $('#fromDate, #toDate, #userFilter, #actionFilter').on('change', function() {
        var fromDate = $('#fromDate').val();
        var toDate = $('#toDate').val();
        var user = $('#userFilter').val();
        var action = $('#actionFilter').val();
        
        $('#reportTable tbody tr').each(function() {
            var show = true;
            var date = $(this).find('td:eq(1)').text().split(' ')[0];
            var rowUser = $(this).find('td:eq(3)').text().trim();
            var rowAction = $(this).find('td:eq(4)').text().trim();
            
            if(fromDate && date < fromDate) show = false;
            if(toDate && date > toDate) show = false;
            if(user && rowUser !== user) show = false;
            if(action && !rowAction.includes(action)) show = false;
            
            $(this).toggle(show);
        });
    });
});
</script>
@endsection