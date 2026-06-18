<?php
$page_title = 'Reviews';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$success = '';

if (isset($_POST['submit_review'])) {
    if (!is_logged_in()) {
        redirect_to('/delina_store/login.php');
    }
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security check failed. Please try again.';
    }
    $product_id = (int)($_POST['product_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $body = trim($_POST['body'] ?? '');
    if ($product_id <= 0) $errors[] = 'Choose a fragrance.';
    if ($rating < 1 || $rating > 5) $errors[] = 'Choose a rating from 1 to 5.';
    if ($title === '') $errors[] = 'Review title is required.';
    if (strlen($body) < 12) $errors[] = 'Review should be at least 12 characters.';

    if (!$errors) {
        $uid = current_user_id();
        $stmt = mysqli_prepare($conn, "INSERT INTO reviews (user_id, product_id, rating, title, body, status) VALUES (?, ?, ?, ?, ?, 'approved') ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title), body = VALUES(body), status = 'approved', updated_at = NOW()");
        mysqli_stmt_bind_param($stmt, "iiiss", $uid, $product_id, $rating, $title, $body);
        mysqli_stmt_execute($stmt);
        $success = 'Your review has been published. Thank you for the beautiful detail.';
    }
}

$products = mysqli_query($conn, "SELECT id, name FROM products ORDER BY name ASC");
$reviews = mysqli_query($conn, "SELECT r.*, u.first_name, u.last_name, u.profile_image, p.name AS product_name FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id WHERE r.status = 'approved' ORDER BY r.created_at DESC");

include __DIR__ . '/includes/header.php';
?>
<div class="inner-page">
<div class="inner-page-wrap">
    <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a><span class="breadcrumb-sep">/</span><span>Reviews</span>
    </nav>
    <div class="page-header reveal">
        <p class="page-header-eyebrow">Social Proof</p>
        <h1 class="page-header-title">Client Reviews</h1>
        <p class="page-header-sub">Read and share real impressions from the Delina community.</p>
    </div>

    <?php if ($success): ?><div class="alert-success"><p><?php echo e($success); ?></p></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert-error"><?php foreach ($errors as $error): ?><p>&bull; <?php echo e($error); ?></p><?php endforeach; ?></div><?php endif; ?>

    <div class="reviews-layout">
        <section class="glass-card">
            <span class="checkout-section-label">Write a Review</span>
            <?php if (is_logged_in()): ?>
                <form method="POST" class="field-group">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <select class="field-input" name="product_id" required>
                        <option value="">Choose fragrance</option>
                        <?php while ($product = mysqli_fetch_assoc($products)): ?>
                            <option value="<?php echo (int)$product['id']; ?>"><?php echo e($product['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                    <select class="field-input" name="rating" required>
                        <option value="">Rating</option>
                        <option value="5">5 - Exquisite</option>
                        <option value="4">4 - Beautiful</option>
                        <option value="3">3 - Lovely</option>
                        <option value="2">2 - Not for me</option>
                        <option value="1">1 - Disappointing</option>
                    </select>
                    <input class="field-input" name="title" maxlength="120" placeholder="Review title" required>
                    <textarea class="field-textarea" name="body" rows="5" placeholder="Tell us how it wore, bloomed, and lingered." required></textarea>
                    <button class="btn-primary-rose" name="submit_review" type="submit">Publish Review</button>
                </form>
            <?php else: ?>
                <p class="muted-copy">Sign in to leave a review.</p>
                <a class="btn-primary-rose" href="/delina_store/login.php">Sign In</a>
            <?php endif; ?>
        </section>

        <section class="review-grid review-grid-wide">
            <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
                <article class="review-card">
                    <div class="review-card-top">
                        <?php echo render_stars((float)$review['rating']); ?>
                        <span><?php echo e($review['product_name']); ?></span>
                    </div>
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
        </section>
    </div>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
