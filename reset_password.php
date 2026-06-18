<?php
$page_title = 'Reset Password';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$reset = null;
$token_hash = $token !== '' ? hash('sha256', $token) : '';

if ($token === '') {
    $errors[] = 'Reset token is missing.';
} else {
    $lookup = mysqli_prepare($conn, "SELECT pr.*, u.email, (pr.expires_at <= NOW()) AS is_expired FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE pr.token_hash = ? AND pr.used_at IS NULL ORDER BY pr.id DESC LIMIT 1");
    mysqli_stmt_bind_param($lookup, "s", $token_hash);
    mysqli_stmt_execute($lookup);
    $reset = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));

    if (!$reset) {
        $errors[] = 'Reset link is invalid or has already been used.';
    } elseif ((int)$reset['is_expired'] === 1) {
        $errors[] = 'Reset link has expired. Please request a new one.';
        $reset = null;
    }
}

if (isset($_POST['reset_password']) && $reset) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security check failed. Please reload the reset link and try again.';
    }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $uid = (int)$reset['user_id'];
        $rid = (int)$reset['id'];
        $update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($update, "si", $password_hash, $uid);
        mysqli_stmt_execute($update);
        $used = mysqli_prepare($conn, "UPDATE password_resets SET used_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($used, "i", $rid);
        mysqli_stmt_execute($used);
        redirect_to('/delina_store/login.php?msg=reset_success');
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="auth-page-wrap">
<div class="auth-card">
    <p class="auth-eyebrow">Account Recovery</p>
    <h1 class="auth-title">Reset Password</h1>
    <?php if ($errors): ?><div class="alert-error"><?php foreach ($errors as $error): ?><p>&bull; <?php echo e($error); ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if ($reset): ?>
        <p class="auth-helper">Resetting password for <?php echo e($reset['email']); ?>.</p>
        <form method="POST" class="field-group">
            <input type="hidden" name="token" value="<?php echo e($token); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <label class="field-label" for="password">New Password</label>
            <input class="field-input" id="password" type="password" name="password" autocomplete="new-password" required minlength="8">
            <label class="field-label" for="confirm_password">Confirm Password</label>
            <input class="field-input" id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required minlength="8">
            <button class="btn-primary-rose" name="reset_password" type="submit">Reset Password</button>
        </form>
    <?php else: ?>
        <div class="auth-actions">
            <a href="/delina_store/forgot_password.php" class="btn-primary-rose">Request New Link</a>
            <a href="/delina_store/login.php" class="auth-soft-link">Return to sign in</a>
        </div>
    <?php endif; ?>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
