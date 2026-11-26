

<?php $__env->startSection('title', 'تقرير إجمالي أرصدة المخازن'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white text-center">
                <h4 class="mb-0">تقرير إجمالي أرصدة المخازن</h4>
            </div>
            <div class="card-body" id="container">
                <!-- مربعات المخازن -->
                <div class="row mb-4" id="warehouse-cards">
                    <!-- كارت كل المخازن -->
                    <?php
                        $allWarehousesCost = $warehouses->flatMap->products->sum(function ($stock) {
                            return $stock->stock * $stock->product->purchase_price;
                        });
                    ?>
                    <div class="col-md-3">
                        <div class="card warehouse-card" data-warehouse-id=""
                            style="cursor: pointer; background-color: #e9ecef;">
                            <div class="card-body text-center">
                                <h5 class="card-title">كل المخازن</h5>
                                <?php if($canViewCost): ?>
                                    <p class="card-text">الإجمالي بسعر التكلفة: <?php echo e(number_format($allWarehousesCost, 2)); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- بقية المخازن -->
                    <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouse): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $totalCost = $warehouse->products->sum(function ($stock) {
                                return $stock->stock * $stock->product->purchase_price;
                            });
                        ?>
                        <div class="col-md-3">
                            <div class="card warehouse-card" data-warehouse-id="<?php echo e($warehouse->id); ?>"
                                style="cursor: pointer;">
                                <div class="card-body text-center">
                                    <h5 class="card-title"><?php echo e($warehouse->name); ?></h5>
                                    <?php if($canViewCost): ?>
                                        <p class="card-text">الإجمالي بسعر التكلفة: <?php echo e(number_format($totalCost, 2)); ?> </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <?php if(isset($inTransitTransfersCount) && $inTransitTransfersCount > 0.0): ?>
                    <div
                        style="background-color: #fa7c9e; padding: 10px; border: 1px solid #f5c6cb; border-radius: 5px; color: #8d0307; margin-bottom: 10px; text-align: center">
                        تنبيه: الأرصدة غير فعلية - هناك <?php echo e($inTransitTransfersCount); ?> فاتورة تحويل ما زالت في الطريق.
                    </div>
                <?php endif; ?>

                <!-- جدول تفاصيل المنتجات -->
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped text-center DataTable" id="stock_table">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">اسم الصنف</th>
                                <th class="text-center">الكمية</th>
                                <?php if($canViewCost): ?>
                                    <th class="text-center">سعر التكلفة/وحدة</th>
                                    <th class="text-center">القيمة بالتكلفة</th>
                                <?php endif; ?>
                            </tr>
                        </thead>

                        <tbody id="stock_table_body">

                        </tbody>
                    </table>
                </div>

                <!-- الإجماليات -->
                <div class="mt-3 text-center" id="totals">
                    <h5>الإجماليات:
                        <?php if($canViewCost): ?>
                            <span id="total_cost">0.00</span> جنيه (تكلفة)
                        <?php endif; ?>
                    </h5>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            function fetchStockData(warehouseId) {
                $.ajax({
                    url: "<?php echo e(route('fetch_stock_data')); ?>",
                    method: 'POST',
                    data: {
                        warehouse_id: warehouseId,
                        _token: '<?php echo e(csrf_token()); ?>'
                    },
                    success: function(response) {
                        let tbody = $('#stock_table_body');
                        tbody.empty();

                        if (response.error) {
                            tbody.append(
                                `<tr><td colspan="<?php echo e($canViewCost ? 4 : 3); ?>" class="text-center text-danger">${response.error}</td></tr>`
                            );
                            <?php if($canViewCost): ?>
                                $('#total_cost').text('0.00');
                            <?php endif; ?>
                        } else if (response.products && response.products.length > 0) {
                            $.each(response.products, function(index, product) {
                                let row = `
                                    <tr>
                                        <td>${index + 1}</td>
                                        <td>${product.product_name}</td>
                                        <td>${parseFloat(product.quantity).toFixed(3)}</td>
                                        <?php if($canViewCost): ?>
                                            <td>${parseFloat(product.purchase_price).toFixed(2)}</td>
                                            <td>${parseFloat(product.total_cost).toFixed(2)}</td>
                                        <?php endif; ?>
                                    </tr>
                                `;
                                tbody.append(row);
                            });
                            <?php if($canViewCost): ?>
                                $('#total_cost').text(parseFloat(response.total_cost).toFixed(2));
                            <?php endif; ?>
                        } else {
                            tbody.append(
                                `<tr><td colspan="<?php echo e($canViewCost ? 4 : 3); ?>" class="text-center">لا توجد منتجات في هذا المخزن</td></tr>`
                            );
                            <?php if($canViewCost): ?>
                                $('#total_cost').text('0.00');
                            <?php endif; ?>
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON
                            .error : 'حدث خطأ أثناء جلب البيانات';
                        $('#stock_table_body').html(
                            `<tr><td colspan="<?php echo e($canViewCost ? 4 : 3); ?>" class="text-center text-danger">${errorMsg}</td></tr>`
                        );
                        <?php if($canViewCost): ?>
                            $('#total_cost').text('0.00');
                        <?php endif; ?>
                    }
                });
            }

            // التعامل مع النقر على مربعات المخازن
            $('.warehouse-card').on('click', function() {
                let warehouseId = $(this).data('warehouse-id');
                $('.warehouse-card').removeClass('border-primary');
                $(this).addClass('border-primary');
                fetchStockData(warehouseId);
            });

            // تحميل "كل المخازن" افتراضيًا
            $('.warehouse-card[data-warehouse-id=""]').addClass('border-primary');
            fetchStockData('');
        });
    </script>

    <style>
        .warehouse-card:hover {
            background-color: #f8f9fa;
            transform: translateY(-2px);
            transition: all 0.3s ease;
        }

        .warehouse-card.border-primary {
            border: 2px solid #007bff !important;
            box-shadow: 0 4px 8px rgba(0,123,255,0.2);
        }
        
        .warehouse-card {
            transition: all 0.3s ease;
            height: 100%;
        }
    </style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/stock_report.blade.php ENDPATH**/ ?>