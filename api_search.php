<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$allowed_categories = ['', 'eau-de-parfum', 'eau-de-toilette', 'gift-set'];
if (!in_array($category, $allowed_categories, true)) {
    $category = '';
}

if ($category !== '' && $search !== '') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE category = ? AND (name LIKE ? OR tagline LIKE ? OR description LIKE ?) ORDER BY id ASC");
    $like = '%' . $search . '%';
    mysqli_stmt_bind_param($stmt, "ssss", $category, $like, $like, $like);
} elseif ($category !== '') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE category = ? ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, "s", $category);
} elseif ($search !== '') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE name LIKE ? OR tagline LIKE ? OR description LIKE ? ORDER BY id ASC");
    $like = '%' . $search . '%';
    mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
} else {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products ORDER BY id ASC");
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $discount = (float)($row['discount_percent'] ?? 0);
    $price = (float)$row['price'];
    $final = $discount > 0 ? $price - ($price * $discount / 100) : $price;
    $rating = product_rating_summary($conn, (int)$row['id']);
    $products[] = [
        'id' => (int)$row['id'],
        'name' => $row['name'],
        'tagline' => $row['tagline'],
        'description' => $row['description'],
        'price' => number_format($final, 2),
        'original_price' => number_format($price, 2),
        'discount' => $discount,
        'stock' => (int)$row['stock'],
        'image' => $row['image'],
        'rating_average' => $rating['average'],
        'rating_total' => $rating['total'],
    ];
}

echo json_encode(['ok' => true, 'count' => count($products), 'products' => $products]);

