@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-6 mx-auto">
            <div class="card shadow-sm border-0">
                <div class="alert text-white text-center fw-bold bg-gradient-primary" style="background: linear-gradient(135deg, #1a1a2e, #16213e, #0f3460); border-radius: 0; padding: 1.5rem;">
                    <h4 class="mb-0"> 📦 إضافة رصيد أول المدة</h4>
                    <p class="mb-0 small opacity-75">تحديد المنتجات الجديدة وإضافة رصيدها الافتتاحي</p>
                </div>
                <div class="card-body" style="padding: 2rem; background: #f8fafc;">
                    <form action="{{ route('stock_movements.store') }}" method="POST" id="initialBalanceForm">
                        @csrf
                        <input type="hidden" name="movement_type" value="initial">

                        <div class="row mb-4">
                            <!-- حقل اختيار المخزن -->
                            <div class="col-md-4">
                                <label for="warehouse_id" class="form-label fw-bold text-dark">
                                    <i class="fas fa-warehouse text-primary"></i> المخزن
                                </label>
                                <select name="warehouse_id" id="warehouse_id" class="form-select form-select" required style="border-radius: 10px; border: 2px solid #e2e8f0; background: #fff;">
                                    <option value="">— اختر المخزن —</option>
                                    @foreach ($userWarehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- حقل اختيار الوحدة -->
                            <div class="col-md-4">
                                <label for="project_unit_id" class="form-label fw-bold text-dark">
                                    <i class="fas fa-layer-group text-success"></i> الوحدة
                                </label>
                                <select name="project_unit_id" id="project_unit_id" class="form-select form-select" required disabled style="border-radius: 10px; border: 2px solid #e2e8f0; background: #f1f5f9;">
                                    <option value="">— اختر المخزن أولاً —</option>
                                </select>
                            </div>

                            <!-- حقل اختيار الفئة -->
                            <div class="col-md-4">
                                <label for="category" class="form-label fw-bold text-dark">
                                    <i class="fas fa-tags text-warning"></i> الفئة
                                </label>
                                <select name="category_id" id="category" class="form-select form-select" style="border-radius: 10px; border: 2px solid #e2e8f0; background: #fff;">
                                    <option value="">جميع الفئات</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- تاريخ الحركة -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label for="movement_date" class="form-label fw-bold text-dark">
                                    <i class="fas fa-calendar-day text-info"></i> تاريخ الحركة
                                </label>
                                <input type="date" name="movement_date" id="movement_date" class="form-control form-control"
                                    value="{{ date('Y-m-d') }}" readonly style="border-radius: 10px; border: 2px solid #e2e8f0; background: #f1f5f9;">
                            </div>
                        </div>

                        <hr class="my-4" style="border-top: 2px dashed #e2e8f0;">

                        <!-- اختيار المنتج -->
                        <div class="row mb-4 align-items-end">
                            <div class="col-md-7">
                                <label for="product_select" class="form-label fw-bold text-dark">
                                    <i class="fas fa-search text-primary"></i> ابحث عن منتج
                                </label>
                                <select id="product_select" class="form-control" style="width: 100%; border-radius: 10px; border: 2px solid #e2e8f0; height: 48px;">
                                    <option value="">— ابحث عن منتج بالاسم أو الباركود —</option>
                                </select>
                                <small class="text-muted"><i class="fas fa-info-circle"></i> يمكنك البحث بالاسم أو الباركود</small>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary w-100 btn" id="addProductBtn" disabled style="border-radius: 10px; font-weight: 600;">
                                    <i class="fas fa-plus-circle"></i> إضافة
                                </button>
                            </div>
                            <div class="col-md-3">
                                <div class="bg-white p-3 rounded-3 text-center shadow-sm" style="border: 2px solid #e2e8f0; border-radius: 10px;">
                                    <i class="fas fa-shopping-bag text-primary"></i>
                                    <span class="fw-bold">تم اختيار</span>
                                    <span id="selectedCountNumber" class="fw-bold text-primary fs-4">0</span>
                                    <span class="text-muted">منتج</span>
                                </div>
                            </div>
                        </div>

                        <!-- جدول عرض المنتجات المختارة -->
                        <div class="table-responsive mt-3">
                            <div id="loadingMessage" class="text-center text-muted py-5 d-none">
                                <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                                <p class="mt-3 fw-bold">⏳ جاري تحميل المنتجات...</p>
                            </div>
                            <div id="noProductsMessage" class="text-center py-5 d-none">
                                <i class="fas fa-check-circle text-success fa-3x"></i>
                                <p class="mt-3 text-success fw-bold fs-5">🎉 تم إضافة جميع المنتجات الجديدة!</p>
                                <p class="text-muted">لا توجد منتجات جديدة لهذا المخزن</p>
                            </div>
                            <div class="bg-white rounded-3 shadow-sm" style="border: 2px solid #e2e8f0; overflow: hidden; border-radius: 12px;">
                                <table id="DataTable" class="table table-hover text-center mb-0 d-none">
                                    <thead style="background: linear-gradient(135deg, #1a1a2e, #16213e); color: #fff;">
                                        <tr>
                                            <th width="50" class="py-3">#</th>
                                            <th class="py-3 text-end">الصنف</th>
                                            <th width="100" class="py-3">الوحدة</th>
                                            <th width="250" class="py-3">رصيد أول المدة <span class="text-danger">*</span></th>
                                            <th width="80" class="py-3">حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody id="products-body">
                                        <!-- يتم تحديث المنتجات هنا باستخدام JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="d-flex flex-wrap gap-3">
                                @can('stock_movements.create')
                                    <button type="submit" class="btn btn-success btn" id="submitBtn" disabled style="border-radius: 10px; padding: 0.6rem 2.5rem; font-weight: 700; background: linear-gradient(135deg, #22c55e, #16a34a); border: none;">
                                        <i class="fas fa-save"></i> حفظ
                                    </button>
                                @endcan
                                <a href="{{ route('stock_movements.index') }}" class="btn btn-danger btn" style="border-radius: 10px; padding: 0.6rem 2.5rem; font-weight: 700; background: linear-gradient(135deg, #ef4444, #dc2626); border: none;">
                                    <i class="fas fa-times-circle"></i> إلغاء
                                </a>
                            </div>
                            <div class="bg-white px-4 py-2 rounded-3 shadow-sm" style="border: 2px solid #e2e8f0; border-radius: 10px;">
                                <i class="fas fa-boxes text-primary"></i>
                                <span class="fw-bold">إجمالي المنتجات: </span>
                                <span id="totalItemsCount" class="fw-bold text-primary fs-5">0</span>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- إضافة Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- إضافة SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- إضافة Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        // ===== المتغيرات العامة =====
        var selectedProducts = [];
        var availableProducts = [];
        var select2Initialized = false;

        // ===== إعداد Routes =====
        var routes = {
            warehouseUnits: "{{ route('stock_movements.warehouse.units', ['warehouseId' => 'WAREHOUSE_ID']) }}",
            getProducts: "{{ route('get.products', ['warehouse_id' => 'WAREHOUSE_ID', 'category_id' => 'CATEGORY_ID']) }}",
        };

        // ===== دالة تهيئة Select2 =====
        function initSelect2(data) {
            var selectElement = $('#product_select');
            
            // تدمير الـ Select2 السابق نهائياً
            if (select2Initialized) {
                try {
                    $('.select2-container').remove();
                    selectElement.select2('destroy');
                } catch (e) {}
                select2Initialized = false;
            }

            // تنظيف الـ Select
            selectElement.empty().append('<option value="">— ابحث عن منتج بالاسم أو الباركود —</option>');

            // إضافة البيانات الجديدة
            if (data && data.length > 0) {
                data.forEach(function(item) {
                    selectElement.append('<option value="' + item.id + '">' + item.text + '</option>');
                });
            }

            // تهيئة Select2
            selectElement.select2({
                placeholder: '— ابحث عن منتج بالاسم أو الباركود —',
                allowClear: true,
                dir: 'rtl',
                width: '100%',
                data: data || [],
                templateResult: function(item) {
                    if (!item.id) return item.text;
                    if (item.product) {
                        var barcodeText = '';
                        if (item.product.barcodes) {
                            try {
                                var barcodes = typeof item.product.barcodes === 'string' ? JSON.parse(item.product.barcodes) : item.product.barcodes;
                                if (Array.isArray(barcodes) && barcodes.length > 0) {
                                    barcodeText = ' <span class="badge bg-light text-dark" style="font-size:0.7rem;border:1px solid #d1d5db;">' + barcodes[0] + '</span>';
                                }
                            } catch (e) {}
                        }
                        var $result = $(
                            '<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;">' +
                            '<div style="display:flex;align-items:center;gap:10px;">' +
                            '<span style="font-weight:600;color:#0f172a;">' + item.product.name + '</span>' +
                            barcodeText +
                            '</div>' +
                            '<span style="font-size:0.8rem;color:#6c757d;background:#f1f5f9;padding:2px 12px;border-radius:20px;">' + (item.product.unit || 'قطعة') + '</span>' +
                            '</div>'
                        );
                        return $result;
                    }
                    return item.text;
                },
                templateSelection: function(item) {
                    if (!item.id) return item.text;
                    if (item.product) {
                        return item.product.name + ' (' + (item.product.unit || 'قطعة') + ')';
                    }
                    return item.text;
                },
                matcher: function(params, data) {
                    if (!params.term) return data;
                    if (!data.product) return null;

                    var searchTerm = params.term.toLowerCase().trim();
                    var productName = data.product.name ? data.product.name.toLowerCase() : '';
                    var barcodeText = '';

                    if (data.product.barcodes) {
                        try {
                            var barcodes = typeof data.product.barcodes === 'string' ? JSON.parse(data.product.barcodes) : data.product.barcodes;
                            if (Array.isArray(barcodes)) {
                                barcodeText = barcodes.join(' ').toLowerCase();
                            }
                        } catch (e) {}
                    }

                    if (productName.indexOf(searchTerm) !== -1 || barcodeText.indexOf(searchTerm) !== -1) {
                        return data;
                    }
                    return null;
                }
            });

            select2Initialized = true;
            selectElement.off('select2:select').on('select2:select', function(e) {
                document.getElementById('addProductBtn').click();
            });
        }

        // ===== 1. تحميل الوحدات عند اختيار المخزن =====
        document.getElementById('warehouse_id').addEventListener('change', function() {
            var warehouseId = this.value;
            var unitSelect = document.getElementById('project_unit_id');

            selectedProducts = [];
            availableProducts = [];
            updateTable();
            document.getElementById('submitBtn').disabled = true;

            if (!warehouseId) {
                unitSelect.innerHTML = '<option value="">— اختر المخزن أولاً —</option>';
                unitSelect.disabled = true;
                initSelect2([]);
                return;
            }

            var url = routes.warehouseUnits.replace('WAREHOUSE_ID', warehouseId);

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    unitSelect.innerHTML = '<option value="">— اختر الوحدة —</option>';
                    if (data.length > 0) {
                        data.forEach(function(unit) {
                            unitSelect.innerHTML += '<option value="' + unit.id + '">' + unit.unit_name + '</option>';
                        });
                        unitSelect.disabled = false;
                    } else {
                        unitSelect.innerHTML = '<option value="">لا توجد وحدات</option>';
                        unitSelect.disabled = true;
                    }
                })
                .catch(error => {
                    console.error('خطأ في جلب الوحدات:', error);
                    unitSelect.innerHTML = '<option value="">حدث خطأ</option>';
                    unitSelect.disabled = true;
                });
        });

        // ===== 2. تحميل المنتجات المتاحة عند اختيار الوحدة =====
        document.getElementById('project_unit_id').addEventListener('change', function() {
            var warehouseId = document.getElementById('warehouse_id').value;
            var categoryId = document.getElementById('category').value;
            var unitId = this.value;

            selectedProducts = [];
            availableProducts = [];
            updateTable();
            document.getElementById('submitBtn').disabled = true;

            if (!warehouseId || !unitId) {
                initSelect2([]);
                return;
            }

            document.getElementById('loadingMessage').classList.remove('d-none');
            document.getElementById('noProductsMessage').classList.add('d-none');
            document.getElementById('DataTable').classList.add('d-none');

            var url = routes.getProducts
                .replace('WAREHOUSE_ID', warehouseId)
                .replace('CATEGORY_ID', categoryId || 'all');

            url += '?unit_id=' + unitId + '&new_only=1';

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loadingMessage').classList.add('d-none');
                    availableProducts = data;

                    if (data.length > 0) {
                        document.getElementById('noProductsMessage').classList.add('d-none');
                        updateSelect2();
                        document.getElementById('addProductBtn').disabled = false;
                    } else {
                        document.getElementById('noProductsMessage').classList.remove('d-none');
                        initSelect2([]);
                        document.getElementById('addProductBtn').disabled = true;
                    }
                })
                .catch(error => {
                    console.error('حدث خطأ:', error);
                    document.getElementById('loadingMessage').classList.add('d-none');
                    initSelect2([]);
                    document.getElementById('addProductBtn').disabled = true;
                });
        });

        // ===== 3. تحديث Select2 =====
        function updateSelect2() {
            var available = availableProducts.filter(function(product) {
                return !selectedProducts.some(function(selected) {
                    return selected.id === product.id;
                });
            });

            var data = available.map(function(product) {
                return {
                    id: product.id,
                    text: product.name + ' (' + (product.unit || 'قطعة') + ')',
                    product: product
                };
            });

            initSelect2(data);
            document.getElementById('addProductBtn').disabled = (available.length === 0);
        }

        // ===== 4. إضافة منتج =====
        document.getElementById('addProductBtn').addEventListener('click', function() {
            var selectElement = $('#product_select');
            var productId = selectElement.val();
            
            if (!productId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'تنبيه',
                    text: 'الرجاء اختيار منتج أولاً',
                    confirmButtonColor: '#2563eb'
                });
                return;
            }

            var product = availableProducts.find(function(p) {
                return p.id == productId;
            });

            if (!product) return;

            if (selectedProducts.some(function(p) { return p.id === product.id; })) {
                Swal.fire({
                    icon: 'warning',
                    title: 'تنبيه',
                    text: 'هذا المنتج مضاف بالفعل!',
                    confirmButtonColor: '#2563eb'
                });
                return;
            }

            selectedProducts.push({
                id: product.id,
                name: product.name,
                unit: product.unit || 'قطعة',
                quantity: 0
            });

            updateTable();
            updateSelect2();
            updateSelectedCount();
            checkSubmitButton();

            selectElement.val(null).trigger('change');

            setTimeout(function() {
                var lastInput = document.querySelector('.quantity-input:last-child');
                if (lastInput) {
                    lastInput.focus();
                    lastInput.select();
                }
            }, 100);
        });

        // ===== 5. حذف منتج =====
        function removeProduct(productId) {
            selectedProducts = selectedProducts.filter(function(p) {
                return p.id !== productId;
            });

            updateTable();
            updateSelect2();
            updateSelectedCount();
            checkSubmitButton();
        }

        // ===== 6. تحديث الجدول =====
        function updateTable() {
            var table = document.getElementById('DataTable');
            var tbody = document.getElementById('products-body');

            if (selectedProducts.length === 0) {
                table.classList.add('d-none');
                tbody.innerHTML = '';
                document.getElementById('totalItemsCount').textContent = '0';
                return;
            }

            var rows = selectedProducts.map(function(product, index) {
                var barcodeText = '';
                if (product.barcodes) {
                    try {
                        var barcodes = typeof product.barcodes === 'string' ? JSON.parse(product.barcodes) : product.barcodes;
                        if (Array.isArray(barcodes) && barcodes.length > 0) {
                            barcodeText = ' <span class="badge bg-secondary" style="font-size:0.65rem;">' + barcodes[0] + '</span>';
                        }
                    } catch (e) {}
                }

                return `
                    <tr data-product-id="${product.id}" class="table-row" style="transition: all 0.2s ease;">
                        <td class="align-middle"><span class="badge bg-secondary rounded-pill px-3 py-2">${index + 1}</span></td>
                        <td class="text-end align-middle fw-bold">
                            ${product.name}
                            ${barcodeText}
                        </td>
                        <td class="align-middle"><span class="badge bg-info text-dark px-3 py-2">${product.unit}</span></td>
                        <td class="align-middle">
                            <div class="input-group" style="max-width: 280px; margin: 0 auto;">
                                <input type="hidden" name="product_ids[]" value="${product.id}">
                                <input type="number" name="quantities[]" class="form-control quantity-input text-center" 
                                       min="0.001" step="0.001" value="${product.quantity || ''}" 
                                       data-product-id="${product.id}" 
                                       placeholder="0.000" required
                                       style="border-radius: 8px 0 0 8px; border: 2px solid #e2e8f0; font-weight: 600; font-size: 1.1rem;">
                                <span class="input-group-text" style="border-radius: 0 8px 8px 0; border: 2px solid #e2e8f0; border-left: none; background: #f8fafc; font-weight: 600;">${product.unit}</span>
                            </div>
                        </td>
                        <td class="align-middle">
                            <button type="button" class="btn btn-danger btn-sm rounded-circle remove-product" 
                                    data-product-id="${product.id}"
                                    title="حذف المنتج"
                                    style="width: 36px; height: 36px; padding: 0; display: flex; align-items: center; justify-content: center; background: #fee2e2; border: none; color: #dc2626; transition: all 0.2s ease;">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.innerHTML = rows;
            table.classList.remove('d-none');
            document.getElementById('totalItemsCount').textContent = selectedProducts.length;

            document.querySelectorAll('.quantity-input').forEach(function(input) {
                input.addEventListener('input', function() {
                    var productId = parseInt(this.dataset.productId);
                    var product = selectedProducts.find(function(p) {
                        return p.id === productId;
                    });
                    if (product) {
                        product.quantity = parseFloat(this.value) || 0;
                    }
                    checkSubmitButton();
                });
            });

            document.querySelectorAll('.remove-product').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var productId = parseInt(this.dataset.productId);
                    removeProduct(productId);
                });
            });
        }

        // ===== 7. تحديث عدد المختار =====
        function updateSelectedCount() {
            document.getElementById('selectedCountNumber').textContent = selectedProducts.length;
        }

        // ===== 8. التحقق من زر الحفظ =====
        function checkSubmitButton() {
            var hasValidQuantity = selectedProducts.some(function(p) {
                return p.quantity > 0;
            });

            document.getElementById('submitBtn').disabled = !(selectedProducts.length > 0 && hasValidQuantity);
        }

        // ===== 9. ربط أحداث =====
        document.getElementById('category').addEventListener('change', function() {
            var unitId = document.getElementById('project_unit_id').value;
            if (unitId) {
                document.getElementById('project_unit_id').dispatchEvent(new Event('change'));
            }
        });

        // ===== 10. التحقق قبل الإرسال =====
        document.getElementById('initialBalanceForm').addEventListener('submit', function(event) {
            var hasValidQuantity = selectedProducts.some(function(p) {
                return p.quantity > 0;
            });

            if (selectedProducts.length === 0) {
                event.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'تنبيه',
                    text: 'الرجاء اختيار منتج واحد على الأقل!',
                    confirmButtonColor: '#2563eb'
                });
                return false;
            }

            if (!hasValidQuantity) {
                event.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ',
                    text: 'جميع الكميات يجب أن تكون أكبر من صفر!',
                    confirmButtonColor: '#dc2626'
                });
                return false;
            }

            var confirmMessage = "📦 <b>تأكيد إضافة رصيد أول المدة</b><br><br>";
            confirmMessage += "المخزن: <b>" + document.getElementById('warehouse_id').selectedOptions[0].text + "</b><br>";
            confirmMessage += "الوحدة: <b>" + document.getElementById('project_unit_id').selectedOptions[0].text + "</b><br><br>";
            confirmMessage += "المنتجات:<br>";
            selectedProducts.forEach(function(p) {
                confirmMessage += "• " + p.name + " → <b>" + p.quantity + "</b> " + p.unit + "<br>";
            });

            Swal.fire({
                icon: 'question',
                title: 'تأكيد الإضافة',
                html: confirmMessage,
                showCancelButton: true,
                confirmButtonColor: '#22c55e',
                cancelButtonColor: '#ef4444',
                confirmButtonText: 'نعم، تأكيد',
                cancelButtonText: 'إلغاء',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('initialBalanceForm').submit();
                }
            });

            event.preventDefault();
        });

        // ===== 11. تحميل أولي =====
        document.addEventListener('DOMContentLoaded', function() {
            initSelect2([]);
            var warehouseSelect = document.getElementById('warehouse_id');
            if (warehouseSelect.value) {
                warehouseSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>

    <style>
        /* ===== تحسينات Select2 ===== */
        .select2-container--default .select2-selection--single {
            height: 48px !important;
            border-radius: 10px !important;
            border: 2px solid #e2e8f0 !important;
            transition: all 0.3s ease;
            background: #fff !important;
        }
        .select2-container--default .select2-selection--single:hover {
            border-color: #2563eb !important;
        }
        .select2-container--default .select2-selection--single:focus-within {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 46px !important;
            font-size: 1rem !important;
            padding-right: 1.5rem !important;
            color: #0f172a !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 46px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #94a3b8 !important;
        }
        .select2-dropdown {
            border-radius: 10px !important;
            border: 2px solid #e2e8f0 !important;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08) !important;
            overflow: hidden !important;
        }
        .select2-results__option {
            padding: 10px 16px !important;
            font-size: 0.95rem !important;
            border-bottom: 1px solid #f1f3f5 !important;
        }
        .select2-results__option:last-child {
            border-bottom: none !important;
        }
        .select2-results__option--highlighted {
            background: #eff6ff !important;
            color: #0f172a !important;
        }
        .select2-container--default .select2-results__option--selected {
            background: #dbeafe !important;
            color: #1e40af !important;
        }
        .select2-search__field {
            border-radius: 8px !important;
            border: 2px solid #e2e8f0 !important;
            padding: 8px 12px !important;
            font-size: 0.95rem !important;
        }
        .select2-search__field:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important;
        }

        /* ===== تحسينات الجدول ===== */
        .table-row:hover {
            background-color: #f1f5f9 !important;
        }
        .table-row td {
            vertical-align: middle !important;
            padding: 12px 8px !important;
        }
        .quantity-input {
            border-radius: 8px 0 0 8px !important;
            font-weight: 600 !important;
            font-size: 1.1rem !important;
            height: 42px !important;
        }
        .quantity-input:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important;
            z-index: 2;
        }
        .input-group-text {
            background: #f8fafc !important;
            font-weight: 600 !important;
            color: #475569 !important;
            height: 42px !important;
        }

        /* ===== تحسينات الأزرار ===== */
        .btn {
            border-radius: 10px !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
        }
        .btn:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12) !important;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2563eb, #1d4ed8) !important;
            border: none !important;
            color: #fff !important;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af) !important;
        }
        .btn-success {
            background: linear-gradient(135deg, #22c55e, #16a34a) !important;
            border: none !important;
            color: #fff !important;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #16a34a, #15803d) !important;
        }
        .btn-success:disabled {
            background: #94a3b8 !important;
            transform: none !important;
            box-shadow: none !important;
        }
        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626) !important;
            border: none !important;
            color: #fff !important;
        }
        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c) !important;
        }

        /* ===== تحسينات البادجات ===== */
        .badge {
            border-radius: 30px !important;
            padding: 0.4rem 0.8rem !important;
            font-size: 0.8rem !important;
        }

        /* ===== تحسينات الحقول ===== */
        .form-control, .form-select {
            border-radius: 10px !important;
            border: 2px solid #e2e8f0 !important;
            transition: all 0.3s ease !important;
        }
        .form-control:focus, .form-select:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1) !important;
        }
        .form-control:disabled, .form-select:disabled {
            background: #f1f5f9 !important;
            cursor: not-allowed !important;
        }

        /* ===== تحسينات الكارد ===== */
        .card {
            border-radius: 16px !important;
            overflow: hidden !important;
            border: none !important;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.06) !important;
        }
        .card-body {
            padding: 2rem !important;
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .card-body {
                padding: 1rem !important;
            }
            .table-responsive {
                font-size: 0.85rem !important;
            }
            
            .input-group .quantity-input {
                font-size: 0.95rem !important;
            }
            .bg-white.p-3 {
                padding: 0.8rem !important;
            }
        }
    </style>
@endsection