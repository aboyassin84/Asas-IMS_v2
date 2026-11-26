@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white py-3">
            <h4 class="mb-0 text-center"><i class="fas fa-exchange-alt"></i> إرسال طلب تحويل</h4>
        </div>
        <div class="card-body" id="container">
            <form action="{{ route('transfer-requests.store') }}" method="POST">
                @csrf

                <div class="row mb-4">
                     <div class="col-md-6">
                        <label class="form-label fw-bold">مخزن الاستلام <span class="text-muted">(مخزنك)</span></label>
                        <select name="to_warehouse_id" id="to_warehouse_id" class="form-select form-select" required >
                            <option value="">سيتم تحديد مخزنك تلقائيًا</option>
                            @foreach($userWarehouses as $w)
                                <option value="{{ $w->id }}" selected>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">مخزن الطلب <span class="text-muted">(المخزن الذي تُطلب منه الأصناف)</span></label>
                        <select name="from_warehouse_id" id="from_warehouse_id" class="form-select form-select" required>
                            <option value="">اختر المخزن المطلوب منه</option>
                            @foreach($allWarehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                   
                </div>

                <div id="products_section" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle" id="products_table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 5%;">#</th>
                                    <th class="text-center">الصنف</th>
                                    <th class="text-center" style="width: 20%;">الرصيد في مخزن الطلب</th>
                                    <th class="text-center" style="width: 15%;">الكمية المطلوبة</th>
                                    <th class="text-center" style="width: 10%;">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- الصفوف تُنشأ ديناميكيًا -->
                            </tbody>
                        </table>
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start mt-2">
                        <button type="button" id="add_row" class="btn btn-success btn-sm">
                            <i class="fas fa-plus-circle"></i> إضافة صنف
                        </button>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary  px-1">
                        <i class="fas fa-paper-plane"></i> إرسال طلب التحويل
                    </button>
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

<script>
$(document).ready(function() {
    let rowIndex = 0;
    let availableProducts = [];

    function initSelect2(selector) {
        $(selector).not('.select2-hidden-accessible').select2({
            width: '100%',
            placeholder: "اختر صنف",
            allowClear: true,
            dropdownAutoWidth: true
        });
    }

    // تحديث أرقام الصفوف
    function updateRowNumbers() {
        $('#products_table tbody tr').each(function(index) {
            $(this).find('.row-number').text(index + 1);
        });
    }

    // عند تغيير "مخزن الطلب"
    $('#from_warehouse_id').change(function() {
        let warehouseId = $(this).val();
        if (warehouseId) {
            $.get("{{ route('transfer-requests.get-products') }}", { warehouse_id: warehouseId }, function(products) {
                availableProducts = products;
                $('#products_section').show();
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
        let warehouseId = $('#from_warehouse_id').val();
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

    // إضافة صف جديد
    $('#add_row').click(function() {
        if (availableProducts.length === 0) {
            alert('يرجى اختيار مخزن الطلب أولاً.');
            return;
        }

        let options = '<option value="">اختر صنف</option>';
        availableProducts.forEach(p => {
            options += `<option value="${p.id}">${p.name}</option>`;
        });

        let newRow = `
            <tr>
                <td class="text-center align-middle row-number">${rowIndex + 1}</td>
                <td>
                    <select name="products[${rowIndex}][product_id]" class="form-select product-select" required>
                        ${options}
                    </select>
                </td>
                <td class="text-center align-middle stock-td">-</td>
                <td>
                    <input type="number" name="products[${rowIndex}][quantity]" class="form-control text-center" min="0.001" step="0.001" required>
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
        rowIndex++;
    });

    // حذف صف
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        updateRowNumbers(); // تحديث الترقيم بعد الحذف
        rowIndex = $('#products_table tbody tr').length; // تحديث العداد
    });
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