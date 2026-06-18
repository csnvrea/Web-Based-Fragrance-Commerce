<?php
$page_title = 'Fragrances';
include __DIR__ . '/includes/Product.inc.php';
include __DIR__ . '/includes/header.php';

$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$search_term     = isset($_GET['search'])   ? trim($_GET['search'])   : '';

// Build query using prepared statements to prevent SQL injection
if (!empty($category_filter) && !empty($search_term)) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE category = ? AND (name LIKE ? OR description LIKE ?) ORDER BY id ASC");
    $like = '%' . $search_term . '%';
    mysqli_stmt_bind_param($stmt, "sss", $category_filter, $like, $like);
} elseif (!empty($category_filter)) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE category = ? ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, "s", $category_filter);
} elseif (!empty($search_term)) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE name LIKE ? OR description LIKE ? ORDER BY id ASC");
    $like = '%' . $search_term . '%';
    mysqli_stmt_bind_param($stmt, "ss", $like, $like);
} else {
    $stmt = mysqli_prepare($conn, "SELECT * FROM products ORDER BY id ASC");
}

mysqli_stmt_execute($stmt);
$result       = mysqli_stmt_get_result($stmt);
$all_products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $all_products[] = $row;
}
$total_found = count($all_products);

$categories = [
    ''                => 'All',
    'eau-de-parfum'   => 'Eau de Parfum',
    'eau-de-toilette' => 'Eau de Toilette',
    'gift-set'        => 'Gift Set',
];
?>

