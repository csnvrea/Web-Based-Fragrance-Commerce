<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/db.php';

$page_title = 'Orders';
include __DIR__ . '/../includes/admin_header.php';

// Filter by status
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$allowed = ['','pending','processing','completed'];
if (!in_array($status_filter, $allowed, true)) $status_filter = '';

if (!empty($status_filter)) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt, "s", $status_filter);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM orders ORDER BY created_at DESC");
}

$total_orders = mysqli_num_rows($result);

// Stats for header
$counts_result = mysqli_query($conn,
    "SELECT status, COUNT(*) as cnt FROM orders GROUP BY status");
$status_counts = ['pending'=>0,'processing'=>0,'completed'=>0];
while ($r = mysqli_fetch_assoc($counts_result)) {
    $status_counts[$r['status']] = (int)$r['cnt'];
}
?>

<div class="page-header reveal" style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;">
    <div>
        <p class="page-header-eyebrow">Admin &middot; Orders</p>
        <h1 class="page-header-title">Orders</h1>
        <p class="page-header-sub">Manage and update all customer orders</p>
    </div>
</div>

<!-- Status filter tabs -->
<div style="display:flex;gap:8px;margin-bottom:32px;flex-wrap:wrap;" class="reveal reveal-delay-1" role="group" aria-label="Filter by status">
    <?php
    $filters = [''=> 'All (' . array_sum($status_counts) . ')',
                'pending'    => 'Pending ('    . $status_counts['pending']    . ')',
                'processing' => 'Processing (' . $status_counts['processing'] . ')',
                'completed'  => 'Completed ('  . $status_counts['completed']  . ')'];
    foreach ($filters as $val => $label): ?>
        <a href="/delina_store/admin/orders.php<?php echo $val ? '?status=' . $val : ''; ?>"
           class="shop-filter-btn <?php echo $status_filter === $val ? 'active' : ''; ?>"
           style="<?php echo $status_filter === $val
               ? 'background:var(--rose2);color:var(--cream);'
               : 'border:1px solid var(--blush2);color:var(--rose2);'; ?>"
           aria-current="<?php echo $status_filter === $val ? 'true' : 'false'; ?>">
            <?php echo $label; ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($total_orders === 0): ?>
    <div style="text-align:center;padding:60px;" class="reveal" role="status">
        <p style="font-family:var(--ff-display);font-size:22px;font-style:italic;color:var(--ink3);">
            No orders<?php echo $status_filter ? ' with status "' . htmlspecialchars($status_filter) . '"' : ''; ?>.
        </p>
    </div>

<?php else: ?>

    <div style="overflow-x:auto;" class="reveal reveal-delay-2">
    <table class="admin-table" role="table" aria-label="Orders">
        <thead>
            <tr>
                <th scope="col">Order</th>
                <th scope="col">Customer</th>
                <th scope="col">Email</th>
                <th scope="col">Total</th>
                <th scope="col">Payment</th>
                <th scope="col">Status</th>
                <th scope="col">Date</th>
                <th scope="col">Update</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td>
                    <span style="font-family:var(--ff-display);font-size:14px;font-style:italic;color:var(--rose2);">
                        #<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?>
                    </span>
                </td>

                <td>
                    <p style="font-family:var(--ff-display);font-size:15px;font-style:italic;color:var(--ink);margin:0;">
                        <?php echo htmlspecialchars($row['full_name'] ?? ('User #' . $row['user_id'])); ?>
                    </p>
                    <?php if (!empty($row['address'])): ?>
                        <p style="font-size:9px;color:var(--ink3);margin:3px 0 0;">
                            <?php echo htmlspecialchars($row['address']); ?>
                        </p>
                    <?php endif; ?>
                </td>

                <td style="font-size:11px;color:var(--ink3);">
                    <?php echo htmlspecialchars($row['email'] ?? ''); ?>
                </td>

                <td>
                    <span style="font-family:var(--ff-display);font-size:17px;font-style:italic;color:var(--rose2);">
                        &#8369;<?php echo number_format($row['total'], 2); ?>
                    </span>
                </td>

                <td>
                    <?php
                    $pm_icons = [
                        'cod'           => 'fa-solid fa-money-bill-wave',
                        'gcash'         => 'fa-solid fa-mobile-screen',
                        'maya'          => 'fa-solid fa-wallet',
                        'bank_transfer' => 'fa-solid fa-building-columns',
                    ];
                    $pm_labels = [
                        'cod'           => 'Cash on Delivery',
                        'gcash'         => 'GCash',
                        'maya'          => 'Maya',
                        'bank_transfer' => 'Bank Transfer',
                    ];
                    $pm = $row['payment_method'] ?? 'cod';
                    $pm_icon  = $pm_icons[$pm]  ?? 'fa-solid fa-money-bill-wave';
                    $pm_label = $pm_labels[$pm] ?? 'Cash on Delivery';
                    ?>
                    <span class="admin-payment-badge">
                        <i class="<?php echo $pm_icon; ?>" aria-hidden="true"></i>
                        <?php echo htmlspecialchars($pm_label); ?>
                    </span>
                </td>

                <td>
                    <?php
                    $status = $row['status'] ?? 'pending';
                    $pill_class = ['pending'=>'badge-pill-warning','processing'=>'badge-pill-info','completed'=>'badge-pill-success'];
                    ?>
                    <span class="badge-pill <?php echo $pill_class[$status] ?? 'badge-pill-warning'; ?>">
                        <?php echo ucfirst(htmlspecialchars($status)); ?>
                    </span>
                </td>

                <td style="font-size:11px;color:var(--ink3);">
                    <?php echo !empty($row['created_at'])
                        ? date('M d, Y', strtotime($row['created_at']))
                        : '&mdash;'; ?>
                </td>

                <td>
                    <form method="POST" action="update_order_status.php"
                          style="display:flex;gap:8px;align-items:center;">
                        <input type="hidden" name="order_id" value="<?php echo (int)$row['id']; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                        <select name="status" class="admin-select" aria-label="Update status for order #<?php echo $row['id']; ?>">
                            <option value="pending"    <?= ($row['status'] ?? '') === 'pending'    ? 'selected' : '' ?>>Pending</option>
                            <option value="processing" <?= ($row['status'] ?? '') === 'processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="completed"  <?= ($row['status'] ?? '') === 'completed'  ? 'selected' : '' ?>>Completed</option>
                        </select>

                        <button type="submit" class="admin-action-btn admin-action-edit"
                                aria-label="Update order status">Update</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
