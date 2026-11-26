@extends('layouts.app')
@section('title', 'تعديل طلب شراء - ' . $request->request_number)
@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0">✏️ تعديل طلب شراء - {{ $request->request_number }}</h4>
        </div>
        <div class="card-body" id="container">
            @include('partials.alerts')
            <form action="{{ route('purchase_requests.update', $request->id) }}" method="POST" id="purchaseRequestForm">
                @csrf
                @method('PUT')

                <!-- الجزء العلوي -->
                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">المخزن <span class="text-danger">*</span></label>
                        <select name="warehouse_id" class="form-select select2 warehouse-select" required>
                            <option value="">اختر المخزن</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $request->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold">تاريخ الطلب</label>
                        <input type="date" name="request_date" class="form-control bg-light" value="{{ old('request_date', $request->request_date) }}" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">رقم المراسلة</label>
                        <input type="text" name="reference_number" class="form-control" value="{{ old('reference_number', $request->reference_number) }}" placeholder="رقم المراسلة">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">المهندس (طالب التوريد)</label>
                        <input type="text" name="purchasing_officer" class="form-control" value="{{ old('purchasing_officer', $request->purchasing_officer) }}" placeholder="(المهندس المسئول)">
                    </div>
                </div>
                <div class="row g-3 mb-2">
                    <div class="col-md-8 mx-auto">
                        <textarea name="notes" rows="2" class="form-control" placeholder="ملاحظات عامة...">{{ old('notes', $request->notes) }}</textarea>
                    </div>
                </div>

                <!-- جدول المنتجات -->
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">المنتجات المطلوبة</h5>
                        <button type="button" class="btn btn-light btn-sm" id="addProduct">+ إضافة صنف جديد</button>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <select id="categoryFilter" class="form-select">
                                    <option value="">جميع الفئات</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="globalSearch" class="form-control" placeholder="بحث عام في الأصناف...">
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" id="productsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="text-center" width="2%">#</th>
                                        <th class="text-center" width="28%">الصنف</th>
                                        <th class="text-center" width="12%">الباركود</th>
                                        <th class="text-center" width="8%">الوحدة</th>
                                        <th class="text-center" width="10%">الرصيد</th>
                                        <th class="text-center" width="10%">الكمية</th>
                                        <th class="text-center" width="10%">التوزيع</th>
                                        <th class="text-center" width="18%">ملاحظات</th>
                                        <th class="text-center" width="2%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $counter = 1; @endphp
                                    @foreach($request->items as $item)
                                    <tr class="product-row" data-item-index="{{ $loop->index }}">
                                        <td class="row-number text-center fw-bold">{{ $counter++ }}</td>
                                        <td>
                                            <select name="product_ids[]" class="form-select product-select2-ajax" required style="width:100%">
                                                @if($item->product_id)
                                                    <option value="{{ $item->product_id }}" 
                                                        data-barcodes="{{ is_array($item->product->barcodes) ? implode(', ', $item->product->barcodes) : $item->product->barcodes }}"
                                                        data-unit="{{ $item->product->unit ?? 'غير محدد' }}"
                                                        selected>{{ $item->product->name }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="barcodes-cell text-center">
                                            @if($item->product->barcodes && is_array($item->product->barcodes))
                                                {{ implode(', ', $item->product->barcodes) }}
                                            @elseif(is_string($item->product->barcodes) && $item->product->barcodes)
                                                {{ $item->product->barcodes }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="unit-cell text-center">{{ $item->product->unit ?? '-' }}</td>
                                        <td class="stock-cell text-center">
                                            @php
                                                $stock = \App\Models\WarehouseProductStock::where('product_id', $item->product_id)
                                                    ->where('warehouse_id', $request->warehouse_id)
                                                    ->first();
                                            @endphp
                                            <span class="{{ $stock && $stock->stock < $item->quantity ? 'text-danger fw-bold' : 'text-muted' }}">
                                                {{ $stock ? number_format($stock->stock, 3) : '0.000' }}
                                            </span>
                                        </td>
                                        <td>
                                            <input type="number" name="quantities[]" class="form-control text-center quantity-input"
                                                   min="0.001" step="0.001" value="{{ old('quantities.' . ($loop->index), $item->quantity) }}" required>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-outline-primary btn-sm open-allocation-modal">
                                                <i class="fas fa-project-diagram"></i> توزيع
                                                @php
                                                    $allocations = $item->allocations ?? [];
                                                    $totalAllocated = $allocations->sum('quantity');
                                                @endphp
                                                @if($totalAllocated > 0)
                                                <span class="badge bg-success allocated-badge">{{ number_format($totalAllocated, 3) }}</span>
                                                @else
                                                <span class="badge bg-success allocated-badge d-none">0</span>
                                                @endif
                                            </button>
                                            <input type="hidden" name="allocations_raw[]" class="allocation-data" 
                                                   value="{{ $allocations->isNotEmpty() ? $allocations->map(function($alloc) {
                                                       return [
                                                           'project_unit_id' => $alloc->project_unit_id,
                                                           'quantity' => $alloc->quantity,
                                                           'notes' => $alloc->notes
                                                       ];
                                                   })->toJson() : '[]' }}">
                                        </td>
                                        <td>
                                            <input type="text" name="item_notes[]" class="form-control"
                                                   style="font-size: 12px;"
                                                   value="{{ old('item_notes.' . ($loop->index), $item->notes) }}"
                                                   placeholder="ملاحظات">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm remove-row">×</button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div id="noProductsMessage" class="alert alert-info text-center {{ $request->items->isEmpty() ? '' : 'd-none' }}">
                            اضغط على "إضافة صنف جديد" لبدء الإدخال
                        </div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <!-- الزر الجديد للتحقق والحفظ -->
                    <button type="button" id="validateAndSubmit" class="btn btn-success btn-lg px-5">
                        <i class="fas fa-check-circle"></i> حفظ التعديلات
                    </button>
                    <a href="{{ route('purchase_requests.show', $request->id) }}" class="btn btn-secondary btn-lg px-5">إلغاء</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Template للصف الجديد -->
