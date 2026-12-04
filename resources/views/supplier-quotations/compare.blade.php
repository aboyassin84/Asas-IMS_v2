{{-- resources/views/supplier-quotations/compare.blade.php --}}
@extends('layouts.app')

@section('title', 'مقارنة عروض الموردين')

@section('content')
@php
    /*
    |--------------------------------------------------------------------------
    | حساب الإجماليات مرة واحدة (تُستخدم في الواجهة وفي الطباعة)
    |--------------------------------------------------------------------------
    */
    $suppliersList  = $comparisonData['suppliers'] ?? [];
    $itemsList      = $comparisonData['items'] ?? [];
    $suppliersCount = count($suppliersList);
    $itemsCount     = count($itemsList);

    $supplierStats = [];
    foreach ($suppliersList as $sid => $sup) {
        $resp     = $quotation->supplierResponses->where('supplier_id', $sid)->first();
        $total    = $sup['total'] ?? 0;
        $expenses = $resp ? ($resp->additional_expenses ?? 0) : 0;
        $supplierStats[$sid] = [
            'response'    => $resp,
            'total'       => $total,
            'expenses'    => $expenses,
            'expense_desc'=> $resp ? ($resp->expense_description ?? '') : '',
            'final'       => $total + $expenses,
            'priced'      => $resp ? $resp->items()->count() : 0,
            'currency'    => array_keys($sup['currency_summary'] ?? [])[0] ?? 'LYD',
            'notes'       => $resp ? $resp->notes : null,
        ];
    }

    $validFinals   = array_filter(array_column($supplierStats, 'final'), fn($v) => $v > 0);
    $minFinalTotal = !empty($validFinals) ? min($validFinals) : 0;

    $bestSupplierId = null;
    foreach ($supplierStats as $sid => $st) {
        if ($st['final'] > 0 && $st['final'] == $minFinalTotal) {
            $bestSupplierId = $sid;
            break;
        }
    }

    // اتجاه الورقة: عمودي لعدد قليل من الموردين، أفقي لغير ذلك
    $printOrientation = $suppliersCount <= 3 ? 'portrait' : 'landscape';
    // حجم الخط حسب عدد الموردين
    $printFontClass = $suppliersCount > 8 ? 'fs-xs' : ($suppliersCount > 5 ? 'fs-sm' : 'fs-md');
@endphp

