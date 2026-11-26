@extends('layouts.app')

@section('title', 'تقرير وطباعة الحركات المخزنية')

@section('content')
@php
    $allPrintUnits = $projectUnits->map(function ($unit) {
        return [
            'id' => (string) $unit->id,
            'name' => $unit->unit_name,
            'warehouse_id' => (string) $unit->warehouse_id,
        ];
    })->values();
@endphp
<div class="container-fluid">
    <div class="col-lg-12 mx-auto">

        <!-- ========== الفلاتر ========== -->
        <div class="card shadow-lg border-0 mb-4 no-print">
            <div class="card-header bg-gradient-primary text-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-print fa-2x me-3"></i>
                        <div>
                            <h4 class="mb-0 fw-bold">🖨️ تقرير وطباعة الحركات المخزنية</h4>
                            <small class="opacity-75">بالفئات والكميات والقيم</small>
                        </div>
                    </div>
                    <a href="{{ route('stock_movements_report.index') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> رجوع
                    </a> 
                </div>
            </div>

            <div class="card-body p-4">
                <form method="GET" action="{{ route('stock_movements_report_print.index') }}" id="reportForm">

                    <!-- الصف 1: التاريخ -->
                    <div class="filter-section mb-3 p-3 rounded-3">
                        <h6 class="mb-2 text-primary"><i class="fas fa-calendar-alt me-2"></i>الفترة الزمنية</h6>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">من تاريخ</label>
                                <input type="date" name="from_date" id="from_date" class="form-control"
                                    value="{{ $fromDate }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">إلى تاريخ</label>
                                <input type="date" name="to_date" id="to_date" class="form-control"
                                    value="{{ $toDate }}" required>
                            </div>
                            <div class="col-md-6 d-flex align-items-end flex-wrap gap-1">
                                <button type="button" class="btn btn-outline-primary btn-sm quick-date" data-range="today">اليوم</button>
                                <button type="button" class="btn btn-outline-primary btn-sm quick-date" data-range="week">الأسبوع</button>
                                <button type="button" class="btn btn-outline-primary btn-sm quick-date" data-range="month">الشهر</button>
                                <button type="button" class="btn btn-outline-primary btn-sm quick-date" data-range="quarter">الربع</button>
                                <button type="button" class="btn btn-outline-primary btn-sm quick-date" data-range="year">السنة</button>
                            </div>
                        </div>
                    </div>

                    <!-- الصف 2: المخازن + أنواع الحركات -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="filter-section p-3 rounded-3 h-100">
                                <label class="form-label fw-bold small text-success mb-2">
                                    <i class="fas fa-warehouse me-1"></i>المخازن
                                    <span class="badge bg-success ms-1" id="whCount">0</span>
                                </label>
                                <select name="warehouse_ids[]" id="warehouse_ids" multiple
                                    placeholder="اختر المخازن..." autocomplete="off">
                                    @foreach ($userWarehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ in_array($warehouse->id, $warehouseIds) ? 'selected' : '' }}>
                                            🏪 {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">اتركه فارغاً لاختيار الكل</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="filter-section p-3 rounded-3 h-100">
                                <label class="form-label fw-bold small text-warning mb-2">
                                    <i class="fas fa-exchange-alt me-1"></i>أنواع الحركات
                                    <span class="badge bg-warning text-dark ms-1" id="mtCount">0</span>
                                </label>
                                <select name="movement_types[]" id="movement_types" multiple
                                    placeholder="اختر أنواع الحركات..." autocomplete="off">
                                    @foreach ($movementTypes as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ in_array($key, $movementTypesSelected) ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">اتركه فارغاً لاختيار الكل</small>
                            </div>
                        </div>
                    </div>

                    <!-- الصف 3: الفئات + وحدات المشروع -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="filter-section p-3 rounded-3 h-100">
                                <label class="form-label fw-bold small text-info mb-2">
                                    <i class="fas fa-tags me-1"></i>الفئات
                                    <span class="badge bg-info ms-1" id="catCount">0</span>
                                </label>
                                <select name="category_ids[]" id="category_ids" multiple
                                    placeholder="اختر الفئات..." autocomplete="off">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ in_array($category->id, $categoryIds) ? 'selected' : '' }}>
                                            🏷️ {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">اتركه فارغاً لاختيار الكل</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="filter-section p-3 rounded-3 h-100">
                                <label class="form-label fw-bold small text-secondary mb-2">
                                    <i class="fas fa-building me-1"></i>وحدات المشروع
                                    <span class="badge bg-secondary ms-1" id="puCount">0</span>
                                </label>
                                <select name="project_unit_ids[]" id="project_unit_ids" multiple
                                    placeholder="اختر وحدات المشروع..." autocomplete="off">
                                    @foreach ($projectUnits as $unit)
                                        <option value="{{ $unit->id }}"
                                            data-warehouse-id="{{ $unit->warehouse_id }}"
                                            {{ in_array($unit->id, $projectUnitIds) ? 'selected' : '' }}>
                                            🏢 {{ $unit->unit_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1">اتركه فارغاً لاختيار الكل</small>
                            </div>
                        </div>
                    </div>

                    <!-- فلتر الأصناف -->
                    <div class="filter-section p-3 rounded-3 mb-3" id="productFilterSection">
                        <label class="form-label fw-bold small text-primary mb-2">
                            <i class="fas fa-cube me-1"></i>الأصناف (اختياري)
                            <span class="badge bg-primary ms-1" id="prodCount">0</span>
                        </label>
                        <select name="product_ids[]" id="product_ids" multiple
                            placeholder="اختر الأصناف..." autocomplete="off">
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}"
                                    {{ in_array($product->id, $productIds) ? 'selected' : '' }}>
                                    📦 {{ $product->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">اتركه فارغاً لعرض جميع الأصناف</small>
                    </div>

                    <!-- الصف 4: طريقة التجميع + الأزرار -->
                    <div class="filter-section p-3 rounded-3 mb-3">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label fw-bold small text-danger">
                                    <i class="fas fa-layer-group me-1"></i>تجميع التقرير حسب
                                </label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <div class="form-check form-check-inline group-radio">
                                        <input class="form-check-input" type="radio" name="group_by" value="category"
                                            id="gb_category" {{ $groupBy == 'category' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="gb_category">
                                            <i class="fas fa-tags me-1"></i>الفئة
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline group-radio">
                                        <input class="form-check-input" type="radio" name="group_by" value="product"
                                            id="gb_product" {{ $groupBy == 'product' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="gb_product">
                                            <i class="fas fa-cube me-1"></i>الصنف
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline group-radio">
                                        <input class="form-check-input" type="radio" name="group_by" value="warehouse"
                                            id="gb_warehouse" {{ $groupBy == 'warehouse' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="gb_warehouse">
                                            <i class="fas fa-warehouse me-1"></i>المخزن
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline group-radio">
                                        <input class="form-check-input" type="radio" name="group_by" value="movement_type"
                                            id="gb_movement_type" {{ $groupBy == 'movement_type' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="gb_movement_type">
                                            <i class="fas fa-exchange-alt me-1"></i>نوع الحركة
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 d-flex gap-2 justify-content-end">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-search me-2"></i>عرض التقرير
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                                    <i class="fas fa-redo"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════
             ✨ المتغيرات الذكية — مُعرّفة خارج @if لتعمل دائماً
             ═══════════════════════════════════════════════════════════ --}}
        @php
            $showTotalIn    = (($statistics['total_in']    ?? 0) > 0);
            $showTotalOut   = (($statistics['total_out']   ?? 0) > 0);
            $showTotalNet   = (($statistics['total_net']   ?? 0) != 0);
            $showTotalValue = (($statistics['total_value'] ?? 0) > 0);

            // إخفاء صافي الحركة إذا كان تكراراً للإضافات (لا يوجد صرف)
            if ($showTotalIn && !$showTotalOut
                && abs(($statistics['total_net'] ?? 0) - ($statistics['total_in'] ?? 0)) < 0.01) {
                $showTotalNet = false;
            }
            // إخفاء صافي الحركة إذا كان تكراراً للصرف (لا توجد إضافات)
            if ($showTotalOut && !$showTotalIn
                && abs(($statistics['total_net'] ?? 0) + ($statistics['total_out'] ?? 0)) < 0.01) {
                $showTotalNet = false;
            }
        @endphp

        <!-- ========== التقرير ========== -->
        @if($hasFiltered)
        <div id="printableArea">

            <!-- Header للطباعة -->
            <div class="report-header-print">
                <h1>📊 تقرير الحركات المخزنية</h1>
                <div class="subtitle">تقرير مفصل بالفئات والكميات والقيم</div>
                <div class="report-info-print">
                    <div><strong>📅 الفترة:</strong> {{ $filterInfo['from_date'] }} إلى {{ $filterInfo['to_date'] }}</div>
                    <div><strong>👤 المستخدم:</strong> {{ auth()->user()->name }}</div>
                    <div><strong>🕐 الطباعة:</strong> {{ now()->format('Y-m-d H:i') }}</div>
                </div>
            </div>

            <!-- Filter Info -->
            <div class="filter-info-print">
                <div class="row g-2">
                    <div class="col-md-6">
                        <strong>🏪 المخازن:</strong>
                        {{ implode('، ', array_slice($filterInfo['warehouses'], 0, 3)) }}
                        @if(count($filterInfo['warehouses']) > 3)
                            <span class="text-muted">(+{{ count($filterInfo['warehouses']) - 3 }})</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>🔄 أنواع الحركات:</strong>
                        {{ implode('، ', array_slice($filterInfo['movement_types'], 0, 2)) }}
                        @if(count($filterInfo['movement_types']) > 2)
                            <span class="text-muted">(+{{ count($filterInfo['movement_types']) - 2 }})</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>🏷️ الفئات:</strong>
                        {{ implode('، ', array_slice($filterInfo['categories'], 0, 3)) }}
                        @if(count($filterInfo['categories']) > 3)
                            <span class="text-muted">(+{{ count($filterInfo['categories']) - 3 }})</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>📊 التجميع حسب:</strong> {{ $filterInfo['group_by'] }}
                    </div>
                </div>
            </div>

            <!-- Statistics — ✨ ذكية -->
            <div class="stats-grid-print">
                <div class="stat-card-print blue">
                    <div class="stat-label">إجمالي الحركات</div>
                    <div class="stat-value">{{ number_format($statistics['total_count']) }}</div>
                </div>

                @if($showTotalIn)
                <div class="stat-card-print green">
                    <div class="stat-label">إجمالى الكميات المضافة</div>
                    <div class="stat-value">{{ number_format($statistics['total_in'], 2) }}</div>
                </div>
                @endif

                @if($showTotalOut)
                <div class="stat-card-print red">
                    <div class="stat-label">إجمالي الصرف</div>
                    <div class="stat-value">{{ number_format($statistics['total_out'], 2) }}</div>
                </div>
                @endif

                @if($showTotalNet)
                <div class="stat-card-print orange">
                    <div class="stat-label">صافي الحركة</div>
                    <div class="stat-value">{{ number_format($statistics['total_net'], 2) }}</div>
                </div>
                @endif

                @if($showTotalValue)
                <div class="stat-card-print purple">
                    <div class="stat-label">إجمالي القيمة</div>
                    <div class="stat-value">{{ number_format($statistics['total_value'], 2) }}</div>
                </div>
                @endif
            </div>

            {{-- ============ ملخص حسب الفئة أو المخزن ============ --}}
            @if(in_array($groupBy, ['category', 'warehouse']))

                @php
                    $isCategory = ($groupBy === 'category');
                    $groupIcon  = $isCategory ? 'fa-tags' : 'fa-warehouse';
                    $groupLabel = $isCategory ? 'الفئة' : 'المخزن';
                    $groupTitle = $isCategory ? 'تجميع الحركات حسب الفئة' : 'تجميع الحركات حسب المخزن';
                    $headerColor = $isCategory
                        ? 'linear-gradient(135deg, #2c3e50 0%, #34495e 100%)'
                        : 'linear-gradient(135deg, #27ae60 0%, #16a085 100%)';
                    $iconColor  = $isCategory ? 'text-primary' : 'text-success';
                @endphp

                <div class="group-section-print">
                    <div class="group-header-print" style="background: {{ $headerColor }};">
                        <div class="group-title">
                            <i class="fas {{ $groupIcon }} me-2"></i>
                            {{ $groupTitle }}
                        </div>
                        <div class="group-badge">
                            {{ count($groupedData) }} {{ $groupLabel }} | {{ $statistics['total_count'] }} حركة
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table-print table-category-summary">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>{{ $groupLabel }}</th>
                                    <th style="width: 100px;">عدد الأصناف</th>
                                    <th style="width: 100px;">عدد الحركات</th>
                                    @if($showTotalIn)
                                        <th style="width: 110px;">إجمالى الكميات المضافة</th>
                                    @endif
                                    @if($showTotalOut)
                                        <th style="width: 110px;">إجمالي الصرف</th>
                                    @endif
                                    @if($showTotalNet)
                                        <th style="width: 110px;">صافي الحركة</th>
                                    @endif
                                    @if($showTotalValue)
                                        <th style="width: 120px;">إجمالي القيمة</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $grandIn=0; $grandOut=0; $grandNet=0; $grandVal=0;
                                    $grandProd=0; $grandCount=0;
                                @endphp
                                @forelse($groupedData as $index => $group)
                                @php
                                    $grandIn += $group['total_in'];
                                    $grandOut += $group['total_out'];
                                    $grandNet += $group['total_net'];
                                    $grandVal += $group['total_value'];
                                    $grandProd += $group['product_count'];
                                    $grandCount += $group['count'];
                                @endphp
                                <tr>
                                    <td class="text-center fw-bold">{{ $loop->iteration }}</td>
                                    <td style="text-align: right;">
                                        <i class="fas {{ $groupIcon }} {{ $iconColor }} me-2"></i>
                                        <strong>{{ $group['label'] }}</strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary">{{ $group['product_count'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">{{ $group['count'] }}</span>
                                    </td>

                                    @if($showTotalIn)
                                        <td class="text-center qty-in">{{ number_format($group['total_in'], 2) }}</td>
                                    @endif

                                    @if($showTotalOut)
                                        <td class="text-center qty-out">{{ number_format($group['total_out'], 2) }}</td>
                                    @endif

                                    @if($showTotalNet)
                                        <td class="text-center fw-bold {{ $group['total_net'] >= 0 ? 'qty-in' : 'qty-out' }}">
                                            {{ number_format($group['total_net'], 2) }}
                                        </td>
                                    @endif

                                    @if($showTotalValue)
                                        <td class="text-center value-cell">{{ number_format($group['total_value'], 2) }}</td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                        لا توجد بيانات
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            @if(count($groupedData) > 0)
                            <tfoot>
                                <tr style="background: {{ $headerColor }}; color: white; font-weight: 700;">
                                    <td colspan="2" class="text-center">الإجمالي الكلي</td>
                                    <td class="text-center">{{ $grandProd }}</td>
                                    <td class="text-center">{{ $grandCount }}</td>

                                    @if($showTotalIn)
                                        <td class="text-center" style="color: #2ecc71;">{{ number_format($grandIn, 2) }}</td>
                                    @endif

                                    @if($showTotalOut)
                                        <td class="text-center" style="color: #e74c3c;">{{ number_format($grandOut, 2) }}</td>
                                    @endif

                                    @if($showTotalNet)
                                        <td class="text-center">{{ number_format($grandNet, 2) }}</td>
                                    @endif

                                    @if($showTotalValue)
                                        <td class="text-center" style="color: #f39c12;">{{ number_format($grandVal, 2) }}</td>
                                    @endif
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>

            @else
                {{-- ============ عرض تفصيلي (صنف / نوع حركة) ============ --}}
                @forelse($groupedData as $group)
                <div class="group-section-print">
                    <div class="group-header-print">
                        <div class="group-title">
                            <i class="fas fa-folder-open me-2"></i>
                            {{ $group['label'] }}
                            @if($group['sub_label'])
                                <small class="opacity-75">({{ $group['sub_label'] }})</small>
                            @endif
                        </div>
                        <div class="group-badge">
                            {{ $group['count'] }} حركة | {{ $group['product_count'] }} صنف
                        </div>
                    </div>

                    <div class="group-summary-print">
                        @if($showTotalIn)
                        <div class="group-summary-item">
                            <div class="label">إجمالى الكميات المضافة</div>
                            <div class="value in">{{ number_format($group['total_in'], 2) }}</div>
                        </div>
                        @endif

                        @if($showTotalOut)
                        <div class="group-summary-item">
                            <div class="label">إجمالي الصرف</div>
                            <div class="value out">{{ number_format($group['total_out'], 2) }}</div>
                        </div>
                        @endif

                        @if($showTotalNet)
                        <div class="group-summary-item">
                            <div class="label">صافي الحركة</div>
                            <div class="value">{{ number_format($group['total_net'], 2) }}</div>
                        </div>
                        @endif

                        @if($showTotalValue)
                        <div class="group-summary-item">
                            <div class="label">إجمالي القيمة</div>
                            <div class="value value">{{ number_format($group['total_value'], 2) }}</div>
                        </div>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table-print">
                            <thead>
                                <tr>
                                    <th style="width: 30px;">#</th>
                                    <th style="width: 75px;">التاريخ</th>
                                    <th>المخزن</th>
                                    <th>نوع الحركة</th>
                                    <th>رقم الإذن</th>
                                    <th>الصنف</th>
                                    <th style="width: 50px;">الوحدة</th>
                                    <th style="width: 60px;">الكمية</th>
                                    <th style="width: 60px;">سعر الوحدة</th>
                                    @if($showTotalValue)
                                        <th style="width: 70px;">الإجمالي</th>
                                    @endif
                                    <th style="width: 80px;">وحدة المشروع</th>
                                    <th style="width: 70px;">المستخدم</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $index => $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ \Carbon\Carbon::parse($item['date'])->format('Y-m-d') }}</td>
                                    <td>{{ $item['warehouse'] }}</td>
                                    <td>
                                        <span class="badge-type-print {{ $item['quantity'] > 0 ? 'in' : 'out' }}">
                                            {{ $item['movement_type_label'] }}
                                        </span>
                                    </td>
                                    <td>{{ $item['reference'] }}</td>
                                    <td style="text-align: right;">
                                        {{ $item['product_name'] }}
                                        @if($item['product_barcode'])
                                            <br><small style="color: #7f8c8d;">{{ $item['product_barcode'] }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item['unit'] }}</td>
                                    <td class="{{ $item['quantity'] > 0 ? 'qty-in' : 'qty-out' }}">
                                        {{ number_format($item['quantity'], 2) }}
                                    </td>
                                    <td>{{ number_format($item['unit_price'], 2) }}</td>

                                    @if($showTotalValue)
                                        <td class="value-cell">{{ number_format($item['total_value'], 2) }}</td>
                                    @endif

                                    <td>{{ $item['project_unit'] }}</td>
                                    <td>{{ $item['user'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @empty
                <div class="text-center py-5 bg-white rounded-3 shadow-sm">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">لا توجد بيانات مطابقة للفلاتر المحددة</h4>
                </div>
                @endforelse
            @endif

            <!-- Footer -->
            <div class="report-footer-print">
        <p style="font-weight: 800; color: #198754; font-size: 11px;">
    تم إنشاء هذا التقرير بواسطة مدير إدارة المخازن : محمود جمعة
</p>
                <p>
                    <strong> نظام إدارة المخزون</strong> |
                    {{ count($groupedData) }} مجموعة |
                    {{ $statistics['total_count'] }} حركة |
                    {{ $statistics['total_products'] }} صنف |
                    {{ $statistics['total_warehouses'] }} مخزن
                </p>
                <p style="font-size: 9px; color: #999;">
                    تاريخ الطباعة: {{ now()->format('Y-m-d H:i:s') }} | المستخدم: {{ auth()->user()->name }}
                </p>
            </div>
        </div>

        <!-- أزرار الطباعة -->
        <div class="d-flex justify-content-center gap-3 my-4 no-print">
            <button onclick="printReport()" class="btn btn-primary btn-lg px-5">
                <i class="fas fa-print me-2"></i> طباعة التقرير
            </button>
            <button onclick="exportToExcel()" class="btn btn-success btn-lg px-5">
                <i class="fas fa-file-excel me-2"></i> تصدير Excel
            </button>
        </div>
        @else
        <div class="text-center py-5 bg-white rounded-3 shadow-sm">
            <i class="fas fa-filter fa-4x text-primary mb-3"></i>
            <h4 class="text-muted">اختر الفلاتر ثم اضغط "عرض التقرير"</h4>
            <p class="text-muted">سيظهر التقرير هنا مع إمكانية الطباعة والتصدير</p>
        </div>
        @endif

    </div>
</div>

<!-- ============ Tom Select CSS + JS ============ -->
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<style>
.bg-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.filter-section { background: #f8f9fa; border: 1px solid #e9ecef; }

/* ============================================================
   Tom Select Custom Styling
   ============================================================ */
.ts-wrapper.form-select { padding: 0 !important; border: none !important; }
.ts-wrapper .ts-control {
    min-height: 44px !important;
    border-radius: 10px !important;
    border: 2px solid #e9ecef !important;
    padding: 6px 10px !important;
    background: white !important;
    transition: all 0.2s ease !important;
    font-size: 13px !important;
    box-shadow: none !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 4px !important;
}
.ts-wrapper.focus .ts-control {
    border-color: #667eea !important;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15) !important;
    outline: none !important;
}
.ts-wrapper .ts-control > input {
    font-size: 13px !important;
    padding: 4px 6px !important;
    border: none !important;
    outline: none !important;
    background: transparent !important;
    min-width: 100px !important;
    flex: 1 !important;
}
.ts-wrapper.multi .ts-control > div {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    color: white !important;
    border: none !important;
    border-radius: 6px !important;
    padding: 4px 10px !important;
    margin: 2px !important;
    font-size: 12px !important;
    font-weight: 500 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    transition: transform 0.15s ease, box-shadow 0.15s ease !important;
    line-height: 1.4 !important;
}
.ts-wrapper.multi .ts-control > div:hover {
    transform: translateY(-1px) !important;
    box-shadow: 0 3px 8px rgba(102, 126, 234, 0.3) !important;
}
.ts-wrapper.multi .ts-control > div > a,
.ts-wrapper.plugin-remove_button .item .remove {
    color: white !important;
    border: none !important;
    background: transparent !important;
    font-size: 14px !important;
    font-weight: bold !important;
    padding: 0 4px !important;
    margin-left: 4px !important;
    opacity: 0.8 !important;
    line-height: 1 !important;
    transition: opacity 0.15s, background 0.15s !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    text-decoration: none !important;
    border-radius: 3px !important;
}
.ts-wrapper.multi .ts-control > div > a:hover,
.ts-wrapper.plugin-remove_button .item .remove:hover {
    opacity: 1 !important;
    background: rgba(255,255,255,0.2) !important;
}
.ts-dropdown {
    border: 2px solid #667eea !important;
    border-radius: 10px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
    margin-top: 4px !important;
    z-index: 9999 !important;
    overflow: hidden !important;
    background: white !important;
    max-height: 320px !important;
}
.ts-dropdown .option {
    padding: 10px 14px !important;
    font-size: 13px !important;
    transition: background 0.15s !important;
    cursor: pointer !important;
    border-bottom: 1px solid #f1f3f5 !important;
}
.ts-dropdown .option:last-child { border-bottom: none !important; }
.ts-dropdown .option:hover,
.ts-dropdown .option.active {
    background: #667eea !important;
    color: white !important;
}
.ts-dropdown .option.selected {
    background: #e8ecff !important;
    color: #667eea !important;
    font-weight: 600 !important;
}
.ts-dropdown .option.selected.active {
    background: #667eea !important;
    color: white !important;
}
.ts-wrapper .ts-control > input::placeholder {
    color: #adb5bd !important;
    font-size: 13px !important;
}
.ts-wrapper .clear-button {
    color: #dc3545 !important;
    font-size: 18px !important;
    font-weight: bold !important;
    margin-left: 8px !important;
    cursor: pointer !important;
}
.group-radio {
    padding: 6px 14px;
    border: 2px solid #e9ecef;
    border-radius: 20px;
    background: white;
    transition: all 0.2s;
    cursor: pointer;
}
.group-radio:hover { border-color: #667eea; }
.group-radio input:checked ~ label { color: #667eea; font-weight: 700; }

/* ============================================================
   Report Styles (شاشة)
   ============================================================ */
.report-header-print {
    text-align: center;
    padding: 20px;
    border-bottom: 3px solid #2c3e50;
    margin-bottom: 15px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 10px;
}
.report-header-print h1 { margin: 5px 0; font-size: 24px; font-weight: 700; }
.report-header-print .subtitle { font-size: 14px; opacity: 0.9; }
.report-info-print {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid rgba(255,255,255,0.3);
}
.filter-info-print {
    background: white;
    border-radius: 8px;
    padding: 12px 20px;
    margin-bottom: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    font-size: 11px;
}

/* ============================================================
   ✨ Statistics Cards — محسّنة (تكبير + تلوين)
   ============================================================ */
.stats-grid-print {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.stat-card-print {
    border-radius: 12px;
    padding: 18px 14px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.12);
    border: none;
    color: white;
    position: relative;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.stat-card-print::before {
    content: '';
    position: absolute;
    top: -30%;
    right: -30%;
    width: 120px;
    height: 120px;
    background: rgba(255,255,255,0.08);
    border-radius: 50%;
    pointer-events: none;
}
.stat-card-print:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(0,0,0,0.18);
}
.stat-card-print.blue   { background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); }
.stat-card-print.green  { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); }
.stat-card-print.red    { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }
.stat-card-print.orange { background: linear-gradient(135deg, #f39c12 0%, #d68910 100%); }
.stat-card-print.purple { background: linear-gradient(135deg, #9b59b6 0%, #7d3c98 100%); }

.stat-card-print .stat-label {
    font-size: 13px;
    color: rgba(255,255,255,0.95);
    margin-bottom: 8px;
    font-weight: 600;
    letter-spacing: 0.3px;
    position: relative;
    z-index: 1;
    text-shadow: 0 1px 2px rgba(0,0,0,0.15);
}
.stat-card-print .stat-value {
    font-size: 24px;
    font-weight: 800;
    color: #ffffff;
    position: relative;
    z-index: 1;
    text-shadow: 0 1px 3px rgba(0,0,0,0.2);
    line-height: 1.2;
}

.group-section-print {
    background: white;
    border-radius: 10px;
    margin-bottom: 15px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.group-header-print {
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    color: white;
    padding: 10px 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.group-header-print .group-title { font-size: 15px; font-weight: 700; }
.group-header-print .group-badge {
    background: rgba(255,255,255,0.2);
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
}
.group-summary-print {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1px;
    background: #ecf0f1;
}
.group-summary-item {
    background: #f8f9fa;
    padding: 8px;
    text-align: center;
    font-size: 11px;
}
.group-summary-item .label { color: #7f8c8d; margin-bottom: 3px; font-size: 10px; }
.group-summary-item .value { font-weight: 700; font-size: 13px; color: #2c3e50; }
.group-summary-item .value.in { color: #27ae60; }
.group-summary-item .value.out { color: #e74c3c; }
.group-summary-item .value.value { color: #9b59b6; }

.table-print {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
}
.table-print thead tr { background: #34495e; color: white; }
.table-print thead th {
    text-align: center;
    padding: 8px 5px;
    font-weight: 600;
    font-size: 10px;
    border: 1px solid #2c3e50;
}
.table-print tbody td {
    text-align: center;
    padding: 6px 4px;
    border: 1px solid #dee2e6;
    font-size: 10px;
}
.table-print tbody tr:nth-child(even) { background-color: #f8f9fa; }
.table-print tfoot td { padding: 10px 5px; border: 1px solid #2c3e50; }

.table-category-summary { font-size: 12px; }
.table-category-summary thead th { font-size: 12px; padding: 10px 6px; }
.table-category-summary tbody td { padding: 10px 6px; font-size: 12px; }
.table-category-summary tbody tr:hover { background-color: #e8f4fd; }

.qty-in { color: #27ae60; font-weight: 700; }
.qty-out { color: #e74c3c; font-weight: 700; }
.value-cell { color: #9b59b6; font-weight: 700; }
.badge-type-print {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 9px;
    background: #ecf0f1;
    color: #2c3e50;
}
.badge-type-print.in { background: #d4edda; color: #155724; }
.badge-type-print.out { background: #f8d7da; color: #721c24; }

.report-footer-print {
    margin-top: 20px;
    text-align: center;
    font-size: 10px;
    color: #6c757d;
    border-top: 2px solid #dee2e6;
    padding-top: 12px;
}

/* ============================================================
   ✨ PRINT STYLES — محسّنة
   ============================================================ */
@media print {
    /* ═══ ضبط الصفحة — A4 Landscape ═══ */
    @page {
        size: A4 landscape;
        margin: 6mm 5mm 6mm 5mm;
    }

    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
    }

    html, body {
        background: white !important;
        padding: 0 !important;
        margin: 0 !important;
        font-size: 10.5px !important;
        line-height: 1.35 !important;
        font-family: 'Segoe UI', 'Tahoma', 'Arial', sans-serif !important;
        height: auto !important;
        min-height: 0 !important;
        overflow: visible !important;
    }

    /* ═══ إخفاء كل العناصر غير المطلوبة ═══ */
    .no-print,
    nav, header, footer,
    .sidebar, .navbar,
    .filter-section,
    #reportForm,
    .card-header,
    .d-flex.justify-content-center.gap-3.my-4,
    button,
    .btn {
        display: none !important;
    }

    /* ✨ إخفاء بطاقة الفلاتر (التي تحمل .no-print) فقط */
    .card.no-print {
        display: none !important;
    }

    /* ✨ تصفير البطاقات الأخرى (بدون إخفائها) */
    .card {
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        margin: 0 !important;
    }

    .card-body { padding: 0 !important; }

    .container-fluid,
    .container-fluid > .col-lg-12 {
        display: block !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
    }

    /* ═══ منع الصفحة الفاضية ═══ */
    #printableArea {
        display: block !important;
        padding: 0 !important;
        margin: 0 !important;
        height: auto !important;
        min-height: 0 !important;
        page-break-after: avoid !important;
        page-break-inside: auto !important;
        break-after: avoid !important;
    }

    #printableArea > *:last-child,
    #printableArea *:last-child,
    .report-footer-print {
        page-break-after: avoid !important;
        break-after: avoid !important;
        margin-bottom: 0 !important;
        padding-bottom: 0 !important;
    }

    /* ═══ Header الطبع ═══ */
    .report-header-print {
        padding: 10px 14px !important;
        margin-bottom: 10px !important;
        border-radius: 6px !important;
        page-break-after: avoid;
        break-after: avoid;
    }
    .report-header-print h1 {
        font-size: 19px !important;
        margin: 0 0 4px 0 !important;
    }
    .report-header-print .subtitle {
        font-size: 11.5px !important;
    }
    .report-info-print {
        font-size: 9.5px !important;
        margin-top: 7px !important;
        padding-top: 7px !important;
        gap: 10px;
    }

    /* ═══ Filter Info ═══ */
    .filter-info-print {
        padding: 8px 12px !important;
        margin-bottom: 10px !important;
        font-size: 9.5px !important;
        box-shadow: none !important;
        border: 1px solid #dee2e6 !important;
        page-break-after: avoid;
        break-after: avoid;
    }
    .filter-info-print strong { font-size: 10px !important; }

    /* ═══ Statistics Cards — تكبير وتلوين ═══ */
    .stats-grid-print {
        display: grid !important;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)) !important;
        gap: 7px !important;
        margin-bottom: 12px !important;
        page-break-after: avoid;
        break-after: avoid;
    }
    .stat-card-print {
        padding: 10px 8px !important;
        border-radius: 7px !important;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08) !important;
        border: none !important;
        color: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .stat-card-print.blue   { background: linear-gradient(135deg, #3498db, #2980b9) !important; }
    .stat-card-print.green  { background: linear-gradient(135deg, #27ae60, #229954) !important; }
    .stat-card-print.red    { background: linear-gradient(135deg, #e74c3c, #c0392b) !important; }
    .stat-card-print.orange { background: linear-gradient(135deg, #f39c12, #d68910) !important; }
    .stat-card-print.purple { background: linear-gradient(135deg, #9b59b6, #7d3c98) !important; }

    .stat-card-print .stat-label {
        font-size: 9.5px !important;
        margin-bottom: 5px !important;
        color: rgba(255,255,255,0.95) !important;
        font-weight: 600 !important;
        letter-spacing: 0.2px;
        text-shadow: 0 1px 1px rgba(0,0,0,0.15);
    }
    .stat-card-print .stat-value {
        font-size: 17px !important;
        font-weight: 800 !important;
        color: #ffffff !important;
        text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    /* ═══ Group Sections ═══ */
    .group-section-print {
        margin-bottom: 8px !important;
        border-radius: 6px !important;
        box-shadow: none !important;
        border: 1px solid #dee2e6 !important;
        page-break-inside: auto;
        break-inside: auto;
    }
    .group-header-print {
        padding: 7px 12px !important;
        page-break-after: avoid;
        break-after: avoid;
    }
    .group-header-print .group-title { font-size: 13.5px !important; }
    .group-header-print .group-badge {
        font-size: 11.5px !important;
        padding: 3px 8px !important;
    }

    .group-summary-print {
        page-break-after: avoid;
        break-after: avoid;
    }
    .group-summary-item {
        padding: 6px !important;
        font-size: 11.5px !important;
    }
    .group-summary-item .label { font-size: 10.5px !important; margin-bottom: 2px !important; }
    .group-summary-item .value { font-size: 14px !important; }

    /* ═══ Tables ═══ */
    .table-print,
    .table-category-summary {
        font-size: 11.5px !important;
        page-break-inside: auto;
    }
    .table-print thead,
    .table-category-summary thead {
        display: table-header-group;
    }
    .table-print thead tr,
    .table-category-summary thead tr {
        background: #34495e !important;
        color: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-print thead th,
    .table-category-summary thead th {
        font-size: 11.5px !important;
        padding: 5px 4px !important;
        border: 1px solid #2c3e50 !important;
        line-height: 1.25 !important;
    }
    .table-print tbody td,
    .table-category-summary tbody td {
        font-size: 11.5px !important;
        padding: 4px 4px !important;
        border: 1px solid #dee2e6 !important;
        line-height: 1.3 !important;
    }
    .table-print tbody tr,
    .table-category-summary tbody tr {
        page-break-inside: avoid;
        break-inside: avoid;
    }
    .table-print tbody tr:nth-child(even),
    .table-category-summary tbody tr:nth-child(even) {
        background-color: #f8f9fa !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-print tfoot td,
    .table-category-summary tfoot td {
        font-size: 12.5px !important;
        padding: 6px 4px !important;
        font-weight: 800 !important;
        border: 1px solid #2c3e50 !important;
    }

    /* ═══ Badges & Cells ═══ */
    .badge-type-print {
        padding: 2px 6px !important;
        font-size: 10.5px !important;
        border-radius: 8px !important;
    }
    .badge {
        font-size: 8.5px !important;
        padding: 2px 6px !important;
    }
    .qty-in, .qty-out, .value-cell {
        font-weight: 800 !important;
    }

    /* ═══ Footer ═══ */
    .report-footer-print {
        margin-top: 10px !important;
        padding-top: 8px !important;
        font-size: 8.5px !important;
        border-top: 2px solid #2c3e50 !important;
    }
    .report-footer-print p { margin: 2px 0 !important; }

    /* ═══ إزالة الأنماط التفاعلية ═══ */
    .table-category-summary tbody tr:hover,
    .table-print tbody tr:hover {
        background-color: transparent !important;
    }

    /* ═══ منع كسر الصفوف ═══ */
    tr, td, th {
        page-break-inside: avoid;
        break-inside: avoid;
    }

    /* ═══ إذا لم توجد بيانات ═══ */
    .text-center.py-5 {
        padding: 15px !important;
    }
    .text-center.py-5 h4 {
        font-size: 12px !important;
    }
    .text-center.py-5 i {
        font-size: 18px !important;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .group-summary-print { grid-template-columns: repeat(2, 1fr); }
    .stats-grid-print { grid-template-columns: repeat(2, 1fr); }
}
</style>

<script>
(function() {
    'use strict';

    var tomSelectInstances = {};

    // ============================================================
    // تهيئة Tom Select
    // ============================================================
    function initTomSelects() {
        if (typeof TomSelect === 'undefined') {
            console.warn('Tom Select غير محمّل');
            return;
        }

        var baseConfig = {
            plugins: ['remove_button', 'clear_button'],
            persist: false,
            create: false,
            maxItems: null,
            hideSelected: false,
            closeAfterSelect: false,
            placeholder: 'اختر...',
            render: {
                option: function(data, escape) {
                    return '<div>' + escape(data.text) + '</div>';
                },
                item: function(data, escape) {
                    return '<div>' + escape(data.text) + '</div>';
                }
            }
        };

        tomSelectInstances.warehouse = new TomSelect('#warehouse_ids', Object.assign({}, baseConfig, {
            placeholder: 'اختر المخازن...',
            onChange: function() {
                filterPrintUnitsByWarehouses();
                updateCounts();
            }
        }));

        tomSelectInstances.movement_types = new TomSelect('#movement_types', Object.assign({}, baseConfig, {
            placeholder: 'اختر أنواع الحركات...',
            onChange: function() { updateCounts(); }
        }));

        tomSelectInstances.category = new TomSelect('#category_ids', Object.assign({}, baseConfig, {
            placeholder: 'اختر الفئات...',
            onChange: function() { updateCounts(); }
        }));

        tomSelectInstances.project_unit = new TomSelect('#project_unit_ids', Object.assign({}, baseConfig, {
            placeholder: 'اختر وحدات المشروع...',
            onChange: function() { updateCounts(); }
        }));
        window.allPrintUnits = @json($allPrintUnits);
        filterPrintUnitsByWarehouses();

        tomSelectInstances.product = new TomSelect('#product_ids', Object.assign({}, baseConfig, {
            placeholder: 'اختر الأصناف...',
            onChange: function() { updateCounts(); }
        }));

        updateCounts();
    }

    function filterPrintUnitsByWarehouses() {
        var ts = tomSelectInstances.project_unit;
        if (!ts) {
            return;
        }
        var selectedWh = [];
        if (tomSelectInstances.warehouse) {
            selectedWh = tomSelectInstances.warehouse.getValue() || [];
        }
        if (!Array.isArray(selectedWh)) {
            selectedWh = selectedWh ? [selectedWh] : [];
        }
        selectedWh = selectedWh.map(String);
        var current = ts.getValue() || [];
        if (!Array.isArray(current)) {
            current = current ? [current] : [];
        }
        ts.clear(true);
        ts.clearOptions();
        (window.allPrintUnits || []).forEach(function(unit) {
            if (!selectedWh.length || selectedWh.indexOf(String(unit.warehouse_id)) !== -1) {
                ts.addOption({ value: String(unit.id), text: '🏢 ' + unit.name });
            }
        });
        current.forEach(function(id) {
            if (ts.options[String(id)]) {
                ts.addItem(String(id), true);
            }
        });
        ts.refreshOptions(false);
    }

    // ============================================================
    // تحديث العدادات
    // ============================================================
    function updateCounts() {
        function countOf(id) {
            var el = document.getElementById(id);
            if (!el) return 0;
            if (window.jQuery && jQuery(el).data('tomselect')) {
                return jQuery(el).data('tomselect').items.length;
            }
            if (el.tomselect) {
                return el.tomselect.items.length;
            }
            return el.selectedOptions ? el.selectedOptions.length : 0;
        }

        setText('whCount', countOf('warehouse_ids'));
        setText('mtCount', countOf('movement_types'));
        setText('catCount', countOf('category_ids'));
        setText('puCount', countOf('project_unit_ids'));
        setText('prodCount', countOf('product_ids'));
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    // ============================================================
    // إخفاء/إظهار فلتر الأصناف
    // ============================================================
    function toggleProductFilter() {
        var groupBy = document.querySelector('input[name="group_by"]:checked');
        if (!groupBy) return;
        var section = document.getElementById('productFilterSection');
        if (!section) return;

        if (groupBy.value === 'category' || groupBy.value === 'warehouse') {
            section.style.display = 'none';
            if (tomSelectInstances.product) {
                tomSelectInstances.product.clear(true);
            }
            setText('prodCount', 0);
        } else {
            section.style.display = '';
        }
    }

    // ============================================================
    // أزرار التاريخ السريعة
    // ============================================================
    function initQuickDateButtons() {
        document.querySelectorAll('.quick-date').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var range = this.dataset.range;
                var today = new Date();
                var from, to;

                switch(range) {
                    case 'today':
                        from = to = today;
                        break;
                    case 'week':
                        from = new Date(today);
                        from.setDate(today.getDate() - today.getDay());
                        to = today;
                        break;
                    case 'month':
                        from = new Date(today.getFullYear(), today.getMonth(), 1);
                        to = today;
                        break;
                    case 'quarter':
                        var q = Math.floor(today.getMonth() / 3);
                        from = new Date(today.getFullYear(), q * 3, 1);
                        to = today;
                        break;
                    case 'year':
                        from = new Date(today.getFullYear(), 0, 1);
                        to = today;
                        break;
                }
                document.getElementById('from_date').value = from.toISOString().slice(0, 10);
                document.getElementById('to_date').value = to.toISOString().slice(0, 10);
            });
        });
    }

    // ============================================================
    // Bootstrap
    // ============================================================
    function bootstrap() {
        setTimeout(function() {
            initTomSelects();
            initQuickDateButtons();

            document.querySelectorAll('input[name="group_by"]').forEach(function(radio) {
                radio.addEventListener('change', toggleProductFilter);
            });

            toggleProductFilter();
        }, 150);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrap);
    } else {
        bootstrap();
    }

})();

// ============================================================
// دوال عامة
// ============================================================
function resetForm() {
    window.location.href = "{{ route('stock_movements_report_print.index') }}";
}

function printReport() {
    window.print();
}

function exportToExcel() {
    try {
        if (typeof XLSX === 'undefined') {
            alert('مكتبة Excel غير محملة');
            return;
        }

        var wb = XLSX.utils.book_new();
        var allData = [];

        allData.push(['تقرير الحركات المخزنية']);
        allData.push(['من: ' + '{{ $filterInfo["from_date"] ?? "" }}', 'إلى: ' + '{{ $filterInfo["to_date"] ?? "" }}']);
        allData.push(['التجميع حسب: ' + '{{ $filterInfo["group_by"] ?? "" }}']);
        allData.push([]);

        // ✨ الإحصائيات — ديناميكية (مع ?? لتجنب أي خطأ)
        allData.push(['إجمالي الحركات', '{{ $statistics["total_count"] ?? 0 }}']);
        @if($showTotalIn)
            allData.push(['إجمالى الكميات المضافة', '{{ number_format($statistics["total_in"] ?? 0, 2) }}']);
        @endif
        @if($showTotalOut)
            allData.push(['إجمالي الصرف', '{{ number_format($statistics["total_out"] ?? 0, 2) }}']);
        @endif
        @if($showTotalNet)
            allData.push(['صافي الحركة', '{{ number_format($statistics["total_net"] ?? 0, 2) }}']);
        @endif
        @if($showTotalValue)
            allData.push(['إجمالي القيمة', '{{ number_format($statistics["total_value"] ?? 0, 2) }}']);
        @endif
        allData.push([]);

        @if(in_array($groupBy, ['category', 'warehouse']))
            // ✨ رؤوس ديناميكية لملخص الفئة/المخزن
            var summaryHeaders = ['#', '{{ $groupBy === "category" ? "الفئة" : "المخزن" }}', 'عدد الأصناف', 'عدد الحركات'];
            @if($showTotalIn)  summaryHeaders.push('إجمالى الكميات المضافة'); @endif
            @if($showTotalOut) summaryHeaders.push('إجمالي الصرف'); @endif
            @if($showTotalNet) summaryHeaders.push('صافي الحركة'); @endif
            @if($showTotalValue) summaryHeaders.push('إجمالي القيمة'); @endif
            allData.push(summaryHeaders);

            @foreach($groupedData as $index => $group)
                var row = [
                    '{{ $index + 1 }}',
                    '{{ $group["label"] }}',
                    '{{ $group["product_count"] }}',
                    '{{ $group["count"] }}'
                ];
                @if($showTotalIn)    row.push('{{ number_format($group["total_in"] ?? 0, 2) }}');    @endif
                @if($showTotalOut)   row.push('{{ number_format($group["total_out"] ?? 0, 2) }}');   @endif
                @if($showTotalNet)   row.push('{{ number_format($group["total_net"] ?? 0, 2) }}');   @endif
                @if($showTotalValue) row.push('{{ number_format($group["total_value"] ?? 0, 2) }}'); @endif
                allData.push(row);
            @endforeach
        @else
            // ✨ رؤوس ديناميكية للتصدير التفصيلي
            var detailHeaders = ['المجموعة','#','التاريخ','المخزن','نوع الحركة','رقم الإذن','الصنف','الباركود','الوحدة','الكمية','سعر الوحدة'];
            @if($showTotalValue) detailHeaders.push('الإجمالي'); @endif
            detailHeaders.push('وحدة المشروع', 'المستخدم');
            allData.push(detailHeaders);

            @foreach($groupedData as $group)
                @foreach($group['items'] as $index => $item)
                    var detailRow = [
                        '{{ $group["label"] }}', '{{ $index + 1 }}',
                        '{{ \Carbon\Carbon::parse($item["date"])->format("Y-m-d") }}',
                        '{{ $item["warehouse"] }}', '{{ $item["movement_type_label"] }}',
                        '{{ $item["reference"] }}', '{{ $item["product_name"] }}',
                        '{{ $item["product_barcode"] }}', '{{ $item["unit"] }}',
                        '{{ number_format($item["quantity"], 2) }}',
                        '{{ number_format($item["unit_price"], 2) }}'
                    ];
                    @if($showTotalValue) detailRow.push('{{ number_format($item["total_value"], 2) }}'); @endif
                    detailRow.push('{{ $item["project_unit"] }}', '{{ $item["user"] }}');
                    allData.push(detailRow);
                @endforeach
            @endforeach
        @endif

        var ws = XLSX.utils.aoa_to_sheet(allData);
        ws['!cols'] = [{wch:20},{wch:5},{wch:12},{wch:20},{wch:18},{wch:15},{wch:30},{wch:20},{wch:10},{wch:12},{wch:12},{wch:15},{wch:20},{wch:15}];
        XLSX.utils.book_append_sheet(wb, ws, 'تقرير الحركات');
        XLSX.writeFile(wb, 'تقرير_الحركات_' + new Date().toISOString().slice(0, 10) + '.xlsx');
    } catch (e) {
        console.error(e);
        alert('خطأ في التصدير: ' + e.message);
    }
}
</script>
@endsection