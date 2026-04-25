<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['buyer']);

$user = current_user();

$countCart = $pdo->prepare('SELECT COUNT(*) AS c FROM carts WHERE buyerId = ?');
$countCart->execute([$user['userId']]);
$cartCount = (int) ($countCart->fetch()['c'] ?? 0);

$countOrders = $pdo->prepare('SELECT COUNT(*) AS c FROM orders WHERE buyerId = ?');
$countOrders->execute([$user['userId']]);
$orderCount = (int) ($countOrders->fetch()['c'] ?? 0);

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Buyer Dashboard</h2>
    <p>Welcome <?= esc($user['name']) ?>. Browse products, manage cart, and track orders.</p>
</section>
<section class="grid cards-2">
    <article class="card">
        <h3>Cart</h3>
        <p>Active carts: <?= $cartCount ?></p>
        <a class="btn" href="<?= BASE_URL ?>/cart.php">Open Cart</a>
    </article>
    <article class="card">
        <h3>Orders</h3>
        <p>Total orders: <?= $orderCount ?></p>
        <a class="btn" href="<?= BASE_URL ?>/orders.php">View Orders</a>
    </article>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
