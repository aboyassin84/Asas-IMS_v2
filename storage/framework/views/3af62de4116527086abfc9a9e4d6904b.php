<?php $__env->startSection('title', 'تحديث الملف الشخصي'); ?>

<?php $__env->startSection('content'); ?>
    <div class="container py-5">
        <div class="row">
            
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
            <div class="col-12 mb-4">
                
                <div class="card shadow border-0">
                    <div class="card-body" id="container">
                        <h3 class="card-title text-primary">
                            <?php echo e(__('تحديث المعلومات الشخصية')); ?>

                        </h3>
                        <p class="card-text text-muted">
                            <?php echo e(__('قم بتحديث بيانات حسابك مثل الاسم والبريد الإلكتروني.')); ?>

                        </p>
                        <div class="mt-3">
                            <?php echo $__env->make('profile.partials.update-profile-information-form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-12 mb-4">
                
                <div class="card shadow border-0">
                    <div class="card-body">
                        <h3 class="card-title text-primary">
                            <?php echo e(__('تغيير كلمة المرور')); ?>

                        </h3>
                        <p class="card-text text-muted">
                            <?php echo e(__('احرص على اختيار كلمة مرور قوية لضمان حماية حسابك.')); ?>

                        </p>
                        <div class="mt-3">
                            <?php echo $__env->make('profile.partials.update-password-form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('منظومة')): ?>
                <div class="col-12">
                    
                    <div class="card shadow border-0">
                        <div class="card-body">
                            <h3 class="card-title text-danger">
                                <?php echo e(__('حذف الحساب')); ?>

                            </h3>
                            <p class="card-text text-muted">
                                <?php echo e(__('عند حذف حسابك، سيتم فقدان جميع بياناتك بشكل دائم. تأكد من حفظ أي معلومات هامة قبل المتابعة.')); ?>

                            </p>
                            <div class="mt-3">
                                <?php echo $__env->make('profile.partials.delete-user-form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/profile/edit.blade.php ENDPATH**/ ?>