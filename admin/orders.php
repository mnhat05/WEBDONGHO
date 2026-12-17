<?php
require_once dirname(__DIR__) . '/config.php';
require_role(['admin', 'staff']);

$statuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = (string)($_POST['status'] ?? '');

    if (!$id || !in_array($status, $statuses, true)) {
        flash('error', 'Thông tin cập nhật không hợp lệ.');
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $oldStatus = $stmt->fetchColumn();
            if ($oldStatus === false)
                throw new DomainException('Không tìm thấy đơn hàng.');
            if (in_array($oldStatus, ['cancelled', 'completed'], true))
                throw new DomainException('Không thể thay đổi đơn đã hoàn thành hoặc đã hủy.');
            if ($status === 'cancelled') {
                $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                $items->execute([$id]);
                $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($items->fetchAll() as $item) {
                    if ($item['product_id'] !== null) {
                        $restore->execute([$item['quantity'], $item['product_id']]);
                    }
                }
            }
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
            $pdo->commit();
            flash('success', 'Đã cập nhật trạng thái đơn hàng #' . $id . '.');
        } catch (DomainException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', $e->getMessage());
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    redirect('admin/orders.php');
}

// Filter
$filterStatus = (string)($_GET['status'] ?? 'all');
$sql = 'SELECT o.*, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id';
if ($filterStatus !== 'all' && in_array($filterStatus, $statuses, true)) {
    $stmt = db()->prepare($sql . ' WHERE o.status = ? ORDER BY o.created_at DESC');
    $stmt->execute([$filterStatus]);
    $orders = $stmt->fetchAll();
} else {
    $orders = db()->query($sql . ' ORDER BY o.created_at DESC')->fetchAll();
}

// Counts per status
$statusCounts = [];
foreach ($statuses as $s) {
    $statusCounts[$s] = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status='$s'")->fetchColumn();
}
$total = array_sum($statusCounts);

$pageTitle = 'Quản lý đơn hàng | Thời Gian';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-heading">
    <div>
        <span class="eyebrow">BÁN HÀNG</span>
        <h1>Quản lý đơn hàng</h1>
    </div>
</div>

<!-- Filter tabs -->
<div class="filter-tabs" style="margin-bottom:20px">
    <a class="filter-tab <?= $filterStatus==='all' ? 'active' : '' ?>" href="?status=all">Tất cả (<?= $total ?>)</a>
    <?php foreach ($statuses as $s): ?>
    <a class="filter-tab <?= $filterStatus===$s ? 'active' : '' ?>" href="?status=<?= $s ?>">
        <?= order_status($s) ?> (<?= $statusCounts[$s] ?>)
    </a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Đơn hàng</th>
                <th>Người nhận</th>
                <th>Địa chỉ</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
                <th>Cập nhật</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$orders): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:40px">Không có đơn hàng nào.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $order): ?>
            <tr>
                <td>
                    <a href="<?= e(url('order.php?id=' . $order['id'])) ?>">
                        <strong>#<?= (int)$order['id'] ?></strong>
                    </a>
                    <small><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></small>
                    <small><?= e($order['email'] ?? '') ?></small>
                </td>
                <td>
                    <strong><?= e($order['customer_name']) ?></strong>
                    <small><?= e($order['phone']) ?></small>
                </td>
                <td style="max-width:200px;white-space:normal;font-size:12px"><?= e($order['address']) ?></td>
                <td><strong><?= money($order['total']) ?></strong></td>
                <td><span class="status status-<?= e($order['status']) ?>"><?= order_status($order['status']) ?></span></td>
                <td>
                    <?php if (!in_array($order['status'], ['completed', 'cancelled'], true)): ?>
                    <form method="post" class="status-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                        <select name="status">
                            <?php foreach ($statuses as $s): ?>
                            <option value="<?= e($s) ?>" <?= $order['status']===$s ? 'selected' : '' ?>>
                                <?= order_status($s) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="text-button">Lưu</button>
                    </form>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
