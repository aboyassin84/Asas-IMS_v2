<?php $__env->startSection('title', 'طلبات التحويل بين المخازن'); ?>

<?php $__env->startSection('content'); ?>
<div class="container">
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white text-center">
            <h4 class="mb-0">📥 طلبات التحويل بين المخازن</h4>
        </div>
        <div class="card-body" id="container">
           <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                <a href="<?php echo e(route('transfer-requests.create')); ?>" class="btn btn-success mb-3">
                    <i class="fas fa-plus"></i> إنشاء طلب تحويل جديد
                </a>
          <?php endif; ?>

            <?php if($requests->isEmpty()): ?>
                <div class="alert alert-info text-center">
                    لا توجد طلبات تحويل.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover text-center DataTable">
                        <thead class="table-primary">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">رقم الطلب</th>
                                <th class="text-center">من مخزن</th>
                                <th class="text-center">إلى مخزن</th>
                                <th class="text-center">التاريخ</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $request): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($loop->iteration); ?></td>
                                    <td><?php echo e($request->request_number); ?></td>
                                    <td><?php echo e($request->fromWarehouse->name); ?></td>
                                    <td><?php echo e($request->toWarehouse->name); ?></td>
                                    <td><?php echo e($request->request_date); ?></td>
                                    <td>
                                        <?php if($request->status === 'pending'): ?>
                                            <span class="badge bg-warning text-dark">في انتظار الموافقة</span>
                                        <?php else: ?>
                                            <span class="badge bg-success text-white">تمت الموافقة</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo e(route('transfer-requests.show', $request->id)); ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i> 
                                        </a>

                                        
                                        <?php if($request->status === 'pending' && auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id)): ?>
                                            <a href="<?php echo e(route('transfer-requests.edit', $request->id)); ?>" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i> 
                                            </a>
                                        <?php endif; ?>

                                        
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/transfer_requests/index.blade.php ENDPATH**/ ?>