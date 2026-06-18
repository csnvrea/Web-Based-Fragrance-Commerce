<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$product_id = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
$return = $_POST['return'] ?? $_SERVER['HTTP_REFERER'] ?? '/delina_store/shop.php';
if ($product_id <= 0) {
    redirect_to('/delina_store/shop.php');
}

if (is_logged_in()) {
    $uid = current_user_id();
    if (is_wishlisted($conn, $product_id)) {
        $stmt = mysqli_prepare($conn, "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $uid, $product_id);
        mysqli_stmt_execute($stmt);
        flash_set('info', 'Removed from your wishlist.');
    } else {
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ii", $uid, $product_id);
        mysqli_stmt_execute($stmt);
        flash_set('success', 'Saved to your wishlist.');
    }
} else {
    $_SESSION['wishlist'] = $_SESSION['wishlist'] ?? [];
    if (in_array($product_id, $_SESSION['wishlist'], true)) {
        $_SESSION['wishlist'] = array_values(array_diff($_SESSION['wishlist'], [$product_id]));
        flash_set('info', 'Removed from your wishlist.');
    } else {
        $_SESSION['wishlist'][] = $product_id;
        $_SESSION['wishlist'] = array_values(array_unique(array_map('intval', $_SESSION['wishlist'])));
        flash_set('success', 'Saved to your wishlist.');
    }
}

redirect_to($return);

