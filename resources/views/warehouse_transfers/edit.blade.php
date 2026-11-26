@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-6 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">تعديل نقل المنتجات بين المخازن</h4>
                </div>
                <div class="card-body" id="container">
                    <form action="{{ route('warehouse_transfers.update', $transfer->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- زر إظهار حقول بيانات السائق -->
                        <button type="button" id="show_driver_fields" class="btn btn-primary mb-3">إضافة بيانات
                            السيارة</button>

                        <!-- حقول إدخال بيانات السائق (مخفية في البداية مع تحميل القيم إن وجدت) -->
                        <div id="driver_fields"
                            class="row mb-3 {{ $transfer->driver_name || $transfer->driver_id || $transfer->driver_num ? '' : 'd-none' }} p-3 bg-light rounded border">
                            <div class="col-md-4">
                                <input type="text" name="driver_name" id="driver_name" class="form-control"
                                    placeholder="أدخل اسم السائق" value="{{ old('driver_name', $transfer->driver_name) }}">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="driver_id" id="driver_id" class="form-control"
                                    placeholder="أدخل رقم السائق" value="{{ old('driver_id', $transfer->driver_id) }}">
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="driver_num" id="driver_num" class="form-control"
                                    placeholder="أدخل رقم السيارة" value="{{ old('driver_num', $transfer->driver_num) }}">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <!-- المخزن المصدر -->
                            <div class="col-md-6">
                                <label for="from_warehouse_id" class="form-label">المخزن المصدر</label>
                                <select id="from_warehouse_id" class="form-select select2" required>
                                    <option value="">اختر المخزن</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ $transfer->from_warehouse_id == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="from_warehouse_id" id="from_warehouse_hidden"
                                    value="{{ $transfer->from_warehouse_id }}">
                            </div>
                            <!-- المخزن المستلم -->
                            <div class="col-md-6">
                                <label for="to_warehouse_id" class="form-label">المخزن المستلم</label>
                                <select name="to_warehouse_id" id="to_warehouse_id" class="form-select select2" required>
                                    <option value="">اختر المخزن</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ $transfer->to_warehouse_id == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- قسم الأصناف -->
                        <div id="products_section">
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle text-center">
                                    <thead class="table-success">
                                        <tr>
                                            <th style="width:30%;">الصنف</th>
                                            <th style="width:20%;">الرصيد</th>
                                            <th style="width:20%;">الكمية</th>
                                            <th style="width:10%;">إجراء</th>
                                        </tr>
                                    </thead>
                                    <tbody id="products_table">
                                        @foreach ($transfer->transferProductsss as $index => $product)
                                            <tr>
                                                <td>
                                                    <select name="products[{{ $index }}][product_id]"
                                                        class="form-select select2 product-select" required>
                                                        <option value="">اختر الصنف</option>
                                                        <!-- سيتم ملؤها عبر AJAX بناءً على المخزن المصدر -->
                                                    </select>
                                                    <input type="hidden" class="original-product-id"
                                                        value="{{ $product->product_id }}">
                                                </td>
                                                <td class="stock-td"></td>
                                                <td>
                                                    <input type="number" name="products[{{ $index }}][quantity]"
                                                        class="form-control text-center quantity-input" required
                                                        min="0.001" step="0.001" value="{{ $product->quantity }}">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-danger remove-row">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <!-- أزرار الإضافة والإتمام -->
                            <div class="d-flex justify-content-between mt-3">
                                <button type="button" class="btn btn-success" id="add_row">
                                    <i class="fas fa-plus"></i> إضافة صنف
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-check"></i> حفظ التعديلات
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });

            let availableProducts = [];
            $('#products_section').show();
            $('#from_warehouse_id').prop('disabled', true);

            // تحميل الأصناف عند تحميل الصفحة بناءً على المخزن المصدر
            let initialWarehouseId = $('#from_warehouse_hidden').val();
            if (initialWarehouseId) {
                loadProducts(initialWarehouseId);
            }

            // عند تغيير المخزن المصدر
            $('#from_warehouse_id').change(function() {
                let warehouseId = $(this).val();
                if (warehouseId) {
                    $('#from_warehouse_hidden').val(warehouseId);
                    $('#products_section').show();
                    $(this).prop('disabled', true);
                    loadProducts(warehouseId);
                } else {
                    $('#products_section').hide();
                }
            });

            // منع اختيار نفس المخزن
            $('#to_warehouse_id').change(function() {
                let toWarehouse = $(this).val();
                let fromWarehouse = $('#from_warehouse_hidden').val();
                if (toWarehouse === fromWarehouse) {
                    alert("لا يمكن اختيار نفس المخزن للمصدر والمستلم.");
                    $(this).val("").trigger('change.select2');
                }
            });

            // دالة لجلب الأصناف عبر AJAX
            function loadProducts(warehouseId) {
                $.ajax({
                    url: "{{ route('warehouse_transfers.get_products') }}",
                    type: "GET",
                    data: {
                        warehouse_id: warehouseId
                    },
                    success: function(data) {
                        availableProducts = data;
                        $('.product-select').each(function() {
                            let select = $(this);
                            let originalProductId = select.siblings('.original-product-id')
                                .val();
                            select.empty().append('<option value="">اختر الصنف</option>');
                            $.each(availableProducts, function(index, product) {
                                select.append('<option value="' + product.id + '">' +
                                    product.name + '</option>');
                            });
                            if (originalProductId) {
                                select.val(originalProductId).trigger('change');
                            }
                            updateStock(select);
                        });
                    },
                    error: function() {
                        console.error("خطأ في جلب الأصناف");
                    }
                });
            }

            // تحديث الرصيد عند اختيار الصنف
            function updateStock(selectElement) {
                let productId = selectElement.val();
                let warehouseId = $('#from_warehouse_hidden').val();
                let row = selectElement.closest('tr');
                let stockTd = row.find('.stock-td');
                if (productId && warehouseId) {
                    $.ajax({
                        url: "{{ route('warehouse_transfers.get_stock') }}",
                        type: "GET",
                        data: {
                            product_id: productId,
                            warehouse_id: warehouseId
                        },
                        success: function(data) {
                            stockTd.text('الرصيد: ' + data.balance);
                            stockTd.data('balance', data.balance);
                        },
                        error: function() {
                            stockTd.text('خطأ في جلب الرصيد');
                        }
                    });
                } else {
                    stockTd.text('');
                }
            }

            // التحقق من تكرار الصنف
            $(document).on('change', '.product-select', function() {
                let selectedProduct = $(this).val();
                let duplicateFound = false;
                $('.product-select').not(this).each(function() {
                    if ($(this).val() === selectedProduct && selectedProduct !== "") {
                        duplicateFound = true;
                        return false;
                    }
                });
                if (duplicateFound) {
                    alert("الصنف تم اختياره بالفعل في الفاتورة.");
                    $(this).val("").trigger('change.select2');
                    return;
                }
                updateStock($(this));
            });

            // التحقق من الكمية
            $(document).on('input', '.quantity-input', function() {
                let qty = parseInt($(this).val());
                let stockTd = $(this).closest('tr').find('.stock-td');
                let balance = parseInt(stockTd.data('balance')) || 0;
                if (qty > balance) {
                    alert("الكمية المدخلة أكبر من الرصيد المتوفر (" + balance + ")");
                    $(this).val(balance);
                }
            });

            // إضافة صف جديد
            let rowIndex = {{ $transfer->transferProductsss->count() }};
            $('#add_row').click(function() {
                let optionsHtml = '<option value="">اختر الصنف</option>';
                if (availableProducts.length > 0) {
                    $.each(availableProducts, function(index, product) {
                        optionsHtml += '<option value="' + product.id + '">' + product.name +
                            '</option>';
                    });
                }
                let newRow = `
                    <tr>
                        <td>
                            <select name="products[${rowIndex}][product_id]" class="form-select select2 product-select" required>
                                ${optionsHtml}
                            </select>
                        </td>
                        <td class="stock-td"></td>
                        <td>
                            <input type="number" name="products[${rowIndex}][quantity]" class="form-control text-center quantity-input" required min="0.001" step="0.001">
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger remove-row">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                `;
                $('#products_table').append(newRow);
                $('.select2').select2({
                    width: '100%'
                });
                rowIndex++;
            });

            // حذف صف
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
            });

            // إظهار/إخفاء حقول بيانات السائق
            $('#show_driver_fields').click(function() {
                $('#driver_fields').toggleClass('d-none');
            });
        });
    </script>
@endsection
