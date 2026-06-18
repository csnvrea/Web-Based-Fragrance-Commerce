<?php
/**
 * Delina Store — Quick System / DB Check
 * DELETE or restrict this file before going live.
 */
if (!isset($_GET['check'])) {
    die('Delina system check. Add ?check=1 to run.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Delina — System Check</title>
<style>
body{font-family:monospace;background:#fdfaf8;padding:32px;color:#3a2020;}
.ok{color:#2a7a50;} .err{color:#a03030;} .warn{color:#c07010;}
table{border-collapse:collapse;width:100%;max-width:640px;}
td,th{padding:8px 16px;border:1px solid rgba(192,112,112,0.2);font-size:13px;text-align:left;}
th{background:rgba(253,232,232,0.6);}
</style>
</head>
<body>
<h2 style="font-family:Georgia,serif;color:#a05555;">Delina — System Check</h2>
<table>
<tr><th>Check</th><th>Result</th></tr>
<?php
include __DIR__ . '/includes/db.php';

$checks = [
    'PHP Version (≥7.4)'  => version_compare(PHP_VERSION, '7.4.0', '>='),
    'MySQLi Extension'    => extension_loaded('mysqli'),
    'GD Extension'        => extension_loaded('gd'),
    'Session Support'     => function_exists('session_start'),
    'DB Connection'       => (bool)$conn,
    'uploads/ Writable'   => is_writable(__DIR__ . '/uploads'),
];

foreach ($checks as $label => $pass):
    $cls = $pass ? 'ok' : 'err';
    $txt = $pass ? '✓ OK' : '✗ FAIL';
?>
    <tr><td><?php echo htmlspecialchars($label); ?></td>
        <td class="<?php echo $cls; ?>"><?php echo $txt; ?></td></tr>
<?php endforeach;

// Table existence checks
if ($conn) {
    $tables = ['users','products','orders','order_items','contact_messages','newsletter'];
    foreach ($tables as $t) {
        $r   = mysqli_query($conn, "SHOW TABLES LIKE '$t'");
        $exists = mysqli_num_rows($r) > 0;
        $cls = $exists ? 'ok' : 'warn';
        $txt = $exists ? '✓ exists' : '⚠ missing (run delina_db.sql)';
        echo "<tr><td>Table: $t</td><td class='$cls'>$txt</td></tr>";
    }
}
?>
</table>
<p style="margin-top:24px;font-size:12px;color:#c07070;">
    ⚠ Remove or restrict access to this file before deploying to production.
</p>
</body>
</html>
