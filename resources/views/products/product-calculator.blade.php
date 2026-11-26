@extends('layouts.app')
@section('title', 'الحساب التلقائي')

@section('content')

<style>
/* General styles */
.select2-container {
    width: 100% !important;
}
.product-row {
    align-items: center;
}

/* Screen styles for print preview */
#printArea {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    margin-top: 20px;
}
.print-header {
    text-align: center;
    margin-bottom: 20px;
}
.print-header h2 {
    font-size: 24px;
    color: #1a3c6d;
    margin: 0;
}
.print-header p {
    font-size: 14px;
    color: #555;
    margin: 5px 0;
}
.print-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-family: Arial, sans-serif;
}
.print-table th, .print-table td {
    padding: 12px;
    text-align: center;
    border: 1px solid #e0e0e0;
}
.print-table th {
    background: #1a3c6d;
    color: #fff;
    font-weight: bold;
    font-size: 14px;
}
.print-table td {
    background: #f9f9f9;
    font-size: 16px;
    color: #333;
}
.print-table tr:nth-child(even) td {
    background: #ffffff;
}
.print-table tr:hover td {
    background: #f0f4ff;
}
.print-footer {
    text-align: center;
    margin-top: 20px;
    font-size: 12px;
    color: #777;
}
.print-button-container {
    text-align: center;
    margin-top: 20px;
}

/* Print-specific styles */
@media print {
    body * {
        visibility: hidden;
    }
    #printArea, #printArea * {
        visibility: visible;
    }
    #printArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        box-shadow: none;
        padding: 0;
        margin: 0;
    }
    .print-button-container {
        display: none !important;
    }
    .print-header h2 {
        color: #000;
    }
    .print-header p {
        color: #000;
    }
    .print-table th {
        background: #ccc;
        color: #000;
    }
    .print-table td {
        background: #fff !important;
        border: 1px solid #000;
        color: #000;
    }
    .print-footer {
        color: #000;
    }
    @page {
        margin: 2cm;
    }
}
</style>

<div class="container">
    <div class="alert text-white text-center fw-bold bg-dark">
        <h4 class="mb-0">🧮 حساب عدد القطع حسب المساحة المطلوبة</h4>
    </div>

    <div id="productFormContainer">
        <!-- Template row (hidden) -->
        <div class="product-row row mb-3 d-none" id="templateRow">
            <div class="col-md-5">
                <select class="form-control product-name" style="width: 100%;">
                    <option value="">اختر المنتج</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->name }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" step="0.01" class="form-control area" placeholder="المساحة بالمتر المربع">
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control result" readonly placeholder="عدد القطع">
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-danger btn-sm remove-row">✖</button>
            </div>
        </div>
    </div>

    <div class="text-center mt-3">
        <button type="button" id="addRow" class="btn btn-secondary mb-3">➕ إضافة صنف</button>
        <button type="button" class="btn btn-success mb-3" onclick="calculateAll()">✅ احسب الكل</button>
    </div>

    <div id="printArea" class="d-none">
        <div class="print-header">
            <h2>تقرير حساب القطع</h2>
            <p>نظام الحساب التلقائي للمساحات</p>
            <p>التاريخ: {{ date('Y-m-d') }}</p>
        </div>
        <table class="print-table">
            <thead>
                <tr>
                    <th>اسم المنتج</th>
                    <th>المساحة المطلوبة (م²)</th>
                    <th>عدد القطع المطلوبة</th>
                </tr>
            </thead>
            <tbody id="resultsTableBody">
            </tbody>
        </table>
        <div class="print-footer">
            <p>تم إنشاؤه بواسطة نظام الحساب التلقائي | © {{ date('Y') }} جميع الحقوق محفوظة</p>
        </div>
        <div class="print-button-container">
            <button type="button" class="btn btn-dark" onclick="window.print()">🖨️ طباعة النتائج</button>
        </div>
    </div>
</div>


  <!-- تضمين المكتبات -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 for a given element
    function initializeSelect2($element) {
        $element.select2({
            placeholder: "اختر المنتج",
            allowClear: true,
            language: {
                noResults: function() {
                    return "لا توجد نتائج";
                }
            }
        });
    }

    // Add new row
    $('#addRow').off('click').on('click', function() {
        // Clone template row
        const $newRow = $('#templateRow').clone()
            .removeClass('d-none')
            .removeAttr('id');
        
        // Append to container
        $('#productFormContainer').append($newRow);
        
        // Initialize Select2 for new row
        $newRow.find('.product-name').each(function() {
            initializeSelect2($(this));
        });
        
        // Clear inputs
        $newRow.find('input.area').val('');
        $newRow.find('input.result').val('');
        $newRow.find('.product-name').val('').trigger('change');
    });

    // Remove row
    $(document).on('click', '.remove-row', function() {
        const $row = $(this).closest('.product-row');
        $row.find('.product-name').select2('destroy');
        $row.remove();
    });
});

function extractDimensions(name) {
    const match = name.match(/(\d+)\s*[\*xX×]\s*(\d+)/i);
    if (!match) return null;
    return {
        width: parseFloat(match[1]) / 100, // Convert cm to meters
        height: parseFloat(match[2]) / 100 // Convert cm to meters
    };
}

function calculateAll() {
    const $resultsBody = $('#resultsTableBody').empty();
    let hasValid = false;

    $('.product-row:not(.d-none)').each(function() {
        const $row = $(this);
        const name = $row.find('.product-name').val();
        const area = parseFloat($row.find('.area').val());
        const $resultInput = $row.find('.result');

        if (!name || isNaN(area) || area <= 0) {
            $resultInput.val('❌ خطأ في البيانات');
            return;
        }

        const dimensions = extractDimensions(name);
        if (!dimensions) {
            $resultInput.val('❌ خطأ في أبعاد المنتج');
            return;
        }

        const count = Math.ceil(area / (dimensions.width * dimensions.height));
        $resultInput.val(`${count} قطعة`);

        $resultsBody.append(`
            <tr>
                <td>${name}</td>
                <td>${area.toFixed(2)}</td>
                <td>${count} قطعة</td>
            </tr>
        `);
        hasValid = true;
    });

    $('#printArea').toggleClass('d-none', !hasValid);
}
</script>

@endsection