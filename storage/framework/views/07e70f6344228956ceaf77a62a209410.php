<header class="app-topbar no-print" id="appTopbar">
    <div class="tb-start">
        <button type="button" class="tb-icon-btn" id="sidebarToggle" aria-label="إظهار أو إخفاء القائمة" title="القائمة">
            <i class="fas fa-bars"></i>
        </button>
        <div class="tb-heading">
            <span class="tb-section" id="tbSection" hidden></span>
            <h1 class="tb-title" id="tbTitle"><?php echo $__env->yieldContent('title', 'المخازن'); ?></h1>
        </div>
    </div>
    <div class="tb-center">
        <button type="button" class="tb-search" id="tbSearch" title="بحث عن صفحة">
            <i class="fas fa-search"></i>
            <span class="tb-search-label">ابحث عن الصفحة</span>
            <kbd>Ctrl K</kbd>
        </button>
    </div>
    <div class="tb-end">
        <?php if(auth()->guard()->check()): ?>
            <?php if(!empty($impersonating)): ?>
                <form method="POST" action="<?php echo e(route('impersonation.stop')); ?>" class="m-0" data-impersonation-exit="1">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="tb-logout" title="إنهاء التقمص" style="background:#f59e0b;color:#1a2029;">
                        <i class="fas fa-right-left"></i>
                        <span>إنهاء التقمص</span>
                    </button>
                </form>
            <?php endif; ?>
            <form method="POST" action="<?php echo e(route('logout')); ?>" class="m-0">
                <?php echo csrf_field(); ?>
                <button type="submit" class="tb-logout" title="تسجيل الخروج">
                    <i class="fas fa-right-from-bracket"></i>
                    <span>تسجيل الخروج</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</header>
<?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/partials/topbar.blade.php ENDPATH**/ ?>