<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/init.php';

$user = current_user();
$count = 0;

if ($user && in_array($user['role'], ['buyer', 'farmer'], true)) {
    try {
        // Get or create cart
        $cartStmt = $pdo->prepare('SELECT cartId FROM carts WHERE buyerId = ? ORDER BY cartId DESC LIMIT 1');
        $cartStmt->execute([$user['userId']]);
        $cart = $cartStmt->fetch();

        if ($cart) {
            $cartId = (int) $cart['cartId'];
            // Count items in cart
            $countStmt = $pdo->prepare('SELECT COUNT(*) as item_count FROM cart_items WHERE cartId = ?');
            $countStmt->execute([$cartId]);
            $result = $countStmt->fetch();
            $count = (int) ($result['item_count'] ?? 0);
        }
    } catch (Exception $e) {
        // Silently fail
    }
}

echo json_encode(['ok' => true, 'count' => $count]);
?>