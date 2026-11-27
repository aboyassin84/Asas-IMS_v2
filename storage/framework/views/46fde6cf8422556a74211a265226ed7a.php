

<?php $__env->startSection('title', 'إصدار عهدة'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('custodies._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="custody-shell">
    <div class="c-hero">
        <div>
            <h4>إصدار عهدة</h4>
            <p>السند يُحفظ كما هو. أي رجوع أو نقل أو تلف يكون حركة جديدة.</p>
        </div>
        <div class="c-hero-actions">
            <a href="<?php echo e(route('custodies.index')); ?>" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="POST" action="<?php echo e(route('custodies.store')); ?>" class="c-panel" id="issue-form">
        <?php echo csrf_field(); ?>
        <div class="c-panel-head">بيانات الإصدار</div>
        <div class="c-panel-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">الشخص</label>
                    <select name="custody_holder_id" class="form-select" required>
                        <option value="">اختر</option>
                        <?php $__currentLoopData = $holders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $holder): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($holder->id); ?>" <?php if(old('custody_holder_id') == $holder->id): echo 'selected'; endif; ?>><?php echo e($holder->name); ?> — <?php echo e($holder->identifier); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">المخزن</label>
                    <select name="warehouse_id" id="warehouse_id" class="form-select" required>
                        <option value="">اختر</option>
                        <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($warehouse->id); ?>" <?php if(old('warehouse_id') == $warehouse->id): echo 'selected'; endif; ?>><?php echo e($warehouse->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">الوحدة</label>
                    <select name="project_unit_id" id="project_unit_id" class="form-select" required>
                        <option value="">اختر المخزن أولاً</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تاريخ الإصدار</label>
                    <input type="date" name="custody_date" class="form-control" required value="<?php echo e(old('custody_date', now()->toDateString())); ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">ملاحظة</label>
                    <input name="notes" class="form-control" value="<?php echo e(old('notes')); ?>">
                </div>
            </div>

            <hr>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">الأصناف</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-row">سطر جديد</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle" id="items-table">
                    <thead class="table-dark">
                        <tr>
                            <th>الصنف</th>
                            <th style="width:140px">الكمية</th>
                            <th style="width:180px">موعد الرجوع</th>
                            <th style="width:70px">حذف</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <div class="c-panel-body text-end border-top">
            <button class="btn btn-primary">حفظ العهدة</button>
        </div>
    </form>
</div>

<script>
const unitsBase = <?php echo json_encode(url('/custodies/get-units'), 15, 512) ?>;
const productsUrl = <?php echo json_encode(route('custodies.get_products_by_warehouse'), 15, 512) ?>;
const defaultReturn = <?php echo json_encode(now()->addDays(7)->toDateString(), 15, 512) ?>;
const tbody = document.querySelector('#items-table tbody');
let products = [];
let rowIndex = 0;

function productOptions() {
    if (!products.length) {
        return '<option value="">لا يوجد رصيد متاح في هذه الوحدة</option>';
    }
    return '<option value="">اختر</option>' + products.map(p =>
        `<option value="${p.id}">${p.name} — المتاح ${p.available}</option>`
    ).join('');
}

function addRow() {
    const index = rowIndex++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="items[${index}][product_id]" class="form-select" required>${productOptions()}</select></td>
        <td><input name="items[${index}][quantity]" type="number" min="0.001" step="0.001" class="form-control" required></td>
        <td><input name="items[${index}][expected_return_date]" type="date" class="form-control" required value="${defaultReturn}"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-row">حذف</button></td>
    `;
    tbody.appendChild(tr);
}

document.getElementById('add-row').addEventListener('click', addRow);
tbody.addEventListener('click', (event) => {
    if (event.target.classList.contains('remove-row')) {
        event.target.closest('tr').remove();
    }
});

document.getElementById('warehouse_id').addEventListener('change', async (event) => {
    const unitSelect = document.getElementById('project_unit_id');
    unitSelect.innerHTML = '<option value="">اختر</option>';
    products = [];
    tbody.innerHTML = '';
    if (!event.target.value) return;
    const response = await fetch(`${unitsBase}/${event.target.value}`);
    const units = await response.json();
    units.forEach(unit => {
        unitSelect.insertAdjacentHTML('beforeend', `<option value="${unit.id}">${unit.unit_name}</option>`);
    });
});

document.getElementById('project_unit_id').addEventListener('change', async (event) => {
    products = [];
    tbody.innerHTML = '';
    if (!event.target.value) return;
    const response = await fetch(`${productsUrl}?project_unit_id=${event.target.value}`);
    products = await response.json();
    addRow();
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/create.blade.php ENDPATH**/ ?>