<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">📊 مقارنة عروض الموردين - {{ $quotation->quotation_number }}</h4>
            <div>
                <a href="{{ route('supplier-quotations.index', $quotation->id) }}" class="btn btn-light btn-sm me-2">
                    ↩ العودة
                </a>
                <button class="btn btn-warning btn-sm" onclick="printComparisonReport()">
                    🖨️ طباعة
                </button>
                <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#totalsModal">
                    <i class="fas fa-calculator me-2"></i> تفاصيل الإجماليات
                </button>
            </div>
        </div>

        <div class="card-body">
            <!-- معلومات سريعة -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-info">
                        <div class="card-body text-center">
                            <h6 class="text-info">📋 الأصناف</h6>
                            <h3>{{ $itemsCount }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-success">
                        <div class="card-body text-center">
                            <h6 class="text-success">👥 الموردين</h6>
                            <h3>{{ $suppliersCount }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-warning">
                        <div class="card-body text-center">
                            <h6 class="text-warning">📅 التاريخ</h6>
                            <h6>{{ $quotation->created_at->format('Y-m-d') }}</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-{{ $quotation->isComparisonOpen() ? 'success' : 'danger' }}">
                        <div class="card-body text-center">
                            <h6 class="text-{{ $quotation->isComparisonOpen() ? 'success' : 'danger' }}">الحالة</h6>
                            <h5>
                                @if($quotation->isComparisonOpen())
                                <span class="badge bg-success">مفتوحة</span>
                                @else
                                <span class="badge bg-danger">مغلقة</span>
                                @endif
                            </h5>
                        </div>
                    </div>
                </div>
            </div>

            <!-- معلومات طلبات الشراء -->
            @if($quotation->is_multi_request)
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="card border-warning">
                        <div class="card-header bg-warning text-white">
                            <h6 class="mb-0">📋 طلبات الشراء المشمولة</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($quotation->purchaseRequests as $pr)
                                    <a href="{{ route('purchase_requests.show', $pr->id) }}"
                                       class="btn btn-outline-warning btn-sm">
                                        <i class="fas fa-file-invoice"></i>
                                        {{ $pr->request_number }}
                                        <span class="badge bg-light text-dark ms-1">
                                            {{ $pr->items()->count() }} صنف
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="mt-2 text-muted">
                                <i class="fas fa-info-circle"></i>
                                هذا العرض يشمل {{ $quotation->purchase_requests_count }} طلبات شراء
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- فلترة وتبويبات للموردين -->
            @if(!empty($suppliersList) && $suppliersCount > 4)
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">🔍 تصفية الموردين</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <select id="supplierFilter" class="form-select">
                                <option value="all">عرض جميع الموردين</option>
                                @foreach($suppliersList as $supplierId => $supplier)
                                <option value="{{ $supplierId }}">{{ $supplier['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="showOnlyWithPrices">
                                <label class="form-check-label" for="showOnlyWithPrices">
                                    عرض فقط الموردين الذين لديهم أسعار
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="btn-group flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-secondary active supplier-tab-all" data-supplier="all">
                                الكل
                            </button>
                            @foreach($suppliersList as $supplierId => $supplier)
                            <button type="button"
                                    class="btn btn-outline-primary supplier-tab"
                                    data-supplier-id="{{ $supplierId }}">
                                {{ $supplier['name'] }}
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- جدول المقارنة -->
            <div class="card border-primary">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">📋 مقارنة الأسعار</h5>
                    <small>إجمالي {{ $itemsCount }} صنف</small>
                </div>
                <div class="card-body p-0">
                    @if(!empty($suppliersList))
                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-bordered table-striped mb-0" id="comparisonTable">
                            <thead class="table-light sticky-top" style="top: 0;">
                                <tr>
                                    <th width="30%" class="align-middle">الصنف</th>
                                    <th width="10%" class="text-center align-middle">الكمية</th>
                                    <th width="8%" class="text-center align-middle">الوحدة</th>
                                    @foreach($suppliersList as $supplierId => $supplier)
                                    <th width="{{ 52 / $suppliersCount }}%"
                                        class="text-center align-middle supplier-column"
                                        data-supplier-id="{{ $supplierId }}">
                                        <div class="d-flex flex-column align-items-center">
                                            <strong>{{ $supplier['name'] }}</strong>
                                            <small class="text-muted">
                                                <span class="badge bg-{{ $supplierStats[$supplierId]['priced'] > 0 ? 'success' : 'secondary' }}">
                                                    {{ $supplierStats[$supplierId]['priced'] }} سعر
                                                </span>
                                            </small>
                                        </div>
                                    </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($itemsList as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item['product_name'] }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            كود: {{ $item['barcodes'][0] ?? '---' }}
                                        </small>
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="badge bg-primary quantity-badge">
                                            {{ number_format($item['quantity'], 3) }}
                                        </span>
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="badge bg-secondary">{{ $item['unit'] }}</span>
                                    </td>

                                    @php
                                        $prices = [];
                                        $hasAnyPrice = false;
                                    @endphp

                                    @foreach($suppliersList as $supplierId => $supplier)
                                        @php
                                            $supplierData = $item['suppliers'][$supplierId] ?? null;
                                            $price = $supplierData['price'] ?? null;
                                            $currency = $supplierData['currency'] ?? null;

                                            if ($price && is_numeric($price)) {
                                                $prices[$supplierId] = $price;
                                                $hasAnyPrice = true;
                                            }
                                        @endphp

                                        <td class="text-center align-middle supplier-cell"
                                            data-supplier-id="{{ $supplierId }}">
                                            @if($price && is_numeric($price))
                                                <div class="d-flex flex-column align-items-center">
                                                    <span class="fw-bold text-success">
                                                        {{ number_format($price, 3) }}
                                                    </span>
                                                    <small class="text-muted">
                                                        <span class="badge bg-light text-dark border">
                                                            {{ $currency }}
                                                        </span>
                                                    </small>
                                                    @if($supplierData['notes'] ?? false)
                                                    <small class="text-info mt-1" title="{{ $supplierData['notes'] }}">
                                                        <i class="fas fa-sticky-note"></i>
                                                    </small>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-muted fst-italic">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>

                                @if($hasAnyPrice && count($prices) > 1)
                                @php $minPrice = min($prices); @endphp
                                <tr class="table-info">
                                    <td colspan="3" class="text-end align-middle">
                                        <small class="text-muted">أفضل سعر:</small>
                                    </td>
                                    @foreach($suppliersList as $supplierId => $supplier)
                                    <td class="text-center align-middle supplier-cell" data-supplier-id="{{ $supplierId }}">
                                        @if(isset($prices[$supplierId]) && $prices[$supplierId] == $minPrice)
                                            <span class="badge bg-success">
                                                <i class="fas fa-trophy"></i> الأفضل
                                            </span>
                                        @endif
                                    </td>
                                    @endforeach
                                </tr>
                                @endif
                                @endforeach
                            </tbody>

                            <tfoot class="table-light" style="position: sticky; bottom: 0; z-index: 5;">
                                {{-- المصروفات الإضافية --}}
                                <tr class="table-warning">
                                    <th colspan="3" class="text-center align-middle">
                                        <h6 class="mb-0">
                                            <i class="fas fa-truck me-2"></i> مصروفات إضافية
                                        </h6>
                                    </th>
                                    @foreach($suppliersList as $supplierId => $supplier)
                                        @php $st = $supplierStats[$supplierId]; @endphp
                                        <th class="text-center align-middle supplier-column"
                                            data-supplier-id="{{ $supplierId }}">
                                            <div class="d-flex flex-column align-items-center">
                                                @if($st['expenses'] > 0)
                                                    <span class="badge bg-warning text-dark fs-6">
                                                        + {{ number_format($st['expenses'], 3) }}
                                                    </span>
                                                    @if($st['expense_desc'])
                                                        <small class="text-muted" title="{{ $st['expense_desc'] }}">
                                                            <i class="fas fa-info-circle me-1"></i>
                                                            {{ Str::limit($st['expense_desc'], 15) }}
                                                        </small>
                                                    @endif
                                                @else
                                                    <span class="text-muted fst-italic">-</span>
                                                @endif
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>

                                {{-- الإجمالي النهائي --}}
                                <tr class="table-success" style="border-top: 3px solid #28a745;">
                                    <th colspan="3" class="text-center align-middle">
                                        <h5 class="mb-0 fw-bold">
                                            <i class="fas fa-check-circle me-2"></i> الإجمالي النهائي
                                        </h5>
                                    </th>
                                    @foreach($suppliersList as $supplierId => $supplier)
                                        @php
                                            $st = $supplierStats[$supplierId];
                                            $percentage = $itemsCount > 0 ? round(($st['priced'] / $itemsCount) * 100, 1) : 0;
                                        @endphp
                                        <th class="text-center align-middle supplier-column"
                                            data-supplier-id="{{ $supplierId }}">
                                            <div class="d-flex flex-column align-items-center">
                                                @if($st['final'] > 0)
                                                    <span class="badge bg-success fs-5 fw-bold" style="font-size: 1.2rem;">
                                                        {{ number_format($st['final'], 3) }}
                                                    </span>
                                                    <small class="text-muted">{{ $st['currency'] }}</small>
                                                    <small class="text-info mt-1 d-block">
                                                        <i class="fas fa-chart-pie me-1"></i>
                                                        {{ $st['priced'] }}/{{ $itemsCount }}
                                                        <span class="text-muted">({{ $percentage }}%)</span>
                                                    </small>
                                                @else
                                                    <span class="text-muted fst-italic">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        لا توجد عروض
                                                    </span>
                                                @endif
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>

                                {{-- الأفضل سعراً --}}
                                <tr class="table-info">
                                    <th colspan="3" class="text-center align-middle">
                                        <h6 class="mb-0 fw-bold">
                                            <i class="fas fa-trophy me-2"></i> الأفضل سعراً (بعد المصروفات)
                                        </h6>
                                    </th>
                                    @foreach($suppliersList as $supplierId => $supplier)
                                        @php
                                            $st = $supplierStats[$supplierId];
                                            $isCheapest = $st['final'] > 0 && $st['final'] == $minFinalTotal;
                                        @endphp
                                        <th class="text-center align-middle supplier-column"
                                            data-supplier-id="{{ $supplierId }}">
                                            @if($isCheapest)
                                                <div class="d-flex flex-column align-items-center">
                                                    <span class="badge bg-success" style="font-size: 1rem;">
                                                        <i class="fas fa-trophy me-1"></i> الأفضل
                                                    </span>
                                                    <small class="text-muted mt-1">
                                                        {{ number_format($minFinalTotal, 3) }}
                                                    </small>
                                                </div>
                                            @elseif($st['final'] > 0)
                                                @php
                                                    $difference = $st['final'] - $minFinalTotal;
                                                    $percentageDiff = $minFinalTotal > 0 ? round(($difference / $minFinalTotal) * 100, 1) : 0;
                                                @endphp
                                                <div class="d-flex flex-column align-items-center">
                                                    <small class="text-danger fw-bold">
                                                        +{{ number_format($difference, 3) }}
                                                    </small>
                                                    <small class="text-muted">({{ $percentageDiff }}%)</small>
                                                </div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-5">
                        <div class="empty-state">
                            <i class="fas fa-chart-bar fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">لا توجد عروض للمقارنة</h4>
                            <p class="text-muted mb-4">لم يتم إدخال أي عروض من الموردين بعد.</p>
                            <a href="{{ route('supplier-quotations.index', $quotation->id) }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i> إدخال عروض جديدة
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- ملاحظات الموردين + إجراءات سريعة -->
            @if(!empty($suppliersList))
            <div class="row mt-4">
                <div class="col-md-8">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">📝 ملاحظات الموردين</h6>
                            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#notesModal">
                                عرض جميع الملاحظات
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach($suppliersList as $supplierId => $supplier)
                                    @php $st = $supplierStats[$supplierId]; @endphp
                                    @if($st['notes'])
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-light">
                                            <div class="card-header bg-light py-2">
                                                <strong class="d-flex justify-content-between align-items-center">
                                                    {{ $supplier['name'] }}
                                                    <span class="badge bg-info">{{ $st['response']->currency_used ?? 'LYD' }}</span>
                                                </strong>
                                            </div>
                                            <div class="card-body py-2">
                                                <p class="mb-0 text-truncate" style="max-height: 60px; overflow: hidden;">
                                                    {{ Str::limit($st['notes'], 100) }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border-success">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0">⚡ إجراءات سريعة</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                @can('quotations.create')
                                    <a href="{{ route('supplier-quotations.index', $quotation->id) }}"
                                       class="btn btn-primary">
                                        <i class="fas fa-edit me-2"></i> تعديل العروض
                                    </a>

                                    @if($quotation->isComparisonOpen())
                                    <a href="{{ route('purchase_orders.create') }}?quotation_id={{ $quotation->id }}"
                                       class="btn btn-success">
                                        <i class="fas fa-shopping-cart me-2"></i> إنشاء أمر توريد
                                    </a>

                                    <button type="button"
                                            class="btn btn-danger"
                                            onclick="closeComparison({{ $quotation->id }})">
                                        <i class="fas fa-lock me-2"></i> إغلاق المقارنة
                                    </button>
                                    @else
                                    <button class="btn btn-secondary" disabled>
                                        <i class="fas fa-lock me-2"></i> المقارنة مغلقة
                                    </button>
                                    @endif
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- مودال ملاحظات الموردين -->
<div class="modal fade" id="notesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">📝 ملاحظات جميع الموردين</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    @foreach($suppliersList as $supplierId => $supplier)
                        @php $st = $supplierStats[$supplierId]; @endphp
                        @if($st['notes'])
                        <div class="col-md-12 mb-3">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <strong>{{ $supplier['name'] }}</strong>
                                    <span class="badge bg-secondary float-end">{{ $st['response']->currency_used ?? 'LYD' }}</span>
                                </div>
                                <div class="card-body">
                                    <p class="mb-0">{{ $st['notes'] }}</p>
                                    @if($st['response']->submitted_at)
                                    <small class="text-muted mt-2 d-block">
                                        <i class="fas fa-clock me-1"></i>
                                        {{ $st['response']->submitted_at->format('Y-m-d H:i') }}
                                    </small>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- مودال تفاصيل الإجماليات -->
<div class="modal fade" id="totalsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-chart-bar me-2"></i> تفاصيل الإجماليات والمقارنة
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- ملخص الإجماليات -->
                    <div class="col-md-6">
                        <div class="card border-primary mb-4">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="fas fa-list-alt me-2"></i> ملخص الإجماليات</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>المورد</th>
                                            <th class="text-center">عدد الأصناف</th>
                                            <th class="text-end">الإجمالي</th>
                                            <th class="text-end">المصروفات</th>
                                            <th class="text-end">الإجمالي النهائي</th>
                                            <th class="text-center">النسبة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($suppliersList as $supplierId => $supplier)
                                            @php
                                                $st = $supplierStats[$supplierId];
                                                $percentage = $itemsCount > 0 ? round(($st['priced'] / $itemsCount) * 100, 1) : 0;
                                            @endphp
                                            <tr>
                                                <td><strong>{{ $supplier['name'] }}</strong></td>
                                                <td class="text-center">
                                                    <span class="badge bg-{{ $st['priced'] > 0 ? 'info' : 'secondary' }}">
                                                        {{ $st['priced'] }}
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    @if($st['total'] > 0)
                                                        <span class="fw-bold text-success">{{ number_format($st['total'], 3) }}</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    @if($st['expenses'] > 0)
                                                        <span class="fw-bold text-warning">+ {{ number_format($st['expenses'], 3) }}</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    @if($st['final'] > 0)
                                                        <span class="fw-bold text-success">{{ number_format($st['final'], 3) }}</span>
                                                        <small class="text-muted">
                                                            @if(!empty($supplier['currency_summary']))
                                                                @foreach($supplier['currency_summary'] as $currency => $amount)
                                                                    <span class="badge bg-light text-dark border ms-1">{{ $currency }}</span>
                                                                @endforeach
                                                            @endif
                                                        </small>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-{{ $percentage > 50 ? 'success' : ($percentage > 25 ? 'warning' : 'danger') }}"
                                                             role="progressbar"
                                                             style="width: {{ $percentage }}%"
                                                             aria-valuenow="{{ $percentage }}"
                                                             aria-valuemin="0"
                                                             aria-valuemax="100">
                                                            {{ $percentage }}%
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- تحليل المقارنة -->
                    <div class="col-md-6">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i> تحليل المقارنة (بعد المصروفات)</h6>
                            </div>
                            <div class="card-body">
                                @if($bestSupplierId)
                                    @php
                                        $bestSt = $supplierStats[$bestSupplierId];
                                        $bestName = $suppliersList[$bestSupplierId]['name'];
                                    @endphp
                                    <div class="alert alert-success">
                                        <h6><i class="fas fa-trophy me-2"></i> أفضل عرض شامل</h6>
                                        <p class="mb-1"><strong>{{ $bestName }}</strong></p>
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <td>إجمالي الأصناف:</td>
                                                <td class="text-end">{{ number_format($bestSt['total'], 3) }}</td>
                                            </tr>
                                            @if($bestSt['expenses'] > 0)
                                            <tr>
                                                <td>مصروفات ({{ $bestSt['expense_desc'] ?: 'إضافية' }}):</td>
                                                <td class="text-end text-warning">+ {{ number_format($bestSt['expenses'], 3) }}</td>
                                            </tr>
                                            @endif
                                            <tr class="fw-bold">
                                                <td>الإجمالي النهائي:</td>
                                                <td class="text-end text-success">{{ number_format($bestSt['final'], 3) }}</td>
                                            </tr>
                                        </table>
                                    </div>

                                    <div class="mt-3">
                                        <h6>مقارنة مع الموردين الآخرين:</h6>
                                        <ul class="list-group">
                                            @foreach($supplierStats as $sid => $st)
                                                @if($st['final'] > 0 && $st['final'] != $minFinalTotal)
                                                    @php
                                                        $difference = $st['final'] - $minFinalTotal;
                                                        $percentageDiff = $minFinalTotal > 0 ? round(($difference / $minFinalTotal) * 100, 2) : 0;
                                                    @endphp
                                                    <li class="list-group-item">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <strong>{{ $suppliersList[$sid]['name'] }}</strong>
                                                                @if($st['expenses'] > 0)
                                                                    <br>
                                                                    <small class="text-warning">
                                                                        +{{ number_format($st['expenses'], 3) }} مصروفات
                                                                    </small>
                                                                @endif
                                                            </div>
                                                            <div class="text-end">
                                                                <span class="badge bg-danger">
                                                                    أعلى بـ {{ number_format($difference, 3) }}
                                                                </span>
                                                                <br>
                                                                <small class="text-muted">({{ $percentageDiff }}%)</small>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @endif
                                            @endforeach
                                        </ul>
                                    </div>
                                @else
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        لا توجد بيانات كافية للمقارنة
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                <button type="button" class="btn btn-primary" onclick="printComparisonReport()">
                    <i class="fas fa-print me-2"></i> طباعة التقرير
                </button>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     محتوى الطباعة (مخفي) - يُنسخ إلى نافذة الطباعة
     ===================================================================== --}}
<div id="print-content" style="display:none;">
    <div class="print-container {{ $printFontClass }}">

        {{-- رأس التقرير: سطر واحد مضغوط --}}
        <table class="rep-header">
            <tr>
                <td class="rh-logo">
                    <img src="{{ asset('img/logoo.png') }}" alt="Logo">
                </td>
                <td class="rh-title">
                    <div class="report-title">مقارنة عروض الموردين</div>
                    <div class="report-subtitle">رقم العرض: {{ $quotation->quotation_number }}</div>
                </td>
                <td class="rh-company">
                    {{ config('app.company_name', 'اسم الشركة') }}
                </td>
            </tr>
        </table>

        {{-- معلومات التقرير: شريط واحد --}}
        <div class="info-bar">
            <span><b>التاريخ:</b> {{ $quotation->created_at->format('Y-m-d') }}</span>
            <span><b>الأصناف:</b> {{ $itemsCount }}</span>
            <span><b>الموردين:</b> {{ $suppliersCount }}</span>
            <span><b>الحالة:</b> {{ $quotation->isComparisonOpen() ? 'مفتوحة' : 'مغلقة' }}</span>
            <span><b>الطباعة:</b> {{ now()->format('Y-m-d H:i') }}</span>
        </div>

        {{-- جدول المقارنة --}}
        <table class="cmp">
            <thead>
                <tr>
                    <th class="c-item">الصنف</th>
                    <th class="c-qty">الكمية</th>
                    <th class="c-unit">الوحدة</th>
                    @foreach($suppliersList as $supplierId => $supplier)
                    <th class="c-sup">
                        {{ $supplier['name'] }}
                        <span class="sub">({{ $supplierStats[$supplierId]['priced'] }}/{{ $itemsCount }})</span>
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($itemsList as $item)
                    @php
                        $rowPrices = [];
                        foreach ($suppliersList as $sid => $s) {
                            $p = $item['suppliers'][$sid]['price'] ?? null;
                            if ($p && is_numeric($p)) {
                                $rowPrices[$sid] = $p;
                            }
                        }
                        $rowMin = count($rowPrices) > 1 ? min($rowPrices) : null;
                    @endphp
                    <tr>
                        <td class="t-right">
                            {{ $item['product_name'] }}
                            @if(!empty($item['barcodes'][0]))
                                <span class="sub">{{ $item['barcodes'][0] }}</span>
                            @endif
                        </td>
                        <td>{{ rtrim(rtrim(number_format($item['quantity'], 3), '0'), '.') }}</td>
                        <td>{{ $item['unit'] }}</td>
                        @foreach($suppliersList as $supplierId => $supplier)
                            @php
                                $p   = $rowPrices[$supplierId] ?? null;
                                $cur = $item['suppliers'][$supplierId]['currency'] ?? '';
                                $isBest = $rowMin !== null && $p !== null && $p == $rowMin;
                            @endphp
                            <td class="{{ $isBest ? 'best' : '' }}">
                                @if($p !== null)
                                    {{ number_format($p, 3) }}<span class="cur">{{ $cur }}</span>
                                @else
                                    <span class="dash">-</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="f-total">
                    <td colspan="3">إجمالي الأصناف</td>
                    @foreach($suppliersList as $supplierId => $supplier)
                        @php $st = $supplierStats[$supplierId]; @endphp
                        <td>
                            @if($st['total'] > 0)
                                {{ number_format($st['total'], 3) }}<span class="cur">{{ $st['currency'] }}</span>
                            @else
                                <span class="dash">-</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr class="f-exp">
                    <td colspan="3">+ مصروفات إضافية</td>
                    @foreach($suppliersList as $supplierId => $supplier)
                        @php $st = $supplierStats[$supplierId]; @endphp
                        <td>
                            @if($st['expenses'] > 0)
                                + {{ number_format($st['expenses'], 3) }}
                                @if($st['expense_desc'])
                                    <span class="sub">{{ Str::limit($st['expense_desc'], 25) }}</span>
                                @endif
                            @else
                                <span class="dash">-</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr class="f-final">
                    <td colspan="3">الإجمالي النهائي</td>
                    @foreach($suppliersList as $supplierId => $supplier)
                        @php
                            $st = $supplierStats[$supplierId];
                            $isCheapest = $st['final'] > 0 && $st['final'] == $minFinalTotal;
                        @endphp
                        <td class="{{ $isCheapest ? 'best-final' : '' }}">
                            @if($st['final'] > 0)
                                <b>{{ number_format($st['final'], 3) }}</b>
                                @if($isCheapest)
                                    <span class="tag-best">✓ الأفضل</span>
                                @elseif($minFinalTotal > 0)
                                    @php
                                        $diff = $st['final'] - $minFinalTotal;
                                        $pct  = round(($diff / $minFinalTotal) * 100, 1);
                                    @endphp
                                    <span class="diff">+{{ number_format($diff, 3) }} ({{ $pct }}%)</span>
                                @endif
                            @else
                                <span class="dash">لا توجد عروض</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        </table>

        {{-- الملاحظات --}}
        @php $notesList = collect($supplierStats)->filter(fn($s) => !empty($s['notes'])); @endphp
        @if($notesList->isNotEmpty())
        <div class="notes-box">
            <div class="box-title">ملاحظات الموردين</div>
            <table class="notes-table">
                @foreach($notesList as $sid => $st)
                <tr>
                    <th>{{ $suppliersList[$sid]['name'] }}</th>
                    <td>{{ $st['notes'] }}</td>
                </tr>
                @endforeach
            </table>
        </div>
        @endif

        {{-- الملخص: سطر واحد --}}
        <div class="summary-line">
            <span>الموردين الذين قدموا عروضاً: <b>{{ count($validFinals) }}</b></span>
            @if($bestSupplierId)
                <span>أفضل عرض شامل: <b>{{ $suppliersList[$bestSupplierId]['name'] }}</b>
                    بقيمة <b>{{ number_format($minFinalTotal, 3) }}</b></span>
            @endif
            <span>المستخدم: <b>{{ auth()->user()->name }}</b></span>
            <span>نظام إدارة المخازن</span>
        </div>
    </div>
</div>

{{-- أنماط الطباعة (تُحقن داخل نافذة الطباعة) --}}
<script type="text/template" id="print-css">
@@page { size: A4 {{ $printOrientation }}; margin: 8mm; }

* { margin: 0; padding: 0; box-sizing: border-box; }

html, body {
    font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
    direction: rtl;
    color: #000;
    background: #fff;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

body { font-size: 10pt; line-height: 1.25; }

.print-container { width: 100%; }
.print-container.fs-md { font-size: 9.5pt; }
.print-container.fs-sm { font-size: 8.5pt; }
.print-container.fs-xs { font-size: 7.5pt; }

/* ---------- الرأس ---------- */
.rep-header { width: 100%; border-collapse: collapse; border-bottom: 2px solid #000; margin-bottom: 2mm; }
.rep-header td { padding: 0 0 2mm 0; vertical-align: middle; }
.rh-logo { width: 25%; text-align: right; }
.rh-logo img { max-height: 14mm; max-width: 40mm; width: auto; height: auto; }
.rh-title { width: 50%; text-align: center; }
.rh-company { width: 25%; text-align: left; font-size: 1.3em; font-weight: bold; }
.report-title { font-size: 1.5em; font-weight: bold; }
.report-subtitle { font-size: 1em; color: #333; margin-top: 0.5mm; }

/* ---------- شريط المعلومات ---------- */
.info-bar {
    display: flex; justify-content: space-between; flex-wrap: wrap; gap: 2mm 6mm;
    padding: 1.5mm 3mm; margin-bottom: 2.5mm;
    background: #f1f1f1; border: 1px solid #ccc; font-size: 0.9em;
}

/* ---------- جدول المقارنة ---------- */
table.cmp { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.cmp thead { display: table-header-group; }   /* يتكرر الرأس في كل صفحة */
table.cmp tfoot { display: table-row-group; }      /* الإجماليات مرة واحدة فقط في النهاية */
table.cmp tr { page-break-inside: avoid; break-inside: avoid; }

table.cmp th, table.cmp td {
    border: 1px solid #888;
    padding: 1mm 1.2mm;
    text-align: center;
    vertical-align: middle;
    word-wrap: break-word;
    overflow-wrap: anywhere;
}

table.cmp thead th { background: #2c3e50; color: #fff; font-weight: bold; font-size: 0.95em; }
table.cmp .c-item { width: 26%; }
table.cmp .c-qty  { width: 7%; }
table.cmp .c-unit { width: 6%; }

table.cmp tbody tr:nth-child(even) td { background: #f7f7f7; }
table.cmp td.t-right { text-align: right; font-weight: 600; }

.sub  { display: block; font-size: 0.78em; font-weight: normal; color: #555; }
.cur  { font-size: 0.75em; color: #555; margin-right: 1mm; }
.dash { color: #999; }

td.best { background: #d4edda !important; color: #155724; font-weight: bold; }

/* ---------- الإجماليات ---------- */
tr.f-total td { background: #e9ecef !important; font-weight: bold; border-top: 2px solid #000; }
tr.f-exp   td { background: #fff3cd !important; }
tr.f-final td { background: #d4edda !important; font-weight: bold; font-size: 1.05em; border-top: 2px solid #28a745; border-bottom: 2px solid #28a745; }
tr.f-total td:first-child, tr.f-exp td:first-child, tr.f-final td:first-child { text-align: center; }
td.best-final { background: #b8e0c2 !important; color: #0b4a1e; }
.tag-best { display: block; font-size: 0.8em; color: #155724; font-weight: bold; }
.diff     { display: block; font-size: 0.78em; color: #b02a37; font-weight: normal; }

/* ---------- الملاحظات ---------- */
.notes-box { margin-top: 3mm; page-break-inside: avoid; break-inside: avoid; }
.box-title { font-weight: bold; font-size: 1em; border-bottom: 1.5px solid #666; padding-bottom: 0.8mm; margin-bottom: 1.5mm; }
.notes-table { width: 100%; border-collapse: collapse; font-size: 0.9em; }
.notes-table th { width: 18%; background: #e0e0e0; border: 1px solid #999; padding: 1mm 2mm; text-align: right; }
.notes-table td { border: 1px solid #ccc; padding: 1mm 2mm; text-align: right; }

/* ---------- الملخص ---------- */
.summary-line {
    margin-top: 3mm; padding: 1.5mm 3mm;
    display: flex; justify-content: space-between; flex-wrap: wrap; gap: 1mm 6mm;
    background: #f1f1f1; border: 1px solid #ccc; font-size: 0.9em;
    page-break-inside: avoid; break-inside: avoid;
}

/* ---------- أزرار الشاشة (لا تظهر في الطباعة) ---------- */
.print-controls {
    position: fixed; bottom: 0; left: 0; right: 0;
    background: #2c3e50; padding: 10px; text-align: center; z-index: 1000;
}
.print-controls button {
    padding: 8px 24px; margin: 0 6px; border: none; border-radius: 6px;
    font-size: 14px; font-weight: bold; cursor: pointer; color: #fff;
}
.print-controls .pb { background: #28a745; }
.print-controls .cb { background: #dc3545; }

@@media screen {
    body { background: #e9ecef; padding: 10px 10px 70px; }
    .print-container { background: #fff; padding: 8mm; max-width: 1200px; margin: 0 auto; box-shadow: 0 0 8px rgba(0,0,0,.15); }
}
@@media print {
    .print-controls { display: none !important; }
}
</script>

<style>
/* تحسينات التصميم */
.table-responsive { border-radius: 8px; border: 1px solid #dee2e6; }
.sticky-top { position: -webkit-sticky; position: sticky; z-index: 10; }
.supplier-column {
    background-color: rgba(0, 123, 255, 0.05);
    border-left: 2px solid #dee2e6;
    border-right: 2px solid #dee2e6;
}
.supplier-cell { transition: all 0.3s; background-color: white; }
.supplier-cell:hover { background-color: rgba(0, 123, 255, 0.05); transform: scale(1.02); }
.table-striped tbody tr:nth-of-type(odd) { background-color: rgba(0, 0, 0, 0.02); }
.table-info { background-color: rgba(23, 162, 184, 0.1) !important; font-weight: bold; }

.btn-group .btn { margin: 2px; border-radius: 20px !important; }
.btn-group .btn.active { background-color: #007bff; color: white; border-color: #007bff; }

tfoot { box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1); }
tfoot th { padding: 15px 10px !important; border-top: 3px solid #dee2e6 !important; }
.table-success { background-color: rgba(40, 167, 69, 0.05) !important; }
tfoot .badge.fs-6 { font-size: 1rem !important; padding: 8px 12px; border-radius: 20px; }

.loading-overlay {
    position: fixed; inset: 0; background: rgba(255,255,255,.6);
    display: flex; align-items: center; justify-content: center; z-index: 9999;
}

@media (max-width: 768px) {
    .table-responsive { font-size: 12px; }
    .btn-group { overflow-x: auto; white-space: nowrap; display: block; padding-bottom: 10px; }
    .supplier-column { min-width: 120px; }
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {

    // فلترة حسب المورد
    function filterSuppliers(supplierId) {
        if (supplierId === 'all') {
            $('.supplier-column, .supplier-cell').show();
            $('#supplierFilter').val('all');
        } else {
            $('.supplier-column, .supplier-cell').hide();
            $(`.supplier-column[data-supplier-id="${supplierId}"]`).show();
            $(`.supplier-cell[data-supplier-id="${supplierId}"]`).show();
        }
        adjustTableLayout();
    }

    function adjustTableLayout() {
        const visibleColumns = $('thead .supplier-column:visible').length;
        if (visibleColumns > 0) {
            $('thead .supplier-column:visible').css('width', (52 / visibleColumns) + '%');
        }
    }

    $('#supplierFilter').on('change', function() {
        const supplierId = $(this).val();
        $('.supplier-tab, .supplier-tab-all').removeClass('active');
        if (supplierId === 'all') {
            $('.supplier-tab-all').addClass('active');
        } else {
            $(`.supplier-tab[data-supplier-id="${supplierId}"]`).addClass('active');
        }
        filterSuppliers(supplierId);
    });

    $('.supplier-tab-all').on('click', function() {
        $('.supplier-tab, .supplier-tab-all').removeClass('active');
        $(this).addClass('active');
        filterSuppliers('all');
    });

    $('.supplier-tab').on('click', function() {
        const supplierId = $(this).data('supplier-id');
        $('.supplier-tab, .supplier-tab-all').removeClass('active');
        $(this).addClass('active');
        $('#supplierFilter').val(supplierId);
        filterSuppliers(supplierId);
    });

    // فلترة حسب وجود الأسعار
    $('#showOnlyWithPrices').on('change', function() {
        if ($(this).is(':checked')) {
            $('#comparisonTable tbody tr').each(function() {
                const hasPrice = $(this).find('.supplier-cell .fw-bold.text-success').length > 0;
                if (!hasPrice) $(this).hide();
            });
        } else {
            $('#comparisonTable tbody tr').show();
        }
    });

    // إغلاق المقارنة
    window.closeComparison = function(quotationId) {
        if (!confirm('هل تريد إغلاق المقارنة؟\n\nبعد الإغلاق:\n• لا يمكن إضافة عروض جديدة\n• لا يمكن تعديل العروض الحالية\n• يمكنك فقط إنشاء أمر توريد')) {
            return;
        }

        $.ajax({
            url: `/quotations/${quotationId}/close-comparison`,
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            beforeSend: function() {
                $('body').append(`
                    <div class="loading-overlay">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">جاري الإغلاق...</span>
                        </div>
                    </div>
                `);
            },
            success: function() {
                alert('تم إغلاق المقارنة بنجاح');
                location.reload();
            },
            error: function(xhr) {
                let message = 'حدث خطأ أثناء إغلاق المقارنة';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                alert(message);
            },
            complete: function() {
                $('.loading-overlay').remove();
            }
        });
    };
});

// ===================== الطباعة =====================
function printComparisonReport() {
    const printWindow = window.open('', '_blank', 'width=1200,height=800,scrollbars=yes');

    if (!printWindow) {
        alert('تعذر فتح نافذة الطباعة. الرجاء السماح بالنوافذ المنبثقة لهذا الموقع.');
        return;
    }

    const reportTitle = @json('مقارنة عروض الموردين - ' . $quotation->quotation_number);
    const css  = document.getElementById('print-css').textContent;
    const body = document.getElementById('print-content').innerHTML;

    const html =
        '<!DOCTYPE html><html dir="rtl" lang="ar"><head>' +
        '<meta charset="UTF-8">' +
        '<meta name="viewport" content="width=device-width, initial-scale=1.0">' +
        '<title>' + reportTitle + '</title>' +
        '<style>' + css + '</style>' +
        '</head><body>' +
        body +
        '<div class="print-controls">' +
            '<button class="pb" onclick="window.print()">🖨️ طباعة</button>' +
            '<button class="cb" onclick="window.close()">إغلاق</button>' +
        '</div>' +
        '<script>' +
            'window.onload = function () { setTimeout(function () { window.print(); }, 400); };' +
        '<\/script>' +
        '</body></html>';

    printWindow.document.open();
    printWindow.document.write(html);
    printWindow.document.close();
    printWindow.focus();
}
</script>
@endsection