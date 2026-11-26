
<?php $__env->startSection('title', 'أذون تحويلات المخازن'); ?>
<?php $__env->startSection('content'); ?>
<div class="container-fluid">
<div class="col-12 mx-auto">
<div class="card shadow-lg border-0">
<!-- Header -->
<div class="card-header bg-gradient-primary text-white py-3">
<div class="d-flex justify-content-between align-items-center">
<h4 class="mb-0">
<i class="fas fa-exchange-alt me-2"></i>
أذون تحويلات المخازن
</h4>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
<a href="<?php echo e(route('warehouse_transfers.create')); ?>" class="btn btn-light btn-lg">
<i class="fas fa-plus-circle me-2"></i>
إصدار إذن تحويل
</a>
<?php endif; ?>
</div>
</div>
<div class="card-body p-4">
<!-- فلتر متقدم -->
<div class="filter-section filter-card mb-4 p-3 rounded-3 shadow-sm">
<div class="row g-3 align-items-end justify-content-center">
<div class="col-md-2">
<div class="filter-field filter-from">
<label class="form-label fw-bold" for="date_from">
<i class="fas fa-calendar-alt me-1"></i>
من تاريخ
</label>
<input type="date" name="date_from" id="date_from"
class="form-control"
value="<?php echo e(request('date_from', $defaultDateFrom ?? now()->subMonths(2)->format('Y-m-d'))); ?>">
</div>
</div>
<div class="col-md-2">
<div class="filter-field filter-to">
<label class="form-label fw-bold" for="date_to">
<i class="fas fa-calendar-check me-1"></i>
إلى تاريخ
</label>
<input type="date" name="date_to" id="date_to"
class="form-control"
value="<?php echo e(request('date_to', $defaultDateTo ?? now()->format('Y-m-d'))); ?>">
</div>
</div>
<div class="col-md-2">
<div class="filter-field filter-from-warehouse">
<label class="form-label fw-bold" for="from_warehouse_id">
<i class="fas fa-warehouse me-1"></i>
من مخزن
</label>
<select name="from_warehouse_id" id="from_warehouse_id" class="form-select select2 select2-manual">
<option value="">الكل</option>
<?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<option value="<?php echo e($warehouse->id); ?>" <?php echo e(request('from_warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
<?php echo e($warehouse->name); ?>

</option>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
</div>
</div>
<div class="col-md-2">
<div class="filter-field filter-to-warehouse">
<label class="form-label fw-bold" for="to_warehouse_id">
<i class="fas fa-warehouse me-1"></i>
إلى مخزن
</label>
<select name="to_warehouse_id" id="to_warehouse_id" class="form-select select2 select2-manual">
<option value="">الكل</option>
<?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<option value="<?php echo e($warehouse->id); ?>" <?php echo e(request('to_warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
<?php echo e($warehouse->name); ?>

</option>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
</div>
</div>
<div class="col-md-2">
<div class="filter-field filter-status">
<label class="form-label fw-bold" for="status_filter">
<i class="fas fa-tag me-1"></i>
الحالة
</label>
<select name="status" id="status_filter" class="form-select select2 select2-manual">
<option value="all">الكل</option>
<option value="pending" <?php echo e(request('status') == 'pending' ? 'selected' : ''); ?>>⏳ قيد الانتظار</option>
<option value="in_transit" <?php echo e(request('status') == 'in_transit' ? 'selected' : ''); ?>>🚚 في الطريق</option>
<option value="completed" <?php echo e(request('status') == 'completed' ? 'selected' : ''); ?>>✅ مكتمل</option>
</select>
</div>
</div>
<div class="col-md-2">
<button id="filter_btn" class="btn btn-primary w-100 py-2">
<i class="fas fa-search me-2"></i>
بحث
</button>
</div>
</div>
</div>

<!-- ========== بطاقات الإحصائيات ========== -->
<div class="row g-3 mb-4" id="stats_cards">
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي التحويلات</h6>
<h3 class="mb-0 text-primary"><?php echo e($stats['total'] ?? 0); ?></h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-warning bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">⏳ قيد الانتظار</h6>
<h3 class="mb-0 text-warning"><?php echo e($stats['pending'] ?? 0); ?></h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">🚚 في الطريق</h6>
<h3 class="mb-0 text-info"><?php echo e($stats['in_transit'] ?? 0); ?></h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">✅ مكتمل</h6>
<h3 class="mb-0 text-success"><?php echo e($stats['completed'] ?? 0); ?></h3>
</div>
</div>
</div>
<?php else: ?>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي التحويلات</h6>
<h3 class="mb-0 text-primary"><?php echo e($stats['total'] ?? 0); ?></h3>
</div>
</div>
</div>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-warning bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">⏳ قيد الانتظار</h6>
<h3 class="mb-0 text-warning"><?php echo e($stats['pending'] ?? 0); ?></h3>
</div>
</div>
</div>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">✅ مكتمل</h6>
<h3 class="mb-0 text-success"><?php echo e($stats['completed'] ?? 0); ?></h3>
</div>
</div>
</div>
<?php endif; ?>
</div>

<!-- تبويبات العرض -->
<ul class="nav nav-pills mb-4 justify-content-center gap-2" id="transferTabs" role="tablist">
<li class="nav-item" role="presentation">
<button class="nav-link active px-4 py-2" id="table-tab" data-bs-toggle="tab" data-bs-target="#table-view" type="button" role="tab">
<i class="fas fa-table me-2"></i>
عرض جدولي
<span class="badge bg-secondary ms-2"><?php echo e($transfersCount); ?></span>
</button>
</li>
<li class="nav-item" role="presentation">
<button class="nav-link px-4 py-2" id="details-tab" data-bs-toggle="tab" data-bs-target="#details-view" type="button" role="tab">
<i class="fas fa-boxes me-2"></i>
عرض تفصيلي بالأصناف
<span class="badge bg-secondary ms-2" id="total_products_count">0</span>
</button>
</li>
<li class="nav-item" role="presentation">
<button class="nav-link px-4 py-2" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories-view" type="button" role="tab">
<i class="fas fa-tags me-2"></i>
عرض بالفئات
<span class="badge bg-secondary ms-2" id="total_categories_count">0</span>
</button>
</li>
</ul>

<!-- محتوى التبويبات -->
<div class="tab-content" id="transferTabsContent">

<!-- ========== التبويب الأول: عرض جدولي ========== -->
<div class="tab-pane fade show active" id="table-view" role="tabpanel">
<div class="table-responsive rounded-3">
<table class="table table-hover table-striped align-middle mb-0" id="transfersTable">
<thead class="table-dark">
<tr>
<th class="text-center">#</th>
<th class="text-center">رقم الإذن</th>
<th class="text-center">التاريخ</th>
<th class="text-center">من</th>
<th class="text-center">إلى</th>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<th class="text-center">القيمة</th>
<?php endif; ?>
<th class="text-center">الحالة</th>
<th class="text-center">المنشئ</th>
<th class="text-center">الإجراءات</th>
</tr>
</thead>
<tbody></tbody>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<?php if($transfersCount > 0): ?>
<tfoot>
<tr class="table-active fw-bold">
<td colspan="5" class="text-center">الإجمالي الكلي</td>
<td class="text-center text-success">
<?php echo e(number_format($grandTotal ?? 0, 2)); ?>

<small class="text-muted d-block">د.ل</small>
</td>
<td colspan="3"></td>
</tr>
</tfoot>
<?php endif; ?>
<?php endif; ?>
</table>
</div>
</div>

<!-- ========== التبويب الثاني: عرض تفصيلي بالأصناف (أعمدة مدمجة للشاشة والطباعة) ========== -->
<div class="tab-pane fade" id="details-view" role="tabpanel">
<div class="row g-4">
<!-- بطاقة إحصائيات سريعة -->
<div class="col-12">
<div class="row g-3" id="details_stats">
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الأصناف</h6>
<h3 class="mb-0 text-primary" id="stat_total_items">0</h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الكميات</h6>
<h3 class="mb-0 text-success" id="stat_total_qty">0</h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">عدد التحويلات</h6>
<h3 class="mb-0 text-info" id="stat_total_transfers">0</h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-danger bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">💰 إجمالي التكلفة</h6>
<h3 class="mb-0 text-danger" id="stat_total_cost">0.00</h3>
</div>
</div>
</div>
<?php else: ?>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الأصناف</h6>
<h3 class="mb-0 text-primary" id="stat_total_items">0</h3>
</div>
</div>
</div>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الكميات</h6>
<h3 class="mb-0 text-success" id="stat_total_qty">0</h3>
</div>
</div>
</div>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">عدد التحويلات</h6>
<h3 class="mb-0 text-info" id="stat_total_transfers">0</h3>
</div>
</div>
</div>
<?php endif; ?>
</div>
</div>
<!-- فلتر الصنف -->
<div class="col-12">
<div class="row">
<div class="col-md-4">
<div class="filter-field filter-product">
<label class="form-label fw-bold" for="product_filter">
<i class="fas fa-box me-1"></i>
الصنف / الباركود
</label>
<select name="product_filter" id="product_filter" class="form-select select2 select2-manual">
<option value="">جميع الأصناف</option>
<?php $__currentLoopData = $allProducts ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
    $codes = is_array($product->barcodes) ? array_filter($product->barcodes) : [];
    $barcode = count($codes) ? implode(' - ', $codes) : '';
?>
<option value="<?php echo e($product->id); ?>" data-barcode="<?php echo e($barcode); ?>">
<?php echo e($product->name); ?><?php if($barcode): ?> — <?php echo e($barcode); ?><?php endif; ?>
</option>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
</div>
</div>
<!-- زر تصدير Excel -->
<div class="col-md-4 d-flex align-items-end">
<button class="btn btn-success w-100 py-2 custom-export-btn" id="exportExcelBtn" style="border-radius: 12px;">
<i class="fas fa-file-excel me-2"></i>
تصدير Excel (تفاصيل الأصناف)
</button>
</div>
</div>
</div>
<!-- جدول الأصناف التفصيلي (أعمدة مدمجة للشاشة والطباعة) -->
<div class="col-12">
<div class="card border-0 shadow-sm">
<div class="card-header bg-gradient-light d-flex justify-content-between align-items-center">
<h6 class="mb-0">
<i class="fas fa-list-ul text-primary me-2"></i>
تفاصيل الأصناف في التحويلات
</h6>
<div>
<span class="badge bg-primary" id="filtered_count">0</span>
<span class="text-muted ms-2">صنف</span>
</div>
</div>
<div class="card-body p-0">
<div class="table-responsive">
<table class="table table-hover table-striped mb-0" id="detailsTable">
<thead class="table-dark">
<tr>
<th class="text-center">#</th>
<th class="text-center">اسم المنتج</th>
<th class="text-center">رقم التحويل / التاريخ</th>
<th class="text-center">من</th>
<th class="text-center">إلى</th>
<th class="text-center">الكمية</th>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<th class="text-center">سعر الوحدة</th>
<th class="text-center">الإجمالي</th>
<?php endif; ?>
<th class="text-center">الحالة</th>
</tr>
</thead>
<tbody id="details_table_body">
<tr>
<td colspan="9" class="text-center py-4 text-muted">
<div class="spinner-border text-primary" role="status">
<span class="visually-hidden">جاري التحميل...</span>
</div>
<div class="mt-2">جاري تحميل البيانات...</div>
</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>

<!-- ========== التبويب الثالث: عرض بالفئات ========== -->
<div class="tab-pane fade" id="categories-view" role="tabpanel">
<div class="row g-4">
<!-- بطاقة إحصائيات سريعة -->
<div class="col-12">
<div class="row g-3" id="categories_stats">
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الفئات</h6>
<h3 class="mb-0 text-primary" id="stat_total_categories">0</h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الكميات</h6>
<h3 class="mb-0 text-success" id="stat_categories_qty">0</h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">عدد التحويلات</h6>
<h3 class="mb-0 text-info" id="stat_categories_transfers">0</h3>
</div>
</div>
</div>
<div class="col-md-3 col-6">
<div class="card border-0 shadow-sm bg-danger bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">💰 إجمالي القيمة</h6>
<h3 class="mb-0 text-danger" id="stat_categories_cost">0.00</h3>
</div>
</div>
</div>
<?php else: ?>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الفئات</h6>
<h3 class="mb-0 text-primary" id="stat_total_categories">0</h3>
</div>
</div>
</div>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">إجمالي الكميات</h6>
<h3 class="mb-0 text-success" id="stat_categories_qty">0</h3>
</div>
</div>
</div>
<div class="col-md-4 col-4">
<div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100">
<div class="card-body text-center">
<h6 class="text-muted mb-1">عدد التحويلات</h6>
<h3 class="mb-0 text-info" id="stat_categories_transfers">0</h3>
</div>
</div>
</div>
<?php endif; ?>
</div>
</div>
<!-- في قسم فلتر الفئة -->
<div class="col-12">
    <div class="row">
        <div class="col-md-4">
            <div class="filter-field filter-category">
            <label class="form-label fw-bold" for="category_filter">
                <i class="fas fa-tag me-1"></i>
                فلتر الفئة
            </label>
            <select name="category_filter" id="category_filter" class="form-select select2 select2-manual">
                <option value="">جميع الفئات</option>
                <?php $__currentLoopData = $categories ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($category->id); ?>">
                    <?php echo e($category->name); ?>

                </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            </div>
        </div>
        <!-- ✅ زر طباعة التقرير -->
        <div class="col-md-4 d-flex align-items-end">
            <button class="btn btn-primary w-100 py-2" id="printCategoriesBtn" style="border-radius: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;">
                <i class="fas fa-print me-2"></i>
                طباعة تقرير الفئات
            </button>
        </div>
    </div>
</div>
<!-- جدول الفئات -->
<div class="col-12">
<div class="card border-0 shadow-sm">
<div class="card-header bg-gradient-light d-flex justify-content-between align-items-center">
<h6 class="mb-0">
<i class="fas fa-list-ul text-primary me-2"></i>
تجميع الأصناف حسب الفئات
</h6>
<div>
<span class="badge bg-primary" id="filtered_categories_count">0</span>
<span class="text-muted ms-2">فئة</span>
</div>
</div>
<div class="card-body p-0">
<div class="table-responsive">
<table class="table table-hover table-striped mb-0" id="categoriesTable">
<thead class="table-dark">
<tr>
<th class="text-center">#</th>
<th class="text-center">اسم الفئة</th>
<th class="text-center">عدد الأصناف</th>
<th class="text-center">إجمالي الكمية</th>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
<th class="text-center">إجمالي القيمة</th>
<?php endif; ?>
<th class="text-center">عدد التحويلات</th>
</tr>
</thead>
<tbody id="categories_table_body">
<tr>
<td colspan="6" class="text-center py-4 text-muted">
<div class="spinner-border text-primary" role="status">
<span class="visually-hidden">جاري التحميل...</span>
</div>
<div class="mt-2">جاري تحميل بيانات الفئات...</div>
</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div>

<!-- تضمين مكتبات Excel -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/file-saver@2.0.5/dist/FileSaver.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
window.warehouseTransferRows = <?php echo json_encode($transferRows ?? [], 15, 512) ?>;

document.addEventListener('DOMContentLoaded', function() {
    document.body.classList.add('warehouse-transfers-page');

    var select2Base = {
        dir: "rtl",
        width: '100%',
        dropdownCssClass: 'filter-select-dropdown',
        language: {
            noResults: function() {
                return "لا توجد نتائج";
            }
        },
        placeholder: "اختر...",
        allowClear: true
    };

    function centeredOption(item) {
        return window.jQuery('<span class="opt-line"></span>').text(item.text || '');
    }

    function productOption(item) {
        if (!item.id) {
            return centeredOption(item);
        }
        var barcode = item.element ? (item.element.getAttribute('data-barcode') || '') : '';
        var name = item.text || '';
        if (barcode) {
            var suffix = ' — ' + barcode;
            if (name.slice(-suffix.length) === suffix) {
                name = name.slice(0, -suffix.length);
            }
        }
        var $line = window.jQuery('<span class="opt-line"></span>');
        $line.append(window.jQuery('<span class="opt-name"></span>').text(name));
        if (barcode) {
            $line.append(window.jQuery('<span class="opt-barcode"></span>').text(barcode));
        }
        return $line;
    }

    function initTransferSelect2() {
        var $jq = window.jQuery;
        if (!$jq || !$jq.fn.select2) {
            return;
        }
        $jq('.select2-manual').each(function() {
            if ($jq(this).hasClass('select2-hidden-accessible')) {
                $jq(this).select2('destroy');
            }
        });
        $jq('.select2-manual').not('#product_filter').select2($jq.extend({}, select2Base, {
            templateResult: centeredOption,
            templateSelection: centeredOption
        }));
        $jq('#product_filter').select2($jq.extend({}, select2Base, {
            templateResult: productOption,
            templateSelection: productOption
        }));
    }

    if (window.jQuery) {
        window.jQuery(function() {
            setTimeout(initTransferSelect2, 0);
        });
    } else {
        setTimeout(initTransferSelect2, 0);
    }
});

$(document).ready(function () {

// ============================================================
// ========== دالة تنسيق الطباعة المخصصة للتبويب الثاني (أعمدة مدمجة) ==========
// ============================================================
function customizePrint(win, table) {
    const $body = $(win.document.body);
    const $table = $body.find('table');

    // تغيير اتجاه الصفحة للعربية
    $body.css('direction', 'rtl');

    // إضافة هوامش للصفحة
    $body.css('padding', '20mm 25mm');

    // تحسين تنسيق الجدول
    $table
        .addClass('display')
        .css('width', '100%')
        .css('font-size', '14px')
        .css('border-collapse', 'collapse');

    // هوامش إضافية لداخل الجدول
    $table.find('th, td')
        .css('padding', '8px')
        .css('border', '1px solid #ccc');

    // إعادة ترقيم الصفوف
    $table.find('tbody tr').each(function (index) {
        $(this).find('td:first').html(index + 1);
    });

    const columnCount = $table.find('thead th').length;
    const pageOrientation = columnCount > 6 ? 'landscape' : 'portrait';

    const now = new Date();
    const formattedDate = now.toLocaleDateString('ar-EG') + ' - ' +
        now.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
    const userName = typeof currentUserName !== 'undefined' ? currentUserName : 'مستخدم غير معروف';
    const company = typeof companyName !== 'undefined' ? companyName : 'اسم الشركة';
    const logo = typeof logoUrl !== 'undefined' ? logoUrl : '';

    let titleText = '';
    if (table && table.length > 0) {
        const tableId = table.attr('id');
        if (tableId === 'transfersTable') titleText = 'أذون تحويلات المخازن';
        else if (tableId === 'detailsTable') titleText = 'تفاصيل الأصناف في التحويلات';
        else if (tableId === 'categoriesTable') titleText = 'تجميع الأصناف حسب الفئات';
        else titleText = 'تقرير التحويلات';
    } else {
        titleText = $body.find('h1, h2, h3, h4').first().text().trim() || 'تقرير التحويلات';
    }

    $body.find('.dt-print-title, h1').remove();

    const styles = `
        <style>
            @media print {
                @page { 
                    size: ${pageOrientation}; 
                    margin: 6mm 2mm;
                    @top-center {
                        content: "صفحة " counter(page) " من " counter(pages);
                        font-size: 10px;
                        color: #666;
                    }
                }
                
                * { 
                    -webkit-print-color-adjust: exact !important; 
                    print-color-adjust: exact !important; 
                }
                
                body { 
                    font-family: 'Segoe UI', 'Tahoma', 'Arial', sans-serif; 
                    direction: rtl; 
                    color: #2c3e50; 
                    line-height: 1.5;
                    margin: 0;
                    padding: 0;
                }
                
                .print-header { 
                    text-align: center; 
                    padding: 15px 0; 
                    border-bottom: 3px solid #2c3e50; 
                    margin-bottom: 15px;
                    background: #f8f9fa;
                    border-radius: 8px;
                    padding: 20px;
                }
                
                .print-header img { 
                    max-height: 70px; 
                    margin-bottom: 10px;
                }
                
                .print-header h2 { 
                    margin: 5px 0 10px 0;
                    font-size: 22px;
                    color: #2c3e50;
                    font-weight: 700;
                }
                
                .print-info { 
                    display: flex; 
                    justify-content: space-between; 
                    font-size: 12px; 
                    color: #495057; 
                    border-top: 1px solid #dee2e6; 
                    padding-top: 10px;
                    margin-top: 10px;
                }
                
                .print-page-title { 
                    text-align: center; 
                    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
                    color: white; 
                    font-size: 18px; 
                    font-weight: 700; 
                    padding: 10px 30px; 
                    margin: 15px auto 20px auto; 
                    display: inline-block; 
                    border-radius: 8px; 
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    letter-spacing: 0.5px;
                }
                
                table { 
                    width: 100% !important; 
                    border-collapse: collapse !important; 
                    background: white; 
                    border-radius: 8px; 
                    overflow: hidden;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
                }
                
                thead tr { 
                    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); 
                    color: white; 
                }
                
                thead th { 
                    text-align: center !important; 
                    padding: 10px 8px !important; 
                    border: 1px solid #2c3e50 !important; 
                    font-size: 13px !important;
                    font-weight: 700;
                    letter-spacing: 0.3px;
                }
                
                tbody td { 
                    text-align: center !important; 
                    padding: 8px 6px !important; 
                    border: 1px solid #dee2e6 !important; 
                    font-size: 12px !important;
                }
                
                tbody tr:nth-child(even) { 
                    background-color: #f8f9fa; 
                }
                
                tbody tr:hover { 
                    background-color: #e9ecef; 
                }
                
                .print-footer { 
                    margin-top: 25px; 
                    text-align: center; 
                    font-size: 11px; 
                    color: #6c757d; 
                    border-top: 2px solid #dee2e6; 
                    padding-top: 15px;
                    background: #f8f9fa;
                    border-radius: 8px;
                    padding: 15px 20px;
                }
                
                .print-footer p { 
                    margin: 5px 0; 
                }
                
                .print-footer strong { 
                    color: #2c3e50; 
                }
                
                .badge-status {
                    display: inline-block;
                    padding: 3px 10px;
                    border-radius: 20px;
                    font-size: 11px;
                    font-weight: 600;
                }
                
                .badge-success { background: #28a745; color: white; }
                .badge-danger { background: #dc3545; color: white; }
                .badge-warning { background: #ffc107; color: #212529; }
                .badge-info { background: #17a2b8; color: white; }
                
                .no-print {
                    display: none !important;
                }
                
                caption, title, .dt-print-title, body > h1:first-of-type { 
                    display: none !important; 
                }
            }
        </style>
    `;

    const header = `
        <div class="print-header">
            ${logo ? `<img src="${logo}" alt="الشعار">` : ''}
            <h2>${company}</h2>
            <div class="print-info">
                <div><strong>📅 التاريخ:</strong> ${formattedDate}</div>
                <div><strong>👤 الطباعة بواسطة:</strong> ${userName}</div>
            </div>
        </div>
        <div style="text-align: center;">
            <div class="print-page-title">${titleText}</div>
        </div>
    `;

    const footer = `
        <div class="print-footer">
            <p><strong>${company}</strong> - تم إنشاء هذا التقرير بواسطة منظومة إدارة المخازن و التوريدات</p>
            <p style="font-size: 10px; color: #999; margin-top: 5px;">
                تم الطباعة في ${formattedDate} | الصفحة <span class="page-number"></span>
            </p>
        </div>
    `;

    $(win.document.head).append(styles);
    $body.prepend(header);
    $body.append(footer);

    // تنسيق الأرقام
    $table.find('tbody td').each(function() {
        const text = $(this).text().trim();
        if (!isNaN(text) && text !== '' && text.length > 0) {
            $(this).css('text-align', 'center');
            $(this).css('font-weight', '500');
        }
    });

    // تحويل الحالات إلى شارات ملونة
    $table.find('tbody td').each(function() {
        const text = $(this).text().trim().toLowerCase();
        const statusColors = {
            'نشط': 'badge-success',
            'مفعل': 'badge-success',
            'موافق': 'badge-success',
            'غير نشط': 'badge-danger',
            'معطل': 'badge-danger',
            'مرفوض': 'badge-danger',
            'قيد الانتظار': 'badge-warning',
            'معلق': 'badge-warning',
            'جديد': 'badge-info',
            'مكتمل': 'badge-success',
            'في الطريق': 'badge-info'
        };
        
        for (const [key, value] of Object.entries(statusColors)) {
            if (text === key) {
                $(this).html(`<span class="badge-status ${value}">${$(this).text()}</span>`);
                break;
            }
        }
    });
}

// ============================================================
// ========== دالة الحصول على عنوان الجدول ==========
// ============================================================
function getTableTitle(table) {
    if (table && table.length > 0) {
        const tableId = table.attr('id');
        if (tableId === 'transfersTable') return 'أذون تحويلات المخازن';
        if (tableId === 'detailsTable') return 'تفاصيل الأصناف في التحويلات';
        if (tableId === 'categoriesTable') return 'تجميع الأصناف حسب الفئات';
    }
    return 'تقرير التحويلات';
}

// ============================================================
// ========== متغيرات عامة ==========
// ============================================================
var currentDetailsData = [];
var detailsDataTableInstance = null;
var categoriesDataTableInstance = null;
var mainDataTableInstance = null;

window.currentUserName = '<?php echo e(auth()->user()->name ?? "مستخدم"); ?>';
window.companyName = '<?php echo e(config("app.name", "الشركة")); ?>';
window.logoUrl = '<?php echo e(asset("images/logo.png")); ?>';

document.body.classList.add('warehouse-transfers-page');

// ============================================================
// ========== إعدادات DataTable العامة ==========
// ============================================================
function getDTLanguage() {
    return {
        "lengthMenu": "عرض _MENU_ بالصفحة",
        "zeroRecords": "لا توجد سجلات متاحة",
        "info": "عرض _START_ إلى _END_ من أصل _TOTAL_ سجل",
        "infoEmpty": "لا توجد سجلات متاحة",
        "infoFiltered": "(مفلتر من _MAX_ سجل)",
        "paginate": {
            "first": "الأولى",
            "last": "الأخيرة",
            "next": "التالية",
            "previous": "السابقة"
        },
        "search": "",
        "searchPlaceholder": "🔍 اكتب للبحث..."
    };
}

// ============================================================
// ========== تهيئة الجدول الرئيسي (التبويب الأول) ==========
// ============================================================
function initMainTable() {
    var table = $('#transfersTable');
    if (table.length === 0) return;

    try {
        if ($.fn.DataTable.isDataTable(table)) {
            table.DataTable().destroy();
        }

        var rows = window.warehouseTransferRows || [];
        if (!rows.length) return;

        mainDataTableInstance = table.DataTable({
            "data": rows,
            "deferRender": true,
            "pageLength": 50,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
            "language": getDTLanguage(),
            "dom": '<"top-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"l<"d-flex gap-2"Bf>>rt<"bottom-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
            "order": [[0, 'asc']],
            "columnDefs": [
                { "orderable": false, "targets": [-1] },
                {
                    "className": "text-center",
                    "targets": "_all",
                    "render": function (data, type) {
                        if (type === 'filter' || type === 'sort') {
                            var tmp = document.createElement('div');
                            tmp.innerHTML = data == null ? '' : String(data);
                            return tmp.textContent || tmp.innerText || '';
                        }
                        return data;
                    }
                }
            ],
            "buttons": [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel"></i> Excel',
                    className: 'btn btn-success btn-sm',
                    exportOptions: {
                        columns: ':not(:last-child)',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                tempDiv.querySelectorAll('.no-print').forEach(function(e) { e.remove(); });
                                return tempDiv.textContent.trim();
                            }
                        }
                    },
                    title: 'أذون تحويلات المخازن'
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print"></i> طباعة',
                    className: 'btn btn-primary btn-sm',
                    exportOptions: {
                        columns: ':not(:last-child)',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                tempDiv.querySelectorAll('.no-print').forEach(function(e) { e.remove(); });
                                return tempDiv.textContent.trim();
                            }
                        }
                    },
                    title: 'أذون تحويلات المخازن',
                    customize: function(win) { 
                        customizePrint(win, table); 
                    }
                },
                {
                    extend: 'copy',
                    text: '<i class="fas fa-copy"></i> نسخ',
                    className: 'btn btn-secondary btn-sm',
                    exportOptions: {
                        columns: ':not(:last-child)',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                tempDiv.querySelectorAll('.no-print').forEach(function(e) { e.remove(); });
                                return tempDiv.textContent.trim();
                            }
                        }
                    }
                }
            ],
            "drawCallback": function () {
                applyTableStyling(table);
            },
            "initComplete": function () {
                applyTableStyling(table);
            }
        });
    } catch(e) {
        console.error('Error initializing main table:', e);
    }
}

