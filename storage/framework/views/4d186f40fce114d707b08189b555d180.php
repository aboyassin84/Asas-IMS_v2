

<?php $__env->startSection('title', 'إدارة الصلاحيات'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $actionIcons = [
        'view' => 'fa-eye', 'create' => 'fa-plus', 'update' => 'fa-pen', 'delete' => 'fa-trash',
        'print' => 'fa-print', 'export' => 'fa-file-export', 'approve' => 'fa-check-double',
    ];
    $totalCells = collect($groups)->flatten(1)->sum(fn ($row) => count($row['cells'])) + count($specials);
?>
<div class="container-fluid perm-page" dir="rtl">
    <div class="card shadow-sm mb-3 border-0 perm-hero">
        <div class="card-body py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h4 class="mb-0 fw-bold text-white"><i class="fas fa-lock me-2"></i> إدارة الصلاحيات</h4>
                <p class="mb-0 mt-1 text-white-50 small">لكل شاشة صلاحية عرض وإضافة وتعديل. ويتبع الحذف صلاحية التعديل، وتتبع الطباعة صلاحية العرض، ويمنع النظام أي إجراء غير مصرح به.</p>
            </div>
            <span class="badge bg-light text-dark px-3 py-2 rounded-pill"><i class="fas fa-users me-1"></i> <?php echo e($users->count()); ?> مستخدم</span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-3 col-lg-4">
            <div class="card shadow-sm border-0 perm-side">
                <div class="card-body">
                    <label class="form-label fw-bold small text-muted"><i class="fas fa-user-circle me-1"></i> المستخدم</label>
                    <select class="form-select" id="userSelect">
                        <option value="">-- اختر المستخدم --</option>
                        <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($user->id); ?>" data-email="<?php echo e($user->email); ?>" data-admin="<?php echo e($user->role === 'admin' ? 1 : 0); ?>">
                                <?php echo e($user->name); ?><?php if($user->role === 'admin'): ?> [مدير]<?php endif; ?> <?php if($user->id === auth()->id()): ?> [أنت]<?php endif; ?>
                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>

                    <div id="userInfo" class="d-none mt-3 p-3 rounded-3 bg-light">
                        <div class="fw-bold" id="selectedUserName">-</div>
                        <div class="text-muted small" id="selectedUserEmail">-</div>
                        <div class="mt-2"><span class="badge rounded-pill bg-primary" id="selectedCount">0 / <?php echo e($totalCells); ?></span></div>
                    </div>

                    <div id="adminNote" class="alert alert-warning small mt-3 d-none mb-0">
                        <i class="fas fa-crown me-1"></i> يملك المدير جميع الصلاحيات تلقائياً، ولا حاجة إلى تحديدها.
                    </div>

                    <button type="button" class="btn btn-success w-100 mt-3" id="savePermissionsBtn" disabled>
                        <i class="fas fa-save me-2"></i> حفظ الصلاحيات
                    </button>

                    <hr>
                    <div class="small text-muted perm-help">
                        <div class="fw-bold mb-1">طريقة الاستخدام:</div>
                        <div>• تحديد أي إجراء في الشاشة يحدد «عرض» تلقائياً.</div>
                        <div>• إلغاء «عرض» يلغي جميع إجراءات الشاشة.</div>
                        <div>• العلامة «—» تعني أن الشاشة لا تتضمن هذا الإجراء.</div>
                        <?php if (! ($isAdmin)): ?>
                            <div class="text-danger">• <i class="fas fa-lock"></i> هذه صلاحية لا تملكها، فلا يمكنك منحها أو سحبها.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-9 col-lg-8">
            <div id="noUserSelected" class="card border-0 shadow-sm text-center py-5">
                <i class="fas fa-user-slash fa-4x text-muted opacity-25 mb-3 d-block"></i>
                <h5 class="text-muted">اختر المستخدم أولاً</h5>
            </div>

            <div id="permissionsContent" class="d-none">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body py-2 d-flex flex-wrap gap-2 align-items-center">
                        <input type="search" id="moduleSearch" class="form-control" placeholder="ابحث عن شاشة..." style="max-width: 280px;">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="expandAll"><i class="fas fa-angles-down me-1"></i> فتح الكل</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="collapseAll"><i class="fas fa-angles-up me-1"></i> قفل الكل</button>
                        <button type="button" class="btn btn-sm btn-outline-danger ms-auto" id="clearAll"><i class="fas fa-eraser me-1"></i> إلغاء الكل</button>
                    </div>
                </div>

                <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupName => $rows): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="perm-group card border-0 shadow-sm mb-3" data-group="<?php echo e($groupName); ?>">
                        <div class="perm-group-header d-flex align-items-center gap-2">
                            <i class="fas <?php echo e($groupIcons[$groupName] ?? 'fa-folder'); ?>"></i>
                            <span class="fw-bold"><?php echo e($groupName); ?></span>
                            <span class="badge bg-light text-dark ms-auto group-count">0</span>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                        <div class="perm-group-body table-responsive" style="display:none;">
                            <table class="table table-sm table-hover align-middle mb-0 perm-table">
                                <thead>
                                    <tr>
                                        <th class="text-start">الشاشة</th>
                                        <?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <th class="text-center" title="<?php echo e($label); ?> لكل شاشات المجموعة">
                                                <label class="col-toggle mb-0">
                                                    <input type="checkbox" class="col-check" data-action="<?php echo e($action); ?>">
                                                    <i class="fas <?php echo e($actionIcons[$action]); ?>"></i><span class="d-none d-md-inline"> <?php echo e($label); ?></span>
                                                </label>
                                            </th>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <th class="text-center">الكل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr class="perm-row" data-module="<?php echo e($row['key']); ?>" data-search="<?php echo e($row['label']); ?> <?php echo e($row['key']); ?>">
                                            <td class="text-start fw-semibold"><?php echo e($row['label']); ?></td>
                                            <?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <td class="text-center">
                                                    <?php if(isset($row['cells'][$action])): ?>
                                                        <?php $cell = $row['cells'][$action]; ?>
                                                        <input type="checkbox" class="form-check-input perm-checkbox" value="<?php echo e($cell['id']); ?>"
                                                               data-action="<?php echo e($action); ?>" title="<?php echo e($row['label']); ?> — <?php echo e($label); ?>"
                                                               <?php if($cell['locked']): ?> data-locked="1" <?php endif; ?>>
                                                        <?php if($cell['locked']): ?><i class="fas fa-lock text-danger lock-icon"></i><?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            <td class="text-center"><input type="checkbox" class="form-check-input row-check"></td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <?php if($specials): ?>
                    <div class="perm-group card border-0 shadow-sm mb-3" data-group="specials">
                        <div class="perm-group-header special d-flex align-items-center gap-2">
                            <i class="fas fa-star"></i>
                            <span class="fw-bold">صلاحيات خاصة</span>
                            <span class="badge bg-light text-dark ms-auto group-count">0</span>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                        <div class="perm-group-body p-3" style="display:none;">
                            <div class="row g-2">
                                <?php $__currentLoopData = $specials; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $special): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="col-md-6 perm-row" data-search="<?php echo e($special['label']); ?> <?php echo e($special['name']); ?>">
                                        <label class="special-item d-flex align-items-center gap-2 <?php if($special['name'] === 'فيو'): ?> view-only <?php endif; ?>">
                                            <input type="checkbox" class="form-check-input perm-checkbox mt-0" value="<?php echo e($special['id']); ?>"
                                                   <?php if($special['locked']): ?> data-locked="1" <?php endif; ?>
                                                   <?php if($special['owner']): ?> data-owner="1" <?php endif; ?>>
                                            <span><?php echo e($special['label']); ?></span>
                                            <?php if($special['locked']): ?><i class="fas fa-lock text-danger ms-auto"></i><?php endif; ?>
                                        </label>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.perm-hero { border-radius: 16px; background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); }
