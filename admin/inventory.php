<?php
ob_start();
require_once __DIR__ . '/../includes/admin_auth.php';
include __DIR__ . '/../includes/Product.inc.php';

$page_title = 'Inventory';
include __DIR__ . '/../includes/admin_header.php';

// Handle delete
if (isset($_POST['delete_id'])) {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        header('Location: /delina_store/admin/inventory.php?msg=error');
        exit();
    }
    $del_id = (int)$_POST['delete_id'];
    if ($del_id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $del_id);
        mysqli_stmt_execute($stmt);
        header('Location: /delina_store/admin/inventory.php?msg=deleted');
        exit();
    }
}

$sql          = "SELECT * FROM products ORDER BY id ASC";
$result       = mysqli_query($conn, $sql);
$all_products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $all_products[] = $row;
}

date_default_timezone_set('Asia/Manila');
$report_date    = date('l, F d, Y');
$report_time    = date('h:i A');
$total_products = count($all_products);

$on_sale_count   = 0;
$low_stock_count = 0;
$total_value     = 0;

foreach ($all_products as $p) {
    $p_discount = (float)($p['discount_percent'] ?? 0);
    $p_stock    = (int)($p['stock']            ?? 0);
    $p_price    = (float)($p['price']          ?? 0);

    if ($p_discount > 0) $on_sale_count++;
    if ($p_stock <= 5)   $low_stock_count++;

    $effective_price = $p_discount > 0 ? $p_price - ($p_price * $p_discount / 100) : $p_price;
    $total_value    += $effective_price * $p_stock;
}
?>

<div class="page-header reveal" style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;">
    <div>
        <p class="page-header-eyebrow">Admin &middot; Inventory</p>
        <h1 class="page-header-title">Product Inventory</h1>
        <p class="page-header-sub">Report as of <?php echo $report_date; ?> at <?php echo $report_time; ?></p>
    </div>
    <a href="/delina_store/admin/add_product.php" class="btn-primary-rose">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        Add New Product
    </a>
</div>

<!-- Flash messages -->
<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] === 'deleted'): ?>
        <div class="alert-error reveal" style="background:rgba(253,232,232,0.85);border-left-color:var(--warning);" role="status">
            <p><i class="fa-solid fa-trash" aria-hidden="true"></i> Product deleted successfully.</p>
        </div>
    <?php elseif ($_GET['msg'] === 'added'): ?>
        <div class="alert-success reveal" role="status">
            <p style="font-size:11px;color:var(--success);">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i> New product added successfully.
            </p>
        </div>
    <?php elseif ($_GET['msg'] === 'updated'): ?>
        <div class="alert-success reveal" role="status">
            <p style="font-size:11px;color:var(--success);">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Product updated successfully.
            </p>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Stat cards -->
<div style="display:flex;gap:14px;margin-bottom:40px;flex-wrap:wrap;" class="reveal reveal-delay-1">

    <div class="admin-stat-card">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Total Products</p>
        <p style="font-family:var(--ff-display);font-size:36px;font-style:italic;color:var(--ink);margin:0;line-height:1;"><?php echo $total_products; ?></p>
    </div>

    <div class="admin-stat-card">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">On Sale</p>
        <p style="font-family:var(--ff-display);font-size:36px;font-style:italic;color:var(--ink);margin:0;line-height:1;"><?php echo $on_sale_count; ?></p>
    </div>

    <div class="admin-stat-card">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Low Stock</p>
        <p style="font-family:var(--ff-display);font-size:36px;font-style:italic;color:<?php echo $low_stock_count > 0 ? 'var(--warning)' : 'var(--success)'; ?>;margin:0;line-height:1;"><?php echo $low_stock_count; ?></p>
    </div>

    <div class="admin-stat-card">
        <p style="font-size:8px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:8px;">Inventory Value</p>
        <p style="font-family:var(--ff-display);font-size:28px;font-style:italic;color:var(--ink);margin:0;line-height:1;">&#8369;<?php echo number_format($total_value, 0); ?></p>
    </div>

</div>

<!-- Products table -->
<?php if ($total_products === 0): ?>
    <div style="text-align:center;padding:60px;" class="reveal" role="status">
        <p style="font-family:var(--ff-display);font-size:22px;font-style:italic;color:var(--ink3);margin-bottom:24px;">
            No products yet.
        </p>
        <a href="/delina_store/admin/add_product.php" class="btn-primary-rose">Add Your First Product</a>
    </div>
