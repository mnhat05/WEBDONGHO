<?php
require_once __DIR__ . '/config.php';
if (current_user()) redirect('account.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $stmt  = db()->prepare('SELECT id, name, email, phone, password, role FROM users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password'])) {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        redirect(in_array($user['role'], ['admin', 'staff'], true) ? 'admin/index.php' : 'account.php');
    }
    $error = 'Email hoặc mật khẩu không chính xác, hoặc tài khoản đã bị khóa.';
}

$pageTitle = 'Đăng nhập | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
    <div class="panel auth-card">
        <span class="eyebrow">CHÀO MỪNG TRỞ LẠI</span>
        <h1>Đăng nhập</h1>
        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>Email
                <input type="email" name="email" required autocomplete="email"
                       value="<?= e($_POST['email'] ?? '') ?>" placeholder="email@example.com">
            </label>
            <label>Mật khẩu
                <input type="password" name="password" required autocomplete="current-password" placeholder="Mật khẩu của bạn">
            </label>
            <button class="button button-dark full" style="margin-top:20px">ĐĂNG NHẬP →</button>
        </form>

        <p class="muted" style="margin-top:16px">Chưa có tài khoản? <a href="<?= e(url('register.php')) ?>">Đăng ký ngay</a></p>

        <!-- Demo accounts hint -->
        <div style="margin-top:24px;padding:16px;background:var(--paper);border-radius:var(--radius);border:1px solid var(--line)">
            <p style="font-size:11px;font-weight:700;letter-spacing:1px;color:var(--muted);margin-bottom:10px;text-transform:uppercase">Tài khoản Demo</p>
            <div style="display:grid;gap:8px;font-size:12px">
                <div class="demo-row">
                    <span>👑 <strong>Admin</strong> — Toàn quyền quản trị</span>
                    <code style="color:var(--gold);font-size:13px">admin@thoigian.vn</code>
                </div>
                <div class="demo-row">
                    <span>🧑‍💼 <strong>Nhân viên</strong> — Quản lý đơn hàng</span>
                    <code style="color:var(--blue);font-size:13px">staff@thoigian.vn</code>
                </div>
                <div class="demo-row">
                    <span>🛍 <strong>Khách hàng</strong> — Mua sắm</span>
                    <code style="color:var(--green);font-size:13px">khach@example.com</code>
                </div>
                <p style="font-size:11px;color:var(--muted);margin:4px 0 0;text-align:center">Mật khẩu tất cả: <strong>password</strong></p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
