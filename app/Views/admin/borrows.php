<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
    $items = $items ?? [];
    $filters = $filters ?? ['status' => '', 'q' => ''];
    $stats = $stats ?? ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    $activeStatus = (string) ($filters['status'] ?? '');
    $q = (string) ($filters['q'] ?? '');
    $formatDateTime = static function (?string $value): string {
        if ($value === null || trim($value) === '') {
            return '-';
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return $value;
        }

        return date('d/m/Y H:i', $timestamp);
    };
?>

<div class="admin-borrows-page">
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="card border-warning-subtle h-100 admin-borrow-stat">
            <div class="card-body">
                <div class="text-muted small">Chờ duyệt</div>
                <div class="fs-4 fw-bold text-warning"><?= $this->e((string) ($stats['pending'] ?? 0)) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-success-subtle h-100 admin-borrow-stat">
            <div class="card-body">
                <div class="text-muted small">Đã duyệt</div>
                <div class="fs-4 fw-bold text-success"><?= $this->e((string) ($stats['approved'] ?? 0)) ?></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-danger-subtle h-100 admin-borrow-stat">
            <div class="card-body">
                <div class="text-muted small">Từ chối</div>
                <div class="fs-4 fw-bold text-danger"><?= $this->e((string) ($stats['rejected'] ?? 0)) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3 admin-borrows-filter">
    <div class="card-body">
        <form class="row g-2 align-items-end" method="GET" action="/admin/borrows">
            <div class="col-12 col-md-4">
                <label class="form-label">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="" <?= $activeStatus === '' ? 'selected' : '' ?>>Tất cả</option>
                    <option value="pending" <?= $activeStatus === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                    <option value="approved" <?= $activeStatus === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
                    <option value="rejected" <?= $activeStatus === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
                </select>
            </div>
            <div class="col-12 col-md-5">
                <label class="form-label">Tìm kiếm</label>
                <input type="text" class="form-control" name="q" value="<?= $this->e($q) ?>" placeholder="Tên sách, tên người dùng, email">
            </div>
            <div class="col-12 col-md-3 d-grid">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-funnel me-1"></i>Lọc dữ liệu
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm admin-borrows-table-card border-0">
    <div class="card-body">
        <?php if (empty($items)): ?>
            <div class="text-muted">Chưa có yêu cầu mượn phù hợp bộ lọc.</div>
        <?php else: ?>
            <div class="table-responsive admin-borrows-table-wrap">
                <table class="table table-sm align-middle admin-borrows-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Người mượn</th>
                        <th>Sách</th>
                        <th>Thể loại</th>
                        <th>Thời gian</th>
                        <th>Tình trạng</th>
                        <th>Ghi chú</th>
                        <th class="text-end">Xử lý</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $row): ?>
                        <?php
                            $status = (string) ($row['status'] ?? 'pending');
                            $statusLabel = 'Chờ duyệt';
                            $statusClass = 'warning';
                            if ($status === 'approved') {
                                $statusLabel = 'Đã duyệt';
                                $statusClass = 'success';
                            } elseif ($status === 'rejected') {
                                $statusLabel = 'Từ chối';
                                $statusClass = 'danger';
                            }
                            $rowClass = 'is-' . $status;
                            $dueAt = isset($row['due_at']) ? (string) $row['due_at'] : '';
                            $returnedAt = isset($row['returned_at']) ? (string) $row['returned_at'] : '';
                            $returnRequestedAt = isset($row['return_requested_at']) ? (string) $row['return_requested_at'] : '';
                            $isOverdue = $dueAt !== '' && $returnedAt === '' && $status === 'approved' && strtotime($dueAt) < time();
                        ?>
                        <tr class="<?= $this->e($rowClass) ?>">
                            <td><?= $this->e((string) ($row['id'] ?? '')) ?></td>
                            <td>
                                <div class="fw-semibold"><?= $this->e((string) ($row['user_name'] ?? '')) ?></div>
                                <div class="small text-muted"><?= $this->e((string) ($row['user_email'] ?? '')) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= $this->e((string) ($row['book_title'] ?? '')) ?></div>
                            </td>
                            <td>
                                <span class="badge rounded-pill bg-info text-dark"><?= $this->e((string) ($row['category_name'] ?? '')) ?></span>
                            </td>
                            <td class="admin-borrow-time">
                                <div class="small"><span class="text-muted">ĐK:</span> <?= $this->e($formatDateTime((string) ($row['requested_at'] ?? ''))) ?></div>
                                <div class="small"><span class="text-muted">Hẹn trả:</span> <?= $this->e($formatDateTime($dueAt)) ?></div>
                                <?php if ($returnedAt !== ''): ?>
                                    <div class="small"><span class="text-muted">Đã trả:</span> <?= $this->e($formatDateTime($returnedAt)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><span class="badge text-bg-<?= $this->e($statusClass) ?>"><?= $this->e($statusLabel) ?></span></div>
                                <?php if ($status === 'approved' && $returnedAt !== ''): ?>
                                    <div class="mt-1"><span class="badge text-bg-success-subtle text-success-emphasis">Đã trả</span></div>
                                <?php elseif ($status === 'approved' && $returnRequestedAt !== ''): ?>
                                    <div class="mt-1"><span class="badge text-bg-warning-subtle text-warning-emphasis">Chờ xác nhận trả</span></div>
                                <?php elseif ($status === 'approved'): ?>
                                    <div class="mt-1"><span class="badge text-bg-secondary">Đang mượn</span></div>
                                <?php endif; ?>
                                <?php if ($isOverdue): ?>
                                    <div class="mt-1"><span class="badge text-bg-danger">Quá hạn</span></div>
                                <?php endif; ?>
                            </td>
                            <td class="admin-borrow-notes">
                                <?php if (!empty($row['request_note'])): ?>
                                    <div class="small mb-1"><strong>User:</strong> <?= $this->e((string) $row['request_note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($row['admin_note'])): ?>
                                    <div class="small mb-1"><strong>Admin:</strong> <?= $this->e((string) $row['admin_note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($row['return_note'])): ?>
                                    <div class="small mb-1"><strong>User trả:</strong> <?= $this->e((string) $row['return_note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($row['return_admin_note'])): ?>
                                    <div class="small"><strong>Admin trả:</strong> <?= $this->e((string) $row['return_admin_note']) ?></div>
                                <?php endif; ?>
                                <?php if (empty($row['request_note']) && empty($row['admin_note']) && empty($row['return_note']) && empty($row['return_admin_note'])): ?>
                                    <span class="small text-muted">Không có ghi chú</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($status === 'pending'): ?>
                                    <div class="admin-borrow-actions">
                                    <form method="POST" action="/admin/borrows/<?= $this->e((string) ($row['id'] ?? 0)) ?>/approve" class="mb-2">
                                        <input type="hidden" name="csrf_token" value="<?= $this->e((string) ($_SESSION['csrf'] ?? '')) ?>">
                                        <input type="text" class="form-control form-control-sm mb-1" name="admin_note" placeholder="Ghi chú duyệt (tuỳ chọn)">
                                        <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-check2-circle me-1"></i>Duyệt</button>
                                    </form>
                                    <form method="POST" action="/admin/borrows/<?= $this->e((string) ($row['id'] ?? 0)) ?>/reject">
                                        <input type="hidden" name="csrf_token" value="<?= $this->e((string) ($_SESSION['csrf'] ?? '')) ?>">
                                        <input type="text" class="form-control form-control-sm mb-1" name="admin_note" placeholder="Lý do từ chối">
                                        <button class="btn btn-outline-danger btn-sm w-100" type="submit"><i class="bi bi-x-circle me-1"></i>Từ chối</button>
                                    </form>
                                    </div>
                                <?php elseif ($status === 'approved' && empty($row['returned_at'])): ?>
                                    <div class="admin-borrow-actions">
                                    <form method="POST" action="/admin/borrows/<?= $this->e((string) ($row['id'] ?? 0)) ?>/return-approve" class="mb-2">
                                        <input type="hidden" name="csrf_token" value="<?= $this->e((string) ($_SESSION['csrf'] ?? '')) ?>">
                                        <input type="text" class="form-control form-control-sm mb-1" name="return_admin_note" placeholder="Ghi chú xác nhận trả (tuỳ chọn)">
                                        <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-box-arrow-in-down-left me-1"></i>Xác nhận trả</button>
                                    </form>
                                    <form method="POST" action="/admin/borrows/<?= $this->e((string) ($row['id'] ?? 0)) ?>/return-reject">
                                        <input type="hidden" name="csrf_token" value="<?= $this->e((string) ($_SESSION['csrf'] ?? '')) ?>">
                                        <input type="text" class="form-control form-control-sm mb-1" name="return_admin_note" placeholder="Lý do từ chối trả">
                                        <button class="btn btn-outline-danger btn-sm w-100" type="submit"><i class="bi bi-exclamation-octagon me-1"></i>Từ chối trả</button>
                                    </form>
                                    </div>
                                <?php else: ?>
                                    <div class="small text-muted">Đã xử lý</div>
                                    <div class="small fw-semibold"><?= $this->e($formatDateTime((string) ($row['reviewed_at'] ?? ''))) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>

<?php $this->stop(); ?>
