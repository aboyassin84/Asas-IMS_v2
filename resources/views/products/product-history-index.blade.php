{{-- resources/views/products/product-history-index.blade.php --}}

@extends('layouts.app')
@section('title', 'سجل تغييرات المنتجات')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border-radius: 6px !important;
        border-color: #ced4da !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px !important;
        padding-right: 12px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }
    .product-barcode {
        color: #6c757d;
        font-size: 12px;
        margin-right: 8px;
        direction: ltr;
        display: inline-block;
    }
    .badge-barcode-old {
        background-color: #f8d7da;
        color: #721c24;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
    }
    .badge-barcode-new {
        background-color: #d4edda;
        color: #155724;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
    }
</style>

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0">📜 سجل تغييرات المنتجات</h4>
                <a href="{{ route('products.index') }}" class="btn btn-light btn-sm">
                    🔙 العودة للمنتجات
                </a>
            </div>
        </div>
        <div class="card-body">
            
            {{-- ✅ الإحصائيات --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h5>{{ $stats['total'] }}</h5>
                            <small>إجمالي التغييرات</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h5>{{ $stats['creates'] }}</h5>
                            <small>✅ إضافات</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body text-center">
                            <h5>{{ $stats['updates'] }}</h5>
                            <small>✏️ تعديلات</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body text-center">
                            <h5>{{ $stats['deletes'] }}</h5>
                            <small>🗑 حذف</small>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- ✅ الفلاتر --}}
            <div class="card bg-light mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('products.history.index') }}" class="row g-3" id="filterForm">
                        <div class="col-md-3">
                            <label class="form-label">🏷️ المنتج</label>
                            <select name="product_id" id="productSelect" class="form-select">
                                <option value="">كل المنتجات</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" 
                                        {{ $productId == $product->id ? 'selected' : '' }}
                                        data-barcode="{{ $product->barcodes[0] ?? '' }}">
                                        {{ $product->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">📅 الشهر</label>
                            <select name="month" class="form-select">
                                @foreach($months as $value => $label)
                                    <option value="{{ $value }}" 
                                        {{ $month == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">📌 نوع التغيير</label>
                            <select name="action_type" class="form-select">
                                <option value="all" {{ $actionType == 'all' ? 'selected' : '' }}>الكل</option>
                                <option value="create" {{ $actionType == 'create' ? 'selected' : '' }}>➕ إضافة</option>
                                <option value="update" {{ $actionType == 'update' ? 'selected' : '' }}>✏️ تعديل</option>
                                <option value="delete" {{ $actionType == 'delete' ? 'selected' : '' }}>🗑 حذف</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">👤 المستخدم</label>
                            <select name="user_id" class="form-select">
                                <option value="">الكل</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" 
                                        {{ $userId == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                🔍 تطبيق الفلتر
                            </button>
                            <a href="{{ route('products.history.index') }}" class="btn btn-secondary w-100 ms-2">
                                🧹 مسح
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            {{-- ✅ عرض التغييرات --}}
            @if($histories->isEmpty())
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle"></i> لا توجد تغييرات مطابقة للفلاتر المحددة
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover DataTable">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>التاريخ</th>
                                <th>المنتج</th>
                                <th>المستخدم</th>
                                <th>الحقل</th>
                                <th>القيمة القديمة</th>
                                <th>القيمة الجديدة</th>
                                <th>نوع التغيير</th>
                                <th>ملاحظة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($histories as $history)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $history->created_at->format('Y-m-d H:i:s') }}</td>
                                <td>
                                   
                                        {{ $history->product->name ?? 'منتج محذوف' }}
                                        @if($history->product && !empty($history->product->barcodes[0]))
                                            <small class="text-muted d-block">
                                                📦 {{ $history->product->barcodes[0] }}
                                            </small>
                                        @endif
                                    
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        {{ $history->user->name ?? 'غير معروف' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        {{ $history->field_label }}
                                    </span>
                                </td>
                                <td>
                                    @if($history->field_name == 'barcodes')
                                        <span class="badge-barcode-old">
                                            {{ $history->formatted_old_value }}
                                        </span>
                                    @elseif($history->field_name == 'is_active')
                                        <span class="badge {{ $history->old_value == '✅ نشط' ? 'bg-success' : 'bg-danger' }}">
                                            {{ $history->formatted_old_value }}
                                        </span>
                                    @elseif($history->field_name == 'category_id')
                                        <span class="badge bg-warning text-dark">{{ $history->formatted_old_value }}</span>
                                    @elseif($history->field_name == 'product_created' || $history->field_name == 'product_deleted')
                                        <span class="text-muted">-</span>
                                    @else
                                        <span class="text-muted">{{ $history->formatted_old_value }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($history->field_name == 'barcodes')
                                        <span class="badge-barcode-new">
                                            {{ $history->formatted_new_value }}
                                        </span>
                                    @elseif($history->field_name == 'is_active')
                                        <span class="badge {{ $history->new_value == '✅ نشط' ? 'bg-success' : 'bg-danger' }}">
                                            {{ $history->formatted_new_value }}
                                        </span>
                                    @elseif($history->field_name == 'category_id')
                                        <span class="badge bg-success">{{ $history->formatted_new_value }}</span>
                                    @elseif($history->field_name == 'product_created' || $history->field_name == 'product_deleted')
                                        <span class="text-primary">{{ $history->formatted_new_value }}</span>
                                    @else
                                        <span class="text-primary">{{ $history->formatted_new_value }}</span>
                                    @endif
                                </td>
                                <td>
                                    @switch($history->action_type)
                                        @case('create')
                                            <span class="badge bg-success">➕ إنشاء</span>
                                            @break
                                        @case('update')
                                            <span class="badge bg-warning text-dark">✏ تعديل</span>
                                            @break
                                        @case('delete')
                                            <span class="badge bg-danger">🗑 حذف</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary">{{ $history->action_type }}</span>
                                    @endswitch
                                </td>
                                <td>
                                    @if($history->note)
                                        <small class="text-muted">{{ $history->note }}</small>
                                    @else
                                        <small class="text-muted">-</small>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <div class="d-flex justify-content-center mt-3">
                    {{ $histories->links() }}
                </div>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle"></i> 
                    <strong>إجمالي التغييرات:</strong> {{ $histories->total() }} تغيير
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/ar.js"></script>
<script>
$(document).ready(function() {
    // ✅ تهيئة Select2 مع عرض الباركود
    $('#productSelect').select2({
        placeholder: "🔍 ابحث عن منتج...",
        allowClear: true,
        language: "ar",
        width: '100%',
        templateResult: function(data) {
            if (!data.id) {
                return data.text;
            }
            var barcode = data.element ? data.element.dataset.barcode : '';
            var barcodeHtml = barcode ? 
                '<span class="product-barcode">📦 ' + barcode + '</span>' : '';
            
            var $result = $(
                '<span class="product-name">' + data.text + '</span> ' + barcodeHtml
            );
            return $result;
        },
        templateSelection: function(data) {
            if (!data.id) {
                return data.text;
            }
            var barcode = data.element ? data.element.dataset.barcode : '';
            return data.text + (barcode ? ' (📦 ' + barcode + ')' : '');
        }
    });
    
    // ✅ عند تغيير المنتج، يتم تطبيق الفلتر تلقائياً
    $('#productSelect').on('change', function() {
        $('#filterForm').submit();
    });
});
</script>
