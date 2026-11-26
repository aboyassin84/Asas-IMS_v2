

<?php $__env->startSection('title', 'إدارة الحد الأدنى للمخزون'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">إدارة الحد الأدنى للمخزون</h4>
            </div>
            <div class="card-body" id="container">
                <form action="<?php echo e(route('minimum_stock.update')); ?>" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="warehouse_id" class="form-label">المخزن</label>
                            <select name="warehouse_id" id="warehouse_id" class="form-select select2" required>
                                <option value="">اختر المخزن</option>
                                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($warehouse->id); ?>"><?php echo e($warehouse->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered text-center" id="stock_table">
                            <thead class="table-success">
                                <tr>
                                    <th>الصنف</th>
                                    <th>الرصيد الحالي</th>
                                    <th>الحد الأدنى الحالي</th>
                                    <th>تحديث الحد الأدنى</th>
                                </tr>
                            </thead>
                            <tbody id="stock_table_body">
                                <!-- سيتم ملؤها عبر AJAX بناءً على اختيار المخزن -->
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-3">
                        <a href="<?php echo e(route('stock_alerts')); ?>" class="btn btn-secondary me-2">العودة</a>
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة')): ?>
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                        <?php endif; ?>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });

            $('#warehouse_id').change(function() {
                let warehouseId = $(this).val();
                if (warehouseId) {
                    $.ajax({
                        url: "<?php echo e(route('get_warehouse_stocks')); ?>",
                        type: "GET",
                        data: {
                            warehouse_id: warehouseId
                        },
                        success: function(data) {
                            let tbody = $('#stock_table_body');
                            tbody.empty();
                            $.each(data, function(index, stock) {
                                tbody.append(`
                                    <tr>
                                        <td>${stock.product.name}</td>
                                        <td>${stock.stock}</td>
                                        <td>${stock.minimum_stock}</td>
                                        <td>
                                            <input type="number" name="stocks[${stock.product_id}][minimum_stock]" 
                                                   class="form-control text-center" min="0" 
                                                   value="${stock.minimum_stock}">
                                        </td>
                                    </tr>
                                `);
                            });
                        },
                        error: function() {
                            alert('حدث خطأ أثناء جلب بيانات المخزون.');
                        }
                    });
                } else {
                    $('#stock_table_body').empty();
                }
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/minimum_stock.blade.php ENDPATH**/ ?>