// ============================================================
// ========== تهيئة جدول التفاصيل (التبويب الثاني - أعمدة مدمجة) ==========
// ============================================================
function initDetailsTable() {
    var table = $('#detailsTable');
    if (table.length === 0) return;

    try {
        if ($.fn.DataTable.isDataTable(table)) {
            try {
                table.DataTable().destroy();
            } catch(e) {
                console.log('Destroy error:', e);
            }
        }

        var rows = table.find('tbody tr');
        var hasRealData = false;
        rows.each(function() {
            if (!$(this).find('.spinner-border').length && !$(this).find('.fa-inbox').length && !$(this).find('.fa-exclamation-circle').length) {
                hasRealData = true;
                return false;
            }
        });

        if (!hasRealData) return;

        var columnDefs = [
            { orderable: false, targets: [0] },
            { className: 'text-center', targets: [0, 2, 5] }
        ];
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        columnDefs.push({ className: 'text-center', targets: [6, 7] });
        <?php endif; ?>

        detailsDataTableInstance = table.DataTable({
            "pageLength": 50,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
            "language": getDTLanguage(),
            "dom": '<"top-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"l<"d-flex gap-2"Bf>>rt<"bottom-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
            "order": [[0, 'asc']],
            "columnDefs": columnDefs,
            "buttons": [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel"></i> Excel',
                    className: 'btn btn-success btn-sm',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                tempDiv.querySelectorAll('.no-print').forEach(function(e) { e.remove(); });
                                return tempDiv.textContent.trim();
                            }
                        }
                    },
                    title: 'تفاصيل الأصناف في التحويلات'
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print"></i> طباعة',
                    className: 'btn btn-primary btn-sm',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                tempDiv.querySelectorAll('.no-print').forEach(function(e) { e.remove(); });
                                return tempDiv.textContent.trim();
                            }
                        }
                    },
                    title: 'تفاصيل الأصناف في التحويلات',
                    customize: function(win) { 
                        customizePrint(win, table); 
                    }
                },
                {
                    extend: 'copy',
                    text: '<i class="fas fa-copy"></i> نسخ',
                    className: 'btn btn-secondary btn-sm',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                tempDiv.querySelectorAll('.no-print').forEach(function(e) { e.remove(); });
                                return tempDiv.textContent.trim();
                            }
                        }
                    }
                }
            ],
            "drawCallback": function () {
                var api = this.api();
                var info = api.page.info();
                $('#filtered_count').text(info.recordsTotal);
                applyTableStyling(table);
            },
            "initComplete": function () {
                var api = this.api();
                $('#filtered_count').text(api.page.info().recordsTotal);
                $('#total_products_count').text(api.page.info().recordsTotal);
                applyTableStyling(table);
            }
        });
    } catch(e) {
        console.error('Error initializing details table:', e);
    }
}

