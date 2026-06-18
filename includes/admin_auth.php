<?php
// ============================================================
// SECURE ADMIN AUTH MIDDLEWARE (SESSION-BASED)
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include DB connection if not already included
if (!isset($conn)) {
    require_once __DIR__ . '/db.php';
}

// STEP 1: Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: /delina_store/login.php');
    exit();
}

// STEP 2: Check admin role
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /delina_store/index.php');
    exit();
}

// STEP 3: Session timeout — 30 minutes
$timeout_duration = 1800;
if (isset($_SESSION['login_time'])) {
    if ((time() - $_SESSION['login_time']) > $timeout_duration) {
        session_unset();
        session_destroy();
        header('Location: /delina_store/login.php?msg=timeout');
        exit();
    }
}

// STEP 4: Sliding session — refresh activity timestamp
$_SESSION['login_time'] = time();

// STEP 5: Ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}
