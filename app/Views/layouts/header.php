<?php
    $currentUser = AUTHGUARD()->user() ?? ($_SESSION['user'] ?? null);
    $flashMessages = session_get_once('messages', []);

    $userName = null;
    if ($currentUser) {
        if (is_object($currentUser)) {
            $userName = $currentUser->name ?? $currentUser->email ?? null;
        } elseif (is_array($currentUser)) {
            $userName = $currentUser['name'] ?? $currentUser['email'] ?? null;
        }
    }

    $adminEmail = $_ENV['ADMIN_EMAIL'] ?? 'admin@ct271.local';
    $currentEmail = null;
    if (is_object($currentUser)) {
        $currentEmail = $currentUser->email ?? null;
    } elseif (is_array($currentUser)) {
        $currentEmail = $currentUser['email'] ?? null;
    }
    $isAdminUser = is_string($currentEmail) && is_string($adminEmail) && strcasecmp($currentEmail, $adminEmail) === 0;

    $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $activeCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = rtrim($path, '/');
    $path = $path === '' ? '/' : $path;

    // Keep list small + relevant to current demo dataset.
    $categories = [
        'Văn học',
        'Tiểu thuyết',
        'Tâm lý',
        'Hư cấu',
        'Lịch sử',
        'Khoa học',
        'Tình cảm',
        'Truyện ngắn',
        'Kinh dị',
    ];

    $categorySlugMap = [
        'van-hoc' => 'Văn học',
        'tieu-thuyet' => 'Tiểu thuyết',
        'tam-ly' => 'Tâm lý',
        'hu-cau' => 'Hư cấu',
        'lich-su' => 'Lịch sử',
        'khoa-hoc' => 'Khoa học',
        'tinh-cam' => 'Tình cảm',
        'truyen-ngan' => 'Truyện ngắn',
        'kinh-di' => 'Kinh dị',
    ];
    $categoryNameToSlug = array_flip($categorySlugMap);

    $activeCategorySlug = null;
    if (preg_match('#^/the-loai/([^/]+)$#', $path, $matches)) {
        $activeCategorySlug = $matches[1];
        if (isset($categorySlugMap[$activeCategorySlug])) {
            $activeCategory = $categorySlugMap[$activeCategorySlug];
        }
    }

    $searchAction = $activeCategorySlug ? ('/the-loai/' . rawurlencode($activeCategorySlug)) : '/sach';

    $notificationItems = [];
    $notificationCount = 0;

    if ($currentUser && is_object($currentUser)) {
        $currentUserId = (int) ($currentUser->id ?? 0);
        $pdo = DB();
        if ($pdo instanceof \PDO && $currentUserId > 0) {
            try {
                $notificationResult = fetch_user_notifications($pdo, $currentUserId, 20);
                $notificationRows = $notificationResult['items'] ?? [];
                $notificationCount = (int) ($notificationResult['unread_count'] ?? 0);

                foreach ($notificationRows as $row) {
                    $tone = (string) ($row['type'] ?? 'info');
                    $icon = 'bi-info-circle-fill';
                    if ($tone === 'success') {
                        $icon = 'bi-check-circle-fill';
                    } elseif ($tone === 'warning') {
                        $icon = 'bi-hourglass-split';
                    } elseif ($tone === 'danger') {
                        $icon = 'bi-exclamation-triangle-fill';
                    }

                    $meta = 'Vừa xong';
                    if (!empty($row['created_at'])) {
                        $meta = date('d/m/Y H:i', strtotime((string) $row['created_at']));
                    }

                    $notificationItems[] = [
                        'icon' => $icon,
                        'tone' => $tone,
                        'title' => (string) ($row['title'] ?? 'Thông báo'),
                        'message' => (string) ($row['message'] ?? ''),
                        'meta' => $meta,
                        'unread' => !empty($row['is_read']) ? false : true,
                        'href' => (string) ($row['link_url'] ?? '#'),
                    ];
                }
            } catch (\Throwable $exception) {
                $notificationItems = [];
                $notificationCount = 0;
            }
        }
    }

    foreach ($flashMessages as $type => $message) {
        $tone = $type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'info');
        $icon = $tone === 'success' ? 'bi-check-circle-fill' : ($tone === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill');
        $title = $tone === 'success' ? 'Thao tác thành công' : ($tone === 'danger' ? 'Cần chú ý' : 'Thông báo');

        array_unshift($notificationItems, [
            'icon' => $icon,
            'tone' => $tone,
            'title' => $title,
            'message' => (string) $message,
            'meta' => 'Vừa xong',
            'unread' => true,
            'href' => '#',
        ]);
        $notificationCount++;
    }
