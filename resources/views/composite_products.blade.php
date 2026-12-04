    @extends('layouts.app')

    @section('content')
        <div class="container">
            <div class="col-lg-12 col-md-12 mx-auto">
                <div class="card shadow-sm">
                    <div class="alert text-white text-center fw-bold bg-dark">
                        <h4 class="mb-0">📂 إدارة المنتجات المجمعة</h4>
                    </div>
                    <div class="card-body" id="container">
                        <!-- رسائل النجاح والخطأ -->

                        @include('partials.alerts')

                        @can('composite_products.create')
                            <!-- زر إضافة منتج مجمع -->
                            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addCompositeModal">
                                ➕ إضافة منتج مجمع جديد
                            </button>
                        @endcan
                        <!-- جدول المنتجات المجمعة -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped text-center DataTable">
                                <thead class="table-success">
                                    <tr>
                                        <th>#</th>
                                        <th>اسم المنتج</th>
                                        <th>الفئة</th>
                                        <th>التكلفة</th>
                                        <th>سعر التكلفة</th>
                                        <th>الوصف</th>
                                        <th>المكونات</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($composites as $composite)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $composite->name }}</td>
                                            <td>{{ $composite->category->name ?? '-' }}</td>
                                            <td>{{ $composite->price }}</td>
                                            <td>{{ $composite->purchase_price }}</td>
                                            <td>{{ $composite->description ?? '-' }}</td>
                                            <td>
                                                <ul class="mb-0">
                                                    @foreach ($composite->components as $component)
                                                        <li>{{ $component->componentProduct->name }}
                                                            ({{ $component->quantity }})
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                @can('composite_products.update')
                                                    <button class="btn btn-warning btn-sm edit-composite-btn"
                                                        data-bs-toggle="modal"
                                                        style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                        data-bs-target="#editCompositeModal{{ $composite->id }}"
                                                        data-id="{{ $composite->id }}">
                                                        ✏ تعديل
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- مودال إضافة منتج مجمع جديد -->
        <div class="modal fade" id="addCompositeModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">➕ إضافة منتج مجمع جديد</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form action="{{ route('composite_products.store') }}" method="POST" class="add-composite-form">
                            @csrf
                            <div class="row mb-3">
                                <div class="col-md-12 d-flex align-items-center">
                                    <label class="form-label me-2">اسم المنتج:</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6 d-flex align-items-center">
                                    <label class="form-label me-2">الفئة:</label>
                                    <select name="category_id" class="form-control" required>
                                        <option value="">اختر الفئة</option>
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-center">
                                    <label class="form-label me-2">الوصف:</label>
                                    <textarea class="form-control" name="description"></textarea>
                                </div>
                            </div>
                            <!-- عرض الأسعار -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">التكلفة الإجمالي:</label>
                                    <span id="add-total-selling-price" class="form-control text-center">0.00</span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">سعر التكلفة الإجمالي:</label>
                                    <span id="add-total-purchase-price" class="form-control text-center">0.00</span>
                                </div>
                            </div>

                            <!-- جدول المكونات -->
                            <h5>المكونات</h5>
                            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                <table class="table table-bordered text-center" id="add_components_table">
                                    <thead class="table-success">
                                        <tr>
                                            <th>#</th>
                                            <th style="width: 50%;">اسم المنتج</th>
                                            <th>الكمية</th>
                                            <th>التكلفة (للوحدة)</th>
                                            <th>سعر التكلفة (للوحدة)</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <button type="button" class="btn btn-primary mb-3 w-100 add_component"
                                data-table="add_components_table">
                                ➼ إضافة صنف
                            </button>

                            <div class="d-flex justify-content-between">
                                @can('composite_products.create')
                                    <button type="submit" class="btn btn-success w-50">💾 إضافة</button>
                                @endcan
                                <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌
                                    إغلاق</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- مودال تعديل المنتج المجمع -->
        @foreach ($composites as $composite)
            <div class="modal fade" id="editCompositeModal{{ $composite->id }}" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">✏ تعديل المنتج المجمع</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form action="{{ route('composite_products.update', $composite->id) }}" method="POST"
                                class="edit-composite-form">
                                @csrf
                                @method('PUT')
                                <div class="row mb-3">
                                    <div class="col-md-12 d-flex align-items-center">
                                        <label class="form-label me-2">اسم المنتج:</label>
                                        <input type="text" class="form-control" name="name"
                                            value="{{ $composite->name }}" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6 d-flex align-items-center">
                                        <label class="form-label me-2">الفئة:</label>
                                        <select name="category_id" class="form-control" required>
                                            <option value="">اختر الفئة</option>
                                            @foreach ($categories as $cat)
                                                <option value="{{ $cat->id }}"
                                                    {{ $composite->category_id == $cat->id ? 'selected' : '' }}>
                                                    {{ $cat->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-center">
                                        <label class="form-label me-2">الوصف:</label>
                                        <textarea class="form-control" name="description">{{ $composite->description }}</textarea>
                                    </div>
                                </div>
                                <!-- عرض الأسعار -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">التكلفة الإجمالي:</label>
                                        <span id="edit-total-selling-price{{ $composite->id }}" class="form-control">
                                            {{ number_format($composite->price, 2) }}
                                        </span>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">سعر التكلفة الإجمالي:</label>
                                        <span id="edit-total-purchase-price{{ $composite->id }}" class="form-control">
                                            {{ number_format($composite->purchase_price, 2) }}
                                        </span>
                                    </div>
                                </div>

                                <!-- جدول المكونات -->
                                <h5>المكونات</h5>
                                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-bordered text-center"
                                        id="edit_components_table_{{ $composite->id }}">
                                        <thead class="table-success">
                                            <tr>
                                                <th>#</th>
                                                <th>اسم المنتج</th>
                                                <th>الكمية</th>
                                                <th>التكلفة (للوحدة)</th>
                                                <th>سعر التكلفة (للوحدة)</th>
                                                <th>الإجراءات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($composite->components as $component)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        <select name="product_ids[]"
                                                            class="form-control select2 product-select" required
                                                            data-price="{{ $component->componentProduct->price }}"
                                                            data-purchase-price="{{ $component->componentProduct->purchase_price }}">
                                                            <option value="">اختر منتج</option>
                                                            @foreach ($products as $product)
                                                                <option value="{{ $product->id }}"
                                                                    {{ $product->id == $component->component_product_id ? 'selected' : '' }}
                                                                    data-price="{{ $product->price }}"
                                                                    data-purchase-price="{{ $product->purchase_price }}">
                                                                    {{ $product->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" name="quantities[]"
                                                            class="form-control quantity-input" min="0.001"
                                                            step="0.001" value="{{ $component->quantity }}" required>
                                                    </td>
                                                    <td class="price">
                                                        {{ number_format($component->componentProduct->price, 2) }}</td>
                                                    <td class="purchase-price">
                                                        {{ number_format($component->componentProduct->purchase_price, 2) }}
                                                    </td>
                                                    <td>
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm remove_component">🗑</button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" class="btn btn-primary mb-3 w-100 add_component"
                                    data-table="edit_components_table_{{ $composite->id }}">
                                    ➕ إضافة صنف
                                </button>

                                <div class="d-flex justify-content-between">
                                    <button type="submit" class="btn btn-success w-50">💾 حفظ</button>
                                    <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌
                                        إغلاق</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <!-- السكريبتات -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <style>
            .select2-container--default .select2-dropdown {
                position: absolute !important;
                z-index: 1055 !important;
            }

            .select2-container--default .select2-results__option {
                white-space: nowrap;
            }
        </style>
        <script>
            $(document).ready(function() {
                // بيانات أسعار المنتجات
                const productData = [
                    @foreach ($products as $product)
                        {
                            id: {{ $product->id }},
                            price: {{ $product->price ?? 0 }},
                            purchase_price: {{ $product->purchase_price ?? 0 }}
                        },
                    @endforeach
                ];

                // دالة لحساب إجمالي الأسعار
                function calculateTotals(tableId) {
                    let totalSellingPrice = 0;
                    let totalPurchasePrice = 0;

                    $(`#${tableId} tbody tr`).each(function() {
                        let select = $(this).find('.product-select');
                        let quantity = parseFloat($(this).find('.quantity-input').val()) || 1;
                        let productId = parseInt(select.val());
                        let product = productData.find(p => p.id === productId);

                        if (product) {
                            totalSellingPrice += parseFloat(product.price) * quantity;
                            totalPurchasePrice += parseFloat(product.purchase_price) * quantity;
                        }
                    });

                    $(`#${tableId.split('_components_table')[0]}-total-selling-price`).text(totalSellingPrice.toFixed(
                        2));
                    $(`#${tableId.split('_components_table')[0]}-total-purchase-price`).text(totalPurchasePrice.toFixed(
                        2));
                }

                // تهيئة Select2
                $('.select2.product-select').each(function() {
                    $(this).select2({
                        placeholder: "اختر منتج",
                        allowClear: true,
                        dropdownParent: $(this).closest('td'),
                        dropdownAutoWidth: true,
                        width: '100%'
                    }).on('select2:select', function() {
                        let selectedValue = $(this).val();
                        let table = $(this).closest('tbody');
                        let tableId = table.closest('table').attr('id');
                        let allSelects = table.find('.select2').not(this);

                        let isDuplicate = allSelects.toArray().some(select => {
                            return $(select).val() === selectedValue && selectedValue !== '';
                        });

                        if (isDuplicate) {
                            alert('هذا الصنف تم اختياره بالفعل!');
                            $(this).val('').trigger('change');
                            return;
                        }

                        let selectedOption = $(this).find('option:selected');
                        let price = parseFloat(selectedOption.data('price')) || 0;
                        let purchasePrice = parseFloat(selectedOption.data('purchase-price')) || 0;
                        $(this).closest('tr').find('.price').text(price.toFixed(2));
                        $(this).closest('tr').find('.purchase-price').text(purchasePrice.toFixed(2));
                        calculateTotals(tableId);
                    });
                });

                // إضافة مكون
                $('.add_component').on('click', function() {
                    let tableId = $(this).data('table');
                    let tbody = $(`#${tableId} tbody`);
                    let rowCount = tbody.find('tr').length + 1;

                    let row = `
                        <tr>
                            <td>${rowCount}</td>
                            <td>
                                <select name="product_ids[]" class="form-control select2 product-select" required>
                                    <option value="">اختر منتج</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}"
                                                data-price="{{ $product->price ?? 0 }}"
                                                data-purchase-price="{{ $product->purchase_price ?? 0 }}">
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" name="quantities[]" class="form-control quantity-input" min="0.001" step="0.001" value="1" required>
                            </td>
                            <td class="price">0.00</td>
                            <td class="purchase-price">0.00</td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm remove_component">🗑</button>
                            </td>
                        </tr>
                    `;
                    tbody.append(row);

                    let newSelect = tbody.find('tr:last').find('.select2');
                    newSelect.select2({
                        placeholder: "اختر منتج",
                        allowClear: true,
                        dropdownParent: newSelect.closest('td'),
                        dropdownAutoWidth: true,
                        width: '100%'
                    }).on('select2:select', function() {
                        let selectedValue = $(this).val();
                        let table = $(this).closest('tbody');
                        let tableId = table.closest('table').attr('id');
                        let allSelects = table.find('.select2').not(this);

                        let isDuplicate = allSelects.toArray().some(select => {
                            return $(select).val() === selectedValue && selectedValue !== '';
                        });

                        if (isDuplicate) {
                            alert('هذا الصنف تم اختياره بالفعل!');
                            $(this).val('').trigger('change');
                            return;
                        }

                        let selectedOption = $(this).find('option:selected');
                        let price = parseFloat(selectedOption.data('price')) || 0;
                        let purchasePrice = parseFloat(selectedOption.data('purchase-price')) || 0;
                        $(this).closest('tr').find('.price').text(price.toFixed(2));
                        $(this).closest('tr').find('.purchase-price').text(purchasePrice.toFixed(2));
                        calculateTotals(tableId);
                    });

                    tbody.find('tr:last').find('.quantity-input').on('input', function() {
                        calculateTotals(tableId);
                    });

                    calculateTotals(tableId);
                });

                // حذف مكون
                $(document).on('click', '.remove_component', function() {
                    let row = $(this).closest('tr');
                    let tableId = row.closest('table').attr('id');
                    row.remove();
                    updateRowNumbers(row.closest('tbody'));
                    calculateTotals(tableId);
                });

                // تحديث أرقام الصفوف
                function updateRowNumbers(tbody) {
                    tbody.find('tr').each(function(index) {
                        $(this).find('td:first').text(index + 1);
                    });
                }

                // تهيئة مدخلات الكمية
                $(document).on('input', '.quantity-input', function() {
                    let tableId = $(this).closest('table').attr('id');
                    calculateTotals(tableId);
                });

                // إعادة تهيئة Select2 عند فتح المودال
                $('.modal').on('shown.bs.modal', function() {
                    $(this).find('.select2').each(function() {
                        $(this).select2({
                            placeholder: "اختر منتج",
                            allowClear: true,
                            dropdownParent: $(this).closest('td'),
                            dropdownAutoWidth: true,
                            width: '100%'
                        }).on('select2:select', function() {
                            let selectedValue = $(this).val();
                            let table = $(this).closest('tbody');
                            let tableId = table.closest('table').attr('id');
                            let allSelects = table.find('.select2').not(this);

                            let isDuplicate = allSelects.toArray().some(select => {
                                return $(select).val() === selectedValue &&
                                    selectedValue !== '';
                            });

                            if (isDuplicate) {
                                alert('هذا الصنف تم اختياره بالفعل!');
                                $(this).val('').trigger('change');
                                return;
                            }

                            let selectedOption = $(this).find('option:selected');
                            let price = parseFloat(selectedOption.data('price')) || 0;
                            let purchasePrice = parseFloat(selectedOption.data(
                                'purchase-price')) || 0;
                            $(this).closest('tr').find('.price').text(price.toFixed(2));
                            $(this).closest('tr').find('.purchase-price').text(purchasePrice
                                .toFixed(2));
                            calculateTotals(tableId);
                        });
                    });

                    // تهيئة الإجماليات لمودال التعديل
                    let tableId = $(this).find('table').attr('id');
                    if (tableId) {
                        calculateTotals(tableId);
                    }
                });

                // ضبط موضع القائمة عند التمرير
                $('.table-responsive').on('scroll', function() {
                    $('.select2-container--open').each(function() {
                        let select = $(this).prev('select');
                        let offset = select.offset();
                        $(this).find('.select2-dropdown').css({
                            top: offset.top + select.outerHeight(),
                            left: offset.left
                        });
                    });
                });

                // تفريغ المودال عند الإغلاق
                $('.modal').on('hidden.bs.modal', function() {
                    $(this).find('form')[0].reset();
                    $(this).find('tbody').empty();
                    $(this).find('.select2').val('').trigger('change');
                    let tableId = $(this).find('table').attr('id');
                    if (tableId) {
                        $(`#${tableId.split('_components_table')[0]}-total-selling-price`).text('0.00');
                        $(`#${tableId.split('_components_table')[0]}-total-purchase-price`).text('0.00');
                    }
                });
            });
        </script>
    @endsection
