<?php
$page_title = 'Forgot Password';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$reset_link = '';

if (isset($_POST['request_reset'])) {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $user = find_user_by_email($conn, $email);
        if ($user) {
            $token = random_token();
            $hash = hash('sha256', $token);
            $uid = (int)$user['id'];
            $cleanup = mysqli_prepare($conn, "UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL");
            mysqli_stmt_bind_param($cleanup, "i", $uid);
            mysqli_stmt_execute($cleanup);

            $stmt = mysqli_prepare($conn, "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
            mysqli_stmt_bind_param($stmt, "is", $uid, $hash);
            mysqli_stmt_execute($stmt);
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $reset_link = $scheme . '://' . $host . '/delina_store/reset_password.php?token=' . $token;
        }
        if (!$reset_link) {
            $reset_link = 'If that email exists, a reset link will be available through your configured mailer.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="auth-page-wrap">
<div class="auth-card">
    <p class="auth-eyebrow">Account Recovery</p>
    <h1 class="auth-title">Forgot Password</h1>
    <?php if ($errors): ?><div class="alert-error"><?php foreach ($errors as $error): ?><p>&bull; <?php echo e($error); ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if ($reset_link): ?>
        <div class="alert-success">
            <p>Use this local reset link:</p>
            <?php if (strpos($reset_link, 'http') === 0): ?><a href="<?php echo e($reset_link); ?>"><?php echo e($reset_link); ?></a><?php else: ?><p><?php echo e($reset_link); ?></p><?php endif; ?>
        </div>
    <?php endif; ?>
    <form method="POST" class="field-group">
        <label class="field-label" for="email">Email Address</label>
        <input class="field-input" id="email" name="email" type="email" autocomplete="email" required>
        <button class="btn-primary-rose" name="request_reset" type="submit">Create Reset Link</button>
        <a href="/delina_store/login.php" class="auth-soft-link">Return to sign in</a>
    </form>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
