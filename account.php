<?php
require_once __DIR__ . '/config.php';
$user = require_login();

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$orderCounts = [
    'total'     => count($orders),
    'pending'   => 0,
    'completed' => 0,
    'cancelled' => 0,
];
foreach ($orders as $o) {
    if (isset($orderCounts[$o['status']])) $orderCounts[$o['status']]++;
}

$pageTitle = 'Tài khoản của tôi | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<div class="account-layout">
    <!-- Sidebar -->
    <aside>
        <div class="account-sidebar">
            <div class="account-avatar">
                <div class="account-avatar-circle">
                    <?= mb_strtoupper(mb_substr($user['name'], 0, 1)) ?>
                </div>
                <h3><?= e($user['name']) ?></h3>
                <small><?= e($user['email']) ?></small>
            </div>
            <nav class="account-nav">
                <a class="account-nav-link active" href="<?= e(url('account.php')) ?>">
                    <span class="nav-icon">🛒</span> Đơn hàng của tôi
                </a>
                <?php if (in_array($user['role'], ['admin', 'staff'], true)): ?>
                <a class="account-nav-link" href="<?= e(url('admin/index.php')) ?>">
                    <span class="nav-icon">⚙</span> Khu vực quản lý
                </a>
                <?php endif; ?>
                <a class="account-nav-link" href="<?= e(url('logout.php')) ?>">
                    <span class="nav-icon">🚪</span> Đăng xuất
                </a>
            </nav>
        </div>

        <!-- Order stats -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px">
            <div class="stat-card" style="padding:16px">
                <small>Tổng đơn</small>
                <strong><?= $orderCounts['total'] ?></strong>
            </div>
            <div class="stat-card" style="padding:16px">
                <small>Hoàn thành</small>
                <strong style="color:var(--green)"><?= $orderCounts['completed'] ?></strong>
            </div>
        </div>
    </aside>

    <!-- Main content -->
    <div>
        <div class="page-title" style="padding-top:0">
            <span class="eyebrow">TÀI KHOẢN KHÁCH HÀNG</span>
            <h1>Đơn hàng của tôi</h1>
        </div>

        <?php if (!$orders): ?>
            <div class="empty-state">
                <div class="empty-icon">🛒</div>
                <p>Bạn chưa có đơn hàng nào.</p>
                <a class="button button-dark" href="<?= e(url('index.php')) ?>">MUA SẮM NGAY →</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Ngày đặt</th>
                            <th>Người nhận</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('order.php?id=' . $order['id'])) ?>">
                                    <strong>#<?= (int)$order['id'] ?></strong>
                                </a>
                                <small>Xem chi tiết →</small>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                            <td>
                                <strong><?= e($order['customer_name']) ?></strong>
                                <small><?= e($order['address']) ?></small>
                            </td>
                            <td><strong><?= money($order['total']) ?></strong></td>
                            <td>
                                <span class="status status-<?= e($order['status']) ?>">
                                    <?= order_status($order['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
