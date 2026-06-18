<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function is_logged_in(): bool {
    return current_user_id() !== null;
}

function redirect_to(string $path): never {
    header('Location: ' . $path);
    exit();
}

function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function random_token(): string {
    return bin2hex(random_bytes(32));
}

function find_user_by_email(mysqli $conn, string $email): ?array {
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $user ?: null;
}

function find_user_by_id(mysqli $conn, int $id): ?array {
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $user ?: null;
}

function login_user(array $user, bool $remember = false, ?mysqli $conn = null): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['first_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['login_time'] = time();

    if ($remember && $conn) {
        $selector = bin2hex(random_bytes(9));
        $validator = random_token();
        $hash = hash('sha256', $validator);
        $expires = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
        $user_id = (int)$user['id'];

        $stmt = mysqli_prepare($conn, "INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isss", $user_id, $selector, $hash, $expires);
        mysqli_stmt_execute($stmt);
        setcookie('delina_remember', $selector . ':' . $validator, time() + 60 * 60 * 24 * 30, '/delina_store', '', false, true);
    }
}

function remember_login(mysqli $conn): void {
    if (is_logged_in() || empty($_COOKIE['delina_remember']) || strpos($_COOKIE['delina_remember'], ':') === false) {
        return;
    }
    [$selector, $validator] = explode(':', $_COOKIE['delina_remember'], 2);
    $stmt = mysqli_prepare($conn, "SELECT rt.*, u.first_name, u.role, u.email FROM remember_tokens rt JOIN users u ON u.id = rt.user_id WHERE rt.selector = ? AND rt.expires_at > NOW() LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $selector);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($row && hash_equals($row['token_hash'], hash('sha256', $validator))) {
        login_user(['id' => $row['user_id'], 'first_name' => $row['first_name'], 'role' => $row['role']], false, null);
    } else {
        setcookie('delina_remember', '', time() - 3600, '/delina_store', '', false, true);
    }
}

function clear_remember_token(mysqli $conn): void {
    if (!empty($_COOKIE['delina_remember']) && strpos($_COOKIE['delina_remember'], ':') !== false) {
        [$selector] = explode(':', $_COOKIE['delina_remember'], 2);
        $stmt = mysqli_prepare($conn, "DELETE FROM remember_tokens WHERE selector = ?");
        mysqli_stmt_bind_param($stmt, "s", $selector);
        mysqli_stmt_execute($stmt);
    }
    setcookie('delina_remember', '', time() - 3600, '/delina_store', '', false, true);
}

function product_rating_summary(mysqli $conn, int $product_id): array {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average_rating FROM reviews WHERE product_id = ? AND status = 'approved'");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: ['total' => 0, 'average_rating' => 0];
    return ['total' => (int)$row['total'], 'average' => round((float)$row['average_rating'], 1)];
}

function render_stars(float $rating): string {
    $html = '<span class="stars" aria-label="' . e((string)$rating) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fa-solid fa-star' . ($i <= round($rating) ? '' : ' star-muted') . '" aria-hidden="true"></i>';
    }
    return $html . '</span>';
}

function wishlist_count(mysqli $conn): int {
    if (!is_logged_in()) {
        return isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;
    }
    $uid = current_user_id();
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM wishlist WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return (int)($row['total'] ?? 0);
}

function is_wishlisted(mysqli $conn, int $product_id): bool {
    if (!is_logged_in()) {
        return in_array($product_id, $_SESSION['wishlist'] ?? [], true);
    }
    $uid = current_user_id();
    $stmt = mysqli_prepare($conn, "SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $uid, $product_id);
    mysqli_stmt_execute($stmt);
    return (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

function recently_viewed_ids(int $exclude_id = 0): array {
    $ids = array_values(array_filter($_SESSION['recently_viewed'] ?? [], fn($id) => (int)$id !== $exclude_id));
    return array_slice(array_map('intval', $ids), 0, 4);
}

function remember_viewed_product(int $product_id): void {
    $ids = recently_viewed_ids($product_id);
    array_unshift($ids, $product_id);
    $_SESSION['recently_viewed'] = array_slice($ids, 0, 6);
}

function profile_image_url(?array $user): string {
    if (!empty($user['profile_image'])) {
        return '/delina_store/uploads/' . rawurlencode($user['profile_image']);
    }
    return '';
}

function user_initials(?array $user): string {
    $first = trim((string)($user['first_name'] ?? ''));
    $last = trim((string)($user['last_name'] ?? ''));
    $initials = strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
    return $initials !== '' ? $initials : 'D';
}
