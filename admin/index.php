<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/db.php';
$page_title = 'Dashboard';
include __DIR__ . '/../includes/admin_header.php';

// Stats
$count_result   = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
$count_row      = mysqli_fetch_assoc($count_result);
$total_products = (int)$count_row['total'];

$low_result  = mysqli_query($conn, "SELECT COUNT(*) as low FROM products WHERE stock <= 5");
$low_row     = mysqli_fetch_assoc($low_result);
$low_stock   = (int)$low_row['low'];

$orders_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
$orders_row    = mysqli_fetch_assoc($orders_result);
$total_orders  = (int)$orders_row['total'];

$revenue_result = mysqli_query($conn, "SELECT COALESCE(SUM(total),0) as revenue FROM orders WHERE status = 'completed'");
$revenue_row    = mysqli_fetch_assoc($revenue_result);
$revenue        = (float)$revenue_row['revenue'];

$pending_result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM orders WHERE status = 'pending'");
$pending_row    = mysqli_fetch_assoc($pending_result);
$pending_orders = (int)$pending_row['cnt'];

$recent_orders = mysqli_query($conn, "SELECT id, full_name, total, status, created_at FROM orders ORDER BY created_at DESC LIMIT 4");
$stock_watch   = mysqli_query($conn, "SELECT name, stock, category FROM products WHERE stock <= 8 ORDER BY stock ASC, name ASC LIMIT 5");
?>

<!-- Page header -->
<div class="page-header reveal">
    <p class="page-header-eyebrow">Admin Panel</p>
    <h1 class="page-header-title">Dashboard</h1>
    <p class="page-header-sub"><?php echo date('l, F d, Y'); ?></p>
</div>

<!-- Stat cards -->
<div style="display:flex;gap:16px;margin-bottom:48px;flex-wrap:wrap;" class="admin-stat-row reveal reveal-delay-1">

    <div class="admin-stat-card" style="flex:1;min-width:160px;">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Products</p>
        <p style="font-family:var(--ff-display);font-size:38px;font-style:italic;color:var(--ink);margin:0;line-height:1;"><?php echo $total_products; ?></p>
        <?php if ($low_stock > 0): ?>
            <p style="font-size:9px;color:var(--warning);margin-top:8px;letter-spacing:0.05em;">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <?php echo $low_stock; ?> low on stock
            </p>
        <?php else: ?>
            <p style="font-size:9px;color:var(--success);margin-top:8px;">
                <i class="fa-solid fa-check" aria-hidden="true"></i> All healthy
            </p>
        <?php endif; ?>
    </div>

    <div class="admin-stat-card" style="flex:1;min-width:160px;">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Total Orders</p>
        <p style="font-family:var(--ff-display);font-size:38px;font-style:italic;color:var(--ink);margin:0;line-height:1;"><?php echo $total_orders; ?></p>
        <?php if ($pending_orders > 0): ?>
            <p style="font-size:9px;color:var(--warning);margin-top:8px;">
                <?php echo $pending_orders; ?> pending
            </p>
        <?php endif; ?>
    </div>

    <div class="admin-stat-card" style="flex:1;min-width:160px;">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Revenue</p>
        <p style="font-family:var(--ff-display);font-size:32px;font-style:italic;color:var(--ink);margin:0;line-height:1;">&#8369;<?php echo number_format($revenue, 0); ?></p>
        <p style="font-size:9px;color:var(--blush3);margin-top:8px;">From completed orders</p>
    </div>

</div>

