<?php
    $tone = match ($status) {
        'overdue' => 'danger',
        'partial' => 'warning',
        'closed' => 'secondary',
        'return' => 'success',
        'transfer' => 'info',
        'damage' => 'dark',
        default => 'primary',
    };
?>
<span class="badge text-bg-<?php echo e($tone); ?> c-pill"><?php echo e($label); ?></span>
<?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/custodies/_status.blade.php ENDPATH**/ ?>