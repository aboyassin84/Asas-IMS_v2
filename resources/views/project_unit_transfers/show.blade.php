@extends('layouts.app')

@section('title', 'تحويل بين وحدات - ' . $transfer->id)

@section('content')
<div class="container-fluid">
    <div class="card shadow-lg">
        <!-- ====== الهيدر ====== -->
        <div class="card-header bg-primary text-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1"><i class="fas fa-exchange-alt me-2"></i> تحويل بين وحدات</h4>
                    <h6 class="mb-0">
                        <i class="fas fa-hashtag me-1"></i> رقم التحويل: #{{ str_pad($transfer->id, 5, '0', STR_PAD_LEFT) }}
                    </h6>
                </div>
                <div class="d-flex gap-2">
                    <button onclick="window.print()" class="btn btn-light btn-sm">
                        <i class="fas fa-print me-1"></i> طباعة
                    </button>
                    <a href="{{ route('project-unit-transfers.index') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-right"></i> العودة
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <!-- ========== معلومات موجزة ========== -->
            <div class="row mb-4">
                <!-- الصنف -->
                <div class="col-md-3">
                    <div class="card border-primary h-100">
                        <div class="card-body">
                            <h6 class="text-primary mb-2"><i class="fas fa-cube me-2"></i> الصنف</h6>
                            <h5 class="mb-2">{{ optional($transfer->product)->name ?? 'غير محدد' }}</h5>
                            <div class="text-muted small">
                                <div>الكود: {{ optional($transfer->product)->barcodes[0] ?? '---' }}</div>
                                <div>الوحدة: {{ optional($transfer->product)->unit ?? 'قطعة' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الكمية -->
                <div class="col-md-3">
                    <div class="card border-info h-100">
                        <div class="card-body text-center">
                            <h6 class="text-info mb-2"><i class="fas fa-balance-scale me-2"></i> الكمية الإجمالية</h6>
                            <h1 class="text-info mb-0 display-6">{{ number_format($transfer->quantity, 3) }}</h1>
                            <small class="text-muted">{{ optional($transfer->product)->unit ?? 'وحدة' }}</small>
                        </div>
                    </div>
                </div>

                <!-- عدد الوحدات -->
                <div class="col-md-3">
                    <div class="card border-warning h-100">
                        <div class="card-body text-center">
                            <h6 class="text-warning mb-2"><i class="fas fa-list-alt me-2"></i> عدد الوحدات الهدف</h6>
                            <h1 class="text-warning mb-0 display-6">{{ $transfer->toUnits->count() }}</h1>
                            <small class="text-muted">وحدة مستلمة</small>
                        </div>
                    </div>
                </div>

                <!-- التاريخ -->
                <div class="col-md-3">
                    <div class="card border-secondary h-100">
                        <div class="card-body">
                            <h6 class="text-secondary mb-2"><i class="fas fa-calendar me-2"></i> معلومات التحويل</h6>
                            <div class="mb-2">
                                <strong>التاريخ:</strong> {{ $transfer->created_at->format('Y-m-d') }}
                                <br>
                                <small class="text-muted">{{ $transfer->created_at->format('h:i A') }}</small>
                            </div>
                            <div>
                                <strong>المنشئ:</strong> {{ optional($transfer->creator)->name ?? 'غير معروف' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== تفاصيل الوحدات ========== -->
            <div class="row">
                <!-- الوحدة المصدر -->
                <div class="col-md-4">
                    <div class="card border-danger h-100">
                        <div class="card-header bg-danger text-white py-2">
                            <h6 class="mb-0"><i class="fas fa-sign-out-alt me-2"></i> الوحدة المصدر</h6>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <h3 class="text-danger mb-1">{{ optional($transfer->fromUnit)->unit_name ?? 'غير محدد' }}</h3>
                            </div>
                            
                            @if($transfer->fromUnit && $transfer->fromUnit->warehouse)
                            <div class="alert alert-warning border-0 py-2 mb-3">
                                <i class="fas fa-warehouse me-2"></i>
                                <strong>المخزن التابع:</strong> {{ $transfer->fromUnit->warehouse->name }}
                            </div>
                            @endif
                            
                            <div class="text-center">
                                <div class="badge bg-danger fs-6 p-2">
                                    <i class="fas fa-minus-circle me-1"></i>
                                    خصم: {{ number_format($transfer->quantity, 3) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الوحدات الهدف -->
                <div class="col-md-8">
                    <div class="card border-success h-100">
                        <div class="card-header bg-success text-white py-2">
                            <h6 class="mb-0"><i class="fas fa-sign-in-alt me-2"></i> الوحدات المستقبلة ({{ $transfer->toUnits->count() }})</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>اسم الوحدة</th>
                                            <th>المخزن التابع</th>
                                            <th class="text-end">الكمية المستلمة</th>
                                            <th>النسبة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($transfer->toUnits as $index => $item)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <strong>{{ $item->toUnit->unit_name }}</strong>
                                                </td>
                                                <td>
                                                    {{ $item->toUnit->warehouse->name ?? 'غير محدد' }}
                                                </td>
                                                <td class="text-end">
                                                    <span class="badge bg-success">
                                                        {{ number_format($item->quantity, 3) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @php
                                                        $percentage = $transfer->quantity > 0 
                                                            ? ($item->quantity / $transfer->quantity) * 100 
                                                            : 0;
                                                    @endphp
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-info" 
                                                             role="progressbar" 
                                                             style="width: {{ $percentage }}%"
                                                             aria-valuenow="{{ $percentage }}" 
                                                             aria-valuemin="0" 
                                                             aria-valuemax="100">
                                                            {{ number_format($percentage, 1) }}%
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-dark">
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>المجموع:</strong></td>
                                            <td class="text-end">
                                                <strong>{{ number_format($transfer->quantity, 3) }}</strong>
                                            </td>
                                            <td><strong>100%</strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== معلومات إضافية ========== -->
            @if($transfer->notes)
            <div class="card border-warning mt-4">
                <div class="card-header bg-warning text-white py-2">
                    <h6 class="mb-0"><i class="fas fa-sticky-note me-2"></i> ملاحظات التحويل</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0">{{ $transfer->notes }}</p>
                </div>
            </div>
            @endif

            <!-- ========== المعلومات التقنية ========== -->
            <div class="card border-dark mt-4">
                <div class="card-header bg-dark text-white py-2">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> معلومات تقنية</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3 mb-2">
                            <small class="text-muted d-block">ID التحويل</small>
                            <strong>{{ $transfer->id }}</strong>
                        </div>
                        <div class="col-md-3 mb-2">
                            <small class="text-muted d-block">رقم المنتج</small>
                            <strong>{{ $transfer->product_id }}</strong>
                        </div>
                        <div class="col-md-3 mb-2">
                            <small class="text-muted d-block">من وحدة</small>
                            <strong>{{ $transfer->from_project_unit_id }}</strong>
                        </div>
                        <div class="col-md-3 mb-2">
                            <small class="text-muted d-block">تاريخ الإنشاء</small>
                            <strong>{{ $transfer->created_at->format('Y-m-d H:i') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========== نسخة الطباعة ========== -->
<div class="d-none d-print-block">
    <div class="container" style="font-family: 'Cairo', sans-serif; direction: rtl; max-width: 800px; padding: 20px;">
        <!-- الرأس -->
        <div class="text-center border-bottom mb-3 pb-2">
            <h2 class="mb-1">تحويل بين وحدات</h2>
            <h4 class="text-muted mb-0">#{{ str_pad($transfer->id, 5, '0', STR_PAD_LEFT) }}</h4>
            <small>تاريخ الطباعة: {{ date('Y-m-d H:i') }}</small>
        </div>

        <!-- المعلومات الأساسية -->
        <div class="mb-3">
            <table class="table table-bordered table-sm">
                <tr>
                    <td width="20%"><strong>الصنف</strong></td>
                    <td width="30%">{{ optional($transfer->product)->name ?? 'غير محدد' }}</td>
                    <td width="20%"><strong>الكمية الإجمالية</strong></td>
                    <td width="30%">{{ number_format($transfer->quantity, 3) }} {{ optional($transfer->product)->unit ?? 'وحدة' }}</td>
                </tr>
                <tr>
                    <td><strong>من الوحدة</strong></td>
                    <td>{{ optional($transfer->fromUnit)->unit_name ?? 'غير محدد' }}</td>
                    <td><strong>عدد الوحدات الهدف</strong></td>
                    <td>{{ $transfer->toUnits->count() }}</td>
                </tr>
                <tr>
                    <td><strong>التاريخ</strong></td>
                    <td>{{ $transfer->created_at->format('Y-m-d H:i') }}</td>
                    <td><strong>المنشئ</strong></td>
                    <td>{{ optional($transfer->creator)->name ?? 'غير معروف' }}</td>
                </tr>
            </table>
        </div>

        <!-- تفاصيل الوحدات الهدف -->
        <div class="mb-3">
            <h5 class="border-bottom pb-1">تفاصيل الوحدات المستقبلة</h5>
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الوحدة</th>
                        <th>الكمية</th>
                        <th>النسبة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transfer->toUnits as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->toUnit->unit_name }}</td>
                        <td class="text-end">{{ number_format($item->quantity, 3) }}</td>
                        <td class="text-end">
                            @php
                                $percentage = $transfer->quantity > 0 
                                    ? ($item->quantity / $transfer->quantity) * 100 
                                    : 0;
                            @endphp
                            {{ number_format($percentage, 1) }}%
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-dark">
                    <tr>
                        <td colspan="2"><strong>المجموع</strong></td>
                        <td class="text-end"><strong>{{ number_format($transfer->quantity, 3) }}</strong></td>
                        <td class="text-end"><strong>100%</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- الملاحظات -->
        @if($transfer->notes)
        <div class="mb-3">
            <h5 class="border-bottom pb-1">ملاحظات</h5>
            <p>{{ $transfer->notes }}</p>
        </div>
        @endif

        <!-- التوقيعات -->
        <div class="border-top pt-3">
            <div class="row text-center">
                <div class="col-6">
                    <div style="border-top: 1px solid #000; padding-top: 8px; margin-top: 30px; font-size: 12px;">
                        مدير المخازن
                    </div>
                </div>
                <div class="col-6">
                    <div style="border-top: 1px solid #000; padding-top: 8px; margin-top: 30px; font-size: 12px;">
                        مدير المشروع
                    </div>
                </div>
            </div>
        </div>

        <!-- التذييل -->
        <div class="text-center mt-3 text-muted" style="font-size: 11px;">
            نظام إدارة المخازن - {{ date('Y') }}
        </div>
    </div>
</div>

<style>
/* تصميم متعدد الوحدات */
.progress {
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
    line-height: 20px;
    font-size: 12px;
}

.table tfoot {
    background: #f8f9fa;
}

.card-header {
    font-weight: 600;
}

/* ألوان البطاقات */
.border-primary { border-top-color: #0d6efd !important; }
.border-danger { border-top-color: #dc3545 !important; }
.border-success { border-top-color: #28a745 !important; }
.border-info { border-top-color: #0dcaf0 !important; }
.border-secondary { border-top-color: #6c757d !important; }
.border-warning { border-top-color: #ffc107 !important; }
.border-dark { border-top-color: #212529 !important; }

/* أنماط الطباعة */
@media print {
    body * {
        visibility: hidden;
    }
    
    .d-print-block,
    .d-print-block * {
        visibility: visible;
    }
    
    .d-print-block {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: white;
    }
    
    .table {
        font-size: 11px;
    }
}

@media screen {
    .d-print-block {
        display: none;
    }
}
</style>

<script>
$(document).ready(function() {
    // تهيئة tooltips للملاحظات
    $('[data-bs-toggle="tooltip"]').tooltip();
});
</script>
@endsection