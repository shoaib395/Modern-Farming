<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($user['role'], ['buyer', 'farmer'], true) && isset($_POST['product_id'])) {
    require_csrf_token();
    $productId = (int) $_POST['product_id'];
    $qty = max(1, (int) ($_POST['quantity'] ?? 1));

    $check = $pdo->prepare('SELECT productId, stock FROM products WHERE productId = ?');
    $check->execute([$productId]);
    $product = $check->fetch();

    if ($product && (int) $product['stock'] >= $qty) {
        $cartStmt = $pdo->prepare('SELECT cartId FROM carts WHERE buyerId = ? ORDER BY cartId DESC LIMIT 1');
        $cartStmt->execute([$user['userId']]);
        $cart = $cartStmt->fetch();

        if (!$cart) {
            $createCart = $pdo->prepare('INSERT INTO carts (buyerId, totalPrice) VALUES (?, 0)');
            $createCart->execute([$user['userId']]);
            $cartId = (int) $pdo->lastInsertId();
        } else {
            $cartId = (int) $cart['cartId'];
        }

        $upsert = $pdo->prepare('INSERT INTO cart_items (cartId, productId, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)');
        $upsert->execute([$cartId, $productId, $qty]);
        set_flash('success', 'Product added to cart.');
    } else {
        set_flash('error', 'Product is unavailable or insufficient stock.');
    }

    redirect('/products.php');
}

$products = $pdo->query('SELECT p.productId, p.name, p.category, p.price, p.stock, u.name AS supplierName FROM products p JOIN suppliers s ON p.supplierId = s.supplierId JOIN users u ON s.userId = u.userId ORDER BY p.productId DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Products Marketplace</h2>
    <p>Browse farm products from registered suppliers.</p>
</section>

<section class="grid cards-3">
    <?php foreach ($products as $product): ?>
        <article class="card">
            <h3><?= esc($product['name']) ?></h3>
            <p>Category: <?= esc($product['category']) ?></p>
            <p>Supplier: <?= esc($product['supplierName']) ?></p>
            <p><strong>Rs <?= number_format((float) $product['price'], 2) ?></strong></p>
            <p>Stock: <?= (int) $product['stock'] ?></p>
            <?php if (in_array($user['role'], ['buyer', 'farmer'], true)): ?>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['productId'] ?>">
                    <input type="number" name="quantity" min="1" value="1" class="qty">
                    <button class="btn small" type="submit">Add to Cart</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