// ============================================================
// ========== تهيئة جدول الفئات (التبويب الثالث) ==========
// ============================================================
function initCategoriesTable() {
    var table = $('#categoriesTable');
    if (table.length === 0) return;

    try {
        if ($.fn.DataTable.isDataTable(table)) {
            try {
                table.DataTable().destroy();
            } catch(e) {
                console.log('Destroy error:', e);
            }
        }

        var rows = table.find('tbody tr');
        var hasRealData = false;
        rows.each(function() {
            if (!$(this).find('.spinner-border').length && !$(this).find('.fa-inbox').length && !$(this).find('.fa-exclamation-circle').length) {
                hasRealData = true;
                return false;
            }
        });

        if (!hasRealData) return;

        categoriesDataTableInstance = table.DataTable({
            "pageLength": 50,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
            "language": getDTLanguage(),
            "dom": '<"top-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"l<"d-flex gap-2"Bf>>rt<"bottom-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
            "order": [[0, 'asc']],
            "columnDefs": [
                { "orderable": false, "targets": [0] },
                { "className": "text-center", "targets": "_all" }
            ],
            "buttons": [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel"></i> Excel',
                    className: 'btn btn-success btn-sm',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                return tempDiv.textContent.trim();
                            }
                        }
                    },
                    title: 'تجميع الأصناف حسب الفئات'
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print"></i> طباعة',
                    className: 'btn btn-primary btn-sm',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                return tempDiv.textContent.trim();
                            }
                        }
                    },
                    title: 'تجميع الأصناف حسب الفئات',
                    customize: function(win) { 
                        customizePrint(win, table); 
                    }
                },
                {
                    extend: 'copy',
                    text: '<i class="fas fa-copy"></i> نسخ',
                    className: 'btn btn-secondary btn-sm',
                    exportOptions: {
                        columns: ':visible',
                        format: {
                            body: function (data, row, column, node) {
                                var tempDiv = document.createElement('div');
                                tempDiv.innerHTML = data;
                                return tempDiv.textContent.trim();
                            }
                        }
                    }
                }
            ],
            "drawCallback": function () {
                var api = this.api();
                var info = api.page.info();
                $('#filtered_categories_count').text(info.recordsTotal);
                $('#total_categories_count').text(info.recordsTotal);
                applyTableStyling(table);
            },
            "initComplete": function () {
                var api = this.api();
                $('#filtered_categories_count').text(api.page.info().recordsTotal);
                $('#total_categories_count').text(api.page.info().recordsTotal);
                applyTableStyling(table);
            }
        });
    } catch(e) {
        console.error('Error initializing categories table:', e);
    }
}

