

<?php $__env->startSection('title', 'تصحيح جرد المخزن'); ?>

<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    * { font-family: 'Tajawal', sans-serif; }
    
    .adjustment-page {
        background: linear-gradient(160deg, #f0f4ff 0%, #e8edf5 100%);
        min-height: 100vh;
        padding: 1.5rem 0;
    }

    .adjustment-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1.5rem;
    }

    /* HEADER */
    .header-new {
        background: #fff;
        border-radius: 20px;
        padding: 1.2rem 2rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        border: 1px solid rgba(0,0,0,0.03);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .header-new .brand {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .header-new .brand .logo-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, #2563eb, #7c3aed);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.3rem;
        box-shadow: 0 4px 16px rgba(37,99,235,0.2);
    }

    .header-new .brand .brand-text h2 {
        font-size: 1.4rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }

    .header-new .brand .brand-text h2 span { color: #2563eb; }
    .header-new .brand .brand-text p {
        font-size: 0.8rem;
        color: #94a3b8;
        margin: 0;
    }

    .header-new .header-actions-new .date-chip {
        background: #f1f5f9;
        padding: 0.4rem 1rem;
        border-radius: 30px;
        font-size: 0.85rem;
        color: #475569;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    /* CARD */
    .card-new {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        border: 1px solid rgba(0,0,0,0.03);
        overflow: hidden;
    }

    .card-new .card-body-new { padding: 1.8rem; }

    /* SELECTION ROW */
    .selection-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.2rem;
        margin-bottom: 1.5rem;
        background: #f8fafc;
        padding: 1.2rem 1.5rem;
        border-radius: 16px;
        border: 1px solid #f1f3f5;
    }

    .selection-row .col-item {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .selection-row .col-item .step-badge {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .selection-row .col-item .step-badge .num {
        width: 24px;
        height: 24px;
        background: #e2e8f0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        color: #64748b;
        font-weight: 700;
        transition: all 0.3s ease;
    }

    .selection-row .col-item .step-badge .num.active {
        background: #2563eb;
        color: #fff;
        box-shadow: 0 2px 8px rgba(37,99,235,0.3);
    }

    /* FORM */
    .form-minimal { width: 100%; }

    .form-minimal .input-minimal {
        background: #fff;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.5rem 1rem;
        font-size: 1rem;
        transition: all 0.3s ease;
        width: 100%;
        color: #0f172a;
        height: 44px;
    }

    .form-minimal .input-minimal:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.06);
        outline: none;
    }

    .form-minimal .input-minimal:disabled {
        background: #f1f5f9;
        cursor: not-allowed;
        opacity: 0.7;
    }

    .input-group-minimal .input-group-text {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-right: none;
        border-radius: 10px 0 0 10px;
        color: #94a3b8;
        font-size: 0.9rem;
        padding: 0.5rem 0.8rem;
        height: 44px;
    }

    .input-group-minimal .input-minimal {
        border-radius: 0 10px 10px 0;
        border-left: none;
        height: 44px;
    }

    /* STOCK DISPLAY */
    .stock-display {
        background: #fafbfc;
        border-radius: 16px;
        padding: 1.2rem 1.5rem;
        margin-bottom: 1.2rem;
        border: 1px solid #f1f3f5;
        display: none;
    }

    .stock-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 1rem;
    }

    .stock-item {
        background: #fff;
        border-radius: 14px;
        padding: 1rem 1.2rem;
        border: 1px solid #f1f3f5;
        text-align: center;
        transition: all 0.3s ease;
    }

    .stock-item .stock-tag {
        font-size: 0.7rem;
        font-weight: 600;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
    }

    .stock-item .stock-number {
        font-size: 2rem;
        font-weight: 800;
        font-family: 'Courier New', monospace;
        margin: 0.2rem 0;
        letter-spacing: -1px;
    }

    .stock-item .stock-number.green { color: #22c55e; }
    .stock-item .stock-number.red { color: #ef4444; }
    .stock-item .stock-number.blue { color: #2563eb; }
    .stock-item .stock-number.gray { color: #94a3b8; }

    .stock-item .stock-sub {
        font-size: 0.7rem;
        color: #94a3b8;
    }

    .stock-item.current-box { border-left: 4px solid #2563eb; }
    .stock-item.new-box { border-left: 4px solid #22c55e; }
    .stock-item.diff-box { border-left: 4px solid #f59e0b; }

    /* NEW STOCK INPUT */
    .input-highlight {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border-radius: 16px;
        padding: 1.2rem 1.8rem;
        border: 2px solid #fcd34d;
        display: none;
        margin-bottom: 1.2rem;
    }

    .input-highlight .form-label-minimal {
        font-size: 0.95rem;
        font-weight: 600;
        color: #92400e;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .input-highlight .form-label-minimal .req { color: #ef4444; }

    .input-highlight .input-minimal {
        border: 2px solid #fcd34d;
        border-radius: 10px;
        padding: 0.5rem 1rem;
        font-size: 1.2rem;
        font-weight: 700;
        text-align: center;
        width: 100%;
        color: #0f172a;
        background: #fff;
        height: 48px;
        transition: all 0.3s ease;
    }

    .input-highlight .input-minimal:focus {
        border-color: #f59e0b;
        box-shadow: 0 0 0 4px rgba(245,158,11,0.1);
        outline: none;
    }

    .input-highlight .input-group-text {
        background: #fef3c7;
        border: 2px solid #fcd34d;
        border-right: none;
        border-radius: 10px 0 0 10px;
        color: #92400e;
        font-weight: 600;
        font-size: 0.9rem;
        padding: 0.5rem 0.8rem;
        height: 48px;
    }

    .input-highlight .input-minimal {
        border-radius: 0 10px 10px 0;
        border-left: none;
        height: 48px;
    }

    .input-highlight .helper-text {
        font-size: 0.75rem;
        color: #92400e;
        margin-top: 0.3rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        opacity: 0.8;
    }

    /* UNIT SELECT - تحت الأرصدة (ظاهر دائماً) */
    .unit-select-section {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 2px dashed #e2e8f0;
        display: block !important; /* ✅ إظهار القسم دائماً */
    }

    .unit-select-section .section-title {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.8rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .unit-select-section .section-title .badge-info {
        background: #dbeafe;
        color: #1e40af;
        padding: 0.2rem 0.8rem;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .unit-select-wrapper {
        background: #f8fafc;
        border-radius: 14px;
        padding: 1rem 1.5rem;
        border: 1px solid #f1f3f5;
    }

    .unit-select-wrapper .unit-info-row {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        flex-wrap: wrap;
    }

    .unit-select-wrapper .unit-info-row .unit-select-box {
        flex: 2;
        min-width: 200px;
    }

    .unit-select-wrapper .unit-info-row .unit-balance-box {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #fff;
        padding: 0.4rem 1rem;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }

    .unit-select-wrapper .unit-info-row .unit-balance-box .label {
        font-size: 0.8rem;
        color: #94a3b8;
        font-weight: 500;
    }

    .unit-select-wrapper .unit-info-row .unit-balance-box .value {
        font-size: 1.1rem;
        font-weight: 700;
        font-family: 'Courier New', monospace;
        color: #2563eb;
    }

    .unit-select-wrapper .unit-info-row .unit-action-box {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: #fff;
        padding: 0.4rem 1rem;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        min-width: 140px;
    }

    .unit-select-wrapper .unit-info-row .unit-action-box .label {
        font-size: 0.8rem;
        color: #94a3b8;
        font-weight: 500;
    }

    .unit-select-wrapper .unit-info-row .unit-action-box .value {
        font-size: 1rem;
        font-weight: 700;
    }

    .unit-select-wrapper .unit-info-row .unit-action-box .value.positive { color: #16a34a; }
    .unit-select-wrapper .unit-info-row .unit-action-box .value.negative { color: #dc2626; }
    .unit-select-wrapper .unit-info-row .unit-action-box .value.zero { color: #94a3b8; }

    /* DATE & REASON */
    .info-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-top: 1.2rem;
    }

    .date-input-wrapper { position: relative; }

    .date-input-wrapper .input-minimal[type="date"] {
        appearance: none;
        -webkit-appearance: none;
        padding: 0.4rem 1rem 0.4rem 2.8rem;
        cursor: pointer;
        color: #0f172a;
        font-weight: 500;
        background: #fff;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        transition: all 0.3s ease;
        width: 100%;
        height: 44px;
        font-family: 'Tajawal', sans-serif;
        font-size: 1rem;
    }

    .date-input-wrapper .input-minimal[type="date"]:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.06);
        outline: none;
    }

    .date-input-wrapper .input-icon {
        position: absolute;
        left: 0.8rem;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.9rem;
        pointer-events: none;
        z-index: 2;
    }

    .form-label-minimal {
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .form-label-minimal .req { color: #ef4444; }

    /* BUTTONS */
    .btn-success-new {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        border: none;
        color: #fff;
        padding: 0.6rem 2rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 16px rgba(34,197,94,0.2);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-success-new:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(34,197,94,0.3);
        color: #fff;
    }

    .btn-success-new:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
    }

    .btn-danger-new {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        border: none;
        color: #fff;
        padding: 0.6rem 2rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 16px rgba(239,68,68,0.2);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-danger-new:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(239,68,68,0.3);
        color: #fff;
    }

    .btn-outline-new {
        border: 2px solid #e2e8f0;
        background: transparent;
        color: #64748b;
        padding: 0.6rem 1.5rem;
        border-radius: 12px;
        font-weight: 500;
        font-size: 1rem;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-outline-new:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
        transform: translateY(-2px);
    }

    .divider-minimal {
        border: none;
        border-top: 1px solid #f1f3f5;
        margin: 1.2rem 0;
    }

    /* RESPONSIVE */
    @media (max-width: 992px) {
        .selection-row { grid-template-columns: 1fr; }
        .stock-grid { grid-template-columns: 1fr 1fr; }
        .unit-select-wrapper .unit-info-row { flex-direction: column; align-items: stretch; }
        .unit-select-wrapper .unit-info-row .unit-select-box { min-width: auto; }
        .info-row { grid-template-columns: 1fr; }
    }

    @media (max-width: 576px) {
        .adjustment-container { padding: 0 0.6rem; }
        .header-new { padding: 0.8rem; flex-direction: column; text-align: center; }
        .header-new .brand { flex-direction: column; text-align: center; }
        .card-new .card-body-new { padding: 1rem; }
        .stock-grid { grid-template-columns: 1fr; }
        .stock-item .stock-number { font-size: 1.5rem; }
        .d-flex.justify-content-between { flex-direction: column; gap: 0.8rem; align-items: stretch !important; }
        .btn-success-new, .btn-danger-new { width: 100%; justify-content: center; }
    }

    /* SELECT2 */
    .select2-container--default .select2-selection--single {
        height: 44px !important;
        border-radius: 10px !important;
        border: 2px solid #e2e8f0 !important;
        padding: 0.1rem 0.3rem !important;
        background: #fff !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px !important;
        color: #0f172a !important;
        font-size: 1rem !important;
        padding-right: 1.5rem !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 42px !important; }

    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #2563eb !important;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.06) !important;
    }

    .select2-dropdown {
        border-radius: 10px !important;
        border: 2px solid #e2e8f0 !important;
        box-shadow: 0 8px 25px rgba(0,0,0,0.04) !important;
    }

    .select2-results__option {
        padding: 0.4rem 1rem !important;
        font-size: 0.9rem !important;
    }

    .select2-results__option--highlighted {
        background: #eff6ff !important;
        color: #0f172a !important;
    }
</style>

<?php $__env->startSection('content'); ?>
<div class="adjustment-page">
    <div class="adjustment-container">

        <!-- HEADER -->
        <div class="header-new">
            <div class="brand">
                <div class="logo-icon"><i class="fas fa-sync-alt"></i></div>
                <div class="brand-text">
                    <h2>تصحيح <span>الجرد</span></h2>
                    <p>تعديل رصيد منتج في وحدة محددة</p>
                </div>
            </div>
            <div class="header-actions-new">
                <span class="date-chip"><i class="far fa-calendar-alt"></i> <span id="current-date"></span></span>
            </div>
        </div>

        <!-- MAIN CARD -->
        <div class="card-new">
            <div class="card-body-new">

                <form action="<?php echo e(route('stock_movements.store_stock_movements')); ?>" method="POST" id="adjustmentForm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="movement_type" value="adjustment">
                    <input type="hidden" name="selected_unit_id" id="selected_unit_id">
                    <input type="hidden" name="difference" id="difference_hidden">

                    <!-- SELECTION ROW -->
                    <div class="selection-row">
                        <div class="col-item">
                            <div class="step-badge">
                                <span class="num active" id="step1Num">١</span>
                                <span class="step-label-text active" id="label1">المخزن</span>
                            </div>
                            <div class="form-minimal">
                                <div class="input-group input-group-minimal">
                                    <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                                    <select name="warehouse_id" id="warehouse_id" class="input-minimal select2" required>
                                        <option value="">— اختر المخزن —</option>
                                        <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-item" id="productCol" style="opacity:0.5;pointer-events:none;">
                            <div class="step-badge">
                                <span class="num" id="step2Num">٢</span>
                                <span class="step-label-text" id="label2">المنتج</span>
                            </div>
                            <div class="form-minimal">
                                <div class="input-group input-group-minimal">
                                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                    <select name="product_ids[]" id="product_id" class="input-minimal select2" required disabled>
                                        <option value="">— اختر المنتج —</option>
                                        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($product->id); ?>"><?php echo e($product->name); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STOCK DISPLAY -->
                    <div class="stock-display" id="stockDisplay">
                        <div class="stock-grid">
                            <div class="stock-item current-box">
                                <div class="stock-tag"><i class="fas fa-archive"></i> الرصيد الحالي</div>
                                <div class="stock-number blue" id="current_stock">0.000</div>
                                <div class="stock-sub">رصيد المنتج في المخزن</div>
                            </div>
                            <div class="stock-item new-box">
                                <div class="stock-tag"><i class="fas fa-pen"></i> الرصيد الجديد</div>
                                <div class="stock-number green" id="new_stock_display">0.000</div>
                                <div class="stock-sub">الرصيد بعد التصحيح</div>
                            </div>
                            <div class="stock-item diff-box">
                                <div class="stock-tag"><i class="fas fa-exchange-alt"></i> الفرق</div>
                                <div class="stock-number gray" id="difference_display">0.000</div>
                                <div class="stock-sub" id="difference_type">لا تغيير</div>
                            </div>
                        </div>
                    </div>

                    <!-- NEW STOCK INPUT -->
                    <div class="input-highlight" id="newStockInput">
                        <div class="form-minimal">
                            <label for="new_stock" class="form-label-minimal">
                                <i class="fas fa-sort-numeric-up"></i> الرصيد الجديد للمنتج <span class="req">*</span>
                            </label>
                            <div class="input-group input-group-minimal">
                                <span class="input-group-text"><i class="fas fa-pen"></i></span>
                                <input type="number" step="0.001" name="new_stock" id="new_stock" 
                                       class="input-minimal" placeholder="أدخل الرصيد الجديد" required>
                                <span class="input-group-text">وحدة</span>
                            </div>
                            <div class="helper-text">
                                <i class="fas fa-info-circle"></i> سيتم حساب الفرق تلقائياً
                            </div>
                        </div>
                    </div>

                    <!-- UNIT SELECT - تحت الأرصدة (ظاهر دائماً) -->
                    <div class="unit-select-section" id="unitSelectSection">
                        <div class="section-title">
                            <i class="fas fa-layer-group"></i> ⬅️ اختر الوحدة المراد تطبيق التصحيح عليها
                            <span class="badge-info" id="unitInfoBadge">0 وحدة</span>
                        </div>

                        <div class="unit-select-wrapper">
                            <div class="unit-info-row">
                                <div class="unit-select-box">
                                    <div class="form-minimal">
                                        <div class="input-group input-group-minimal">
                                            <span class="input-group-text"><i class="fas fa-layer-group"></i></span>
                                            <select name="unit_id" id="unit_id" class="input-minimal select2" required>
                                                <option value="">— اختر الوحدة —</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="unit-balance-box">
                                    <span class="label"><i class="fas fa-box"></i> رصيد الوحدة:</span>
                                    <span class="value" id="unit_balance_display">0.000</span>
                                </div>
                                <div class="unit-action-box">
                                    <span class="label"><i class="fas fa-exchange-alt"></i> سيتم:</span>
                                    <span class="value zero" id="unit_action_display">لا تغيير</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DATE & REASON -->
                    <div class="info-row" id="dateSection" style="display:none;">
                        <div class="form-minimal">
                            <label for="movement_date" class="form-label-minimal">
                                <i class="fas fa-calendar-day"></i> تاريخ التصحيح <span class="req">*</span>
                            </label>
                            <div class="date-input-wrapper">
                                <input type="date" name="movement_date" id="movement_date" class="input-minimal" required>
                                <span class="input-icon"><i class="fas fa-calendar-alt"></i></span>
                            </div>
                        </div>
                        <div class="form-minimal">
                            <label for="adjustment_reason" class="form-label-minimal">
                                <i class="fas fa-pen"></i> سبب التصحيح <span style="color:#94a3b8;font-weight:400;font-size:0.7rem;">(اختياري)</span>
                            </label>
                            <div class="input-group input-group-minimal">
                                <span class="input-group-text" style="height:44px;"><i class="fas fa-comment"></i></span>
                                <input type="text" name="adjustment_reason" id="adjustment_reason"
                                       class="input-minimal" placeholder="سبب التصحيح ...">
                            </div>
                        </div>
                    </div>

                    <hr class="divider-minimal">

                    <!-- ACTIONS -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <button type="button" class="btn-outline-new" id="resetBtn">
                            <i class="fas fa-undo"></i> إعادة تعيين
                        </button>
                        <div class="d-flex gap-3 flex-wrap">
                            <button type="submit" class="btn-success-new" id="submitBtn" disabled>
                                <i class="fas fa-check-circle"></i> تأكيد التصحيح
                            </button>
                            <a href="<?php echo e(route('stock_movements.index')); ?>" class="btn-danger-new">
                                <i class="fas fa-times-circle"></i> إلغاء
                            </a>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // ===== 1. التاريخ =====
    let today = new Date().toISOString().split('T')[0];
    $('#movement_date').val(today);
    $('#current-date').text(new Date().toLocaleDateString('ar-EG', {
        year: 'numeric', month: 'long', day: 'numeric'
    }));

    // ===== 2. Select2 =====
    $('#product_id, #warehouse_id, #unit_id').select2({
        width: '100%',
        dir: 'rtl',
        dropdownAutoWidth: true
    });

    // ===== 3. اختيار المخزن =====
    $('#warehouse_id').on('change', function() {
        let warehouseId = $(this).val();
        if (warehouseId) {
            $('#productCol').css({ opacity: 1, pointerEvents: 'auto' });
            $('#product_id').prop('disabled', false);
            $('#product_id').closest('.select2').find('.select2-selection').css({ opacity: 1, cursor: 'pointer' });
            $('#step2Num').addClass('active');
            $('#label2').addClass('active');
            
            $('#unit_id').prop('disabled', true);
            
            loadUnits(warehouseId);
        } else {
            resetAll();
        }
    });

    // ===== 4. اختيار المنتج =====
    $('#product_id').on('change', function() {
        let productId = $(this).val();
        let warehouseId = $('#warehouse_id').val();

        if (productId && warehouseId) {
            loadProductStock(productId, warehouseId);
            loadUnitsStockBatch(warehouseId, productId);
        } else {
            resetProductSelection();
        }
    });

    // ===== 5. جلب الوحدات =====
    function loadUnits(warehouseId) {
        $.ajax({
            url: "<?php echo e(url('stock-movements/warehouse-units')); ?>/" + warehouseId,
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                let unitSelect = $('#unit_id');
                unitSelect.empty().append('<option value="">— اختر الوحدة —</option>');
                
                if (data.length === 0) {
                    unitSelect.append('<option value="" disabled>لا توجد وحدات</option>');
                    $('#unitInfoBadge').text('0 وحدة');
                    return;
                }

                data.forEach(function(unit) {
                    unitSelect.append('<option value="' + unit.id + '" data-balance="0">' + unit.unit_name + '</option>');
                });

                $('#unitInfoBadge').text(data.length + ' وحدة');
                unitSelect.prop('disabled', false);
                unitSelect.trigger('change');
            },
            error: function() {
                $('#unit_id').empty().append('<option value="">— خطأ —</option>');
            }
        });
    }

    // ===== 6. جلب أرصدة جميع الوحدات دفعة واحدة =====
    function loadUnitsStockBatch(warehouseId, productId) {
        $('#unit_id').prop('disabled', true);
        $('#unit_id').find('option[value!=""]').each(function() {
            $(this).text($(this).text().split(' (رصيد:')[0]);
        });

        $.ajax({
            url: "<?php echo e(route('stock_movements.units.stock.batch', ['warehouseId' => 'WAREHOUSE_ID', 'productId' => 'PRODUCT_ID'])); ?>"
                .replace('WAREHOUSE_ID', warehouseId)
                .replace('PRODUCT_ID', productId),
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if (data.success && data.units) {
                    let unitSelect = $('#unit_id');
                    let selectedValue = unitSelect.val();
                    
                    data.units.forEach(function(unit) {
                        let option = unitSelect.find('option[value="' + unit.id + '"]');
                        if (option.length) {
                            let text = option.text().split(' (رصيد:')[0];
                            option.text(text + ' (رصيد: ' + unit.balance.toFixed(3) + ')');
                            option.data('balance', unit.balance);
                        }
                    });

                    $('#unit_id').prop('disabled', false);
                    $('#unit_id').closest('.select2').find('.select2-selection').css({ opacity: 1, cursor: 'pointer' });
                    
                    if (selectedValue) {
                        unitSelect.val(selectedValue).trigger('change');
                    }
                }
                $('#unit_id').prop('disabled', false);
            },
            error: function() {
                $('#unit_id').prop('disabled', false);
                $('#unit_id').closest('.select2').find('.select2-selection').css({ opacity: 1, cursor: 'pointer' });
            }
        });
    }

    // ===== 7. اختيار الوحدة =====
    $('#unit_id').on('change', function() {
        let unitId = $(this).val();
        let productId = $('#product_id').val();
        
        if (unitId && productId) {
            let balance = parseFloat($(this).find('option:selected').data('balance')) || 0;
            $('#selected_unit_id').val(unitId);
            $('#unit_balance_display').text(balance.toFixed(3));
            
            let difference = parseFloat($('#difference_hidden').val()) || 0;
            updateUnitAction(difference, balance);
            checkSubmitButton();
        } else {
            $('#selected_unit_id').val('');
            checkSubmitButton();
        }
    });

    // ===== 8. جلب رصيد المنتج =====
    function loadProductStock(productId, warehouseId) {
        $.ajax({
            url: "<?php echo e(route('stock_movements.total.stock', ['warehouseId' => 'WAREHOUSE_ID', 'productId' => 'PRODUCT_ID'])); ?>"
                .replace('WAREHOUSE_ID', warehouseId)
                .replace('PRODUCT_ID', productId),
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                let currentStock = data.total_stock || 0;
                $('#current_stock').text(currentStock.toFixed(3));
                $('#current_stock').data('value', currentStock);
                
                $('#stockDisplay').fadeIn(200);
                $('#newStockInput').fadeIn(200);
                $('#dateSection').fadeIn(200);
                
                $('#new_stock').val('');
                $('#new_stock_display').text('0.000');
                $('#difference_display').text('0.000').removeClass('green red').addClass('gray');
                $('#difference_type').html('<span class="badge-change-new zero">● لا تغيير</span>');
            },
            error: function() {
                $('#current_stock').text('0.000').data('value', 0);
            }
        });
    }

    // ===== 9. تغيير الرصيد الجديد =====
    $('#new_stock').on('input', function() {
        calculateDifference();
    });

    // ===== 10. حساب الفرق =====
    function calculateDifference() {
        let currentStock = parseFloat($('#current_stock').data('value')) || 0;
        let newStock = parseFloat($('#new_stock').val()) || 0;
        let difference = newStock - currentStock;
        
        $('#difference_display').text(difference.toFixed(3));
        
        if (difference > 0.001) {
            $('#difference_display').removeClass('gray red').addClass('green');
            $('#difference_type').html('<span class="badge-change-new up">▲ زيادة</span>');
            $('#new_stock_display').text(newStock.toFixed(3)).removeClass('red').addClass('green');
        } else if (difference < -0.001) {
            $('#difference_display').removeClass('gray green').addClass('red');
            $('#difference_type').html('<span class="badge-change-new down">▼ نقص</span>');
            $('#new_stock_display').text(newStock.toFixed(3)).removeClass('green').addClass('red');
        } else {
            $('#difference_display').removeClass('green red').addClass('gray');
            $('#difference_type').html('<span class="badge-change-new zero">● لا تغيير</span>');
            $('#new_stock_display').text(newStock.toFixed(3)).removeClass('green red').addClass('gray');
        }
        
        $('#difference_hidden').val(difference);
        
        let unitId = $('#unit_id').val();
        if (unitId) {
            let balance = parseFloat($('#unit_id').find('option:selected').data('balance')) || 0;
            updateUnitAction(difference, balance);
        }
        
        checkSubmitButton();
    }

    // ===== 11. تحديث إجراء الوحدة =====
    function updateUnitAction(difference, unitBalance) {
        let actionEl = $('#unit_action_display');
        
        if (difference > 0.001) {
            actionEl.text('+' + difference.toFixed(3) + ' (إضافة)');
            actionEl.removeClass('zero negative').addClass('positive');
        } else if (difference < -0.001) {
            let newBalance = unitBalance + difference;
            if (newBalance < 0) {
                actionEl.html('⚠️ سالب (' + newBalance.toFixed(3) + ')');
                actionEl.removeClass('zero positive').addClass('negative');
            } else {
                actionEl.text(difference.toFixed(3) + ' (خصم)');
                actionEl.removeClass('zero positive').addClass('negative');
            }
        } else {
            actionEl.text('لا تغيير');
            actionEl.removeClass('positive negative').addClass('zero');
        }
    }

    // ===== 12. التحقق من زر التأكيد =====
    function checkSubmitButton() {
        let productId = $('#product_id').val();
        let newStock = $('#new_stock').val();
        let unitId = $('#unit_id').val();
        let difference = parseFloat($('#difference_hidden').val()) || 0;
        
        if (productId && newStock && unitId && Math.abs(difference) > 0.0001) {
            $('#submitBtn').prop('disabled', false);
        } else {
            $('#submitBtn').prop('disabled', true);
        }
    }

    // ===== 13. إعادة تعيين =====
    function resetAll() {
        $('#warehouse_id').val(null).trigger('change');
        $('#product_id').val(null).trigger('change');
        $('#product_id').prop('disabled', true);
        $('#productCol').css({ opacity: 0.5, pointerEvents: 'none' });
        $('#step2Num').removeClass('active');
        $('#label2').removeClass('active');
        
        $('#unit_id').val(null).trigger('change');
        $('#unit_id').prop('disabled', true);
        
        resetProductSelection();
        $('#stockDisplay').hide();
        $('#newStockInput').hide();
        $('#dateSection').hide();
        $('#submitBtn').prop('disabled', true);
        $('#unit_id').empty().append('<option value="">— اختر الوحدة —</option>');
        $('#unitInfoBadge').text('0 وحدة');
        $('#unit_balance_display').text('0.000');
        $('#unit_action_display').text('لا تغيير').removeClass('positive negative').addClass('zero');
    }

    function resetProductSelection() {
        $('#current_stock').text('0.000').data('value', 0);
        $('#new_stock').val('');
        $('#new_stock_display').text('0.000');
        $('#difference_display').text('0.000').removeClass('green red').addClass('gray');
        $('#difference_type').html('<span class="badge-change-new zero">● لا تغيير</span>');
        $('#difference_hidden').val(0);
        $('#selected_unit_id').val('');
    }

    // ===== 14. زر إعادة التعيين =====
    $('#resetBtn').click(function() { 
        resetAll(); 
    });

    // ===== 15. التحقق قبل الإرسال =====
    $('#submitBtn').click(function(e) {
        let warehouseId = $('#warehouse_id').val();
        let productId = $('#product_id').val();
        let newStock = $('#new_stock').val();
        let unitId = $('#unit_id').val();
        let difference = parseFloat($('#difference_hidden').val()) || 0;

        if (!warehouseId) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'تنبيه', text: 'الرجاء اختيار المخزن', confirmButtonColor: '#2563eb' });
            return false;
        }
        if (!productId) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'تنبيه', text: 'الرجاء اختيار المنتج', confirmButtonColor: '#2563eb' });
            return false;
        }
        if (!unitId) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'تنبيه', text: 'الرجاء اختيار الوحدة', confirmButtonColor: '#2563eb' });
            return false;
        }
        if (!newStock || parseFloat(newStock) < 0) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'تنبيه', text: 'الرجاء إدخال رصيد جديد صحيح', confirmButtonColor: '#2563eb' });
            return false;
        }
        if (Math.abs(difference) < 0.0001) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'تنبيه', text: 'لا يوجد تغيير في الرصيد', confirmButtonColor: '#2563eb' });
            return false;
        }

        let unitBalance = parseFloat($('#unit_id').find('option:selected').data('balance')) || 0;
        let newUnitBalance = unitBalance + difference;
        
        if (newUnitBalance < 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: '⚠️ تحذير',
                text: 'سيصبح رصيد الوحدة سالباً (' + newUnitBalance.toFixed(3) + ')',
                confirmButtonColor: '#dc2626'
            });
            return false;
        }

        $('#selected_unit_id').val(unitId);

        e.preventDefault();
        Swal.fire({
            icon: 'question',
            title: 'تأكيد التصحيح',
            html: `
                <div style="text-align:right;direction:rtl;font-family:'Tajawal',sans-serif;">
                    <div style="background:#f8fafc;padding:0.8rem;border-radius:10px;margin-bottom:0.6rem;">
                        <p style="margin:0.1rem 0;"><strong>المنتج:</strong> ${$('#product_id option:selected').text()}</p>
                        <p style="margin:0.1rem 0;"><strong>الوحدة:</strong> ${$('#unit_id option:selected').text().split(' (رصيد:')[0]}</p>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;background:#f8fafc;padding:0.8rem;border-radius:10px;">
                        <div style="text-align:right;"><strong>الرصيد الحالي:</strong><br><span style="font-size:1rem;font-weight:700;">${$('#current_stock').text()}</span></div>
                        <div style="text-align:right;"><strong>الرصيد الجديد:</strong><br><span style="font-size:1rem;font-weight:700;color:#2563eb;">${parseFloat(newStock).toFixed(3)}</span></div>
                        <div style="grid-column:span 2;text-align:center;padding:0.4rem;border-radius:6px;background:${difference > 0 ? '#dcfce7' : '#fee2e2'};">
                            <strong style="color:${difference > 0 ? '#16a34a' : '#dc2626'};font-size:1rem;">
                                الفرق: ${difference > 0 ? '+' : ''}${difference.toFixed(3)}
                            </strong>
                        </div>
                        <div style="grid-column:span 2;text-align:center;padding:0.4rem;border-radius:6px;background:#dbeafe;">
                            <strong style="color:#1e40af;font-size:1rem;">
                                رصيد الوحدة الجديد: ${newUnitBalance.toFixed(3)}
                            </strong>
                        </div>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonColor: '#22c55e',
            cancelButtonColor: '#ef4444',
            confirmButtonText: 'نعم، تأكيد',
            cancelButtonText: 'إلغاء',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $('#adjustmentForm').submit();
            }
        });
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/stock_movements/create.blade.php ENDPATH**/ ?>