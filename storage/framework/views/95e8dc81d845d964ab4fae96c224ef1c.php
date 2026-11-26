

<?php $__env->startSection('title', 'التحويلات بين الوحدات'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid py-4">
    <!-- رأس الصفحة -->
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-2">
                    <i class="fas fa-exchange-alt text-primary me-2"></i>
                    التحويلات بين الوحدات
                </h4>
                <p class="text-muted mb-0">
                    يعرض جميع التحويلات التي تمت بين وحدات المشروع
                </p>
            </div>
            <div>
                <span class="badge bg-primary fs-6">
                    <i class="fas fa-list me-1"></i>
                    <span id="transfersCount">0</span> تحويل
                </span>
            </div>
        </div>
    </div>

    <!-- ✅ فلترة -->
    <div class="card border-primary mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i> فلترة التحويلات</h5>
        </div>
        <div class="card-body">
            <form id="filterForm">
                <div class="row">
                    <!-- ✅ المشروع -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-building me-1"></i> المشروع
                        </label>
                        <select name="project_id" id="project_filter" class="form-control select2" style="width: 100%;">
                            <option value="">جميع المشاريع</option>
                            <?php $__currentLoopData = $projects ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($project->id); ?>" <?php echo e(($filters['project_id'] ?? '') == $project->id ? 'selected' : ''); ?>>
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
                        <select name="unit_id" id="unit_filter" class="form-control select2" style="width: 100%;">
                            <option value="">جميع الوحدات</option>
                            <?php $__currentLoopData = $units ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($unit->id); ?>"
                                    data-warehouse-id="<?php echo e($unit->warehouse_id); ?>"
                                    <?php echo e(($filters['unit_id'] ?? '') == $unit->id ? 'selected' : ''); ?>>
                                    <?php echo e($unit->unit_name); ?> (<?php echo e($unit->warehouse->name ?? 'غير محدد'); ?>)
                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    
                    <!-- ✅ التاريخ من -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold">
                            <i class="fas fa-calendar-alt me-1"></i> من تاريخ
                        </label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?php echo e($filters['date_from'] ?? now()->subDays(30)->format('Y-m-d')); ?>">
                    </div>
                    
                    <!-- ✅ التاريخ إلى -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold">
                            <i class="fas fa-calendar-alt me-1"></i> إلى تاريخ
                        </label>
                        <input type="date" name="date_to" class="form-control" 
                               value="<?php echo e($filters['date_to'] ?? now()->format('Y-m-d')); ?>">
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="applyFiltersBtn" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i> عرض
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ✅ الجدول -->
    <div class="card shadow-lg">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped DataTable" id="transfersTable">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th>#</th>
                            <th>التاريخ</th>
                            <th>المنتج</th>
                            <th>الباركود</th>
                            <th>الوحدة</th>
                            <th>من وحدة</th>
                            <th>إلى وحدة</th>
                            <th class="text-center">الكمية</th>
                            <th>ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody id="transfersBody">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
let transfersTable = null;

$(document).ready(function() {
    // تهيئة Select2
    $('.select2').select2({
        theme: 'bootstrap-5',
        dir: 'rtl',
        placeholder: 'اختر...',
        allowClear: true
    });
    
    // ===== فلترة حسب المشروع لتحديث الوحدات =====
    function loadTransferUnits(projectId) {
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
            }
        });
    }

    $('#project_filter').on('change', function() {
        loadTransferUnits($(this).val());
    });
    
    // ===== تهيئة DataTable =====
    initializeDataTable();
    
    // ===== عند الضغط على زر عرض =====
    $('#applyFiltersBtn').on('click', function() {
        reloadTable();
    });
    
    // ===== عند الضغط على Enter في الفلتر =====
    $('#filterForm input').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            reloadTable();
        }
    });
});

