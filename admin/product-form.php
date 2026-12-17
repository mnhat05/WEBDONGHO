<?php
require_once dirname(__DIR__) . '/config.php';
require_role(['admin']);
require_once dirname(__DIR__) . '/includes/product-upload.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$product = [
    'name'        => '',
    'brand'       => '',
    'category'    => 'unisex',
    'price'       => '',
    'stock'       => '0',
    'description' => '',
    'image'       => '',
    'is_active'   => 1,
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        http_response_code(404);
        exit('Không tìm thấy sản phẩm.');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['name', 'brand', 'description', 'image', 'category'] as $field) {
        $product[$field] = trim((string)($_POST[$field] ?? ''));
    }
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
    $product['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    $validCats = ['nam', 'nu', 'unisex'];
    if (!in_array($product['category'], $validCats, true)) $product['category'] = 'unisex';

    if ($product['name'] === '' || $product['brand'] === '')
        $errors[] = 'Tên sản phẩm và thương hiệu là bắt buộc.';
    if ($price === false || $price <= 0)
        $errors[] = 'Giá bán phải lớn hơn 0.';
    if ($stock === false || $stock < 0)
        $errors[] = 'Tồn kho không hợp lệ.';
    $file = $_FILES['image_file'] ?? null;
    $hasUpload = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;
    if (!$hasUpload && $product['image'] !== '' && !preg_match('#^(assets/[a-zA-Z0-9._/\-]+|https://[a-zA-Z0-9.\-]+/[^\s]*)$#', $product['image']))
        $errors[] = 'Ảnh cần là URL https:// hoặc đường dẫn assets/...';

    if (!$errors && $hasUpload) {
        try {
            $product['image'] = save_product_image($file);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
    if ($errors && $hasUpload) {
        $errors[] = 'Sau khi sửa lỗi, hãy chọn lại ảnh trước khi lưu.';
    }

    if (!$errors) {
        $params = [
            $product['name'], $product['brand'], $product['category'],
            $price, $stock, $product['description'], $product['image'] ?: null, $product['is_active']
        ];
        $sql = $id
            ? 'UPDATE products SET name=?, brand=?, category=?, price=?, stock=?, description=?, image=?, is_active=? WHERE id=?'
            : 'INSERT INTO products (name, brand, category, price, stock, description, image, is_active) VALUES (?,?,?,?,?,?,?,?)';
        if ($id) $params[] = $id;
        try {
            db()->prepare($sql)->execute($params);
        } catch (PDOException $e) {
            if ($hasUpload) unlink(dirname(__DIR__) . '/' . $product['image']);
            throw $e;
        }
        flash('success', $id ? 'Đã cập nhật sản phẩm.' : 'Đã thêm sản phẩm mới.');
        redirect('admin/products.php');
    }
}

$pageTitle = ($id ? 'Sửa' : 'Thêm') . ' sản phẩm | Thời Gian';
require dirname(__DIR__) . '/includes/header.php';
?>

<div class="admin-heading">
    <div>
        <span class="eyebrow">QUẢN TRỊ</span>
        <h1><?= $id ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới' ?></h1>
    </div>
    <a class="button button-outline" href="<?= e(url('admin/products.php')) ?>">← Quay lại</a>
</div>

<section class="panel form-panel">
    <?php foreach ($errors as $err): ?>
        <div class="notice error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-row">
            <label>Tên sản phẩm <span style="color:var(--red)">*</span>
                <input name="name" required value="<?= e($product['name']) ?>" placeholder="Seiko Presage SPB143J1">
            </label>
            <label>Thương hiệu <span style="color:var(--red)">*</span>
                <input name="brand" required value="<?= e($product['brand']) ?>" placeholder="Seiko">
            </label>
        </div>

        <div class="form-row">
            <label>Danh mục
                <select name="category" style="display:block;width:100%;padding:13px 14px;border:1.5px solid var(--line);margin-top:7px;border-radius:4px;background:#fff;font-size:15px">
                    <option value="nam"    <?= $product['category']==='nam'    ?'selected':'' ?>>Đồng hồ Nam</option>
                    <option value="nu"     <?= $product['category']==='nu'     ?'selected':'' ?>>Đồng hồ Nữ</option>
                    <option value="unisex" <?= $product['category']==='unisex' ?'selected':'' ?>>Unisex</option>
                </select>
            </label>
        </div>

        <div class="form-row">
            <label>Giá bán (VNĐ) <span style="color:var(--red)">*</span>
                <input name="price" type="number" min="1" step="1" required
                       value="<?= e($product['price']) ?>" placeholder="3990000">
            </label>
            <label>Số lượng tồn kho <span style="color:var(--red)">*</span>
                <input name="stock" type="number" min="0" required
                       value="<?= e($product['stock']) ?>" placeholder="10">
            </label>
        </div>

        <div class="product-upload">
            <img id="image-preview" src="<?= e(product_image($product['image'])) ?>" alt="Xem trước ảnh sản phẩm">
            <div>
                <label>Chọn ảnh từ máy
                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
                </label>
                <small id="image-help">JPG, PNG hoặc WebP, tối đa 5 MB. Ảnh tải lên được ưu tiên hơn đường dẫn.</small>
                <label>Hoặc nhập đường dẫn ảnh
                    <input name="image" value="<?= e($product['image']) ?>" placeholder="https://... hoặc assets/...">
                </label>
            </div>
        </div>
        <script>
        (() => {
            const picker = document.querySelector('[name="image_file"]');
            const preview = document.getElementById('image-preview');
            const original = preview.src;
            let temporary;
            picker.addEventListener('change', () => {
                if (temporary) URL.revokeObjectURL(temporary);
                const file = picker.files[0];
                const oversized = file && file.size > 5 * 1024 * 1024;
                picker.setCustomValidity(oversized ? 'Vui lòng chọn ảnh tối đa 5 MB.' : '');
                temporary = file && !oversized ? URL.createObjectURL(file) : null;
                preview.src = temporary || original;
                if (oversized) picker.reportValidity();
            });
        })();
        </script>

        <label>Mô tả sản phẩm
            <textarea name="description" rows="6"
                      placeholder="Mô tả chi tiết về đồng hồ, chất liệu, tính năng nổi bật..."><?= e($product['description']) ?></textarea>
        </label>

        <label class="check-label" style="margin-top:16px">
            <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
            Hiển thị sản phẩm trên cửa hàng
        </label>

        <div class="form-actions">
            <button class="button button-dark">
                <?= $id ? '💾 LƯU THAY ĐỔI' : '+ THÊM SẢN PHẨM' ?>
            </button>
            <a class="button button-outline" href="<?= e(url('admin/products.php')) ?>">HỦY</a>
            <?php if ($id): ?>
                <a class="button button-outline" href="<?= e(url('product.php?id=' . $id)) ?>" target="_blank" style="margin-left:auto">👁 Xem trang sản phẩm</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
