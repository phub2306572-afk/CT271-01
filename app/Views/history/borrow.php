<?php $this->layout('layout'); ?>

<?php $this->start('page'); ?>

<?php
    $items = $items ?? [];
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

<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h3 class="mb-0 fw-bold">Lịch sử mượn</h3>
        <a class="btn btn-outline-secondary btn-sm" href="/profile">Thay đổi thông tin</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (empty($items)): ?>
                <div class="text-muted">Chưa có dữ liệu lịch sử mượn.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Sách</th>
                            <th>Thể loại</th>
                            <th>Ngày mượn</th>
                            <th>Hạn trả (7 ngày)</th>
                            <th>Trạng thái</th>
                            <th>Phản hồi từ admin</th>
                            <th>Thao tác trả</th>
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
                            ?>
                            <tr>
                                <td><?= $this->e($row['id'] ?? '') ?></td>
                                <td><?= $this->e($row['book_title'] ?? ($row['book'] ?? '')) ?></td>
                                <td><?= $this->e($row['category_name'] ?? '') ?></td>
                                <td><?= $this->e($formatDateTime((string) ($row['borrowed_at'] ?? ''))) ?></td>
                                <td>
                                    <?= $this->e($formatDateTime((string) ($row['due_at'] ?? ''))) ?>
                                    <?php
                                        $isOverdue = !empty($row['due_at']) && empty($row['returned_at']) && ((string) ($row['status'] ?? '') === 'approved')
                                            && (strtotime((string) $row['due_at']) < time());
                                    ?>
                                    <?php if ($isOverdue): ?>
                                        <div class="small text-danger fw-semibold">Quá hạn trả</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge text-bg-<?= $this->e($statusClass) ?>"><?= $this->e($statusLabel) ?></span>
                                </td>
                                <td>
                                    <?= $this->e((string) ($row['admin_note'] ?? '')) ?>
                                    <?php if (!empty($row['reviewed_at'])): ?>
                                        <div class="small text-muted">Duyệt lúc: <?= $this->e($formatDateTime((string) $row['reviewed_at'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (($row['status'] ?? '') === 'approved'): ?>
                                        <?php if (!empty($row['returned_at'])): ?>
                                            <span class="badge text-bg-success">Đã trả lúc <?= $this->e($formatDateTime((string) $row['returned_at'])) ?></span>
                                        <?php else: ?>
                                            <div class="small text-muted">Để trả sách, vui lòng mang sách đến gặp nhân viên thư viện.</div>
                                            <div class="small text-success fw-semibold mt-1">Nhân viên sẽ xác nhận việc trả sách sau khi nhận lại.</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">Chưa thể trả</span>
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
