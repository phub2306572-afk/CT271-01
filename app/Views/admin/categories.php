<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
    $categories = $categories ?? [];
    $editCategory = $editCategory ?? null;
    $isEditing = is_array($editCategory);
    $editId = $isEditing ? (int) ($editCategory['id'] ?? 0) : 0;
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-tags me-2 text-primary"></i>
                    <?= $isEditing ? 'Cập nhật thể loại' : 'Thêm thể loại mới' ?>
                </h5>

                <form method="POST" action="<?= $isEditing ? ('/admin/categories/' . $this->e((string) $editId) . '/update') : '/admin/categories' ?>">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Tên thể loại</label>
                        <input
                            type="text"
                            class="form-control"
                            name="name"
                            value="<?= $this->e((string) ($editCategory['name'] ?? '')) ?>"
                            placeholder="Ví dụ: Khoa học dữ liệu"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Slug</label>
                        <input
                            type="text"
                            class="form-control"
                            name="slug"
                            value="<?= $this->e((string) ($editCategory['slug'] ?? '')) ?>"
                            placeholder="De trống để tự sinh"
                        >
                        <div class="form-text">Slug dùng cho URL, hệ thống sẽ tự làm duy nhất nếu bị trùng.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tiền tố ISBN</label>
                        <input
                            type="text"
                            class="form-control"
                            name="isbn_prefix"
                            value="<?= $this->e((string) ($editCategory['isbn_prefix'] ?? '')) ?>"
                            placeholder="Ví dụ: 896"
                            inputmode="numeric"
                            required
                        >
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-check-circle me-1"></i>
                            <?= $isEditing ? 'Lưu thay đổi' : 'Thêm thể loại' ?>
                        </button>
                        <?php if ($isEditing): ?>
                            <a class="btn btn-outline-secondary" href="/admin/categories">Hủy sửa</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 fw-bold">
                    <i class="bi bi-list-ul me-2 text-primary"></i>
                    Danh sách thể loại
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle admin-books-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="70">ID</th>
                                <th>Thể loại</th>
                                <th width="130">Tiền tố ISBN</th>
                                <th width="90" class="text-center">Sách</th>
                                <th width="130" class="text-center">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox"></i> Không có thể loại nào
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $category): ?>
                                    <?php
                                        $cid = (int) ($category['id'] ?? 0);
                                        $booksCount = (int) ($category['books_count'] ?? 0);
                                    ?>
                                    <tr>
                                        <td class="text-muted"><?= $this->e((string) $cid) ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= $this->e((string) ($category['name'] ?? '')) ?></div>
                                        </td>
                                        <td><span class="badge bg-info text-dark"><?= $this->e((string) ($category['isbn_prefix'] ?? '')) ?></span></td>
                                        <td class="text-center">
                                            <span class="badge <?= $booksCount > 0 ? 'bg-primary-subtle text-primary-emphasis' : 'bg-light text-secondary' ?>">
                                                <?= $this->e((string) $booksCount) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a class="btn btn-outline-primary" href="/admin/categories?edit=<?= $this->e((string) $cid) ?>" title="Sửa">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <form method="POST" action="/admin/categories/<?= $this->e((string) $cid) ?>/delete" style="display:inline;" onsubmit="return confirm('Xóa thể loại này?');">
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