// ============================================================
// ========== تصدير تفاصيل الأصناف إلى Excel (كل بيان في عمود منفصل) ==========
// ============================================================
function exportDetailsToExcel() {
    if (!currentDetailsData || currentDetailsData.length === 0) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'لا توجد بيانات',
                text: 'لا توجد بيانات للتصدير. يرجى تطبيق الفلتر أولاً.',
                confirmButtonText: 'حسناً'
            });
        } else {
            alert('لا توجد بيانات للتصدير.');
        }
        return;
    }

    try {
        if (typeof XLSX === 'undefined') {
            alert('مكتبة Excel غير محملة. يرجى تحديث الصفحة.');
            return;
        }

        var excelData = currentDetailsData.map(function(item, index) {
            var statusMap = {
                'pending': 'قيد الانتظار',
                'in_transit': 'في الطريق',
                'completed': 'مكتمل',
                'cancelled': 'ملغي',
                'rejected': 'مرفوض'
            };
            var statusText = statusMap[item.status] || item.status || 'غير محدد';

            function extractBarcode(value) {
                if (!value) return '';
                if (Array.isArray(value)) {
                    return value.length > 0 ? String(value[0]) : '';
                }
                return String(value);
            }

            var barcode = '';
            if (item.product_barcode) barcode = extractBarcode(item.product_barcode);
            if (!barcode && item.barcode) barcode = extractBarcode(item.barcode);
            if (!barcode && item.barcodes) barcode = extractBarcode(item.barcodes);
            if (!barcode && item.product_code) barcode = extractBarcode(item.product_code);
            if (!barcode && item.code) barcode = extractBarcode(item.code);
            if (!barcode && item.sku) barcode = extractBarcode(item.sku);

            var quantity = parseFloat(item.quantity) || 0;
            if (typeof item.quantity === 'string') {
                quantity = parseFloat(item.quantity.replace(/,/g, '')) || 0;
            }

            var rowData = {
                '#': index + 1,
                'اسم الصنف': item.product_name || 'غير محدد',
                'الكود/الباركود': barcode || 'غير محدد',
                'رقم الإذن': item.invoice_number || 'غير متوفر',
                'تاريخ الإذن': item.transfer_date || 'غير محدد',
                'من مخزن': item.from_warehouse || 'غير محدد',
                'الوحدة المصدرة': item.from_unit || 'غير محدد',
                'إلى مخزن': item.to_warehouse || 'غير محدد',
                'الوحدة الوجهة': item.to_unit || 'غير محدد',
                'الكمية': quantity
            };

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
            rowData['سعر الوحدة'] = parseFloat(item.unit_price || 0).toFixed(2);
            rowData['الإجمالي'] = parseFloat(item.total_price || 0).toFixed(2);
            <?php endif; ?>

            rowData['الحالة'] = statusText;
            rowData['المنشئ'] = item.created_by || 'غير محدد';

            return rowData;
        });

        var wb = XLSX.utils.book_new();
        var ws = XLSX.utils.json_to_sheet(excelData);

        var colWidths = [
            { wch: 6 },
            { wch: 35 },
            { wch: 25 },
            { wch: 18 },
            { wch: 15 },
            { wch: 30 },
            { wch: 20 },
            { wch: 30 },
            { wch: 20 },
            { wch: 12 }
        ];
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        colWidths.push({ wch: 15 });
        colWidths.push({ wch: 15 });
        <?php endif; ?>
        colWidths.push({ wch: 15 });
        colWidths.push({ wch: 20 });

        ws['!cols'] = colWidths;

        XLSX.utils.book_append_sheet(wb, ws, 'تحويلات المخازن');

        var fileName = 'تفاصيل_الأصناف_في_التحويلات_' + new Date().toISOString().slice(0, 10) + '.xlsx';
        XLSX.writeFile(wb, fileName);

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'تم التصدير بنجاح!',
                text: 'تم تصدير ' + excelData.length + ' صنف إلى ملف Excel.',
                timer: 2000,
                showConfirmButton: false
            });
        } else {
            alert('تم تصدير ' + excelData.length + ' صنف بنجاح!');
        }
    } catch (e) {
        console.error('Export error:', e);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'خطأ في التصدير',
                text: 'حدث خطأ أثناء تصدير البيانات: ' + e.message,
                confirmButtonText: 'حسناً'
            });
        } else {
            alert('حدث خطأ أثناء تصدير البيانات: ' + e.message);
        }
    }
}

