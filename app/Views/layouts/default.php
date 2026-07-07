<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= $this->e($title ?? 'Thư viện') ?></title>

    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/style.css">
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

<!-- Scroll-to-top button -->
<button id="scrollTop" aria-label="Lên đầu trang" title="Lên đầu trang">
    <i class="bi bi-chevron-up"></i>
</button>

<script>
(function () {
    var btn = document.getElementById('scrollTop');
    var navbar = document.querySelector('.navbar');

    function syncHeaderState() {
        if (btn) {
            btn.classList.toggle('show', window.scrollY > 280);
        }

        if (navbar) {
            navbar.classList.toggle('navbar-shrink', window.scrollY > 40);
        }

    }

    window.addEventListener('scroll', syncHeaderState, { passive: true });
    syncHeaderState();

    if (btn) {
        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
})();
</script>

</body>
</html>