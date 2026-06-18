<?php
require_once __DIR__ . '/../includes/admin_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /delina_store/admin/orders.php');
    exit();
}

// Validate CSRF
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    header('Location: /delina_store/admin/orders.php?msg=error');
    exit();
}

$allowed_statuses = ['pending', 'processing', 'completed'];
$status   = $_POST['status']   ?? '';
$order_id = (int)($_POST['order_id'] ?? 0);

if (!in_array($status, $allowed_statuses, true) || $order_id <= 0) {
    header('Location: /delina_store/admin/orders.php');
    exit();
}

$stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $status, $order_id);
mysqli_stmt_execute($stmt);

header('Location: /delina_store/admin/orders.php?msg=updated');
exit();
