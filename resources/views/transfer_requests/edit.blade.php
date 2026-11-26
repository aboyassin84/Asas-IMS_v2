@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="card shadow-lg border-0">
        <div class="card-header bg-warning text-white py-3">
            <h4 class="mb-0 text-center">
                <i class="fas fa-edit"></i> تعديل طلب التحويل #{{ $request->request_number }}
            </h4>
        </div>
        <div class="card-body" id="container">
            <form action="{{ route('transfer-requests.update', $request->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row mb-4">
                     <div class="col-md-6">
                        <label class="form-label fw-bold">مخزن الاستلام</span></label>
                        <select name="to_warehouse_id" id="to_warehouse_id" class="form-select custom-select-lg" required disabled>
                            <option value="">سيتم تحديد مخزنك تلقائيًا</option>
                            @foreach($userWarehouses as $w)
                                <option value="{{ $w->id }}" {{ $w->id == $request->to_warehouse_id ? 'selected' : '' }}>
                                    {{ $w->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">مخزن الطلب</label>
                        <select name="from_warehouse_id" id="from_warehouse_id" class="form-select custom-select-lg" required>
                            <option value="">اختر المخزن المطلوب منه</option>
                            @foreach($allWarehouses as $w)
                                <option value="{{ $w->id }}" {{ $w->id == $request->from_warehouse_id ? 'selected' : '' }}>
                                    {{ $w->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                   
                </div>

                <div id="products_section" style="display: none;">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle" id="products_table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 5%;">#</th>
                                    <th>الصنف</th>
                                    <th class="text-center" style="width: 20%;">الرصيد في مخزن الطلب</th>
                                    <th class="text-center" style="width: 15%;">الكمية المطلوبة</th>
                                    <th class="text-center" style="width: 10%;">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- سيتم ملؤها ديناميكيًا -->
                            </tbody>
                        </table>
                    </div>
                    <button type="button" id="add_row" class="btn btn-success btn-sm mt-2">
                        <i class="fas fa-plus-circle"></i> إضافة صنف
                    </button>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-sm px-5">
                        <i class="fas fa-save"></i> تحديث الطلب
                    </button>
                    <a href="{{ route('transfer-requests.show', $request->id) }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> إلغاء
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
.custom-select-lg {
    font-size: 1rem !important;
    padding: 0.5rem 1rem !important;
    height: auto !important;
}
</style>

<script>
$(document).ready(function() {
    let rowIndex = 0;
    let availableProducts = [];
    let initialProducts = @json($request->products);
    let currentWarehouseId = $('#from_warehouse_id').val(); // ✅ احفظ القيمة عند التحميل

    function initSelect2(selector) {
        $(selector).not('.select2-hidden-accessible').select2({
            width: '100%',
            placeholder: "اختر صنف",
            allowClear: true
        });
    }

    function updateRowNumbers() {
        $('#products_table tbody tr').each(function(index) {
            $(this).find('.row-number').text(index + 1);
        });
    }

    // عند تغيير "مخزن الطلب"
    $('#from_warehouse_id').change(function() {
        let warehouseId = $(this).val();
        currentWarehouseId = warehouseId; // ✅ حدث القيمة
        if (warehouseId) {
            $.get("{{ route('transfer-requests.get-products') }}", { warehouse_id: warehouseId }, function(products) {
                availableProducts = products;
                $('#products_section').show();
                
                // ملء الصفوف الحالية
                $('#products_table tbody').empty();
                rowIndex = 0;
                initialProducts.forEach(item => {
                    addRow(item.product_id, item.quantity);
                });
            });
        } else {
            $('#products_section').hide();
            $('#products_table tbody').empty();
            rowIndex = 0;
        }
    });

    // عند اختيار صنف
    $(document).on('change', '.product-select', function() {
        let productId = $(this).val();
        let warehouseId = currentWarehouseId; // ✅ استخدم المتغير المحفوظ
        let $row = $(this).closest('tr');

        if (productId && warehouseId) {
            $.get("{{ route('transfer-requests.get-stock') }}", {
                product_id: productId,
                warehouse_id: warehouseId
            }, function(data) {
                $row.find('.stock-td').text(data.balance);
            });
        } else {
            $row.find('.stock-td').text('-');
        }
    });

    // دالة لإضافة صف
    // دالة لإضافة صف
function addRow(productId = null, quantity = 1) {
    let options = '<option value="">اختر صنف</option>';
    availableProducts.forEach(p => {
        let selected = productId && p.id == productId ? 'selected' : '';
        options += `<option value="${p.id}" ${selected}>${p.name}</option>`;
    });

    // ✅ أضف data-row-id
    let newRow = `
        <tr data-row-id="${rowIndex}">
            <td class="text-center align-middle row-number">${rowIndex + 1}</td>
            <td>
                <select name="products[${rowIndex}][product_id]" class="form-select product-select" required>
                    ${options}
                </select>
            </td>
            <td class="text-center align-middle stock-td">-</td>
            <td>
                <input type="number" name="products[${rowIndex}][quantity]" class="form-control text-center" value="${quantity}" min="0.001" step="0.001" required>
            </td>
            <td class="text-center align-middle">
                <button type="button" class="btn btn-danger btn-sm remove-row">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </td>
        </tr>
    `;
    $('#products_table tbody').append(newRow);
    initSelect2(`select[name="products[${rowIndex}][product_id]"]`);
    
    // ✅ جلب الرصيد باستخدام data-row-id
    if (productId && currentWarehouseId) {
        let currentRowId = rowIndex; // احفظ القيمة الحالية
        $.get("{{ route('transfer-requests.get-stock') }}", {
            product_id: productId,
            warehouse_id: currentWarehouseId
        }, function(data) {
            // ✅ حدّث الرصيد في الصف الصحيح
            $(`#products_table tbody tr[data-row-id="${currentRowId}"] .stock-td`).text(data.balance);
        });
    }
    
    rowIndex++;
}

    // إضافة صف جديد
    $('#add_row').click(function() {
        if (availableProducts.length === 0) {
            alert('يرجى اختيار مخزن الطلب أولاً.');
            return;
        }
        addRow();
        updateRowNumbers();
    });

    // حذف صف
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        updateRowNumbers();
        rowIndex = $('#products_table tbody tr').length;
    });

    // تشغيل أولي
    if (currentWarehouseId) {
        $('#from_warehouse_id').trigger('change');
    }
    // منع اختيار نفس المخزن
$('#from_warehouse_id, #to_warehouse_id').change(function() {
    let fromId = $('#from_warehouse_id').val();
    let toId = $('#to_warehouse_id').val();
    
    if (fromId && toId && fromId === toId) {
        alert('لا يمكن اختيار نفس المخزن للطلب والاستلام!');
        $(this).val(''); // مسح القيمة المختارة
        // إعادة تحميل الأصناف إذا كان from_warehouse_id فارغ
        if ($(this).attr('id') === 'from_warehouse_id') {
            $('#products_section').hide();
            $('#products_table tbody').empty();
            rowIndex = 0;
            availableProducts = [];
        }
    }
});
});
</script>
@endsection