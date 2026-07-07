<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
$metrics = $metrics ?? [];
$topBooks = $topBooks ?? [];
$neverBorrowed = $neverBorrowed ?? [];
$topReaders = $topReaders ?? [];
$overdueRows = $overdueRows ?? [];
$borrowByDay = $borrowByDay ?? [];
?>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="admin-stat-card h-100">
            <div class="small text-muted">Lượt mượn hôm nay</div>
            <div class="fs-3 fw-bold"><?= $this->e((string) ($metrics['borrow_today'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="admin-stat-card h-100">
            <div class="small text-muted">Lượt mượn tuần này</div>
            <div class="fs-3 fw-bold"><?= $this->e((string) ($metrics['borrow_week'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="admin-stat-card h-100">
            <div class="small text-muted">Lượt mượn tháng này</div>
            <div class="fs-3 fw-bold"><?= $this->e((string) ($metrics['borrow_month'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="admin-stat-card h-100 border border-danger-subtle">
            <div class="small text-muted">Đơn quá hạn</div>
            <div class="fs-3 fw-bold text-danger"><?= $this->e((string) ($metrics['overdue_count'] ?? 0)) ?></div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h5 class="mb-3">Xu hướng mượn 14 ngày gần nhất</h5>
        <?php if (empty($borrowByDay)): ?>
            <div class="text-muted">Chưa có dữ liệu.</div>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-2 align-items-end" style="min-height: 120px;">
                <?php
                    $maxCount = 1;
                    foreach ($borrowByDay as $row) {
                        $maxCount = max($maxCount, (int) ($row['borrow_count'] ?? 0));
                    }
                ?>
                <?php foreach ($borrowByDay as $row): ?>
                    <?php
                        $count = (int) ($row['borrow_count'] ?? 0);
                        $height = max(12, (int) (($count / $maxCount) * 100));
                    ?>
                    <div class="text-center" style="width: 48px;">
                        <div class="rounded-2 bg-info-subtle border" style="height: <?= $this->e((string) $height) ?>px;"></div>
                        <div class="small text-muted mt-1"><?= $this->e((string) ($row['day_label'] ?? '')) ?></div>
                        <div class="small fw-semibold"><?= $this->e((string) $count) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3">Tài liệu mượn nhiều nhất</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Sách</th><th>Thể loại</th><th>Lượt mượn</th></tr></thead>
                        <tbody>
                        <?php if (empty($topBooks)): ?>
                            <tr><td colspan="3" class="text-muted">Chưa có dữ liệu.</td></tr>
                        <?php else: ?>
                            <?php foreach ($topBooks as $row): ?>
                                <tr>
                                    <td><?= $this->e((string) ($row['title'] ?? '')) ?></td>
                                    <td><?= $this->e((string) ($row['category_name'] ?? '')) ?></td>
                                    <td class="fw-semibold"><?= $this->e((string) ($row['borrow_count'] ?? 0)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3">Tài liệu chưa từng được mượn</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Sách</th><th>Tác giả</th><th>Thể loại</th></tr></thead>
                        <tbody>
                        <?php if (empty($neverBorrowed)): ?>
                            <tr><td colspan="3" class="text-muted">Không còn sách chưa mượn.</td></tr>
                        <?php else: ?>
                            <?php foreach ($neverBorrowed as $row): ?>
                                <tr>
                                    <td><?= $this->e((string) ($row['title'] ?? '')) ?></td>
                                    <td><?= $this->e((string) ($row['author'] ?? '')) ?></td>
                                    <td><?= $this->e((string) ($row['category_name'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3">Độc giả tích cực nhất</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Độc giả</th><th>Email</th><th>Lượt mượn</th></tr></thead>
                        <tbody>
                        <?php if (empty($topReaders)): ?>
                            <tr><td colspan="3" class="text-muted">Chưa có dữ liệu.</td></tr>
                        <?php else: ?>
                            <?php foreach ($topReaders as $row): ?>
                                <tr>
                                    <td><?= $this->e((string) ($row['name'] ?? '')) ?></td>
                                    <td><?= $this->e((string) ($row['email'] ?? '')) ?></td>
                                    <td class="fw-semibold"><?= $this->e((string) ($row['borrow_count'] ?? 0)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3">Danh sách quá hạn</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Độc giả</th><th>Sách</th><th>Hạn trả</th></tr></thead>
                        <tbody>
                        <?php if (empty($overdueRows)): ?>
                            <tr><td colspan="3" class="text-muted">Không có bản ghi quá hạn.</td></tr>
                        <?php else: ?>
                            <?php foreach ($overdueRows as $row): ?>
                                <tr>
                                    <td><?= $this->e((string) ($row['user_name'] ?? '')) ?></td>
                                    <td><?= $this->e((string) ($row['book_title'] ?? '')) ?></td>
                                    <td class="text-danger fw-semibold"><?= $this->e((string) ($row['due_at'] ?? '')) ?></td>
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