?>

<?php
    $categoryIcons = [
        'Văn học'    => 'bi-book',
        'Tiểu thuyết'=> 'bi-journal-text',
        'Tâm lý'     => 'bi-heart-pulse',
        'Hư cấu'     => 'bi-stars',
        'Lịch sử'    => 'bi-hourglass-split',
        'Khoa học'   => 'bi-beaker',
        'Tình cảm'   => 'bi-heart',
        'Truyện ngắn'=> 'bi-file-earmark-text',
        'Kinh dị'    => 'bi-moon-stars',
    ];
    $isHome   = ($path === '/');
    $isBooks  = str_starts_with($path, '/sach') || str_starts_with($path, '/the-loai');
?>

<div class="sticky-top" id="site-header">
<nav class="navbar navbar-expand-lg navbar-dark bg-info shadow-sm">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="/">
            <i class="bi bi-book-half brand-icon fs-5"></i>
            <span>Thư viện</span>
        </a>

        <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $isHome ? 'active fw-semibold' : '' ?>" href="/">
                        <i class="bi bi-house-door me-1"></i>Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($path === '/sach') ? 'active fw-semibold' : '' ?>" href="/sach">
                        <i class="bi bi-collection me-1"></i>Tất cả sách
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= $isBooks && $path !== '/sach' ? 'active fw-semibold' : '' ?>"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-grid me-1"></i>Thể loại
                    </a>
                    <ul class="dropdown-menu dropdown-menu-animated shadow-sm border-0">
                        <?php foreach ($categories as $cat): ?>
                            <?php $slug = $categoryNameToSlug[$cat] ?? ''; ?>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 <?= ($activeCategorySlug === $slug) ? 'active' : '' ?>"
                                   href="<?= $slug !== '' ? ('/the-loai/' . $this->e(rawurlencode($slug))) : '/sach' ?>">
                                    <i class="bi <?= $categoryIcons[$cat] ?? 'bi-tag' ?> text-info"></i>
                                    <?= $this->e($cat) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>

            <!-- Search -->
            <form class="d-flex align-items-center me-lg-3 mb-2 mb-lg-0 nav-search-form" action="<?= $this->e($searchAction) ?>" method="GET" role="search">
                <?php if (!$activeCategorySlug && $activeCategory !== ''): ?>
                    <input type="hidden" name="category" value="<?= $this->e($activeCategory) ?>">
                <?php endif; ?>
                <div class="input-group input-group-sm">
                    <input class="form-control border-0" name="q" value="<?= $this->e($q) ?>"
                           placeholder="Tìm sách, tác giả…" aria-label="Tìm kiếm">
                    <button class="btn btn-light fw-semibold px-3" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>

            <!-- Notification Bell -->
            <div class="nav-item dropdown me-1">
                <a class="nav-link text-white position-relative notif-btn"
                   href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Thông báo">
                    <i class="bi bi-bell fs-5"></i>
                    <?php if ($notificationCount > 0): ?>
                        <span class="notif-badge"><?= $this->e($notificationCount) ?></span>
                    <?php endif; ?>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated notif-dropdown shadow border-0 p-0">
                    <div class="notif-header d-flex align-items-center justify-content-between px-3 py-2">
                        <span class="fw-bold">Thông báo</span>
                        <?php if ($notificationCount > 0): ?>
                            <span class="badge text-bg-info rounded-pill"><?= $this->e($notificationCount) ?> mới</span>
                        <?php else: ?>
                            <span class="badge text-bg-light text-info rounded-pill">Không có mới</span>
                        <?php endif; ?>
                    </div>
                    <div class="notif-list">
                        <?php foreach ($notificationItems as $item): ?>
                            <a href="<?= $this->e((string) ($item['href'] ?? '#')) ?>" class="notif-item d-flex gap-3 align-items-start <?= !empty($item['unread']) ? 'unread' : '' ?>">
                                <span class="notif-icon bg-<?= $this->e($item['tone']) ?>-subtle text-<?= $this->e($item['tone']) ?>">
                                    <i class="bi <?= $this->e($item['icon']) ?>"></i>
                                </span>
                                <div class="flex-grow-1">
                                    <div class="notif-title"><?= $this->e($item['title']) ?></div>
                                    <div class="notif-meta">
                                        <?= $this->e($item['message']) ?> · <?= $this->e($item['meta']) ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php if (empty($notificationItems)): ?>
                        <div class="notif-footer text-center py-2 text-muted small">Chưa có thông báo.</div>
                    <?php else: ?>
                        <div class="notif-footer text-center py-2">
                            <span class="text-info small fw-semibold">Tổng cộng <?= $this->e((string) count($notificationItems)) ?> thông báo</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- User -->
            <div class="d-flex align-items-center gap-2">
                <?php if (!$currentUser): ?>
                    <a class="btn btn-outline-light btn-sm" href="/login">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
                    </a>
                    <a class="btn btn-light btn-sm fw-semibold" href="/register">
                        <i class="bi bi-person-plus me-1"></i>Đăng ký
                    </a>
                <?php else: ?>
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white d-flex align-items-center gap-1"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="user-avatar-badge">
                                <?= mb_strtoupper(mb_substr($userName ?? 'U', 0, 1)) ?>
                            </span>
                            <span class="d-none d-lg-inline"><?= $this->e($userName ?? 'Tài khoản') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-animated shadow-sm border-0">
                            <li class="px-3 py-2 text-secondary small fw-semibold">
                                <?= $this->e($userName ?? '') ?>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a class="dropdown-item" href="/profile"><i class="bi bi-person me-2 text-info"></i>Thay đổi thông tin</a></li>
                            <?php if (!$isAdminUser): ?>
                                <li><a class="dropdown-item" href="/lich-su-muon"><i class="bi bi-clock-history me-2 text-info"></i>Lịch sử mượn</a></li>
                                <li><a class="dropdown-item" href="/lich-su-tra"><i class="bi bi-arrow-return-left me-2 text-info"></i>Lịch sử trả</a></li>
                            <?php endif; ?>
                            <?php if ($isAdminUser): ?>
                                <li><a class="dropdown-item" href="/admin"><i class="bi bi-gear-fill me-2 text-info"></i>Trang quản trị</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="POST" action="/logout" class="px-3 py-1">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">
                                    <button class="btn btn-sm btn-outline-danger w-100">
                                        <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Category quick-strip -->