<template id="productRowTemplate">
    <tr class="product-row">
        <td class="row-number text-center fw-bold"></td>
        <td>
            <select name="product_ids[]" class="form-select product-select2-ajax" required style="width:100%"></select>
        </td>
        <td class="barcodes-cell text-center">-</td>
        <td class="unit-cell text-center">-</td>
        <td class="stock-cell text-center"><span class="text-muted">اختر المخزن</span></td>
        <td>
            <input type="number" name="quantities[]" class="form-control text-center quantity-input"
                   min="0.001" step="0.001" value="1" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-primary btn-sm open-allocation-modal">
                <i class="fas fa-project-diagram"></i> توزيع
                <span class="badge bg-success allocated-badge d-none">0</span>
            </button>
            <input type="hidden" name="allocations_raw[]" class="allocation-data" value="">
        </td>
        <td>
            <input type="text" name="item_notes[]" class="form-control" placeholder="ملاحظات">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm remove-row">×</button>
        </td>
    </tr>
</template>

<!-- Modal التوزيع -->
<div class="modal fade" id="allocationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">توزيع الكمية على وحدات المشروع</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3 text-center">
                    <div class="row">
                        <div class="col-4"><strong>المطلوب:</strong> <span id="modal-total-qty" class="fw-bold">0</span></div>
                        <div class="col-4"><strong>موزع:</strong> <span id="modal-allocated" class="fw-bold">0</span></div>
                        <div class="col-4"><strong>متبقي:</strong> <span id="modal-remaining" class="fw-bold text-danger">0</span></div>
                    </div>
                </div>
                <div id="allocationError" class="alert alert-danger d-none text-center">
                    <strong>خطأ:</strong> يجب توزيع الكمية كاملة بالضبط (لا أقل ولا أكثر)
                </div>
                <table class="table table-bordered" id="allocationTable">
                    <thead class="table-light">
                        <tr>
                            <th width="45%">الوحدة</th>
                            <th width="20%">الكمية</th>
                            <th width="30%">ملاحظة</th>
                            <th width="5%"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <button type="button" class="btn btn-outline-success btn-sm" id="addAllocationRow">+ إضافة وحدة</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="saveAllocation" disabled>حفظ التوزيع</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<style>
    .allocated-badge { font-size: 0.7rem; margin-left: 5px; }
    #modal-remaining { font-weight: bold; }
    .text-danger { color: #dc3545 !important; }
    .text-success { color: #198754 !important; }
    .product-row.table-danger { background-color: #f8d7da !important; }
    .required-badge {
        animation: blink 1s infinite;
        font-size: 14px;
        padding: 3px 6px;
        margin-left: 5px;
    }
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<script>
$(document).ready(function () {
    let currentRow = null;
    let currentWarehouseId = {{ $request->warehouse_id ?? 'null' }};
    const allocationModal = new bootstrap.Modal('#allocationModal');

    updateRowNumbers();

    function updateRowNumbers() {
        $('#productsTable tbody tr').each(function(i) {
            $(this).find('.row-number').text(i + 1);
            $(this).attr('data-item-index', i);
        });
        $('#noProductsMessage').toggle($('#productsTable tbody tr').length === 0);
    }

    // ============================================
    // INIT SELECT2
    // ============================================
    function initAjaxSelect2() {
        $('.product-select2-ajax').each(function() {
            const $select = $(this);
            const selectedValue = $select.val();
            
            $select.select2({
                width: '100%',
                dir: 'rtl',
                placeholder: 'ابحث بالاسم أو الباركود...',
                allowClear: true,
                ajax: {
                    url: '{{ route("products.by.category") }}',
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return {
                            category_id: $('#categoryFilter').val() || '',
                            q: params.term || ''
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data.map(item => ({
                                id: item.id,
                                text: item.name + (item.barcodes ? ' | ' + item.barcodes : ''),
                                name: item.name,
                                barcodes: item.barcodes || '',
                                unit: item.unit || 'غير محدد',
                                category_id: item.category_id
                            }))
                        };
                    },
                    cache: true
                },
                minimumInputLength: 1,
                templateResult: function(item) {
                    if (!item.id) return item.text;
                    return $('<div>')
                        .append($('<strong>').text(item.name))
                        .append($('<br>'))
                        .append($('<small class="text-muted">').text('باركود: ' + (item.barcodes || 'لا يوجد')));
                },
                templateSelection: function(item) {
                    return item.name || item.text;
                },
                escapeMarkup: function(m) { return m; }
            });
            
            // تحديث الخلايا إذا كانت هناك قيمة محددة
            if (selectedValue) {
                const $row = $select.closest('tr');
                const option = $select.find('option:selected');
                const barcodes = option.data('barcodes') || '-';
                const unit = option.data('unit') || '-';
                $row.find('.barcodes-cell').text(barcodes);
                $row.find('.unit-cell').text(unit);
                updateStock($row);
            }
            
            $select.off('select2:select').on('select2:select', function(e) {
                const data = e.params.data;
                const $row = $(this).closest('tr');
                $row.find('.barcodes-cell').text(data.barcodes || '-');
                $row.find('.unit-cell').text(data.unit);
                updateStock($row);
            });
        });
    }

    // ============================================
    // ADD PRODUCT ROW
    // ============================================
    function addProductRow() {
        const tpl = $('#productRowTemplate')[0].content.cloneNode(true);
        $('#productsTable tbody').append(tpl);
        const $newRow = $('#productsTable tbody tr:last');
        const $newSelect = $newRow.find('.product-select2-ajax');
        
        $newSelect.select2({
            width: '100%',
            dir: 'rtl',
            placeholder: 'ابحث بالاسم أو الباركود...',
            allowClear: true,
            ajax: {
                url: '{{ route("products.by.category") }}',
                dataType: 'json',
                delay: 300,
                data: function(params) {
                    return {
                        category_id: $('#categoryFilter').val() || '',
                        q: params.term || ''
                    };
                },
                processResults: function(data) {
                    return {
                        results: data.map(item => ({
                            id: item.id,
                            text: item.name + (item.barcodes ? ' | ' + item.barcodes : ''),
                            name: item.name,
                            barcodes: item.barcodes || '',
                            unit: item.unit || 'غير محدد',
                            category_id: item.category_id
                        }))
                    };
                },
                cache: true
            },
            minimumInputLength: 1,
            templateResult: function(item) {
                if (!item.id) return item.text;
                return $('<div>')
                    .append($('<strong>').text(item.name))
                    .append($('<br>'))
                    .append($('<small class="text-muted">').text('باركود: ' + (item.barcodes || 'لا يوجد')));
            },
            templateSelection: function(item) {
                return item.name || item.text;
            },
            escapeMarkup: function(m) { return m; }
        }).on('select2:select', function(e) {
            const data = e.params.data;
            const $row = $(this).closest('tr');
            $row.find('.barcodes-cell').text(data.barcodes || '-');
            $row.find('.unit-cell').text(data.unit);
            updateStock($row);
        });
        
        updateRowNumbers();
    }

    $('#addProduct').click(addProductRow);

    // ============================================
    // REMOVE ROW
    // ============================================
    $(document).on('click', '.remove-row', function() {
        if ($('#productsTable tbody tr').length <= 1) {
            alert('لا يمكن حذف الصف الأخير');
            return;
        }
        $(this).closest('tr').remove();
        updateRowNumbers();
    });

    // ============================================
    // WAREHOUSE CHANGE
    // ============================================
    $('.warehouse-select').on('change', function() {
        currentWarehouseId = $(this).val();
        $('#productsTable tbody tr').each(function() {
            updateStock($(this));
        });
    }).val(currentWarehouseId).trigger('change');

    // ============================================
    // UPDATE STOCK
    // ============================================
    function updateStock($row) {
        const productId = $row.find('.product-select2-ajax').val();
        const $stockCell = $row.find('.stock-cell');
        if (!productId || !currentWarehouseId) {
            $stockCell.html('<span class="text-muted">اختر المخزن</span>');
            return;
        }
        $.get("{{ route('get.product.stock') }}", { 
            product_id: productId, 
            warehouse_id: currentWarehouseId 
        })
        .done(function(res) {
            const stock = res.stock || 0;
            const quantity = parseFloat($row.find('.quantity-input').val()) || 0;
            
            if (stock < quantity) {
                $stockCell.html(`<span class="text-danger fw-bold">${stock.toFixed(3)}</span>`);
            } else {
                $stockCell.text(stock.toFixed(3));
            }
        })
        .fail(function() {
            $stockCell.text('0.000');
        });
    }

    // ============================================
    // OPEN ALLOCATION MODAL
    // ============================================
    $(document).on('click', '.open-allocation-modal', function () {
        if (!currentWarehouseId) {
            alert('اختر المخزن أولاً');
            return;
        }
        
        currentRow = $(this).closest('tr');
        const totalQty = parseFloat(currentRow.find('.quantity-input').val()) || 0;
        if (totalQty <= 0) {
            alert('يرجى إدخال كمية صحيحة أولاً');
            return;
        }

        $('#modal-total-qty').text(totalQty.toFixed(3));
        $('#allocationTable tbody').empty();
        $('#allocationError').addClass('d-none').text('');
        $('#saveAllocation').prop('disabled', true);

        const saved = currentRow.find('.allocation-data').val();
        if (saved && saved !== '' && saved !== '[]') {
            try {
                const parsed = JSON.parse(saved);
                if (parsed.length > 0) {
                    parsed.forEach(alloc => addAllocationRow(alloc));
                } else {
                    addAllocationRow();
                }
            } catch(e) { 
                console.error('Error parsing allocations:', e);
                addAllocationRow(); 
            }
        } else {
            addAllocationRow();
        }

        updateModalSummary();
        allocationModal.show();
    });

    // ============================================
    // ADD ALLOCATION ROW
    // ============================================
    function addAllocationRow(data = {}) {
        const row = `
            <tr>
                <td>
                    <select class="form-select alloc-unit-select" style="width:100%">
                        <option value="">اختر الوحدة...</option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control text-center alloc-qty" min="0.001" step="0.001"
                           value="${data.quantity || ''}" placeholder="0.000">
                </td>
                <td>
                    <input type="text" class="form-control alloc-note" value="${data.notes || ''}" placeholder="ملاحظة">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-allocation-row">×</button>
                </td>
            </tr>`;
        $('#allocationTable tbody').append(row);

        const $select = $('#allocationTable tbody tr:last .alloc-unit-select');
        loadUnitsForSelect($select, data.project_unit_id);
    }

    // ============================================
    // LOAD UNITS FOR SELECT
    // ============================================
    function loadUnitsForSelect($select, selectedId = null) {
        const selectedUnitsInOtherRows = $('#allocationTable .alloc-unit-select')
            .not($select)
            .map(function() { return $(this).val(); })
            .get()
            .filter(Boolean);

        $.get("{{ route('purchase_requests.project_units') }}", { warehouse_id: currentWarehouseId })
            .done(function(units) {
                let options = '<option value="">اختر الوحدة...</option>';
                units.forEach(u => {
                    const name = u.warehouse ? `${u.unit_name} (${u.warehouse.name})` : u.unit_name;
                    const unitId = String(u.id);
                    const isDisabled = selectedUnitsInOtherRows.includes(unitId);
                    const disabledAttr = isDisabled ? 'disabled style="color:#999;"' : '';
                    options += `<option value="${unitId}" ${disabledAttr}>${name}</option>`;
                });
                $select.html(options);

                $select.select2({
                    width: '100%',
                    dir: 'rtl',
                    placeholder: 'اكتب للبحث في الوحدات...',
                    dropdownParent: $('#allocationModal'),
                    matcher: function(params, data) {
                        if ($.trim(params.term) === '') return data;
                        const term = params.term.toLowerCase();
                        const text = (data.text || '').toLowerCase();
                        return text.includes(term) ? data : null;
                    }
                });

                if (selectedId) {
                    $select.val(selectedId).trigger('change');
                }
            })
            .fail(function() {
                $select.html('<option value="">فشل تحميل الوحدات</option>');
            });
    }

    // ============================================
    // UPDATE MODAL SUMMARY
    // ============================================
    function updateModalSummary() {
        const total = parseFloat($('#modal-total-qty').text()) || 0;
        let allocated = 0;
        $('.alloc-qty').each(function() { 
            allocated += parseFloat(this.value) || 0; 
        });

        $('#modal-allocated').text(allocated.toFixed(3));
        const remaining = total - allocated;
        $('#modal-remaining').text(remaining.toFixed(3));

        const diff = Math.abs(remaining);
        const $error = $('#allocationError');
        const $save = $('#saveAllocation');

        if (diff < 0.001) {
            $error.addClass('d-none');
            $save.prop('disabled', false);
        } else if (allocated > total) {
            $error.removeClass('d-none').text('الكمية الموزعة أكبر من المطلوب!');
            $save.prop('disabled', true);
        } else {
            $error.addClass('d-none');
            $save.prop('disabled', false);
        }
    }

    // ============================================
    // ALLOCATION MODAL EVENTS
    // ============================================
    $('#addAllocationRow').click(() => addAllocationRow());
    
    $(document).on('click', '.remove-allocation-row', function() {
        $(this).closest('tr').remove();
        updateModalSummary();
    });
    
    $(document).on('input', '.alloc-qty', updateModalSummary);

    // ============================================
    // SAVE ALLOCATION
    // ============================================
    $('#saveAllocation').click(function() {
        const totalQty = parseFloat($('#modal-total-qty').text());
        let totalAllocated = 0;
        const allocations = [];

        $('#allocationTable tbody tr').each(function() {
            const unitId = $(this).find('.alloc-unit-select').val();
            const qty = parseFloat($(this).find('.alloc-qty').val()) || 0;
            if (unitId && qty > 0) {
                allocations.push({ 
                    project_unit_id: unitId, 
                    quantity: qty, 
                    notes: $(this).find('.alloc-note').val() || ''
                });
                totalAllocated += qty;
            }
        });

        if (Math.abs(totalAllocated - totalQty) > 0.001) {
            alert('يجب توزيع الكمية كاملة بالضبط!');
            return;
        }

        // حفظ التوزيعات في الحقل المخفي
        currentRow.find('.allocation-data').val(JSON.stringify(allocations));
        
        // تحديث الـ Badge
        const $badge = currentRow.find('.allocated-badge');
        if (allocations.length > 0) {
            $badge.text(totalAllocated.toFixed(3)).removeClass('d-none');
        } else {
            $badge.addClass('d-none');
        }
        
        // إزالة حالة الخطأ
        currentRow.removeClass('table-danger');
        currentRow.find('.required-badge').remove();
        
        allocationModal.hide();
    });

    // ============================================
    // VALIDATE AND SUBMIT
    // ============================================
    $('#validateAndSubmit').on('click', function() {
        let isValid = true;
        let errorMsg = '';
        let firstErrorRow = null;
        
        $('#productsTable tbody tr').each(function(index) {
            const $row = $(this);
            const productSelect = $row.find('.product-select2-ajax').val();
            const quantity = parseFloat($row.find('.quantity-input').val()) || 0;
            const allocationsJson = $row.find('.allocation-data').val();
            
            // إذا لم يتم اختيار صنف، تخطى
            if (!productSelect) return true;
            
            // التحقق من وجود توزيعات
            let allocations = [];
            let hasValidAllocation = false;
            let totalAllocated = 0;
            
            try {
                if (allocationsJson && allocationsJson !== '' && allocationsJson !== '[]') {
                    allocations = JSON.parse(allocationsJson);
                    allocations.forEach(a => {
                        if (a.project_unit_id && a.quantity > 0) {
                            hasValidAllocation = true;
                            totalAllocated += parseFloat(a.quantity) || 0;
                        }
                    });
                }
            } catch(e) {
                isValid = false;
                errorMsg = 'خطأ في بيانات التوزيع للصف رقم ' + (index + 1);
                $row.addClass('table-danger');
                firstErrorRow = $row;
                return false;
            }
            
            // التحقق من التوزيع
            if (quantity > 0 && !hasValidAllocation) {
                isValid = false;
                const productName = $row.find('.product-select2-ajax option:selected').text() || 'الصنف';
                errorMsg = 'يجب توزيع الصنف "' + productName + '" على وحدات المشروع';
                $row.addClass('table-danger');
                if (!$row.find('.required-badge').length) {
                    $row.find('td:first').append('<span class="badge bg-danger required-badge">!</span>');
                }
                firstErrorRow = $row;
                return false;
            }
            
            // التحقق من تطابق الكمية
            if (quantity > 0 && Math.abs(totalAllocated - quantity) > 0.0009) {
                isValid = false;
                const productName = $row.find('.product-select2-ajax option:selected').text() || 'الصنف';
                errorMsg = 'الكمية الموزعة للصنف "' + productName + '" (' + totalAllocated.toFixed(3) + ') لا تساوي الكمية المطلوبة (' + quantity + ')';
                $row.addClass('table-danger');
                if (!$row.find('.required-badge').length) {
                    $row.find('td:first').append('<span class="badge bg-danger required-badge">!</span>');
                }
                firstErrorRow = $row;
                return false;
            }
            
            // إزالة حالة الخطأ إذا كانت صحيحة
            $row.removeClass('table-danger');
            $row.find('.required-badge').remove();
            return true;
        });
        
        if (!isValid) {
            alert('❌ خطأ في التوزيع:\n\n' + errorMsg + '\n\nيرجى تصحيح الأخطاء ثم المحاولة مرة أخرى.');
            if (firstErrorRow) {
                $('html, body').animate({
                    scrollTop: firstErrorRow.offset().top - 200
                }, 500);
            }
            return;
        }
        
        // إذا كانت جميع البيانات صحيحة، أرسل النموذج
        $('#purchaseRequestForm').submit();
    });

    // ============================================
    // FORM SUBMIT - جمع التوزيعات وإرسالها
    // ============================================
    $('#purchaseRequestForm').on('submit', function(e) {
        e.preventDefault();
        
        // حذف أي حقول توزيع سابقة
        $(this).find('input[name^="allocations["]').remove();
        
        let hasError = false;
        const form = this;
        
        // جمع التوزيعات من جميع الصفوف
        $('#productsTable tbody tr').each(function(index) {
            const $row = $(this);
            const allocationsJson = $row.find('.allocation-data').val();
            
            if (allocationsJson && allocationsJson !== '' && allocationsJson !== '[]') {
                try {
                    const allocations = JSON.parse(allocationsJson);
                    
                    allocations.forEach((alloc, allocIndex) => {
                        if (alloc.project_unit_id && alloc.quantity > 0) {
                            // إضافة حقل project_unit_id
                            $('<input>').attr({
                                type: 'hidden',
                                name: `allocations[${index}][${allocIndex}][project_unit_id]`,
                                value: alloc.project_unit_id
                            }).appendTo(form);
                            
                            // إضافة حقل quantity
                            $('<input>').attr({
                                type: 'hidden',
                                name: `allocations[${index}][${allocIndex}][quantity]`,
                                value: alloc.quantity
                            }).appendTo(form);
                            
                            // إضافة حقل notes (اختياري)
                            if (alloc.notes) {
                                $('<input>').attr({
                                    type: 'hidden',
                                    name: `allocations[${index}][${allocIndex}][notes]`,
                                    value: alloc.notes
                                }).appendTo(form);
                            }
                        }
                    });
                } catch(error) {
                    console.error('Error parsing allocations:', error);
                    hasError = true;
                }
            }
        });
        
        if (hasError) {
            alert('حدث خطأ في بيانات التوزيع. يرجى المحاولة مرة أخرى.');
            return false;
        }
        
        // حذف حقول allocation-data المؤقتة
        $(this).find('.allocation-data').remove();
        
        // إرسال النموذج
        this.submit();
    });

    // ============================================
    // INITIALIZE
    // ============================================
    setTimeout(function() {
        initAjaxSelect2();
    }, 100);
});
</script>
@endsection