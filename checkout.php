<?php
require_once __DIR__ . '/config.php';
$user = require_login();
$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('error', 'Giỏ hàng đang trống.');
    redirect('cart.php');
}

$errors = [];
$values = [
    'name'    => $user['name'],
    'phone'   => $user['phone'] ?? '',
    'address' => '',
    'note'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    if ($values['name']    === '') $errors[] = 'Vui lòng nhập họ tên người nhận.';
    if (!preg_match('/^[0-9+().\-\s]{9,20}$/', $values['phone'])) $errors[] = 'Số điện thoại không hợp lệ.';
    if ($values['address'] === '') $errors[] = 'Vui lòng nhập địa chỉ giao hàng.';

    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $ids = array_map('intval', array_keys($cart));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM products WHERE is_active = 1 AND id IN ($placeholders) FOR UPDATE");
            $stmt->execute($ids);
            $products = $stmt->fetchAll();
            if (count($products) !== count($ids)) {
                throw new DomainException('Một hoặc nhiều sản phẩm trong giỏ không còn được bán. Vui lòng kiểm tra lại giỏ hàng.');
            }
            $total      = 0;
            $orderItems = [];
            foreach ($products as $product) {
                $quantity = (int)$cart[$product['id']];
                if ($quantity < 1 || (int)$product['stock'] < $quantity) {
                    throw new DomainException('Sản phẩm "' . $product['name'] . '" không đủ số lượng. Vui lòng cập nhật giỏ hàng.');
                }
                $total       += $quantity * (float)$product['price'];
                $orderItems[] = [$product, $quantity];
            }
            if (!$orderItems) throw new DomainException('Không có sản phẩm hợp lệ trong giỏ hàng.');
            $stmt = $pdo->prepare('INSERT INTO orders (user_id, customer_name, phone, address, note, total, status) VALUES (?,?,?,?,?,?,"pending")');
            $stmt->execute([$user['id'], $values['name'], $values['phone'], $values['address'], $values['note'] ?: null, $total]);
            $orderId = (int)$pdo->lastInsertId();
            $addItem     = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?,?,?,?,?)');
            $stockUpdate = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($orderItems as [$product, $quantity]) {
                $addItem->execute([$orderId, $product['id'], $product['name'], $product['price'], $quantity]);
                $stockUpdate->execute([$quantity, $product['id'], $quantity]);
                if ($stockUpdate->rowCount() !== 1) throw new DomainException('Số lượng sản phẩm vừa thay đổi. Vui lòng thử lại.');
            }
            $pdo->commit();
            unset($_SESSION['cart']);
            flash('success', '🎉 Đặt hàng thành công! Mã đơn hàng #' . $orderId . '. Chúng tôi sẽ xác nhận trong 24h.');
            redirect('order.php?id=' . $orderId);
        } catch (DomainException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}

// Build cart items for display (avoid N+1 by fetching all at once)
$cartIds = array_map('intval', array_keys($cart));
$cartProducts = [];
if ($cartIds) {
    $ph   = implode(',', array_fill(0, count($cartIds), '?'));
    $stmt = db()->prepare("SELECT id, name, price FROM products WHERE id IN ($ph) AND is_active=1");
    $stmt->execute($cartIds);
    foreach ($stmt->fetchAll() as $p) {
        $cartProducts[$p['id']] = $p;
    }
}
$cartTotal = 0;
foreach ($cart as $pid => $qty) {
    if (isset($cartProducts[(int)$pid])) {
        $cartTotal += $cartProducts[(int)$pid]['price'] * (int)$qty;
    }
}

$pageTitle = 'Thanh toán | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <span class="eyebrow">HOÀN TẤT ĐƠN HÀNG</span>
    <h1>Thông tin giao hàng</h1>
</div>

<?php foreach ($errors as $err): ?>
    <div class="notice error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" class="checkout-form">
    <?= csrf_field() ?>

    <section class="panel">
        <h2>Người nhận hàng</h2>
        <label>Họ và tên
            <input name="name" required value="<?= e($values['name']) ?>" placeholder="Nguyễn Văn A">
        </label>
        <label>Số điện thoại
            <input name="phone" required value="<?= e($values['phone']) ?>" placeholder="0901234567">
        </label>
        <label>Địa chỉ nhận hàng
            <textarea name="address" required rows="3"
                      placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố"><?= e($values['address']) ?></textarea>
        </label>
        <label>Ghi chú đơn hàng <small style="color:var(--muted)">(không bắt buộc)</small>
            <textarea name="note" rows="2"
                      placeholder="Giao giờ hành chính, gọi trước khi giao..."><?= e($values['note']) ?></textarea>
        </label>
        <div style="margin-top:18px;padding:14px;background:var(--paper);border-radius:var(--radius);border:1px solid var(--line)">
            <p style="margin:0;font-size:13px">
                💳 Phương thức thanh toán: <strong>Thanh toán khi nhận hàng (COD)</strong>
            </p>
        </div>
        <button class="button button-dark full" style="margin-top:20px;min-height:52px;font-size:13px">
            ✅ XÁC NHẬN ĐẶT HÀNG
        </button>
    </section>

    <aside class="summary">
        <h2>Đơn hàng của bạn</h2>
        <?php foreach ($cart as $pid => $qty): ?>
            <?php if (!isset($cartProducts[(int)$pid])) continue; ?>
            <?php $p = $cartProducts[(int)$pid]; $line = $p['price'] * (int)$qty; ?>
            <div>
                <span><?= e($p['name']) ?> <span style="color:var(--muted)">× <?= (int)$qty ?></span></span>
                <b><?= money($line) ?></b>
            </div>
        <?php endforeach; ?>
        <div>
            <span>Phí vận chuyển</span>
            <b style="color:var(--green)"><?= $cartTotal >= 2000000 ? 'MIỄN PHÍ' : money(30000) ?></b>
        </div>
        <div class="summary-total">
            <span>Tổng cộng</span>
            <strong><?= money($cartTotal) ?></strong>
        </div>
        <small>🔒 Thông tin được bảo mật tuyệt đối</small>
    </aside>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
