<?php
require_once dirname(__DIR__) . '/config.php';
$user = require_role(['admin', 'staff']);
$pdo  = db();

$stats = [
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn(),
    'orders'   => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending'  => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
    'revenue'  => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='completed'")->fetchColumn(),
    'shipping' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='shipping'")->fetchColumn(),
    'customers'=> (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
];

// Recent 5 orders
$recentOrders = $pdo->query(
    "SELECT o.id, o.customer_name, o.total, o.status, o.created_at, u.email
     FROM orders o LEFT JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Dashboard | Thời Gian';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-heading">
    <div>
        <span class="eyebrow">KHU VỰC <?= $user['role'] === 'admin' ? 'QUẢN TRỊ' : 'NHÂN VIÊN' ?></span>
        <h1>Tổng quan cửa hàng</h1>
    </div>
    <div style="text-align:right">
        <span class="role-badge role-<?= e($user['role']) ?>" style="margin-bottom:6px;display:inline-block">
            <?= $user['role'] === 'admin' ? '👑 Quản trị viên' : '🧑‍💼 Nhân viên' ?>
        </span>
        <div style="font-size:13px;color:var(--muted)">Xin chào, <?= e($user['name']) ?></div>
    </div>
</div>

<!-- Stats grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">📦</div>
        <small>Sản phẩm đang bán</small>
        <strong><?= $stats['products'] ?></strong>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🛒</div>
        <small>Tổng đơn hàng</small>
        <strong><?= $stats['orders'] ?></strong>
    </div>
    <div class="stat-card">
        <div class="stat-icon">⏳</div>
        <small>Đơn chờ xác nhận</small>
        <strong style="color:var(--gold)"><?= $stats['pending'] ?></strong>
        <?php if ($stats['pending'] > 0): ?>
            <div class="stat-change">⚠ Cần xử lý</div>
        <?php endif; ?>
    </div>
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <small>Doanh thu hoàn thành</small>
        <strong style="color:var(--green)"><?= money($stats['revenue']) ?></strong>
    </div>
</div>

<!-- Quick links -->
<div class="admin-links">
    <a href="<?= e(url('admin/orders.php')) ?>">
        <div class="link-icon">📋</div>
        <strong>Quản lý đơn hàng</strong>
        <span>
            <?php if ($stats['pending'] > 0): ?>
                <span style="color:var(--gold);font-weight:700"><?= $stats['pending'] ?> đơn chờ xác nhận · </span>
            <?php endif; ?>
            <?= $stats['shipping'] ?> đơn đang giao →
        </span>
    </a>
    <?php if ($user['role'] === 'admin'): ?>
    <a href="<?= e(url('admin/products.php')) ?>">
        <div class="link-icon">🏷</div>
        <strong>Quản lý sản phẩm</strong>
        <span>Thêm, sửa và quản lý kho hàng →</span>
    </a>
    <a href="<?= e(url('admin/users.php')) ?>">
        <div class="link-icon">👥</div>
        <strong>Tài khoản &amp; Phân quyền</strong>
        <span><?= $stats['customers'] ?> khách hàng · Tạo nhân viên, phân quyền →</span>
    </a>
    <?php endif; ?>
    <a href="<?= e(url('index.php')) ?>">
        <div class="link-icon">🏪</div>
        <strong>Xem cửa hàng</strong>
        <span>Trở lại trang bán hàng →</span>
    </a>
</div>

<!-- Recent orders -->
<?php if ($recentOrders): ?>
<h2 class="subheading">Đơn hàng gần đây</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Đơn hàng</th>
                <th>Khách hàng</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recentOrders as $o): ?>
            <tr>
                <td>
                    <a href="<?= e(url('order.php?id=' . $o['id'])) ?>"><strong>#<?= (int)$o['id'] ?></strong></a>
                    <small><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></small>
                </td>
                <td>
                    <?= e($o['customer_name']) ?>
                    <small><?= e($o['email'] ?? '') ?></small>
                </td>
                <td><strong><?= money($o['total']) ?></strong></td>
                <td><span class="status status-<?= e($o['status']) ?>"><?= order_status($o['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p style="text-align:center;margin-top:12px">
    <a href="<?= e(url('admin/orders.php')) ?>" class="button button-outline button-sm">XEM TẤT CẢ ĐƠN HÀNG →</a>
</p>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
