
<?php $this->layout('layout'); ?>
<?php $this->start('page'); ?>

<div class="container py-5">
    <div class="row align-items-stretch g-4">
        <!-- LEFT: FORM (4 cols) -->
        <div class="col-12 col-md-4 col-lg-5">
            <div class="card shadow-sm h-100" style="min-height: 420px;">
                <div class="card-body p-4">
                    <h3 class="mb-4 text-center fw-bold">Đăng nhập</h3>

                    <form method="POST" action="/login" class="d-grid gap-3">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">

                        <div>
                            <label for="email" class="form-label">Email</label>
                            <input
                                id="email"
                                type="email"
                                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                name="email"
                                value="<?= isset($old['email']) ? $this->e($old['email']) : '' ?>"
                                placeholder="Email"
                                required
                                autofocus
                            >
                            <?php if (isset($errors['email'])) : ?>
                                <div class="invalid-feedback">
                                    <?= $this->e($errors['email']) ?>
                                </div>
                            <?php endif ?>
                        </div>

                        <div>
                            <label for="password" class="form-label">Mật khẩu</label>
                            <input
                                id="password"
                                type="password"
                                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                name="password"
                                placeholder="Mật khẩu"
                                required
                            >
                            <?php if (isset($errors['password'])) : ?>
                                <div class="invalid-feedback">
                                    <?= $this->e($errors['password']) ?>
                                </div>
                            <?php endif ?>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Đăng nhập</button>

                        <div class="text-center small">
                            Chưa có tài khoản?
                            <a href="/register">Đăng ký ngay</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT: IMAGE (6 cols) -->
        <div class="col-12 col-md-6 ms-md-auto">
            <div class="card shadow-sm h-100 overflow-hidden" style="min-height: 420px;">
                <img
                    src="/img/auth-side.svg"
                    alt="Hình minh hoạ"
                    class="w-100 h-100 object-fit-cover"
                >
            </div>
        </div>
    </div>
</div>

<?php $this->stop(); ?>