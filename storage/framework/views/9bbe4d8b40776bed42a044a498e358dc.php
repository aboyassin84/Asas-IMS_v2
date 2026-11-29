<?php
    $shareTitle = trim((string) config('app.company_name', 'شركة أساس'));
    $shareDescription = 'منظومة المخازن والتوريدات';
    $host = request()->getHost();
    $scheme = request()->secure() || $host === 'ims-v2.asas-estates.com' ? 'https' : request()->getScheme();
    $shareBase = $scheme . '://' . $host;
    $shareUrl = $shareBase . '/';
    $shareImage = $shareBase . '/img/logoo.png';
?>
<meta name="description" content="<?php echo e($shareTitle); ?> — <?php echo e($shareDescription); ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?php echo e($shareTitle); ?>">
<meta property="og:title" content="<?php echo e($shareTitle); ?>">
<meta property="og:description" content="<?php echo e($shareDescription); ?>">
<meta property="og:url" content="<?php echo e($shareUrl); ?>">
<meta property="og:locale" content="ar_AR">
<meta property="og:image" content="<?php echo e($shareImage); ?>">
<meta property="og:image:secure_url" content="<?php echo e($shareImage); ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1376">
<meta property="og:image:height" content="768">
<meta property="og:image:alt" content="<?php echo e($shareTitle); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo e($shareTitle); ?>">
<meta name="twitter:description" content="<?php echo e($shareDescription); ?>">
<meta name="twitter:image" content="<?php echo e($shareImage); ?>">
<link rel="image_src" href="<?php echo e($shareImage); ?>">
<?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/partials/social-meta.blade.php ENDPATH**/ ?>