<?php if(!empty($impersonating)): ?>
<div class="impersonation-banner" role="status">
    <div class="impersonation-banner__text">
        <i class="fas fa-eye"></i>
        <span>
            وضع العرض فقط — تشاهد حساب
            <strong><?php echo e(auth()->user()->name ?? 'مستخدم'); ?></strong>
            كما يراه تماماً
            <?php if(!empty($impersonatorName)): ?>
                <span class="impersonation-banner__actor">حسابك: <?php echo e($impersonatorName); ?></span>
            <?php endif; ?>
        </span>
    </div>
    <form method="POST" action="<?php echo e(route('impersonation.stop')); ?>" data-impersonation-exit="1">
        <?php echo csrf_field(); ?>
        <button type="submit" class="impersonation-banner__exit">
            <i class="fas fa-right-left"></i>
            إنهاء التقمص
        </button>
    </form>
</div>
<style>
.impersonation-banner {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 1080;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 10px 18px;
    background: linear-gradient(90deg, #7c2d12, #b45309 55%, #92400e);
    color: #fff;
    box-shadow: 0 -8px 24px rgba(124, 45, 18, .35);
    font-family: Cairo, sans-serif;
}
body.is-impersonating { padding-bottom: 64px; }
.impersonation-banner__text {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 700;
    font-size: .92rem;
}
.impersonation-banner__actor {
    display: inline-block;
    margin-right: 8px;
    padding: 2px 8px;
    border-radius: 999px;
    background: rgba(255,255,255,.16);
    font-size: .78rem;
    font-weight: 600;
}
.impersonation-banner__exit {
    border: 0;
    border-radius: 999px;
    background: #fff;
    color: #7c2d12;
    font-weight: 800;
    padding: 7px 14px;
    font-size: .85rem;
}
@media print { .impersonation-banner { display: none !important; } }
</style>
<script>
window.IMS_IMPERSONATING = true;
function imsImpersonationWarn() {
    if (window.toastr) {
        toastr.warning('وضع التقمص للعرض فقط. لا يمكن الحفظ أو التعديل.');
    } else {
        alert('وضع التقمص للعرض فقط. لا يمكن الحفظ أو التعديل.');
    }
}
document.addEventListener('submit', function (e) {
    if (e.target && e.target.getAttribute('data-impersonation-exit') === '1') {
        return;
    }
    var method = ((e.target.getAttribute('method') || 'GET')).toUpperCase();
    if (method === 'GET') {
        return;
    }
    e.preventDefault();
    e.stopPropagation();
    imsImpersonationWarn();
}, true);
document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('button[type="submit"], input[type="submit"]');
    if (!btn) return;
    if (btn.closest('[data-impersonation-exit="1"]')) return;
    var form = btn.closest('form');
    if (!form || ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET')) return;
    e.preventDefault();
    e.stopPropagation();
    imsImpersonationWarn();
}, true);
(function () {
    var origFetch = window.fetch;
    if (!origFetch) return;
    window.fetch = function (input, init) {
        init = init || {};
        var method = (init.method || 'GET').toUpperCase();
        if (['POST', 'PUT', 'PATCH', 'DELETE'].indexOf(method) !== -1) {
            var url = typeof input === 'string' ? input : (input && input.url) || '';
            if (url.indexOf('/impersonation/stop') === -1) {
                if (window.toastr) {
                    toastr.warning('وضع التقمص للعرض فقط. لا يمكن تنفيذ هذا الإجراء.');
                }
                return Promise.resolve(new Response(JSON.stringify({ message: 'view only' }), { status: 403 }));
            }
        }
        return origFetch.apply(this, arguments);
    };
})();
</script>
<?php endif; ?>
<?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/partials/impersonation-banner.blade.php ENDPATH**/ ?>