$('#exportExcelBtn').on('click', function(e) {
    e.preventDefault();
    exportDetailsToExcel();
});

// ============================================================
// ========== تحميل بيانات التفاصيل ==========
// ============================================================
function loadDetailsData() {
    var dateFrom = $('#date_from').val() || '';
    var dateTo = $('#date_to').val() || '';
    var fromWarehouse = $('#from_warehouse_id').val() || '';
    var toWarehouse = $('#to_warehouse_id').val() || '';
    var status = $('#status_filter').val() || 'all';
    var productId = $('#product_filter').val() || '';

    $.ajax({
        url: "<?php echo e(route('warehouse_transfers.details_data')); ?>",
        type: "GET",
        data: {
            date_from: dateFrom,
            date_to: dateTo,
            from_warehouse_id: fromWarehouse,
            to_warehouse_id: toWarehouse,
            status: status,
            product_id: productId
        },
        beforeSend: function() {
            $('#details_table_body').html(
                '<tr><td colspan="9" class="text-center py-4 text-muted">' +
                '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div>' +
                '<div class="mt-2">جاري تحميل البيانات...</div>' +
                '</td></tr>'
            );
            $('#filtered_count').text('0');
        },
        success: function(data) {
            currentDetailsData = data || [];
            renderDetailsTable(data);
            updateStats(data);
            setTimeout(function() {
                initDetailsTable();
            }, 300);
        },
        error: function(xhr) {
            console.error('Error:', xhr);
            currentDetailsData = [];
            $('#details_table_body').html(
                '<tr><td colspan="9" class="text-center py-4 text-danger">' +
                '<i class="fas fa-exclamation-circle fa-3x d-block mb-2"></i>' +
                'حدث خطأ في تحميل البيانات<br>' +
                '<small>' + (xhr.responseJSON?.error || 'خطأ غير معروف') + '</small>' +
                '</td></tr>'
            );
        }
    });
}

