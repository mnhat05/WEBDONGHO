<?php
require_once dirname(__DIR__) . '/config.php';
require_role(['admin']);

$errors = [];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'create');

    // ── Create staff account ───────────────────────────────────
    if ($action === 'create') {
        $name     = trim((string)($_POST['name'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role     = (string)($_POST['role'] ?? 'staff');
        if (!in_array($role, ['admin', 'staff'], true)) $role = 'staff';

        if ($name === '')                              $errors[] = 'Vui lòng nhập họ tên.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
        if (strlen($password) < 8)                     $errors[] = 'Mật khẩu tối thiểu 8 ký tự.';

        if (!$errors) {
            try {
                $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                flash('success', 'Đã tạo tài khoản ' . ($role === 'admin' ? 'quản trị viên' : 'nhân viên') . '.');
                redirect('admin/users.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $errors[] = 'Email này đã được sử dụng.';
                else throw $e;
            }
        }
    }

    // ── Toggle active/locked ───────────────────────────────────
    if ($action === 'toggle_active') {
        $uid = filter_input(INPUT_POST, 'uid', FILTER_VALIDATE_INT);
        $me  = current_user();
        if ($uid && (int)$uid !== (int)$me['id']) {
            $stmt = db()->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?');
            $stmt->execute([$uid]);
            flash('success', 'Đã cập nhật trạng thái tài khoản.');
        } else {
            flash('error', 'Không thể khóa tài khoản của chính mình.');
        }
        redirect('admin/users.php');
    }

    // ── Change role ────────────────────────────────────────────
    if ($action === 'change_role') {
        $uid     = filter_input(INPUT_POST, 'uid', FILTER_VALIDATE_INT);
        $newRole = (string)($_POST['new_role'] ?? '');
        $me      = current_user();
        if (!in_array($newRole, ['admin', 'staff', 'customer'], true)) {
            flash('error', 'Vai trò không hợp lệ.');
            redirect('admin/users.php');
        }
        if ($uid && (int)$uid !== (int)$me['id']) {
            $stmt = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
            $stmt->execute([$newRole, $uid]);
            flash('success', 'Đã cập nhật vai trò.');
        } else {
            flash('error', 'Không thể thay đổi vai trò của chính mình.');
        }
        redirect('admin/users.php');
    }
}

$users = db()->query(
    "SELECT id, name, email, phone, role, is_active, created_at
     FROM users
     ORDER BY FIELD(role,'admin','staff','customer'), is_active DESC, name"
)->fetchAll();

$roleCounts = [
    'admin'    => 0,
    'staff'    => 0,
    'customer' => 0,
];
foreach ($users as $u) {
    if (isset($roleCounts[$u['role']])) $roleCounts[$u['role']]++;
}

$roleLabels = ['admin' => 'Quản trị viên', 'staff' => 'Nhân viên', 'customer' => 'Khách hàng'];
$me = current_user();

$pageTitle = 'Quản lý tài khoản | Thời Gian';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-heading">
    <div>
        <span class="eyebrow">QUẢN TRỊ</span>
        <h1>Tài khoản &amp; Phân quyền</h1>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);max-width:600px;margin-bottom:32px">
    <div class="stat-card">
        <small>Quản trị viên</small>
        <strong><?= $roleCounts['admin'] ?></strong>
    </div>
    <div class="stat-card">
        <small>Nhân viên</small>
        <strong><?= $roleCounts['staff'] ?></strong>
    </div>
    <div class="stat-card">
        <small>Khách hàng</small>
        <strong><?= $roleCounts['customer'] ?></strong>
    </div>
</div>

<!-- ── Phân quyền ─────────────────────────────────────────── -->
<section class="panel" style="max-width:860px;margin-bottom:32px">
    <h2>Phân quyền hệ thống</h2>
    <div class="table-wrap" style="margin:0;border-radius:6px">
        <table style="min-width:0">
            <thead>
                <tr>
                    <th>Quyền hạn</th>
                    <th style="text-align:center">👑 Admin</th>
                    <th style="text-align:center">🧑‍💼 Nhân viên</th>
                    <th style="text-align:center">🛍 Khách hàng</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $perms = [
                    ['Xem Dashboard & thống kê', true, true, false],
                    ['Quản lý đơn hàng (xem + cập nhật trạng thái)', true, true, false],
                    ['Quản lý sản phẩm (thêm, sửa, ẩn/hiện)', true, false, false],
                    ['Quản lý tài khoản & phân quyền', true, false, false],
                    ['Mua sắm, giỏ hàng, đặt hàng', true, true, true],
                    ['Xem lịch sử đơn hàng cá nhân', true, true, true],
                    ['Hủy đơn hàng đang chờ', true, false, true],
                ];
                foreach ($perms as [$label, $a, $s, $c]):
                ?>
                <tr>
                    <td style="font-size:13px"><?= $label ?></td>
                    <td style="text-align:center;font-size:16px"><?= $a ? '✅' : '—' ?></td>
                    <td style="text-align:center;font-size:16px"><?= $s ? '✅' : '—' ?></td>
                    <td style="text-align:center;font-size:16px"><?= $c ? '✅' : '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ── Tạo tài khoản nhân viên / admin ───────────────────── -->
<section class="panel form-panel">
    <h2>Tạo tài khoản nhân viên / quản trị viên</h2>
    <?php foreach ($errors as $err): ?>
        <div class="notice error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:14px;align-items:end">
            <label style="margin:0">Họ tên
                <input name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Nguyễn Văn A">
            </label>
            <label style="margin:0">Email
                <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="nhanvien@thoigian.vn">
            </label>
            <label style="margin:0">Mật khẩu
                <input type="password" name="password" minlength="8" required placeholder="Tối thiểu 8 ký tự" autocomplete="new-password">
            </label>
            <label style="margin:0">Vai trò
                <select name="role" style="display:block;width:100%;padding:13px 14px;border:1.5px solid var(--line);margin-top:7px;border-radius:4px;background:#fff;font-size:15px">
                    <option value="staff">Nhân viên</option>
                    <option value="admin">Quản trị viên</option>
                </select>
            </label>
            <button class="button button-dark" style="height:46px;margin-bottom:1px;white-space:nowrap">
                + TẠO TÀI KHOẢN
            </button>
        </div>
    </form>
</section>

<!-- ── Danh sách tài khoản ────────────────────────────────── -->
<h2 class="subheading">Danh sách tài khoản (<?= count($users) ?>)</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Họ tên</th>
                <th>Email</th>
                <th>Điện thoại</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th>Ngày tạo</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $account): ?>
            <tr>
                <td style="color:var(--muted);font-size:12px"><?= (int)$account['id'] ?></td>
                <td>
                    <strong><?= e($account['name']) ?></strong>
                    <?php if ((int)$account['id'] === (int)$me['id']): ?>
                        <small style="color:var(--gold)">(Bạn)</small>
                    <?php endif; ?>
                </td>
                <td><?= e($account['email']) ?></td>
                <td><?= e($account['phone'] ?? '—') ?></td>
                <td>
                    <span class="role-badge role-<?= e($account['role']) ?>">
                        <?= $roleLabels[$account['role']] ?? e($account['role']) ?>
                    </span>
                </td>
                <td>
                    <?php if ($account['is_active']): ?>
                        <span class="status status-completed">Hoạt động</span>
                    <?php else: ?>
                        <span class="status status-cancelled">Đã khóa</span>
                    <?php endif; ?>
                </td>
                <td><small><?= date('d/m/Y', strtotime($account['created_at'])) ?></small></td>
                <td>
                    <?php if ((int)$account['id'] !== (int)$me['id']): ?>
                    <div class="actions" style="gap:14px">
                        <!-- Change role -->
                        <form method="post" style="display:inline-flex;gap:6px;align-items:center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="change_role">
                            <input type="hidden" name="uid" value="<?= (int)$account['id'] ?>">
                            <select name="new_role" style="padding:5px 8px;border:1.5px solid var(--line);border-radius:4px;font-size:11px;background:#fff">
                                <option value="admin"    <?= $account['role']==='admin'    ?'selected':'' ?>>Admin</option>
                                <option value="staff"    <?= $account['role']==='staff'    ?'selected':'' ?>>Nhân viên</option>
                                <option value="customer" <?= $account['role']==='customer' ?'selected':'' ?>>Khách hàng</option>
                            </select>
                            <button class="text-button" title="Lưu vai trò">Lưu</button>
                        </form>
                        <!-- Toggle active -->
                        <form method="post" onsubmit="return confirm('<?= $account['is_active'] ? 'Khóa' : 'Mở khóa' ?> tài khoản này?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="uid" value="<?= (int)$account['id'] ?>">
                            <button class="text-button <?= $account['is_active'] ? 'text-button-danger' : '' ?>">
                                <?= $account['is_active'] ? 'Khóa' : 'Mở khóa' ?>
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                        <span style="font-size:12px;color:var(--muted)">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