function initializeDataTable() {
    transfersTable = $('#transfersTable').DataTable({
        "processing": true,
        "serverSide": false, // سنستخدم AJAX يدوي
        "pageLength": 50,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
        "language": {
            "lengthMenu": "عرض _MENU_ بالصفحة",
            "zeroRecords": "لا توجد تحويلات متاحة",
            "info": "عرض _START_ إلى _END_ من أصل _TOTAL_ تحويل",
            "infoEmpty": "لا توجد تحويلات",
            "paginate": {
                "first": "الأولى",
                "last": "الأخيرة",
                "next": "التالية",
                "previous": "السابقة"
            },
            "search": "",
            "searchPlaceholder": "اكتب للبحث..."
        },
        "dom": '<"top-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"l<"d-flex gap-2 search-wrapper"fB>>rt<"bottom-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ip>',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: {
                    columns: ':visible:not(:last-child)'
                }
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> طباعة',
                className: 'btn btn-primary btn-sm',
                exportOptions: {
                    columns: ':visible:not(:last-child)'
                },
                customize: function(win) {
                    customizePrint(win);
                }
            },
            {
                extend: 'copy',
                text: '<i class="fas fa-copy"></i> نسخ',
                className: 'btn btn-secondary btn-sm',
                exportOptions: {
                    columns: ':visible:not(:last-child)'
                }
            }
        ],
        "columnDefs": [
            { "orderable": false, "targets": [0, 8] }, // رقم الصف والملاحظات
            { "className": "text-center", "targets": [0, 7] }
        ],
        "order": [[1, 'desc']], // ترتيب حسب التاريخ
        "drawCallback": function(settings) {
            const api = this.api();
            const startIndex = api.page.info().start;
            api.rows({ page: 'current' }).nodes().each(function(node, index) {
                $(node).find('td:first').html(startIndex + index + 1);
            });
        }
    });
    
    // تحميل البيانات أول مرة
    reloadTable();
}

function reloadTable() {
    const filters = {
        project_id: $('#project_filter').val(),
        unit_id: $('#unit_filter').val(),
        date_from: $('input[name="date_from"]').val(),
        date_to: $('input[name="date_to"]').val()
    };
    
    // إظهار حالة التحميل
    $('#transfersTable tbody').html(`
        <tr>
            <td colspan="9" class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">جاري التحميل...</span>
                </div>
                <p class="mt-2 text-muted">جاري تحميل التحويلات...</p>
            </td>
        </tr>
    `);
    
    $.ajax({
        url: '<?php echo e(route("reports.get-simple-net-transfers")); ?>',
        method: 'GET',
        data: filters,
        success: function(response) {
            if (response.success) {
                updateTable(response.transfers);
                $('#transfersCount').text(response.count || 0);
            } else {
                showError(response.message || 'حدث خطأ في تحميل البيانات');
            }
        },
        error: function(xhr) {
            let errorMsg = 'حدث خطأ في الاتصال بالخادم';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            }
            showError(errorMsg);
        }
    });
}

function updateTable(transfers) {
    // مسح الجدول
    transfersTable.clear();
    
    if (!transfers || transfers.length === 0) {
        transfersTable.draw();
        $('#transfersCount').text('0');
        return;
    }
    
    // إضافة البيانات
    transfers.forEach(function(transfer, index) {
        let rowClass = '';
        if (transfer.from_unit.project_name !== transfer.to_unit.project_name) {
            rowClass = 'table-warning';
        }
        
        transfersTable.row.add([
            index + 1,
            `${transfer.transfer_date}<br><small class="text-muted">${transfer.transfer_date_hijri}</small>`,
            `<strong>${transfer.product.name}</strong><br><small class="text-muted">${transfer.product.unit}</small>`,
            `<span class="badge bg-secondary">${transfer.product.barcode || '-'}</span>`,
            transfer.product.unit,
            `<span class="badge bg-danger"><i class="fas fa-sign-out-alt me-1"></i> ${transfer.from_unit.name}</span><br><small class="text-muted">${transfer.from_unit.project_name}</small>`,
            `<span class="badge bg-success"><i class="fas fa-sign-in-alt me-1"></i> ${transfer.to_unit.name}</span><br><small class="text-muted">${transfer.to_unit.project_name}</small>`,
            `<span class="badge bg-primary fs-6 p-2">${transfer.quantity}</span>`,
            transfer.notes ? `<span class="text-muted"><i class="fas fa-sticky-note me-1"></i> ${transfer.notes}</span>` : '-'
        ]);
    });
    
    transfersTable.draw();
    $('#transfersCount').text(transfers.length);
}

