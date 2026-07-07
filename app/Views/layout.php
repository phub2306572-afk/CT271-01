<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($title ?? 'Thư viện') ?></title>
    <link rel="icon" type="image/png" href="/img/logo.png">
    <link rel="apple-touch-icon" href="/img/logo.png">

    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <?php $styleVersion = @filemtime(ROOTDIR . 'public/css/style.css') ?: time(); ?>
    <link rel="stylesheet" href="/css/style.css?v=<?= $this->e($styleVersion) ?>">

    <!-- JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body>

<?php $this->insert('layouts/header'); ?>

<?php $this->insert('layouts/category_offcanvas'); ?>

<main class="site-main">
    <?= $this->section('page') ?>
</main>

<?php $this->insert('layouts/footer'); ?>

</body>
</html>