<div class="inner-page">
<div class="inner-page-wrap">

    <!-- Breadcrumb -->
    <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a>
        <span class="breadcrumb-sep" aria-hidden="true">&#47;</span>
        <span>Fragrances</span>
    </nav>

    <div class="page-header reveal">
        <p class="page-header-eyebrow">The Collection</p>
        <h1 class="page-header-title">All Fragrances</h1>
    </div>

    <!-- Search and filter bar -->
    <div class="shop-filter-bar reveal reveal-delay-1" role="search" data-current-category="<?php echo htmlspecialchars($category_filter); ?>">

        <form method="GET" action="/delina_store/shop.php" class="shop-search-wrap" aria-label="Search fragrances">
            <input type="text" name="search"
                   value="<?php echo htmlspecialchars($search_term); ?>"
                   placeholder="Search fragrances..."
                   class="shop-search-input"
                   id="liveSearch"
                   aria-label="Search term">
            <?php if (!empty($category_filter)): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category_filter); ?>">
            <?php endif; ?>
            <button type="submit" class="shop-search-btn" aria-label="Search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
        </form>

        <div style="display:flex;gap:8px;flex-wrap:wrap;" role="group" aria-label="Filter by category">
            <?php foreach ($categories as $val => $label): ?>
                <a href="/delina_store/shop.php?category=<?php echo urlencode($val); ?><?php echo !empty($search_term) ? '&search=' . urlencode($search_term) : ''; ?>"
                   class="shop-filter-btn <?php echo ($category_filter === $val) ? 'active' : ''; ?>"
                   style="<?php echo ($category_filter === $val)
                       ? 'background:var(--rose2);color:var(--cream);'
                       : 'border:1px solid var(--blush2);color:var(--rose2);'; ?>"
                   aria-current="<?php echo ($category_filter === $val) ? 'true' : 'false'; ?>">
                    <?php echo htmlspecialchars($label); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Results count -->
    <p style="font-size:10px;color:var(--ink3);margin-bottom:36px;letter-spacing:0.05em;" class="reveal reveal-delay-2" aria-live="polite" id="resultCount">
        <?php
        if (!empty($search_term))
            echo 'Showing ' . $total_found . ' result' . ($total_found !== 1 ? 's' : '') . ' for &ldquo;' . htmlspecialchars($search_term) . '&rdquo;';
        else
            echo $total_found . ' fragrance' . ($total_found !== 1 ? 's' : '') . ' available';
        ?>
    </p>

    <!-- Products grid -->
    <?php if ($total_found > 0): ?>
    <div class="row g-4" role="list" aria-label="Fragrances" id="productGrid">
        <?php foreach ($all_products as $i => $row):
            $prod = new Product(
                $row['name'],
                $row['tagline'],
                $row['description'],
                (float)$row['price'],
                (int)$row['stock'],
                $row['image'] ?? '',
                (bool)$row['on_sale']
            );
            $originalPrice   = (float)$row['price'];
            $discount        = (float)$row['discount_percent'];
            $discountedPrice = $discount > 0 ? $originalPrice - ($originalPrice * $discount / 100) : $originalPrice;
            $stock           = (int)$row['stock'];
        ?>
        <div class="col-12 col-md-6 col-lg-4" role="listitem">
            <div class="pcard reveal reveal-delay-<?php echo min(($i % 3) + 1, 4); ?>" style="height:100%;" role="article">

                <?php if ($discount > 0): ?>
                    <div class="sale-badge">Sale</div>
                <?php endif; ?>

                <div class="pcard-num" aria-hidden="true">
                    <?php echo str_pad($row['id'], 2, '0', STR_PAD_LEFT); ?>
                </div>

                <form action="/delina_store/toggle_wishlist.php" method="POST" class="wishlist-form">
                    <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                    <input type="hidden" name="return" value="/delina_store/shop.php">
                    <button class="wishlist-btn <?php echo is_wishlisted($conn, (int)$row['id']) ? 'is-active' : ''; ?>" type="submit" aria-label="Toggle wishlist for <?php echo htmlspecialchars($prod->name); ?>">
                        <i class="fa-<?php echo is_wishlisted($conn, (int)$row['id']) ? 'solid' : 'regular'; ?> fa-heart" aria-hidden="true"></i>
                    </button>
                </form>

                <div class="pcard-visual">
                    <a href="/delina_store/product.php?id=<?php echo (int)$row['id']; ?>" aria-label="View <?php echo htmlspecialchars($prod->name); ?>">
                    <?php if (!empty($row['image'])): ?>
                        <img src="/delina_store/uploads/<?php echo htmlspecialchars($row['image']); ?>"
                             alt="<?php echo htmlspecialchars($prod->name); ?> fragrance"
                             style="max-height:200px;width:auto;object-fit:contain;mix-blend-mode:multiply;"
                             loading="lazy">
                    <?php else: ?>
                        <svg width="110" height="180" viewBox="0 0 110 180" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="25" y="90" width="60" height="80" rx="3" fill="#f5d8d8"/>
                            <text x="55" y="128" text-anchor="middle"
                                  font-family="'Playfair Display',serif"
                                  font-size="9" font-style="italic" font-weight="700"
                                  fill="#a05555"><?php echo htmlspecialchars($prod->name); ?></text>
                            <rect x="28" y="66" width="54" height="26" rx="2" fill="#d48a8c"/>
                            <rect x="34" y="52" width="42" height="16" rx="1" fill="#c87878"/>
                            <rect x="42" y="38" width="26" height="16" rx="1" fill="#bc6868"/>
                        </svg>
                    <?php endif; ?>
                    </a>
                </div>

                <h2 class="pcard-name"><a href="/delina_store/product.php?id=<?php echo (int)$row['id']; ?>"><?php echo htmlspecialchars($prod->name); ?></a></h2>
                <div class="pcard-tagline"><?php echo htmlspecialchars($prod->tagline); ?></div>
                <p class="pcard-notes"><?php echo nl2br(htmlspecialchars($prod->description)); ?></p>
                <?php $summary = product_rating_summary($conn, (int)$row['id']); ?>
                <div class="product-rating-row">
                    <?php echo render_stars((float)$summary['average']); ?>
                    <span><?php echo $summary['total']; ?> review<?php echo $summary['total'] === 1 ? '' : 's'; ?></span>
                </div>

                <?php if ($stock > 0 && $stock <= 5): ?>
                    <span class="stock-low" aria-live="polite">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        Only <?php echo $stock; ?> left
                    </span>
                <?php endif; ?>

                <div class="pcard-footer">
                    <div class="pcard-price">
                        <?php if ($discount > 0): ?>
                            <span class="old-price" aria-label="Original price">&#8369;<?php echo number_format($originalPrice, 2); ?></span>
                            <span class="current-price" aria-label="Sale price">&#8369;<?php echo number_format($discountedPrice, 2); ?></span>
                        <?php else: ?>
                            <span class="current-price"><?php echo $prod->getFormattedPrice(); ?></span>
                        <?php endif; ?>
                        <span style="font-size:9px;color:var(--blush3);">75ml</span>
                    </div>

                    <?php if ($prod->isAvailable()): ?>
                        <form action="/delina_store/cart.php" method="POST">
                            <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                            <input type="hidden" name="action" value="add">
                            <button type="submit" class="add-to-bag"
                                    aria-label="Add <?php echo htmlspecialchars($prod->name); ?> to bag">
                                Add to Bag
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="add-to-bag" disabled aria-label="Sold out">Sold Out</button>
                    <?php endif; ?>
                </div>

            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div style="text-align:center;padding:80px 0;" class="reveal" role="status" id="emptyState">
            <p style="font-family:var(--ff-display);font-size:28px;font-style:italic;color:var(--ink3);margin-bottom:8px;">
                No fragrances found.
            </p>
            <p style="font-size:11px;color:var(--blush3);margin-bottom:32px;">
                Try adjusting your search or browse all fragrances.
            </p>
            <a href="/delina_store/shop.php" class="btn-primary-rose">View all fragrances</a>
        </div>
    <?php endif; ?>
    <div class="search-state" id="searchState" hidden></div>

