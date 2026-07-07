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
        <h3 class="mb-0 fw-bold">Lịch sử trả</h3>
        <a class="btn btn-outline-secondary btn-sm" href="/profile">Thay đổi thông tin</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (empty($items)): ?>
                <div class="text-muted">Chưa có dữ liệu lịch sử trả.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Sách</th>
                            <th>Thể loại</th>
                            <th>Ngày duyệt mượn</th>
                            <th>Hạn phải trả</th>
                            <th>Ngày giờ yêu cầu trả</th>
                            <th>Ngày giờ xác nhận trả</th>
                            <th>Trạng thái trả</th>
                            <th>Ghi chú trả</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $row): ?>
                            <?php
                                $isReturned = !empty($row['returned_at']);
                                $isRequested = !empty($row['return_requested_at']);
                                $isOverdue = !empty($row['due_at']) && !$isReturned && strtotime((string) $row['due_at']) < time();
                            ?>
                            <tr>
                                <td><?= $this->e($row['id'] ?? '') ?></td>
                                <td><?= $this->e($row['book_title'] ?? ($row['book'] ?? '')) ?></td>
                                <td><?= $this->e($row['category_name'] ?? '') ?></td>
                                <td><?= $this->e($formatDateTime((string) ($row['approved_at'] ?? ''))) ?></td>
                                <td>
                                    <?= $this->e($formatDateTime((string) ($row['due_at'] ?? ''))) ?>
                                    <?php if ($isOverdue): ?>
                                        <div class="small text-danger fw-semibold">Quá hạn</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= $this->e($formatDateTime((string) ($row['return_requested_at'] ?? ''))) ?></td>
                                <td><?= $this->e($formatDateTime((string) ($row['returned_at'] ?? ''))) ?></td>
                                <td>
                                    <?php if ($isReturned): ?>
                                        <span class="badge text-bg-success">Đã trả</span>
                                    <?php elseif ($isRequested): ?>
                                        <span class="badge text-bg-warning">Đang chờ nhân viên xác nhận</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">Chưa được nhân viên xác nhận trả</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($row['return_note'])): ?>
                                        <div><strong>User:</strong> <?= $this->e((string) $row['return_note']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['return_admin_note'])): ?>
                                        <div><strong>Admin:</strong> <?= $this->e((string) $row['return_admin_note']) ?></div>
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
