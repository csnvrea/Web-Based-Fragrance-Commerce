<?php
$page_title = 'Wishlist';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/Product.inc.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $uid = current_user_id();
    $stmt = mysqli_prepare($conn, "SELECT p.* FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ? ORDER BY w.created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $ids = $_SESSION['wishlist'] ?? [];
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id IN ($placeholders)");
        mysqli_stmt_bind_param($stmt, $types, ...$ids);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = false;
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="inner-page">
<div class="inner-page-wrap">
    <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a><span class="breadcrumb-sep">/</span><span>Wishlist</span>
    </nav>
    <div class="page-header reveal">
        <p class="page-header-eyebrow">Your Edit</p>
        <h1 class="page-header-title">Wishlist</h1>
        <p class="page-header-sub">A private curation of the fragrances you want to return to.</p>
    </div>
    <?php if (!$result || mysqli_num_rows($result) === 0): ?>
        <div class="cart-empty glass-card">
            <p class="cart-empty-title">Your wishlist is empty.</p>
            <a href="/delina_store/shop.php" class="btn-primary-rose">Discover Fragrances</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pcard compact-product-card">
                        <div class="pcard-visual">
                            <a href="/delina_store/product.php?id=<?php echo (int)$row['id']; ?>">
                                <img src="/delina_store/uploads/<?php echo e($row['image']); ?>" alt="<?php echo e($row['name']); ?>">
                            </a>
                        </div>
                        <h2 class="pcard-name"><a href="/delina_store/product.php?id=<?php echo (int)$row['id']; ?>"><?php echo e($row['name']); ?></a></h2>
                        <div class="pcard-tagline"><?php echo e($row['tagline']); ?></div>
                        <div class="pcard-footer">
                            <span class="current-price">&#8369;<?php echo number_format((float)$row['price'], 2); ?></span>
                            <form action="/delina_store/toggle_wishlist.php" method="POST">
                                <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                                <input type="hidden" name="return" value="/delina_store/wishlist.php">
                                <button class="wishlist-btn is-active" type="submit" aria-label="Remove from wishlist"><i class="fa-solid fa-heart"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

