
<?php $__env->startSection('title', 'إدارة الأصناف'); ?>
<?php $__env->startSection('content'); ?>
<div class="container">
    <div class="col-lg-12 col-md-12 mx-auto">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark">
                <h4 class="mb-0">📂 إدارة الأصناف</h4>
            </div>
            <div class="card-body" id="container">
                <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                
                <?php if(isset($isFiltered) && $isFiltered): ?>
                <div class="alert alert-warning mb-4">
                    <strong>ملاحظة:</strong> يتم عرض الأصناف التي تكلفتها أو سعر بيعها صفر فقط و لها رصيد بالمخازن.
                    <a href="<?php echo e(route('products.index')); ?>" class="btn btn-sm btn-outline-primary ms-2">عرض جميع الأصناف</a>
                </div>
                <?php endif; ?>

                <!-- ✅ الفلاتر -->
                <div class="row mb-3 g-2">
                    <div class="col-md-3">
                        <div class="btn-group w-100" role="group">
                            <a href="javascript:void(0)" data-status="active" class="filter-status btn <?php echo e($statusFilter == 'active' ? 'btn-success active' : 'btn-outline-success'); ?>">
                                ✅ نشط
                            </a>
                            <a href="javascript:void(0)" data-status="inactive" class="filter-status btn <?php echo e($statusFilter == 'inactive' ? 'btn-danger active' : 'btn-outline-danger'); ?>">
                                ❌ غير نشط
                            </a>
                            <a href="javascript:void(0)" data-status="all" class="filter-status btn <?php echo e($statusFilter == 'all' ? 'btn-secondary active' : 'btn-outline-secondary'); ?>">
                                📋 الكل
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="btn-group w-100" role="group">
                            <a href="javascript:void(0)" data-commodity="all" class="filter-commodity btn <?php echo e($commodityFilter == 'all' ? 'btn-primary active' : 'btn-outline-primary'); ?>">
                                📦 الكل
                            </a>
                            <a href="javascript:void(0)" data-commodity="commodity" class="filter-commodity btn <?php echo e($commodityFilter == 'commodity' ? 'btn-primary active' : 'btn-outline-primary'); ?>">
                                🏷️ سلعي
                            </a>
                            <a href="javascript:void(0)" data-commodity="non_commodity" class="filter-commodity btn <?php echo e($commodityFilter == 'non_commodity' ? 'btn-primary active' : 'btn-outline-primary'); ?>">
                                🔧 غير سلعي
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <a href="javascript:void(0)" id="resetFiltersBtn" class="btn btn-warning w-100">
                            🧹 مسح الفلاتر
                        </a>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة صنف')): ?>
                            <button class="btn btn-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#addProductModal">
                                ➕ إضافة صنف جديد
                            </button>
                            <?php endif; ?>
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('مدير المخزن')): ?>
                            <a href="<?php echo e(route('products.history.index')); ?>" class="btn btn-info flex-grow-1">
                                📜 سجل التغييرات
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- جدول الأصناف -->
                <div class="table-responsive">
                    <table id="productsTable" class="table table-bordered table-striped text-center">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">اسم الصنف</th>
                                <th class="text-center">الفئة</th>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
                                <th class="text-center">سعر التكلفة</th>
                                <?php endif; ?>
                                <th class="text-center">الوحدة</th>
                                <th class="text-center">المورد</th>
                                <th class="text-center">الباركود</th>
                                <th class="text-center">سلعي/غير سلعي</th>
                                <th class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr class="<?php echo e($product->type === 'is_composite' ? 'table-warning' : ''); ?> <?php echo e(!$product->is_active ? 'table-secondary' : ''); ?>">
                                <td><?php echo e($loop->iteration); ?></td>
                                <td><?php echo e($product->name); ?></td>
                                <td><?php echo e($product->category->name ?? '-'); ?></td>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
                                <td><?php echo e(number_format($product->purchase_price, 3)); ?></td>
                                <?php endif; ?>
                                <td><?php echo e($product->type === 'is_composite' ? 'مجمع' : ($product->unit ?? '-')); ?></td>
                                <td><?php echo e($product->supplier->name ?? '-'); ?></td>
                                <td>
                                    <?php if($product->barcodes): ?>
                                        <?php $__currentLoopData = array_slice($product->barcodes, 0, 2); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $barcode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <div><small><?php echo e($barcode); ?></small></div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php if(count($product->barcodes) > 2): ?>
                                            <small class="text-muted">+<?php echo e(count($product->barcodes) - 2); ?> أخرى</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($product->is_commodity): ?>
                                        <span class="badge bg-info">سلعي</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">غير سلعي</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('إضافة صنف')): ?>
                                    <button class="btn btn-warning btn-sm edit-btn"
                                        style="font-size: 0.75rem; padding: 0.35rem 0.6rem; margin: 2px;"
                                        data-product-id="<?php echo e($product->id); ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editProductModal">
                                        ✏ تعديل
                                    </button>
                                    <?php endif; ?>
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

