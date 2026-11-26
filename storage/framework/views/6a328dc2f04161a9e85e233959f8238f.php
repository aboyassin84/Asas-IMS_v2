
<?php $__env->startSection('title', 'قائمة إذونات الأستلام'); ?>
<?php $__env->startSection('content'); ?>
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-list me-2"></i>
                قائمة إذونات الإستلام
            </h4>
            <a href="<?php echo e(route('goods-receipts.index')); ?>" class="btn btn-light btn-sm">
                <i class="fas fa-plus-circle me-1"></i> إذن جديد
            </a>
        </div>
        
        <div class="card-body">
            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            
            <!-- فلترة البحث -->
            <form method="GET" class="row mb-4 g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold">🔍 البحث:</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="ابحث برقم الإذن أو المورد..."
                           value="<?php echo e(request('search')); ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">من تاريخ:</label>
                    <input type="date" name="date_from" class="form-control" 
                           value="<?php echo e(request('date_from') ?? \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d')); ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">إلى تاريخ:</label>
                    <input type="date" name="date_to" class="form-control" 
                           value="<?php echo e(request('date_to') ?? \Carbon\Carbon::now()->format('Y-m-d')); ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold">المخزن:</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">جميع المخازن</option>
                        <?php $__currentLoopData = $userWarehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($warehouse->id); ?>" <?php echo e(request('warehouse_id') == $warehouse->id ? 'selected' : ''); ?>>
                                <?php echo e($warehouse->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                
                <div class="col-md-3 d-flex align-items-end">
                    <div class="d-flex gap-2 w-100">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="fas fa-search"></i> بحث
                        </button>
                        <a href="<?php echo e(route('goods-receipts.list')); ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- جدول إذونات الإضافة -->
            <?php if($receipts->count() > 0): ?>
                <div class="table-responsive">
                    <table id="" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                            <tr>
                                <th class="text-center" width="20">#</th>
                                <th class="text-center" width="150">رقم الإذن</th>
                                <th class="text-center" width="120">أمر التوريد</th>
                                <th class="text-center" width="100">المورد</th>
                                <th class="text-center" width="100">المخزن</th>
                                <th class="text-center" width="100">التاريخ</th>
                                <th class="text-center" width="80">عرض</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $receipts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $receipt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="text-center"><?php echo e($loop->iteration); ?></td>
                                    <td>
                                        <strong class="text-primary"><?php echo e($receipt->receipt_number); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo e($receipt->purchaseOrder->order_number ?? '---'); ?>

                                    </td>
                                    <td>
                                        <?php echo e($receipt->supplier->name); ?>

                                    </td>
                                    <td>
                                        <?php echo e($receipt->warehouse->name); ?>

                                    </td>
                                    <td>
                                        <?php echo e($receipt->receipt_date->format('d/m/Y')); ?>

                                    </td>
                                    
                                    <td class="text-center">
                                        <a href="<?php echo e(route('goods-receipts.show', $receipt->id)); ?>" 
                                           class="btn btn-sm btn-outline-primary" title="عرض">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo e(route('goods-receipts.print', $receipt->id)); ?>" 
                                               class="btn btn-sm btn-outline-secondary mt-1" target="_blank" title="'طباعة">
                                                <i class="fas fa-print"></i>
                                            </a>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
                
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">لا توجد إذونات إستلام</h5>
                    <p class="text-muted mb-4">لم يتم العثور على إذونات تطابق معايير البحث</p>
                    <a href="<?php echo e(route('goods-receipts.index')); ?>" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>
                        إنشاء إذن جديد
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // فلترة تلقائية عند تغيير التاريخ
    $('input[type="date"]').on('change', function() {
        if($(this).val()) {
            $('form').submit();
        }
    });
    
    // البحث عند الضغط على Enter
    $('input[name="search"]').on('keypress', function(e) {
        if(e.which === 13) {
            $('form').submit();
        }
    });
});
</script>

<style>


.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}



.text-end {
    text-align: left !important;
    direction: ltr;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/goods_receipts/list.blade.php ENDPATH**/ ?>