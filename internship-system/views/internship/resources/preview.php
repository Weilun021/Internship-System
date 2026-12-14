<!-- Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. -->
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($fileName); ?> | TAR UMT</title>
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/dashboard.css')); ?>">
</head>
<body class="pdf-viewer">
    <header class="pdf-viewer-toolbar">
        <a class="pdf-viewer-action" href="<?php echo e($backRoute); ?>">
            <?php echo $__viewRenderer->component('icon', ['name' => 'arrow-left'], ''); ?> Back
        </a>
        <h1><?php echo e($fileName); ?></h1>
        <a class="pdf-viewer-action" href="<?php echo e($downloadRoute); ?>">
            <?php echo $__viewRenderer->component('icon', ['name' => 'download'], ''); ?> Download
        </a>
    </header>
    <iframe class="pdf-preview-frame" src="<?php echo e($inlineRoute); ?>" title="<?php echo e($fileName); ?>"></iframe>
</body>
</html>
