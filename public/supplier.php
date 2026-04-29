<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['supplier']);

$user = current_user();

$supplierStmt = $pdo->prepare('SELECT * FROM suppliers WHERE userId = ?');
$supplierStmt->execute([$user['userId']]);
$supplier = $supplierStmt->fetch();

if (!$supplier) {
    set_flash('error', 'Supplier profile missing.');
    redirect('/logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $action = $_POST['action'] ?? 'add_product';

    if ($action === 'add_product') {
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? 'general';
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);

        if ($name !== '' && $price > 0) {
            $stmt = $pdo->prepare('INSERT INTO products (supplierId, name, category, price, stock) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$supplier['supplierId'], $name, $category, $price, $stock]);
            set_flash('success', 'Product added.');
        }
    }

    if ($action === 'update_product') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $category = $_POST['category'] ?? 'general';
        $price = (float) ($_POST['price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);

        $owned = $pdo->prepare('SELECT productId FROM products WHERE productId = ? AND supplierId = ?');
        $owned->execute([$productId, $supplier['supplierId']]);

        if ($owned->fetch() && $name !== '' && $price > 0 && $stock >= 0) {
            $update = $pdo->prepare('UPDATE products SET name = ?, category = ?, price = ?, stock = ? WHERE productId = ? AND supplierId = ?');
            $update->execute([$name, $category, $price, $stock, $productId, $supplier['supplierId']]);
            set_flash('success', 'Product updated.');
        } else {
            set_flash('error', 'Unable to update product. Check input values.');
        }
    }

    redirect('/supplier.php');
}

$productsStmt = $pdo->prepare('SELECT productId, name, category, price, stock, created_at FROM products WHERE supplierId = ? ORDER BY productId DESC');
$productsStmt->execute([$supplier['supplierId']]);
$products = $productsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Supplier Dashboard</h2>
    <p><strong>Company:</strong> <?= esc($supplier['companyName']) ?> | <strong>License:</strong> <?= esc($supplier['licenseNumber']) ?></p>
</section>

<section class="grid cards-2">
    <article class="card">
        <h3>Add Product</h3>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_product">
            <label>Name<input type="text" name="name" required></label>
            <label>Category
                <select name="category">
                    <option value="general">General</option>
                    <option value="equipment">Equipment</option>
                    <option value="seed">Seed</option>
                    <option value="fertilizer">Fertilizer</option>
                    <option value="pesticide">Pesticide</option>
                </select>
            </label>
            <label>Price<input type="number" step="0.01" name="price" required></label>
            <label>Stock<input type="number" name="stock" required></label>
            <button class="btn" type="submit">Add Product</button>
        </form>
    </article>

    <article class="card">
        <h3>Your Products</h3>
        <?php if (!$products): ?><p>No products yet.</p><?php endif; ?>
        <?php foreach ($products as $product): ?>
            <div class="list-item">
                <p><strong><?= esc($product['name']) ?></strong> (<?= esc($product['category']) ?>)</p>
                <p>Rs <?= number_format((float) $product['price'], 2) ?> | Stock: <?= (int) $product['stock'] ?></p>
                <form method="post" class="form-grid">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_product">
                    <input type="hidden" name="product_id" value="<?= (int) $product['productId'] ?>">
                    <label>Name<input type="text" name="name" value="<?= esc($product['name']) ?>" required></label>
                    <label>Category
                        <select name="category">
                            <option value="general" <?= $product['category'] === 'general' ? 'selected' : '' ?>>General</option>
                            <option value="equipment" <?= $product['category'] === 'equipment' ? 'selected' : '' ?>>Equipment</option>
                            <option value="seed" <?= $product['category'] === 'seed' ? 'selected' : '' ?>>Seed</option>
                            <option value="fertilizer" <?= $product['category'] === 'fertilizer' ? 'selected' : '' ?>>Fertilizer</option>
                            <option value="pesticide" <?= $product['category'] === 'pesticide' ? 'selected' : '' ?>>Pesticide</option>
                        </select>
                    </label>
                    <label>Price<input type="number" step="0.01" name="price" value="<?= esc((string) $product['price']) ?>" required></label>
                    <label>Stock<input type="number" min="0" name="stock" value="<?= (int) $product['stock'] ?>" required></label>
                    <button class="btn small" type="submit">Update Product</button>
                </form>
            </div>
        <?php endforeach; ?>
    </article>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