// ============================================================
// ========== عرض جدول التفاصيل (أعمدة مدمجة للشاشة والطباعة) ==========
// ============================================================
function renderDetailsTable(data) {
    var tbody = $('#details_table_body');
    tbody.empty();

    if (!data || data.length === 0) {
        tbody.html(
            '<tr><td colspan="9" class="text-center py-4 text-muted">' +
            '<i class="fas fa-inbox fa-3x d-block mb-2"></i>' +
            'لا توجد بيانات مطابقة للفلتر</td></tr>'
        );
        $('#filtered_count').text('0');
        $('#total_products_count').text('0');
        return;
    }

    var statusBadges = {
        'pending': '<span class="badge bg-warning text-dark rounded-pill px-3 py-2">⏳ قيد الانتظار</span>',
        'in_transit': '<span class="badge bg-info text-white rounded-pill px-3 py-2">🚚 في الطريق</span>',
        'completed': '<span class="badge bg-success text-white rounded-pill px-3 py-2">✅ مكتمل</span>',
        'cancelled': '<span class="badge bg-danger text-white rounded-pill px-3 py-2">❌ ملغي</span>'
    };

    $.each(data, function(index, item) {
        var statusBadge = statusBadges[item.status] ||
            '<span class="badge bg-secondary text-white rounded-pill px-3 py-2">' + (item.status || 'غير محدد') + '</span>';

        var barcode = '';
        if (item.product_barcode) barcode = Array.isArray(item.product_barcode) ? (item.product_barcode[0] || '') : item.product_barcode;
        if (!barcode && item.barcode) barcode = Array.isArray(item.barcode) ? (item.barcode[0] || '') : item.barcode;
        if (!barcode && item.product_code) barcode = item.product_code;
        if (!barcode && item.code) barcode = item.code;

        var row = '<tr>';
        row += '<td class="text-center fw-bold">' + (index + 1) + '</td>';
        
        // اسم المنتج + الباركود (مدمجين)
        row += '<td><div class="d-flex flex-column"><span class="fw-bold">' + (item.product_name || 'غير محدد') + '</span><small class="text-muted">' + (barcode || '') + '</small></div></td>';
        
        // رقم التحويل / التاريخ (مدمجين)
        row += '<td class="text-center"><div class="d-flex flex-column"><span class="fw-bold text-primary">' + (item.invoice_number || 'غير متوفر') + '</span><small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>' + (item.transfer_date || '') + '</small></div></td>';
        
        // من (مخزن + وحدة)
        row += '<td><div class="d-flex flex-column"><span class="fw-bold">' + (item.from_warehouse || 'غير محدد') + '</span><small class="text-muted"><i class="fas fa-cube text-info me-1"></i>' + (item.from_unit || 'غير محدد') + '</small></div></td>';
        
        // إلى (مخزن + وحدة)
        row += '<td><div class="d-flex flex-column"><span class="fw-bold">' + (item.to_warehouse || 'غير محدد') + '</span><small class="text-muted"><i class="fas fa-cube text-success me-1"></i>' + (item.to_unit || 'غير محدد') + '</small></div></td>';
        
        row += '<td class="text-center fw-bold"><span class="badge bg-dark-subtle text-dark fs-6 p-2 px-3">' + parseFloat(item.quantity || 0).toFixed(2) + '</span></td>';

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        row += '<td class="text-center fw-bold">' + parseFloat(item.unit_price || 0).toFixed(2) + '</td>';
        row += '<td class="text-center fw-bold text-success">' + parseFloat(item.total_price || 0).toFixed(2) + '</td>';
        <?php endif; ?>

        row += '<td class="text-center">' + statusBadge + '</td>';
        row += '</tr>';

        tbody.append(row);
    });

    $('#filtered_count').text(data.length);
    $('#total_products_count').text(data.length);
}

// ============================================================
// ========== تحديث إحصائيات التفاصيل ==========
// ============================================================
function updateStats(data) {
    if (!data || data.length === 0) {
        $('#stat_total_items').text('0');
        $('#stat_total_qty').text('0');
        $('#stat_total_transfers').text('0');
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        $('#stat_total_cost').text('0.00');
        <?php endif; ?>
        return;
    }

    var totalItems = data.length;
    var totalQty = 0;
    var transferIds = new Set();
    var totalCost = 0;

    $.each(data, function(i, item) {
        var qty = parseFloat(item.quantity) || 0;
        totalQty += qty;
        if (item.transfer_id) transferIds.add(item.transfer_id);
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        var itemTotal = parseFloat(item.total_price) || 0;
        totalCost += itemTotal;
        <?php endif; ?>
    });

    $('#stat_total_items').text(totalItems);
    $('#stat_total_qty').text(totalQty.toFixed(2));
    $('#stat_total_transfers').text(transferIds.size);
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
    $('#stat_total_cost').text(totalCost.toFixed(2));
    <?php endif; ?>
    $('#total_products_count').text(totalItems);
}

