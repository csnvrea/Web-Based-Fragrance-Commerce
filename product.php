<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/Product.inc.php';
require_once __DIR__ . '/includes/functions.php';

$product_id = (int)($_GET['id'] ?? 0);
if ($product_id <= 0) redirect_to('/delina_store/shop.php');

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$product) redirect_to('/delina_store/shop.php');

remember_viewed_product($product_id);
$page_title = $product['name'];
$rating = product_rating_summary($conn, $product_id);

$review_stmt = mysqli_prepare($conn, "SELECT r.*, u.first_name, u.last_name, u.profile_image FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT 4");
mysqli_stmt_bind_param($review_stmt, "i", $product_id);
mysqli_stmt_execute($review_stmt);
$reviews = mysqli_stmt_get_result($review_stmt);

$related_stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE category = ? AND id <> ? ORDER BY id ASC LIMIT 3");
mysqli_stmt_bind_param($related_stmt, "si", $product['category'], $product_id);
mysqli_stmt_execute($related_stmt);
$related = mysqli_stmt_get_result($related_stmt);

$recent_ids = recently_viewed_ids($product_id);
$recent = false;
if ($recent_ids) {
    $placeholders = implode(',', array_fill(0, count($recent_ids), '?'));
    $types = str_repeat('i', count($recent_ids));
    $recent_stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id IN ($placeholders)");
    mysqli_stmt_bind_param($recent_stmt, $types, ...$recent_ids);
    mysqli_stmt_execute($recent_stmt);
    $recent = mysqli_stmt_get_result($recent_stmt);
}

$discount = (float)($product['discount_percent'] ?? 0);
$base_price = (float)$product['price'];
$final_price = $discount > 0 ? $base_price - ($base_price * $discount / 100) : $base_price;
$wishlisted = is_wishlisted($conn, $product_id);

include __DIR__ . '/includes/header.php';
?>
<div class="product-page">
    <nav class="breadcrumb-row product-breadcrumb" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a><span class="breadcrumb-sep">/</span>
        <a href="/delina_store/shop.php">Fragrances</a><span class="breadcrumb-sep">/</span>
        <span><?php echo e($product['name']); ?></span>
    </nav>

    <section class="product-hero-detail">
        <div class="product-gallery">
            <div class="product-gallery-bg" aria-hidden="true">Delina</div>
            <img src="/delina_store/uploads/<?php echo e($product['image']); ?>" alt="<?php echo e($product['name']); ?> fragrance bottle">
        </div>
        <div class="product-detail-copy">
            <p class="page-header-eyebrow">The Collection</p>
            <h1 class="page-header-title"><?php echo e($product['name']); ?></h1>
            <p class="product-detail-tagline"><?php echo e($product['tagline']); ?></p>
            <div class="rating-summary product-detail-rating">
                <?php echo render_stars((float)$rating['average']); ?>
                <span><?php echo number_format((float)$rating['average'], 1); ?> from <?php echo (int)$rating['total']; ?> reviews</span>
            </div>
            <p class="product-detail-description"><?php echo e($product['description']); ?></p>
            <div class="product-detail-price">
                <?php if ($discount > 0): ?><span class="old-price">&#8369;<?php echo number_format($base_price, 2); ?></span><?php endif; ?>
                <span class="current-price">&#8369;<?php echo number_format($final_price, 2); ?></span>
                <span>75ml Eau de Parfum</span>
            </div>
            <div class="product-actions">
                <form action="/delina_store/cart.php" method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                    <input type="hidden" name="action" value="add">
                    <button class="btn-primary-rose" type="submit" <?php echo (int)$product['stock'] <= 0 ? 'disabled' : ''; ?>>
                        <i class="fa-solid fa-bag-shopping"></i> <?php echo (int)$product['stock'] <= 0 ? 'Sold Out' : 'Add to Bag'; ?>
                    </button>
                </form>
                <form action="/delina_store/toggle_wishlist.php" method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                    <input type="hidden" name="return" value="/delina_store/product.php?id=<?php echo $product_id; ?>">
                    <button class="wishlist-pill <?php echo $wishlisted ? 'is-active' : ''; ?>" type="submit">
                        <i class="fa-<?php echo $wishlisted ? 'solid' : 'regular'; ?> fa-heart"></i>
                        <?php echo $wishlisted ? 'Saved' : 'Save'; ?>
                    </button>
                </form>
            </div>
            <div class="product-trust-row">
                <span><i class="fa-solid fa-truck"></i> Complimentary shipping</span>
                <span><i class="fa-solid fa-certificate"></i> Authentic sourcing</span>
                <span><i class="fa-solid fa-gift"></i> Gift-ready packaging</span>
            </div>
        </div>
    </section>

    <section class="reviews-section product-reviews">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Client Notes</div>
                <h2 class="section-title">What collectors are saying</h2>
            </div>
            <a class="section-link" href="/delina_store/reviews.php">Write a Review</a>
        </div>
        <div class="review-grid">
            <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
                <article class="review-card">
                    <?php echo render_stars((float)$review['rating']); ?>
                    <h3><?php echo e($review['title']); ?></h3>
                    <p><?php echo e($review['body']); ?></p>
                    <footer class="review-author">
                        <span class="avatar-chip" aria-hidden="true">
                            <?php $review_avatar = profile_image_url($review); ?>
                            <?php echo $review_avatar ? '<img src="' . e($review_avatar) . '" alt="">' : e(user_initials($review)); ?>
                        </span>
                        <span><?php echo e($review['first_name']); ?></span>
                    </footer>
                </article>
            <?php endwhile; ?>
        </div>
    </section>

    <?php if (mysqli_num_rows($related) > 0): ?>
    <section class="recommendation-section">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Complete the Ritual</div>
                <h2 class="section-title">Related fragrances</h2>
            </div>
        </div>
        <div class="mini-product-row">
            <?php while ($item = mysqli_fetch_assoc($related)): ?>
                <a class="mini-product" href="/delina_store/product.php?id=<?php echo (int)$item['id']; ?>">
                    <img src="/delina_store/uploads/<?php echo e($item['image']); ?>" alt="<?php echo e($item['name']); ?>">
                    <span><?php echo e($item['name']); ?></span>
                </a>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
    <section class="recommendation-section">
        <div class="section-header">
            <div>
                <div class="section-eyebrow">Recently Viewed</div>
                <h2 class="section-title">Return to your edit</h2>
            </div>
        </div>
        <div class="mini-product-row">
            <?php while ($item = mysqli_fetch_assoc($recent)): ?>
                <a class="mini-product" href="/delina_store/product.php?id=<?php echo (int)$item['id']; ?>">
                    <img src="/delina_store/uploads/<?php echo e($item['image']); ?>" alt="<?php echo e($item['name']); ?>">
                    <span><?php echo e($item['name']); ?></span>
                </a>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
