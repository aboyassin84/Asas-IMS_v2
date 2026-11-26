@extends('layouts.app')

@section('title', 'تعديل سجل التلفيات')

@section('content')
<div class="container">
    <form action="{{ route('damaged_items.update', $damagedItem->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark mb-0">
                <h4 class="mb-0">✏️ تعديل سجل التلفيات</h4>
            </div>
            <div class="card-body" id="container">
                @include('partials.alerts')

                <div class="row">
                    <div class="col-md-4">
                        <label><b>المخزن:</b></label>
                        <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                            <option value="">اختر المخزن</option>
                            @foreach ($userWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $damagedItem->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label><b>المنتج:</b></label>
                        <select name="product_id" id="product_id" class="form-control select2" required>
                            <option value="">اختر المنتج</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}"
                                    data-price="{{ $product->purchase_price }}"
                                    data-stock="{{ $product->warehouseStocks->where('warehouse_id', old('warehouse_id', $damagedItem->warehouse_id))->sum('stock') }}"
                                    {{ old('product_id', $damagedItem->product_id) == $product->id ? 'selected' : '' }}>
                                    {{ $product->name }} (رصيد: {{ $product->warehouseStocks->where('warehouse_id', old('warehouse_id', $damagedItem->warehouse_id))->sum('stock') }})
                                </option>
                            @endforeach
                        </select>
                        @error('product_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-2">
                        <label><b>الكمية:</b></label>
                        <input type="number" name="quantity" class="form-control" value="{{ old('quantity', $damagedItem->quantity) }}" required min="0.001" step="0.001">
                        @error('quantity')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label><b>سبب التلف:</b></label>
                        <input type="text" name="damage_reason" class="form-control" value="{{ old('damage_reason', $damagedItem->damage_reason) }}" required>
                        @error('damage_reason')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-2">
                        <label><b>تاريخ التلف:</b></label>
                        <input type="date" name="damage_date" class="form-control" value="{{ old('damage_date', $damagedItem->damage_date) }}" required>
                        @error('damage_date')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success">✅ حفظ التعديلات</button>
                    <a href="{{ route('damaged_items.index') }}" class="btn btn-secondary">🔙 رجوع</a>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- تضمين المكتبات -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.select2-container--default .select2-selection--single {
    height: 38px;
    line-height: 38px;
    padding: 0 10px;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    font-size: 0.9rem;
    text-align: right;
    width: 100%;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 38px;
    color: #495057;
    text-overflow: ellipsis;
    overflow: hidden;
    white-space: nowrap;
    text-align: right;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 38px;
    left: 10px;
    right: auto;
}
.select2-container {
    width: 100% !important;
    max-width: 100% !important;
}
.select2-dropdown {
    z-index: 1055 !important;
    border: 1px solid #ced4da;
    min-width: 200px !important;
    text-align: right;
    direction: rtl;
}
.select2-results__option {
    white-space: normal;
    word-wrap: break-word;
    text-align: right;
}
.card {
    border-radius: 10px;
    overflow: hidden;
}
.btn {
    border-radius: 5px;
    transition: all 0.2s ease;
}
.btn:hover {
    transform: translateY(-2px);
}
.form-control {
    font-size: 0.9rem;
    text-align: left;
    direction: ltr;
}
</style>

<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%',
        placeholder: 'اختر',
        allowClear: true,
        dir: 'rtl'
    });

    $('#warehouse_id').on('change', function() {
        let warehouseId = $(this).val();
        let $productSelect = $('#product_id');
        if (warehouseId) {
            $.ajax({
                url: "{{ url('damaged_items/available-products/__warehouseId__') }}"
                    .replace('__warehouseId__', warehouseId),
                method: 'GET',
                success: function(response) {
                    $productSelect.empty().append('<option value="">اختر المنتج</option>');
                    $.each(response, function(index, product) {
                        if (product.type === 'is_normal') {
                            $productSelect.append(
                                `<option value="${product.id}" data-price="${product.purchase_price}" data-stock="${product.stock}">
                                    ${product.name} (رصيد: ${product.stock})
                                </option>`
                            );
                        }
                    });
                    $productSelect.val('{{ old('product_id', $damagedItem->product_id) }}').trigger('change');
                },
                error: function() {
                    alert('حدث خطأ أثناء جلب المنتجات!');
                }
            });
        } else {
            $productSelect.empty().append('<option value="">اختر المخزن أولاً</option>').trigger('change');
        }
    });

    $('#product_id').on('change', function() {
        let $this = $(this);
        let selectedOption = $this.find('option:selected');
        let stock = parseFloat(selectedOption.data('stock')) || 0;
        let $quantityInput = $('input[name="quantity"]');
        $quantityInput.attr('max', stock);
    });

    $('input[name="quantity"]').on('input', function() {
        let $this = $(this);
        let quantity = parseFloat($this.val()) || 0;
        let selectedProduct = $('#product_id option:selected');
        let stock = parseFloat(selectedProduct.data('stock')) || 0;
        let originalQuantity = {{ $damagedItem->quantity }};
        let adjustedStock = stock + ({{ $damagedItem->product_id }} == $('#product_id').val() && {{ $damagedItem->warehouse_id }} == $('#warehouse_id').val() ? originalQuantity : 0);

        if (quantity > adjustedStock) {
            alert(`الكمية المدخلة تتجاوز المخزون المتاح (${adjustedStock})`);
            $this.val('');
        }
    });

    // تهيئة المخزن والمنتج عند تحميل الصفحة
    let warehouseId = $('#warehouse_id').val();
    if (warehouseId) {
        $.ajax({
            url: "{{ url('damaged_items/available-products/__warehouseId__') }}"
                .replace('__warehouseId__', warehouseId),
            method: 'GET',
            success: function(response) {
                let $productSelect = $('#product_id');
                $productSelect.empty().append('<option value="">اختر المنتج</option>');
                $.each(response, function(index, product) {
                    if (product.type === 'is_normal') {
                        $productSelect.append(
                            `<option value="${product.id}" data-price="${product.purchase_price}" data-stock="${product.stock}">
                                ${product.name} (رصيد: ${product.stock})
                            </option>`
                        );
                    }
                });
                $productSelect.val('{{ old('product_id', $damagedItem->product_id) }}').trigger('change');
            },
            error: function() {
                alert('حدث خطأ أثناء جلب المنتجات!');
            }
        });
    }
});
</script>
@endsection