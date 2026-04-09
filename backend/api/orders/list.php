<?php
/**
 * GET /api/orders/list
 * List the authenticated user's orders.
 *
 * Headers: Authorization: Bearer <token>
 * Query params: status?, page?, limit?
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('GET');

$user = authenticate();
$db = getDB();

$status = $_GET['status'] ?? null;
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
$offset = ($page - 1) * $limit;

$where = 'WHERE o.user_id = :user_id';
$params = [':user_id' => $user['id']];

if ($status) {
    $validStatuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
    if (in_array($status, $validStatuses)) {
        $where .= ' AND o.status = :status';
        $params[':status'] = $status;
    }
}

// Count total orders
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM orders o {$where}");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['total'];

// Fetch orders
$sql = "
    SELECT o.id, o.total, o.status, o.payment_method, o.shipping_city, o.created_at,
           COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    {$where}
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$orders = $stmt->fetchAll();

foreach ($orders as &$order) {
    $order['id'] = (int)$order['id'];
    $order['total'] = (float)$order['total'];
    $order['item_count'] = (int)$order['item_count'];
}
unset($order);

jsonResponse([
    'orders' => $orders,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'total_pages' => (int)ceil($total / $limit)
    ]
]);
