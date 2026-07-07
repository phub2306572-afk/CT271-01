<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
    $stats = $stats ?? ['books' => 0, 'categories' => 0, 'shelves' => 0];
    $filters = $filters ?? ['q' => '', 'category_id' => 0, 'shelf_id' => 0];
    $q = (string) ($filters['q'] ?? '');
    $selectedCategoryId = (int) ($filters['category_id'] ?? 0);
    $selectedShelfId = (int) ($filters['shelf_id'] ?? 0);
    $allShelves = $shelves ?? [];
    $filterShelves = $selectedCategoryId > 0
        ? array_values(array_filter($allShelves, static fn(array $shelf): bool => (int) ($shelf['category_id'] ?? 0) === $selectedCategoryId))
        : $allShelves;
    $editBook = $editBook ?? null;
    $isEditing = is_array($editBook);
    $editBookId = $isEditing ? (int) ($editBook['id'] ?? 0) : 0;
    $isCreating = isset($_GET['create']) && (int) ($_GET['create']) === 1;
    $showForm = $isEditing || $isCreating;

    $baseParams = [];
    if ($q !== '') {
        $baseParams['q'] = $q;
    }
    if ($selectedCategoryId > 0) {
        $baseParams['category_id'] = $selectedCategoryId;
    }
    if ($selectedShelfId > 0) {
        $baseParams['shelf_id'] = $selectedShelfId;
    }

    $baseBooksUrl = '/admin/books';
    if ($baseParams !== []) {
        $baseBooksUrl .= '?' . http_build_query($baseParams);
    }

    $createBooksUrl = '/admin/books?create=1';
    if ($baseParams !== []) {
        $createBooksUrl .= '&' . http_build_query($baseParams);
    }
?>

