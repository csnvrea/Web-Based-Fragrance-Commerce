<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/db.php';
include_once __DIR__ . '/functions.php';
remember_login($conn);

$cart_count   = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
$current_page = basename($_SERVER['PHP_SELF']);
$flash = flash_get();
$wishlist_count = wishlist_count($conn);
$current_user = is_logged_in() ? find_user_by_id($conn, current_user_id()) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Delina Universe — Three interpretations of the damascena rose. Luxury fragrances from Parfums de Marly.">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' — Delina' : 'Delina Universe'; ?></title>

    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,500;1,600;1,700;1,800;1,900&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&family=Jost:wght@200;300;400;500;600;700;800&display=swap"
          media="print" onload="this.media='all'">

    <link rel="stylesheet" href="/delina_store/assets/css/style.css?v=<?php echo filemtime($_SERVER['DOCUMENT_ROOT'] . '/delina_store/assets/css/style.css'); ?>">
</head>
<body>
<a href="#main-content" class="skip-link">Skip to content</a>
<div class="ambient-particles" aria-hidden="true">
    <?php for ($i = 1; $i <= 18; $i++): ?>
        <span style="--i:<?php echo $i; ?>"></span>
    <?php endfor; ?>
</div>
<div class="page">

<nav class="nav" id="mainNav" role="navigation" aria-label="Main navigation">

    <a href="/delina_store/index.php" class="nav-logo" aria-label="Delina — Home">Delina</a>

    <div class="nav-links" id="navLinks" role="menubar">
        <a href="/delina_store/index.php"
           class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>"
           role="menuitem">Home</a>
        <a href="/delina_store/shop.php"
           class="<?php echo $current_page === 'shop.php' ? 'active' : ''; ?>"
           role="menuitem">Fragrances</a>
        <a href="/delina_store/shop.php?category=eau-de-parfum" role="menuitem">Collections</a>
        <a href="/delina_store/reviews.php"
           class="<?php echo $current_page === 'reviews.php' ? 'active' : ''; ?>"
           role="menuitem">Reviews</a>
        <a href="/delina_store/contact.php"
           class="<?php echo $current_page === 'contact.php' ? 'active' : ''; ?>"
           role="menuitem">Contact</a>
    </div>

    <div class="nav-right">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/delina_store/account.php" class="nav-icon nav-account" aria-label="Account">
                <span class="avatar-chip" aria-hidden="true">
                    <?php $avatar = profile_image_url($current_user); ?>
                    <?php if ($avatar): ?>
                        <img src="<?php echo e($avatar); ?>" alt="">
                    <?php else: ?>
                        <?php echo e(user_initials($current_user)); ?>
                    <?php endif; ?>
                </span>
                <span><?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Account'; ?></span>
            </a>
            <a href="/delina_store/logout.php" class="nav-icon" aria-label="Sign out">Sign Out</a>
        <?php else: ?>
            <a href="/delina_store/login.php" class="cart-icon-wrapper" title="Sign In" aria-label="Sign in">
                <i class="fa-solid fa-user cart-icon" aria-hidden="true"></i>
            </a>
        <?php endif; ?>

        <a href="/delina_store/cart.php" class="cart-icon-wrapper" title="Your Bag" aria-label="Shopping bag<?php echo $cart_count > 0 ? ", $cart_count items" : ''; ?>">
            <i class="fa-solid fa-bag-shopping cart-icon" aria-hidden="true"></i>
            <?php if ($cart_count > 0): ?>
                <span class="cart-badge" aria-live="polite"><?php echo $cart_count; ?></span>
            <?php endif; ?>
        </a>

        <a href="/delina_store/wishlist.php" class="cart-icon-wrapper" title="Wishlist" aria-label="Wishlist<?php echo $wishlist_count > 0 ? ", $wishlist_count items" : ''; ?>">
            <i class="fa-regular fa-heart cart-icon" aria-hidden="true"></i>
            <?php if ($wishlist_count > 0): ?>
                <span class="cart-badge" aria-live="polite"><?php echo $wishlist_count; ?></span>
            <?php endif; ?>
        </a>

        <button class="nav-toggler" id="navToggler" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="navLinks">Menu</button>
    </div>

</nav>

<!-- Back to top -->
<button class="back-to-top" id="backToTop" aria-label="Back to top">
    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
</button>

<!-- Toast container -->
<div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>
<?php if ($flash): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            if (window.showToast) {
                showToast(<?php echo json_encode($flash['message']); ?>, <?php echo json_encode($flash['type']); ?>);
            }
        });
    </script>
<?php endif; ?>

<main id="main-content">

<script>
(function(){
    // Mobile nav toggle
    var btn   = document.getElementById('navToggler');
    var links = document.getElementById('navLinks');
    if (btn && links) {
        btn.addEventListener('click', function(){
            var open = links.classList.toggle('is-open');
            btn.textContent  = open ? 'Close' : 'Menu';
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        // Close nav when a link is clicked
        links.querySelectorAll('a').forEach(function(a){
            a.addEventListener('click', function(){
                links.classList.remove('is-open');
                btn.textContent = 'Menu';
                btn.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Nav glass intensifies on scroll
    var nav = document.getElementById('mainNav');
    var btt = document.getElementById('backToTop');
    if (nav) {
        window.addEventListener('scroll', function(){
            var scrolled = window.scrollY > 40;
            nav.classList.toggle('scrolled', scrolled);
            if (btt) btt.classList.toggle('visible', window.scrollY > 400);
        }, {passive: true});
    }

    // Back to top
    if (btt) {
        btt.addEventListener('click', function(){
            window.scrollTo({top: 0, behavior: 'smooth'});
        });
    }

    // Scroll-reveal system
    var els = document.querySelectorAll('.reveal');
    if (els.length && window.IntersectionObserver) {
        var io = new IntersectionObserver(function(entries){
            entries.forEach(function(e){
                if (e.isIntersecting) {
                    e.target.classList.add('revealed');
                    io.unobserve(e.target);
                }
            });
        }, { threshold: 0.10, rootMargin: '0px 0px -30px 0px' });
        els.forEach(function(el){ io.observe(el); });
    } else {
        els.forEach(function(el){ el.classList.add('revealed'); });
    }

    // Ripple effect on buttons
    document.addEventListener('click', function(e){
        var btn = e.target.closest('.btn-rose, .btn-primary-rose, .add-to-bag, .nl-submit, .shop-search-btn');
        if (!btn) return;
        var r    = document.createElement('span');
        r.className = 'ripple';
        var rect = btn.getBoundingClientRect();
        var size = Math.max(rect.width, rect.height);
        r.style.cssText = 'width:' + size + 'px;height:' + size + 'px;'
                        + 'left:' + (e.clientX - rect.left - size / 2) + 'px;'
                        + 'top:'  + (e.clientY - rect.top  - size / 2) + 'px;';
        btn.classList.add('ripple-wrap');
        btn.appendChild(r);
        setTimeout(function(){ r.remove(); }, 600);
    });

    // Toast utility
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
