<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = 'Checkout';

if (!isset($_SESSION['user_id'])) {
    header('Location: /delina_store/login.php?msg=login_required&redirect=checkout');
    exit();
}

include __DIR__ . '/includes/Product.inc.php';
include __DIR__ . '/includes/header.php';

if (empty($_SESSION['cart'])) {
    header('Location: /delina_store/cart.php');
    exit();
}

// Rebuild cart with discount-aware pricing
$cart_items  = [];
$grand_total = 0;

foreach ($_SESSION['cart'] as $pid => $qty) {
    $pid  = (int)$pid;
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $pid);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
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
            'qty'         => $qty,
            'line_total'  => $line_total,
            'final_price' => $final_price,
        ];
    }
}

$errors  = [];
$success = false;
$order_id = null;

if (isset($_POST['place_order'])) {

    $full_name      = trim($_POST['full_name']      ?? '');
    $email          = trim($_POST['email']          ?? '');
    $address        = trim($_POST['address']        ?? '');
    $city           = trim($_POST['city']           ?? '');
    $phone          = trim($_POST['phone']          ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');

    $allowed_payments = ['cod', 'gcash', 'maya', 'bank_transfer'];

    if (empty($full_name)) $errors[] = "Full name is required.";
    if (empty($email))     $errors[] = "Email address is required.";
    if (empty($address))   $errors[] = "Delivery address is required.";
    if (empty($city))      $errors[] = "City is required.";
    if (empty($phone))     $errors[] = "Phone number is required.";
    if (!in_array($payment_method, $allowed_payments, true)) $errors[] = "Please select a payment method.";

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!empty($phone) && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $errors[] = "Please enter a valid phone number.";
    }
    if (!empty($full_name) && !preg_match('/^[\p{L}\s\-\'\.]+$/u', $full_name)) {
        $errors[] = "Name contains invalid characters.";
    }
    if (!empty($address) && strlen($address) < 8) {
        $errors[] = "Please enter your full delivery address.";
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            foreach ($cart_items as $item) {
                $stock_stmt = mysqli_prepare($conn, "SELECT stock FROM products WHERE id = ? FOR UPDATE");
                mysqli_stmt_bind_param($stock_stmt, "i", $item['id']);
                mysqli_stmt_execute($stock_stmt);
                $stock_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stock_stmt));
                if (!$stock_row || (int)$stock_row['stock'] < (int)$item['qty']) {
                    throw new Exception('Insufficient stock for ' . $item['product']->name . '.');
                }
            }

            $delivery_address = $address . ', ' . $city;
            $user_id = (int)$_SESSION['user_id'];
            $order_stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, full_name, email, address, total, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            mysqli_stmt_bind_param($order_stmt, "isssds", $user_id, $full_name, $email, $delivery_address, $grand_total, $payment_method);
            mysqli_stmt_execute($order_stmt);
            $order_id = mysqli_insert_id($conn);

            foreach ($cart_items as $item) {
                $item_stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($item_stmt, "iiid", $order_id, $item['id'], $item['qty'], $item['final_price']);
                mysqli_stmt_execute($item_stmt);

                $stock_stmt = mysqli_prepare($conn, "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                mysqli_stmt_bind_param($stock_stmt, "iii", $item['qty'], $item['id'], $item['qty']);
                mysqli_stmt_execute($stock_stmt);
            }

            mysqli_commit($conn);
            unset($_SESSION['cart']);
            $success = true;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = $e->getMessage() ?: "There was an issue placing your order. Please try again.";
        }
    }
}
?>

