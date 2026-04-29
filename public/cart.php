<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['buyer', 'farmer']);

$user = current_user();

$cartStmt = $pdo->prepare('SELECT cartId FROM carts WHERE buyerId = ? ORDER BY cartId DESC LIMIT 1');
$cartStmt->execute([$user['userId']]);
$cart = $cartStmt->fetch();

$cartId = $cart ? (int) $cart['cartId'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cartId > 0) {
    require_csrf_token();
    $action = $_POST['action'] ?? '';

    if ($action === 'remove_item') {
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND cartId = ?');
        $stmt->execute([$itemId, $cartId]);
        set_flash('success', 'Item removed from cart.');
    }

    if ($action === 'checkout') {
        $itemsStmt = $pdo->prepare('SELECT ci.productId, ci.quantity, p.price, p.stock FROM cart_items ci JOIN products p ON ci.productId = p.productId WHERE ci.cartId = ?');
        $itemsStmt->execute([$cartId]);
        $items = $itemsStmt->fetchAll();

        if ($items) {
            $pdo->beginTransaction();
            try {
                $total = 0;
                foreach ($items as $item) {
                    if ((int) $item['stock'] < (int) $item['quantity']) {
                        throw new RuntimeException('Insufficient stock for one or more products.');
                    }
                    $total += (float) $item['price'] * (int) $item['quantity'];
                }

                $orderStmt = $pdo->prepare('INSERT INTO orders (buyerId, status, totalAmount) VALUES (?, ?, ?)');
                $orderStmt->execute([$user['userId'], 'pending', $total]);
                $orderId = (int) $pdo->lastInsertId();

                $itemInsert = $pdo->prepare('INSERT INTO order_items (orderId, productId, quantity, unitPrice) VALUES (?, ?, ?, ?)');
                $stockUpdate = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE productId = ?');

                foreach ($items as $item) {
                    $itemInsert->execute([$orderId, $item['productId'], $item['quantity'], $item['price']]);
                    $stockUpdate->execute([$item['quantity'], $item['productId']]);
                }

                $paymentStmt = $pdo->prepare('INSERT INTO payments (orderId, method, amount, status) VALUES (?, ?, ?, ?)');
                $paymentStmt->execute([$orderId, 'cash_on_delivery', $total, 'pending']);

                $deliveryAddress = trim($_POST['address'] ?? 'Local Pickup');
                $deliveryStmt = $pdo->prepare('INSERT INTO deliveries (orderId, address, deliveryStatus, expectedDate) VALUES (?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 7 DAY))');
                $deliveryStmt->execute([$orderId, $deliveryAddress, 'pending']);

                $clearStmt = $pdo->prepare('DELETE FROM cart_items WHERE cartId = ?');
                $clearStmt->execute([$cartId]);

                $pdo->commit();
                set_flash('success', 'Checkout complete. Order placed successfully.');
                redirect('/orders.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('error', 'Checkout failed: ' . $e->getMessage());
            }
        }
    }

    redirect('/cart.php');
}

$items = [];
$total = 0;
if ($cartId > 0) {
    $itemsStmt = $pdo->prepare('SELECT ci.id, p.name, p.price, ci.quantity FROM cart_items ci JOIN products p ON ci.productId = p.productId WHERE ci.cartId = ? ORDER BY ci.id DESC');
    $itemsStmt->execute([$cartId]);
    $items = $itemsStmt->fetchAll();
    foreach ($items as $item) {
        $total += (float) $item['price'] * (int) $item['quantity'];
    }

    $updateTotal = $pdo->prepare('UPDATE carts SET totalPrice = ? WHERE cartId = ?');
    $updateTotal->execute([$total, $cartId]);
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Your Cart</h2>
    <p>Review items and checkout.</p>
</section>

<section class="card table-wrap">
    <table>
        <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$items): ?>
            <tr><td colspan="5">Cart is empty.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= esc($item['name']) ?></td>
                <td>Rs <?= number_format((float) $item['price'], 2) ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td>Rs <?= number_format((float) $item['price'] * (int) $item['quantity'], 2) ?></td>
                <td>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_item">
                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                        <button class="btn small danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <h3>Total: Rs <?= number_format($total, 2) ?></h3>
    <?php if ($items): ?>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="checkout">
            <label>Delivery Address<input type="text" name="address" required></label>
            <button class="btn" type="submit">Checkout</button>
        </form>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
