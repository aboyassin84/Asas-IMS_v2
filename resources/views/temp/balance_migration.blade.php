{{-- resources/views/temp/balance_migration.blade.php --}}

@extends('layouts.app')

@section('title', 'تحديث أرصدة الوحدات - مؤقت')

<style>
    .migration-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 2rem 0;
    }
    
    .migration-card {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        padding: 2rem;
    }
    
    .migration-card .header {
        border-bottom: 2px solid #f1f3f5;
        padding-bottom: 1rem;
        margin-bottom: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .migration-card .header .badge-temp {
        background: #fef3c7;
        color: #92400e;
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    
    .filter-group {
        background: #f8fafc;
        border-radius: 16px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .filter-group .row {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .filter-group .col-item {
        flex: 1;
        min-width: 200px;
    }
    
    .form-label {
        font-weight: 600;
        font-size: 0.85rem;
        color: #475569;
        margin-bottom: 0.3rem;
        display: block;
    }
    
    .form-control, .form-select {
        border-radius: 10px;
        border: 2px solid #e2e8f0;
        padding: 0.6rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        width: 100%;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59,130,246,0.1);
        outline: none;
    }
    
    .btn-migrate {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        border: none;
        color: #fff;
        padding: 0.8rem 2.5rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 20px rgba(59,130,246,0.3);
        width: 100%;
    }
    
    .btn-migrate:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(59,130,246,0.4);
        color: #fff;
    }
    
    .btn-migrate:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    
    .progress-container {
        margin-top: 1.5rem;
        display: none;
    }
    
    .progress-container .progress-bar-custom {
        height: 8px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        margin-top: 0.5rem;
    }
    
    .progress-container .progress-bar-custom .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #3b82f6, #8b5cf6);
        border-radius: 10px;
        width: 0%;
        transition: width 0.5s ease;
    }
    
    .results-container {
        margin-top: 1.5rem;
        display: none;
    }
    
    .results-container .result-item {
        padding: 0.5rem 1rem;
        border-bottom: 1px solid #f1f3f5;
        display: flex;
        justify-content: space-between;
        font-size: 0.85rem;
    }
    
    .results-container .result-item .balance {
        font-weight: 700;
    }
    
    .results-container .result-item .balance.positive {
        color: #059669;
    }
    
    .results-container .result-item .balance.negative {
        color: #dc2626;
    }
    
    .results-container .result-item .balance.zero {
        color: #94a3b8;
    }
    
    .summary-box {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        margin: 1rem 0;
    }
    
    .summary-box .stat {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
    }
    
    .summary-box .stat .number {
        font-size: 1.8rem;
        font-weight: 800;
        color: #0f172a;
    }
    
    .summary-box .stat .label {
        font-size: 0.75rem;
        color: #94a3b8;
        font-weight: 500;
    }
    
    .alert-danger-custom {
        background: #fef2f2;
        border: 1px solid #fca5a5;
        border-radius: 12px;
        padding: 1rem;
        color: #991b1b;
        margin-top: 1rem;
    }
    
    .text-muted-light {
        color: #94a3b8;
        font-size: 0.8rem;
    }
    
    @media (max-width: 768px) {
        .filter-group .row {
            flex-direction: column;
        }
        
        .filter-group .col-item {
            min-width: 100%;
        }
        
        .summary-box {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>


@section('content')
<div class="migration-container">
    <div class="migration-card">
        <div class="header">
            <div>
                <h4 class="mb-0"><i class="fas fa-database me-2 text-primary"></i> تحديث أرصدة الوحدات</h4>
                <small class="text-muted">هذه الصفحة مؤقتة لتحديث جدول الأرصدة المركزي</small>
            </div>
            <span class="badge-temp"><i class="fas fa-clock me-1"></i> مؤقت</span>
        </div>

        <!-- الفلاتر -->
        <div class="filter-group">
            <div class="row">
                <div class="col-item">
                    <label class="form-label">المخزن <span class="text-danger">*</span></label>
                    <select id="warehouse_id" class="form-select">
                        <option value="">-- اختر المخزن --</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-item">
                    <label class="form-label">القسم <span class="text-muted">(اختياري)</span></label>
                    <select id="category_id" class="form-select">
                        <option value="">-- جميع الأقسام --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-item">
                    <label class="form-label">الوحدة <span class="text-muted">(اختياري)</span></label>
                    <select id="unit_id" class="form-select">
                        <option value="">-- جميع الوحدات --</option>
                    </select>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-item">
                    <label class="form-label">المنتج <span class="text-muted">(اختياري)</span></label>
                    <select id="product_id" class="form-select">
                        <option value="">-- جميع المنتجات --</option>
                    </select>
                </div>
                <div class="col-item d-flex align-items-end">
                    <button id="migrateBtn" class="btn-migrate">
                        <i class="fas fa-play me-2"></i>
                        بدء التحديث
                    </button>
                </div>
            </div>
        </div>

        <!-- شريط التقدم -->
        <div class="progress-container" id="progressContainer">
            <div class="d-flex justify-content-between">
                <span id="progressText">جاري التحديث...</span>
                <span id="progressCount">0 / 0</span>
            </div>
            <div class="progress-bar-custom">
                <div class="progress-fill" id="progressFill"></div>
            </div>
        </div>

        <!-- النتائج -->
        <div class="results-container" id="resultsContainer">
            <div class="summary-box" id="summaryBox">
                <div class="stat">
                    <div class="number" id="totalRecords">0</div>
                    <div class="label">إجمالي السجلات</div>
                </div>
                <div class="stat">
                    <div class="number" id="totalErrors">0</div>
                    <div class="label">الأخطاء</div>
                </div>
                <div class="stat">
                    <div class="number" id="totalDeleted">0</div>
                    <div class="label">تم حذفها</div>
                </div>
                <div class="stat" style="background: #eff6ff;">
                    <div class="number" style="color: #2563eb;" id="totalBalance">0</div>
                    <div class="label">إجمالي الرصيد</div>
                </div>
            </div>
            
            <div id="resultsList"></div>
            <div id="errorsList"></div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // ============================================
    // 1. جلب وحدات المخزن
    // ============================================
    $('#warehouse_id').on('change', function() {
        let warehouseId = $(this).val();
        let unitSelect = $('#unit_id');
        
        unitSelect.html('<option value="">-- جميع الوحدات --</option>');
        
        if (warehouseId) {
            $.ajax({
                url: "{{ route('temp.get.units', ':warehouseId') }}".replace(':warehouseId', warehouseId),
                dataType: 'json',
                success: function(data) {
                    $.each(data, function(index, unit) {
                        unitSelect.append('<option value="' + unit.id + '">' + unit.unit_name + '</option>');
                    });
                },
                error: function(xhr) {
                    console.error('خطأ في جلب الوحدات:', xhr.responseText);
                }
            });
        }
    });

    // ============================================
    // 2. جلب منتجات القسم
    // ============================================
    $('#category_id').on('change', function() {
        let categoryId = $(this).val();
        let productSelect = $('#product_id');
        
        productSelect.html('<option value="">-- جميع المنتجات --</option>');
        
        if (categoryId) {
            $.ajax({
                url: "{{ route('temp.get.products', ':categoryId') }}".replace(':categoryId', categoryId),
                dataType: 'json',
                success: function(data) {
                    $.each(data, function(index, product) {
                        productSelect.append('<option value="' + product.id + '">' + product.name + ' (' + (product.code || '') + ')</option>');
                    });
                },
                error: function(xhr) {
                    console.error('خطأ في جلب المنتجات:', xhr.responseText);
                }
            });
        }
    });

    // ============================================
    // 3. تنفيذ التحديث
    // ============================================
    $('#migrateBtn').on('click', function() {
        let warehouseId = $('#warehouse_id').val();
        
        if (!warehouseId) {
            alert('⚠️ الرجاء اختيار المخزن');
            return;
        }

        let data = {
            warehouse_id: warehouseId,
            category_id: $('#category_id').val(),
            unit_id: $('#unit_id').val(),
            product_id: $('#product_id').val(),
            _token: '{{ csrf_token() }}'
        };

        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> جاري التحديث...');

        $('#progressContainer').show();
        $('#progressFill').css('width', '0%');
        $('#progressText').text('جاري حساب الأرصدة...');
        $('#progressCount').text('جاري التحميل...');

        $.ajax({
            url: "{{ route('temp.balance.migrate') }}",
            method: 'POST',
            data: data,
            dataType: 'json',
            success: function(response) {
                $('#progressFill').css('width', '100%');
                $('#progressText').text('✅ اكتمل التحديث!');
                $('#progressCount').text(response.total_records + ' سجل');

                $('#resultsContainer').show();
                $('#totalRecords').text(response.total_records || 0);
                $('#totalErrors').text((response.errors || []).length);
                $('#totalDeleted').text(response.deleted || 0);

                let totalBalance = 0;
                if (response.progress && Array.isArray(response.progress)) {
                    $.each(response.progress, function(index, item) {
                        totalBalance += parseFloat(item.balance) || 0;
                    });
                }
                $('#totalBalance').text(totalBalance.toFixed(3));

                let html = '<div style="max-height: 300px; overflow-y: auto; margin-top: 1rem; border: 1px solid #f1f3f5; border-radius: 10px;">';
                if (response.progress && Array.isArray(response.progress) && response.progress.length > 0) {
                    $.each(response.progress, function(index, item) {
                        let balanceClass = 'zero';
                        let balanceValue = parseFloat(item.balance) || 0;
                        if (balanceValue > 0) balanceClass = 'positive';
                        else if (balanceValue < 0) balanceClass = 'negative';
                        
                        html += `
                            <div class="result-item">
                                <span>${item.product || 'غير معروف'} <small class="text-muted">(${item.unit || 'غير محدد'})</small></span>
                                <span class="balance ${balanceClass}">${balanceValue.toFixed(3)}</span>
                            </div>
                        `;
                    });
                } else {
                    html += `
                        <div class="result-item" style="justify-content: center; color: #94a3b8;">
                            لا توجد سجلات للتحديث
                        </div>
                    `;
                }
                html += '</div>';
                $('#resultsList').html(html);

                if (response.errors && Array.isArray(response.errors) && response.errors.length > 0) {
                    let errorHtml = '<div class="alert-danger-custom"><strong><i class="fas fa-exclamation-triangle me-2"></i> الأخطاء:</strong><ul style="margin-top: 0.5rem; margin-bottom: 0; list-style: none; padding-right: 0;">';
                    $.each(response.errors, function(index, error) {
                        errorHtml += `<li style="padding: 0.2rem 0; border-bottom: 1px solid #fef2f2;">🔴 <strong>${error.product || 'غير معروف'}</strong> (${error.unit || 'غير محدد'}): ${error.error || 'خطأ غير معروف'}</li>`;
                    });
                    errorHtml += '</ul></div>';
                    $('#errorsList').html(errorHtml);
                } else {
                    $('#errorsList').html('');
                }

                $('#migrateBtn').prop('disabled', false).html('<i class="fas fa-play me-2"></i> بدء التحديث');
            },
            error: function(xhr) {
                let errorMsg = 'حدث خطأ أثناء التحديث';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                
                $('#progressText').text('❌ ' + errorMsg);
                $('#migrateBtn').prop('disabled', false).html('<i class="fas fa-play me-2"></i> بدء التحديث');
                alert('❌ ' + errorMsg);
            }
        });
    });
});
</script>
@endsection