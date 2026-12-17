<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int)$_POST['remove']]);
    } else {
        foreach (($_POST['quantity'] ?? []) as $id => $quantity) {
            $id       = (int)$id;
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1) {
                unset($_SESSION['cart'][$id]);
                continue;
            }
            $stmt = db()->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1');
            $stmt->execute([$id]);
            $stock = $stmt->fetchColumn();
            if ($stock === false || (int)$stock < 1) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = min((int)$quantity, (int)$stock);
            }
        }
        flash('success', 'Giỏ hàng đã được cập nhật.');
    }
    redirect('cart.php');
}

$cart  = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;
if ($cart) {
    $ids          = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt         = db()->prepare("SELECT * FROM products WHERE is_active = 1 AND id IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $product) {
        $quantity = min((int)$cart[$product['id']], (int)$product['stock']);
        if ($quantity > 0) {
            $product['quantity']   = $quantity;
            $product['line_total'] = $quantity * (float)$product['price'];
            $total                += $product['line_total'];
            $items[]               = $product;
        }
    }
}

$pageTitle = 'Giỏ hàng | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <span class="eyebrow">MUA SẮM</span>
    <h1>Giỏ hàng của bạn</h1>
</div>

<?php if (!$items): ?>
    <div class="empty-state cart-empty">
        <div class="empty-icon">🛒</div>
        <p>Giỏ hàng của bạn đang trống.</p>
        <a class="button button-dark" href="<?= e(url('index.php')) ?>">TIẾP TỤC MUA SẮM →</a>
    </div>
<?php else: ?>
<form method="post" class="cart-layout">
    <?= csrf_field() ?>

    <div class="cart-table">
        <?php foreach ($items as $item): ?>
        <article class="cart-row">
            <img src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>"
                 loading="lazy">
            <div class="cart-product">
                <small><?= e($item['brand']) ?></small>
                <h3>
                    <a href="<?= e(url('product.php?id=' . $item['id'])) ?>">
                        <?= e($item['name']) ?>
                    </a>
                </h3>
                <strong><?= money($item['price']) ?></strong>
                <?php if ((int)$item['stock'] <= 3): ?>
                    <small style="color:#e85d2a">Chỉ còn <?= (int)$item['stock'] ?> sp</small>
                <?php endif; ?>
            </div>
            <label class="quantity-label">SL
                <input type="number" name="quantity[<?= (int)$item['id'] ?>]"
                       min="1" max="<?= (int)$item['stock'] ?>" value="<?= (int)$item['quantity'] ?>">
            </label>
            <b><?= money($item['line_total']) ?></b>
            <button class="remove-link" name="remove" value="<?= (int)$item['id'] ?>"
                    type="submit" aria-label="Xóa sản phẩm" title="Xóa">×</button>
        </article>
        <?php endforeach; ?>

        <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap">
            <button class="button button-outline" type="submit">↻ CẬP NHẬT GIỎ HÀNG</button>
            <a class="button button-outline" href="<?= e(url('index.php')) ?>">← TIẾP TỤC MUA SẮM</a>
        </div>
    </div>

    <aside class="summary">
        <h2>Tóm tắt đơn hàng</h2>
        <?php foreach ($items as $item): ?>
        <div>
            <span><?= e($item['name']) ?> <span style="color:var(--muted)">×<?= (int)$item['quantity'] ?></span></span>
            <b><?= money($item['line_total']) ?></b>
        </div>
        <?php endforeach; ?>
        <div>
            <span>Phí vận chuyển</span>
            <b style="color:var(--green)"><?= $total >= 2000000 ? 'MIỄN PHÍ' : money(30000) ?></b>
        </div>
        <div class="summary-total">
            <span>Tổng cộng</span>
            <strong><?= money($total) ?></strong>
        </div>
        <a class="button button-gold full" href="<?= e(url('checkout.php')) ?>">
            TIẾN HÀNH ĐẶT HÀNG →
        </a>
        <small>🔒 Thanh toán khi nhận hàng (COD) · An toàn & bảo mật</small>
    </aside>
</form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
