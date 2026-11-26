

<?php $__env->startSection('title', 'إدارة متطلبات المشروع'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="alert text-white text-center fw-bold bg-dark mb-0">
                        <h4 class="mb-0">📋 إدارة متطلبات المشروع</h4>
                    </div>
                    <div class="card-body" id="container">
                        <?php if(session('success')): ?>
                            <div class="alert alert-success"><?php echo e(session('success')); ?></div>
                        <?php endif; ?>
                        <?php if(session('error')): ?>
                            <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
                        <?php endif; ?>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label><b>فلترة حسب المخزن:</b></label>
                                <select id="warehouse_filter" class="form-control select2">
                                    <option value="">جميع المخازن</option>
                                    <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($warehouse->id); ?>"
                                            <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                            <?php echo e($warehouse->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                             <?php
                                    $user = auth()->user();
                                ?>

                                <?php if($user->can('منظومة') || $user->can('مدير المشروع')): ?>
                                <div class="col-md-4 text-end">
                                    <a href="<?php echo e(route('project_requirements.create')); ?>" class="btn btn-primary mt-4">➕ إضافة
                                        متطلب جديد</a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover text-center">
                                <thead class="table-success">
                                    <tr>
                                        <th>#</th>
                                        <th>المخزن</th>
                                        <th>وحدة المشروع</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $formattedRequirements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $req): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr>
                                            <td><?php echo e($index + 1); ?></td>
                                            <td><?php echo e($req['warehouse_name']); ?></td>
                                            <td><?php echo e($req['project_unit_name'] ?? '___'); ?></td>
                                            <td>
                                                <a href="<?php echo e(route('project_requirements.showItems', [$req['warehouse_id'], $req['project_unit_id'] ?: 'null'])); ?>"
                                                    class="btn btn-primary btn-sm">👁️ عرض الأصناف</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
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

        .table-hover tbody tr:hover {
            background-color: #f1f3f5;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: 'اختر',
                allowClear: true,
                dir: 'rtl'
            });

            $('#warehouse_filter').on('change', function() {
                let warehouseId = $('#warehouse_filter').val();
                window.location.href = "<?php echo e(route('project_requirements.index')); ?>?warehouse_id=" +
                    warehouseId;
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/project_requirements/index.blade.php ENDPATH**/ ?>