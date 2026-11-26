@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="col-lg-12 mx-auto">
            <div class="card shadow-lg border-0">
                <!-- Header -->
                <div class="card-header bg-gradient-primary text-white text-center py-4">
                    <h3 class="mb-0">
                        <i class="fas fa-exchange-alt me-2"></i>
                        نقل المنتجات (مختلط - مخزن + وحدة)
                    </h3>
                    <p class="mb-0 mt-2 opacity-75">
                        <i class="fas fa-info-circle me-1"></i>
                        إنشاء إذن تحويل جديد بين المخازن والوحدات
                    </p>
                </div>
                
                <div class="card-body p-4" id="container">
                    <form action="{{ route('warehouse_transfers.store') }}" method="POST" id="transferForm">
                        @csrf
                        
                        <!-- بيانات السيارة -->
                        <div class="card mb-4 border-0 shadow-sm">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-truck text-primary me-2"></i>
                                    بيانات النقل والشحن
                                </h5>
                                <button type="button" id="show_driver_fields" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-plus-circle me-1"></i> إضافة البيانات
                                </button>
                            </div>
                            
                            <div id="driver_fields" class="card-body bg-light-subtle d-none animate__animated animate__fadeIn">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="input-group">
                                            <span class="input-group-text bg-primary text-white">
                                                <i class="fas fa-user"></i>
                                            </span>
                                            <input type="text" name="driver_name" id="driver_name" 
                                                class="form-control" placeholder="اسم السائق">
                                        </div>
                                        <small class="form-text text-muted ms-2">اسم سائق المركبة</small>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="input-group">
                                            <span class="input-group-text bg-info text-white">
                                                <i class="fas fa-id-card"></i>
                                            </span>
                                            <input type="text" name="driver_id" id="driver_id" 
                                                class="form-control" placeholder="رقم هوية السائق">
                                        </div>
                                        <small class="form-text text-muted ms-2">رقم الهوية أو الرخصة</small>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="input-group">
                                            <span class="input-group-text bg-success text-white">
                                                <i class="fas fa-car"></i>
                                            </span>
                                            <input type="text" name="driver_num" id="driver_num" 
                                                class="form-control" placeholder="رقم المركبة">
                                        </div>
                                        <small class="form-text text-muted ms-2">رقم اللوحة المعدنية</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- قسم المصدر -->
                        <div class="card mb-4 border-0 shadow-sm">
                            <div class="card-header bg-danger text-white d-flex align-items-center">
                                <div class="me-3 bg-white text-danger p-2 rounded-circle">
                                    <i class="fas fa-arrow-up fa-lg"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">المصدر (سيتم الخصم منه)</h5>
                                    <p class="mb-0 opacity-75 small">اختر المخزن والوحدة المراد النقل منها</p>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select id="from_warehouse_id" class="form-select select2" required>
                                                <option value=""></option>
                                                @foreach ($warehouses as $warehouse)
                                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                                @endforeach
                                            </select>
                                            <label for="from_warehouse_id">
                                                <i class="fas fa-warehouse me-2"></i>
                                                المخزن المصدر
                                                <span class="text-danger">*</span>
                                            </label>
                                        </div>
                                        <input type="hidden" name="from_warehouse_id" id="from_warehouse_hidden">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select name="from_project_unit_id" id="from_project_unit_id" 
                                                    class="form-select select2" required disabled>
                                                <option value=""></option>
                                            </select>
                                            <label for="from_project_unit_id">
                                                <i class="fas fa-cube me-2"></i>
                                                الوحدة المصدر
                                                <span class="text-danger">*</span>
                                            </label>
                                        </div>
                                        <div class="form-text d-flex align-items-center mt-2">
                                            <i class="fas fa-info-circle text-info me-2"></i>
                                            يجب تحديد الوحدة داخل المخزن المصدر
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- قسم الهدف -->
                        <div class="card mb-4 border-0 shadow-sm">
                            <div class="card-header bg-success text-white d-flex align-items-center">
                                <div class="me-3 bg-white text-success p-2 rounded-circle">
                                    <i class="fas fa-arrow-down fa-lg"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">الهدف (سيتم الإضافة له)</h5>
                                    <p class="mb-0 opacity-75 small">اختر المخزن والوحدة المراد النقل إليها</p>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select name="to_warehouse_id" id="to_warehouse_id" 
                                                    class="form-select select2" required>
                                                <option value=""></option>
                                                @foreach ($allWarehouses as $warehouse)
                                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                                @endforeach
                                            </select>
                                            <label for="to_warehouse_id">
                                                <i class="fas fa-warehouse me-2"></i>
                                                المخزن الهدف
                                                <span class="text-danger">*</span>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <select name="to_project_unit_id" id="to_project_unit_id" 
                                                    class="form-select select2" required disabled>
                                                <option value=""></option>
                                            </select>
                                            <label for="to_project_unit_id">
                                                <i class="fas fa-cube me-2"></i>
                                                الوحدة الهدف
                                                <span class="text-danger">*</span>
                                            </label>
                                        </div>
                                        <div class="form-text d-flex align-items-center mt-2">
                                            <i class="fas fa-info-circle text-info me-2"></i>
                                            يجب تحديد الوحدة داخل المخزن الهدف
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- قسم المنتجات -->
                        <div id="products_section" style="display: none;">
                            <div class="card mb-4 border-0 shadow-sm">
                                <div class="card-header bg-info text-white d-flex align-items-center">
                                    <div class="me-3 bg-white text-info p-2 rounded-circle">
                                        <i class="fas fa-boxes fa-lg"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-0">المنتجات المراد نقلها</h5>
                                        <p class="mb-0 opacity-75 small">اختر المنتجات والكميات المطلوبة</p>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- أزرار الإضافة السريعة -->
                                    <div class="d-flex justify-content-between mb-3">
                                        <button type="button" class="btn btn-outline-success" id="add_row_top" disabled>
                                            <i class="fas fa-plus-circle me-2"></i>
                                            إضافة صنف جديد
                                        </button>
                                    </div>

                                    <!-- جدول الأصناف -->
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-success">
                                                <tr>
                                                    <th class="text-center" style="width:35%;">
                                                        <i class="fas fa-box me-1"></i>الصنف
                                                    </th>
                                                    <th class="text-center" style="width:20%;">
                                                        <i class="fas fa-database me-1"></i>المتاح
                                                    </th>
                                                    <th class="text-center" style="width:20%;">
                                                        <i class="fas fa-balance-scale me-1"></i>الكمية
                                                    </th>
                                                    <th class="text-center" style="width:20%;">
                                                        <i class="fas fa-barcode me-1"></i>رقم الدفعة
                                                    </th>
                                                    <th class="text-center" style="width:5%;">
                                                        <i class="fas fa-cog me-1"></i>إجراء
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody id="products_table">
                                                <!-- الصف الأول -->
                                                <tr class="table-row">
                                                    <td>
                                                        <div class="form-floating">
                                                            <select name="products[0][product_id]"
                                                                class="form-select select2 product-select" required>
                                                                <option value=""></option>
                                                            </select>
                                                            <label>اختر الصنف</label>
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="stock-display">
                                                            <span class="badge bg-danger-subtle text-danger p-3 stock-value fs-6">-</span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="input-group">
                                                            <input type="number" name="products[0][quantity]"
                                                                class="form-control quantity-input" 
                                                                required min="0.001" step="0.001" 
                                                                placeholder="0.000">
                                                            <span class="input-group-text bg-light unit-display">
                                                                وحدة
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="input-group">
                                                            <span class="input-group-text bg-light">
                                                                <i class="fas fa-tag"></i>
                                                            </span>
                                                            <input type="text" name="products[0][batch_number]"
                                                                class="form-control" placeholder="اختياري">
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-danger btn-sm remove-row" 
                                                                disabled title="إزالة السطر">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <!-- التحذيرات -->
                                    <div id="balance_warning" class="alert alert-warning d-none animate__animated animate__shakeX">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                            <div>
                                                <h6 class="alert-heading mb-1">تحذير!</h6>
                                                <span id="warning_text"></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- أزرار التحكم -->
                                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                        <button type="button" class="btn btn-success px-4" id="add_row_bottom" disabled>
                                            <i class="fas fa-plus-circle me-2"></i>
                                            إضافة صنف جديد
                                        </button>
                                        
                                        <div class="d-flex gap-3">
                                            <button type="reset" class="btn btn-outline-secondary">
                                                <i class="fas fa-redo me-2"></i>إعادة تعيين
                                            </button>
                                            <button type="submit" class="btn btn-primary px-5" id="submit_btn" disabled>
                                                <i class="fas fa-check-circle me-2"></i>
                                                تأكيد وإنشاء طلب التحويل
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- الملاحظات -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">
                                    <i class="fas fa-sticky-note text-primary me-2"></i>
                                    ملاحظات إضافية
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="form-floating">
                                    <textarea name="notes" id="notes" class="form-control" 
                                              style="height: 100px" 
                                              placeholder="أي ملاحظات إضافية..."></textarea>
                                    <label for="notes">
                                        <i class="fas fa-comment-alt me-2"></i>
                                        اكتب أي ملاحظات إضافية هنا (اختياري)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        let availableProducts = [];
        let rowIndex = 1;
        
        // إعداد Select2
        $('.select2').select2({
            theme: 'bootstrap-5',
            placeholder: "اختر من القائمة",
            allowClear: true,
            width: '100%'
        });
        
        // بيانات السيارة
        $('#show_driver_fields').click(function() {
            $('#driver_fields').toggleClass('d-none');
            let icon = $(this).find('i');
            if ($('#driver_fields').hasClass('d-none')) {
                icon.removeClass('fa-minus-circle').addClass('fa-plus-circle');
            } else {
                icon.removeClass('fa-plus-circle').addClass('fa-minus-circle');
            }
        });
        
        // عند اختيار المخزن المصدر
        $('#from_warehouse_id').change(function() {
            let warehouseId = $(this).val();
            $('#from_warehouse_hidden').val(warehouseId);
            
            if (warehouseId) {
                $('#from_project_unit_id').prop('disabled', false);
                
                $.ajax({
                    url: "{{ route('warehouse_transfers.get_units') }}",
                    type: "GET",
                    data: { 
                        warehouse_id: warehouseId 
                    },
                    beforeSend: function() {
                        $('#from_project_unit_id').html('<option value="">جاري التحميل...</option>');
                    },
                    success: function(data) {
                        let select = $('#from_project_unit_id');
                        select.empty();
                        select.append('<option value=""></option>');
                        $.each(data, function(index, unit) {
                            select.append('<option value="' + unit.id + '">' + unit.unit_name + '</option>');
                        });
                        select.trigger('change');
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'خطأ',
                            text: 'حدث خطأ أثناء جلب الوحدات'
                        });
                    }
                });
            } else {
                $('#from_project_unit_id').prop('disabled', true).val('').trigger('change');
            }
            
            checkFormCompletion();
        });
        
        // عند اختيار المخزن الهدف
        $('#to_warehouse_id').change(function() {
            let warehouseId = $(this).val();
            
            if (warehouseId) {
                $('#to_project_unit_id').prop('disabled', false);
                loadUnits(warehouseId, '#to_project_unit_id');
            } else {
                $('#to_project_unit_id').prop('disabled', true).val('').trigger('change');
            }
            
            checkFormCompletion();
        });
        
        // دالة جلب الوحدات
        function loadUnits(warehouseId, selectId) {
            $.ajax({
                url: "{{ route('warehouse_transfers.get_units') }}",
                type: "GET",
                data: { warehouse_id: warehouseId },
                beforeSend: function() {
                    $(selectId).html('<option value="">جاري التحميل...</option>');
                },
                success: function(data) {
                    let select = $(selectId);
                    select.empty();
                    select.append('<option value=""></option>');
                    $.each(data, function(index, unit) {
                        select.append('<option value="' + unit.id + '">' + unit.unit_name + '</option>');
                    });
                    select.trigger('change');
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ',
                        text: 'حدث خطأ أثناء جلب الوحدات'
                    });
                }
            });
        }
        // عند اختيار الوحدة المصدر
