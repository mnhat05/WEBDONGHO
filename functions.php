<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Phiên làm việc đã hết hạn. Vui lòng quay lại và thử lại.');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    if (!current_user()) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
    return current_user();
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập chức năng này.');
    }
    return $user;
}

function money(int|float|string $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' ₫';
}

function cart_count(): int
{
    return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
}

function product_image(?string $path): string
{
    if (!$path) return url('assets/watch-placeholder.svg');
    // Four seed URLs show unrelated items or return a broken image.
    $samples = [
        'https://images.unsplash.com/photo-1612817288484-6f916006741a?w=600&q=80' => 'steel',
        'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=600&q=80' => 'leather',
        'https://images.unsplash.com/photo-1573243113456-b7e3e45bfe38?w=600&q=80' => 'rose',
        'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&q=80' => 'champagne',
    ];
    if (isset($samples[$path])) return url('assets/sample-' . $samples[$path] . '.jpg');
    // Absolute URL (Unsplash etc.) — return as-is
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    return url($path);
}

function order_status(string $status): string
{
    return [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ][$status] ?? $status;
}
