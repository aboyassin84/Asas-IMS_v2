@extends('layouts.app')
@section('title', 'إصلاح سعر الصنف')
@section('content')

<div class="container-fluid">
    <div class="col-lg-10 col-md-12 mx-auto">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark">
                <h4 class="mb-0">🔧 إصلاح سعر الصنف</h4>
                <small class="d-block mt-1">إعادة حساب سعر الصنف بناءً على حركات الشراء (تجاهل الحركات الصفرية)</small>
            </div>

            <div class="card-body">

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>{{ session('error') }}</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>{{ session('success') }}</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- ✅ نموذج البحث عن المنتج -->
                <div class="row mb-4">
                    <div class="col-md-8 mx-auto">
                        <form method="GET" action="{{ route('fix.product.price') }}" id="searchForm">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-primary text-white">🔍</span>
                                <input type="number" 
                                       name="product_id" 
                                       id="product_id" 
                                       class="form-control" 
                                       placeholder="أدخل ID المنتج (مثال: 890)" 
                                       value="{{ request('product_id') }}"
                                       required>
                                <button type="submit" class="btn btn-primary">
                                    🔍 بحث وعرض البيانات
                                </button>
                            </div>
                            @error('product_id')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </form>
                    </div>
                </div>

                <!-- ✅ عرض البيانات -->
                @if($productData)

                    <hr class="my-4">

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5 class="card-title">📦 بيانات المنتج</h5>
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>ID:</strong></td>
                                            <td>{{ $productData['id'] }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>الاسم:</strong></td>
                                            <td>{{ $productData['name'] }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>الوحدة:</strong></td>
                                            <td>{{ $productData['unit'] ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>الفئة:</strong></td>
                                            <td>{{ $productData['category'] }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card {{ $productData['has_receipts'] ? 'bg-light' : 'bg-warning' }}">
                                <div class="card-body">
                                    <h5 class="card-title">💰 تفاصيل السعر</h5>
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>السعر الحالي:</strong></td>
                                            <td class="text-primary">
                                                {{ number_format($productData['current_price'], 3) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>السعر المحسوب:</strong></td>
                                            <td class="fw-bold fs-5 
                                                {{ $productData['calculated_price'] > $productData['current_price'] ? 'text-success' : ($productData['calculated_price'] < $productData['current_price'] ? 'text-danger' : 'text-secondary') }}">
                                                {{ number_format($productData['calculated_price'], 3) }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>الفرق:</strong></td>
                                            <td class="{{ $productData['calculated_price'] > $productData['current_price'] ? 'text-success' : ($productData['calculated_price'] < $productData['current_price'] ? 'text-danger' : 'text-secondary') }}">
                                                {{ number_format($productData['calculated_price'] - $productData['current_price'], 3) }}
                                                ({{ $productData['calculated_price'] > $productData['current_price'] ? '⬆ زيادة' : ($productData['calculated_price'] < $productData['current_price'] ? '⬇ نقصان' : '➖ لا تغيير') }})
                                            </td>
                                        </tr>
                                        @if(!$productData['has_receipts'])
                                            <tr>
                                                <td colspan="2" class="text-danger">
                                                    ⚠️ لا توجد حركات شراء صحيحة (جميع الحركات سعرها صفر أو ملغاة)
                                                </td>
                                            </tr>
                                        @endif
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ✅ إحصائيات الحركات -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5 class="card-title">📊 إحصائيات الحركات</h5>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h5 class="text-primary">{{ number_format($productData['total_quantity'], 3) }}</h5>
                                                <small>إجمالي الكمية</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h5 class="text-success">{{ number_format($productData['total_value'], 3) }}</h5>
                                                <small>إجمالي القيمة</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h5 class="text-info">{{ $productData['receipts_count'] }}</h5>
                                                <small>عدد الحركات الصحيحة</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="text-center">
                                                <h5 class="text-warning">
                                                    @if($productData['source'] == 'both')
                                                        📋🧾 كلاهما
                                                    @elseif($productData['source'] == 'goods_receipt')
                                                        📋 إذن استلام
                                                    @elseif($productData['source'] == 'purchase_invoice')
                                                        🧾 فاتورة شراء
                                                    @else
                                                        -
                                                    @endif
                                                </h5>
                                                <small>مصدر البيانات</small>
                                            </div>
                                        </div>
                                    </div>
                                    @if($productData['source'] == 'both')
                                        <div class="text-center mt-2">
                                            <span class="badge bg-primary">📋 إذن استلام: {{ $productData['goods_count'] }}</span>
                                            <span class="badge bg-warning text-dark ms-2">🧾 فاتورة شراء: {{ $productData['invoice_count'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ✅ تفاصيل الحركات -->
                    @if($allReceipts && $allReceipts->isNotEmpty())
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-header bg-secondary text-white">
                                        <strong>📋 تفاصيل حركات الشراء المستخدمة ({{ $receiptsCount }} حركة)</strong>
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>المصدر</th>
                                                        <th>رقم المستند</th>
                                                        <th>التاريخ</th>
                                                        <th>الكمية</th>
                                                        <th>سعر الوحدة</th>
                                                        <th>الإجمالي</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($allReceipts as $index => $item)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td>
                                                                @if($item['source'] == 'goods_receipt')
                                                                    <span class="badge bg-primary">📋 إذن استلام</span>
                                                                @else
                                                                    <span class="badge bg-warning text-dark">🧾 فاتورة شراء</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <strong>{{ $item['document_number'] }}</strong>
                                                            </td>
                                                            <td>
                                                                {{ $item['date'] ? \Carbon\Carbon::parse($item['date'])->format('Y-m-d') : '-' }}
                                                            </td>
                                                            <td>{{ number_format($item['quantity'], 3) }}</td>
                                                            <td>{{ number_format($item['unit_price'], 3) }}</td>
                                                            <td>{{ number_format($item['total'], 3) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                                <tfoot class="table-dark">
                                                    <tr>
                                                        <th colspan="4" class="text-end">الإجمالي:</th>
                                                        <th>{{ number_format($totalQty, 3) }}</th>
                                                        <th></th>
                                                        <th>{{ number_format($totalValue, 3) }}</th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- ✅ زر التحديث -->
                    @if($productData['has_receipts'])
                        <div class="row mt-4">
                            <div class="col-md-12 text-center">
                                @if(session('updated'))
                                    <div class="alert alert-success">
                                        <strong>✅ تم تحديث السعر بنجاح!</strong>
                                    </div>
                                @endif

                                @if(!session('updated'))
                                    <form method="POST" action="{{ route('fix.product.price.update') }}" 
                                          onsubmit="return confirm('⚠️ هل أنت متأكد من تحديث سعر هذا المنتج؟\n\n' +
                                          'المنتج: {{ $productData['name'] }}\n' +
                                          'السعر الحالي: {{ number_format($productData['current_price'], 3) }}\n' +
                                          'السعر الجديد: {{ number_format($productData['calculated_price'], 3) }}\n' +
                                          'عدد الحركات: {{ $productData['receipts_count'] }}\n' +
                                          'المصدر: {{ $productData['source_name'] ?? 'غير محدد' }}');">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $productData['id'] }}">
                                        
                                        @if(abs($productData['calculated_price'] - $productData['current_price']) > 0.001)
                                            <button type="submit" class="btn btn-success btn-lg px-5">
                                                🔄 تحديث السعر الآن
                                            </button>
                                            <p class="text-muted mt-2">
                                                <small>سيتم تحديث السعر من <strong>{{ number_format($productData['current_price'], 3) }}</strong> 
                                                إلى <strong>{{ number_format($productData['calculated_price'], 3) }}</strong></small>
                                            </p>
                                        @else
                                            <div class="alert alert-info">
                                                <strong>ℹ️ السعر الحالي مطابق للسعر المحسوب، لا حاجة للتحديث</strong>
                                            </div>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif

                @else
                    <!-- ✅ في حالة عدم وجود productData (أول مرة تفتح الصفحة) -->
                    @if(!request('product_id'))
                        <div class="alert alert-info text-center py-5">
                            <h5>🔍 أدخل ID المنتج في الأعلى للبحث</h5>
                            <p class="text-muted">سيتم عرض جميع البيانات المتعلقة بالمنتج وحركات الشراء الخاصة به</p>
                        </div>
                    @else
                        <div class="alert alert-danger text-center py-5">
                            <h5>❌ المنتج غير موجود</h5>
                            <p class="text-muted">الرجاء التأكد من ID المنتج</p>
                        </div>
                    @endif
                @endif

            </div>
        </div>
    </div>
</div>

<style>
    .table-borderless td {
        padding: 5px 0;
    }
    .table-borderless tr {
        border-bottom: 1px solid #eee;
    }
    .table-borderless tr:last-child {
        border-bottom: none;
    }
</style>

@endsection