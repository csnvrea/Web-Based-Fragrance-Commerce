<?php
$page_title = 'My Account';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!is_logged_in()) {
    redirect_to('/delina_store/login.php');
}

$user = find_user_by_id($conn, current_user_id());
if (!$user) {
    redirect_to('/delina_store/logout.php');
}

$errors = [];
$success = '';

if (isset($_POST['update_profile'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security check failed. Please try again.';
    }
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    if ($first === '') $errors[] = 'First name is required.';
    if ($last === '') $errors[] = 'Last name is required.';
    $profile_image = $user['profile_image'] ?? '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $file_type = mime_content_type($_FILES['profile_image']['tmp_name']);
        if (!in_array($file_type, $allowed, true)) {
            $errors[] = 'Profile photo must be JPG, PNG, or WEBP.';
        } elseif ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Profile photo must be smaller than 2MB.';
        } else {
            $ext = $file_type === 'image/png' ? 'png' : ($file_type === 'image/webp' ? 'webp' : 'jpg');
            $profile_image = 'profile_' . current_user_id() . '_' . date('YmdHis') . '.' . $ext;
            $save_path = __DIR__ . '/uploads/' . $profile_image;

            $image_data = file_get_contents($_FILES['profile_image']['tmp_name']);
            $source = function_exists('imagecreatefromstring') ? imagecreatefromstring($image_data) : false;
            if ($source) {
                $size = 320;
                $src_w = imagesx($source);
                $src_h = imagesy($source);
                $crop = min($src_w, $src_h);
                $src_x = (int)(($src_w - $crop) / 2);
                $src_y = (int)(($src_h - $crop) / 2);
                $dest = imagecreatetruecolor($size, $size);
                imagealphablending($dest, false);
                imagesavealpha($dest, true);
                imagecopyresampled($dest, $source, 0, 0, $src_x, $src_y, $size, $size, $crop, $crop);
                if ($ext === 'png') {
                    imagepng($dest, $save_path, 8);
                } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                    imagewebp($dest, $save_path, 88);
                } else {
                    imagejpeg($dest, $save_path, 90);
                }
                imagedestroy($source);
                imagedestroy($dest);
            } elseif (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $save_path)) {
                $errors[] = 'Could not save your profile photo.';
            }
        }
    }

    if (!$errors) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ?, profile_image = ? WHERE id = ?");
        $uid = current_user_id();
        mysqli_stmt_bind_param($stmt, "sssi", $first, $last, $profile_image, $uid);
        mysqli_stmt_execute($stmt);
        $_SESSION['user_name'] = $first;
        $success = 'Profile updated.';
        $user = find_user_by_id($conn, $uid);
    }
}

if (isset($_POST['change_password'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security check failed. Please try again.';
    }
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!password_verify($current, $user['password'])) $errors[] = 'Current password is incorrect.';
    if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
    if ($new !== $confirm) $errors[] = 'New passwords do not match.';
    if (!$errors) {
        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
        $uid = current_user_id();
        mysqli_stmt_bind_param($stmt, "si", $hash, $uid);
        mysqli_stmt_execute($stmt);
        $success = 'Password changed.';
    }
}

