@extends('layouts.app')
@section('title', 'قائمة إذونات الأستلام')
@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-list me-2"></i>
                قائمة إذونات الإستلام
            </h4>
            <a href="{{ route('goods-receipts.index') }}" class="btn btn-light btn-sm">
                <i class="fas fa-plus-circle me-1"></i> إذن جديد
            </a>
        </div>
        
        <div class="card-body">
            @include('partials.alerts')
            
            <!-- فلترة البحث -->
            <form method="GET" class="row mb-4 g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold">🔍 البحث:</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="ابحث برقم الإذن أو المورد..."
                           value="{{ request('search') }}">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">من تاريخ:</label>
                    <input type="date" name="date_from" class="form-control" 
                           value="{{ request('date_from') ?? \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d') }}">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">إلى تاريخ:</label>
                    <input type="date" name="date_to" class="form-control" 
                           value="{{ request('date_to') ?? \Carbon\Carbon::now()->format('Y-m-d') }}">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">المخزن:</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">جميع المخازن</option>
                        @foreach($userWarehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="col-md-3 d-flex align-items-end">
                    <div class="d-flex gap-2 w-100">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="fas fa-search"></i> بحث
                        </button>
                        <a href="{{ route('goods-receipts.list') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- جدول إذونات الإضافة -->
            @if($receipts->count() > 0)
                <div class="table-responsive">
                    <table id="" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                            <tr>
                                <th class="text-center" width="20">#</th>
                                <th class="text-center" width="150">رقم الإذن</th>
                                <th class="text-center" width="120">أمر التوريد</th>
                                <th class="text-center" width="100">المورد</th>
                                <th class="text-center" width="100">المخزن</th>
                                <th class="text-center" width="100">التاريخ</th>
                                <th class="text-center" width="80">عرض</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($receipts as $receipt)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>
                                        <strong class="text-primary">{{ $receipt->receipt_number }}</strong>
                                    </td>
                                    <td>
                                        {{ $receipt->purchaseOrder->order_number ?? '---' }}
                                    </td>
                                    <td>
                                        {{ $receipt->supplier->name }}
                                    </td>
                                    <td>
                                        {{ $receipt->warehouse->name }}
                                    </td>
                                    <td>
                                        {{ $receipt->receipt_date->format('d/m/Y') }}
                                    </td>
                                    
                                    <td class="text-center">
                                        <a href="{{ route('goods-receipts.show', $receipt->id) }}" 
                                           class="btn btn-sm btn-outline-primary" title="عرض">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('goods-receipts.print', $receipt->id) }}" 
                                               class="btn btn-sm btn-outline-secondary mt-1" target="_blank" title="'طباعة">
                                                <i class="fas fa-print"></i>
                                            </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <!-- الترقيم -->
                <div class="d-flex justify-content-center mt-3">
                    {{ $receipts->appends(request()->query())->links() }}
                </div>
                
            @else
                <div class="text-center py-5">
                    <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">لا توجد إذونات إستلام</h5>
                    <p class="text-muted mb-4">لم يتم العثور على إذونات تطابق معايير البحث</p>
                    <a href="{{ route('goods-receipts.index') }}" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>
                        إنشاء إذن جديد
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // فلترة تلقائية عند تغيير التاريخ
    $('input[type="date"]').on('change', function() {
        if($(this).val()) {
            $('form').submit();
        }
    });
    
    // البحث عند الضغط على Enter
    $('input[name="search"]').on('keypress', function(e) {
        if(e.which === 13) {
            $('form').submit();
        }
    });
});
</script>

<style>


.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}



.text-end {
    text-align: left !important;
    direction: ltr;
}
</style>
@endsection