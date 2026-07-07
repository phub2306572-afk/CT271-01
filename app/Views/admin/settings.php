<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<div class="card">
    <div class="card-body">
        <h5 class="mb-3">Cài đặt quy định mượn/trả</h5>
        <p class="text-muted">Thiết lập này được dùng khi admin duyệt yêu cầu mượn mới.</p>

        <form method="POST" action="/admin/settings" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= $this->e((string) ($_SESSION['csrf'] ?? '')) ?>">

            <div class="col-12 col-md-6">
                <label class="form-label">Thời gian mượn mặc định (ngày)</label>
                <input type="number" min="1" max="90" name="borrow_days" class="form-control" value="<?= $this->e((string) ($borrowDays ?? 7)) ?>">
                <div class="form-text">Ví dụ nhập 7 nghĩa là duyệt mượn hôm nay thì hạn trả sau 7 ngày.</div>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label">Phí phạt trễ hạn mỗi ngày (VNĐ)</label>
                <input type="number" min="0" step="1000" name="late_fee_per_day" class="form-control" value="<?= $this->e((string) ($lateFeePerDay ?? 0)) ?>">
                <div class="form-text">Hiện tại dùng cho báo cáo/hiển thị, có thể nối thêm tính tiền tự động ở bước tiếp theo.</div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Lưu cài đặt
                </button>
            </div>
        </form>
    </div>
</div>

<?php $this->stop(); ?>