// ============================================================
// ========== تحميل بيانات الفئات ==========
// ============================================================
function loadCategoriesData() {
    var dateFrom = $('#date_from').val() || '';
    var dateTo = $('#date_to').val() || '';
    var fromWarehouse = $('#from_warehouse_id').val() || '';
    var toWarehouse = $('#to_warehouse_id').val() || '';
    var status = $('#status_filter').val() || 'all';
    var categoryId = $('#category_filter').val() || '';

    $.ajax({
        url: "<?php echo e(route('warehouse_transfers.categories_data')); ?>",
        type: "GET",
        data: {
            date_from: dateFrom,
            date_to: dateTo,
            from_warehouse_id: fromWarehouse,
            to_warehouse_id: toWarehouse,
            status: status,
            category_id: categoryId
        },
        beforeSend: function() {
            $('#categories_table_body').html(
                '<tr><td colspan="6" class="text-center py-4 text-muted">' +
                '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div>' +
                '<div class="mt-2">جاري تحميل بيانات الفئات...</div>' +
                '</td></tr>'
            );
            $('#filtered_categories_count').text('0');
        },
        success: function(data) {
            renderCategoriesTable(data);
            updateCategoriesStats(data);
            setTimeout(function() {
                initCategoriesTable();
            }, 300);
        },
        error: function(xhr) {
            console.error('Error:', xhr);
            $('#categories_table_body').html(
                '<tr><td colspan="6" class="text-center py-4 text-danger">' +
                '<i class="fas fa-exclamation-circle fa-3x d-block mb-2"></i>' +
                'حدث خطأ في تحميل بيانات الفئات<br>' +
                '<small>' + (xhr.responseJSON?.error || 'خطأ غير معروف') + '</small>' +
                '</td></tr>'
            );
        }
    });
}

// ============================================================
// ========== عرض جدول الفئات ==========
// ============================================================
function renderCategoriesTable(data) {
    var tbody = $('#categories_table_body');
    tbody.empty();

    if (!data || data.length === 0) {
        tbody.html(
            '<tr><td colspan="6" class="text-center py-4 text-muted">' +
            '<i class="fas fa-inbox fa-3x d-block mb-2"></i>' +
            'لا توجد فئات مطابقة للفلتر</td></tr>'
        );
        $('#filtered_categories_count').text('0');
        $('#total_categories_count').text('0');
        return;
    }

    $.each(data, function(index, item) {
        var row = '<tr>';
        row += '<td class="text-center fw-bold">' + (item.index || (index + 1)) + '</td>';
        row += '<td><span class="fw-bold">' + (item.category_name || 'غير محدد') + '</span></td>';
        row += '<td class="text-center"><span class="badge bg-primary">' + (item.product_count || 0) + '</span></td>';
        row += '<td class="text-center fw-bold">' + parseFloat(item.total_quantity || 0).toFixed(2) + '</td>';

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        row += '<td class="text-center fw-bold text-success">' + parseFloat(item.total_value || 0).toFixed(2) + '</td>';
        <?php endif; ?>

        row += '<td class="text-center"><span class="badge bg-info">' + (item.transfer_count || 0) + '</span></td>';
        row += '</tr>';

        tbody.append(row);
    });

    $('#filtered_categories_count').text(data.length);
    $('#total_categories_count').text(data.length);
}

// ============================================================
// ========== تحديث إحصائيات الفئات ==========
// ============================================================
function updateCategoriesStats(data) {
    if (!data || data.length === 0) {
        $('#stat_total_categories').text('0');
        $('#stat_categories_qty').text('0');
        $('#stat_categories_transfers').text('0');
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        $('#stat_categories_cost').text('0.00');
        <?php endif; ?>
        return;
    }

    var totalCategories = data.length;
    var totalQty = 0;
    var totalTransfers = 0;
    var totalCost = 0;

    $.each(data, function(i, item) {
        totalQty += parseFloat(item.total_quantity) || 0;
        totalTransfers += parseInt(item.transfer_count) || 0;
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
        totalCost += parseFloat(item.total_value) || 0;
        <?php endif; ?>
    });

    $('#stat_total_categories').text(totalCategories);
    $('#stat_categories_qty').text(totalQty.toFixed(2));
    $('#stat_categories_transfers').text(totalTransfers);
    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
    $('#stat_categories_cost').text(totalCost.toFixed(2));
    <?php endif; ?>
}

// ============================================================
// ========== تنسيق الجدول ==========
// ============================================================
function applyTableStyling(table) {
    try {
        var wrapper = table.closest('.dataTables_wrapper');
        if (wrapper.length === 0) return;

        var searchInput = wrapper.find('.dataTables_filter input');
        if (searchInput.length > 0) {
            searchInput.addClass('form-control form-control-sm');
            searchInput.css({
                'width': '250px',
                'border-radius': '20px',
                'padding': '6px 15px',
                'border': '2px solid #e9ecef'
            });
        }

        var lengthSelect = wrapper.find('.dataTables_length select');
        if (lengthSelect.length > 0) {
            lengthSelect.addClass('form-select form-select-sm');
            lengthSelect.css({
                'width': '70px',
                'border-radius': '20px',
                'border': '2px solid #e9ecef'
            });
        }
    } catch(e) {
        console.error('Styling error:', e);
    }
}

// ============================================================
// ========== الأحداث ==========
// ============================================================

$('#filter_btn').on('click', function() {
    var dateFrom = $('#date_from').val();
    var dateTo = $('#date_to').val();
    var fromWarehouse = $('#from_warehouse_id').val();
    var toWarehouse = $('#to_warehouse_id').val();
    var status = $('#status_filter').val();

    var url = new URL(window.location.href);
    if (dateFrom) url.searchParams.set('date_from', dateFrom);
    else url.searchParams.delete('date_from');
    if (dateTo) url.searchParams.set('date_to', dateTo);
    else url.searchParams.delete('date_to');
    if (fromWarehouse) url.searchParams.set('from_warehouse_id', fromWarehouse);
    else url.searchParams.delete('from_warehouse_id');
    if (toWarehouse) url.searchParams.set('to_warehouse_id', toWarehouse);
    else url.searchParams.delete('to_warehouse_id');
    if (status && status !== 'all') url.searchParams.set('status', status);
    else url.searchParams.delete('status');

    window.location.href = url.toString();
});

$('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
    var target = $(e.target).attr('data-bs-target');

    if (target === '#details-view') {
        setTimeout(function() {
            loadDetailsData();
        }, 100);
    }

    if (target === '#categories-view') {
        setTimeout(function() {
            loadCategoriesData();
        }, 100);
    }
});

$('#product_filter').on('change', function() {
    if ($('#details-tab').hasClass('active')) {
        loadDetailsData();
    }
});

$('#category_filter').on('change', function() {
    if ($('#categories-tab').hasClass('active')) {
        loadCategoriesData();
    }
});

// ============================================================
// ========== حذف التحويل ==========
// ============================================================
window.deleteTransfer = function(id) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'هل أنت متأكد؟',
            text: "سيتم حذف هذا التحويل نهائياً!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'نعم، احذف',
            cancelButtonText: 'إلغاء'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/warehouse_transfers/' + id,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function() {
                        Swal.fire('تم الحذف!', 'تم حذف التحويل بنجاح.', 'success').then(function() {
                            location.reload();
                        });
                    },
                    error: function() {
                        Swal.fire('خطأ!', 'حدث خطأ أثناء حذف التحويل.', 'error');
                    }
                });
            }
        });
    } else {
        if (confirm('هل أنت متأكد من حذف هذا التحويل؟')) {
            $.ajax({
                url: '/warehouse_transfers/' + id,
                type: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function() {
                    location.reload();
                },
                error: function() {
                    alert('حدث خطأ أثناء حذف التحويل.');
                }
            });
        }
    }
};

// ============================================================
// ========== التهيئة الأولية ==========
// ============================================================
setTimeout(function() {
    initMainTable();
}, 100);

if ($('#details-tab').hasClass('active')) {
    setTimeout(function() {
        loadDetailsData();
    }, 300);
}

if ($('#categories-tab').hasClass('active')) {
    setTimeout(function() {
        loadCategoriesData();
    }, 300);
}

});

