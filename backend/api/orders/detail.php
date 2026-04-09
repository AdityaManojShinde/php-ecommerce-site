<?php
/**
 * GET /api/orders/detail
 * Get details of a specific order.
 *
 * Headers: Authorization: Bearer <token>
 * Query params: id
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('GET');

$user = authenticate();

$orderId = $_GET['id'] ?? null;

if (!$orderId) {
    jsonError('Order ID is required.');
}

$db = getDB();

// Fetch order (ensure it belongs to the user)
$stmt = $db->prepare('
    SELECT * FROM orders WHERE id = :id AND user_id = :user_id
');
$stmt->execute([':id' => $orderId, ':user_id' => $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    jsonError('Order not found.', 404);
}

// Cast types
$order['id'] = (int)$order['id'];
$order['user_id'] = (int)$order['user_id'];
$order['total'] = (float)$order['total'];

// Fetch order items
$stmt = $db->prepare('
    SELECT oi.*, p.image, p.slug
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = :order_id
');
$stmt->execute([':order_id' => $orderId]);
$items = $stmt->fetchAll();

foreach ($items as &$item) {
    $item['id'] = (int)$item['id'];
    $item['order_id'] = (int)$item['order_id'];
    $item['product_id'] = (int)$item['product_id'];
    $item['price'] = (float)$item['price'];
    $item['quantity'] = (int)$item['quantity'];
    $item['line_total'] = round($item['price'] * $item['quantity'], 2);
}
unset($item);

$order['items'] = $items;

jsonResponse(['order' => $order]);
