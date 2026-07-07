<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
    $authors = $authors ?? [];
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-person-plus me-2 text-primary"></i>
                    Thêm tác giả mới
                </h5>

                <form method="POST" action="/admin/authors">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Tên tác giả</label>
                        <input
                            type="text"
                            class="form-control"
                            name="name"
                            placeholder="Ví dụ: Nguyễn Nhật Ánh"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tiểu sử</label>
                        <textarea
                            class="form-control"
                            name="bio"
                            rows="3"
                            placeholder="Nhập tiểu sử của tác giả (tùy chọn)"
                        ></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-circle me-2"></i>
                        Thêm tác giả
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-list-ul me-2 text-primary"></i>
                    Danh sách tác giả
                </h5>

                <?php if (empty($authors)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Chưa có tác giả nào. Hãy thêm một tác giả mới.
                    </div>
                <?php else: ?>
                    <div class="admin-books-table-wrapper">
                        <div class="table-responsive">
                        <table class="table align-middle admin-books-table admin-authors-grid mb-0">
                            <thead>
                                <tr class="text-secondary">
                                    <th>ID</th>
                                    <th>Tên tác giả</th>
                                    <th>Ngày tạo</th>
                                    <th style="width: 80px;">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($authors as $author): ?>
                                    <tr>
                                        <td class="text-secondary small"><?= (int) $author['id'] ?></td>
                                        <td class="fw-semibold"><?= $this->e((string) ($author['name'] ?? '')) ?></td>
                                        <td class="text-secondary small"><?= $author['created_at'] ? (new DateTime($author['created_at']))->format('d/m/Y') : '-' ?></td>
                                        <td>
                                            <form method="POST" action="/admin/authors/<?= (int) $author['id'] ?>/delete" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa tác giả này?');">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $this->stop(); ?>
