<?php
$page_title = 'Your Bag';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/includes/db.php';

function delina_stock_for(mysqli $conn, int $product_id): int {
    $stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $row ? (int)$row['stock'] : 0;
}

// Cart action handler — run before any output
if (isset($_POST['action'])) {
    $action     = $_POST['action'];
    $product_id = (int)($_POST['product_id'] ?? 0);

    if ($product_id > 0) {
        switch ($action) {
            case 'add':
                $stock = delina_stock_for($conn, $product_id);
                $current = $_SESSION['cart'][$product_id] ?? 0;
                if ($stock > $current) {
                    $_SESSION['cart'][$product_id] = $current + 1;
                }
                header('Location: /delina_store/cart.php?added=1');
                exit();

            case 'increase':
                if (isset($_SESSION['cart'][$product_id])) {
                    $stock = delina_stock_for($conn, $product_id);
                    if ($_SESSION['cart'][$product_id] < $stock) {
                        $_SESSION['cart'][$product_id]++;
                    }
                }
                header('Location: /delina_store/cart.php');
                exit();

            case 'decrease':
                if (isset($_SESSION['cart'][$product_id])) {
                    if ($_SESSION['cart'][$product_id] <= 1) {
                        unset($_SESSION['cart'][$product_id]);
                    } else {
                        $_SESSION['cart'][$product_id]--;
                    }
                }
                header('Location: /delina_store/cart.php');
                exit();

            case 'remove':
                unset($_SESSION['cart'][$product_id]);
                header('Location: /delina_store/cart.php');
                exit();
        }
    }
}

include __DIR__ . '/includes/Product.inc.php';
include __DIR__ . '/includes/header.php';

// Build cart
$cart_items  = [];
$grand_total = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $pid => $qty) {
        $pid  = (int)$pid;
        $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $pid);
        mysqli_stmt_execute($stmt);
        $row  = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($row) {
            $discount    = (float)($row['discount_percent'] ?? 0);
            $base_price  = (float)$row['price'];
            $final_price = $discount > 0 ? $base_price - ($base_price * $discount / 100) : $base_price;

            $prod = new Product(
                $row['name'], $row['tagline'], $row['description'],
                $base_price, (int)$row['stock'], $row['image'] ?? '', (bool)$row['on_sale']
            );

            $line_total   = $final_price * $qty;
            $grand_total += $line_total;

            $cart_items[] = [
                'id'          => $pid,
                'product'     => $prod,
                'image'       => $row['image'],
                'qty'         => $qty,
                'line_total'  => $line_total,
                'final_price' => $final_price,
                'discount'    => $discount,
            ];
        }
    }
}
?>

