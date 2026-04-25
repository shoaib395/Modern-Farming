<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();

if (in_array($user['role'], ['buyer', 'farmer'], true)) {
    $stmt = $pdo->prepare('SELECT o.orderId, o.totalAmount, o.status, o.created_at, d.deliveryStatus, d.expectedDate FROM orders o LEFT JOIN deliveries d ON o.orderId = d.orderId WHERE o.buyerId = ? ORDER BY o.orderId DESC');
    $stmt->execute([$user['userId']]);
    $orders = $stmt->fetchAll();
} else {
    $orders = $pdo->query('SELECT o.orderId, o.totalAmount, o.status, o.created_at, u.name AS buyerName, d.deliveryStatus, d.expectedDate FROM orders o JOIN users u ON o.buyerId = u.userId LEFT JOIN deliveries d ON o.orderId = d.orderId ORDER BY o.orderId DESC')->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Orders</h2>
    <p>Track order progress and delivery details.</p>
</section>

<section class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <?php if (!in_array($user['role'], ['buyer', 'farmer'], true)): ?><th>Buyer</th><?php endif; ?>
                <th>Total</th>
                <th>Status</th>
                <th>Delivery</th>
                <th>Expected Date</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="7">No orders found.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?= (int) $order['orderId'] ?></td>
                    <?php if (!in_array($user['role'], ['buyer', 'farmer'], true)): ?><td><?= esc($order['buyerName']) ?></td><?php endif; ?>
                    <td>Rs <?= number_format((float) $order['totalAmount'], 2) ?></td>
                    <td><?= esc($order['status']) ?></td>
                    <td><?= esc($order['deliveryStatus'] ?? '-') ?></td>
                    <td><?= esc($order['expectedDate'] ?? '-') ?></td>
                    <td><?= esc($order['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