<div class="admin-books-page">
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="admin-books-header p-3 p-lg-4 text-white d-flex justify-content-between align-items-center">
            <div>
                <div class="small opacity-75">Danh sách và quản lý</div>
                <h2 class="h4 mb-0">Quản lý tác phẩm</h2>
            </div>
            <?php
                $toggleHref = $showForm ? $baseBooksUrl : $createBooksUrl;
                $toggleLabel = $isEditing ? 'Sửa sách' : ($showForm ? 'Ẩn form' : 'Thêm sách');
                $toggleIcon = $isEditing ? 'pencil-square' : ($showForm ? 'dash-lg' : 'plus-lg');
            ?>
            <a class="btn btn-light btn-sm rounded-pill" href="<?= $this->e($toggleHref) ?>" aria-expanded="<?= $showForm ? 'true' : 'false' ?>" aria-controls="bookFormCollapse">
                <i class="bi bi-<?= $this->e($toggleIcon) ?>"></i>
                <?= $this->e($toggleLabel) ?>
            </a>
        </div>

        <div class="card-body p-3 p-lg-4">
            <!-- Stats Row -->
            <div class="row g-2 mb-4">
                <div class="col-sm-4">
                    <div class="admin-stat-card text-center">
                        <div class="admin-stat-icon">
                            <i class="bi bi-book"></i>
                        </div>
                        <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['books'] ?? 0)) ?></div>
                        <div class="small text-secondary">Tổng tác phẩm</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="admin-stat-card text-center">
                        <div class="admin-stat-icon">
                            <i class="bi bi-tags"></i>
                        </div>
                        <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['categories'] ?? 0)) ?></div>
                        <div class="small text-secondary">Thể loại</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="admin-stat-card text-center">
                        <div class="admin-stat-icon">
                            <i class="bi bi-bookshelf"></i>
                        </div>
                        <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['shelves'] ?? 0)) ?></div>
                        <div class="small text-secondary">Kệ sách</div>
                    </div>
                </div>
            </div>

            <!-- Filter/Search -->
            <form method="GET" action="/admin/books" class="mb-4 d-grid gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="q" value="<?= $this->e($q) ?>" placeholder="Tìm tên sách, tác giả...">
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <select class="form-select" name="category_id">
                        <option value="0">Tất cả thể loại</option>
                        <?php foreach (($categories ?? []) as $category): ?>
                            <?php $cid = (int) ($category['id'] ?? 0); ?>
                            <option value="<?= $this->e((string) $cid) ?>" <?= $selectedCategoryId === $cid ? 'selected' : '' ?>>
                                <?= $this->e((string) ($category['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select class="form-select" name="shelf_id">
                        <option value="0">Tất cả kệ</option>
                        <?php foreach ($filterShelves as $shelf): ?>
                            <?php $sid = (int) ($shelf['id'] ?? 0); ?>
                            <option value="<?= $this->e((string) $sid) ?>" <?= $selectedShelfId === $sid ? 'selected' : '' ?>>
                                <?= $this->e((string) ($shelf['code'] ?? '')) ?> - <?= $this->e((string) ($shelf['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-funnel"></i> Lọc</button>
                    <a class="btn btn-outline-secondary" href="/admin/books"><i class="bi bi-arrow-clockwise"></i> Đặt lại</a>
                </div>
            </form>

            <div id="bookFormCollapse" class="<?= $showForm ? 'show' : 'd-none' ?> mb-3">
                <div class="card border">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3"><?= $isEditing ? 'Cập nhật sách' : 'Thêm sách mới' ?></h6>
                        <form method="POST" action="<?= $isEditing ? ('/admin/books/' . $this->e((string) $editBookId) . '/update') : '/admin/books' ?>" class="row g-2 admin-book-form" data-mode="<?= $isEditing ? 'edit' : 'create' ?>">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">
                            <div class="col-12">
                                <div class="admin-book-form-title">Thông tin chính</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Thể loại</label>
                                <select class="form-select" name="category_id" id="bookCategorySelect" required>
                                    <option value="">Chọn thể loại</option>
                                    <?php foreach (($categories ?? []) as $category): ?>
                                        <?php $cid = (int) ($category['id'] ?? 0); ?>
                                        <option
                                            value="<?= $this->e((string) $cid) ?>"
                                            data-isbn-prefix="<?= $this->e((string) ($category['isbn_prefix'] ?? '')) ?>"
                                            data-next-isbn="<?= $this->e((string) ($category['next_isbn'] ?? '')) ?>"
                                            <?= ((int) ($editBook['category_id'] ?? 0) === $cid) ? 'selected' : '' ?>
                                        >
                                            <?= $this->e((string) ($category['name'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">ISBN</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="text" class="form-control" name="isbn" id="bookIsbnInput" value="<?= $this->e((string) ($editBook['isbn'] ?? '')) ?>" readonly>
                                </div>
                                <div class="form-text book-isbn-hint"><?= $isEditing ? 'ISBN được khóa, không chỉnh sửa khi cập nhật.' : 'ISBN tự động tăng theo thể loại khi thêm sách mới.' ?></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tên sách</label>
                                <input type="text" class="form-control" name="title" value="<?= $this->e((string) ($editBook['title'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tác giả</label>
                                <input type="text" class="form-control" name="author" value="<?= $this->e((string) ($editBook['author'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kệ sách (tự động)</label>
                                <input type="text" class="form-control" id="bookShelfPreview" value="" readonly>
                                <div class="form-text">Hệ thống tự gán theo thể loại + mã ISBN, dạng kệ 001 đến 009.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Nhà xuất bản</label>
                                <input type="text" class="form-control" name="publisher" value="<?= $this->e((string) ($editBook['publisher'] ?? 'Chưa cập nhật')) ?>" placeholder="Nhà xuất bản">
                            </div>
                            <div class="col-12 mt-2">
                                <div class="admin-book-form-title">Thông tin xuất bản và tồn kho</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Năm XB</label>
                                <input type="number" class="form-control" name="published_year" min="1000" max="9999" value="<?= $this->e((string) ($editBook['published_year'] ?? '')) ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">SL</label>
                                <input type="number" class="form-control" name="stock" min="0" value="<?= $this->e((string) ($editBook['stock'] ?? 0)) ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Số trang</label>
                                <input type="number" class="form-control" name="pages" min="1" value="<?= $this->e((string) ($editBook['pages'] ?? '')) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Nhà cung cấp</label>
                                <input type="text" class="form-control" name="supplier" value="<?= $this->e((string) ($editBook['supplier'] ?? 'Chưa cập nhật')) ?>" placeholder="Nhà cung cấp">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Khối lượng</label>
                                <input type="number" class="form-control" name="weight_gram" min="0" value="<?= $this->e((string) ($editBook['weight_gram'] ?? '')) ?>" placeholder="gram">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kích thước</label>
                                <input type="text" class="form-control" name="size" value="<?= $this->e((string) ($editBook['size'] ?? '')) ?>" placeholder="14 x 20.5 cm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Định dạng</label>
                                <input type="text" class="form-control" name="format" value="<?= $this->e((string) ($editBook['format'] ?? '')) ?>" placeholder="Bìa mềm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Ảnh bìa</label>
                                <input type="text" class="form-control" name="image_url" value="<?= $this->e((string) ($editBook['image_url'] ?? '')) ?>" placeholder="/img/books/van-hoc/01.jpg">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Mô tả</label>
                                <textarea class="form-control" name="description" rows="2"><?= $this->e((string) ($editBook['description'] ?? '')) ?></textarea>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button class="btn btn-dark" type="submit">
                                    <?= $isEditing ? 'Lưu thay đổi' : 'Thêm sách' ?>
                                </button>
                                <?php if ($isEditing): ?>
                                    <a class="btn btn-outline-secondary" href="<?= $this->e($baseBooksUrl) ?>">Hủy sửa</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="admin-books-table-wrapper">
                <table class="table align-middle admin-books-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Bìa</th>
                            <th>Tên sách / Tác giả</th>
                            <th>Thể loại</th>
                            <th>Kệ sách</th>
                            <th>Năm XB</th>
                            <th>SL</th>
                            <th class="text-center">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($books = ($books ?? []))): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox"></i> Không tìm thấy sách nào
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($books as $idx => $book): ?>
                                <tr>
                                    <td class="text-muted"><?= $this->e((string) ($idx + 1)) ?></td>
                                    <td>
                                        <img
                                            class="admin-book-cover"
                                            src="<?= $this->e(asset_url((string) ($book['image_url'] ?? '/img/books/van-hoc/01.jpg'))) ?>"
                                            alt="<?= $this->e((string) ($book['title'] ?? 'Sách')) ?>"
                                        >
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= $this->e((string) ($book['title'] ?? '')) ?></div>
                                        <div class="small text-secondary"><?= $this->e((string) ($book['author'] ?? '')) ?></div>
                                        <div class="small text-muted">ISBN: <?= $this->e((string) ($book['isbn'] ?? '')) ?></div>
                                    </td>
                                    <td><span class="badge rounded-pill bg-info text-dark"><?= $this->e((string) ($book['category_name'] ?? '')) ?></span></td>
                                    <td>
                                        <?php if (!empty($book['shelf_code'])): ?>
                                            <span class="badge bg-light text-dark border"><?= $this->e((string) ($book['shelf_code'] ?? '')) ?></span>
                                            <div class="small text-secondary"><?= $this->e((string) ($book['shelf_name'] ?? '')) ?></div>
                                        <?php else: ?>
                                            <span class="small text-muted">Chưa gán kệ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $this->e((string) ($book['published_year'] ?? '')) ?></td>
                                    <td>
                                        <span class="<?= ((int) ($book['stock'] ?? 0)) > 0 ? 'text-success fw-bold' : 'text-danger' ?>">
                                            <?= $this->e((string) ($book['stock'] ?? 0)) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a class="btn btn-outline-primary" href="/admin/books?edit=<?= $this->e((string) ($book['id'] ?? 0)) ?>" title="Sửa">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form method="POST" action="/admin/books/<?= $this->e((string) ($book['id'] ?? 0)) ?>/delete" style="display: inline;" onsubmit="return confirm('Xóa sách này?');">
                                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">
                                                <button class="btn btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.querySelector('.admin-book-form');
    var categorySelect = document.getElementById('bookCategorySelect');
    var isbnInput = document.getElementById('bookIsbnInput');
    var shelfPreview = document.getElementById('bookShelfPreview');

    if (!form || !categorySelect || !isbnInput) {
        return;
    }

    function syncIsbn() {
        if ((form.dataset.mode || 'create') !== 'create') {
            return;
        }

        var option = categorySelect.options[categorySelect.selectedIndex];
        if (!option || !option.dataset) {
            isbnInput.value = '';
            return;
        }

        isbnInput.value = option.dataset.nextIsbn || '';
    }

    function deriveShelfSlot(isbn) {
        var digits = String(isbn || '').replace(/\D/g, '');
        if (!digits) {
            return '';
        }

        var last = parseInt(digits.slice(-1), 10);
        if (!last || last < 0 || last > 9) {
            return '1';
        }

        if (last === 0) {
            return '9';
        }

        return String(last);
    }

    function syncShelfPreview() {
        if (!shelfPreview) {
            return;
        }

        var shelfSlot = deriveShelfSlot(isbnInput.value);
        if (!shelfSlot) {
            shelfPreview.value = 'Chưa xác định';
            return;
        }

        var paddedSlot = String(parseInt(shelfSlot, 10) || 1).padStart(3, '0');
        shelfPreview.value = paddedSlot;
    }

    syncIsbn();
    syncShelfPreview();
    categorySelect.addEventListener('change', syncIsbn);
    categorySelect.addEventListener('change', syncShelfPreview);
})();
</script>

<?php $this->stop(); ?>