function showError(message) {
    transfersTable.clear();
    transfersTable.draw();
    $('#transfersCount').text('0');
    
    // عرض رسالة خطأ في الجدول
    $('#transfersTable tbody').html(`
        <tr>
            <td colspan="9" class="text-center py-4 text-danger">
                <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                <h5>حدث خطأ</h5>
                <p class="text-muted">${message}</p>
                <button onclick="reloadTable()" class="btn btn-primary mt-2">
                    <i class="fas fa-redo me-2"></i> إعادة المحاولة
                </button>
            </td>
        </tr>
    `);
}

function customizePrint(win) {
    const $body = $(win.document.body);
    const $table = $body.find('table');
    
    $body.css('direction', 'rtl');
    $body.css('padding', '20mm 25mm');
    
    $table.css('width', '100%');
    $table.css('font-size', '12px');
    $table.css('border-collapse', 'collapse');
    
    $table.find('th, td')
        .css('padding', '8px')
        .css('border', '1px solid #ccc')
        .css('text-align', 'center');
    
    // إعادة ترقيم الصفوف
    $table.find('tbody tr').each(function(index) {
        $(this).find('td:first').html(index + 1);
    });
    
    // إضافة الهيدر
    const title = 'تقرير التحويلات بين الوحدات';
    const now = new Date();
    const formattedDate = now.toLocaleDateString('ar-EG') + ' - ' + 
                          now.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
    
    const header = `
        <div style="text-align:center; padding:15px 0; border-bottom:3px solid #2c3e50; margin-bottom:15px;">
            <h2 style="margin:0; color:#2c3e50;">${title}</h2>
            <p style="margin:5px 0; color:#666; font-size:12px;">تاريخ الطباعة: ${formattedDate}</p>
        </div>
    `;
    
    $body.prepend(header);
}
</script>

<!-- CSS إضافي -->
<style>
    .page-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 20px;
        border-radius: 10px;
        border-left: 5px solid #4a6fa5;
    }
    
    .table th {
        white-space: nowrap;
    }
    
    .table td {
        vertical-align: middle;
    }
    
    .badge {
        font-size: 0.85rem;
        padding: 5px 10px;
    }
    
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px;
    }
    
    .dataTables_wrapper .top-bar {
        padding: 10px 0;
        background: white;
        border-radius: 8px;
    }
    
    .dataTables_wrapper .bottom-bar {
        padding: 10px 0;
        background: white;
        border-radius: 8px;
    }
    
    .dt-buttons .btn {
        border-radius: 20px !important;
        padding: 6px 18px !important;
        font-size: 13px !important;
    }
    
    .dataTables_filter input {
        border-radius: 25px !important;
        padding: 6px 20px !important;
        border: 2px solid #e9ecef !important;
    }
    
    .dataTables_filter input:focus {
        border-color: #4a6fa5 !important;
        box-shadow: 0 0 0 0.2rem rgba(74, 111, 165, 0.1) !important;
    }
    
    .dataTables_length select {
        border-radius: 20px !important;
        padding: 4px 18px !important;
        border: 2px solid #e9ecef !important;
    }
    
    .dataTables_paginate .paginate_button {
        border-radius: 20px !important;
        padding: 6px 14px !important;
        margin: 0 2px !important;
    }
    
    .dataTables_paginate .paginate_button.current {
        background: #4a6fa5 !important;
        color: white !important;
        border-color: #4a6fa5 !important;
    }
    
    .dataTables_paginate .paginate_button:hover {
        background: #4a6fa5 !important;
        color: white !important;
    }
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/reports/project_stocks/active_unit_transfers.blade.php ENDPATH**/ ?>