$orders_stmt = mysqli_prepare($conn, "SELECT id, total, status, payment_method, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$uid = current_user_id();
mysqli_stmt_bind_param($orders_stmt, "i", $uid);
mysqli_stmt_execute($orders_stmt);
$orders = mysqli_stmt_get_result($orders_stmt);

include __DIR__ . '/includes/header.php';
?>

<div class="inner-page">
<div class="inner-page-wrap">
    <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a><span class="breadcrumb-sep">/</span><span>Account</span>
    </nav>

    <div class="page-header reveal">
        <p class="page-header-eyebrow">Private Salon</p>
        <h1 class="page-header-title">My Account</h1>
        <p class="page-header-sub">Manage your profile, password, orders, reviews, and preferences.</p>
    </div>

    <?php if (!empty($_SESSION['verification_link']) && empty($user['email_verified_at'])): ?>
        <div class="alert-success glass-card account-notice" role="status">
            <p><strong>Email verification:</strong> SMTP is not configured in this local app, so use this test link:</p>
            <a href="<?php echo e($_SESSION['verification_link']); ?>"><?php echo e($_SESSION['verification_link']); ?></a>
        </div>
    <?php elseif (empty($user['email_verified_at'])): ?>
        <div class="alert-error account-notice" role="status">
            <p>Your email is not verified yet. Create a new verification link from registration or verify using your token.</p>
        </div>
    <?php endif; ?>

    <?php if ($success): ?><div class="alert-success"><p><?php echo e($success); ?></p></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert-error"><?php foreach ($errors as $error): ?><p>&bull; <?php echo e($error); ?></p><?php endforeach; ?></div><?php endif; ?>

    <div class="account-grid">
        <section class="glass-card">
            <span class="checkout-section-label">Profile</span>
            <form method="POST" class="field-group" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="profile-photo-row">
                    <div class="profile-photo-preview" aria-hidden="true">
                        <?php $profile_avatar = profile_image_url($user); ?>
                        <?php if ($profile_avatar): ?>
                            <img src="<?php echo e($profile_avatar); ?>" alt="">
                        <?php else: ?>
                            <?php echo e(user_initials($user)); ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="field-label" for="profile_image">Profile Photo</label>
                        <input class="field-input" id="profile_image" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp">
                        <p class="field-hint">Square JPG, PNG, or WEBP under 2MB.</p>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="field-label" for="first_name">First Name</label>
                        <input class="field-input" id="first_name" name="first_name" value="<?php echo e($user['first_name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="field-label" for="last_name">Last Name</label>
                        <input class="field-input" id="last_name" name="last_name" value="<?php echo e($user['last_name']); ?>" required>
                    </div>
                </div>
                <label class="field-label">Email</label>
                <input class="field-input" value="<?php echo e($user['email']); ?>" disabled>
                <button class="btn-primary-rose" name="update_profile" type="submit">Save Profile</button>
            </form>
        </section>

        <section class="glass-card">
            <span class="checkout-section-label">Change Password</span>
            <form method="POST" class="field-group">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input class="field-input" type="password" name="current_password" placeholder="Current password" autocomplete="current-password" required>
                <input class="field-input" type="password" name="new_password" placeholder="New password" autocomplete="new-password" required>
                <input class="field-input" type="password" name="confirm_password" placeholder="Confirm new password" autocomplete="new-password" required>
                <button class="btn-primary-rose" name="change_password" type="submit">Change Password</button>
            </form>
        </section>
    </div>

    <section class="glass-card account-orders">
        <span class="checkout-section-label">Recent Orders</span>
        <?php if (mysqli_num_rows($orders) === 0): ?>
            <p class="muted-copy">No orders yet. Your first Delina ritual awaits.</p>
        <?php else: ?>
            <?php
            $pm_icons = [
                'cod'           => ['icon' => 'fa-solid fa-money-bill-wave',  'label' => 'Cash on Delivery'],
                'gcash'         => ['icon' => 'fa-solid fa-mobile-screen',    'label' => 'GCash'],
                'maya'          => ['icon' => 'fa-solid fa-wallet',           'label' => 'Maya'],
                'bank_transfer' => ['icon' => 'fa-solid fa-building-columns', 'label' => 'Bank Transfer'],
            ];
            while ($order = mysqli_fetch_assoc($orders)):
                $pm    = $order['payment_method'] ?? 'cod';
                $pm_info = $pm_icons[$pm] ?? $pm_icons['cod'];
                $status  = $order['status'] ?? 'pending';
                $date    = !empty($order['created_at'])
                         ? date('M d, Y', strtotime($order['created_at'])) : '—';
            ?>
            <div class="account-order-row">
                <span class="account-order-id">
                    #<?php echo str_pad((int)$order['id'], 5, '0', STR_PAD_LEFT); ?>
                </span>
                <span class="account-order-date"><?php echo htmlspecialchars($date); ?></span>
                <span class="account-order-payment">
                    <i class="<?php echo $pm_info['icon']; ?>" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($pm_info['label']); ?>
                </span>
                <span class="account-order-status status-<?php echo htmlspecialchars($status); ?>">
                    <?php echo ucfirst(htmlspecialchars($status)); ?>
                </span>
                <strong class="account-order-total">
                    &#8369;<?php echo number_format((float)$order['total'], 2); ?>
                </strong>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
