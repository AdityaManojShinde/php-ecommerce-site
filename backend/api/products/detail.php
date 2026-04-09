<?php
/**
 * GET /api/products/detail
 * Get a single product by ID or slug.
 *
 * Query params: id OR slug
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();
requireMethod('GET');

$id = $_GET['id'] ?? null;
$slug = $_GET['slug'] ?? null;

if (!$id && !$slug) {
    jsonError('Please provide a product id or slug.');
}

$db = getDB();

if ($id) {
    $stmt = $db->prepare('
        SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.id = :id
    ');
    $stmt->execute([':id' => $id]);
} else {
    $stmt = $db->prepare('
        SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.slug = :slug
    ');
    $stmt->execute([':slug' => $slug]);
}

$product = $stmt->fetch();

if (!$product) {
    jsonError('Product not found.', 404);
}

// Cast types
$product['id'] = (int)$product['id'];
$product['category_id'] = (int)$product['category_id'];
$product['price'] = (float)$product['price'];
$product['sale_price'] = $product['sale_price'] !== null ? (float)$product['sale_price'] : null;
$product['stock'] = (int)$product['stock'];
$product['sizes'] = json_decode($product['sizes'], true) ?: [];

jsonResponse(['product' => $product]);