<?php else: ?>
    <div style="overflow-x:auto;" class="reveal reveal-delay-2">
    <table class="admin-table" role="table" aria-label="Product inventory">
        <thead>
            <tr>
                <th scope="col">Image</th>
                <th scope="col">Product</th>
                <th scope="col">Price</th>
                <th scope="col">Stock</th>
                <th scope="col">Category</th>
                <th scope="col">Status</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($all_products as $p):
            $p_discount = (float)($p['discount_percent'] ?? 0);
            $p_stock    = (int)($p['stock'] ?? 0);
            $p_price    = (float)$p['price'];
            $final_price = $p_discount > 0 ? $p_price - ($p_price * $p_discount / 100) : $p_price;
        ?>
            <tr>
                <td style="width:60px;">
                    <?php if (!empty($p['image'])): ?>
                        <img src="/delina_store/uploads/<?php echo htmlspecialchars($p['image']); ?>"
                             alt="<?php echo htmlspecialchars($p['name']); ?>"
                             style="width:52px;height:52px;object-fit:contain;background:var(--petal2);border-radius:var(--radius-sm);mix-blend-mode:multiply;">
                    <?php else: ?>
                        <div style="width:52px;height:52px;background:var(--petal2);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;">
                            <i class="fa-solid fa-image" style="color:var(--blush2);font-size:18px;" aria-hidden="true"></i>
                        </div>
                    <?php endif; ?>
                </td>

                <td>
                    <p style="font-family:var(--ff-display);font-size:16px;font-style:italic;color:var(--ink);margin:0 0 2px;">
                        <?php echo htmlspecialchars($p['name']); ?>
                    </p>
                    <p style="font-size:9px;color:var(--blush3);margin:0;">
                        <?php echo htmlspecialchars($p['tagline'] ?? ''); ?>
                    </p>
                </td>

                <td>
                    <?php if ($p_discount > 0): ?>
                        <span style="text-decoration:line-through;font-size:10px;color:var(--blush3);display:block;">
                            &#8369;<?php echo number_format($p_price, 2); ?>
                        </span>
                        <span style="font-family:var(--ff-display);font-size:16px;font-style:italic;color:var(--rose2);">
                            &#8369;<?php echo number_format($final_price, 2); ?>
                        </span>
                        <span class="admin-badge-sale" style="display:inline-block;margin-top:4px;">
                            &minus;<?php echo (int)$p_discount; ?>%
                        </span>
                    <?php else: ?>
                        <span style="font-family:var(--ff-display);font-size:16px;font-style:italic;color:var(--rose2);">
                            &#8369;<?php echo number_format($p_price, 2); ?>
                        </span>
                    <?php endif; ?>
                </td>

                <td>
                    <?php if ($p_stock <= 0): ?>
                        <span class="badge-pill badge-pill-danger">Out of Stock</span>
                    <?php elseif ($p_stock <= 5): ?>
                        <span class="badge-pill badge-pill-warning"><?php echo $p_stock; ?> left</span>
                    <?php else: ?>
                        <span style="font-size:12px;color:var(--ink3);"><?php echo $p_stock; ?></span>
                    <?php endif; ?>
                </td>

                <td>
                    <span style="font-size:10px;color:var(--ink3);">
                        <?php echo !empty($p['category']) ? ucfirst(str_replace('-', ' ', $p['category'])) : '&mdash;'; ?>
                    </span>
                </td>

                <td>
                    <?php if ($p_discount > 0): ?>
                        <span class="badge-pill badge-pill-info">On Sale</span>
                    <?php else: ?>
                        <span style="font-size:10px;color:var(--blush3);">Regular</span>
                    <?php endif; ?>
                </td>

                <td>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="/delina_store/admin/edit_product.php?id=<?php echo (int)$p['id']; ?>"
                           class="admin-action-btn admin-action-edit"
                           aria-label="Edit <?php echo htmlspecialchars($p['name']); ?>">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                        </a>

                        <form method="POST" action="/delina_store/admin/inventory.php"
                              onsubmit="return confirm('Delete <?php echo addslashes(htmlspecialchars($p['name'])); ?>? This cannot be undone.');">
                            <input type="hidden" name="delete_id" value="<?php echo (int)$p['id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <button type="submit" class="admin-action-btn admin-action-delete"
                                    aria-label="Delete <?php echo htmlspecialchars($p['name']); ?>">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i> Delete
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ob_end_flush(); ?>
