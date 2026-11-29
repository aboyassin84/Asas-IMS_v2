
<?php $__env->startSection('title', 'إدارة السقالات والجكات'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('scaffolds._theme', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="sc-shell">
    <div class="sc-hero">
        <div>
            <h4>إدارة السقالات والجكات</h4>
            <p>أرصدة الأصناف حسب المخزن، مع النقل والحركات والتركيبات.</p>
        </div>
        <div class="sc-hero-actions">
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('scaffolds.create')): ?>
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="fas fa-plus me-1"></i> إضافة صنف</button>
            <?php endif; ?>
            <a href="<?php echo e(route('scaffolds.assemblies.index')); ?>" class="btn btn-ghost">التركيبات</a>
            <a href="<?php echo e(route('scaffolds.report')); ?>" class="btn btn-ghost">تقرير الأرصدة</a>
        </div>
    </div>
    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="sc-stats">
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-layer-group"></i></span><div><div class="sc-stat-label">إجمالي الأصناف</div><div class="sc-stat-value"><?php echo e($scaffolds->count()); ?></div></div></div>
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-helmet-safety"></i></span><div><div class="sc-stat-label">سقالات</div><div class="sc-stat-value"><?php echo e($scaffolds->where('category', 'scaffold')->count()); ?></div></div></div>
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-screwdriver-wrench"></i></span><div><div class="sc-stat-label">جكات / أخرى</div><div class="sc-stat-value"><?php echo e($scaffolds->where('category', 'other')->count()); ?></div></div></div>
        <div class="sc-stat"><span class="sc-stat-ico"><i class="fas fa-warehouse"></i></span><div><div class="sc-stat-label">مخازن بها رصيد</div><div class="sc-stat-value"><?php echo e($warehousesWithBalance); ?></div></div></div>
    </div>

    <div class="sc-panel">
        <div class="sc-filter">
            <div><label class="form-label">بحث</label><input type="text" id="searchInput" class="form-control" placeholder="اسم أو كود..."></div>
            <div><label class="form-label">النوع</label>
                <select id="categoryFilter" class="form-select">
                    <option value="">الكل</option>
                    <option value="scaffold">سقالات</option>
                    <option value="other">جكات / أخرى</option>
                </select>
            </div>
        </div>
        <table class="table table-bordered table-hover align-middle mb-0" id="scaffoldsTable">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>الكود</th>
                    <th>النوع</th>
                    <th>الاسم</th>
                    <th>الأبعاد</th>
                    <th>إجمالي الرصيد</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $scaffolds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $total = $item->balances->sum('quantity'); ?>
                    <tr data-category="<?php echo e($item->category); ?>">
                        <td><?php echo e($loop->iteration); ?></td>
                        <td><span class="c-ltr"><?php echo e($item->code); ?></span></td>
                        <td>
                            <?php if($item->isScaffold()): ?>
                                <span class="badge" style="background:#1a2029;">سقالة</span>
                            <?php else: ?>
                                <span class="badge" style="background:#d4a856;color:#1a2029;">جاكة</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo e($item->name); ?></strong>
                            <?php if($item->description): ?><br><small class="text-muted"><?php echo e(\Illuminate\Support\Str::limit($item->description, 40)); ?></small><?php endif; ?>
                        </td>
                        <td><?php echo e($item->dimensions); ?></td>
                        <td>
                            <strong><?php echo e(number_format($total)); ?></strong>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('scaffolds.update')): ?>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#balanceModal<?php echo e($item->id); ?>" title="تحديث الرصيد"><i class="fas fa-chart-line"></i></button>
                            <?php endif; ?>
                        </td>
                        <td class="sc-actions">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('scaffolds.update')): ?>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo e($item->id); ?>" title="تعديل"><i class="fas fa-pen"></i></button>
                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#transferModal<?php echo e($item->id); ?>" title="نقل"><i class="fas fa-right-left"></i></button>
                            <?php endif; ?>
                            <a href="<?php echo e(route('scaffolds.movements', $item->id)); ?>" class="btn btn-sm btn-info text-white" title="الحركات"><i class="fas fa-clock-rotate-left"></i></a>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('scaffolds.update')): ?>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo e($item->id); ?>" title="حذف"><i class="fas fa-trash"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a2029;color:#fff;">
                <h5 class="modal-title">إضافة صنف جديد</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?php echo e(route('scaffolds.store')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">النوع</label>
                        <select name="category" id="addCategory" class="form-select" required>
                            <option value="scaffold">سقالة</option>
                            <option value="other">جاكة / أخرى</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الاسم</label><input type="text" name="name" class="form-control" required></div>
                    <div id="addDimensionsDiv" class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">الطول (م)</label><input type="number" step="0.01" name="length" class="form-control"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">العرض (م)</label><input type="number" step="0.01" name="width" class="form-control"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">الارتفاع (م)</label><input type="number" step="0.01" name="height" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">الوصف</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn sc-btn-gold">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $__currentLoopData = $scaffolds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<div class="modal fade" id="editModal<?php echo e($item->id); ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#d4a856;"><h5 class="modal-title">تعديل: <?php echo e($item->name); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="<?php echo e(route('scaffolds.update', $item->id)); ?>" method="POST">
                <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">النوع</label>
                        <select name="category" class="form-select" required>
                            <option value="scaffold" <?php if($item->category === 'scaffold'): echo 'selected'; endif; ?>>سقالة</option>
                            <option value="other" <?php if($item->category === 'other'): echo 'selected'; endif; ?>>جاكة / أخرى</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الاسم</label><input type="text" name="name" class="form-control" value="<?php echo e($item->name); ?>" required></div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">الطول</label><input type="number" step="0.01" name="length" class="form-control" value="<?php echo e($item->length); ?>"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">العرض</label><input type="number" step="0.01" name="width" class="form-control" value="<?php echo e($item->width); ?>"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">الارتفاع</label><input type="number" step="0.01" name="height" class="form-control" value="<?php echo e($item->height); ?>"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">الوصف</label><textarea name="description" class="form-control" rows="2"><?php echo e($item->description); ?></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-warning">تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal<?php echo e($item->id); ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white"><h5 class="modal-title">تأكيد الحذف</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p>حذف <strong><?php echo e($item->name); ?></strong>؟</p>
                <?php if($item->balances->sum('quantity') > 0): ?>
                    <div class="alert alert-warning">لا يمكن الحذف: الرصيد الحالي <?php echo e(number_format($item->balances->sum('quantity'))); ?>.</div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <?php if($item->balances->sum('quantity') == 0): ?>
                    <form action="<?php echo e(route('scaffolds.destroy', $item->id)); ?>" method="POST"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-danger">حذف</button></form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="balanceModal<?php echo e($item->id); ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a2029;color:#fff;"><h5 class="modal-title">تحديث رصيد: <?php echo e($item->name); ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <form action="<?php echo e(route('scaffolds.update-balance')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="scaffold_id" value="<?php echo e($item->id); ?>">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">المخزن</label>
                        <select name="warehouse_id" class="form-select" required>
                            <option value="">— اختر —</option>
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $qty = $item->balances->where('warehouse_id', $warehouse->id)->first()?->quantity ?? 0; ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?> (الحالي: <?php echo e(number_format($qty)); ?>)</option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الكمية الجديدة</label><input type="number" name="quantity" class="form-control" min="0" required></div>
                    <div class="mb-3"><label class="form-label">السبب</label><textarea name="reason" class="form-control" rows="2"></textarea></div>
                    <div class="mb-3"><label class="form-label">اسم المستلم</label><input type="text" name="receiver_name" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn sc-btn-gold">تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="transferModal<?php echo e($item->id); ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background:#198754;color:#fff;"><h5 class="modal-title">نقل: <?php echo e($item->name); ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <form action="<?php echo e(route('scaffolds.transfer')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="scaffold_id" value="<?php echo e($item->id); ?>">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">من مخزن</label>
                        <select name="from_warehouse_id" class="form-select" required>
                            <option value="">— اختر —</option>
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $qty = $item->balances->where('warehouse_id', $warehouse->id)->first()?->quantity ?? 0; ?>
                                <?php if($qty > 0): ?>
                                    <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?> (<?php echo e(number_format($qty)); ?>)</option>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">إلى مخزن</label>
                        <select name="to_warehouse_id" class="form-select" required>
                            <option value="">— اختر —</option>
                            <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">الكمية</label><input type="number" name="quantity" class="form-control" min="1" required></div>
                    <div class="mb-3"><label class="form-label">السبب</label><textarea name="reason" class="form-control" rows="2"></textarea></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">المسلّم</label><input type="text" name="delivered_by" class="form-control"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">المستلِم</label><input type="text" name="received_by" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success">نقل</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<script>
document.getElementById('searchInput')?.addEventListener('keyup', function () {
    var value = this.value.toLowerCase();
    document.querySelectorAll('#scaffoldsTable tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(value) ? '' : 'none';
    });
});
document.getElementById('categoryFilter')?.addEventListener('change', function () {
    var category = this.value;
    document.querySelectorAll('#scaffoldsTable tbody tr').forEach(function (row) {
        row.style.display = !category || row.dataset.category === category ? '' : 'none';
    });
});
document.getElementById('addCategory')?.addEventListener('change', function () {
    document.getElementById('addDimensionsDiv').style.display = this.value === 'scaffold' ? '' : 'none';
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/scaffolds/index.blade.php ENDPATH**/ ?>