.perm-side { border-radius: 16px; position: sticky; top: 80px; }
.perm-group { border-radius: 14px; overflow: hidden; }
.perm-group-header { padding: 10px 16px; cursor: pointer; user-select: none; background: linear-gradient(135deg, #2a5298, #4b79c8); color: #fff; }
.perm-group-header.special { background: linear-gradient(135deg, #8e44ad, #c0392b); }
.perm-group.open .toggle-icon { transform: rotate(180deg); }
.toggle-icon { transition: transform .2s; }
.perm-table th { font-size: .78rem; white-space: nowrap; background: #f5f7fb; }
.perm-table td { font-size: .85rem; }
.perm-table .form-check-input { width: 1.15em; height: 1.15em; cursor: pointer; }
.perm-table .form-check-input:disabled { cursor: not-allowed; }
.col-toggle { cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
.col-toggle input { display: none; }
.col-toggle:hover { color: #2a5298; }
.lock-icon { font-size: .65rem; }
.special-item { padding: 8px 12px; border: 1px solid #e5e9f0; border-radius: 10px; background: #fff; cursor: pointer; }
.special-item:has(input:checked) { background: #eef3ff; border-color: #2a5298; }
.special-item.view-only:has(input:checked) { background: #fff3cd; border-color: #e0a800; }
.perm-row.search-hidden { display: none; }
#userSelect { cursor: pointer; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var totalCells = <?php echo e($totalCells); ?>;
    var currentUserId = null;
    var selectedIsAdmin = false;

    function rowBoxes($row) { return $row.find('.perm-checkbox'); }

    function syncRow($row) {
        var $boxes = rowBoxes($row).filter(':not(:disabled)');
        $row.find('.row-check').prop('checked', $boxes.length > 0 && $boxes.filter(':checked').length === $boxes.length);
    }

    function updateCounts() {
        $('#selectedCount').text($('.perm-checkbox:checked').length + ' / ' + totalCells);
        $('.perm-group').each(function () {
            var $g = $(this);
            $g.find('.group-count').text($g.find('.perm-checkbox:checked').length + ' / ' + $g.find('.perm-checkbox').length);
            $g.find('.col-check').each(function () {
                var $col = $g.find('.perm-checkbox[data-action="' + $(this).data('action') + '"]:not(:disabled)');
                $(this).prop('checked', $col.length > 0 && $col.filter(':checked').length === $col.length);
            });
        });
        $('.perm-table .perm-row').each(function () { syncRow($(this)); });
    }

    function setBox($box, checked) {
        if ($box.is(':disabled')) return;
        $box.prop('checked', checked);
        var $row = $box.closest('tr.perm-row');
        if (!$row.length) return;
        if (checked && $box.data('action') !== 'view') {
            var $view = $row.find('.perm-checkbox[data-action="view"]');
            if (!$view.is(':disabled')) $view.prop('checked', true);
        }
        if (!checked && $box.data('action') === 'view') {
            rowBoxes($row).filter(':not(:disabled)').prop('checked', false);
        }
    }

    function applyLocks() {
        $('.perm-checkbox').prop('disabled', false);
        $('.row-check, .col-check').prop('disabled', false);
        if (selectedIsAdmin) {
            $('.perm-checkbox, .row-check, .col-check').prop('disabled', true);
            return;
        }
        $('.perm-checkbox[data-locked="1"]').prop('disabled', true);
    }

    $('#userSelect').on('change', function () {
        var $opt = $(this).find('option:selected');
        currentUserId = $(this).val() || null;
        if (!currentUserId) {
            $('#userInfo, #adminNote, #permissionsContent').addClass('d-none');
            $('#noUserSelected').removeClass('d-none');
            $('#savePermissionsBtn').prop('disabled', true);
            return;
        }
        selectedIsAdmin = String($opt.data('admin')) === '1';
        $('#selectedUserName').text($.trim($opt.text()));
        $('#selectedUserEmail').text($opt.data('email'));
        $('#userInfo').removeClass('d-none');
        $('#adminNote').toggleClass('d-none', !selectedIsAdmin);
        loadUserPermissions();
    });

    function loadUserPermissions() {
        var url = '<?php echo e(route('permissions.user', ['user' => '__ID__'])); ?>'.replace('__ID__', currentUserId);
        $.getJSON(url, { _: Date.now() }).done(function (response) {
            var ids = (response.permissions || []).map(Number);
            applyLocks();
            $('.perm-checkbox').each(function () {
                $(this).prop('checked', selectedIsAdmin || ids.indexOf(Number(this.value)) !== -1);
            });
            $('.perm-checkbox[data-owner="1"]').prop('checked', String(currentUserId) === '1').prop('disabled', true);
            $('#noUserSelected').addClass('d-none');
            $('#permissionsContent').removeClass('d-none');
            $('#savePermissionsBtn').prop('disabled', selectedIsAdmin);
            updateCounts();
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'خطأ', text: (xhr.responseJSON && xhr.responseJSON.message) || 'حدث خطأ في جلب الصلاحيات' });
        });
    }

    $(document).on('change', '.perm-checkbox', function () {
        setBox($(this), this.checked);
        updateCounts();
    });

    $(document).on('change', '.row-check', function () {
        var checked = this.checked;
        var $row = $(this).closest('tr');
        if (checked) {
            rowBoxes($row).each(function () { setBox($(this), true); });
        } else {
            rowBoxes($row).filter(':not(:disabled)').prop('checked', false);
        }
        updateCounts();
    });

    $(document).on('change', '.col-check', function () {
        var checked = this.checked;
        var action = $(this).data('action');
        $(this).closest('table').find('tr.perm-row:not(.search-hidden) .perm-checkbox[data-action="' + action + '"]').each(function () {
            setBox($(this), checked);
        });
        updateCounts();
    });

    $('.perm-group-header').on('click', function () {
        var $g = $(this).closest('.perm-group');
        $g.toggleClass('open').find('.perm-group-body').slideToggle(150);
    });
    $('#expandAll').on('click', function () { $('.perm-group').addClass('open').find('.perm-group-body').slideDown(150); });
    $('#collapseAll').on('click', function () { $('.perm-group').removeClass('open').find('.perm-group-body').slideUp(150); });

    $('#clearAll').on('click', function () {
        $('.perm-checkbox:not(:disabled)').prop('checked', false);
        updateCounts();
    });

    $('#moduleSearch').on('input', function () {
        var q = $.trim(this.value).toLowerCase();
        $('.perm-row').each(function () {
            $(this).toggleClass('search-hidden', q !== '' && String($(this).data('search')).toLowerCase().indexOf(q) === -1);
        });
        $('.perm-group').each(function () {
            var $g = $(this);
            var visible = $g.find('.perm-row:not(.search-hidden)').length > 0;
            $g.toggle(visible);
            if (q !== '' && visible) $g.addClass('open').find('.perm-group-body').show();
        });
    });

    $('#savePermissionsBtn').on('click', function () {
        if (!currentUserId || selectedIsAdmin) return;
        var ids = $('.perm-checkbox:checked:not(:disabled)').map(function () { return this.value; }).get();
        var $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> جاري الحفظ...');

        $.ajax({
            url: '<?php echo e(route('permissions.update-user', ['user' => '__ID__'])); ?>'.replace('__ID__', currentUserId),
            type: 'POST',
            data: { _token: '<?php echo e(csrf_token()); ?>', _method: 'PUT', permissions: ids },
        }).done(function (response) {
            Swal.fire({ icon: 'success', title: 'تم الحفظ', text: response.message, timer: 1800, showConfirmButton: false });
            loadUserPermissions();
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'حدث خطأ في الحفظ';
            Swal.fire({ icon: 'error', title: 'خطأ', text: msg });
        }).always(function () {
            $btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i> حفظ الصلاحيات');
        });
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/permissions.blade.php ENDPATH**/ ?>