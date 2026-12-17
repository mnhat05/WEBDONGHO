<?php
require_once dirname(__DIR__) . '/config.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? 'hide');

    if ($action === 'restore') {
        $stmt = db()->prepare('UPDATE products SET is_active = 1 WHERE id = ?');
        $stmt->execute([$id ?: 0]);
        flash('success', 'Đã hiển thị lại sản phẩm.');
    } else {
        // hide (soft-delete)
        $stmt = db()->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $stmt->execute([$id ?: 0]);
        flash('success', 'Đã ẩn sản phẩm khỏi cửa hàng.');
    }
    redirect('admin/products.php');
}

// Filter
$filter = (string)($_GET['filter'] ?? 'all');
$sql = 'SELECT * FROM products';
if ($filter === 'active')   $sql .= ' WHERE is_active = 1';
if ($filter === 'inactive') $sql .= ' WHERE is_active = 0';
$sql .= ' ORDER BY created_at DESC';
$products = db()->query($sql)->fetchAll();

$totalActive   = (int)db()->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn();
$totalInactive = (int)db()->query('SELECT COUNT(*) FROM products WHERE is_active=0')->fetchColumn();

$pageTitle = 'Quản lý sản phẩm | Thời Gian';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-heading">
    <div>
        <span class="eyebrow">QUẢN TRỊ</span>
        <h1>Quản lý sản phẩm</h1>
    </div>
    <a class="button button-dark" href="<?= e(url('admin/product-form.php')) ?>">+ THÊM SẢN PHẨM</a>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(2,1fr);max-width:400px;margin-bottom:24px">
    <div class="stat-card">
        <small>Đang bán</small>
        <strong style="color:var(--green)"><?= $totalActive ?></strong>
    </div>
    <div class="stat-card">
        <small>Đã ẩn</small>
        <strong style="color:var(--red)"><?= $totalInactive ?></strong>
    </div>
</div>

<div class="filter-tabs" style="margin-bottom:20px">
    <a class="filter-tab <?= $filter==='all'      ?'active':'' ?>" href="?filter=all">Tất cả (<?= $totalActive+$totalInactive ?>)</a>
    <a class="filter-tab <?= $filter==='active'   ?'active':'' ?>" href="?filter=active">Đang bán (<?= $totalActive ?>)</a>
    <a class="filter-tab <?= $filter==='inactive' ?'active':'' ?>" href="?filter=inactive">Đã ẩn (<?= $totalInactive ?>)</a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>Giá</th>
                <th>Tồn kho</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
            <tr>
                <td>
                    <div class="mini-product">
                        <img src="<?= e(product_image($product['image'])) ?>" alt="">
                        <div>
                            <strong><?= e($product['name']) ?></strong>
                            <small><?= e($product['brand']) ?></small>
                        </div>
                    </div>
                </td>
                <td>
                    <?php $catMap=['nam'=>'Nam','nu'=>'Nữ','unisex'=>'Unisex']; ?>
                    <small><?= $catMap[$product['category']] ?? e($product['category']) ?></small>
                </td>
                <td><strong><?= money($product['price']) ?></strong></td>
                <td>
                    <?php if ((int)$product['stock'] === 0): ?>
                        <span style="color:var(--red);font-weight:600">Hết hàng</span>
                    <?php elseif ((int)$product['stock'] <= 3): ?>
                        <span style="color:#e85d2a;font-weight:600"><?= (int)$product['stock'] ?> (sắp hết)</span>
                    <?php else: ?>
                        <?= (int)$product['stock'] ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($product['is_active']): ?>
                        <span class="status status-completed">Đang bán</span>
                    <?php else: ?>
                        <span class="status status-cancelled">Đã ẩn</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="actions">
                        <a href="<?= e(url('admin/product-form.php?id=' . $product['id'])) ?>">Sửa</a>
                        <?php if ($product['is_active']): ?>
                            <form method="post" onsubmit="return confirm('Ẩn sản phẩm này khỏi cửa hàng?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                <input type="hidden" name="action" value="hide">
                                <button class="text-button text-button-danger">Ẩn</button>
                            </form>
                        <?php else: ?>
                            <form method="post" onsubmit="return confirm('Hiển thị lại sản phẩm này?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                <input type="hidden" name="action" value="restore">
                                <button class="text-button">Hiện lại</button>
                            </form>
                        <?php endif; ?>
                        <a href="<?= e(url('product.php?id=' . $product['id'])) ?>" target="_blank" style="color:var(--muted)">Xem</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
