<?php
/**
 * GET /api/products/categories
 * List all product categories.
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();
requireMethod('GET');

$db = getDB();

$stmt = $db->query('
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
');

$categories = $stmt->fetchAll();

foreach ($categories as &$cat) {
    $cat['id'] = (int)$cat['id'];
    $cat['product_count'] = (int)$cat['product_count'];
}
unset($cat);

jsonResponse(['categories' => $categories]);