<div class="inner-page">
<div class="inner-page-wrap">

    <?php if ($success): ?>

        <!-- Order success state -->
        <div class="reveal" style="text-align:center;padding:80px 0 100px;" role="status" aria-live="assertive">
            <div class="order-success-icon">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
            </div>
            <p class="page-header-eyebrow">Order Confirmed</p>
            <h1 class="page-header-title" style="margin-bottom:16px;">Thank You</h1>
            <?php if ($order_id): ?>
                <p style="font-size:10px;letter-spacing:0.25em;color:var(--blush3);margin-bottom:20px;text-transform:uppercase;">
                    Order #<?php echo str_pad($order_id, 5, '0', STR_PAD_LEFT); ?>
                </p>
            <?php endif; ?>
            <?php
            $payment_labels = [
                'cod'           => ['icon' => 'fa-solid fa-money-bill-wave',  'label' => 'Cash on Delivery'],
                'gcash'         => ['icon' => 'fa-solid fa-mobile-screen',    'label' => 'GCash'],
                'maya'          => ['icon' => 'fa-solid fa-wallet',           'label' => 'Maya'],
                'bank_transfer' => ['icon' => 'fa-solid fa-building-columns', 'label' => 'Bank Transfer'],
            ];
            $pm = $payment_method ?? 'cod';
            $pm_info = $payment_labels[$pm] ?? $payment_labels['cod'];
            ?>
            <p style="font-size:12px;color:var(--ink3);line-height:2.1;margin-bottom:28px;">
                Your order has been placed successfully.<br>
                Ordered on <?php echo date('l, F d, Y'); ?><br>
                <span style="color:var(--sage);">
                    <i class="fa-solid fa-truck" aria-hidden="true"></i>
                    Complimentary shipping included &mdash; estimated 3&ndash;5 business days.
                </span>
            </p>
            <div style="display:inline-flex;align-items:center;gap:10px;padding:14px 24px;background:var(--glass-bg);backdrop-filter:var(--glass-blur);border:1px solid var(--glass-border);border-radius:var(--radius-sm);margin-bottom:40px;">
                <i class="<?php echo $pm_info['icon']; ?>" style="color:var(--rose2);font-size:16px;" aria-hidden="true"></i>
                <span style="font-size:10px;letter-spacing:0.2em;text-transform:uppercase;font-family:var(--ff-sans);color:var(--ink3);">Payment via</span>
                <span style="font-family:var(--ff-display);font-style:italic;font-size:15px;color:var(--ink);"><?php echo $pm_info['label']; ?></span>
            </div>
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="/delina_store/index.php" class="btn-primary-rose">Return Home</a>
                <a href="/delina_store/shop.php" class="btn-outline">Continue Shopping</a>
            </div>
        </div>

    <?php else: ?>

        <!-- Breadcrumb -->
        <nav class="breadcrumb-row" aria-label="Breadcrumb">
            <a href="/delina_store/index.php">Home</a>
            <span class="breadcrumb-sep" aria-hidden="true">&#47;</span>
            <a href="/delina_store/cart.php">Your Bag</a>
            <span class="breadcrumb-sep" aria-hidden="true">&#47;</span>
            <span>Checkout</span>
        </nav>

        <div class="page-header reveal">
            <p class="page-header-eyebrow">Final Step</p>
            <h1 class="page-header-title">Checkout</h1>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert-error reveal" role="alert" aria-live="assertive">
                <?php foreach ($errors as $error): ?>
                    <p>&bull; <?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Progress indicator -->
        <div style="display:flex;align-items:center;gap:0;margin-bottom:48px;" class="reveal" aria-label="Checkout progress">
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="width:28px;height:28px;border-radius:50%;background:var(--rose2);color:var(--cream);display:flex;align-items:center;justify-content:center;font-size:10px;font-family:var(--ff-sans);">1</span>
                <span style="font-size:9px;letter-spacing:0.2em;text-transform:uppercase;color:var(--rose2);font-family:var(--ff-sans);">Bag</span>
            </div>
            <div style="flex:1;height:1px;background:rgba(192,112,112,0.20);margin:0 16px;"></div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="width:28px;height:28px;border-radius:50%;background:var(--rose2);color:var(--cream);display:flex;align-items:center;justify-content:center;font-size:10px;font-family:var(--ff-sans);">2</span>
                <span style="font-size:9px;letter-spacing:0.2em;text-transform:uppercase;color:var(--rose2);font-family:var(--ff-sans);">Delivery</span>
            </div>
            <div style="flex:1;height:1px;background:rgba(192,112,112,0.20);margin:0 16px;"></div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="width:28px;height:28px;border-radius:50%;background:var(--rose2);color:var(--cream);display:flex;align-items:center;justify-content:center;font-size:10px;font-family:var(--ff-sans);">3</span>
                <span style="font-size:9px;letter-spacing:0.2em;text-transform:uppercase;color:var(--rose2);font-family:var(--ff-sans);">Payment</span>
            </div>
            <div style="flex:1;height:1px;background:rgba(192,112,112,0.20);margin:0 16px;"></div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="width:28px;height:28px;border-radius:50%;background:rgba(192,112,112,0.15);color:var(--blush3);display:flex;align-items:center;justify-content:center;font-size:10px;font-family:var(--ff-sans);">4</span>
                <span style="font-size:9px;letter-spacing:0.2em;text-transform:uppercase;color:var(--blush3);font-family:var(--ff-sans);">Confirm</span>
            </div>
        </div>

        <div class="row g-5">

            <!-- Left: Delivery form -->
            <div class="col-lg-7 reveal">
                <form method="POST" action="/delina_store/checkout.php" aria-label="Checkout form">

                    <!-- ── Section 1: Delivery ── -->
                    <div class="checkout-form-section">
                        <div class="checkout-section-heading">
                            <span class="checkout-section-step">01</span>
                            <span class="checkout-section-label" style="margin-bottom:0;">Delivery Information</span>
                        </div>

                        <div class="field-group">

                            <div>
                                <label class="field-label" for="full_name">Full Name <span aria-hidden="true">*</span></label>
                                <input type="text" id="full_name" name="full_name" class="field-input"
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                       autocomplete="name" required>
                            </div>

                            <div>
                                <label class="field-label" for="email">Email Address <span aria-hidden="true">*</span></label>
                                <input type="email" id="email" name="email" class="field-input"
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                       autocomplete="email" required>
                            </div>

                            <div>
                                <label class="field-label" for="phone">Phone Number <span aria-hidden="true">*</span></label>
                                <input type="tel" id="phone" name="phone" class="field-input"
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                       autocomplete="tel" required>
                            </div>

                            <div>
                                <label class="field-label" for="address">Street Address <span aria-hidden="true">*</span></label>
                                <input type="text" id="address" name="address" class="field-input"
                                       value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>"
                                       autocomplete="street-address" required>
                            </div>

                            <div>
                                <label class="field-label" for="city">City / Municipality <span aria-hidden="true">*</span></label>
                                <input type="text" id="city" name="city" class="field-input"
                                       value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>"
                                       autocomplete="address-level2" required>
                            </div>

                        </div>
                    </div>

                    <!-- ── Section 2: Payment ── -->
                    <div class="checkout-form-section">
                        <div class="checkout-section-heading">
                            <span class="checkout-section-step">02</span>
                            <span class="checkout-section-label" style="margin-bottom:0;">Payment Method</span>
                        </div>

                        <div class="payment-methods" role="radiogroup" aria-label="Choose payment method">
                            <?php
                            $selected_payment = $_POST['payment_method'] ?? 'cod';
                            $payment_options = [
                                'cod'           => ['icon' => 'fa-solid fa-money-bill-wave',  'label' => 'Cash on Delivery', 'sub' => 'Pay when your order arrives'],
                                'gcash'         => ['icon' => 'fa-solid fa-mobile-screen',     'label' => 'GCash',            'sub' => 'Pay via GCash e-wallet'],
                                'maya'          => ['icon' => 'fa-solid fa-wallet',            'label' => 'Maya',             'sub' => 'Pay via Maya e-wallet'],
                                'bank_transfer' => ['icon' => 'fa-solid fa-building-columns',  'label' => 'Bank Transfer',    'sub' => 'Direct bank deposit or transfer'],
                            ];
                            foreach ($payment_options as $val => $opt):
                                $checked = ($selected_payment === $val) ? 'checked' : '';
                            ?>
                            <label class="payment-card <?php echo $checked ? 'payment-card--active' : ''; ?>"
                                   for="pay_<?php echo $val; ?>">
                                <input type="radio" id="pay_<?php echo $val; ?>"
                                       name="payment_method" value="<?php echo $val; ?>"
                                       <?php echo $checked; ?> required>
                                <span class="payment-card-icon" aria-hidden="true">
                                    <i class="<?php echo $opt['icon']; ?>"></i>
                                </span>
                                <span class="payment-card-body">
                                    <span class="payment-card-label"><?php echo $opt['label']; ?></span>
                                    <span class="payment-card-sub"><?php echo $opt['sub']; ?></span>
                                </span>
                                <span class="payment-card-check" aria-hidden="true">
                                    <i class="fa-solid fa-circle-check"></i>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- ── Trust strip ── -->
                    <div class="checkout-trust-strip">
                        <span class="checkout-trust-item">
                            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                            Secure checkout
                        </span>
                        <span class="checkout-trust-item">
                            <i class="fa-solid fa-truck" aria-hidden="true"></i>
                            Free shipping
                        </span>
                        <span class="checkout-trust-item">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            30-day returns
                        </span>
                        <span class="checkout-trust-item">
                            <i class="fa-solid fa-leaf" aria-hidden="true"></i>
                            Eco packaging
                        </span>
                    </div>

                    <button type="submit" name="place_order"
                            class="btn-primary-rose checkout-submit-btn">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        Place Order
                    </button>

                </form>
            </div>

            <!-- Right: Order summary -->
            <div class="col-lg-5 reveal reveal-delay-2">
                <div class="glass-card" style="position:sticky;top:90px;">

                    <span class="checkout-section-label">Your Order</span>

                    <?php foreach ($cart_items as $item): ?>
                        <div class="checkout-order-item">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <?php if (!empty($item['product']->image)): ?>
                                    <img src="/delina_store/uploads/<?php echo htmlspecialchars($item['product']->image); ?>"
                                         alt="" aria-hidden="true"
                                         style="width:44px;height:44px;object-fit:contain;background:var(--petal2);border-radius:8px;mix-blend-mode:multiply;flex-shrink:0;">
                                <?php endif; ?>
                                <div>
                                    <p class="checkout-order-item-name">
                                        <?php echo htmlspecialchars($item['product']->name); ?>
                                    </p>
                                    <p class="checkout-order-item-meta">
                                        Qty: <?php echo $item['qty']; ?>
                                        &nbsp;&middot;&nbsp;
                                        &#8369;<?php echo number_format($item['final_price'], 2); ?> each
                                    </p>
                                </div>
                            </div>
                            <span class="checkout-order-item-price">
                                &#8369;<?php echo number_format($item['line_total'], 2); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>

                    <div style="display:flex;justify-content:space-between;padding:14px 0;border-bottom:1px solid rgba(192,112,112,0.08);">
                        <span style="font-size:11px;color:var(--ink3);">Shipping</span>
                        <span style="font-size:11px;color:var(--sage);">Complimentary</span>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 0;border-bottom:1px solid rgba(192,112,112,0.08);">
                        <span style="font-size:11px;color:var(--ink3);">Payment</span>
                        <span id="summary-payment" style="font-size:11px;color:var(--rose2);font-family:var(--ff-display);font-style:italic;">Cash on Delivery</span>
                    </div>

                    <div class="cart-total-row" style="padding:20px 0 0;margin-top:4px;">
                        <span class="cart-total-label">Total</span>
                        <span class="cart-total-price" style="font-size:28px;">
                            &#8369;<?php echo number_format($grand_total, 2); ?>
                        </span>
                    </div>

                </div>
            </div>

        </div>
    <?php endif; ?>
</div>
</div>

<script>
(function () {
  const labels = {
    cod:           'Cash on Delivery',
    gcash:         'GCash',
    maya:          'Maya',
    bank_transfer: 'Bank Transfer'
  };

  function syncPayment(val) {
    const el = document.getElementById('summary-payment');
    if (el) el.textContent = labels[val] || val;

    // toggle active class on all cards
    document.querySelectorAll('.payment-card').forEach(card => {
      const radio = card.querySelector('input[type="radio"]');
      card.classList.toggle('payment-card--active', radio && radio.checked);
    });
  }

  document.querySelectorAll('.payment-card').forEach(card => {
    card.addEventListener('click', function () {
      const radio = this.querySelector('input[type="radio"]');
      if (radio) {
        radio.checked = true;
        syncPayment(radio.value);
      }
    });
  });

  // init on load
  const checked = document.querySelector('.payment-methods input[type="radio"]:checked');
  if (checked) syncPayment(checked.value);
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
