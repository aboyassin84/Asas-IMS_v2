@extends('layouts.app')

@section('title', 'إضافة متطلبات المشروع')

@section('content')
    <div class="container">
        <form action="{{ route('project_requirements.store') }}" method="POST" id="projectRequirementForm">
            @csrf
            <div class="col-lg-12 col-md-6 mx-auto">
                <div class="card shadow-sm">
                    <div class="alert text-white text-center fw-bold bg-dark mb-0">
                        <h4 class="mb-0">🧾 إضافة متطلبات المشروع</h4>
                    </div>
                    <div class="card-body" id="container">
                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        <div class="row">
                            <div class="col-md-6">
                                <label><b>المخزن:</b></label>
                                <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                                    <option value="">اختر المخزن</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                                @error('warehouse_id')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label><b>وحدة المشروع:</b></label>
                                <select name="project_unit_id" id="project_unit_id" class="form-control select2">
                                    <option value="">اختر وحدة المشروع</option>
                                </select>
                                @error('project_unit_id')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <h5 class="mt-3">🛒 المنتجات</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered text-center table-success" id="productsTable">
                                <thead>
                                    <tr>
                                        <th style="width: 5%">#</th>
                                        <th style="width: 50%">الصنف</th>
                                        <th style="width: 20%">الكمية المطلوبة</th>
                                        <th style="width: 5%">❌</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="productRow">
                                        <td class="row-number">1</td>
                                        <td>
                                            <select name="product_ids[0]" class="form-control select2 product-select"
                                                required>
                                                <option value="">اختر الصنف</option>
                                                @foreach ($products as $product)
                                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" name="quantities[0]"
                                                class="form-control quantity text-center" required min="0.01"
                                                step="0.01" value="1">
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-danger removeRow">❌</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-primary" id="addProduct">➕ إضافة صنف</button>

                        <div class="mt-3">
                            @can('project_requirements.create')
                                <button type="submit" class="btn btn-success">✅ حفظ</button>
                            @endcan
                            <a href="{{ route('project_requirements.index') }}" class="btn btn-secondary">⬅️ العودة</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        .select2-container--default .select2-selection--single {
            height: 38px;
            line-height: 38px;
            padding: 0 10px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            font-size: 0.9rem;
            text-align: right;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            color: #495057;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
            left: 10px;
            right: auto;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-dropdown {
            z-index: 1055 !important;
            border: 1px solid #ced4da;
            text-align: right;
            direction: rtl;
        }

        .table-responsive {
            position: relative;
            overflow: visible !important;
        }

        .form-control {
            font-size: 0.9rem;
            min-width: 80px;
            text-align: left;
            direction: ltr;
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

        .table-success thead {
            background-color: #28a745;
            color: white;
        }
    </style>

    <script>
        $(document).ready(function() {
            // تهيئة Select2
            $('.select2').select2({
                width: '100%',
                placeholder: 'اختر',
                allowClear: true,
                dir: 'rtl'
            });

            // مصفوفة لتخزين الأصناف المتاحة
            let availableProducts = [
                @foreach ($products as $product)
                    {
                        id: '{{ $product->id }}',
                        name: '{{ $product->name }}'
                    },
                @endforeach
            ];

            // دالة لتحديث خيارات الأصناف في القوائم المنسدلة
            function updateProductOptions() {
                let selectedProductIds = [];

                // جمع معرفات الأصناف المختارة
                $('.product-select').each(function() {
                    let productId = $(this).val();
                    if (productId && productId !== '') {
                        selectedProductIds.push(productId);
                    }
                });

                // تحديث خيارات كل قائمة منسدلة
                $('.product-select').each(function() {
                    let currentSelect = $(this);
                    let currentValue = currentSelect.val();

                    // إيقاف Select2 مؤقتًا لمنع الحلقة
                    currentSelect.select2('destroy');

                    // إعادة بناء الخيارات
                    currentSelect.empty().append('<option value="">اختر الصنف</option>');
                    availableProducts.forEach(function(product) {
                        if (!selectedProductIds.includes(product.id) || product.id ===
                            currentValue) {
                            currentSelect.append('<option value="' + product.id + '">' + product
                                .name + '</option>');
                        }
                    });

                    // إعادة تهيئة Select2
                    currentSelect.select2({
                        width: '100%',
                        placeholder: 'اختر الصنف',
                        allowClear: true,
                        dir: 'rtl'
                    });

                    // استعادة القيمة المختارة
                    currentSelect.val(currentValue).trigger('change.select2');
                });
            }

            $('#warehouse_id').on('change', function() {
                let warehouseId = $(this).val();
                let projectUnitSelect = $('#project_unit_id');

                // تنظيف القائمة المنسدلة
                projectUnitSelect.empty().append('<option value="">اختر وحدة المشروع</option>').trigger(
                    'change');
                projectUnitSelect.prop('required', false);

                if (warehouseId) {
                    $.ajax({
                        url: "{{ route('project_requirements.getProjectUnits', ['warehouse_id' => '__warehouseId__']) }}"
                            .replace('__warehouseId__', warehouseId),
                        method: 'GET',
                        success: function(data) {
                            if (data.error) {
                                alert(data.error);
                                projectUnitSelect.closest('.col-md-6').find('label').html(
                                    '<b>وحدة المشروع (اختياري):</b>');
                                return;
                            }
                            if (data.length > 0) {
                                $.each(data, function(key, unit) {
                                    projectUnitSelect.append('<option value="' + unit
                                        .id + '">' + unit.unit_name + '</option>');
                                });
                                projectUnitSelect.prop('required', true);
                                projectUnitSelect.closest('.col-md-6').find('label').html(
                                    '<b>وحدة المشروع (مطلوب):</b>');
                            } else {
                                projectUnitSelect.closest('.col-md-6').find('label').html(
                                    '<b>وحدة المشروع (اختياري):</b>');
                            }
                            projectUnitSelect.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('خطأ أثناء جلب وحدات المشروع:', xhr.responseText);
                            alert('حدث خطأ أثناء جلب وحدات المشروع. يرجى المحاولة مرة أخرى.');
                        }
                    });
                } else {
                    projectUnitSelect.closest('.col-md-6').find('label').html('<b>وحدة المشروع:</b>');
                }
            });

            function updateRowNumbers() {
                $('#productsTable tbody tr.productRow').each(function(index) {
                    $(this).find('.row-number').text(index + 1);
                    $(this).find('select[name^="product_ids"]').attr('name', `product_ids[${index}]`);
                    $(this).find('input[name^="quantities"]').attr('name', `quantities[${index}]`);
                });
            }

            function addProductRow() {
                let rowCount = $('#productsTable tbody tr').length;
                let newRow = `<tr class="productRow">
                <td class="row-number">${rowCount + 1}</td>
                <td>
                    <select name="product_ids[${rowCount}]" class="form-control select2 product-select" required>
                        <option value="">اختر الصنف</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" name="quantities[${rowCount}]" class="form-control quantity text-center" required min="0.01" step="0.01" value="1">
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRow">❌</button>
                </td>
            </tr>`;
                $('#productsTable tbody').append(newRow);
                $('#productsTable tbody tr:last .product-select').select2({
                    width: '100%',
                    placeholder: 'اختر الصنف',
                    allowClear: true,
                    dir: 'rtl'
                });
                updateRowNumbers();
                updateProductOptions();
            }

            // تحديث خيارات الأصناف عند تغيير اختيار أي صنف
            $(document).on('change', '.product-select', function() {
                updateProductOptions();
            });

            $(document).on('click', '.removeRow', function() {
                if ($('#productsTable tbody tr').length > 1) {
                    $(this).closest('tr').remove();
                    updateRowNumbers();
                    updateProductOptions();
                } else {
                    alert('يجب أن يحتوي الجدول على صنف واحد على الأقل!');
                }
            });

            $('#addProduct').on('click', function() {
                addProductRow();
            });

            $('#projectRequirementForm').on('submit', function(e) {
                let projectUnitSelect = $('#project_unit_id');
                if (projectUnitSelect.prop('required') && !projectUnitSelect.val()) {
                    e.preventDefault();
                    alert('يرجى اختيار وحدة المشروع (مطلوبة عند وجود وحدات متاحة).');
                    return false;
                }

                // التحقق من عدم وجود أصناف مكررة
                let selectedProductIds = [];
                let hasDuplicate = false;
                $('.product-select').each(function() {
                    let productId = $(this).val();
                    if (productId && productId !== '') {
                        if (selectedProductIds.includes(productId)) {
                            hasDuplicate = true;
                        } else {
                            selectedProductIds.push(productId);
                        }
                    }
                });

                if (hasDuplicate) {
                    e.preventDefault();
                    alert('يرجى اختيار أصناف مختلفة. لا يمكن تكرار الصنف.');
                    return false;
                }
            });

            updateRowNumbers();
            updateProductOptions();
        });
    </script>
@endsection