<div class="inner-page">
<div class="inner-page-wrap" style="max-width:960px;">

    <!-- Breadcrumb -->
    <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a>
        <span class="breadcrumb-sep" aria-hidden="true">&#47;</span>
        <a href="/delina_store/shop.php">Fragrances</a>
        <span class="breadcrumb-sep" aria-hidden="true">&#47;</span>
        <span>Your Bag</span>
    </nav>

    <div class="page-header reveal">
        <p class="page-header-eyebrow">Your Selection</p>
        <h1 class="page-header-title">Your Bag</h1>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <script>document.addEventListener('DOMContentLoaded',function(){ showToast('Added to your bag','success'); });</script>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>

        <div class="cart-empty reveal" role="status" aria-label="Empty bag">
            <div style="font-size:48px;color:var(--blush2);margin-bottom:24px;" aria-hidden="true">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <p class="cart-empty-title">Your bag is empty.</p>
            <p style="font-size:11px;color:var(--blush3);margin-bottom:32px;letter-spacing:0.05em;">
                Discover our collection of damascena rose fragrances.
            </p>
            <a href="/delina_store/shop.php" class="btn-primary-rose">Shop the Collection</a>
        </div>

    <?php else: ?>

        <div style="border-top:1px solid rgba(192,112,112,0.12);" role="list" aria-label="Cart items">
            <?php foreach ($cart_items as $i => $item):
                $prod = $item['product']; ?>

            <div class="cart-item reveal reveal-delay-<?php echo min($i + 1, 4); ?>" role="listitem">

                <div class="cart-item-thumb">
                    <?php if (!empty($item['image'])): ?>
                        <img src="/delina_store/uploads/<?php echo htmlspecialchars($item['image']); ?>"
                             alt="<?php echo htmlspecialchars($prod->name); ?>"
                             loading="lazy">
                    <?php else: ?>
                        <span style="font-family:var(--ff-display);font-size:10px;font-style:italic;
                                     color:var(--rose2);text-align:center;padding:6px;line-height:1.3;">
                            <?php echo htmlspecialchars($prod->name); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <p class="cart-item-name"><?php echo htmlspecialchars($prod->name); ?></p>
                    <p class="cart-item-sub"><?php echo htmlspecialchars($prod->tagline); ?></p>

                    <div class="cart-item-qty" role="group" aria-label="Quantity controls for <?php echo htmlspecialchars($prod->name); ?>">
                        <form method="POST" action="/delina_store/cart.php" style="display:inline;">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <input type="hidden" name="action" value="decrease">
                            <button type="submit" class="qty-btn" aria-label="Decrease quantity">&#8722;</button>
                        </form>

                        <span class="qty-num" aria-label="Quantity: <?php echo $item['qty']; ?>"><?php echo $item['qty']; ?></span>

                        <form method="POST" action="/delina_store/cart.php" style="display:inline;">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <input type="hidden" name="action" value="increase">
                            <button type="submit" class="qty-btn" aria-label="Increase quantity">+</button>
                        </form>

                        <form method="POST" action="/delina_store/cart.php" style="display:inline;margin-left:10px;">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <input type="hidden" name="action" value="remove">
                            <button type="submit" class="qty-remove" aria-label="Remove <?php echo htmlspecialchars($prod->name); ?> from bag">Remove</button>
                        </form>
                    </div>
                </div>

                <div style="text-align:right;">
                    <p class="cart-item-price">&#8369;<?php echo number_format($item['line_total'], 2); ?></p>
                    <p style="font-size:9px;color:var(--blush3);margin:4px 0 0;">
                        &#8369;<?php echo number_format($item['final_price'], 2); ?> each
                        <?php if ($item['discount'] > 0): ?>
                            <span style="color:var(--rose2);margin-left:4px;">
                                &minus;<?php echo (int)$item['discount']; ?>%
                            </span>
                        <?php endif; ?>
                    </p>
                </div>

            </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary -->
        <div style="display:flex;justify-content:flex-end;margin-top:20px;">
            <div style="width:380px;" class="reveal reveal-delay-2">
                <div class="glass-card" style="padding:32px;">

                    <p style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;color:var(--rose);margin-bottom:20px;">
                        Order Summary
                    </p>

                    <div style="display:flex;justify-content:space-between;margin-bottom:12px;">
                        <span style="font-size:11px;color:var(--ink3);">
                            <?php echo count($cart_items); ?> item<?php echo count($cart_items) !== 1 ? 's' : ''; ?>
                        </span>
                        <span style="font-size:11px;color:var(--ink3);">
                            &#8369;<?php echo number_format($grand_total, 2); ?>
                        </span>
                    </div>

                    <div style="display:flex;justify-content:space-between;margin-bottom:12px;">
                        <span style="font-size:11px;color:var(--ink3);">Shipping</span>
                        <span style="font-size:11px;color:var(--sage);">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Complimentary
                        </span>
                    </div>

                    <!-- Payment reminder -->
                    <div style="padding:12px 14px;background:rgba(192,112,112,0.05);border:1px solid rgba(192,112,112,0.12);border-radius:var(--radius-sm);margin-bottom:16px;">
                        <p style="font-size:9px;letter-spacing:0.15em;text-transform:uppercase;color:var(--rose2);font-family:var(--ff-sans);margin-bottom:8px;">Accepted Payment</p>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <span title="Cash on Delivery" style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:rgba(192,112,112,0.08);color:var(--blush3);font-size:11px;"><i class="fa-solid fa-money-bill-wave"></i></span>
                            <span title="GCash" style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:rgba(192,112,112,0.08);color:var(--blush3);font-size:11px;"><i class="fa-solid fa-mobile-screen"></i></span>
                            <span title="Maya" style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:rgba(192,112,112,0.08);color:var(--blush3);font-size:11px;"><i class="fa-solid fa-wallet"></i></span>
                            <span title="Bank Transfer" style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:rgba(192,112,112,0.08);color:var(--blush3);font-size:11px;"><i class="fa-solid fa-building-columns"></i></span>
                        </div>
                    </div>

                    <div class="cart-total-row" style="margin-bottom:24px;">
                        <span class="cart-total-label">Total</span>
                        <span class="cart-total-price">&#8369;<?php echo number_format($grand_total, 2); ?></span>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="/delina_store/checkout.php" class="btn-primary-rose"
                           style="display:block;text-align:center;">
                            Proceed to Checkout
                        </a>
                    <?php else: ?>
                        <a href="/delina_store/login.php?msg=login_required&redirect=checkout"
                           class="btn-primary-rose" style="display:block;text-align:center;">
                            Sign In to Checkout
                        </a>
                        <p style="font-size:9px;color:var(--blush3);text-align:center;margin-top:12px;letter-spacing:0.05em;">
                            Don&rsquo;t have an account?
                            <a href="/delina_store/register.php" style="color:var(--rose2);">Create one</a>
                        </p>
                    <?php endif; ?>

                    <a href="/delina_store/shop.php"
                       style="display:block;text-align:center;font-size:9px;letter-spacing:0.3em;
                              text-transform:uppercase;color:var(--blush3);margin-top:14px;
                              transition:color .3s;"
                       onmouseover="this.style.color='var(--rose)'"
                       onmouseout="this.style.color='var(--blush3)'">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
