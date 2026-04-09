<?php
/**
 * POST /api/cart/add
 * Add an item to the cart.
 *
 * Headers: Authorization: Bearer <token>
 * Body: { product_id, size, quantity? }
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validate.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('POST');

$user = authenticate();
$input = getJsonInput();

// Validate required fields
$error = validateRequired($input, ['product_id', 'size']);
if ($error) {
    jsonError($error);
}

$productId = (int)$input['product_id'];
$size = sanitizeString($input['size']);
$quantity = max(1, (int)($input['quantity'] ?? 1));

$db = getDB();

// Check product exists and is in stock
$stmt = $db->prepare('SELECT id, stock, sizes FROM products WHERE id = :id');
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    jsonError('Product not found.', 404);
}

if ((int)$product['stock'] < $quantity) {
    jsonError('Insufficient stock. Only ' . $product['stock'] . ' items available.');
}

// Validate size is available
$availableSizes = json_decode($product['sizes'], true) ?: [];
if (!empty($availableSizes) && !in_array($size, $availableSizes)) {
    jsonError('Size "' . $size . '" is not available for this product.');
}

// Check if item already in cart (same product + size)
$stmt = $db->prepare('
    SELECT id, quantity FROM cart_items
    WHERE user_id = :user_id AND product_id = :product_id AND size = :size
');
$stmt->execute([
    ':user_id' => $user['id'],
    ':product_id' => $productId,
    ':size' => $size
]);
$existing = $stmt->fetch();

if ($existing) {
    // Update quantity
    $newQuantity = (int)$existing['quantity'] + $quantity;
    if ($newQuantity > (int)$product['stock']) {
        jsonError('Cannot add more items. Stock limit: ' . $product['stock']);
    }

    $stmt = $db->prepare('UPDATE cart_items SET quantity = :qty WHERE id = :id');
    $stmt->execute([':qty' => $newQuantity, ':id' => $existing['id']]);

    jsonResponse(['message' => 'Cart updated.', 'cart_item_id' => (int)$existing['id'], 'quantity' => $newQuantity]);
} else {
    // Insert new item
    $stmt = $db->prepare('
        INSERT INTO cart_items (user_id, product_id, size, quantity)
        VALUES (:user_id, :product_id, :size, :quantity)
    ');
    $stmt->execute([
        ':user_id' => $user['id'],
        ':product_id' => $productId,
        ':size' => $size,
        ':quantity' => $quantity
    ]);

    jsonResponse(['message' => 'Item added to cart.', 'cart_item_id' => (int)$db->lastInsertId(), 'quantity' => $quantity], 201);
}