<div class="category-strip bg-info">
    <div class="container">
        <ul class="nav">
            <li class="nav-item">
                <a class="nav-link <?= $isHome ? 'active' : '' ?>" href="/">
                    <i class="bi bi-house-door me-1"></i>Trang chủ
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $path === '/sach' ? 'active' : '' ?>" href="/sach">
                    <i class="bi bi-collection me-1"></i>Tất cả
                </a>
            </li>
            <?php foreach ($categories as $cat): ?>
                <?php $slug = $categoryNameToSlug[$cat] ?? ''; ?>
                <li class="nav-item">
                    <a class="nav-link <?= ($activeCategorySlug === $slug) ? 'active' : '' ?>"
                       href="<?= $slug !== '' ? ('/the-loai/' . rawurlencode($slug)) : '/sach' ?>">
                        <i class="bi <?= $categoryIcons[$cat] ?? 'bi-tag' ?> me-1"></i><?= $this->e($cat) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
</div><!-- /#site-header -->

<?php if (!empty($flashMessages)): ?>
    <div class="container mt-3">
        <?php foreach ($flashMessages as $type => $message): ?>
            <?php $alertClass = $type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'info'); ?>
            <div class="alert alert-<?= $alertClass ?> alert-dismissible fade show js-flash-alert" role="alert">
                <?= $this->e($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const alerts = document.querySelectorAll('.js-flash-alert');
            if (!alerts.length) {
                return;
            }

            setTimeout(function () {
                alerts.forEach(function (alert) {
                    if (window.bootstrap && bootstrap.Alert) {
                        const instance = bootstrap.Alert.getOrCreateInstance(alert);
                        instance.close();
                    } else {
                        alert.remove();
                    }
                });
            }, 5000);
        });
    </script>
<?php endif; ?>