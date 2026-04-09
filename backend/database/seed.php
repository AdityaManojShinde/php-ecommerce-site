<?php
/**
 * seed.php - Populate the database with sample data.
 *
 * Usage: php seed.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/validate.php';

$db = getDB();

// Helper to insert a category and return its ID
function insertCategory(PDO $db, string $name, string $description = ''): int
{
    $slug = createSlug($name);
    $stmt = $db->prepare('
        INSERT INTO categories (name, slug, description)
        VALUES (:name, :slug, :description)
    ');
    $stmt->execute([
        ':name' => $name,
        ':slug' => $slug,
        ':description' => $description
    ]);
    return (int)$db->lastInsertId();
}

// Helper to insert a product
function insertProduct(PDO $db, int $categoryId, array $data): void
{
    $stmt = $db->prepare('
        INSERT INTO products (category_id, name, slug, brand, description, price, sale_price, image, stock, sizes)
        VALUES (:category_id, :name, :slug, :brand, :description, :price, :sale_price, :image, :stock, :sizes)
    ');
    $stmt->execute([
        ':category_id' => $categoryId,
        ':name' => $data['name'],
        ':slug' => createSlug($data['name']),
        ':brand' => $data['brand'],
        ':description' => $data['description'],
        ':price' => $data['price'],
        ':sale_price' => $data['sale_price'] ?? null,
        ':image' => $data['image'] ?? '',
        ':stock' => $data['stock'],
        ':sizes' => json_encode($data['sizes'] ?? [])
    ]);
}

// Insert categories
$categories = [
    ['Sneakers', 'Stylish everyday sneakers'],
    ['Running', 'Performance running shoes'],
    ['Formal', 'Elegant formal footwear'],
    ['Casual', 'Comfortable casual shoes']
];

$categoryIds = [];
foreach ($categories as $cat) {
    $categoryIds[$cat[0]] = insertCategory($db, $cat[0], $cat[1]);
}

// Sample products
$products = [
    // -- Sneakers --
    [
        'category' => 'Sneakers',
        'name' => 'Air Nova Runner',
        'brand' => 'FlyFoot',
        'description' => 'Lightweight sneaker with breathable mesh upper and foam midsole for all-day comfort.',
        'price' => 79.99,
        'sale_price' => 69.99,
        'image' => 'images/sneakers.png',
        'stock' => 120,
        'sizes' => ['6','7','8','9','10','11']
    ],
    [
        'category' => 'Sneakers',
        'name' => 'Street Edge High-Top',
        'brand' => 'UrbanKick',
        'description' => 'Bold high-top sneaker with padded ankle collar and rubber outsole.',
        'price' => 95.00,
        'sale_price' => null,
        'image' => 'images/sneakers.png',
        'stock' => 75,
        'sizes' => ['7','8','9','10','11','12']
    ],
    [
        'category' => 'Sneakers',
        'name' => 'Retro Wave Classic',
        'brand' => 'FlyFoot',
        'description' => 'Vintage-inspired sneaker with suede accents and classic gum sole.',
        'price' => 89.99,
        'sale_price' => 74.99,
        'image' => 'images/sneakers.png',
        'stock' => 60,
        'sizes' => ['6','7','8','9','10','11','12']
    ],
    // -- Running --
    [
        'category' => 'Running',
        'name' => 'SpeedStride Pro',
        'brand' => 'Velocity',
        'description' => 'High-performance running shoe with responsive cushioning and carbon-plate technology.',
        'price' => 129.00,
        'sale_price' => null,
        'image' => 'images/running_shoe.png',
        'stock' => 80,
        'sizes' => ['7','8','9','10','11','12']
    ],
    [
        'category' => 'Running',
        'name' => 'CloudBurst Trail',
        'brand' => 'Velocity',
        'description' => 'Trail running shoe with aggressive grip and waterproof upper.',
        'price' => 139.99,
        'sale_price' => 119.99,
        'image' => 'images/running_shoe.png',
        'stock' => 55,
        'sizes' => ['7','8','9','10','11']
    ],
    // -- Formal --
    [
        'category' => 'Formal',
        'name' => 'Classic Leather Oxford',
        'brand' => 'Elegance',
        'description' => 'Premium full-grain leather oxford for weddings and business occasions.',
        'price' => 149.99,
        'sale_price' => 129.99,
        'image' => 'images/formal.png',
        'stock' => 45,
        'sizes' => ['8','9','10','11','12','13']
    ],
    [
        'category' => 'Formal',
        'name' => 'Slim Derby Black',
        'brand' => 'Elegance',
        'description' => 'Sleek derby shoe with slim profile and polished finish.',
        'price' => 119.00,
        'sale_price' => null,
        'image' => 'images/formal.png',
        'stock' => 40,
        'sizes' => ['8','9','10','11','12']
    ],
    // -- Casual --
    [
        'category' => 'Casual',
        'name' => 'Comfy Slip-On',
        'brand' => 'RelaxFit',
        'description' => 'Easy slip-on casual shoes with memory foam insole for everyday comfort.',
        'price' => 59.50,
        'sale_price' => null,
        'image' => 'images/casual.png',
        'stock' => 200,
        'sizes' => ['5','6','7','8','9','10','11']
    ],
    [
        'category' => 'Casual',
        'name' => 'Canvas Breeze Low',
        'brand' => 'UrbanKick',
        'description' => 'Lightweight canvas shoe perfect for summer outings.',
        'price' => 45.00,
        'sale_price' => 39.99,
        'image' => 'images/casual.png',
        'stock' => 150,
        'sizes' => ['6','7','8','9','10','11']
    ],
    [
        'category' => 'Casual',
        'name' => 'Loafer Luxe Tan',
        'brand' => 'RelaxFit',
        'description' => 'Soft leather loafer in tan with hand-stitched details.',
        'price' => 85.00,
        'sale_price' => null,
        'image' => 'images/casual.png',
        'stock' => 65,
        'sizes' => ['7','8','9','10','11','12']
    ]
];

foreach ($products as $product) {
    $catId = $categoryIds[$product['category']];
    insertProduct($db, $catId, $product);
}

echo "Seed data inserted successfully.\n";
?>
