<?php $this->layout('admin-layout'); ?>
<?php $this->start('page'); ?>

<?php
    $users = $users ?? [];
    $q = (string) ($q ?? '');
?>

<div class="card border-0 shadow-sm overflow-hidden">
    <div class="admin-books-header p-3 p-lg-4 text-white d-flex justify-content-between align-items-center"
         style="background: linear-gradient(135deg, #8e44ad, #9b59b6);">
        <div>
            <h5 class="mb-0 fw-bold"><i class="bi bi-people me-2"></i>Quản lý người dùng</h5>
            <div class="small opacity-75 mt-1">Danh sách tài khoản đã đăng ký</div>
        </div>
        <span class="badge bg-light text-dark fs-6"><?= $this->e((string) count($users)) ?> người dùng</span>
    </div>

    <div class="card-body p-3 p-lg-4">

        <?php $flash = session_get_once('messages', []); ?>
        <?php if (!empty($flash['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= $this->e((string) $flash['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (!empty($flash['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= $this->e((string) $flash['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Search -->
        <form method="GET" action="/admin/users" class="mb-4">
            <div class="input-group" style="max-width: 420px;">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="q" value="<?= $this->e($q) ?>"
                       placeholder="Tìm theo email, tên...">
                <button class="btn btn-outline-secondary" type="submit">Tìm</button>
                <?php if ($q !== ''): ?>
                    <a class="btn btn-outline-secondary" href="/admin/users"><i class="bi bi-x"></i></a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table align-middle admin-books-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Tên</th>
                        <th>Email</th>
                        <th>Số điện thoại</th>
                        <th>Ngày tạo</th>
                        <th class="text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-inbox"></i> Không tìm thấy người dùng nào
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $adminEmail = $_ENV['ADMIN_EMAIL'] ?? 'admin@ct271.local'; ?>
                        <?php foreach ($users as $idx => $user): ?>
                            <?php $isAdmin = strcasecmp((string) ($user['email'] ?? ''), $adminEmail) === 0; ?>
                            <tr>
                                <td class="text-muted"><?= $this->e((string) ($idx + 1)) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                              style="width:34px;height:34px;background:<?= $isAdmin ? '#8e44ad' : '#3498db' ?>;color:#fff;font-weight:700;font-size:.9rem;">
                                            <?= $this->e(mb_strtoupper(mb_substr((string) ($user['name'] ?? 'U'), 0, 1))) ?>
                                        </span>
                                        <div>
                                            <div class="fw-semibold"><?= $this->e((string) ($user['name'] ?? '')) ?></div>
                                            <?php if ($isAdmin): ?>
                                                <span class="badge bg-warning text-dark" style="font-size:.7rem;">Admin</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $this->e((string) ($user['email'] ?? '')) ?></td>
                                <td><?= $this->e((string) ($user['phone'] ?? '—')) ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?= $this->e(substr((string) ($user['created_at'] ?? ''), 0, 10)) ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <?php if ($isAdmin): ?>
                                        <span class="badge bg-light text-muted border">Được bảo vệ</span>
                                    <?php else: ?>
                                        <form method="POST" action="/admin/users/<?= $this->e((string) ($user['id'] ?? 0)) ?>/delete"
                                              style="display:inline;"
                                              onsubmit="return confirm('Xóa người dùng <?= $this->e((string) ($user['name'] ?? '')) ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" title="Xóa">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php $this->stop(); ?>
