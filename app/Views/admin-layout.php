<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($title ?? 'Admin - Thư viện') ?></title>
    <link rel="icon" type="image/png" href="/img/logo.png">

    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <?php $styleVersion = @filemtime(ROOTDIR . 'public/css/style.css') ?: time(); ?>
    <link rel="stylesheet" href="/css/style.css?v=<?= $this->e($styleVersion) ?>">

    <!-- JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body>

<div class="admin-container">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-header">
            <a class="admin-sidebar-brand" href="/admin">
                <i class="bi bi-speedometer2"></i>
                <span>Admin Panel</span>
            </a>
        </div>

        <nav class="admin-sidebar-nav">
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin') && strpos($_SERVER['REQUEST_URI'], '/admin/') === false ? 'active' : '' ?>" href="/admin">
                    <i class="bi bi-house"></i>
                    <span>Tổng quan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/books') ? 'active' : '' ?>" href="/admin/books">
                    <i class="bi bi-file-text"></i>
                    <span>Quản lý tác phẩm</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/authors') ? 'active' : '' ?>" href="/admin/authors">
                    <i class="bi bi-person-lines-fill"></i>
                    <span>Quản lý tác giả</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/categories') ? 'active' : '' ?>" href="/admin/categories">
                    <i class="bi bi-grid-3x3-gap"></i>
                    <span>Quản lý thể loại</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/shelves') ? 'active' : '' ?>" href="/admin/shelves">
                    <i class="bi bi-bookshelf"></i>
                    <span>Quản lý kệ sách</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/users') ? 'active' : '' ?>" href="/admin/users">
                    <i class="bi bi-people"></i>
                    <span>Quản lý người dùng</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/borrows') ? 'active' : '' ?>" href="/admin/borrows">
                    <i class="bi bi-journal-check"></i>
                    <span>Duyệt mượn sách</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/reports') ? 'active' : '' ?>" href="/admin/reports">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Báo cáo</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/settings') ? 'active' : '' ?>" href="/admin/settings">
                    <i class="bi bi-sliders"></i>
                    <span>Cài đặt</span>
                </a>
            </li>
            <li class="nav-item">
                <hr style="margin: .5rem 0; border-color: rgba(255,255,255,.1);">
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/">
                    <i class="bi bi-arrow-left"></i>
                    <span>Về trang chủ</span>
                </a>
            </li>
            <li class="nav-item">
                <form method="POST" action="/logout" style="margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?? '' ?>">
                    <button class="nav-link w-100 border-0" style="background: none; color: rgba(255,255,255,.75); cursor: pointer; text-align: left;">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </li>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <div class="admin-topbar">
            <h1 class="admin-topbar-title"><?= $this->e($title ?? 'Admin') ?></h1>
            <div class="text-muted small">
                <?php $currentUser = AUTHGUARD()->user(); ?>
                <?= $this->e(is_object($currentUser) ? ($currentUser->name ?? $currentUser->email ?? 'Admin') : 'Admin') ?>
            </div>
        </div>

        <?php
            $flashMessages = session_get_once('messages', []);
            if (!empty($flashMessages)):
        ?>
            <div class="container-fluid px-0">
                <?php foreach ($flashMessages as $type => $message): ?>
                    <?php $alertClass = $type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'info'); ?>
                    <div class="alert alert-<?= $alertClass ?> alert-dismissible fade show m-3 mb-0" role="alert">
                        <i class="bi bi-<?= $type === 'success' ? 'check-circle' : ($type === 'error' ? 'exclamation-circle' : 'info-circle') ?> me-2"></i>
                        <?= $this->e($message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="admin-content">
            <?= $this->section('page') ?>
        </div>

        <footer class="admin-footer">
            <strong>Thư viện</strong> Admin Panel &copy; 2026. Bảo lưu mọi quyền.
        </footer>
    </main>
</div>

</body>
</html>