<!-- مودال إضافة صنف جديد -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">➕ إضافة صنف جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addProductForm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="commodity" value="<?php echo e($commodityFilter); ?>">
                    <input type="hidden" name="status" value="<?php echo e($statusFilter); ?>">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">اسم الصنف:</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الفئة:</label>
                            <select name="category_id" class="form-control" id="categorySelect" required>
                                <option value="">اختر الفئة</option>
                                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($cat->id); ?>"><?php echo e($cat->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوصف:</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">الوحدة:</label>
                            <input type="text" class="form-control" name="unit" placeholder="مثال: قطعة، كجم، متر">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نوع الصنف:</label>
                            <select name="is_commodity" class="form-control" required>
                                <option value="1">🏷️ سلعي</option>
                                <option value="0">🔧 غير سلعي</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('عرض التكلفة')): ?>
                        <div class="col-md-6">
                            <label class="form-label">سعر التكلفة:</label>
                            <input type="number" step="0.001" class="form-control" name="purchase_price" value="0" required>
                            <small class="text-muted">التكلفة هي السعر المعتمد للصنف</small>
                        </div>
                        <?php else: ?>
                        <input type="hidden" name="purchase_price" value="0">
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label">الحالة:</label>
                            <select name="is_active" class="form-control">
                                <option value="1">✅ نشط</option>
                                <option value="0">❌ غير نشط</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الباركود:</label>
                        <div id="addBarcodeContainer">
                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <div class="input-group mb-2">
                                        <input type="text" class="form-control barcode-input" name="barcodes[]" placeholder="أدخل الباركود">
                                        <button type="button" id="addBarcodeBtn" class="btn btn-primary">➕</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted">يمكنك إضافة أكثر من باركود للمنتج الواحد</small>
                    </div>
                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary w-50">✅ إضافة</button>
                        <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌ إغلاق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- مودال تعديل -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">✏ تعديل الصنف</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                    <p class="mt-2">جاري تحميل بيانات الصنف...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

<script>
const categoriesData = <?php echo json_encode($categories, 15, 512) ?>;
const currentCommodityFilter = '<?php echo e($commodityFilter); ?>';
const currentStatusFilter = '<?php echo e($statusFilter); ?>';
const currentFilter = '<?php echo e($filter ?? ""); ?>';
const canViewCost = <?php echo json_encode(auth()->user()->can('عرض التكلفة'), 15, 512) ?>;

let productsTable;
let editModal;

// ✅ دالة عرض التنبيهات - تعمل في كل مكان
window.showAlert = function(type, message) {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert" style="position: fixed; top: 20px; right: 20px; left: auto; z-index: 9999; min-width: 300px; box-shadow: 0 0 10px rgba(0,0,0,0.2);">
            <strong>${type === 'success' ? '✅ تم بنجاح' : '❌ خطأ'}</strong><br>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $('body').append(alertHtml);
    setTimeout(() => $('.alert').fadeOut(3000, function() { $(this).remove(); }), 5000);
};

