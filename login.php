<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/includes/db.php';
include_once __DIR__ . '/includes/functions.php';
remember_login($conn);

if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] === 'admin' ? '/delina_store/admin/inventory.php' : '/delina_store/index.php'));
    exit();
}

$errors = [];

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email))    $errors[] = "Email is required.";
    if (empty($password)) $errors[] = "Password is required.";

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            login_user($user, $remember, $conn);

            $redirect = isset($_GET['redirect']) && $_GET['redirect'] === 'checkout'
                      ? '/delina_store/checkout.php'
                      : '/delina_store/index.php';

            if ($user['role'] === 'admin') $redirect = '/delina_store/admin/inventory.php';
            header('Location: ' . $redirect);
            exit();
        } else {
            $errors[] = "Invalid email or password.";
        }
    }
}

$page_title = 'Sign In';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-page-wrap">
<div class="auth-card">

    <p class="auth-eyebrow">Welcome Back</p>
    <h1 class="auth-title">Sign In</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert-error" role="alert">
            <?php foreach ($errors as $error): ?>
                <p>&bull; <?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'timeout'): ?>
            <div class="alert-error" role="alert">
                <p>Your session expired. Please sign in again.</p>
            </div>
        <?php elseif ($_GET['msg'] === 'login_required'): ?>
            <div class="alert-error" role="alert">
                <p>Please sign in to continue to checkout.</p>
            </div>
        <?php elseif ($_GET['msg'] === 'reset_success'): ?>
            <div class="alert-success" role="status">
                <p>Your password was updated. Please sign in.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="POST" action="/delina_store/login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . htmlspecialchars($_GET['redirect']) : ''; ?>"
          aria-label="Sign in form">
        <div class="field-group">

            <div>
                <label class="field-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="field-input"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       autocomplete="email" required>
            </div>

            <div>
                <label class="field-label" for="password">Password</label>
                <div style="position:relative;">
                    <input type="password" id="password" name="password" class="field-input"
                           autocomplete="current-password" required
                           style="padding-right:44px;">
                    <button type="button"
                            onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.innerHTML=i.type==='password'?'<i class=\'fa-solid fa-eye\'></i>':'<i class=\'fa-solid fa-eye-slash\'></i>'"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--blush3);cursor:pointer;font-size:14px;transition:color .3s;"
                            aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="auth-options">
                <label class="check-row">
                    <input type="checkbox" name="remember" value="1">
                    <span>Remember me for 30 days</span>
                </label>
                <a href="/delina_store/forgot_password.php">Forgot password?</a>
            </div>

            <button type="submit" name="login" class="btn-primary-rose"
                    style="align-self:stretch;justify-content:center;padding:15px;">
                Sign In
            </button>

            <p style="font-size:10px;color:var(--ink3);text-align:center;margin:0;">
                Don&rsquo;t have an account?
                <a href="/delina_store/register.php"
                   style="color:var(--rose2);transition:color .3s;"
                   onmouseover="this.style.color='var(--rose3)'"
                   onmouseout="this.style.color='var(--rose2)'">Create one</a>
            </p>

        </div>
    </form>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