<!-- Quick actions -->
<div class="row g-4 reveal reveal-delay-2">

    <div class="col-md-4">
        <div class="admin-quick-card" style="background:var(--glass-bg);backdrop-filter:var(--glass-blur);-webkit-backdrop-filter:var(--glass-blur);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:32px;height:100%;transition:transform .35s var(--ease-out),box-shadow .35s;"
             onmouseover="this.style.transform='translateY(-6px)';this.style.boxShadow='var(--shadow-lg)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div class="admin-quick-icon" style="width:44px;height:44px;border-radius:var(--radius-sm);background:rgba(192,112,112,0.10);display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
                <i class="fa-solid fa-boxes-stacked" style="color:var(--rose2);font-size:18px;" aria-hidden="true"></i>
            </div>
            <p style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Inventory</p>
            <p style="font-family:var(--ff-display);font-size:20px;color:var(--ink);margin-bottom:20px;font-style:italic;">Manage Products</p>
            <a href="/delina_store/admin/inventory.php" class="btn-primary-rose" style="font-size:8px;">View Inventory</a>
        </div>
    </div>

    <div class="col-md-4">
        <div class="admin-quick-card" style="background:var(--glass-bg);backdrop-filter:var(--glass-blur);-webkit-backdrop-filter:var(--glass-blur);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:32px;height:100%;transition:transform .35s var(--ease-out),box-shadow .35s;"
             onmouseover="this.style.transform='translateY(-6px)';this.style.boxShadow='var(--shadow-lg)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div class="admin-quick-icon" style="width:44px;height:44px;border-radius:var(--radius-sm);background:rgba(192,112,112,0.10);display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
                <i class="fa-solid fa-plus" style="color:var(--rose2);font-size:18px;" aria-hidden="true"></i>
            </div>
            <p style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Products</p>
            <p style="font-family:var(--ff-display);font-size:20px;color:var(--ink);margin-bottom:20px;font-style:italic;">Add New Product</p>
            <a href="/delina_store/admin/add_product.php" class="btn-primary-rose" style="font-size:8px;">Add Product</a>
        </div>
    </div>

    <div class="col-md-4">
        <div class="admin-quick-card" style="background:var(--glass-bg);backdrop-filter:var(--glass-blur);-webkit-backdrop-filter:var(--glass-blur);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:32px;height:100%;transition:transform .35s var(--ease-out),box-shadow .35s;"
             onmouseover="this.style.transform='translateY(-6px)';this.style.boxShadow='var(--shadow-lg)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div class="admin-quick-icon" style="width:44px;height:44px;border-radius:var(--radius-sm);background:rgba(192,112,112,0.10);display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
                <i class="fa-solid fa-receipt" style="color:var(--rose2);font-size:18px;" aria-hidden="true"></i>
            </div>
            <p style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Orders</p>
            <p style="font-family:var(--ff-display);font-size:20px;color:var(--ink);margin-bottom:20px;font-style:italic;">Manage Orders</p>
            <a href="/delina_store/admin/orders.php" class="btn-primary-rose" style="font-size:8px;">View Orders</a>
        </div>
    </div>

</div>

<!-- Operations snapshot -->
<div class="admin-dashboard-panels reveal reveal-delay-3">
    <section class="glass-card admin-ops-panel">
        <div class="admin-panel-head">
            <span class="checkout-section-label">Recent Activity</span>
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
        </div>

        <?php if (mysqli_num_rows($recent_orders) === 0): ?>
            <div class="admin-empty-state">
                <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                <p>No order activity yet.</p>
            </div>
        <?php else: ?>
            <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                <?php
                    $status = $order['status'] ?? 'pending';
                    $pill_class = ['pending'=>'badge-pill-warning','processing'=>'badge-pill-info','completed'=>'badge-pill-success'];
                ?>
                <div class="admin-activity-row">
                    <div>
                        <strong>#<?php echo str_pad((int)$order['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                        <span><?php echo htmlspecialchars($order['full_name'] ?? 'Customer'); ?></span>
                    </div>
                    <div>
                        <small>&#8369;<?php echo number_format((float)$order['total'], 0); ?></small>
                        <span class="badge-pill <?php echo $pill_class[$status] ?? 'badge-pill-warning'; ?>">
                            <?php echo ucfirst(htmlspecialchars($status)); ?>
                        </span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>

    <section class="glass-card admin-ops-panel">
        <div class="admin-panel-head">
            <span class="checkout-section-label">Inventory Watch</span>
            <i class="fa-solid fa-box-open" aria-hidden="true"></i>
        </div>

        <?php if (mysqli_num_rows($stock_watch) === 0): ?>
            <div class="admin-empty-state">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <p>Inventory levels look healthy.</p>
            </div>
        <?php else: ?>
            <?php while ($product = mysqli_fetch_assoc($stock_watch)): ?>
                <div class="admin-stock-row">
                    <div>
                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                        <span><?php echo !empty($product['category']) ? htmlspecialchars(ucfirst(str_replace('-', ' ', $product['category']))) : 'Uncategorized'; ?></span>
                    </div>
                    <span class="badge-pill <?php echo ((int)$product['stock'] <= 3) ? 'badge-pill-danger' : 'badge-pill-warning'; ?>">
                        <?php echo (int)$product['stock']; ?> left
                    </span>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
