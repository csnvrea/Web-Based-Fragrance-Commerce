<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// SECURITY CHECK — admin only
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /delina_store/login.php');
    exit();
}

// Server-side session timeout: 30 minutes
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 1800) {
    session_unset();
    session_destroy();
    header('Location: /delina_store/login.php?msg=timeout');
    exit();
}

$_SESSION['login_time'] = time();
$current_admin_page = basename($_SERVER['PHP_SELF']);
$admin_user = find_user_by_id($conn, (int)$_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' — Delina Admin' : 'Delina Admin'; ?></title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,500;1,600;1,700;1,800;1,900&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Jost:wght@200;300;400;500;600;700;800&display=swap"
          media="print" onload="this.media='all'">
    <link rel="stylesheet" href="/delina_store/assets/css/style.css?v=<?php echo filemtime($_SERVER['DOCUMENT_ROOT'] . '/delina_store/assets/css/style.css'); ?>">
</head>
<body>
<div class="ambient-particles admin-particles" aria-hidden="true">
    <?php for ($i = 1; $i <= 18; $i++): ?>
        <span style="--i:<?php echo $i; ?>"></span>
    <?php endfor; ?>
</div>
<div class="page">

<nav class="nav" id="mainNav" role="navigation" aria-label="Admin navigation">
    <div class="admin-brand">
        <span>Delina</span>
        <small>Admin Studio</small>
    </div>

    <div class="nav-links" id="navLinks" role="menubar">
        <a href="/delina_store/admin/inventory.php"
           class="admin-nav-link <?php echo $current_admin_page === 'inventory.php' ? 'active' : ''; ?>"
           role="menuitem">
            <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
            Inventory
        </a>
        <a href="/delina_store/admin/add_product.php"
           class="admin-nav-link <?php echo $current_admin_page === 'add_product.php' ? 'active' : ''; ?>"
           role="menuitem">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            Add Product
        </a>
        <a href="/delina_store/admin/orders.php"
           class="admin-nav-link <?php echo $current_admin_page === 'orders.php' ? 'active' : ''; ?>"
           role="menuitem">
            <i class="fa-solid fa-receipt" aria-hidden="true"></i>
            Orders
        </a>
        <a href="/delina_store/admin/reviews.php"
           class="admin-nav-link <?php echo $current_admin_page === 'reviews.php' ? 'active' : ''; ?>"
           role="menuitem">
            <i class="fa-solid fa-star" aria-hidden="true"></i>
            Reviews
        </a>
        <a href="/delina_store/admin/reports.php"
           class="admin-nav-link <?php echo $current_admin_page === 'reports.php' ? 'active' : ''; ?>"
           role="menuitem">
            <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
            Reports
        </a>
        <a href="/delina_store/index.php"
           class="admin-nav-link"
           role="menuitem" target="_blank" rel="noopener"
           title="View storefront">
            <i class="fa-solid fa-store" aria-hidden="true"></i>
            View Store
        </a>
    </div>

    <div class="nav-right">
        <span class="admin-user-chip">
            <span class="avatar-chip" aria-hidden="true">
                <?php $admin_avatar = profile_image_url($admin_user); ?>
                <?php if ($admin_avatar): ?>
                    <img src="<?php echo e($admin_avatar); ?>" alt="">
                <?php else: ?>
                    <?php echo e(user_initials($admin_user)); ?>
                <?php endif; ?>
            </span>
            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
        </span>
        <a href="/delina_store/logout.php" class="nav-icon" aria-label="Sign out">Sign Out</a>
        <button class="nav-toggler" id="navToggler" aria-label="Toggle navigation" aria-expanded="false">Menu</button>
    </div>
</nav>

<!-- Toast container -->
<div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>

<script>
(function(){
    var btn   = document.getElementById('navToggler');
    var links = document.getElementById('navLinks');
    if (btn && links) {
        btn.addEventListener('click', function(){
            var open = links.classList.toggle('is-open');
            btn.textContent = open ? 'Close' : 'Menu';
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    var nav = document.getElementById('mainNav');
    if (nav) {
        window.addEventListener('scroll', function(){
            nav.classList.toggle('scrolled', window.scrollY > 40);
        }, {passive: true});
    }

    // Scroll-reveal
    var els = document.querySelectorAll('.reveal');
    if (els.length && window.IntersectionObserver) {
        var io = new IntersectionObserver(function(entries){
            entries.forEach(function(e){
                if (e.isIntersecting) { e.target.classList.add('revealed'); io.unobserve(e.target); }
            });
        }, { threshold: 0.08 });
        els.forEach(function(el){ io.observe(el); });
    } else {
        els.forEach(function(el){ el.classList.add('revealed'); });
    }

    window.showToast = function(msg, type) {
        var container = document.getElementById('toastContainer');
        if (!container) return;
        var icons = {success:'fa-circle-check', error:'fa-circle-xmark', info:'fa-circle-info'};
        var t = document.createElement('div');
        t.className = 'toast toast-' + (type || 'info');
        t.innerHTML = '<i class="fa-solid ' + (icons[type] || icons.info) + '"></i><span>' + msg + '</span>';
        container.appendChild(t);
        setTimeout(function(){ t.remove(); }, 3000);
    };
})();
</script>

<div class="inner-page">
<div class="inner-page-wrap" style="max-width:1200px;">
