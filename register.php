<?php
require_once __DIR__ . '/config.php';
if (current_user()) redirect('account.php');

$errors = [];
$name  = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if ($name    === '') $errors[] = 'Vui lòng nhập họ tên.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
    if (!preg_match('/^[0-9+().\-\s]{9,20}$/', $phone)) $errors[] = 'Số điện thoại không hợp lệ (9–20 số).';
    if (strlen($password) < 8)                           $errors[] = 'Mật khẩu tối thiểu 8 ký tự.';
    if ($password !== $confirm)                          $errors[] = 'Xác nhận mật khẩu không khớp.';

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, "customer")');
            $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', '🎉 Tạo tài khoản thành công! Mời bạn đăng nhập.');
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') $errors[] = 'Email này đã được đăng ký. Vui lòng dùng email khác.';
            else throw $e;
        }
    }
}

$pageTitle = 'Đăng ký tài khoản | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
    <div class="panel auth-card" style="max-width:500px">
        <span class="eyebrow">TẠO TÀI KHOẢN</span>
        <h1>Đăng ký</h1>
        <p style="color:var(--muted);margin-bottom:4px">Tham gia Thời Gian để mua sắm, theo dõi đơn hàng và hơn thế nữa.</p>

        <?php foreach ($errors as $err): ?>
            <div class="notice error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>Họ và tên
                <input name="name" required value="<?= e($name) ?>" placeholder="Nguyễn Văn A">
            </label>
            <label>Email
                <input type="email" name="email" required value="<?= e($email) ?>" placeholder="email@example.com">
            </label>
            <label>Số điện thoại
                <input name="phone" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="0901234567">
            </label>
            <label>Mật khẩu
                <input type="password" name="password" minlength="8" required placeholder="Tối thiểu 8 ký tự" autocomplete="new-password">
            </label>
            <label>Xác nhận mật khẩu
                <input type="password" name="confirm_password" minlength="8" required placeholder="Nhập lại mật khẩu" autocomplete="new-password">
            </label>
            <button class="button button-dark full" style="margin-top:20px">TẠO TÀI KHOẢN →</button>
        </form>

        <p class="muted" style="margin-top:16px;text-align:center">
            Đã có tài khoản? <a href="<?= e(url('login.php')) ?>">Đăng nhập ngay</a>
        </p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
