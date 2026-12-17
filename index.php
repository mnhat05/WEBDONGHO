<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Thời Gian – Đồng hồ chính hãng Seiko, Orient, Tissot, Casio';

$query = trim((string)($_GET['q'] ?? ''));
$cat   = trim((string)($_GET['cat'] ?? ''));

$validCats = ['nam', 'nu', 'unisex'];
if (!in_array($cat, $validCats, true)) $cat = '';

$sql    = 'SELECT * FROM products WHERE is_active = 1';
$params = [];

if ($query !== '') {
    $sql   .= ' AND (name LIKE ? OR brand LIKE ? OR description LIKE ?)';
    $term   = '%' . $query . '%';
    $params = [$term, $term, $term];
} elseif ($cat !== '') {
    $sql   .= ' AND category = ?';
    $params = [$cat];
}
$sql .= ' ORDER BY created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Count by category for filter tabs
$catCounts = db()->query("SELECT category, COUNT(*) as cnt FROM products WHERE is_active=1 GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalActive = (int)db()->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     HERO
     ========================================================= -->
<?php if ($query === '' && $cat === ''): ?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">BỘ SƯU TẬP MỚI 2026</span>
        <h1>Thời gian<br>là <em>phong cách.</em></h1>
        <p>Khám phá <?= $totalActive ?> mẫu đồng hồ chính hãng từ Seiko, Orient, Tissot và các thương hiệu được yêu thích.</p>
        <div class="hero-actions">
            <a class="button button-gold" href="#products">KHÁM PHÁ NGAY →</a>
        </div>
    </div>
</section>

<!-- =========================================================
     BENEFITS
     ========================================================= -->
<div class="benefits">
    <div>
        <span class="service-photo" aria-hidden="true"></span>
        <div>
            <strong>Giao hàng toàn quốc</strong>
            <small>Miễn phí đơn từ 2 triệu</small>
        </div>
    </div>
    <div>
        <span class="service-photo" aria-hidden="true"></span>
        <div>
            <strong>Chính hãng 100%</strong>
            <small>Đầy đủ hộp và giấy tờ</small>
        </div>
    </div>
    <div>
        <span class="service-photo" aria-hidden="true"></span>
        <div>
            <strong>Đổi trả dễ dàng</strong>
            <small>An tâm trong 7 ngày</small>
        </div>
    </div>
    <div>
        <span class="service-photo" aria-hidden="true"></span>
        <div>
            <strong>Bảo hành 12 tháng</strong>
            <small>Hỗ trợ kỹ thuật trọn đời</small>
        </div>
    </div>
</div>

<!-- =========================================================
     PROMO BANNERS
     ========================================================= -->
<section aria-label="Bộ sưu tập">
    <div class="promo-banner">
        <a class="promo-card" href="<?= e(url('index.php?cat=nam')) ?>">
            <div class="promo-copy">
                <h3>Bộ sưu tập Nam</h3>
                <p>Mạnh mẽ, lịch lãm, bền bỉ theo thời gian</p>
                <span class="button button-gold button-sm">XEM NGAY →</span>
            </div>
        </a>
        <a class="promo-card" href="<?= e(url('index.php?cat=nu')) ?>">
            <div class="promo-copy">
                <h3>Bộ sưu tập Nữ</h3>
                <p>Tinh tế, quyến rũ, nữ tính và sang trọng</p>
                <span class="button button-gold button-sm">XEM NGAY →</span>
            </div>
        </a>
    </div>
</section>
<section class="brands-section">
    <div class="wrap">
        <h2>THƯƠNG HIỆU ĐỐI TÁC CHÍNH HÃNG</h2>
        <div class="brands-grid">
            <span class="brand-item">Seiko</span>
            <span class="brand-item">Orient</span>
            <span class="brand-item">Tissot</span>
            <span class="brand-item">Casio</span>
            <span class="brand-item">Citizen</span>
            <span class="brand-item">Fossil</span>
            <span class="brand-item">Swatch</span>
            <span class="brand-item">Daniel Wellington</span>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- =========================================================
     PRODUCT GRID
     ========================================================= -->
<section id="products" class="section">
    <div class="section-heading">
        <div>
            <span class="eyebrow">
                <?php
                if ($query !== '')      echo 'KẾT QUẢ TÌM KIẾM';
                elseif ($cat === 'nam')    echo 'ĐỒNG HỒ NAM';
                elseif ($cat === 'nu')     echo 'ĐỒNG HỒ NỮ';
                elseif ($cat === 'unisex') echo 'UNISEX';
                else             echo 'TUYỂN CHỌN CHO BẠN';
                ?>
            </span>
            <h2>
                <?php
                if ($query !== '')      echo 'Kết quả: "' . e($query) . '"';
                elseif ($cat === 'nam')    echo 'Đồng hồ Nam';
                elseif ($cat === 'nu')     echo 'Đồng hồ Nữ';
                elseif ($cat === 'unisex') echo 'Đồng hồ Unisex';
                else             echo 'Đồng hồ nổi bật';
                ?>
            </h2>
        </div>
        <a href="<?= e(url('index.php#products')) ?>">Xem tất cả (<?= $totalActive ?>) →</a>
    </div>

    <!-- Filter tabs -->
    <?php if ($query === ''): ?>
    <div class="filter-tabs">
        <a class="filter-tab <?= !$cat ? 'active' : '' ?>" href="<?= e(url('index.php#products')) ?>">
            Tất cả (<?= $totalActive ?>)
        </a>
        <a class="filter-tab <?= $cat === 'nam' ? 'active' : '' ?>" href="<?= e(url('index.php?cat=nam#products')) ?>">
            Nam (<?= $catCounts['nam'] ?? 0 ?>)
        </a>
        <a class="filter-tab <?= $cat === 'nu' ? 'active' : '' ?>" href="<?= e(url('index.php?cat=nu#products')) ?>">
            Nữ (<?= $catCounts['nu'] ?? 0 ?>)
        </a>
        <a class="filter-tab <?= $cat === 'unisex' ? 'active' : '' ?>" href="<?= e(url('index.php?cat=unisex#products')) ?>">
            Unisex (<?= $catCounts['unisex'] ?? 0 ?>)
        </a>
    </div>
    <?php endif; ?>

    <?php if (!$products): ?>
        <div class="empty-state">
            <div class="empty-icon">🔍</div>
            <p>Không tìm thấy sản phẩm phù hợp.</p>
            <a class="button button-dark" href="<?= e(url('index.php')) ?>">XEM TẤT CẢ →</a>
        </div>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $i => $product): ?>
            <article class="product-card">
                <a class="product-image" href="<?= e(url('product.php?id=' . $product['id'])) ?>">
                    <?php if ($i < 3): ?>
                        <span class="badge badge-new">MỚI</span>
                    <?php elseif ((int)$product['stock'] <= 3 && (int)$product['stock'] > 0): ?>
                        <span class="badge badge-hot">SẮP HẾT</span>
                    <?php else: ?>
                        <span class="badge">CHÍNH HÃNG</span>
                    <?php endif; ?>
                    <img src="<?= e(product_image($product['image'])) ?>"
                         alt="<?= e($product['name']) ?>"
                         loading="lazy">
                </a>
                <div class="product-info">
                    <small><?= e($product['brand']) ?></small>
                    <h3>
                        <a href="<?= e(url('product.php?id=' . $product['id'])) ?>">
                            <?= e($product['name']) ?>
                        </a>
                    </h3>
                    <div class="product-bottom">
                        <strong class="price-gold"><?= money($product['price']) ?></strong>
                        <?php if ((int)$product['stock'] > 0): ?>
                            <span class="in-stock">● Còn hàng</span>
                        <?php else: ?>
                            <span class="out-stock">○ Hết hàng</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
