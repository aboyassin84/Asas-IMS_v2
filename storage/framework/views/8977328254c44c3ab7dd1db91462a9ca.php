
<?php $__env->startSection('title', 'تقرير تغير الأسعار'); ?>
<?php $__env->startSection('content'); ?>

<div class="container-fluid">
    <div class="col-lg-12 col-md-12 mx-auto">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark">
                <h4 class="mb-0">📊 تقرير تغير أسعار الشراء</h4>
                <small class="d-block mt-1">يعرض الأصناف التي تغير سعرها بنسبة <?php echo e($minPercentage); ?>% أو أكثر خلال آخر 9 عمليات شراء</small>
            </div>

            <div class="card-body">

                <?php if(session('error')): ?>
                    <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
                <?php endif; ?>

                <!-- ✅ فلتر النسبة -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <form method="GET" action="<?php echo e(route('price.change.report')); ?>" class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">🔽 الحد الأدنى للنسبة</label>
                                <select name="min_percentage" class="form-select">
                                    <option value="5" <?php echo e($minPercentage == 5 ? 'selected' : ''); ?>>5%</option>
                                    <option value="10" <?php echo e($minPercentage == 10 ? 'selected' : ''); ?>>10%</option>
                                    <option value="15" <?php echo e($minPercentage == 15 ? 'selected' : ''); ?>>15%</option>
                                    <option value="20" <?php echo e($minPercentage == 20 ? 'selected' : ''); ?>>20%</option>
                                    <option value="30" <?php echo e($minPercentage == 30 ? 'selected' : ''); ?>>30%</option>
                                    <option value="50" <?php echo e($minPercentage == 50 ? 'selected' : ''); ?>>50%</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">🔍 تطبيق</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-8 text-end">
                        <button onclick="window.print()" class="btn btn-secondary">🖨️ طباعة</button>
                        <button id="exportExcelBtn" class="btn btn-success">📊 Excel</button>
                    </div>
                </div>

                <!-- ✅ الإحصائيات -->
                <div class="row mb-4 g-2">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white text-center p-2">
                            <h5 class="mb-0"><?php echo e($stats['total_products']); ?></h5>
                            <small>إجمالي الأصناف</small>
                        </div>
                    </div>
                 
                    <div class="col-md-4">
                        <div class="card bg-success text-white text-center p-2">
                            <h5 class="mb-0"><?php echo e(number_format($stats['max_percentage'] ?? 0, 2)); ?>%</h5>
                            <small>أعلى نسبة تغير</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-warning text-dark text-center p-2">
                            <h5 class="mb-0"><?php echo e(number_format($stats['min_percentage'] ?? 0, 2)); ?>%</h5>
                            <small>أقل نسبة تغير</small>
                        </div>
                    </div>
                </div>

                <!-- ✅ الجدول -->
                <div class="table-responsive">
                    <table id="reportTable" class="table table-bordered table-striped text-center">
                        <thead class="table-success">
                            <tr>
                                <th>#</th>
                                <th>اسم الصنف</th>
                                <th>الفئة</th>
                                <th>الوحدة</th>
                                <th>أعلى سعر</th>
                                <th>أقل سعر</th>
                                <th>الفرق</th>
                                <th>نسبة التغير</th>
                                <th>التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $results; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($loop->iteration); ?></td>
                                    <td><?php echo e($item['product_name']); ?></td>
                                    <td><?php echo e($item['category']); ?></td>
                                    <td><?php echo e($item['unit']); ?></td>
                                    <td class="text-danger fw-bold"><?php echo e(number_format($item['max_price'], 3)); ?></td>
                                    <td class="text-success fw-bold"><?php echo e(number_format($item['min_price'], 3)); ?></td>
                                    <td><?php echo e(number_format($item['difference'], 3)); ?></td>
                                    <td>
                                        <span class="badge <?php echo e($item['percentage'] >= 30 ? 'bg-danger' : ($item['percentage'] >= 20 ? 'bg-warning text-dark' : 'bg-info')); ?>">
                                            <?php echo e(number_format($item['percentage'], 2)); ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo e($index); ?>">
                                            📋 عرض
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        لا توجد أصناف بنسبة تغير <?php echo e($minPercentage); ?>% أو أكثر
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ✅ مودال التفاصيل لكل صنف -->
                <?php $__currentLoopData = $results; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="modal fade" id="detailsModal<?php echo e($index); ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">📋 تفاصيل حركات الشراء</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <h6 class="mb-3"><?php echo e($item['product_name']); ?></h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>رقم الإذن</th>
                                                    <th>أمر التوريد</th>
                                                    <th>التاريخ</th>
                                                    <th>الكمية</th>
                                                    <th>سعر الوحدة</th>
                                                    <th>الإجمالي</th>
                                                    <th>المورد</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $__currentLoopData = $item['receipts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $receipt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <tr>
                                                        <td><?php echo e($loop->iteration); ?></td>
                                                        <td>
                                                          
                                                                <?php echo e($receipt['receipt_number']); ?>

                                                           
                                                        </td>
                                                        <td>
                                                            <?php if($receipt['purchase_order_id']): ?>
                                                                <a href="<?php echo e(route('purchase_orders.show', $receipt['purchase_order_id'])); ?>" target="_blank">
                                                                    <?php echo e($receipt['purchase_order_number']); ?>

                                                                </a>
                                                            <?php else: ?>
                                                                -
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo e($receipt['receipt_date'] ? \Carbon\Carbon::parse($receipt['receipt_date'])->format('Y-m-d') : '-'); ?></td>
                                                        <td><?php echo e(number_format($receipt['quantity'], 3)); ?></td>
                                                        <td class="fw-bold"><?php echo e(number_format($receipt['unit_price'], 3)); ?></td>
                                                        <td><?php echo e(number_format($receipt['total'], 3)); ?></td>
                                                        <td><?php echo e($receipt['supplier']); ?></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </tbody>
                                            <tfoot class="table-dark">
                                                <tr>
                                                    <th colspan="5" class="text-end">الملخص:</th>
                                                    <th>أعلى: <?php echo e(number_format($item['max_price'], 3)); ?></th>
                                                    <th>أقل: <?php echo e(number_format($item['min_price'], 3)); ?></th>
                                                    <th>فرق: <?php echo e(number_format($item['difference'], 3)); ?> (<?php echo e(number_format($item['percentage'], 2)); ?>%)</th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            </div>
        </div>
    </div>
</div>

<!-- ✅ Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

<script>
$(document).ready(function() {
    $('#reportTable').DataTable({
        "pageLength": 50,
        "language": {
            "lengthMenu": "عرض _MENU_ بالصفحة",
            "zeroRecords": "لا توجد سجلات",
            "info": "عرض _START_ إلى _END_ من _TOTAL_ سجل",
            "infoEmpty": "لا توجد سجلات",
            "paginate": {
                "first": "الأولى",
                "last": "الأخيرة",
                "next": "التالية",
                "previous": "السابقة"
            },
            "search": "بحث:"
        },
        "order": [[7, 'desc']],
        "dom": '<"top-bar d-flex justify-content-between align-items-center mb-3"lfB>rt<"bottom-bar d-flex justify-content-between align-items-center mt-3"ip>',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '📊 تصدير Excel',
                exportOptions: { columns: ':visible' }
            },
            {
                extend: 'print',
                text: '🖨️ طباعة',
                exportOptions: { columns: ':visible' }
            }
        ]
    });

    $('#exportExcelBtn').on('click', function() {
        $('.buttons-excel').click();
    });
});
</script>

<style>
    .table td, .table th {
        vertical-align: middle;
    }
    .badge {
        font-size: 14px;
        padding: 5px 12px;
    }
    .modal-lg {
        max-width: 80%;
    }
    @media print {
        .btn, .dataTables_filter, .dataTables_length, .dataTables_paginate, .dataTables_buttons {
            display: none !important;
        }
    }
</style>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/products/price-change-report.blade.php ENDPATH**/ ?>