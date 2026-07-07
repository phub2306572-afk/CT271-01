<?php $this->layout('layout'); ?>
<?php $this->start('page'); ?>

<?php
    $book = $book ?? [];
    $categoryName = $categoryName ?? '';
    $backPath = $backPath ?? '/sach';
    $displayImage = $displayImage ?? ($book['image'] ?? '/img/books/01.svg');

    $title = (string) ($book['title'] ?? 'Chưa có tên sách');
    $author = (string) ($book['author'] ?? 'Khuyết danh');
    $publisher = (string) ($book['publisher'] ?? 'Chưa cập nhật');
    $supplier = (string) ($book['supplier'] ?? 'Chưa cập nhật');
    $publishedYear = $book['published_year'] ?? 'Chưa cập nhật';
    $weightGram = $book['weight_gram'] ?? 'Chưa cập nhật';
    $size = (string) ($book['size'] ?? 'Chưa cập nhật');
    $pages = $book['pages'] ?? 'Chưa cập nhật';
    $format = (string) ($book['format'] ?? 'Chưa cập nhật');
    $stockRemaining = $book['stock'] ?? 'Chưa cập nhật';
    $isbn = (string) ($book['isbn'] ?? 'Chưa cập nhật');
    $description = (string) ($book['description'] ?? 'Chưa có mô tả sản phẩm.');
    $borrowRequest = $borrowRequest ?? null;
    $borrowStatus = is_array($borrowRequest) ? (string) ($borrowRequest['status'] ?? '') : '';
    $canRegisterBorrow = !$borrowRequest || $borrowStatus === 'rejected';
?>

<div class="container-fluid py-4 px-3 px-lg-4 book-detail-page">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <h4 class="mb-0 fw-bold book-detail-page-title">Chi tiết sách</h4>
        <a class="btn btn-outline-info" href="<?= $this->e($backPath) ?>">
            <i class="bi bi-arrow-left"></i>
            Quay lại danh mục
        </a>
    </div>

    <div class="card shadow-sm border-0 book-detail-card">
        <div class="card-body">
            <div class="row g-4 align-items-start">
                <div class="col-12 col-lg-4">
                    <div class="ratio ratio-3x4 rounded-3 overflow-hidden book-detail-image-frame">
                        <img
                            src="<?= $this->e($displayImage) ?>"
                            alt="<?= $this->e($title) ?>"
                            class="w-100 h-100 book-detail-image"
                            loading="lazy"
                        >
                    </div>
                </div>

                <div class="col-12 col-lg-8">
                    <h5 class="fw-bold mb-3 book-detail-title"><?= $this->e($title) ?></h5>
                    <div class="table-responsive book-detail-table-wrap">
                        <table class="table table-sm align-middle mb-0 book-detail-table">
                            <tbody>
                                <tr>
                                    <th class="text-secondary fw-semibold book-detail-key">Mã sách</th>
                                    <td><?= $this->e((string) ($book['id'] ?? '')) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Thể loại</th>
                                    <td><?= $this->e($categoryName) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Nhà cung cấp</th>
                                    <td><?= $this->e($supplier) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Tác giả</th>
                                    <td><?= $this->e($author) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">NXB</th>
                                    <td><?= $this->e($publisher) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Năm XB</th>
                                    <td><?= $this->e((string) $publishedYear) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Trọng lượng (gr)</th>
                                    <td><?= $this->e((string) $weightGram) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Kích thước bao bì</th>
                                    <td><?= $this->e($size) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Số trang</th>
                                    <td><?= $this->e((string) $pages) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Hình thức</th>
                                    <td><?= $this->e($format) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">Số lượng còn lại</th>
                                    <td class="book-detail-stock"><?= $this->e((string) $stockRemaining) ?></td>
                                </tr>
                                <tr>
                                    <th class="text-secondary fw-semibold">ISBN</th>
                                    <td><?= $this->e($isbn) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <h5 class="fw-bold mb-3 book-detail-section-title">Mô tả sản phẩm</h5>
            <p class="fw-semibold mb-2 book-detail-subtitle"><?= $this->e($title) ?></p>
            <p class="mb-0 book-detail-description" style="white-space: pre-line;"><?= $this->e($description) ?></p>

            <hr class="my-4">

            <h5 class="fw-bold mb-3">Đăng ký mượn sách</h5>
            <?php if (!AUTHGUARD()->isUserLoggedIn()): ?>
                <div class="alert alert-info mb-0">
                    Vui lòng <a href="/login" class="alert-link">đăng nhập</a> để đăng ký mượn sách.
                </div>
            <?php else: ?>
                <?php if ($borrowStatus === 'pending'): ?>
                    <div class="alert alert-warning mb-3">
                        Bạn đã đăng ký mượn sách này và đang chờ admin duyệt.
                    </div>
                <?php elseif ($borrowStatus === 'approved'): ?>
                    <div class="alert alert-success mb-3">
                        Yêu cầu mượn của bạn đã được admin duyệt. Bạn có thể xem chi tiết tại lịch sử mượn.
                    </div>
                <?php elseif ($borrowStatus === 'rejected'): ?>
                    <div class="alert alert-danger mb-3">
                        Yêu cầu trước đó đã bị từ chối.
                        <?php if (!empty($borrowRequest['admin_note'])): ?>
                            Lý do: <?= $this->e((string) $borrowRequest['admin_note']) ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($canRegisterBorrow): ?>
                    <form method="POST" action="/the-loai/<?= $this->e(rawurlencode((string) ($book['category_slug'] ?? ''))) ?>/<?= $this->e((string) ($book['id'] ?? 0)) ?>/dang-ky-muon">
                        <input type="hidden" name="csrf_token" value="<?= $this->e((string) ($_SESSION['csrf'] ?? '')) ?>">
                        <div class="mb-3">
                            <label for="request_note" class="form-label">Ghi chú (không bắt buộc)</label>
                            <textarea id="request_note" name="request_note" class="form-control" rows="2" placeholder="Ví dụ: Muốn mượn để làm báo cáo môn học"></textarea>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-journal-plus me-1"></i>Đăng ký mượn
                            </button>
                            <a href="/lich-su-muon" class="btn btn-outline-secondary">Xem lịch sử mượn</a>
                        </div>
                    </form>
                <?php else: ?>
                    <a href="/lich-su-muon" class="btn btn-outline-secondary">Xem lịch sử mượn</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php $this->stop(); ?>
