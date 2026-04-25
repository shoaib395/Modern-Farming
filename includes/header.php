<?php
require_once __DIR__ . '/../config/init.php';
$user = current_user();
$flash = get_flash();
$bodyClass = trim(($bodyClass ?? '') . ' ' . (($pageClass ?? '') ?: ''));
$mainClass = trim(($mainClass ?? '') . ' ' . (($contentClass ?? '') ?: ''));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modern Farming</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../public/css/style.css') ?>">
</head>
<body class="<?= esc(trim($bodyClass)) ?>">
<header class="topbar">
    <div class="container row between center topbar-main">
        <a class="brand" href="<?= BASE_URL ?>/index.php">🌾 ModernFarming</a>
        
        <form method="get" action="<?= BASE_URL ?>/search.php" class="search-bar">
            <input type="text" name="q" placeholder="Search products, farmers, topics..." class="search-input" autocomplete="off" minlength="2" required>
            <button type="submit" name="mode" value="search" class="btn-icon search-btn" title="Search">🔍</button>
            <button type="submit" name="mode" value="ai" class="btn-icon search-ai-btn" title="Ask AI">AI</button>
        </form>

        <nav class="nav icons-nav">
            <a href="<?= BASE_URL ?>/index.php" class="nav-icon-with-label" title="Home">
                <span class="icon">🏠</span>
                <span class="label">Home</span>
            </a>
            <?php if ($user): ?>
                <a href="<?= BASE_URL ?>/dashboard.php" class="nav-icon-with-label" title="Dashboard">
                    <span class="icon">📊</span>
                    <span class="label">Dashboard</span>
                </a>
                <a href="<?= BASE_URL ?>/products.php" class="nav-icon-with-label" title="Products">
                    <span class="icon">🛒</span>
                    <span class="label">Products</span>
                </a>
                <a href="<?= BASE_URL ?>/forum.php" class="nav-icon-with-label" title="Forum">
                    <span class="icon">💬</span>
                    <span class="label">Forum</span>
                </a>
                <a href="<?= BASE_URL ?>/orders.php" class="nav-icon-with-label" title="Orders">
                    <span class="icon">📦</span>
                    <span class="label">Orders</span>
                </a>
                <a href="<?= BASE_URL ?>/messages/inbox.php" class="nav-icon-with-label" title="Messages" id="messagesIcon">
                    <span class="icon">💌</span>
                    <span class="label">Messages</span>
                </a>
                <?php if (in_array($user['role'], ['buyer', 'farmer'], true)): ?>
                    <a href="<?= BASE_URL ?>/cart.php" class="nav-icon-with-label cart-icon" title="Cart" id="cartIcon">
                        <span class="icon">🛍️</span>
                        <span class="label">Cart</span>
                        <span class="cart-badge" id="cartBadge"></span>
                    </a>
                <?php endif; ?>
                <div class="dropdown">
                    <button class="nav-icon-with-label dropdown-toggle" title="Menu">
                        <span class="icon">👤</span>
                        <span class="label">Menu</span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="<?= BASE_URL ?>/dashboard.php">My Dashboard</a>
                        <a href="<?= BASE_URL ?>/orders.php">My Orders</a>
                        <a href="<?= BASE_URL ?>/forum.php">Forum</a>
                        <a href="<?= BASE_URL ?>/logout.php">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn small">Login</a>
                <a class="btn small primary" href="<?= BASE_URL ?>/signup.php">Sign Up</a>
            <?php endif; ?>
        </nav>

        <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Menu">☰</button>
    </div>
    <div class="container weather-row">
        <section class="weather-widget" data-weather-widget data-endpoint="<?= BASE_URL ?>/weather_api.php">
            <form class="weather-form" data-weather-form>
                <label for="weatherCity" class="weather-label">Weather</label>
                <input id="weatherCity" name="city" type="text" value="Lahore" placeholder="Enter city" maxlength="80" data-weather-city>
                <button class="btn small" type="submit">Check</button>
            </form>
            <div class="weather-result" data-weather-result>Loading current weather...</div>
        </section>
    </div>
</header>
<main class="container <?= esc(trim($mainClass)) ?>">
    <?php if ($flash): ?>
        <div class="flash <?= esc($flash['type']) ?>"><?= esc($flash['message']) ?></div>
    <?php endif; ?>
