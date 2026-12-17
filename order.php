<?php
require_once __DIR__ . '/config.php';
$user = require_login();
$id   = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id ?: 0]);
$order = $stmt->fetch();

if (!$order || ($user['role'] === 'customer' && (int)$order['user_id'] !== (int)$user['id'])) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($user['role'] !== 'customer' || $order['status'] !== 'pending') {
        http_response_code(403);
        exit('Đơn hàng này không thể hủy.');
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT status FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
        $lock->execute([$order['id'], $user['id']]);
        if ($lock->fetchColumn() !== 'pending') {
            throw new DomainException('Đơn hàng đã được xử lý nên không thể hủy.');
        }
        $items   = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
        $items->execute([$order['id']]);
        $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        foreach ($items->fetchAll() as $item) {
            if ($item['product_id'] !== null) {
                $restore->execute([$item['quantity'], $item['product_id']]);
            }
        }
        $pdo->prepare('UPDATE orders SET status = "cancelled" WHERE id = ?')->execute([$order['id']]);
        $pdo->commit();
        flash('success', 'Đã hủy đơn hàng #' . $order['id'] . '. Tồn kho đã được hoàn trả.');
        redirect('account.php');
    } catch (DomainException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getMessage());
        redirect('order.php?id=' . $order['id']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$stmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'Đơn hàng #' . $order['id'] . ' | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<div class="breadcrumbs">
    <a href="<?= e(url('index.php')) ?>">Trang chủ</a>
    <span style="margin:0 8px;color:var(--line-dark)">›</span>
    <a href="<?= e(url('account.php')) ?>">Đơn hàng của tôi</a>
    <span style="margin:0 8px;color:var(--line-dark)">›</span>
    Đơn #<?= (int)$order['id'] ?>
</div>

<div class="page-title" style="padding-top:0">
    <span class="eyebrow">THEO DÕI ĐƠN HÀNG</span>
    <h1>Đơn hàng #<?= (int)$order['id'] ?></h1>
</div>

<!-- Status timeline -->
<?php
$statusFlow = ['pending', 'confirmed', 'shipping', 'completed'];
$currentIdx = array_search($order['status'], $statusFlow);
if ($order['status'] !== 'cancelled' && $currentIdx !== false):
?>
<div style="display:flex;align-items:center;gap:0;margin-bottom:36px;overflow-x:auto;padding:4px 0">
    <?php foreach ($statusFlow as $i => $s): ?>
        <?php $done = ($currentIdx >= $i); $cur = ($currentIdx === $i); ?>
        <div style="display:flex;align-items:center;flex:1;min-width:100px">
            <div style="text-align:center;flex:1">
                <div style="width:36px;height:36px;border-radius:50%;margin:0 auto 8px;display:grid;place-items:center;font-size:14px;
                            background:<?= $done ? 'var(--gold)' : 'var(--line)' ?>;
                            color:<?= $done ? '#fff' : 'var(--muted)' ?>;
                            font-weight:700;
                            box-shadow:<?= $cur ? '0 0 0 4px var(--gold-light)' : 'none' ?>">
                    <?= $done ? '✓' : ($i + 1) ?>
                </div>
                <div style="font-size:11px;font-weight:<?= $cur ? '700' : '400' ?>;color:<?= $cur ? 'var(--ink)' : 'var(--muted)' ?>">
                    <?= order_status($s) ?>
                </div>
            </div>
            <?php if ($i < count($statusFlow) - 1): ?>
            <div style="height:2px;flex:1;background:<?= $currentIdx > $i ? 'var(--gold)' : 'var(--line)' ?>"></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="order-detail-layout">
    <section class="panel">
        <div class="order-state">
            <span class="status status-<?= e($order['status']) ?>" style="font-size:14px;padding:8px 16px">
                <?= order_status($order['status']) ?>
            </span>
            <span>Đặt lúc <?= date('H:i · d/m/Y', strtotime($order['created_at'])) ?></span>
        </div>

        <h2>Sản phẩm đã đặt</h2>
        <div class="order-items">
            <?php foreach ($items as $item): ?>
            <div>
                <span>
                    <?= e($item['product_name']) ?>
                    <small>Đơn giá: <?= money($item['price']) ?> · Số lượng: <?= (int)$item['quantity'] ?></small>
                </span>
                <strong><?= money((float)$item['price'] * (int)$item['quantity']) ?></strong>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="summary-total" style="margin-top:16px">
            <span>Tổng cộng (COD)</span>
            <strong><?= money($order['total']) ?></strong>
        </div>

        <?php if ($order['note'] ?? ''): ?>
        <div style="margin-top:16px;padding:12px;background:var(--paper);border-radius:var(--radius);font-size:13px">
            💬 <strong>Ghi chú:</strong> <?= e($order['note']) ?>
        </div>
        <?php endif; ?>
    </section>

    <aside>
        <div class="panel">
            <h2>Thông tin giao hàng</h2>
            <p><strong><?= e($order['customer_name']) ?></strong></p>
            <p>📞 <?= e($order['phone']) ?></p>
            <p>📍 <?= e($order['address']) ?></p>

            <?php if ($user['role'] === 'customer' && $order['status'] === 'pending'): ?>
            <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--line)">
                <p style="font-size:12px;color:var(--muted);margin-bottom:12px">
                    ⚠ Bạn chỉ có thể hủy đơn khi đơn hàng đang ở trạng thái <strong>Chờ xác nhận</strong>.
                </p>
                <form method="post" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng #<?= (int)$order['id'] ?>?')">
                    <?= csrf_field() ?>
                    <button class="button button-outline full" style="border-color:var(--red);color:var(--red)">
                        ✕ HỦY ĐƠN HÀNG
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <?php if (in_array($user['role'], ['admin', 'staff'], true)): ?>
            <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--line)">
                <a href="<?= e(url('admin/orders.php')) ?>" class="button button-outline full button-sm">
                    → Về quản lý đơn hàng
                </a>
            </div>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
