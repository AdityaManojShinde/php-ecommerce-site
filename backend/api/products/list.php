<?php
/**
 * GET /api/products/list
 * List products with optional filters.
 *
 * Query params: category, brand, min_price, max_price, search, sort, page, limit
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();
requireMethod('GET');

$db = getDB();

// Parse query parameters
$category = $_GET['category'] ?? null;
$brand = $_GET['brand'] ?? null;
$minPrice = $_GET['min_price'] ?? null;
$maxPrice = $_GET['max_price'] ?? null;
$search = $_GET['search'] ?? null;
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(50, max(1, (int)($_GET['limit'] ?? 12)));
$offset = ($page - 1) * $limit;

// Build query
$where = [];
$params = [];

if ($category) {
    $where[] = '(c.slug = :category OR c.id = :category_id)';
    $params[':category'] = $category;
    $params[':category_id'] = $category;
}

if ($brand) {
    $where[] = 'LOWER(p.brand) = LOWER(:brand)';
    $params[':brand'] = $brand;
}

if ($minPrice && is_numeric($minPrice)) {
    $where[] = 'COALESCE(p.sale_price, p.price) >= :min_price';
    $params[':min_price'] = (float)$minPrice;
}

if ($maxPrice && is_numeric($maxPrice)) {
    $where[] = 'COALESCE(p.sale_price, p.price) <= :max_price';
    $params[':max_price'] = (float)$maxPrice;
}

if ($search) {
    $where[] = '(p.name LIKE :search OR p.brand LIKE :search2 OR p.description LIKE :search3)';
    $searchTerm = '%' . $search . '%';
    $params[':search'] = $searchTerm;
    $params[':search2'] = $searchTerm;
    $params[':search3'] = $searchTerm;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort options
$orderBy = match ($sort) {
    'price_asc' => 'COALESCE(p.sale_price, p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price, p.price) DESC',
    'name_asc' => 'p.name ASC',
    'name_desc' => 'p.name DESC',
    'oldest' => 'p.created_at ASC',
    default => 'p.created_at DESC', // newest
};

// Count total results
$countSql = "SELECT COUNT(*) as total FROM products p LEFT JOIN categories c ON p.category_id = c.id {$whereClause}";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['total'];

// Fetch products
$sql = "
    SELECT p.id, p.name, p.slug, p.brand, p.description, p.price, p.sale_price,
           p.image, p.stock, p.sizes, p.created_at,
           c.name as category_name, c.slug as category_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    {$whereClause}
    ORDER BY {$orderBy}
    LIMIT :limit OFFSET :offset
";

$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$products = $stmt->fetchAll();

// Parse sizes JSON and cast types
foreach ($products as &$product) {
    $product['id'] = (int)$product['id'];
    $product['price'] = (float)$product['price'];
    $product['sale_price'] = $product['sale_price'] !== null ? (float)$product['sale_price'] : null;
    $product['stock'] = (int)$product['stock'];
    $product['sizes'] = json_decode($product['sizes'], true) ?: [];
}
unset($product);

jsonResponse([
    'products' => $products,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'total_pages' => (int)ceil($total / $limit)
    ]
]);
