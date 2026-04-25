<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['buyer', 'farmer', 'admin']);

$supplierId = (int) ($_GET['id'] ?? 0);

if (!$supplierId) {
    set_flash('error', 'Supplier not found.');
    redirect('/products.php');
}

try {
    // Get supplier details
    $supplierStmt = $pdo->prepare('
        SELECT s.supplierId, s.userId, s.companyName, s.licenseNumber, 
               u.name, u.email, u.phone, u.created_at
        FROM suppliers s
        JOIN users u ON s.userId = u.userId
        WHERE s.supplierId = ?
    ');
    $supplierStmt->execute([$supplierId]);
    $supplier = $supplierStmt->fetch();

    if (!$supplier) {
        set_flash('error', 'Supplier not found.');
        redirect('/products.php');
    }

    // Get supplier's products
    $productsStmt = $pdo->prepare('
        SELECT productId, name, category, price, stock, created_at
        FROM products
        WHERE supplierId = ?
        ORDER BY created_at DESC
        LIMIT 20
    ');
    $productsStmt->execute([$supplierId]);
    $products = $productsStmt->fetchAll();

} catch (Exception $e) {
    set_flash('error', 'Error loading supplier details.');
    redirect('/products.php');
}

$page_title = $supplier['companyName'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <div class="supplier-header">
        <h2><?= esc($supplier['companyName']) ?></h2>
        <p class="muted">Managed by <strong><?= esc($supplier['name']) ?></strong></p>
        <p class="muted small">License: <?= esc($supplier['licenseNumber']) ?></p>
        <p class="muted small">Member since <?= date('M Y', strtotime($supplier['created_at'])) ?></p>
    </div>

    <div class="supplier-info">
        <div class="info-item">
            <strong>Email:</strong> <a href="mailto:<?= esc($supplier['email']) ?>"><?= esc($supplier['email']) ?></a>
        </div>
        <?php if ($supplier['phone']): ?>
            <div class="info-item">
                <strong>Phone:</strong> <?= esc($supplier['phone']) ?>
            </div>
        <?php endif; ?>
        <div class="info-item">
            <strong>Total Products:</strong> <?= count($products) ?>
        </div>
    </div>

    <?php if (current_user() && current_user()['userId'] !== $supplier['userId']): ?>
        <a href="<?= BASE_URL ?>/messages/send.php?recipientId=<?= (int) $supplier['userId'] ?>&supplierName=<?= urlencode($supplier['companyName']) ?>" class="btn">
            💬 Send Message
        </a>
    <?php endif; ?>
</section>

<section class="card">
    <h3>Products (<?= count($products) ?>)</h3>
    
    <?php if (!$products): ?>
        <p class="muted">No products available from this supplier.</p>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <h4><?= esc($product['name']) ?></h4>
                    <p class="muted small">Category: <?= esc($product['category']) ?></p>
                    <p class="muted small">Stock: <?= (int) $product['stock'] ?> units</p>
                    <p><strong>Rs <?= number_format((float) $product['price'], 2) ?></strong></p>
                    <form method="post" action="<?= BASE_URL ?>/cart.php" class="inline-form">
                        <input type="hidden" name="action" value="add_item">
                        <input type="hidden" name="product_id" value="<?= (int) $product['productId'] ?>">
                        <label>Qty: <input type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>" class="qty"></label>
                        <button class="btn small" type="submit">Add to Cart</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
