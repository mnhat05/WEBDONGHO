<?php
require_once __DIR__ . '/config.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
$stmt->execute([$id ?: 0]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    exit('Không tìm thấy sản phẩm.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $quantity = max(1, min((int)$quantity, (int)$product['stock']));
    if ((int)$product['stock'] < 1) {
        flash('error', 'Sản phẩm hiện đã hết hàng.');
    } else {
        $existing = (int)($_SESSION['cart'][$product['id']] ?? 0);
        $_SESSION['cart'][$product['id']] = min((int)$product['stock'], $existing + $quantity);
        flash('success', 'Đã thêm "' . $product['name'] . '" vào giỏ hàng.');
    }
    redirect('cart.php');
}

// Related products (same brand or category, exclude current)
$related = db()->prepare(
    "SELECT * FROM products WHERE is_active=1 AND id != ? AND (brand=? OR category=?) ORDER BY RAND() LIMIT 4"
);
$related->execute([$product['id'], $product['brand'], $product['category']]);
$relatedProducts = $related->fetchAll();

$catMap  = ['nam' => 'Đồng hồ Nam', 'nu' => 'Đồng hồ Nữ', 'unisex' => 'Unisex'];
$catUrl  = url('index.php?cat=' . $product['category']);
$pageTitle = $product['name'] . ' | Thời Gian';
require __DIR__ . '/includes/header.php';
?>

<div class="breadcrumbs">
    <a href="<?= e(url('index.php')) ?>">Trang chủ</a>
    <span style="margin:0 8px;color:var(--line-dark)">›</span>
    <a href="<?= e($catUrl) ?>"><?= e($catMap[$product['category']] ?? $product['category']) ?></a>
    <span style="margin:0 8px;color:var(--line-dark)">›</span>
    <?= e($product['name']) ?>
</div>

<section class="detail-layout">
    <!-- Image -->
    <div class="detail-image">
        <img src="<?= e(product_image($product['image'])) ?>"
             alt="<?= e($product['name']) ?>">
    </div>

    <!-- Info -->
    <div class="detail-info">
        <span class="eyebrow"><?= e($product['brand']) ?></span>
        <h1><?= e($product['name']) ?></h1>
        <div class="detail-price"><?= money($product['price']) ?></div>
        <?php if (str_contains(product_image($product['image']), '/assets/sample-')): ?>
            <small class="muted">Ảnh minh họa, có thể khác với sản phẩm thực tế.</small>
        <?php endif; ?>

        <p><?= nl2br(e($product['description'] ?: 'Thiết kế tinh tế, chất lượng bền bỉ và bảo hành chính hãng.')) ?></p>

        <ul class="spec-list">
            <li>Thương hiệu <strong><?= e($product['brand']) ?></strong></li>
            <li>Danh mục <strong><?= $catMap[$product['category']] ?? e($product['category']) ?></strong></li>
            <li>Tình trạng
                <strong>
                    <?php if ((int)$product['stock'] > 5): ?>
                        <span style="color:var(--green)">Còn hàng (<?= (int)$product['stock'] ?>)</span>
                    <?php elseif ((int)$product['stock'] > 0): ?>
                        <span style="color:#e85d2a">Sắp hết hàng (còn <?= (int)$product['stock'] ?>)</span>
                    <?php else: ?>
                        <span style="color:var(--red)">Hết hàng</span>
                    <?php endif; ?>
                </strong>
            </li>
            <li>Bảo hành <strong>12 tháng chính hãng</strong></li>
            <li>Thanh toán <strong>COD toàn quốc</strong></li>
            <li>Đổi trả <strong>7 ngày nếu lỗi</strong></li>
        </ul>

        <?php if ((int)$product['stock'] > 0): ?>
            <form method="post" class="add-cart-form">
                <?= csrf_field() ?>
                <label>Số lượng
                    <input type="number" name="quantity" min="1"
                           max="<?= (int)$product['stock'] ?>" value="1">
                </label>
                <button class="button button-dark">🛒 THÊM VÀO GIỎ HÀNG</button>
            </form>
        <?php else: ?>
            <button class="button button-disabled" disabled>HẾT HÀNG</button>
        <?php endif; ?>

        <p style="margin-top:16px;font-size:12px;color:var(--muted)">
            🔒 Thanh toán an toàn · 🚚 Giao hàng toàn quốc · ✅ Hàng chính hãng
        </p>
    </div>
</section>

<!-- Related products -->
<?php if ($relatedProducts): ?>
<section class="section" style="border-top:1px solid var(--line);padding-top:56px">
    <div class="section-heading">
        <div>
            <span class="eyebrow">CÓ THỂ BẠN THÍCH</span>
            <h2>Sản phẩm liên quan</h2>
        </div>
    </div>
    <div class="product-grid">
        <?php foreach ($relatedProducts as $rp): ?>
        <article class="product-card">
            <a class="product-image" href="<?= e(url('product.php?id=' . $rp['id'])) ?>">
                <span class="badge">CHÍNH HÃNG</span>
                <img src="<?= e(product_image($rp['image'])) ?>"
                     alt="<?= e($rp['name']) ?>" loading="lazy">
            </a>
            <div class="product-info">
                <small><?= e($rp['brand']) ?></small>
                <h3><a href="<?= e(url('product.php?id=' . $rp['id'])) ?>"><?= e($rp['name']) ?></a></h3>
                <div class="product-bottom">
                    <strong class="price-gold"><?= money($rp['price']) ?></strong>
                    <span class="<?= (int)$rp['stock'] > 0 ? 'in-stock' : 'out-stock' ?>">
                        <?= (int)$rp['stock'] > 0 ? '● Còn hàng' : '○ Hết' ?>
                    </span>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
