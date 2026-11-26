@extends('layouts.app')

@section('title', 'مرتجع مباشر - بسيط')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="fas fa-hand-holding me-2"></i> مرتجع مباشر</h4>
                    <small>إرجاع أصناف وربطها بوحدة مشروع (بدون إذن صرف)</small>
                </div>

                <div class="card-body">
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <form method="POST" action="{{ route('project-dispatch-returns.store-direct-simple') }}" id="returnForm">
                        @csrf

                        {{-- المخزن --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">المخزن <span class="text-danger">*</span></label>
                            <select name="warehouse_id" id="warehouse_id" class="form-select @error('warehouse_id') is-invalid @enderror" required>
                                <option value="">-- اختر المخزن --</option>
                                @foreach($userWarehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('warehouse_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- وحدة المشروع --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">وحدة المشروع <span class="text-danger">*</span></label>
                            <select name="project_unit_id" id="project_unit_id" class="form-select @error('project_unit_id') is-invalid @enderror" required>
                                <option value="">-- اختر وحدة المشروع --</option>
                                @foreach($allUnits as $unit)
                                    <option value="{{ $unit->id }}"
                                        data-warehouse-id="{{ $unit->warehouse_id }}"
                                        {{ old('project_unit_id') == $unit->id ? 'selected' : '' }}>
                                        {{ $unit->warehouse->name ?? '' }} - {{ $unit->unit_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_unit_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- التاريخ --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">تاريخ المرتجع <span class="text-danger">*</span></label>
                            <input type="date" name="return_date" class="form-control @error('return_date') is-invalid @enderror" 
                                   value="{{ old('return_date', date('Y-m-d')) }}" required>
                            @error('return_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- سبب المرتجع --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">سبب المرتجع <span class="text-danger">*</span></label>
                            <select name="return_reason" class="form-select @error('return_reason') is-invalid @enderror" required>
                                <option value="">-- اختر السبب --</option>
                                <option value="إرجاع عينات" {{ old('return_reason') == 'إرجاع عينات' ? 'selected' : '' }}>إرجاع عينات</option>
                                <option value="إرجاع هدايا" {{ old('return_reason') == 'إرجاع هدايا' ? 'selected' : '' }}>إرجاع هدايا</option>
                                <option value="تصحيح رصيد" {{ old('return_reason') == 'تصحيح رصيد' ? 'selected' : '' }}>تصحيح رصيد</option>
                                <option value="إرجاع استثنائي" {{ old('return_reason') == 'إرجاع استثنائي' ? 'selected' : '' }}>إرجاع استثنائي</option>
                                <option value="أخرى" {{ old('return_reason') == 'أخرى' ? 'selected' : '' }}>أخرى</option>
                            </select>
                            @error('return_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr>

                        {{-- ========================================== --}}
                        {{-- ✅ الأصناف المتعددة مع Select2 --}}
                        {{-- ========================================== --}}

                        <div class="card border-success mb-3">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-boxes me-2"></i> الأصناف المرتجعة</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover" id="itemsTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="5%">#</th>
                                                <th width="35%">المنتج <span class="text-danger">*</span></th>
                                                <th width="20%">الكمية <span class="text-danger">*</span></th>
                                                <th width="20%">سعر الوحدة</th>
                                                <th width="15%">ملاحظات</th>
                                                <th width="5%">حذف</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {{-- الصف الأول --}}
                                            <tr>
                                                <td class="text-center">1</td>
                                                <td>
                                                    <select name="items[0][product_id]" class="form-select product-select" style="width:100%" required>
                                                        <option value="">-- اختر المنتج --</option>
                                                        @foreach($products as $product)
                                                            <option value="{{ $product->id }}" 
                                                                    data-barcode="{{ $product->barcode }}">
                                                                {{ $product->name }} 
                                                                @if($product->barcode) ({{ $product->barcode }}) @endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="number" name="items[0][quantity]" 
                                                           class="form-control" step="0.001" min="0.001" 
                                                           placeholder="الكمية" required>
                                                </td>
                                                <td>
                                                    <input type="number" name="items[0][unit_cost]" 
                                                           class="form-control" step="0.01" min="0" 
                                                           placeholder="سعر الوحدة (اختياري)">
                                                </td>
                                                <td>
                                                    <input type="text" name="items[0][notes]" 
                                                           class="form-control" placeholder="ملاحظات">
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-danger btn-sm remove-row" disabled>
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                {{-- أزرار التحكم --}}
                                <div class="d-flex gap-2 mt-3">
                                    <button type="button" class="btn btn-success btn-sm" id="addRow">
                                        <i class="fas fa-plus me-1"></i> إضافة صنف
                                    </button>
                                    <button type="button" class="btn btn-warning btn-sm" id="addFiveRows">
                                        <i class="fas fa-plus-circle me-1"></i> إضافة 5 أصناف
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- ملخص الأصناف --}}
                        <div class="alert alert-info">
                            <strong>عدد الأصناف:</strong> <span id="itemCount">1</span>
                            &nbsp;|&nbsp;
                            <strong>إجمالي الكميات:</strong> <span id="totalQuantity">0</span>
                        </div>

                        {{-- ملاحظات عامة --}}
                        <div class="mb-3">
                            <label class="form-label fw-bold">ملاحظات عامة</label>
                            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" 
                                      rows="2" placeholder="أي ملاحظات إضافية...">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- زر الحفظ --}}
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center mt-4">
                            <button type="submit" class="btn btn-success btn-lg px-5">
                                <i class="fas fa-save me-2"></i> حفظ المرتجع
                            </button>
                            <a href="{{ route('project-dispatch-returns.index') }}" class="btn btn-secondary btn-lg px-5">
                                <i class="fas fa-times me-2"></i> إلغاء
                            </a>
                        </div>

                    </form>
                </div>
            </div>

            {{-- معلومات توضيحية --}}
            <div class="card mt-3 border-info">
                <div class="card-body">
                    <h6><i class="fas fa-info-circle text-info me-2"></i> ماذا سيحدث؟</h6>
                    <ul class="mb-0">
                        <li>✅ <strong>رصيد المخزن</strong> سيزيد بكميات جميع الأصناف</li>
                        <li>✅ <strong>رصيد وحدة المشروع</strong> سيتحديث تلقائياً</li>
                        <li>✅ سيتم تسجيل <strong>حركة مخزنية</strong> لكل صنف</li>
                        <li>✅ سيظهر المرتجع في <strong>قائمة المرتجعات</strong> كمرتجع واحد</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- مكتبات Select2 --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    let rowIndex = 1;

    // ============================================
    // ✅ تهيئة Select2 للصنف الأول
    // ============================================
    function initSelect2(element) {
        element.select2({
            theme: 'bootstrap-5',
            dir: 'rtl',
            placeholder: 'ابحث بالاسم أو الباركود...',
            allowClear: true,
            width: '100%',
            // ✅ دالة عرض النتيجة مع الباركود
            templateResult: function(data) {
                if (!data.id) return data.text;
                
                var $result = $('<span></span>');
                var barcode = $(data.element).data('barcode');
                
                // عرض اسم المنتج
                $result.append('<span>' + data.text + '</span>');
                
                // عرض الباركود إذا موجود
                if (barcode) {
                    $result.append(' <span class="badge bg-info text-dark ms-2">📦 ' + barcode + '</span>');
                }
                
                return $result;
            },
            // ✅ دالة عرض الاختيار مع الباركود
            templateSelection: function(data) {
                if (!data.id) return data.text;
                
                var $selection = $('<span></span>');
                var barcode = $(data.element).data('barcode');
                
                $selection.append('<span>' + data.text + '</span>');
                
                if (barcode) {
                    $selection.append(' <small class="text-muted">(' + barcode + ')</small>');
                }
                
                return $selection;
            },
            // ✅ تفعيل البحث
            matcher: function(params, data) {
                // إذا لم يكن هناك بحث، عرض الكل
                if ($.trim(params.term) === '') {
                    return data;
                }

                var term = params.term.toLowerCase();
                var text = data.text.toLowerCase();
                var barcode = $(data.element).data('barcode') || '';

                // البحث في الاسم أو الباركود
                if (text.indexOf(term) > -1 || barcode.toLowerCase().indexOf(term) > -1) {
                    return data;
                }

                return null;
            }
        });
    }

    // ============================================
    // ✅ تهيئة جميع Select2
    // ============================================
    function initAllSelect2() {
        $('.product-select').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                initSelect2($(this));
            }
        });
    }

    // ============================================
    // ✅ تحديث الإحصائيات
    // ============================================
    function updateStats() {
        const rows = $('#itemsTable tbody tr');
        const count = rows.length;
        let totalQty = 0;

        rows.each(function() {
            const qty = parseFloat($(this).find('input[name$="[quantity]"]').val()) || 0;
            totalQty += qty;
        });

        $('#itemCount').text(count);
        $('#totalQuantity').text(totalQty.toFixed(3));

        if (count === 1) {
            $('.remove-row').prop('disabled', true);
        } else {
            $('.remove-row').prop('disabled', false);
        }
    }

    // ============================================
    // ✅ إضافة صف جديد
    // ============================================
    function addNewRow() {
        rowIndex++;
        const productOptions = `@foreach($products as $product)
            <option value="{{ $product->id }}" data-barcode="{{ $product->barcode }}">
                {{ $product->name }} 
                @if($product->barcode) ({{ $product->barcode }}) @endif
            </option>
        @endforeach`;

        const newRow = `
            <tr>
                <td class="text-center">${rowIndex}</td>
                <td>
                    <select name="items[${rowIndex}][product_id]" class="form-select product-select" style="width:100%" required>
                        <option value="">-- اختر المنتج --</option>
                        ${productOptions}
                    </select>
                </td>
                <td>
                    <input type="number" name="items[${rowIndex}][quantity]" 
                           class="form-control" step="0.001" min="0.001" 
                           placeholder="الكمية" required>
                </td>
                <td>
                    <input type="number" name="items[${rowIndex}][unit_cost]" 
                           class="form-control" step="0.01" min="0" 
                           placeholder="سعر الوحدة (اختياري)">
                </td>
                <td>
                    <input type="text" name="items[${rowIndex}][notes]" 
                           class="form-control" placeholder="ملاحظات">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-row">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#itemsTable tbody').append(newRow);
        
        // تهيئة Select2 للصف الجديد
        const newSelect = $('#itemsTable tbody tr:last .product-select');
        initSelect2(newSelect);
        
        updateStats();
    }

    // ============================================
    // ✅ الأحداث
    // ============================================
    
    // إضافة صف
    $('#addRow').click(function() {
        addNewRow();
    });

    // إضافة 5 صفوف
    $('#addFiveRows').click(function() {
        for (let i = 0; i < 5; i++) {
            addNewRow();
        }
    });

    // حذف صف
    $(document).on('click', '.remove-row', function() {
        if ($('#itemsTable tbody tr').length > 1) {
            const row = $(this).closest('tr');
            // تدمير Select2 قبل الحذف
            row.find('.product-select').select2('destroy');
            row.remove();
            
            // إعادة الترقيم
            $('#itemsTable tbody tr').each(function(index) {
                $(this).find('td:first').text(index + 1);
            });
            updateStats();
        }
    });

    // تحديث عند تغيير الكميات
    $(document).on('input change', 'input[name$="[quantity]"]', function() {
        updateStats();
    });

    // ============================================
    // ✅ التحقق قبل الإرسال
    // ============================================
    $('#returnForm').on('submit', function(e) {
        let hasError = false;
        let errorMsg = '';

        $('#itemsTable tbody tr').each(function(index) {
            const productId = $(this).find('.product-select').val();
            const quantity = $(this).find('input[name$="[quantity]"]').val();

            if (!productId) {
                hasError = true;
                errorMsg = `الصف ${index + 1}: يرجى اختيار منتج.`;
                return false;
            }

            if (!quantity || parseFloat(quantity) <= 0) {
                hasError = true;
                errorMsg = `الصف ${index + 1}: الكمية يجب أن تكون أكبر من صفر.`;
                return false;
            }
        });

        if (hasError) {
            e.preventDefault();
            alert(errorMsg);
        }
    });

    // ============================================
    // ✅ التهيئة عند التحميل
    // ============================================
    function filterDirectReturnUnits() {
        var warehouseId = String($('#warehouse_id').val() || '');
        var $unit = $('#project_unit_id');
        if (!$unit.length) {
            return;
        }
        var current = String($unit.val() || '');
        var stillValid = false;
        $unit.find('option').each(function() {
            var isPlaceholder = !this.value;
            var show = isPlaceholder || (warehouseId && String(this.getAttribute('data-warehouse-id')) === warehouseId);
            this.hidden = !show;
            this.disabled = !show;
            if (show && this.value && this.value === current) {
                stillValid = true;
            }
        });
        if (!stillValid) {
            $unit.val('');
        }
        $unit.trigger('change.select2');
    }

    $('#warehouse_id').on('change', filterDirectReturnUnits);
    initAllSelect2();
    filterDirectReturnUnits();
    updateStats();
});
</script>

{{-- تنسيق إضافي لتحسين المظهر --}}
<style>
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px;
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
    }
    
    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        padding-right: 10px;
        text-align: right;
    }
    
    .select2-results__option {
        padding: 8px 12px;
        text-align: right;
    }
    
    .select2-results__option--highlighted {
        background-color: #0d6efd !important;
        color: white !important;
    }
    
    .select2-container--bootstrap-5 .select2-dropdown {
        border-color: #ced4da;
    }
    
    .select2-search__field {
        text-align: right !important;
    }
</style>
@endsection