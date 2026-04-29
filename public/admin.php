<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    require_csrf_token();
    $orderId = (int) $_POST['order_id'];
    $status = $_POST['status'];
    if (in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE orderId = ?');
        $stmt->execute([$status, $orderId]);
        set_flash('success', 'Order status updated.');
    }
    redirect('/admin.php');
}

$users = $pdo->query('SELECT userId, name, email, role, created_at FROM users ORDER BY userId DESC')->fetchAll();
$products = $pdo->query('SELECT p.productId, p.name, p.category, p.price, p.stock, u.name AS supplierName FROM products p JOIN suppliers s ON p.supplierId = s.supplierId JOIN users u ON s.userId = u.userId ORDER BY p.productId DESC')->fetchAll();
$orders = $pdo->query('SELECT o.orderId, u.name AS buyerName, o.totalAmount, o.status, o.created_at FROM orders o JOIN users u ON o.buyerId = u.userId ORDER BY o.orderId DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>Admin Dashboard</h2>
    <p>Manage platform users, products, and orders.</p>
</section>

<section class="card table-wrap">
    <h3>Users</h3>
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int) $u['userId'] ?></td>
                <td><?= esc($u['name']) ?></td>
                <td><?= esc($u['email']) ?></td>
                <td><?= esc($u['role']) ?></td>
                <td><?= esc($u['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="card table-wrap">
    <h3>Products</h3>
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Supplier</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= (int) $p['productId'] ?></td>
                <td><?= esc($p['name']) ?></td>
                <td><?= esc($p['category']) ?></td>
                <td>Rs <?= number_format((float) $p['price'], 2) ?></td>
                <td><?= (int) $p['stock'] ?></td>
                <td><?= esc($p['supplierName']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="card table-wrap">
    <h3>Orders</h3>
    <table>
        <thead><tr><th>ID</th><th>Buyer</th><th>Total</th><th>Status</th><th>Date</th><th>Update</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= (int) $o['orderId'] ?></td>
                <td><?= esc($o['buyerName']) ?></td>
                <td>Rs <?= number_format((float) $o['totalAmount'], 2) ?></td>
                <td><?= esc($o['status']) ?></td>
                <td><?= esc($o['created_at']) ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int) $o['orderId'] ?>">
                        <select name="status">
                            <option value="pending">pending</option>
                            <option value="processing">processing</option>
                            <option value="shipped">shipped</option>
                            <option value="delivered">delivered</option>
                            <option value="cancelled">cancelled</option>
                        </select>
                        <button class="btn small" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
