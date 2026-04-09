<?php
/**
 * GET /api/cart/list
 * Get the authenticated user's cart items.
 *
 * Headers: Authorization: Bearer <token>
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('GET');

$user = authenticate();
$db = getDB();

$stmt = $db->prepare('
    SELECT ci.id, ci.product_id, ci.size, ci.quantity, ci.created_at,
           p.name, p.slug, p.brand, p.price, p.sale_price, p.image, p.stock
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = :user_id
    ORDER BY ci.created_at DESC
');
$stmt->execute([':user_id' => $user['id']]);
$items = $stmt->fetchAll();

$cartTotal = 0;

foreach ($items as &$item) {
    $item['id'] = (int)$item['id'];
    $item['product_id'] = (int)$item['product_id'];
    $item['quantity'] = (int)$item['quantity'];
    $item['price'] = (float)$item['price'];
    $item['sale_price'] = $item['sale_price'] !== null ? (float)$item['sale_price'] : null;
    $item['stock'] = (int)$item['stock'];

    $effectivePrice = $item['sale_price'] ?? $item['price'];
    $item['line_total'] = round($effectivePrice * $item['quantity'], 2);
    $cartTotal += $item['line_total'];
}
unset($item);

jsonResponse([
    'items' => $items,
    'cart_total' => round($cartTotal, 2),
    'item_count' => count($items)
]);