document.addEventListener("DOMContentLoaded", function() {
    editModal = new bootstrap.Modal(document.getElementById('editProductModal'));
    
    // ✅ تهيئة DataTables
    if ($.fn.DataTable) {
        if ($.fn.dataTable.isDataTable('#productsTable')) {
            productsTable = $('#productsTable').DataTable();
        } else {
            productsTable = $('#productsTable').DataTable({
                "retrieve": true,
                "pageLength": 50,
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "الكل"]],
                "language": {
                    "lengthMenu": "عرض _MENU_ بالصفحة",
                    "zeroRecords": "لا توجد سجلات متاحة",
                    "info": "عرض _TOTAL_ من _MAX_ سجل",
                    "infoEmpty": "لا توجد سجلات متاحة",
                    "infoFiltered": "",
                    "paginate": {
                        "first": "الأولى",
                        "last": "الأخيرة",
                        "next": "التالية",
                        "previous": "السابقة"
                    },
                    "search": "بحث:"
                },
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
                        exportOptions: { columns: ':visible' },
                        customize: function(win) {
                            $(win.document.body).css('direction', 'rtl');
                            $(win.document.body).css('padding', '20mm 25mm');
                            $(win.document.body).find('table')
                                .addClass('display')
                                .css('width', '100%')
                                .css('font-size', '14px')
                                .css('border-collapse', 'collapse');
                            $(win.document.body).find('table th, table td')
                                .css('padding', '8px')
                                .css('border', '1px solid #ccc');
                        }
                    }
                ],
                "drawCallback": function(settings) {
                    var api = this.api();
                    var startIndex = api.page.info().start;
                    api.rows({ page: 'current' }).nodes().each(function(node, index) {
                        $(node).find('td:first').html(startIndex + index + 1);
                    });
                    
                    $('.edit-btn').off('click').on('click', function() {
                        const productId = $(this).data('product-id');
                        openEditModal(productId);
                    });
                    
                    $('.delete-btn').off('click').on('click', function() {
                        const productId = $(this).data('product-id');
                        const productName = $(this).data('product-name');
                        if (confirm(`هل أنت متأكد من حذف الصنف: ${productName}؟`)) {
                            deleteProduct(productId);
                        }
                    });
                }
            });
        }
    }
    
    // ✅ فلتر الحالة
    $('.filter-status').click(function() {
        const status = $(this).data('status');
        updateUrlAndReload('status', status);
    });
    
    // ✅ فلتر السلعي/غير السلعي
    $('.filter-commodity').click(function() {
        const commodity = $(this).data('commodity');
        updateUrlAndReload('commodity', commodity);
    });
    
    // ✅ مسح الفلاتر
    $('#resetFiltersBtn').click(function() {
        window.location.href = '<?php echo e(route("products.index")); ?>';
    });
    
    function updateUrlAndReload(param, value) {
        const url = new URL(window.location.href);
        url.searchParams.set(param, value);
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    }
    
    // ========== إضافة الباركود ==========
    let barcodeContainer = document.getElementById("addBarcodeContainer");
    let addBarcodeBtn = document.getElementById("addBarcodeBtn");
    
    if (addBarcodeBtn) {
        addBarcodeBtn.addEventListener("click", function() {
            let newDiv = document.createElement("div");
            newDiv.classList.add("col-md-6");
            newDiv.innerHTML = `
                <div class="input-group mb-2">
                    <input type="text" class="form-control barcode-input" name="barcodes[]" placeholder="أدخل الباركود">
                    <button type="button" class="btn btn-danger remove-barcode">❌</button>
                </div>`;
            barcodeContainer.querySelector('.row').appendChild(newDiv);
        });
        
        barcodeContainer.addEventListener("click", function(event) {
            if (event.target.classList.contains("remove-barcode")) {
                event.target.closest('.col-md-6').remove();
            }
        });
    }
    
    // ========== اقتراح الباركود ==========
    const categorySelect = document.getElementById('categorySelect');
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            const categoryId = this.value;
            if (categoryId) {
                fetch('<?php echo e(route("products.suggestBarcode")); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                    },
                    body: JSON.stringify({ category_id: categoryId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.barcode) {
                        const firstBarcodeInput = document.querySelector('#addBarcodeContainer .barcode-input');
                        if (firstBarcodeInput) firstBarcodeInput.value = data.barcode;
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        });
    }
    
    // ========== إضافة منتج ==========
    $('#addProductForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true);
        submitBtn.html('⏳ جاري الإضافة...');
        
        fetch('<?php echo e(route("products.store")); ?>', {
            method: 'POST',
            body: formData,
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                $('#addProductModal').modal('hide');
                $('#addProductForm')[0].reset();
                // إعادة تعيين حاوية الباركود
                const container = document.querySelector('#addBarcodeContainer .row');
                while (container.children.length > 1) {
                    container.removeChild(container.lastChild);
                }
                window.showAlert('success', data.message);
                setTimeout(() => location.reload(), 1500);
            } else {
                let errorMsg = data.message;
                if (data.errors) {
                    errorMsg = Object.values(data.errors).flat().join('\n');
                }
                window.showAlert('danger', errorMsg);
                submitBtn.prop('disabled', false);
                submitBtn.html(originalText);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            window.showAlert('danger', error.message || 'حدث خطأ غير متوقع');
            submitBtn.prop('disabled', false);
            submitBtn.html(originalText);
        });
    });
});

