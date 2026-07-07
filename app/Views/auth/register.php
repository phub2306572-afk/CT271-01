<?php $this->layout('layout', ['title' => 'Đăng ký tài khoản']); ?>

<?php $this->start('page'); ?>

<div class="register-page py-5">
    <div class="container">
        <div class="row align-items-stretch g-4 register-layout">
            <div class="col-12 col-lg-7">
                <div class="register-banner-card card shadow-sm border-0 h-100 overflow-hidden">
                    <img
                        src="/img/register-banner.png"
                        alt="Banner đăng ký thư viện"
                        class="register-banner-image"
                    >
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="register-form-card card shadow-sm border-0 h-100">
                    <div class="card-body p-4 p-lg-5 d-flex flex-column justify-content-center">
                        <h3 class="mb-2 text-center fw-bold">Đăng ký tài khoản</h3>
                        <p class="text-center text-secondary mb-4">Tạo tài khoản để mượn sách và theo dõi lịch sử đọc.</p>

                        <form method="POST" action="/register" class="d-grid gap-3">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">

                            <div>
                                <label class="form-label">Họ và tên</label>
                                <input
                                    type="text"
                                    class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                    name="name"
                                    value="<?= $this->e($old['name'] ?? '') ?>"
                                    placeholder="Họ và tên"
                                >
                                <?php if (isset($errors['name'])) : ?>
                                    <div class="invalid-feedback">
                                        <?= $this->e($errors['name']) ?>
                                    </div>
                                <?php endif ?>
                            </div>

                            <div>
                                <label class="form-label">Email</label>
                                <input
                                    type="email"
                                    class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                    name="email"
                                    value="<?= $this->e($old['email'] ?? '') ?>"
                                    placeholder="Email"
                                >
                                <?php if (isset($errors['email'])) : ?>
                                    <div class="invalid-feedback">
                                        <?= $this->e($errors['email']) ?>
                                    </div>
                                <?php endif ?>
                            </div>

                            <div>
                                <label class="form-label">Số điện thoại</label>
                                <input
                                    type="text"
                                    class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                                    name="phone"
                                    value="<?= $this->e($old['phone'] ?? '') ?>"
                                    placeholder="Ví dụ: 0912345678"
                                >
                                <?php if (isset($errors['phone'])) : ?>
                                    <div class="invalid-feedback">
                                        <?= $this->e($errors['phone']) ?>
                                    </div>
                                <?php endif ?>
                            </div>

                            <div>
                                <label class="form-label">Mật khẩu</label>
                                <input
                                    type="password"
                                    class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                    name="password"
                                    placeholder="Mật khẩu"
                                >
                                <?php if (isset($errors['password'])) : ?>
                                    <div class="invalid-feedback">
                                        <?= $this->e($errors['password']) ?>
                                    </div>
                                <?php endif ?>
                            </div>

                            <div>
                                <label class="form-label">Nhập lại mật khẩu</label>
                                <input
                                    type="password"
                                    class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>"
                                    name="password_confirmation"
                                    placeholder="Nhập lại mật khẩu"
                                >
                                <?php if (isset($errors['password_confirmation'])) : ?>
                                    <div class="invalid-feedback">
                                        <?= $this->e($errors['password_confirmation']) ?>
                                    </div>
                                <?php endif ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 fw-semibold register-submit-btn">Đăng ký</button>

                            <div class="text-center small">
                                Đã có tài khoản?
                                <a href="/login">Đăng nhập ngay</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->stop(); ?>