@extends('layouts.app')
@section('title', 'فواتير شراء الصنف')
@section('content')

<div class="container-fluid">
    <div class="col-lg-10 col-md-12 mx-auto">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark">
                <h4 class="mb-0">🧾 فواتير شراء الصنف</h4>
                <small class="d-block mt-1">عرض جميع فواتير الشراء للصنف المحدد</small>
            </div>

            <div class="card-body">

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>{{ session('error') }}</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- ✅ نموذج البحث عن المنتج -->
                <div class="row mb-4">
                    <div class="col-md-8 mx-auto">
                        <form method="GET" action="{{ route('product.invoices') }}" id="searchForm">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-primary text-white">🔍</span>
                                <input type="text" 
                                       name="product_code" 
                                       id="product_code" 
                                       class="form-control" 
                                       placeholder="أدخل كود الصنف (مثال: E-0038 أو اسم الصنف)" 
                                       value="{{ request('product_code') }}"
                                       required>
                                <button type="submit" class="btn btn-primary">
                                    🔍 بحث
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- ✅ عرض البيانات -->
                @if($product)

                    <hr class="my-4">

                    <!-- ✅ بيانات المنتج مع السعر الحالي -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5 class="card-title">📦 بيانات المنتج</h5>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <strong>ID:</strong> {{ $product->id }}
                                        </div>
                                        <div class="col-md-3">
                                            <strong>الكود:</strong> 
                                            <span class="badge bg-dark">
                                                {{ is_array($product->barcodes) ? ($product->barcodes[0] ?? '-') : ($product->barcodes ?? '-') }}
                                            </span>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>الاسم:</strong> {{ $product->name }}
                                        </div>
                                        <div class="col-md-3">
                                            <strong>الوحدة:</strong> {{ $product->unit ?? '-' }}
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-md-4">
                                            <strong>💰 السعر الحالي (المتوسط):</strong> <br>
                                            <span class="text-primary fw-bold">{{ number_format($product->purchase_price, 3) }}</span>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <strong>📦 إجمالي الرصيد:</strong> <br>
                                            <span class="text-info fw-bold">{{ number_format($product->warehouseStocks->sum('stock'), 3) }}</span>
                                        </div>
                                    </div>
                                    @if($product->barcodes && is_array($product->barcodes) && count($product->barcodes) > 1)
                                        <div class="row mt-2">
                                            <div class="col-md-12">
                                                <strong>📌 جميع الباركودات:</strong>
                                                @foreach($product->barcodes as $barcode)
                                                    <span class="badge bg-secondary me-1">{{ $barcode }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ✅ تفاصيل الحركات -->
                    @if($hasData && $receipts->isNotEmpty())
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-header bg-secondary text-white">
                                        <strong>📋 فواتير الشراء ({{ $receipts->count() }} حركة)</strong>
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
                                                    @foreach($receipts as $index => $item)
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
                                                        <th>{{ number_format($receipts->sum('quantity'), 3) }}</th>
                                                        <th></th>
                                                        <th>{{ number_format($receipts->sum('total'), 3) }}</th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning text-center py-4">
                            <h5>⚠️ لا توجد فواتير شراء لهذا المنتج</h5>
                        </div>
                    @endif

                @else
                    <!-- ✅ في حالة عدم وجود product -->
                    @if(!request('product_code'))
                        <div class="alert alert-info text-center py-5">
                            <h5>🔍 أدخل كود الصنف في الأعلى للبحث</h5>
                            <p class="text-muted">سيتم عرض جميع فواتير الشراء الخاصة بالمنتج</p>
                        </div>
                    @else
                        <div class="alert alert-danger text-center py-5">
                            <h5>❌ المنتج غير موجود</h5>
                            <p class="text-muted">الرجاء التأكد من كود الصنف (مثال: E-0038)</p>
                        </div>
                    @endif
                @endif

            </div>
        </div>
    </div>
</div>

<style>
    .table td, .table th {
        vertical-align: middle;
    }
</style>

@endsection