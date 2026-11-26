@extends('layouts.app')
@section('title', 'متابعة الاستلام - ' . $order->order_number)
@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">📊 متابعة استلام أمر التوريد</h4>
                    <div class="mt-1">
                        <span class="badge bg-light text-dark me-2">{{ $order->order_number }}</span>
                        <span class="badge bg-secondary">{{ $order->supplier->name }}</span>
                        <span class="badge bg-primary">{{ $order->warehouse->name }}</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('purchase_orders.show', $order->id) }}" 
                       class="btn btn-light btn-sm">
                        <i class="fas fa-eye"></i> عرض الأمر
                    </a>
                    
                    <a href="{{ route('purchase_orders.index') }}" 
                       class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-right"></i> رجوع
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card-body">
            <!-- الإحصائيات -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body p-3">
                            <div class="text-center">
                                <h5 class="mb-1">إجمالي المطلوب</h5>
                                <h3 class="mb-0">{{ number_format($stats['total_ordered'], 3) }}</h3>
                                <small class="opacity-75">وحدة</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card text-white bg-success">
                        <div class="card-body p-3">
                            <div class="text-center">
                                <h5 class="mb-1">تم الاستلام</h5>
                                <h3 class="mb-0">{{ number_format($stats['total_received'], 3) }}</h3>
                                <small class="opacity-75">وحدة</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body p-3">
                            <div class="text-center">
                                <h5 class="mb-1">المتبقي</h5>
                                <h3 class="mb-0">{{ number_format($stats['total_remaining'], 3) }}</h3>
                                <small class="opacity-75">وحدة</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card text-white bg-info">
                        <div class="card-body p-3">
                            <div class="text-center">
                                <h5 class="mb-1">نسبة الإنجاز</h5>
                                <h3 class="mb-0">{{ $stats['completion_rate'] }}%</h3>
                                <small class="opacity-75">من إجمالي الكمية</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- جدول المتابعة -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th width="5%">#</th>
                            <th width="30%">الصنف</th>
                            <th width="10%" class="text-center">الوحدة</th>
                            <th width="15%" class="text-center">المطلوب</th>
                            <th width="15%" class="text-center">المستلم</th>
                            <th width="15%" class="text-center">المتبقي</th>
                            <th width="10%" class="text-center">النسبة</th>
                            <th width="10%" class="text-center">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trackingItems as $index => $tracking)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            
                            <td>
                                <div class="d-flex align-items-center">
                                    <div>
                                        <strong>{{ $tracking['product']->name }}</strong>
                                        @if($tracking['product']->code)
                                        <div class="text-muted small">كود: {{ $tracking['product']->code }}</div>
                                        @endif

                                    </div>
                                </div>
                            </td>
                            
                            <td class="text-center">
                                <span class="badge bg-secondary">{{ $tracking['unit'] }}</span>
                            </td>
                            
                            <td class="text-center">
                                <span class="badge bg-primary">{{ number_format($tracking['ordered_quantity'], 3) }}</span>
                            </td>
                            
                            <td class="text-center">
                                <span class="badge bg-success">{{ number_format($tracking['received_quantity'], 3) }}</span>
                            </td>
                            
                            <td class="text-center">
                                @if($tracking['remaining_quantity'] > 0)
                                <span class="badge bg-warning text-dark">{{ number_format($tracking['remaining_quantity'], 3) }}</span>
                                @else
                                <span class="badge bg-success">0</span>
                                @endif
                            </td>
                            
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar 
                                        @if($tracking['percentage'] == 100) bg-success
                                        @elseif($tracking['percentage'] >= 50) bg-info
                                        @elseif($tracking['percentage'] > 0) bg-warning
                                        @else bg-secondary @endif"
                                        role="progressbar" 
                                        style="width: {{ $tracking['percentage'] }}%;"
                                        aria-valuenow="{{ $tracking['percentage'] }}" 
                                        aria-valuemin="0" 
                                        aria-valuemax="100">
                                        {{ $tracking['percentage'] }}%
                                    </div>
                                </div>
                            </td>
                            
                            <td class="text-center">
                                @if($tracking['remaining_quantity'] == 0)
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle"></i> مكتمل
                                </span>
                                @elseif($tracking['received_quantity'] > 0)
                                <span class="badge bg-info">
                                    <i class="fas fa-sync-alt"></i> جزئي
                                </span>
                                @else
                                <span class="badge bg-secondary">
                                    <i class="fas fa-clock"></i> منتظر
                                </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="3" class="text-end">المجموع:</th>
                            <th class="text-center">{{ number_format($stats['total_ordered'], 3) }}</th>
                            <th class="text-center">{{ number_format($stats['total_received'], 3) }}</th>
                            <th class="text-center">{{ number_format($stats['total_remaining'], 3) }}</th>
                            <th class="text-center">{{ $stats['completion_rate'] }}%</th>
                            <th class="text-center">
                                @if($stats['total_remaining'] == 0)
                                <span class="badge bg-success">مكتمل</span>
                                @elseif($stats['total_received'] > 0)
                                <span class="badge bg-info">جزئي</span>
                                @else
                                <span class="badge bg-secondary">منتظر</span>
                                @endif
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- إذونات الإضافة السابقة -->
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-receipt me-2"></i>
                        إذونات الإضافة السابقة ({{ $order->goodsReceipts->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($order->goodsReceipts->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>رقم الإذن</th>
                                    <th>تاريخ الاستلام</th>
                                    <th>عدد الأصناف</th>
                                    <th>إجمالي الكمية</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->goodsReceipts as $receipt)
                                <tr>
                                    <td>
                                        <strong>{{ $receipt->receipt_number }}</strong>
                                        @if($receipt->inventory_protocol_number)
                                        <div class="small text-muted">
                                            محضر: {{ $receipt->inventory_protocol_number }}
                                        </div>
                                        @endif
                                    </td>
                                    <td>{{ $receipt->receipt_date->format('Y-m-d') }}</td>
                                    <td>{{ $stats['total_items'] }}</td>
                                    <td>{{ $receipt->items->where('is_cancelled', false)->sum('quantity_received') }}</td>
                                    <td>
                                        @if($receipt->status == 'completed')
                                        <span class="badge bg-success">مكتمل</span>
                                        @elseif($receipt->status == 'cancelled')
                                        <span class="badge bg-danger">ملغي</span>
                                        @else
                                        <span class="badge bg-secondary">{{ $receipt->status }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('goods-receipts.show', $receipt->id) }}" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        لم يتم إنشاء أي إذونات إضافة حتى الآن
                    </div>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- تذييل البطاقة -->
        <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted">
                        آخر تحديث: {{ now()->format('Y-m-d H:i') }}
                    </small>
                </div>
                <div>
                    <a href="{{ route('purchase_orders.index') }}" 
                       class="btn btn-secondary">
                        <i class="fas fa-arrow-right me-1"></i>
                        العودة للقائمة
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.progress {
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 0;
}
.progress-bar {
    font-size: 12px;
    font-weight: bold;
    line-height: 20px;
}
.table th {
    vertical-align: middle;
}
.card {
    border-width: 2px;
}
</style>
@endsection