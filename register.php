<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: /delina_store/index.php');
    exit();
}

$page_title = 'Create Account';
include __DIR__ . '/includes/db.php';
include_once __DIR__ . '/includes/functions.php';

$errors  = [];
$success = false;

if (isset($_POST['register'])) {

    $first_name = trim($_POST['first_name']       ?? '');
    $last_name  = trim($_POST['last_name']        ?? '');
    $email      = trim($_POST['email']            ?? '');
    $password   =      $_POST['password']         ?? '';
    $confirm    =      $_POST['confirm_password'] ?? '';

    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name))  $errors[] = "Last name is required.";
    if (empty($email))      $errors[] = "Email is required.";
    if (empty($password))   $errors[] = "Password is required.";

    if (!empty($first_name) && !preg_match('/^[\p{L}\s\-\']+$/u', $first_name)) {
        $errors[] = "First name contains invalid characters.";
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!empty($password) && strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if (!empty($password) && strcmp($password, $confirm) !== 0) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $errors[] = "An account with this email already exists.";
        }
        mysqli_stmt_close($check_stmt);
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $verification_token = random_token();
        $insert_stmt = mysqli_prepare($conn,
            "INSERT INTO users (first_name, last_name, email, password, email_verification_token) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($insert_stmt, "sssss", $first_name, $last_name, $email, $hashed_password, $verification_token);

        if (mysqli_stmt_execute($insert_stmt)) {
            session_regenerate_id(true);
            $_SESSION['user_id']    = mysqli_insert_id($conn);
            $_SESSION['user_name']  = $first_name;
            $_SESSION['user_role']  = 'user';
            $_SESSION['login_time'] = time();
            $_SESSION['verification_link'] = '/delina_store/verify_email.php?token=' . $verification_token;
            header('Location: /delina_store/account.php?welcome=1');
            exit();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth-page-wrap">
<div class="auth-card" style="max-width:520px;">

    <p class="auth-eyebrow">Join Us</p>
    <h1 class="auth-title">Create Account</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert-error" role="alert">
            <?php foreach ($errors as $error): ?>
                <p>&bull; <?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/delina_store/register.php" aria-label="Registration form">
        <div class="field-group">

            <div class="row g-3">
                <div class="col-6">
                    <label class="field-label" for="first_name">First Name <span aria-hidden="true">*</span></label>
                    <input type="text" id="first_name" name="first_name" class="field-input"
                           autocomplete="given-name" required
                           value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                </div>
                <div class="col-6">
                    <label class="field-label" for="last_name">Last Name <span aria-hidden="true">*</span></label>
                    <input type="text" id="last_name" name="last_name" class="field-input"
                           autocomplete="family-name" required
                           value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                </div>
            </div>

            <div>
                <label class="field-label" for="reg_email">Email Address <span aria-hidden="true">*</span></label>
                <input type="email" id="reg_email" name="email" class="field-input"
                       autocomplete="email" required
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div>
                <label class="field-label" for="reg_password">Password <span aria-hidden="true">*</span> &mdash; minimum 8 characters</label>
                <div style="position:relative;">
                    <input type="password" id="reg_password" name="password" class="field-input"
                           autocomplete="new-password" required style="padding-right:44px;"
                           oninput="updateStrength(this.value)">
                    <button type="button"
                            onclick="var i=document.getElementById('reg_password');i.type=i.type==='password'?'text':'password';"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--blush3);cursor:pointer;font-size:14px;"
                            aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <div id="pwStrength" style="height:3px;border-radius:2px;margin-top:6px;background:rgba(192,112,112,0.12);transition:background .3s;"></div>
            </div>

            <div>
                <label class="field-label" for="confirm_password">Confirm Password <span aria-hidden="true">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" class="field-input"
                       autocomplete="new-password" required>
            </div>

            <button type="submit" name="register" class="btn-primary-rose"
                    style="align-self:stretch;justify-content:center;padding:15px;">
                Create Account
            </button>

            <p style="font-size:10px;color:var(--ink3);text-align:center;margin:0;">
                Already have an account?
                <a href="/delina_store/login.php"
                   style="color:var(--rose2);transition:color .3s;"
                   onmouseover="this.style.color='var(--rose3)'"
                   onmouseout="this.style.color='var(--rose2)'">Sign in</a>
            </p>

        </div>
    </form>
</div>
</div>

<script>
function updateStrength(val) {
    var bar = document.getElementById('pwStrength');
    if (!bar) return;
    var score = 0;
    if (val.length >= 8)  score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    var colors = ['#d48a8c','#d48a8c','#d4aa84','#a8c4b8','#2a7a50'];
    var widths = ['20%','40%','60%','80%','100%'];
    bar.style.background = colors[score - 1] || 'rgba(192,112,112,0.12)';
    bar.style.width      = widths[score - 1] || '0%';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
