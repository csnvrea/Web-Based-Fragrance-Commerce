<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_POST['review_id'], $_POST['status'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        redirect_to('/delina_store/admin/reviews.php?msg=error');
    }
    $review_id = (int)$_POST['review_id'];
    $status = $_POST['status'];
    if (in_array($status, ['approved', 'pending', 'rejected'], true)) {
        $stmt = mysqli_prepare($conn, "UPDATE reviews SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $review_id);
        mysqli_stmt_execute($stmt);
    }
    redirect_to('/delina_store/admin/reviews.php?msg=updated');
}

$page_title = 'Review Moderation';
include __DIR__ . '/../includes/admin_header.php';

$reviews = mysqli_query($conn, "SELECT r.*, u.first_name, u.email, p.name AS product_name FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC");
?>
<div class="page-header reveal">
    <p class="page-header-eyebrow">Admin &middot; Social Proof</p>
    <h1 class="page-header-title">Review Moderation</h1>
    <p class="page-header-sub">Approve, reject, and monitor customer reviews.</p>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="alert-success"><p>Review status updated.</p></div>
<?php endif; ?>

<div style="overflow-x:auto;" class="reveal">
<table class="admin-table" aria-label="Review moderation">
    <thead>
        <tr>
            <th>Review</th>
            <th>Product</th>
            <th>Customer</th>
            <th>Rating</th>
            <th>Status</th>
            <th>Moderate</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
        <tr>
            <td>
                <p style="font-family:var(--ff-display);font-size:16px;font-style:italic;color:var(--ink);margin:0 0 4px;"><?php echo e($review['title']); ?></p>
                <p style="font-size:11px;color:var(--ink3);line-height:1.7;margin:0;"><?php echo e($review['body']); ?></p>
            </td>
            <td><?php echo e($review['product_name']); ?></td>
            <td>
                <?php echo e($review['first_name']); ?><br>
                <span style="font-size:9px;color:var(--blush3);"><?php echo e($review['email']); ?></span>
            </td>
            <td><?php echo render_stars((float)$review['rating']); ?></td>
            <td><span class="badge-pill badge-pill-<?php echo $review['status'] === 'approved' ? 'success' : ($review['status'] === 'rejected' ? 'danger' : 'warning'); ?>"><?php echo e(ucfirst($review['status'])); ?></span></td>
            <td>
                <form method="POST" style="display:flex;gap:8px;align-items:center;">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="review_id" value="<?php echo (int)$review['id']; ?>">
                    <select class="admin-select" name="status">
                        <option value="approved" <?php echo $review['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="pending" <?php echo $review['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="rejected" <?php echo $review['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                    <button class="admin-action-btn admin-action-edit" type="submit">Save</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</div>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

