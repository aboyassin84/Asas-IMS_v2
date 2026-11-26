@extends('layouts.app')

@section('title', 'عرض وتعديل أصناف متطلبات المشروع')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-6 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark mb-0">
                    <h4 class="mb-0">🛒 أصناف متطلبات المشروع: <br>{{ $warehouse->name }}
                        {{ $projectUnit ? ' - ' . $projectUnit->unit_name : '' }}</h4>
                </div>
                <div class="card-body" id="container">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <!-- قائمة منسدلة للفئات -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label><b>تصفية حسب الفئة:</b></label>
                            <select id="category_id" class="form-control select2">
                                <option value="all">جميع الفئات</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8 text-end">
                            <button type="button" class="btn btn-info no-print" id="printButton">🖨️ طباعة</button>
                        </div>
                    </div>

                    <form
                        action="{{ route('project_requirements.updateItems', [$warehouse->id, $projectUnit ? $projectUnit->id : 'null']) }}"
                        method="POST" id="itemsForm">
                        @csrf
                        <input type="hidden" name="warehouse_id" value="{{ $warehouse->id }}">
                        <div class="table-responsive">
                            <table class="table table-bordered text-center table-success" id="productsTable">
                                <thead>
                                    <tr>
                                        <th style="width: 5%">#</th>
                                        <th style="width: 50%">الصنف</th>
                                        <th style="width: 20%">الكمية المطلوبة</th>
                                        <th style="width: 5%" class="no-print">❌</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($requirements as $index => $requirement)
                                        <tr class="productRow">
                                            <td class="row-number">{{ $index + 1 }}</td>
                                            <td>
                                                <input type="hidden" name="product_ids[{{ $index }}]"
                                                    value="{{ $requirement->product_id }}">
                                                {{ $requirement->product ? $requirement->product->name : 'غير محدد' }}
                                            </td>
                                            <td>
                                                <input type="number" name="quantities[{{ $index }}]"
                                                    class="form-control quantity text-center" required min="0.01"
                                                    step="0.01"
                                                    value="{{ number_format($requirement->required_quantity, floor($requirement->required_quantity) == $requirement->required_quantity ? 0 : 2) }}">
                                            </td>
                                            <td class="no-print">
                                                <button type="button" class="btn btn-danger removeRow">❌</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-primary no-print" id="addProduct" data-bs-toggle="modal"
                            data-bs-target="#addProductModal">➕ إضافة صنف</button>

                        <div class="mt-3 no-print">
                            <button type="submit" class="btn btn-success">✅ حفظ التعديلات</button>
                            <a href="{{ route('project_requirements.index') }}" class="btn btn-secondary">⬅️ العودة</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- مودال إضافة صنف -->
    <div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">إضافة صنف جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="new_product_id" class="form-label"><b>اختر الصنف:</b></label>
                        <select id="new_product_id" class="form-control select2" required>
                            <option value="">اختر الصنف</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="new_quantity" class="form-label"><b>الكمية المطلوبة:</b></label>
                        <input type="number" id="new_quantity" class="form-control text-center" required min="0.01"
                            step="0.01" value="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                    <button type="button" class="btn btn-primary" id="confirmAddProduct">إضافة</button>
                </div>
            </div>
        </div>
    </div>

    <!-- عنصر مخفي للطباعة -->
    <div id="printArea" style="display: none;">
        <div class="print-header">
            <img src="{{ asset('img/logoo.png') }}" alt="Company Logo" onerror="this.style.display='none';">
            <h1>{{ config('app.company_name') }}</h1>
            <h3>متطلبات المشروع: {{ $warehouse->name }} {{ $projectUnit ? ' - ' . $projectUnit->unit_name : '' }}</h3>
            <p>التاريخ: <span id="printDate"></span></p>
        </div>
        <table id="printTable" class="table">
            <thead>
                <tr>
                    <th style="width: 10%">#</th>
                    <th style="width: 60%">الصنف</th>
                    <th style="width: 30%">الكمية المطلوبة</th>
                </tr>
            </thead>
            <tbody id="printTableBody"></tbody>
        </table>
    </div>

    <!-- تنسيق خاص للطباعة -->
    <style media="print">
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            direction: rtl;
            text-align: right;
            color: #000;
        }

        .no-print {
            display: none !important;
        }

        .card,
        .card-body {
            border: none;
            padding: 0;
            margin: 0;
        }

        .print-header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }

        .print-header img {
            max-width: 150px;
            height: auto;
            margin-bottom: 10px;
        }

        .print-header h1 {
            font-size: 24px;
            margin: 0;
            color: #000;
        }

        .print-header h3 {
            font-size: 18px;
            margin: 5px 0;
            color: #000;
        }

        .print-header p {
            font-size: 14px;
            margin: 5px 0;
            color: #333;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th,
        .table td {
            border: 1px solid #000;
            padding: 12px;
            font-size: 14px;
            text-align: center;
            vertical-align: middle;
            color: #000;
        }

        .table th {
            background-color: #28a745;
            color: white;
            font-weight: bold;
        }

        .table td {
            background-color: #fff;
        }

        .table tr:nth-child(even) td {
            background-color: #f9f9f9;
        }

        #printArea {
            display: block !important;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://printjs-4de6.kxcdn.com/print.min.js"></script>
    <link href="https://printjs-4de6.kxcdn.com/print.min.css" rel="stylesheet" />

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
            z-index: 1055 !important;
        }

        .select2-dropdown {
            z-index: 1056 !important;
            border: 1px solid #ced4da;
            text-align: right;
            direction: rtl;
        }

        .select2-container--open .select2-dropdown {
            z-index: 1056 !important;
        }

        .table-responsive {
            position: relative;
            overflow: visible !important;
        }

        .form-control {
            font-size: 0.9rem;
            min-width: 80px;
            text-align: center;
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

        .modal {
            z-index: 1055 !important;
        }

        .modal-backdrop {
            z-index: 1050 !important;
        }
    </style>

    <script>
        $(document).ready(function() {
            // تهيئة Select2 للفئات
            $('#category_id').select2({
                width: '100%',
                placeholder: 'اختر',
                allowClear: true,
                dir: 'rtl'
            });

            function updateRowNumbers() {
                $('#productsTable tbody tr.productRow').each(function(index) {
                    $(this).find('.row-number').text(index + 1);
                    $(this).find('input[name^="product_ids"]').attr('name', `product_ids[${index}]`);
                    $(this).find('input[name^="quantities"]').attr('name', `quantities[${index}]`);
                });
            }

            function addProductRow(productId = '', productName = '', quantity = 1) {
                let rowCount = $('#productsTable tbody tr').length;
                let newRow = `<tr class="productRow">
                <td class="row-number">${rowCount + 1}</td>
                <td>
                    <input type="hidden" name="product_ids[${rowCount}]" value="${productId}">
                    ${productName || 'غير محدد'}
                </td>
                <td>
                    <input type="number" name="quantities[${rowCount}]" class="form-control quantity text-center" required min="0.01" step="0.01" value="${quantity}">
                </td>
                <td class="no-print">
                    <button type="button" class="btn btn-danger removeRow">❌</button>
                </td>
            </tr>`;
                $('#productsTable tbody').append(newRow);
                updateRowNumbers();
            }

            $(document).on('click', '.removeRow', function() {
                if ($('#productsTable tbody tr').length > 1) {
                    $(this).closest('tr').remove();
                    updateRowNumbers();
                } else {
                    alert('يجب أن يحتوي الجدول على صنف واحد على الأقل!');
                }
            });

            $('#addProductModal').off('show.bs.modal').on('show.bs.modal', function() {
                if ($('#new_product_id').hasClass('select2-hidden-accessible')) {
                    $('#new_product_id').select2('destroy');
                }

                let selectedProductIds = [];
                $('#productsTable tbody tr').each(function() {
                    let productId = $(this).find('input[name^="product_ids"]').val();
                    if (productId) {
                        selectedProductIds.push(productId);
                    }
                });

                $.ajax({
                    url: "{{ route('project_requirements.getProductsByCategory', ['category_id' => 'all']) }}",
                    method: 'GET',
                    success: function(data) {
                        let select = $('#new_product_id');
                        select.empty().append('<option value="">اختر الصنف</option>');
                        $.each(data, function(index, product) {
                            if (!selectedProductIds.includes(product.id.toString())) {
                                select.append(
                                    `<option value="${product.id}">${product.name}</option>`
                                );
                            }
                        });
                        select.select2({
                            width: '100%',
                            placeholder: 'اختر الصنف',
                            allowClear: true,
                            dir: 'rtl',
                            dropdownParent: $('#addProductModal')
                        });
                    },
                    error: function(xhr) {
                        console.error('Error fetching products:', xhr.responseText);
                        alert('حدث خطأ أثناء جلب الأصناف. يرجى المحاولة مرة أخرى.');
                    }
                });
            });

            $('#addProductModal').off('hidden.bs.modal').on('hidden.bs.modal', function() {
                if ($('#new_product_id').hasClass('select2-hidden-accessible')) {
                    $('#new_product_id').select2('destroy');
                }
                $('#new_quantity').val('1');
            });

            $('#confirmAddProduct').on('click', function() {
                let productId = $('#new_product_id').val();
                let quantity = $('#new_quantity').val();
                let productName = $('#new_product_id option:selected').text();

                if (!productId || !quantity) {
                    alert('يرجى اختيار الصنف وإدخال الكمية!');
                    return;
                }

                addProductRow(productId, productName, quantity);
                $('#addProductModal').modal('hide');
            });

            $('#itemsForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        alert('تم حفظ التعديلات بنجاح!');
                        window.location.href = "{{ route('project_requirements.index') }}";
                    },
                    error: function(xhr) {
                        console.error('Error submitting form:', xhr.responseText);
                        let errorMessage =
                            'حدث خطأ أثناء حفظ التعديلات. يرجى المحاولة مرة أخرى.';
                        if (xhr.status === 422) {
                            errorMessage = 'يرجى التحقق من البيانات المدخلة.';
                        } else if (xhr.status === 500) {
                            errorMessage = 'خطأ في الخادم. يرجى التحقق من السجلات.';
                        }
                        alert(errorMessage);
                    }
                });
            });

            $('#category_id').on('change', function() {
                let categoryId = $(this).val();
                let warehouseId = '{{ $warehouse->id }}';
                let projectUnitId = '{{ $projectUnit ? $projectUnit->id : 'null' }}';

                console.log('Fetching requirements for category:', categoryId);

                $.ajax({
                    url: "{{ route('project_requirements.getRequirementsByCategory', ['warehouse_id' => '__warehouseId__', 'project_unit_id' => '__projectUnitId__', 'category_id' => '__categoryId__']) }}"
                        .replace('__warehouseId__', warehouseId)
                        .replace('__projectUnitId__', projectUnitId)
                        .replace('__categoryId__', categoryId),
                    method: 'GET',
                    success: function(data) {
                        console.log('Received requirements:', data);
                        if (data.error) {
                            alert(data.error);
                            return;
                        }
                        $('#productsTable tbody').empty();
                        if (data.length > 0) {
                            $.each(data, function(index, requirement) {
                                addProductRow(requirement.product_id, requirement
                                    .product_name, requirement.required_quantity);
                            });
                        } else {
                            addProductRow();
                        }
                    },
                    error: function(xhr) {
                        console.error('Error fetching requirements:', xhr.responseText);
                        let errorMessage =
                            'حدث خطأ أثناء جلب متطلبات المشروع. يرجى المحاولة مرة أخرى.';
                        if (xhr.status === 404) {
                            errorMessage = 'المخزن أو وحدة المشروع غير موجودة.';
                        } else if (xhr.status === 500) {
                            errorMessage = 'خطأ في الخادم. يرجى التحقق من السجلات.';
                        }
                        alert(errorMessage);
                    }
                });
            });

            $('#printButton').on('click', function() {
                // تسجيل بدء عملية الطباعة
                console.log('Preparing print content...');

                // إفراغ محتوى الجدول في منطقة الطباعة
                $('#printTableBody').empty();

                // نسخ بيانات الجدول من #productsTable
                let rowCount = 0;
                $('#productsTable tbody tr.productRow').each(function(index) {
                    let rowNumber = $(this).find('.row-number').text();
                    let productName = $(this).find('td:eq(1)').text().trim();
                    let quantity = $(this).find('input[name^="quantities"]').val();
                    if (productName && quantity) {
                        rowCount++;
                        // تنسيق الكمية: إزالة الأجزاء العشرية إذا كانت عددًا صحيحًا
                        let formattedQuantity = Number.parseFloat(quantity).toString();
                        if (Number.isInteger(Number.parseFloat(quantity))) {
                            formattedQuantity = Math.floor(Number.parseFloat(quantity)).toString();
                        }
                        let row = `
                        <tr>
                            <td>${rowNumber}</td>
                            <td>${productName}</td>
                            <td>${formattedQuantity}</td>
                        </tr>`;
                        $('#printTableBody').append(row);
                    }
                });

                // التحقق من وجود بيانات في الجدول
                if (rowCount === 0) {
                    console.error('No rows found in productsTable for printing');
                    alert('لا توجد بيانات للطباعة!');
                    return;
                }

                // تحديث التاريخ
                $('#printDate').text(new Date().toLocaleDateString('ar-EG'));
                console.log('Print table body:', $('#printTableBody').html());

                // تأخير بسيط لضمان تحميل المحتوى
                setTimeout(function() {
                    try {
                        printJS({
                            printable: 'printArea',
                            type: 'html',
                            style: `
                            @page { size: A4; margin: 15mm; }
                            body { font-family: Arial, sans-serif; direction: rtl; text-align: right; color: #000; }
                            .no-print { display: none; }
                            .print-header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
                            .print-header img { max-width: 150px; height: auto; margin-bottom: 10px; }
                            .print-header h1 { font-size: 24px; margin: 0; color: #000; }
                            .print-header h3 { font-size: 18px; margin: 5px 0; color: #000; }
                            .print-header p { font-size: 14px; margin: 5px 0; color: #333; }
                            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                            th, td { border: 1px solid #000; padding: 12px; font-size: 14px; text-align: center; vertical-align: middle; color: #000; }
                            th { background-color: #28a745; color: white; font-weight: bold; }
                            td { background-color: #fff; }
                            tr:nth-child(even) td { background-color: #f9f9f9; }
                            #printArea { display: block !important; }
                        `,
                            documentTitle: 'متطلبات المشروع'
                        });
                        console.log('Print initiated successfully');
                    } catch (error) {
                        console.error('Error during printJS:', error);
                        alert('حدث خطأ أثناء الطباعة. يرجى التحقق من وحدة التحكم.');
                    }
                }, 100); // تأخير 100 مللي ثانية
            });

            updateRowNumbers();
        });
    </script>
@endsection
