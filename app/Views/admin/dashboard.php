<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<div class="row g-3">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="admin-stat-card text-center h-100">
                    <div class="admin-stat-icon">
                        <i class="bi bi-person-lines-fill"></i>
                    </div>
                    <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['authors'] ?? 0)) ?></div>
                    <div class="small text-secondary">Tác giả</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
        <div class="admin-stat-card text-center h-100">
            <div class="admin-stat-icon">
                <i class="bi bi-people"></i>
            </div>
            <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['users'] ?? 0)) ?></div>
            <div class="small text-secondary">Người dùng</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
        <div class="admin-stat-card text-center h-100">
            <div class="admin-stat-icon">
                <i class="bi bi-book"></i>
            </div>
            <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['books'] ?? 0)) ?></div>
            <div class="small text-secondary">Sách</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
        <div class="admin-stat-card text-center h-100 border border-warning-subtle">
            <div class="admin-stat-icon text-warning">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="fs-4 fw-bold"><?= $this->e((string) ($stats['borrow_pending'] ?? 0)) ?></div>
            <div class="small text-secondary">Yêu cầu mượn chờ duyệt</div>
        </div>
    </div>
</div>

<div class="card border-0 mt-4">
    <div class="card-body">
        <h5 class="card-title mb-3">Thông tin đăng nhập</h5>
        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle me-2"></i>
            Đang đăng nhập admin: <strong><?= $this->e($adminEmail ?? 'Admin') ?></strong>
        </div>
    </div>
</div>

<?php $this->stop(); ?>
