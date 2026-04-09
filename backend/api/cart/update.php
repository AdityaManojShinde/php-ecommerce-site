<?php
/**
 * PUT /api/cart/update
 * Update quantity of a cart item.
 *
 * Headers: Authorization: Bearer <token>
 * Body: { cart_item_id, quantity }
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validate.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('PUT');

$user = authenticate();
$input = getJsonInput();

$error = validateRequired($input, ['cart_item_id', 'quantity']);
if ($error) {
    jsonError($error);
}

$cartItemId = (int)$input['cart_item_id'];
$quantity = (int)$input['quantity'];

if ($quantity < 1) {
    jsonError('Quantity must be at least 1. Use the remove endpoint to delete items.');
}

$db = getDB();

// Verify cart item belongs to user
$stmt = $db->prepare('
    SELECT ci.id, ci.product_id, p.stock
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.id = :id AND ci.user_id = :user_id
');
$stmt->execute([':id' => $cartItemId, ':user_id' => $user['id']]);
$item = $stmt->fetch();

if (!$item) {
    jsonError('Cart item not found.', 404);
}

if ($quantity > (int)$item['stock']) {
    jsonError('Insufficient stock. Only ' . $item['stock'] . ' items available.');
}

$stmt = $db->prepare('UPDATE cart_items SET quantity = :qty WHERE id = :id');
$stmt->execute([':qty' => $quantity, ':id' => $cartItemId]);

jsonResponse(['message' => 'Cart item updated.', 'cart_item_id' => $cartItemId, 'quantity' => $quantity]);
