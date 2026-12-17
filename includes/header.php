<?php
$user = current_user();
$successMessage = flash('success');
$errorMessage = flash('error');
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$inAdmin = str_contains($_SERVER['PHP_SELF'] ?? '', '/admin/');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Thời Gian – Đồng hồ chính hãng') ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
    <meta name="description" content="Cửa hàng đồng hồ chính hãng Thời Gian – Seiko, Orient, Casio, Tissot, Citizen và nhiều thương hiệu uy tín.">
</head>
<body>
<header class="site-header">
    <div class="topbar wrap">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark">T</span>
            THỜI GIAN<span class="brand-dot">.</span>
        </a>
        <form class="search" action="<?= e(url('index.php')) ?>" method="get">
            <input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm đồng hồ, thương hiệu..." aria-label="Tìm sản phẩm">
            <button aria-label="Tìm kiếm"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></button>
        </form>
        <nav class="head-links" aria-label="Tài khoản và giỏ hàng">
            <?php if ($user): ?>
                <a class="head-action profile-link" href="<?= e(url('account.php')) ?>" title="<?= e($user['name']) ?>" <?= $currentPage === 'account.php' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></svg>
                    <span><?= e($user['name']) ?></span>
                </a>
                <?php if (in_array($user['role'], ['admin', 'staff'], true)): ?>
                    <a class="head-action manage-link" href="<?= e(url('admin/index.php')) ?>" <?= $inAdmin ? 'aria-current="true"' : '' ?>>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>
                        Quản lý
                    </a>
                <?php endif; ?>
                <a class="head-action logout-link" href="<?= e(url('logout.php')) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H4v16h6M10 12h11m-5-5 5 5-5 5"/></svg>
                    Đăng xuất
                </a>
            <?php else: ?>
                <a class="head-action login-link" href="<?= e(url('login.php')) ?>" <?= $currentPage === 'login.php' ? 'aria-current="page"' : '' ?>>Đăng nhập</a>
                <a class="head-action register-link" href="<?= e(url('register.php')) ?>" <?= $currentPage === 'register.php' ? 'aria-current="page"' : '' ?>>Đăng ký</a>
            <?php endif; ?>
            <a class="head-action cart-link" href="<?= e(url('cart.php')) ?>" <?= $currentPage === 'cart.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 7h16l1 14H3zM8 10V6a4 4 0 0 1 8 0v4"/></svg> <span>Giỏ hàng</span> <b><?= cart_count() ?></b>
            </a>
        </nav>
    </div>
    <div class="nav-bar">
        <nav class="wrap main-nav">
            <a href="<?= e(url('index.php')) ?>" <?= ($currentPage === 'index.php' && !$inAdmin && empty($cat) && ($query ?? '') === '') ? 'class="active"' : '' ?>>TRANG CHỦ</a>
            <a href="<?= e(url('index.php?cat=nam')) ?>" <?= (($_GET['cat'] ?? '') === 'nam') ? 'class="active"' : '' ?>><span>ĐỒNG HỒ </span>NAM</a>
            <a href="<?= e(url('index.php?cat=nu')) ?>" <?= (($_GET['cat'] ?? '') === 'nu') ? 'class="active"' : '' ?>><span>ĐỒNG HỒ </span>NỮ</a>
            <a href="<?= e(url('index.php?cat=unisex')) ?>" <?= (($_GET['cat'] ?? '') === 'unisex') ? 'class="active"' : '' ?>>UNISEX</a>
            <a href="<?= e(url('account.php')) ?>" <?= ($currentPage === 'account.php') ? 'class="active"' : '' ?>>ĐƠN HÀNG</a>
        </nav>
    </div>
</header>
<main class="wrap page">
    <?php if ($successMessage): ?>
        <div class="notice success"><?= e($successMessage) ?></div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <div class="notice error"><?= e($errorMessage) ?></div>
    <?php endif; ?>