$('#from_project_unit_id').on('change', function() {
    checkFormCompletion();
});

// عند اختيار الوحدة الهدف
$('#to_project_unit_id').on('change', function() {
    checkFormCompletion();
});
        
        // التحقق من اكتمال البيانات
        function checkFormCompletion() {
            let fromWarehouse = $('#from_warehouse_hidden').val();
            let fromUnit = $('#from_project_unit_id').val();
            let toWarehouse = $('#to_warehouse_id').val();
            let toUnit = $('#to_project_unit_id').val();
            
            console.log('بيانات النموذج:', {fromWarehouse, fromUnit, toWarehouse, toUnit});
            
            if (fromWarehouse && fromUnit && toWarehouse && toUnit) {
                if (fromWarehouse == toWarehouse && fromUnit == toUnit) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'تنبيه',
                        text: 'لا يمكن اختيار نفس المصدر والهدف!',
                        confirmButtonColor: '#3085d6'
                    });
                    $('#products_section').hide();
                    return;
                }
                
                $('#products_section').show();
                loadAvailableProducts(fromWarehouse, fromUnit);
            } else {
                $('#products_section').hide();
            }
        }
        
        // جلب المنتجات المتاحة
        function loadAvailableProducts(warehouseId, projectUnitId) {
            $.ajax({
                url: "{{ route('warehouse_transfers.get_available_products') }}",
                type: "GET",
                data: {
                    warehouse_id: warehouseId,
                    project_unit_id: projectUnitId
                },
                beforeSend: function() {
                    $('.product-select').prop('disabled', true);
                    $('#add_row_top, #add_row_bottom, #quick_add').prop('disabled', true);
                    $('.product-select').html('<option value="">جاري تحميل المنتجات...</option>');
                },
                success: function(data) {
                    console.log('المنتجات المتاحة:', data);
                    availableProducts = data;
                    
                    $('.product-select').each(function() {
                        let select = $(this);
                        select.empty();
                        select.append('<option value=""></option>');
                        $.each(availableProducts, function(index, product) {
                            select.append('<option value="' + product.id + '" data-available="' + product.available + '">' + 
                                product.name + ' (متاح: ' + product.formatted_available + ' ' + product.unit + ')' +
                                '</option>');
                        });
                        select.prop('disabled', false);
                        select.trigger('change');
                    });
                    
                    // تفعيل أزرار الإضافة
                    $('#add_row_top').prop('disabled', false);
                    $('#add_row_bottom').prop('disabled', false);
                    $('#quick_add').prop('disabled', false);
                    $('#submit_btn').prop('disabled', false);
                    $('.remove-row:first').prop('disabled', false);
                    
                    // إظهار رسالة نجاح
                    if (availableProducts.length > 0) {
                        Swal.fire({
                            icon: 'success',
                            title: 'تم التحميل!',
                            text: 'تم تحميل ' + availableProducts.length + ' منتج متاح',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'info',
                            title: 'لا توجد منتجات',
                            text: 'لا توجد منتجات متاحة في هذا المصدر',
                            confirmButtonColor: '#3085d6'
                        });
                    }
                },
                error: function(xhr) {
                    console.error('خطأ في جلب المنتجات:', xhr);
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ',
                        text: 'حدث خطأ أثناء جلب المنتجات المتاحة'
                    });
                }
            });
        }
        
        // عند اختيار منتج
        $(document).on('change', '.product-select', function() {
            let selectedProduct = $(this).val();
            let row = $(this).closest('tr');
            let stockTd = row.find('.stock-value');
            let selectedOption = $(this).find('option:selected');
            
            if (selectedProduct) {
                let available = selectedOption.data('available') || 0;
                let unit = availableProducts.find(p => p.id == selectedProduct)?.unit || '';
                stockTd.text(available);
                stockTd.data('available', available);
                row.find('.unit-display').text(unit);
            } else {
                stockTd.text('-');
                stockTd.removeData('available');
                row.find('.unit-display').text('وحدة');
            }
            
            // منع التكرار
            let duplicateFound = false;
            $('.product-select').not(this).each(function() {
                if ($(this).val() == selectedProduct && selectedProduct != "") {
                    duplicateFound = true;
                    return false;
                }
            });
            
            if (duplicateFound) {
                Swal.fire({
                    icon: 'warning',
                    title: 'تنبيه',
                    text: 'هذا الصنف تم اختياره بالفعل في هذه الفاتورة!',
                    confirmButtonColor: '#3085d6'
                });
                $(this).val("").trigger('change');
                stockTd.text('-');
            }
        });
        
        // التحقق من الكمية
        $(document).on('input', '.quantity-input', function() {
            let qty = parseFloat($(this).val()) || 0;
            let row = $(this).closest('tr');
            let stockTd = row.find('.stock-value');
            let available = parseFloat(stockTd.data('available')) || 0;
            
            if (qty > available + 0.001) {
                showBalanceWarning('الكمية المدخلة (' + qty + ') أكبر من الرصيد المتاح (' + available + ')');
                $(this).val(available > 0 ? available : '');
            } else if (qty > 0) {
                hideBalanceWarning();
            }
        });
        
        // دالة إضافة صف جديد
        function addNewRow() {
            let optionsHtml = '<option value=""></option>';
            $.each(availableProducts, function(index, product) {
                optionsHtml += '<option value="' + product.id + '" data-available="' + product.available + '">' + 
                    product.name + ' (متاح: ' + product.formatted_available + ' ' + product.unit + ')' +
                    '</option>';
            });
            
            let newRow = `
                <tr class="table-row animate__animated animate__fadeIn">
                    <td>
                        <div class="form-floating">
                            <select name="products[${rowIndex}][product_id]" class="form-select select2 product-select" required>
                                ${optionsHtml}
                            </select>
                            <label>اختر الصنف</label>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="stock-display">
                            <span class="badge bg-danger-subtle text-danger p-3 stock-value fs-6">-</span>
                        </div>
                    </td>
                    <td>
                        <div class="input-group">
                            <input type="number" name="products[${rowIndex}][quantity]"
                                class="form-control quantity-input" 
                                required min="0.001" step="0.001" 
                                placeholder="0.000">
                            <span class="input-group-text bg-light unit-display">
                                وحدة
                            </span>
                        </div>
                    </td>
                    <td>
                        <div class="input-group">
                            <span class="input-group-text bg-light">
                                <i class="fas fa-tag"></i>
                            </span>
                            <input type="text" name="products[${rowIndex}][batch_number]"
                                class="form-control" placeholder="اختياري">
                        </div>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm remove-row" title="إزالة السطر">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            
            $('#products_table').append(newRow);
            $('.select2').select2();
            rowIndex++;
        }
        
        // ربط أزرار الإضافة
        $('#add_row_top').click(addNewRow);
        $('#add_row_bottom').click(addNewRow);
        
        // زر الإضافة السريعة
        $('#quick_add').click(function() {
            addNewRow();
            // تحريك الصفحة للصف المضاف حديثاً
            $('html, body').animate({
                scrollTop: $('#products_table tr:last').offset().top - 100
            }, 500);
        });
        
        // حذف صف
        $(document).on('click', '.remove-row', function() {
            if ($('#products_table tr').length > 1) {
                let row = $(this).closest('tr');
                row.addClass('animate__animated animate__fadeOut').delay(300).queue(function() {
                    $(this).remove();
                });
            }
        });
        
        // عرض تحذير
        function showBalanceWarning(message) {
            $('#warning_text').text(message);
            $('#balance_warning').removeClass('d-none');
        }
        
        // إخفاء تحذير
        function hideBalanceWarning() {
            $('#balance_warning').addClass('d-none');
        }
        
        // التحقق قبل الإرسال
        $('#transferForm').submit(function(e) {
            let hasError = false;
            let errorMessages = [];
            let errorDetails = '';
            
            // التحقق من وجود منتجات على الأقل
            if ($('#products_table tr').length === 0) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ',
                    text: 'يجب إضافة منتج واحد على الأقل',
                    confirmButtonColor: '#d33'
                });
                return;
            }
            
            // التحقق من صحة الكميات
            $('#products_table tr').each(function() {
                let productSelect = $(this).find('.product-select');
                let quantityInput = $(this).find('.quantity-input');
                let available = parseFloat($(this).find('.stock-value').data('available')) || 0;
                let qty = parseFloat(quantityInput.val()) || 0;
                
                if (productSelect.val() && qty > available + 0.001) {
                    hasError = true;
                    let productName = productSelect.find('option:selected').text().split(' (')[0];
                    errorDetails += `• ${productName}: الكمية (${qty}) > المتاح (${available})\n`;
                }
                
                // التحقق من إدخال كمية
                if (productSelect.val() && (!qty || qty <= 0)) {
                    hasError = true;
                    let productName = productSelect.find('option:selected').text().split(' (')[0];
                    errorDetails += `• ${productName}: يجب إدخال كمية صحيحة\n`;
                }
            });
            
            if (hasError) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ في البيانات',
                    html: `<div class="text-start">
                        <h6>يوجد أخطاء في البيانات المدخلة:</h6>
                        <pre class="bg-light p-3 rounded text-danger">${errorDetails}</pre>
                    </div>`,
                    confirmButtonText: 'تصحيح الأخطاء',
                    confirmButtonColor: '#d33'
                });
            }
        });
        
        // إعادة تعيين النموذج
        $('button[type="reset"]').click(function() {
            Swal.fire({
                title: 'هل أنت متأكد؟',
                text: "سيتم مسح جميع البيانات المدخلة!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'نعم، مسح الكل',
                cancelButtonText: 'إلغاء'
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#transferForm')[0].reset();
                    $('#products_table').html(`
                        <tr class="table-row">
                            <td>
                                <div class="form-floating">
                                    <select name="products[0][product_id]"
                                        class="form-select select2 product-select" required>
                                        <option value=""></option>
                                    </select>
                                    <label>اختر الصنف</label>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="stock-display">
                                    <span class="badge bg-danger-subtle text-danger p-3 stock-value fs-6">-</span>
                                </div>
                            </td>
                            <td>
                                <div class="input-group">
                                    <input type="number" name="products[0][quantity]"
                                        class="form-control quantity-input" 
                                        required min="0.001" step="0.001" 
                                        placeholder="0.000">
                                    <span class="input-group-text bg-light unit-display">
                                        وحدة
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="fas fa-tag"></i>
                                    </span>
                                    <input type="text" name="products[0][batch_number]"
                                        class="form-control" placeholder="اختياري">
                                </div>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-sm remove-row" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `);
                    $('#products_section').hide();
                    $('.select2').select2();
                    rowIndex = 1;
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'تم المسح!',
                        text: 'تم مسح جميع البيانات بنجاح',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            });
        });
    });
    </script>
    
    <style>
        .card-header {
            border-bottom: none;
        }
        .form-floating > .form-select {
            padding-top: 1.625rem;
            padding-bottom: 0.625rem;
        }
        .stock-display {
            min-width: 100px;
        }
        .table-row {
            transition: all 0.3s ease;
        }
        .table-row:hover {
            background-color: rgba(0,123,255,0.05);
        }
        .input-group-text {
            min-width: 60px;
            justify-content: center;
        }
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 58px;
            display: flex;
            align-items: center;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: 1.5;
        }
        .form-floating > label {
            padding: 1rem 0.75rem;
        }
        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .bg-light-subtle {
            background-color: rgba(248,249,250,0.8);
        }
        .rounded-circle {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
@endsection