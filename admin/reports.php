<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/functions.php';

$page_title = 'Reports';
include __DIR__ . '/../includes/admin_header.php';

$summary = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS order_count,
        COALESCE(SUM(total), 0) AS gross_sales,
        COALESCE(AVG(total), 0) AS average_order_value
    FROM orders
"));

$status_result = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM orders GROUP BY status ORDER BY status");
$top_products = mysqli_query($conn, "
    SELECT p.name, COALESCE(SUM(oi.quantity), 0) AS units, COALESCE(SUM(oi.quantity * oi.price), 0) AS revenue
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    GROUP BY p.id, p.name
    ORDER BY units DESC, revenue DESC
    LIMIT 5
");
$low_stock = mysqli_query($conn, "SELECT name, stock FROM products WHERE stock <= 5 ORDER BY stock ASC, name ASC");
?>

<div class="page-header reveal">
    <p class="page-header-eyebrow">Admin &middot; Reports</p>
    <h1 class="page-header-title">Reports</h1>
    <p class="page-header-sub">A quick operational view of sales, order health, and inventory risk.</p>
</div>

<div class="admin-report-grid reveal">
    <article class="admin-stat-card">
        <p class="admin-metric-label">Orders</p>
        <strong class="admin-metric-value"><?php echo (int)$summary['order_count']; ?></strong>
    </article>
    <article class="admin-stat-card">
        <p class="admin-metric-label">Gross Sales</p>
        <strong class="admin-metric-value">&#8369;<?php echo number_format((float)$summary['gross_sales'], 0); ?></strong>
    </article>
    <article class="admin-stat-card">
        <p class="admin-metric-label">Average Order</p>
        <strong class="admin-metric-value">&#8369;<?php echo number_format((float)$summary['average_order_value'], 0); ?></strong>
    </article>
</div>

<div class="admin-report-layout reveal reveal-delay-1">
    <section class="glass-card">
        <span class="checkout-section-label">Order Status</span>
        <?php if (mysqli_num_rows($status_result) === 0): ?>
            <p class="muted-copy">No orders yet.</p>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($status_result)): ?>
                <div class="report-row">
                    <span><?php echo e(ucfirst($row['status'])); ?></span>
                    <strong><?php echo (int)$row['total']; ?></strong>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>

    <section class="glass-card">
        <span class="checkout-section-label">Top Products</span>
        <?php if (mysqli_num_rows($top_products) === 0): ?>
            <p class="muted-copy">No product sales yet.</p>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($top_products)): ?>
                <div class="report-row">
                    <span><?php echo e($row['name']); ?><small><?php echo (int)$row['units']; ?> units</small></span>
                    <strong>&#8369;<?php echo number_format((float)$row['revenue'], 0); ?></strong>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>

    <section class="glass-card">
        <span class="checkout-section-label">Low Stock</span>
        <?php if (mysqli_num_rows($low_stock) === 0): ?>
            <p class="muted-copy">Inventory levels look healthy.</p>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($low_stock)): ?>
                <div class="report-row">
                    <span><?php echo e($row['name']); ?></span>
                    <strong><?php echo (int)$row['stock']; ?> left</strong>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

