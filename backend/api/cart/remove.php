<?php
/**
 * DELETE /api/cart/remove
 * Remove an item from the cart.
 *
 * Headers: Authorization: Bearer <token>
 * Body: { cart_item_id }
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validate.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('DELETE');

$user = authenticate();
$input = getJsonInput();

$error = validateRequired($input, ['cart_item_id']);
if ($error) {
    jsonError($error);
}

$cartItemId = (int)$input['cart_item_id'];

$db = getDB();

// Verify cart item belongs to user
$stmt = $db->prepare('SELECT id FROM cart_items WHERE id = :id AND user_id = :user_id');
$stmt->execute([':id' => $cartItemId, ':user_id' => $user['id']]);

if (!$stmt->fetch()) {
    jsonError('Cart item not found.', 404);
}

$db->prepare('DELETE FROM cart_items WHERE id = :id')->execute([':id' => $cartItemId]);

jsonResponse(['message' => 'Item removed from cart.']);