// ========== فتح مودال التعديل ==========
function openEditModal(productId) {
    const modalBody = document.getElementById('editModalBody');
    
    modalBody.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2">جاري تحميل البيانات...</p>
        </div>`;
    editModal.show();
    
    fetch('<?php echo e(url("/products")); ?>/' + productId + '/edit-data')
        .then(res => {
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            return res.json();
        })
        .then(data => {
            if (data.error) {
                modalBody.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                return;
            }
            buildEditForm(data, modalBody);
        })
        .catch(err => {
            modalBody.innerHTML = `<div class="alert alert-danger">حدث خطأ: ${err.message}</div>`;
            console.error('Error:', err);
        });
}

// ========== بناء نموذج التعديل ==========
function buildEditForm(data, modalBody) {
    let categoryOptions = '<option value="">اختر الفئة</option>';
    categoriesData.forEach(cat => {
        const selected = cat.id == data.category_id ? 'selected' : '';
        categoryOptions += `<option value="${cat.id}" ${selected}>${cat.name}</option>`;
    });
    
    let barcodeInputs = '';
    if (data.barcodes && data.barcodes.length > 0) {
        data.barcodes.forEach((code, index) => {
            barcodeInputs += `
                <div class="col-md-6">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control" name="barcodes[]" value="${escapeHtml(code)}" ${index === 0 ? 'id="editBarcodeMain"' : ''}>
                        ${index === 0 ? 
                            `<button type="button" class="btn btn-outline-secondary add-edit-barcode">➕</button>` : 
                            `<button type="button" class="btn btn-danger remove-edit-barcode">❌</button>`}
                    </div>
                </div>`;
        });
    } else {
        barcodeInputs = `
            <div class="col-md-6">
                <div class="input-group mb-2">
                    <input type="text" class="form-control" name="barcodes[]" placeholder="أدخل الباركود" id="editBarcodeMain">
                    <button type="button" class="btn btn-outline-secondary add-edit-barcode">➕</button>
                </div>
            </div>`;
    }

    // ✅ بناء قسم الأسعار - إزالة سعر البيع تماماً
    let priceSection = '';
    if (canViewCost) {
        // ✅ فقط سعر التكلفة يظهر
        priceSection = `
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">سعر التكلفة:</label>
                    <input type="number" step="0.001" class="form-control" name="purchase_price" value="${data.purchase_price}" required>
                    <small class="text-muted">التكلفة هي السعر المعتمد للصنف</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label">الحالة:</label>
                    <select name="is_active" class="form-control">
                        <option value="1" ${data.is_active == 1 ? 'selected' : ''}>✅ نشط</option>
                        <option value="0" ${data.is_active == 0 ? 'selected' : ''}>❌ غير نشط</option>
                    </select>
                </div>
            </div>`;
    } else {
        // ✅ المستخدم ليس لديه صلاحية - إخفاء التكلفة وإرسال القيمة القديمة
        priceSection = `
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">الحالة:</label>
                    <select name="is_active" class="form-control">
                        <option value="1" ${data.is_active == 1 ? 'selected' : ''}>✅ نشط</option>
                        <option value="0" ${data.is_active == 0 ? 'selected' : ''}>❌ غير نشط</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <!-- ✅ حقول مخفية للحفاظ على القيم القديمة -->
                    <input type="hidden" name="purchase_price" value="${data.purchase_price}">
                    <div class="alert alert-info mt-2">
                        <i class="fas fa-info-circle"></i> 
                        <strong>ملاحظة:</strong> غير مسموح بتعديل الأسعار
                    </div>
                </div>
            </div>`;
    }
    
    modalBody.innerHTML = `
        <form id="editProductForm">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <input type="hidden" name="id" value="${data.id}">
            <input type="hidden" name="commodity" value="${currentCommodityFilter}">
            <input type="hidden" name="status" value="${currentStatusFilter}">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">اسم الصنف:</label>
                    <input type="text" class="form-control" name="name" value="${escapeHtml(data.name)}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">الفئة:</label>
                    <select name="category_id" class="form-control" required id="editCategorySelect">${categoryOptions}</select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">الوصف:</label>
                <textarea class="form-control" name="description" rows="2">${escapeHtml(data.description || '')}</textarea>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">الوحدة:</label>
                    <input type="text" class="form-control" name="unit" value="${escapeHtml(data.unit || '')}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">نوع الصنف:</label>
                    <select name="is_commodity" class="form-control">
                        <option value="1" ${data.is_commodity == 1 ? 'selected' : ''}>🏷️ سلعي</option>
                        <option value="0" ${data.is_commodity == 0 ? 'selected' : ''}>🔧 غير سلعي</option>
                    </select>
                </div>
            </div>
            ${priceSection}
            <div class="mb-3">
                <label class="form-label">الباركود:</label>
                <small class="text-muted d-block mb-2">⚠️ عند تغيير الفئة، سيتم تحديث الباركود تلقائياً</small>
                <div id="editBarcodeContainer">
                    <div class="row mb-2">${barcodeInputs}</div>
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-success w-50" id="editSubmitBtn">💾 حفظ</button>
                <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌ إغلاق</button>
            </div>
        </form>`;
    
    // ✅ إضافة حدث تغيير الفئة لتحديث الباركود تلقائياً
    attachEditCategoryChangeEvent();
    
    attachEditModalEvents();
    
    // ✅ ربط حدث حفظ التعديل
    document.getElementById('editProductForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const productId = document.querySelector('input[name="id"]').value;
        const submitBtn = document.getElementById('editSubmitBtn');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '⏳ جاري الحفظ...';
        
        fetch('<?php echo e(url("/products")); ?>/' + productId, {
            method: 'POST',
            body: formData,
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const modal = bootstrap.Modal.getInstance(document.getElementById('editProductModal'));
                modal.hide();
                window.showAlert('success', '✅ ' + data.message);
                setTimeout(() => location.reload(), 1500);
            } else {
                let errorMsg = data.message;
                if (data.errors) {
                    errorMsg = Object.values(data.errors).flat().join('\n');
                }
                window.showAlert('danger', '❌ ' + errorMsg);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            window.showAlert('danger', '❌ ' + (error.message || 'حدث خطأ غير متوقع'));
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    });
}

// ✅ دالة ربط حدث تغيير الفئة في التعديل
function attachEditCategoryChangeEvent() {
    const categorySelect = document.getElementById('editCategorySelect');
    if (!categorySelect) return;
    
    // إزالة الأحداث القديمة
    const newSelect = categorySelect.cloneNode(true);
    categorySelect.parentNode.replaceChild(newSelect, categorySelect);
    
    // إضافة الحدث الجديد
    newSelect.addEventListener('change', function() {
        const categoryId = this.value;
        if (!categoryId) return;
        
        // تغيير لون الخلفية للتنبيه
        const barcodeInput = document.querySelector('#editProductForm input[name="barcodes[]"]');
        if (barcodeInput) {
            barcodeInput.style.backgroundColor = '#fff3cd';
            barcodeInput.title = 'جاري تحديث الباركود...';
        }
        
        // جلب الباركود المقترح للفئة الجديدة
        fetch('<?php echo e(route("products.suggestBarcode")); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
            },
            body: JSON.stringify({ category_id: categoryId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.barcode) {
                // تحديث حقل الباركود الأول
                const barcodeInput = document.querySelector('#editProductForm input[name="barcodes[]"]');
                if (barcodeInput) {
                    barcodeInput.value = data.barcode;
                    // إظهار رسالة تأكيد
                    barcodeInput.style.backgroundColor = '#d4edda';
                    barcodeInput.title = `تم تحديث الباركود: ${data.barcode}`;
                    setTimeout(() => {
                        barcodeInput.style.backgroundColor = '';
                    }, 1500);
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            const barcodeInput = document.querySelector('#editProductForm input[name="barcodes[]"]');
            if (barcodeInput) {
                barcodeInput.style.backgroundColor = '#f8d7da';
                setTimeout(() => {
                    barcodeInput.style.backgroundColor = '';
                }, 1500);
            }
        });
    });
}

// ========== حذف منتج ==========
function deleteProduct(productId) {
    fetch('<?php echo e(url("/products")); ?>/' + productId, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.showAlert('success', '✅ ' + data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            window.showAlert('danger', '❌ ' + (data.message || 'حدث خطأ'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        window.showAlert('danger', '❌ ' + (error.message || 'حدث خطأ غير متوقع'));
    });
}

// ========== أحداث الباركود في التعديل ==========
function attachEditModalEvents() {
    document.querySelectorAll('.add-edit-barcode').forEach(btn => {
        btn.addEventListener('click', function() {
            const container = document.querySelector('#editBarcodeContainer .row');
            const newDiv = document.createElement('div');
            newDiv.classList.add('col-md-6');
            newDiv.innerHTML = `
                <div class="input-group mb-2">
                    <input type="text" class="form-control" name="barcodes[]" placeholder="أدخل الباركود">
                    <button type="button" class="btn btn-danger remove-edit-barcode">❌</button>
                </div>`;
            container.appendChild(newDiv);
        });
    });
    
    document.querySelectorAll('.remove-edit-barcode').forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.col-md-6').remove();
        });
    });
}

// ========== دالة ترميز النص ==========
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}
</script>

<style>
.table-secondary td {
    opacity: 0.7;
}
.btn-group .btn.active {
    box-shadow: inset 0 3px 5px rgba(0,0,0,0.125);
}
.dataTables_filter input {
    margin-right: 10px;
}
.modal-lg {
    max-width: 800px;
}
</style>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/products/products.blade.php ENDPATH**/ ?>