<?php
declare(strict_types=1);

function save_product_image(array $file): string
{
    $error = $file['error'] ?? null;
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Ảnh quá lớn. Vui lòng chọn ảnh tối đa 5 MB.');
    }
    $tmp = $file['tmp_name'] ?? '';
    if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Tải ảnh không thành công. Vui lòng chọn lại tệp.');
    }

    $formats = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $info = @getimagesize($tmp);
    if (!isset($formats[$mime]) || !$info || $info['mime'] !== $mime) {
        throw new RuntimeException('Vui lòng chọn ảnh JPG, PNG hoặc WebP hợp lệ.');
    }

    $path = 'assets/products/' . bin2hex(random_bytes(16)) . '.' . $formats[$mime];
    if (!@move_uploaded_file($tmp, dirname(__DIR__) . '/' . $path)) {
        throw new RuntimeException('Không lưu được ảnh. Hãy kiểm tra quyền ghi thư mục assets/products.');
    }
    return $path;
}