// ============================================================
// ========== طباعة تقرير الفئات في صفحة منفصلة ==========
// ============================================================
$('#printCategoriesBtn').on('click', function(e) {
    e.preventDefault();
    
    // جلب قيم الفلتر الحالية
    var dateFrom = $('#date_from').val() || '';
    var dateTo = $('#date_to').val() || '';
    var fromWarehouse = $('#from_warehouse_id').val() || '';
    var toWarehouse = $('#to_warehouse_id').val() || '';
    var status = $('#status_filter').val() || 'all';
    var categoryId = $('#category_filter').val() || '';
    
    // بناء رابط الطباعة مع params
    var url = "<?php echo e(route('warehouse_transfers.print_categories_report')); ?>?" + $.param({
        date_from: dateFrom,
        date_to: dateTo,
        from_warehouse_id: fromWarehouse,
        to_warehouse_id: toWarehouse,
        status: status,
        category_id: categoryId
    });
    
    // فتح صفحة الطباعة في نافذة جديدة
    var printWindow = window.open(url, '_blank', 'width=1200,height=800,scrollbars=yes');
    if (!printWindow) {
        alert('يرجى السماح بالنوافذ المنبثقة لطباعة التقرير.');
    } else {
        printWindow.focus();
    }
});
</script>

<style>
.bg-gradient-primary {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
.bg-gradient-light {
background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}
.bg-warning-subtle { background-color: rgba(255, 193, 7, 0.15) !important; color: #856404 !important; }
.bg-info-subtle { background-color: rgba(13, 202, 240, 0.15) !important; color: #0c5460 !important; }
.bg-success-subtle { background-color: rgba(25, 135, 84, 0.15) !important; color: #0f5132 !important; }
.bg-danger-subtle { background-color: rgba(220, 53, 69, 0.15) !important; color: #842029 !important; }
.bg-dark-subtle { background-color: rgba(33, 37, 41, 0.08) !important; }
.bg-primary-subtle { background-color: rgba(13, 110, 253, 0.12) !important; }

.nav-pills .nav-link {
border-radius: 50px;
font-weight: 500;
transition: all 0.3s ease;
background: #f8f9fa;
color: #495057;
}
.nav-pills .nav-link:hover {
background: #e9ecef;
transform: translateY(-2px);
}
.nav-pills .nav-link.active {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
color: white;
box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}
.nav-pills .nav-link .badge { font-size: 0.75rem; }

.filter-section {
background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
border: 1px solid rgba(0,0,0,0.05);
}

.table > :not(caption) > * > * {
padding: 0.75rem 0.5rem;
vertical-align: middle;
}
.table thead th {
font-size: 0.85rem;
letter-spacing: 0.5px;
border-bottom: 2px solid #dee2e6;
white-space: nowrap;
}

.btn-group .btn {
border-radius: 4px;
margin: 0 2px;
transition: all 0.2s ease;
}
.btn-group .btn:hover { transform: scale(1.1); }

.filter-card .filter-field .form-label,
.filter-field .form-label {
display: flex;
align-items: center;
justify-content: center;
gap: 6px;
margin-bottom: 8px;
}
.filter-card .form-control,
.filter-field .form-control,
.filter-card .select2-container .select2-selection--single,
.filter-field .select2-container .select2-selection--single {
height: 42px !important;
border-radius: 10px !important;
text-align: center;
font-weight: 600;
box-shadow: none !important;
}
.filter-field .select2-container { width: 100% !important; }
.filter-field .select2-selection--single {
display: flex !important;
align-items: center;
}
.filter-field .select2-selection__rendered {
flex: 1;
float: none !important;
text-align: center !important;
padding: 0 28px !important;
line-height: 40px !important;
}
.filter-field .select2-selection__arrow { height: 40px !important; }
body.warehouse-transfers-page .select2-dropdown .select2-results__option {
text-align: center !important;
}
body.warehouse-transfers-page .select2-dropdown .opt-line,
.filter-field .select2-selection__rendered .opt-line {
display: flex;
align-items: center;
justify-content: center;
gap: 8px;
width: 100%;
text-align: center;
}
body.warehouse-transfers-page .opt-barcode,
.filter-field .opt-barcode {
color: #0d6efd !important;
background: #eaf2ff;
border-radius: 6px;
padding: 1px 8px;
font-size: 0.82em;
font-weight: 700;
direction: ltr;
unicode-bidi: isolate;
}
.filter-from .form-control { border-color: #0d6efd; background: #f3f8ff; color: #0b5ed7; }
.filter-from .form-label, .filter-from .form-label i { color: #0d6efd; }
.filter-to .form-control { border-color: #20c997; background: #f1fbf7; color: #0f8a68; }
.filter-to .form-label, .filter-to .form-label i { color: #148f6c; }
.filter-from-warehouse .select2-selection--single { border-color: #dc3545 !important; background: #fff5f5 !important; }
.filter-from-warehouse .select2-selection__rendered,
.filter-from-warehouse .form-label,
.filter-from-warehouse .form-label i { color: #b02a37 !important; }
.filter-to-warehouse .select2-selection--single { border-color: #198754 !important; background: #f2fbf6 !important; }
.filter-to-warehouse .select2-selection__rendered,
.filter-to-warehouse .form-label,
.filter-to-warehouse .form-label i { color: #146c43 !important; }
.filter-status .select2-selection--single { border-color: #0dcaf0 !important; background: #f1fcff !important; }
.filter-status .select2-selection__rendered,
.filter-status .form-label,
.filter-status .form-label i { color: #087990 !important; }
.filter-product .select2-selection--single { border-color: #fd7e14 !important; background: #fff7f0 !important; }
.filter-product .select2-selection__rendered,
.filter-product .form-label,
.filter-product .form-label i { color: #c45c0a !important; }
.filter-category .select2-selection--single { border-color: #6f42c1 !important; background: #f7f3ff !important; }
.filter-category .select2-selection__rendered,
.filter-category .form-label,
.filter-category .form-label i { color: #5a32a3 !important; }

.card { border-radius: 16px; overflow: hidden; }
.card-header { border-bottom: none; }

/* DataTable Styling */
.dataTables_wrapper .top-bar { padding: 10px 0; }
.dataTables_wrapper .bottom-bar { padding: 10px 0; }

.dt-buttons .btn {
border-radius: 20px !important;
padding: 6px 18px !important;
font-size: 13px !important;
margin: 0 3px !important;
transition: all 0.3s ease !important;
}
.dt-buttons .btn:hover {
transform: translateY(-2px);
box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.dataTables_paginate .paginate_button {
border-radius: 20px !important;
padding: 6px 14px !important;
margin: 0 2px !important;
border: 1px solid #dee2e6 !important;
background: white !important;
transition: all 0.3s ease !important;
}
.dataTables_paginate .paginate_button:hover {
background: #2c3e50 !important;
color: white !important;
border-color: #2c3e50 !important;
}
.dataTables_paginate .paginate_button.current {
background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
color: white !important;
border-color: #667eea !important;
}

.custom-export-btn {
background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
border: none !important;
color: white !important;
font-weight: 600 !important;
transition: all 0.3s ease !important;
box-shadow: 0 2px 10px rgba(40, 167, 69, 0.3);
}
.custom-export-btn:hover {
transform: scale(1.03);
box-shadow: 0 4px 20px rgba(40, 167, 69, 0.5);
}

@media (max-width: 768px) {
.nav-pills .nav-link { font-size: 0.8rem; padding: 0.5rem 1rem; }
.filter-section .row > div { margin-bottom: 0.5rem; }
.dt-buttons { flex-wrap: wrap; justify-content: center; margin: 5px 0; }
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/warehouse_transfers/index.blade.php ENDPATH**/ ?>