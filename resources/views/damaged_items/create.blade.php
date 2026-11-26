@extends('layouts.app')

@section('title', 'تسجيل تلفيات جديدة')

@section('content')
<div class="container">
    <form action="{{ route('damaged_items.store') }}" method="POST">
        @csrf
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark mb-0">
                <h4 class="mb-0">🛠️ تسجيل تلفيات</h4>
            </div>
            <div class="card-body" id="container">
                @include('partials.alerts')

                <div class="row">
                    <div class="col-md-4">
                        <label><b>المخزن:</b></label>
                        <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                            <option value="">اختر المخزن</option>
                            @foreach ($userWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                        @error('warehouse_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label><b>المنتج:</b></label>
                        <select name="product_id" class="form-control select2" required>
                            <option value="">اختر المنتج</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" data-price="{{ $product->purchase_price }}"
                                    data-stock="{{ $product->warehouseStocks->where('warehouse_id', old('warehouse_id'))->sum('stock') }}">
                                    {{ $product->name }} (رصيد: {{ $product->warehouseStocks->where('warehouse_id', old('warehouse_id'))->sum('stock') }})
                                </option>
                            @endforeach
                        </select>
                        @error('product_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-2">
                        <label><b>الكمية:</b></label>
                        <input type="number" name="quantity" class="form-control" value="{{ old('quantity') }}" required min="0.001" step="0.001">
                        @error('quantity')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label><b>سبب التلف:</b></label>
                        <input type="text" name="damage_reason" class="form-control" value="{{ old('damage_reason') }}" required>
                        @error('damage_reason')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-2">
                        <label><b>تاريخ التلف:</b></label>
                        <input type="date" name="damage_date" class="form-control" value="{{ old('damage_date', date('Y-m-d')) }}" required>
                        @error('damage_date')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success">✅ حفظ التلفيات</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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
            let $productSelect = $('select[name="product_id"]');
            if (warehouseId) {
                $.ajax({
                    url: "{{ url('damaged_items/available-products/__warehouseId__') }}"
                        .replace('__warehouseId__', warehouseId),
                    method: 'GET',
                    success: function(response) {
                        $productSelect.empty().append('<option value="">اختر المنتج</option>');
                        $.each(response, function(index, product) {
                            $productSelect.append(
                                `<option value="${product.id}" data-price="${product.purchase_price}" data-stock="${product.stock}">
                                    ${product.name} (رصيد: ${product.stock})
                                </option>`
                            );
                        });
                        $productSelect.trigger('change');
                    },
                    error: function() {
                        alert('حدث خطأ أثناء جلب المنتجات!');
                    }
                });
            } else {
                $productSelect.empty().append('<option value="">اختر المخزن أولاً</option>').trigger('change');
            }
        });

        $('select[name="product_id"]').on('change', function() {
            let $this = $(this);
            let selectedOption = $this.find('option:selected');
            let stock = parseFloat(selectedOption.data('stock')) || 0;
            let $quantityInput = $('input[name="quantity"]');
            $quantityInput.attr('max', stock);
        });

        $('input[name="quantity"]').on('input', function() {
            let $this = $(this);
            let quantity = parseFloat($this.val()) || 0;
            let selectedProduct = $('select[name="product_id"] option:selected');
            let stock = parseFloat(selectedProduct.data('stock')) || 0;
            if (quantity > stock) {
                alert(`الكمية المدخلة تتجاوز المخزون المتاح (${stock})`);
                $this.val('');
            }
        });
    });
</script>
@endsection