<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
    $shelves = $shelves ?? [];
    $categories = $categories ?? [];
    $editShelf = $editShelf ?? null;
    $filters = $filters ?? ['category_id' => 0];
    $selectedCategoryId = (int) ($filters['category_id'] ?? 0);
    $isEditing = is_array($editShelf);
    $editId = $isEditing ? (int) ($editShelf['id'] ?? 0) : 0;
?>

<div class="shelves-page row g-3">
    <div class="col-xl-3 col-lg-4">
        <div class="card border-0 shadow-sm h-100 shelves-form-card">
            <div class="card-body">
                <div class="shelves-form-head mb-3">
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-bookshelf me-2 text-primary"></i>
                        <?= $isEditing ? 'Cập nhật kệ sách' : 'Thêm kệ sách theo thể loại' ?>
                    </h5>
                    <div class="small text-muted">Quản lý nhanh thông tin vị trí kệ theo từng thể loại.</div>
                </div>

                <form class="shelves-form" method="POST" action="<?= $isEditing ? ('/admin/shelves/' . $this->e((string) $editId) . '/update') : '/admin/shelves' ?>">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Thể loại</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Chọn thể loại</option>
                            <?php foreach ($categories as $category): ?>
                                <?php $cid = (int) ($category['id'] ?? 0); ?>
                                <option value="<?= $this->e((string) $cid) ?>" <?= ((int) ($editShelf['category_id'] ?? 0) === $cid) ? 'selected' : '' ?>>
                                    <?= $this->e((string) ($category['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2">
                        <div class="col-12 col-md-5 col-lg-12 col-xl-5">
                            <label class="form-label">Mã kệ</label>
                            <input
                                type="text"
                                class="form-control"
                                name="code"
                                value="<?= $this->e((string) ($editShelf['code'] ?? '')) ?>"
                                placeholder="Ví dụ: 001"
                                required
                            >
                        </div>
                        <div class="col-12 col-md-7 col-lg-12 col-xl-7">
                            <label class="form-label">Khu vực</label>
                            <input
                                type="text"
                                class="form-control"
                                name="area"
                                value="<?= $this->e((string) ($editShelf['area'] ?? '')) ?>"
                                placeholder="Ví dụ: Khu A, Tầng 1"
                            >
                        </div>
                        <div class="col-12">
                            <div class="form-text">Mã kệ dùng 3 chữ số (ví dụ 001..999) và là duy nhất trong từng thể loại.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Tên kệ</label>
                            <input
                                type="text"
                                class="form-control"
                                name="name"
                                value="<?= $this->e((string) ($editShelf['name'] ?? '')) ?>"
                                placeholder="Ví dụ: A1 - Văn học"
                                required
                            >
                        </div>
                        <div class="col-12">
                            <div class="form-text">Để trống khu vực hệ thống sẽ tự gán theo nhóm thể loại.</div>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label">Ghi chú</label>
                        <textarea class="form-control" name="note" rows="3" placeholder="Thông tin vị trí kệ (tuỳ chọn)"><?= $this->e((string) ($editShelf['note'] ?? '')) ?></textarea>
                    </div>

                    <div class="d-flex gap-2 shelves-form-actions">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-check-circle me-1"></i>
                            <?= $isEditing ? 'Lưu thay đổi' : 'Thêm kệ' ?>
                        </button>
                        <?php if ($isEditing): ?>
                            <a class="btn btn-outline-secondary" href="/admin/shelves">Hủy sửa</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-9 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-bottom">
                <div class="d-flex flex-column flex-md-row gap-2 justify-content-between align-items-md-center">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-list-ul me-2 text-primary"></i>
                        Danh sách kệ theo thể loại
                    </h5>
                    <form method="GET" action="/admin/shelves" class="d-flex gap-2 flex-wrap">
                        <select class="form-select form-select-sm" name="category_id" style="min-width: 220px;">
                            <option value="0">Tất cả thể loại</option>
                            <?php foreach ($categories as $category): ?>
                                <?php $cid = (int) ($category['id'] ?? 0); ?>
                                <option value="<?= $this->e((string) $cid) ?>" <?= $selectedCategoryId === $cid ? 'selected' : '' ?>>
                                    <?= $this->e((string) ($category['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                            <i class="bi bi-funnel"></i> Lọc
                        </button>
                        <a class="btn btn-sm btn-outline-secondary" href="/admin/shelves">
                            <i class="bi bi-arrow-clockwise"></i> Đặt lại
                        </a>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive shelves-table-wrap">
                    <table class="table align-middle admin-books-table shelves-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="80" class="col-id">STT</th>
                                <th width="160" class="col-category">Thể loại</th>
                                <th width="120" class="col-code">Mã kệ</th>
                                <th width="160" class="col-area">Khu vực</th>
                                <th class="col-name">Tên kệ</th>
                                <th width="120" class="text-center col-actions">Quản lý</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($shelves)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox"></i> Chưa có kệ sách nào
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($shelves as $index => $shelf): ?>
                                    <?php
                                        $sid = (int) ($shelf['id'] ?? 0);
                                        $booksCount = (int) ($shelf['books_count'] ?? 0);
                                    ?>
                                    <tr>
                                        <td class="text-muted col-id"><?= $this->e((string) ($index + 1)) ?></td>
                                        <td class="col-category"><span class="badge rounded-pill bg-info text-dark"><?= $this->e((string) ($shelf['category_name'] ?? '')) ?></span></td>
                                        <td class="col-code"><span class="badge bg-light text-dark border"><?= $this->e((string) ($shelf['code'] ?? '')) ?></span></td>
                                        <td class="col-area"><span class="badge bg-secondary-subtle text-secondary-emphasis border"><?= $this->e((string) ($shelf['area'] ?? 'Khu chung')) ?></span></td>
                                        <td>
                                            <div class="fw-semibold shelf-name"><?= $this->e((string) ($shelf['name'] ?? '')) ?></div>
                                            <?php if (!empty($shelf['note'])): ?>
                                                <div class="small text-muted shelf-note"><?= $this->e((string) ($shelf['note'] ?? '')) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center col-actions">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a class="btn btn-outline-primary" href="/admin/shelves?edit=<?= $this->e((string) $sid) ?>" title="Sửa">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <form method="POST" action="/admin/shelves/<?= $this->e((string) $sid) ?>/delete" style="display:inline;" onsubmit="return confirm('Xóa kệ sách này?');">
                                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">
                                                    <button class="btn btn-outline-danger" title="Xóa" <?= $booksCount > 0 ? 'disabled' : '' ?>>
                                                        <i class="bi bi-trash"></i>
                                                    </button>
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
</div>

<?php $this->stop(); ?>