</div>
</div>

<script>
(function(){
    var input = document.getElementById('liveSearch');
    var grid = document.getElementById('productGrid');
    var count = document.getElementById('resultCount');
    var state = document.getElementById('searchState');
    var filterBar = document.querySelector('.shop-filter-bar');
    if (!input || !grid || !count || !state || !filterBar) return;

    var timer;
    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function(ch) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[ch];
        });
    }
    function stars(avg) {
        var rounded = Math.round(Number(avg || 0));
        var html = '<span class="stars" aria-label="' + escapeHtml(avg) + ' out of 5 stars">';
        for (var i = 1; i <= 5; i++) html += '<i class="fa-solid fa-star' + (i <= rounded ? '' : ' star-muted') + '" aria-hidden="true"></i>';
        return html + '</span>';
    }
    function card(product) {
        var disabled = product.stock <= 0;
        return '<div class="col-12 col-md-6 col-lg-4" role="listitem">'
            + '<div class="pcard" style="height:100%;" role="article">'
            + (product.discount > 0 ? '<div class="sale-badge">Sale</div>' : '')
            + '<form action="/delina_store/toggle_wishlist.php" method="POST" class="wishlist-form"><input type="hidden" name="product_id" value="' + product.id + '"><input type="hidden" name="return" value="/delina_store/shop.php"><button class="wishlist-btn" type="submit" aria-label="Save to wishlist"><i class="fa-regular fa-heart" aria-hidden="true"></i></button></form>'
            + '<div class="pcard-num" aria-hidden="true">' + String(product.id).padStart(2, '0') + '</div>'
            + '<div class="pcard-visual"><a href="/delina_store/product.php?id=' + product.id + '"><img src="/delina_store/uploads/' + encodeURIComponent(product.image || '') + '" alt="' + escapeHtml(product.name) + ' fragrance" style="max-height:200px;width:auto;object-fit:contain;mix-blend-mode:multiply;" loading="lazy"></a></div>'
            + '<h2 class="pcard-name"><a href="/delina_store/product.php?id=' + product.id + '">' + escapeHtml(product.name) + '</a></h2>'
            + '<div class="pcard-tagline">' + escapeHtml(product.tagline) + '</div>'
            + '<p class="pcard-notes">' + escapeHtml(product.description) + '</p>'
            + '<div class="product-rating-row">' + stars(product.rating_average) + '<span>' + product.rating_total + ' review' + (product.rating_total === 1 ? '' : 's') + '</span></div>'
            + '<div class="pcard-footer"><div class="pcard-price">'
            + (product.discount > 0 ? '<span class="old-price">&#8369;' + product.original_price + '</span>' : '')
            + '<span class="current-price">&#8369;' + product.price + '</span><span style="font-size:9px;color:var(--blush3);">75ml</span></div>'
            + (disabled ? '<button class="add-to-bag" disabled>Sold Out</button>' : '<form action="/delina_store/cart.php" method="POST"><input type="hidden" name="product_id" value="' + product.id + '"><input type="hidden" name="action" value="add"><button type="submit" class="add-to-bag">Add to Bag</button></form>')
            + '</div></div></div>';
    }
    function runSearch() {
        var params = new URLSearchParams({search: input.value, category: filterBar.dataset.currentCategory || ''});
        state.hidden = false;
        state.className = 'search-state is-loading';
        state.textContent = 'Searching...';
        fetch('/delina_store/api_search.php?' + params.toString(), {headers: {'Accept': 'application/json'}})
            .then(function(res){ if (!res.ok) throw new Error('Search failed'); return res.json(); })
            .then(function(data){
                grid.innerHTML = data.products.map(card).join('');
                count.innerHTML = data.count + ' fragrance' + (data.count === 1 ? '' : 's') + (input.value ? ' matching &ldquo;' + escapeHtml(input.value) + '&rdquo;' : ' available');
                if (data.count === 0) {
                    state.className = 'search-state is-empty';
                    state.textContent = 'No fragrances found. Try a softer search or clear your filters.';
                    state.hidden = false;
                } else {
                    state.hidden = true;
                }
            })
            .catch(function(){
                state.className = 'search-state is-error';
                state.textContent = 'Search is temporarily unavailable. Please try again.';
                state.hidden = false;
            });
    }
    input.addEventListener('input', function(){
        clearTimeout(timer);
        timer = setTimeout(runSearch, 180);
    });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
