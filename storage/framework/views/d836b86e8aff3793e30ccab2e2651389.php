<?php $__env->startSection('title', 'إدارة المستخدمين'); ?>

<?php $__env->startSection('content'); ?>

    <div class="container">
        <div class="col-lg-12 col-md-10 mx-auto">
            
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card bg-success text-white shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-2">المستخدمين النشطين</h6>
                               <h2 class="mb-0">
    <?php echo e(max(0, $users->where('status', 'active')->count() - 1)); ?>

</h2>
                            </div>
                            <i class="fas fa-user-check fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-danger text-white shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title mb-2">المستخدمين غير النشطين</h6>
                                <h2 class="mb-0"><?php echo e($users->where('status', 'inactive')->count()); ?></h2>
                            </div>
                            <i class="fas fa-user-clock fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-lg border-0">
                <div class="card-header bg-gradient-primary text-white text-center py-3" 
                     style="background: linear-gradient(45deg, #667eea, #764ba2);">
                    <h4 class="mb-0">
                        <i class="fas fa-users me-2"></i>
                        إدارة المستخدمين
                    </h4>
                </div>
                
                <div class="card-body" id="container">

                    
                    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                    <!-- جدول المستخدمين -->
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered text-center align-middle DataTable">
                            <thead class="table-dark text-white">
                                <tr>
                                    <th class="text-center text-white">#</th>
                                    <th class="text-center text-white">الاسم</th>
                                    <th class="text-center text-white">البريد الإلكتروني</th>
                                    <th class="text-center text-white">الحالة</th>
                                    <th class="text-center text-white">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                
                                <?php
                                    $sortedUsers = $users->where('id', '!=', 1)->sortBy(function($user) {
                                        return $user->status == 'active' ? 0 : 1;
                                    });
                                ?>

                                <?php $__currentLoopData = $sortedUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr class="<?php echo e($user->status == 'inactive' ? 'inactive-row' : ''); ?>">
                                        <td class="fw-bold"><?php echo e($loop->iteration); ?></td>
                                        
                                        <td>
                                            <i class="fas fa-user-circle me-2 text-primary"></i>
                                            <?php echo e($user->name); ?>

                                        </td>
                                        
                                        <td>
                                            <i class="fas fa-envelope me-2 text-secondary"></i>
                                            <?php echo e($user->email); ?>

                                        </td>
                                        
                                        <td>
                                            <span class="status-badge <?php echo e($user->status == 'active' ? 'status-active' : 'status-inactive'); ?>">
                                                <i class="fas <?php echo e($user->status == 'active' ? 'fa-check-circle' : 'fa-clock'); ?> me-1"></i>
                                                <?php echo e($user->status == 'active' ? 'نشط' : 'غير نشط'); ?>

                                            </span>
                                        </td>
                                        
                                        <td>
                                            <form action="<?php echo e(route('users.updateStatus', $user->id)); ?>" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <div class="d-flex gap-2 justify-content-center">
                                                    <select name="status" class="form-select form-select-sm" style="width: auto; min-width: 100px;">
                                                        <option value="active" <?php echo e($user->status == 'active' ? 'selected' : ''); ?>>نشط</option>
                                                        <option value="inactive" <?php echo e($user->status == 'inactive' ? 'selected' : ''); ?>>غير نشط</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-sync-alt me-1"></i>
                                                        تحديث
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if($users->count() <= 1): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-users-slash fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">لا يوجد مستخدمين لعرضهم</h5>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

<style>
    .bg-gradient-primary {
        background: linear-gradient(45deg, #667eea, #764ba2);
    }
    
    .opacity-50 {
        opacity: 0.5;
    }
    
    /* ===== تنسيق الصف غير النشط بشكل كامل ===== */
    .inactive-row {
        background: linear-gradient(135deg, rgba(255, 99, 132, 0.25), rgba(255, 159, 64, 0.25)) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        transition: all 0.3s ease;
    }
    
    .inactive-row td {
        background: transparent !important;
    }
    
    .inactive-row:hover {
        background: linear-gradient(135deg, rgba(255, 99, 132, 0.35), rgba(255, 159, 64, 0.35)) !important;
        backdrop-filter: blur(10px) !important;
        -webkit-backdrop-filter: blur(10px) !important;
    }
    
    /* تنسيق النص داخل الصف غير النشط */
    .inactive-row td {
        color: #721c24 !important;
        font-weight: 500;
    }
    
    .inactive-row .text-primary,
    .inactive-row .text-secondary {
        color: #721c24 !important;
        opacity: 0.9;
    }
    
    /* ===== باقي التنسيقات كما هي ===== */
    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: center;
        min-width: 100px;
    }
    
    .status-active {
        background: linear-gradient(45deg, #28a745, #20c997);
        color: white;
        box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
    }
    
    .status-inactive {
        background: linear-gradient(45deg, #dc3545, #c82333);
        color: white;
        box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
    }
    
    .table th {
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #dee2e6;
    }
    
    .table td {
        vertical-align: middle;
    }
    
    .card {
        border-radius: 15px;
        overflow: hidden;
    }
    
    .card-header {
        border-bottom: none;
    }
    
    .form-select-sm {
        border-radius: 8px;
        border: 1px solid #e0e0e0;
        padding: 5px 25px 5px 10px;
    }
    
    .btn-outline-primary {
        border-radius: 8px;
        transition: all 0.3s ease;
        white-space: nowrap;
    }
    
    .btn-outline-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    }
    
    .fa-3x {
        filter: drop-shadow(2px 4px 6px rgba(0, 0, 0, 0.1));
    }
    
    .status-badge {
        transition: all 0.3s ease;
    }
    
    .status-badge:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    tbody tr {
        opacity: 0;
    }
    
    /* تحسين عرض الخلايا */
    .table td:last-child {
        min-width: 200px;
    }
    
    .gap-2 {
        gap: 0.5rem;
    }
    
    /* إزالة أي حدود أو هوامش زائدة */
    table {
        border-collapse: collapse;
    }
    
    td, th {
        border: 1px solid #dee2e6;
    }

    /* تحسين المظهر العام */
    .table tbody tr:first-child {
        border-top: 2px solid #dee2e6;
    }
</style>

<script>
    // إضافة تأثيرات حركية بسيطة
    document.addEventListener('DOMContentLoaded', function() {
        const rows = document.querySelectorAll('tbody tr');
        rows.forEach((row, index) => {
            row.style.animation = `fadeInUp 0.5s ease forwards ${index * 0.1}s`;
        });
    });
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/users.blade.php ENDPATH**/ ?>