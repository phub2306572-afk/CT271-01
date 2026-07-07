<?php
    $q = $q ?? '';
    $category = $category ?? '';
    $books = $books ?? [];
    $total = $total ?? count($books);
    $page = $page ?? 1;
    $totalPages = $totalPages ?? 1;
    $basePath = $basePath ?? '/sach';
?>

<div class="container mt-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h4 class="mb-1 fw-bold">Tất cả sách</h4>
            <div class="text-secondary">
                Hiển thị <?= $this->e($total) ?> sách
                <?php if (!empty($category)): ?>
                    · Thể loại: <span class="fw-semibold"><?= $this->e($category) ?></span>
                <?php endif; ?>
                <?php if (!empty($q)): ?>
                    · Từ khóa: <span class="fw-semibold"><?= $this->e($q) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <a class="btn btn-outline-info" href="/">
            <i class="bi bi-arrow-left"></i>
            Về trang chủ
        </a>
    </div>

    <hr>

    <div class="row g-3">
        <?php foreach ($books as $book): ?>
            <div class="col-6 col-md-4 col-xl-3">
                <div class="product-card h-100">
                    <div class="ratio ratio-3x4 bg-secondary-subtle rounded-3 overflow-hidden">
                        <img
                            src="<?= $this->e($book['image'] ?? '/img/books/01.svg') ?>"
                            alt="<?= $this->e($book['title'] ?? 'Bìa sách') ?>"
                            class="w-100 h-100 object-fit-cover"
                            onerror="this.onerror=null;this.src='/img/books/01.svg';"
                            loading="lazy"
                        >
                    </div>
                    <h6 class="mt-2 mb-1 fw-semibold">
                        <?= $this->e($book['title']) ?>
                    </h6>
                    <div class="text-secondary small mb-1">
                        <?= $this->e($book['author']) ?>
                    </div>
                    <div class="small mb-2">
                        <span class="badge text-bg-info"><?= $this->e($book['category']) ?></span>
                    </div>
                    <div class="d-grid">
                        <a href="<?= $this->e((string) ($book['detail_url'] ?? '#')) ?>" class="btn btn-cart">
                            <i class="bi bi-book"></i>
                            Xem sách
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-4" aria-label="Pagination">
            <ul class="pagination justify-content-center flex-wrap">
                <?php
                    $prevPage = max(1, $page - 1);
                    $nextPage = min($totalPages, $page + 1);

                    $baseParams = [];
                    if (!empty($q)) {
                        $baseParams['q'] = $q;
                    }
                    if ($basePath === '/sach' && !empty($category)) {
                        $baseParams['category'] = $category;
                    }

                    $pageUrl = function (int $p) use ($baseParams, $basePath): string {
                        $params = $baseParams;
                        $params['page'] = $p;
                        return $basePath . '?' . http_build_query($params);
                    };

                    $window = 2;
                    $start = max(1, $page - $window);
                    $end = min($totalPages, $page + $window);
                ?>

                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= $this->e($pageUrl($prevPage)) ?>" aria-label="Previous">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>

                <?php if ($start > 1): ?>
                    <li class="page-item"><a class="page-link" href="<?= $this->e($pageUrl(1)) ?>">1</a></li>
                    <?php if ($start > 2): ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($p = $start; $p <= $end; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= $this->e($pageUrl($p)) ?>"><?= $this->e($p) ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($end < $totalPages): ?>
                    <?php if ($end < $totalPages - 1): ?>
                        <li class="page-item disabled"><span class="page-link">…</span></li>
                    <?php endif; ?>
                    <li class="page-item"><a class="page-link" href="<?= $this->e($pageUrl($totalPages)) ?>"><?= $this->e($totalPages) ?></a></li>
                <?php endif; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= $this->e($pageUrl($nextPage)) ?>" aria-label="Next">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
