<?php $this->layout('layout', ['title' => $title ?? 'Cập nhật tài khoản']); ?>
<?php $this->start('page'); ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h3 class="mb-3 fw-bold">Cập nhật tài khoản</h3>
                    <p class="text-secondary mb-4">Bạn có thể đổi tên, email, số điện thoại và mật khẩu tại đây.</p>

                    <?php if (!empty($errors['database'])): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= $this->e($errors['database']) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/profile">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Tên</label>
                            <input
                                type="text"
                                name="name"
                                value="<?= $this->e($old['name'] ?? '') ?>"
                                class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                            >
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= $this->e($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input
                                type="email"
                                name="email"
                                value="<?= $this->e($old['email'] ?? '') ?>"
                                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                            >
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= $this->e($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Số điện thoại</label>
                            <input
                                type="text"
                                name="phone"
                                value="<?= $this->e($old['phone'] ?? '') ?>"
                                class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                            >
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= $this->e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mật khẩu mới (để trống nếu không đổi)</label>
                            <input
                                type="password"
                                name="password"
                                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                            >
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?= $this->e($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Xác nhận mật khẩu mới</label>
                            <input
                                type="password"
                                name="password_confirmation"
                                class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>"
                            >
                            <?php if (isset($errors['password_confirmation'])): ?>
                                <div class="invalid-feedback"><?= $this->e($errors['password_confirmation']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark flex-fill">Lưu thay đổi</button>
                            <a href="/" class="btn btn-outline-secondary">Hủy</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->stop(); ?>
