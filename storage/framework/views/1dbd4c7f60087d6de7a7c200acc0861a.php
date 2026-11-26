

<?php $__env->startSection('title', 'تقرير حركة صنف'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="fas fa-exchange-alt me-2"></i> تقرير حركة صنف</h4>
        </div>
        <div class="card-body">
            <!-- فلترة -->
            <div class="card border-primary mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i> فلترة التقرير</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="<?php echo e(route('project-stocks-reports.product-movement')); ?>">
                        <div class="row">
                            <!-- ✅ المشروع -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-danger">
                                    <i class="fas fa-building me-1"></i> المشروع <span class="text-danger">*</span>
                                </label>
                                <select name="project_id" id="project_filter" class="form-control select2" style="width: 100%;" required>
                                    <option value="">-- اختر مشروع --</option>
                                    <?php $__currentLoopData = $projects ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($project->id); ?>" <?php echo e(($projectId ?? '') == $project->id ? 'selected' : ''); ?>>
                                            <?php echo e($project->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            
                            <!-- ✅ الوحدة -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-layer-group me-1"></i> الوحدة
                                </label>
                                <select name="project_unit_id" id="unit_filter" class="form-control select2" style="width: 100%;">
                                    <option value="">جميع الوحدات</option>
                                    <?php $__currentLoopData = $projectUnits ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($unit->id); ?>"
                                            data-warehouse-id="<?php echo e($unit->warehouse_id); ?>"
                                            <?php echo e(($projectUnitId ?? '') == $unit->id ? 'selected' : ''); ?>>
                                            <?php echo e($unit->unit_name); ?> (<?php echo e($unit->warehouse->name ?? 'غير محدد'); ?>)
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            
                            <!-- ✅ الصنف -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold text-danger">
                                    <i class="fas fa-box me-1"></i> الصنف <span class="text-danger">*</span>
                                </label>
                                <select name="product_id" class="form-control select2" style="width: 100%;" required>
                                    <option value="">-- اختر صنف --</option>
                                    <?php $__currentLoopData = $products ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($prod->id); ?>" <?php echo e(($product->id ?? '') == $prod->id ? 'selected' : ''); ?>>
                                            <?php echo e($prod->name); ?> (<?php echo e($prod->unit); ?>)
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            
                            <!-- ✅ الفترة -->
                            <div class="col-md-3">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-calendar me-1"></i> الفترة
                                </label>
                                <div class="row">
                                    <div class="col-6">
                                        <input type="date" name="date_from" class="form-control" value="<?php echo e($dateFrom); ?>">
                                    </div>
                                    <div class="col-6">
                                        <input type="date" name="date_to" class="form-control" value="<?php echo e($dateTo); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-12 mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i> عرض التقرير
                                </button>
                                <a href="<?php echo e(route('project-stocks-reports.product-movement')); ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-redo me-1"></i> إعادة تعيين
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ✅ عرض الحركات -->
            <?php if(isset($error)): ?>
                <div class="alert alert-warning text-center py-4">
                    <i class="fas fa-info-circle fa-3x mb-3"></i>
                    <h4><?php echo e($error); ?></h4>
                </div>
            <?php elseif(isset($product) && $product): ?>
                <!-- عرض الملخص -->
                <?php if($summary): ?>
                <div class="row mb-4" id="summaryCards">
                    <div class="col-md-2">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h6>المطلوب</h6>
                                <h3><?php echo e(number_format($summary['total_requested'], 2)); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h6>المستلم</h6>
                                <h3><?php echo e(number_format($summary['total_received'], 2)); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-danger text-white">
                            <div class="card-body text-center">
                                <h6>المصروف</h6>
                                <h3><?php echo e(number_format($summary['total_dispatched'], 2)); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h6>المرتجع</h6>
                                <h3><?php echo e(number_format($summary['total_returned'], 2)); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h6>الرصيد الحالي</h6>
                                <h3><?php echo e(number_format($summary['current_balance'], 2)); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white">
                            <div class="card-body text-center">
                                <h6>متاح للإرجاع</h6>
                                <h3><?php echo e(number_format($summary['available_for_return'], 2)); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- جدول الحركات -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped DataTable" id="movementsTable">
                        <thead class="bg-dark text-white ">
                            <tr>
                                <th>#</th>
                                <th>التاريخ</th>
                                <th>نوع الحركة</th>
                                <th>المرجع</th>
                                <th>الوحدة</th>
                                <th class="text-center">الكمية</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e($index + 1); ?></td>
                                <td>
                                    <?php echo e($movement->formatted_date ?? ''); ?>

                                    <br>
                                    <small class="text-muted"><?php echo e($movement->hijri_date ?? ''); ?></small>
                                </td>
                                <td>
                                    <span class="badge 
                                        <?php if($movement->movement_type == 'طلب شراء'): ?> bg-info
                                        <?php elseif($movement->movement_type == 'استلام بضاعة'): ?> bg-success
                                        <?php elseif($movement->movement_type == 'صرف مشروع'): ?> bg-danger
                                        <?php elseif($movement->movement_type == 'صرف مجمع'): ?> bg-warning
                                        <?php elseif($movement->movement_type == 'مرتجع صرف'): ?> bg-primary
                                        <?php elseif($movement->movement_type == 'تحويل صادر'): ?> bg-secondary
                                        <?php elseif($movement->movement_type == 'تحويل وارد'): ?> bg-secondary
                                        <?php else: ?> bg-dark
                                        <?php endif; ?>
                                    ">
                                        <?php echo e($movement->movement_type); ?>

                                    </span>
                                </td>
                                <td><?php echo e($movement->reference ?? '-'); ?></td>
                                <td><?php echo e($movement->unit_name ?? '-'); ?></td>
                                <td class="text-center <?php echo e($movement->quantity_class ?? ''); ?>">
                                    <?php echo e($movement->quantity_display ?? number_format($movement->quantity, 2)); ?>

                                </td>
                                <td><?php echo e($movement->notes ?? '-'); ?></td>
                            </tr>
                           
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- JavaScript -->
<script>
$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر...',
        allowClear: true
    });
    
    // ===== فلترة حسب المشروع لتحديث الوحدات =====
    function loadMovementUnits(projectId) {
        const $unitFilter = $('#unit_filter');
        const current = $unitFilter.val();
        $.ajax({
            url: "<?php echo e(route('project-stocks-reports.units-by-project')); ?>",
            method: 'GET',
            data: projectId ? { project_id: projectId } : {},
            success: function(response) {
                if (response.success) {
                    $unitFilter.empty();
                    $unitFilter.append('<option value="">جميع الوحدات</option>');
                    response.units.forEach(function(unit) {
                        $unitFilter.append(
                            `<option value="${unit.id}" data-warehouse-id="${unit.project_id || ''}">${unit.unit_name} (${unit.warehouse_name})</option>`
                        );
                    });
                    if (current && $unitFilter.find('option[value="' + current + '"]').length) {
                        $unitFilter.val(current);
                    }
                    $unitFilter.trigger('change');
                }
            },
            error: function() {
                console.error('Error loading units');
            }
        });
    }

    $('#project_filter').on('change', function() {
        loadMovementUnits($(this).val());
    });
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/project_stocks/product_movement.blade.php ENDPATH**/ ?>