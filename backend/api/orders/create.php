<?php
/**
 * POST /api/orders/create
 * Create an order from the user's cart.
 *
 * Headers: Authorization: Bearer <token>
 * Body: { shipping_address, shipping_city, shipping_state, shipping_zip, payment_method? }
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

// Validate shipping info
$error = validateRequired($input, ['shipping_address', 'shipping_city', 'shipping_state', 'shipping_zip']);
if ($error) {
    jsonError($error);
}

$shippingAddress = sanitizeString($input['shipping_address']);
$shippingCity = sanitizeString($input['shipping_city']);
$shippingState = sanitizeString($input['shipping_state']);
$shippingZip = sanitizeString($input['shipping_zip']);
$paymentMethod = $input['payment_method'] ?? 'cod';

$validPaymentMethods = ['cod', 'card', 'upi'];
if (!in_array($paymentMethod, $validPaymentMethods)) {
    jsonError('Invalid payment method. Allowed: ' . implode(', ', $validPaymentMethods));
}

$db = getDB();

// Get cart items
$stmt = $db->prepare('
    SELECT ci.*, p.name as product_name, p.price, p.sale_price, p.stock
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = :user_id
');
$stmt->execute([':user_id' => $user['id']]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    jsonError('Your cart is empty.');
}

// Validate stock for all items
foreach ($cartItems as $item) {
    if ((int)$item['quantity'] > (int)$item['stock']) {
        jsonError("Insufficient stock for \"{$item['product_name']}\". Available: {$item['stock']}");
    }
}

// Calculate total
$total = 0;
foreach ($cartItems as $item) {
    $effectivePrice = $item['sale_price'] !== null ? (float)$item['sale_price'] : (float)$item['price'];
    $total += $effectivePrice * (int)$item['quantity'];
}
$total = round($total, 2);

// Begin transaction
$db->beginTransaction();

try {
    // Create order
    $stmt = $db->prepare('
        INSERT INTO orders (user_id, total, status, shipping_address, shipping_city, shipping_state, shipping_zip, payment_method)
        VALUES (:user_id, :total, :status, :address, :city, :state, :zip, :payment)
    ');
    $stmt->execute([
        ':user_id' => $user['id'],
        ':total' => $total,
        ':status' => 'pending',
        ':address' => $shippingAddress,
        ':city' => $shippingCity,
        ':state' => $shippingState,
        ':zip' => $shippingZip,
        ':payment' => $paymentMethod
    ]);

    $orderId = $db->lastInsertId();

    // Create order items and reduce stock
    $insertItem = $db->prepare('
        INSERT INTO order_items (order_id, product_id, product_name, price, size, quantity)
        VALUES (:order_id, :product_id, :product_name, :price, :size, :quantity)
    ');

    $updateStock = $db->prepare('
        UPDATE products SET stock = stock - :qty WHERE id = :id
    ');

    foreach ($cartItems as $item) {
        $effectivePrice = $item['sale_price'] !== null ? (float)$item['sale_price'] : (float)$item['price'];

        $insertItem->execute([
            ':order_id' => $orderId,
            ':product_id' => $item['product_id'],
            ':product_name' => $item['product_name'],
            ':price' => $effectivePrice,
            ':size' => $item['size'],
            ':quantity' => $item['quantity']
        ]);

        $updateStock->execute([
            ':qty' => $item['quantity'],
            ':id' => $item['product_id']
        ]);
    }

    // Clear user's cart
    $db->prepare('DELETE FROM cart_items WHERE user_id = :user_id')
       ->execute([':user_id' => $user['id']]);

    $db->commit();

    jsonResponse([
        'message' => 'Order placed successfully.',
        'order' => [
            'id' => (int)$orderId,
            'total' => $total,
            'status' => 'pending',
            'payment_method' => $paymentMethod,
            'item_count' => count($cartItems)
        ]
    ], 201);

} catch (Exception $e) {
    $db->rollBack();
    jsonError('Failed to place order. Please try again.', 500);
}
