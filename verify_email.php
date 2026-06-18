<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$token = trim($_GET['token'] ?? '');
if ($token !== '') {
    $stmt = mysqli_prepare($conn, "UPDATE users SET email_verified_at = NOW(), email_verification_token = NULL WHERE email_verification_token = ? AND email_verified_at IS NULL");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    unset($_SESSION['verification_link']);
    flash_set(mysqli_stmt_affected_rows($stmt) > 0 ? 'success' : 'info', mysqli_stmt_affected_rows($stmt) > 0 ? 'Email verified successfully.' : 'This email is already verified or the link expired.');
}

redirect_to(is_logged_in() ? '/delina_store/account.php' : '/delina_store/login.php');

