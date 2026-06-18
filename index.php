<?php
$page_title = 'Home';

include __DIR__ . '/includes/Product.inc.php';
include 'includes/header.php';

$sql    = "SELECT * FROM products ORDER BY id ASC LIMIT 3";
$result = mysqli_query($conn, $sql);

$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $products[] = $row;
}

$review_result = mysqli_query($conn, "SELECT r.*, u.first_name, u.last_name, u.profile_image, p.name AS product_name FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id WHERE r.status = 'approved' ORDER BY r.created_at DESC LIMIT 6");
$reviews = [];
while ($review_result && $row = mysqli_fetch_assoc($review_result)) {
    $reviews[] = $row;
}
$rating_result = mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average_rating FROM reviews WHERE status = 'approved'");
$rating_summary = $rating_result ? mysqli_fetch_assoc($rating_result) : ['total' => 0, 'average_rating' => 0];

$launch_date  = strtotime('2016-01-01');
$years_open   = date('Y') - date('Y', $launch_date);
?>

<!-- HERO SECTION -->
<section class="hero" aria-label="Hero">
    <div class="hero-bg-text" aria-hidden="true">Delina</div>

    <div class="hero-left">
        <div class="hero-line" aria-hidden="true"></div>
        <div class="hero-eyebrow">Parfums de Marly &mdash; Paris</div>
        <h1 class="hero-title">Delina</h1>
        <div class="hero-title-sub">Universe</div>
        <p class="hero-desc">
            Three interpretations of the damascena rose &mdash; the most prized bloom
            in all of perfumery. Each fragrance a different hour of the day.
            Each one unmistakably, dangerously feminine.
        </p>
        <div class="hero-btns">
            <button class="btn-rose"
                onclick="document.getElementById('products').scrollIntoView({behavior:'smooth'})"
                aria-label="Scroll to products">
                Shop the Collection
            </button>
            <button class="btn-outline"
                onclick="document.getElementById('videos').scrollIntoView({behavior:'smooth'})"
                aria-label="Scroll to video story">
                Watch the Story
            </button>
        </div>
    </div>

    <div class="hero-right" aria-hidden="true">
        <div class="hero-badge">
            <div class="hero-badge-num">No.1</div>
            <div class="hero-badge-txt">Feminine Iconic</div>
        </div>
        <?php
        $hero_image = 'assets/images/hero_bottle.png';
        if (file_exists($hero_image)): ?>
            <img src="/delina_store/<?php echo $hero_image; ?>"
                 alt="Delina fragrance bottle"
                 loading="eager"
                 style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;">
        <?php else: ?>
            <svg width="240" height="360" viewBox="0 0 240 360" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="hg1" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%"   stop-color="#f5d8d8"/>
                        <stop offset="50%"  stop-color="#ecc4c4"/>
                        <stop offset="100%" stop-color="#e0b0b0"/>
                    </linearGradient>
                </defs>
                <rect x="68" y="150" width="104" height="175" rx="4" fill="url(#hg1)"/>
                <text x="120" y="216" text-anchor="middle" font-family="'Playfair Display',serif"
                      font-size="22" font-style="italic" font-weight="700" fill="#a05555">Delina</text>
                <text x="120" y="234" text-anchor="middle" font-family="'Raleway',sans-serif"
                      font-size="7" fill="#c07070" letter-spacing="4" opacity="0.8">EAU DE PARFUM</text>
                <rect x="70" y="112" width="100" height="40" rx="3" fill="#d48a8c"/>
                <rect x="78" y="96" width="84" height="18" rx="2" fill="#e0b8b8" opacity="0.9"/>
                <rect x="88" y="80" width="64" height="18" rx="1" fill="#d4a8a8"/>
                <rect x="96" y="64" width="48" height="18" rx="1" fill="#bc6868"/>
                <circle cx="120" cy="72" r="5" fill="#e8c0c0" opacity="0.8"/>
                <ellipse cx="120" cy="325" rx="48" ry="8" fill="#c07070" opacity="0.06"/>
            </svg>
        <?php endif; ?>

        <div class="hero-scroll" aria-hidden="true">
            <div class="hero-scroll-line"></div>
            <div class="hero-scroll-txt">Scroll to Discover</div>
        </div>
    </div>
</section>

<!-- MARQUEE -->
<div class="marquee" aria-hidden="true">
    <div class="marquee-track">
        <?php
        $marquee_items = [
            'Damascena Rose', 'Eau de Parfum',
            'Paris &middot; Since ' . date('Y', $launch_date),
            'Delina Universe', 'La Ros&eacute;e', 'Exclusif',
            'Complimentary Shipping', 'Free Samples'
        ];
        for ($i = 0; $i < 2; $i++):
            foreach ($marquee_items as $item): ?>
                <span><?php echo $item; ?></span>
                <span class="dot">&#10022;</span>
            <?php endforeach;
        endfor; ?>
    </div>
</div>

<!-- INTRO QUOTE -->
<div class="intro reveal">
    <div class="intro-label">The Maison</div>
    <blockquote class="intro-body" style="margin:0;padding:0;border:none;">
        &ldquo;At the heart of every Delina lies the damascena rose &mdash; harvested
        at dawn, distilled into an obsession. Three women. Three roses. One legend.&rdquo;
    </blockquote>
</div>

<!-- VIDEO SECTION -->
<section class="video-section" id="videos" aria-labelledby="video-section-title">
    <div class="section-header">
        <div>
            <div class="section-eyebrow">The Tales of Perfume</div>
            <h2 class="section-title" id="video-section-title">Behind the Scent</h2>
        </div>
    </div>

    <div class="video-story-layout">
        <div class="video-story-left reveal">
            <div class="video-story-frame">
                <video autoplay muted loop playsinline aria-label="Delina fragrance story video">
                    <source src="/delina_store/assets/videos/video_main.mp4" type="video/mp4">
                </video>
                <div class="video-story-tag-overlay" aria-hidden="true">
                    <span>Episode I &middot; Origin Story</span>
                </div>
            </div>
        </div>

        <div class="video-story-right reveal reveal-delay-2">
            <div class="video-story-num" aria-hidden="true">01</div>
            <div class="video-story-eyebrow">The Documentary</div>
            <h3 class="video-story-headline">
                The Damascena Rose &mdash;<br>
                From Field to Flacon
            </h3>
            <p class="video-story-body">
                Every bottle of Delina begins before dawn, in the rose fields
                of Bulgaria&rsquo;s Thracian Valley. For just three weeks each May,
                the damascena rose blooms &mdash; and must be harvested by hand before
                the morning sun burns off its fragile essential oils.
            </p>
            <p class="video-story-body">
                This film follows the journey from that fleeting harvest to the
                final flacon: the distillers, the perfumers, and the singular
                vision that turns a raw bloom into a legend.
            </p>
            <div class="video-story-stats" aria-label="Key statistics">
                <div class="video-stat">
                    <div class="video-stat-num">3</div>
                    <div class="video-stat-label">Weeks of harvest</div>
                </div>
                <div class="video-stat-divider" aria-hidden="true"></div>
                <div class="video-stat">
                    <div class="video-stat-num">10K</div>
                    <div class="video-stat-label">Roses per bottle</div>
                </div>
                <div class="video-stat-divider" aria-hidden="true"></div>
                <div class="video-stat">
                    <div class="video-stat-num">1</div>
                    <div class="video-stat-label">Iconic fragrance</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PRODUCTS SECTION -->
<section class="products-section" id="products" aria-labelledby="products-title">
    <div class="section-header">
        <div>
            <div class="section-eyebrow">The Collection</div>
            <h2 class="section-title" id="products-title">Three Facets of One Rose</h2>
        </div>
        <a href="/delina_store/shop.php" class="section-link" aria-label="View all fragrances">View All</a>
    </div>

    <div class="products-row">
        <?php
        $counter = 0;
        foreach ($products as $row):
            $counter++;
            $prod = new Product(
                $row['name'],
                $row['tagline'],
                $row['description'],
                (float)$row['price'],
                (int)$row['stock'],
                $row['image'] ?? '',
                (bool)$row['on_sale'],
                (int)($row['discount_percent'] ?? 0)
            );
            $num_display   = str_pad($counter, 2, '0', STR_PAD_LEFT);
            $originalPrice = (float)$row['price'];
            $discount      = (float)$row['discount_percent'];
        ?>
        <div class="pcard reveal reveal-delay-<?php echo $counter; ?>" role="article">
            <?php if ($discount > 0): ?>
                <div class="sale-badge" aria-label="Sale item">Sale</div>
            <?php endif; ?>

            <div class="pcard-num" aria-hidden="true"><?php echo $num_display; ?> / 03</div>
            <form action="/delina_store/toggle_wishlist.php" method="POST" class="wishlist-form">
                <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                <input type="hidden" name="return" value="/delina_store/index.php#products">
                <button class="wishlist-btn <?php echo is_wishlisted($conn, (int)$row['id']) ? 'is-active' : ''; ?>" type="submit" aria-label="Toggle wishlist for <?php echo htmlspecialchars($row['name']); ?>">
                    <i class="fa-<?php echo is_wishlisted($conn, (int)$row['id']) ? 'solid' : 'regular'; ?> fa-heart" aria-hidden="true"></i>
                </button>
            </form>

            <div class="pcard-visual">
                <a href="/delina_store/product.php?id=<?php echo (int)$row['id']; ?>" aria-label="View <?php echo htmlspecialchars($row['name']); ?>">
                <?php if (!empty($row['image'])): ?>
                    <img src="/delina_store/uploads/<?php echo htmlspecialchars($row['image']); ?>"
                         alt="<?php echo htmlspecialchars($row['name']); ?> fragrance bottle"
                         style="max-height:220px;width:auto;object-fit:contain;mix-blend-mode:multiply;"
                         loading="lazy">
                <?php else: ?>
                    <svg width="110" height="180" viewBox="0 0 110 180" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="p<?php echo $counter; ?>a" x1="0%" y1="0%" x2="100%" y2="100%">
                                <?php switch($counter) {
                                    case 1: echo '<stop offset="0%" stop-color="#f5d8d8"/><stop offset="100%" stop-color="#e8c4c4"/>'; break;
                                    case 2: echo '<stop offset="0%" stop-color="#e8f4f0"/><stop offset="100%" stop-color="#d4ece4"/>'; break;
                                    case 3: echo '<stop offset="0%" stop-color="#f5ece0"/><stop offset="100%" stop-color="#ead8c0"/>'; break;
                                } ?>
                            </linearGradient>
                        </defs>
                        <rect x="25" y="90" width="60" height="80" rx="3" fill="url(#p<?php echo $counter; ?>a)"/>
                        <text x="55" y="128" text-anchor="middle"
                              font-family="'Playfair Display',serif"
                              font-size="10" font-style="italic" font-weight="700" fill="#a05555">
                            <?php echo htmlspecialchars($row['name']); ?>
                        </text>
                        <rect x="28" y="66" width="54" height="26" rx="2" fill="#d48a8c"/>
                        <rect x="34" y="52" width="42" height="16" rx="1" fill="#c87878"/>
                        <rect x="42" y="38" width="26" height="16" rx="1" fill="#bc6868"/>
                    </svg>
                <?php endif; ?>
                </a>
            </div>

            <h3 class="pcard-name"><a href="/delina_store/product.php?id=<?php echo (int)$row['id']; ?>"><?php echo htmlspecialchars($row['name']); ?></a></h3>
            <div class="pcard-tagline"><?php echo htmlspecialchars($row['tagline']); ?></div>
            <p class="pcard-notes"><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>

            <?php
            $stock = (int)$row['stock'];
            if ($stock > 0 && $stock <= 5): ?>
                <span class="stock-low" aria-live="polite">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    Only <?php echo $stock; ?> left
                </span>
            <?php endif; ?>

            <div class="pcard-footer">
                <div class="pcard-price">
                    <?php
                    if ($discount > 0) {
                        $discountedPrice = $originalPrice - ($originalPrice * ($discount / 100));
                        echo '<span class="old-price" aria-label="Original price">&#8369;' . number_format($originalPrice, 2) . '</span>';
                        echo '<span class="current-price" aria-label="Sale price">&#8369;' . number_format($discountedPrice, 2) . '</span>';
                    } else {
                        echo '<span class="current-price">' . $prod->getFormattedPrice() . '</span>';
                    }
                    ?>
                    <span style="font-size:9px;color:var(--blush3);">75ml</span>
                </div>

                <?php if ($prod->isAvailable()): ?>
                    <form action="/delina_store/cart.php" method="POST">
                        <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="add-to-bag"
                                aria-label="Add <?php echo htmlspecialchars($row['name']); ?> to bag">
                            Add to Bag
                        </button>
                    </form>
                <?php else: ?>
                    <button class="add-to-bag" disabled aria-label="Sold out">Sold Out</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- STORY SECTION -->
<section class="story" aria-labelledby="story-title">
    <div class="story-visual">
        <?php
        $story_img = 'assets/images/story_image.jpg';
        if (file_exists($story_img)): ?>
            <img src="/delina_store/<?php echo $story_img; ?>"
                 alt="Rose fields of Bulgaria — the origin of Delina"
                 loading="lazy"
                 style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
            <svg width="300" height="400" viewBox="0 0 300 400" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="sg1" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#f5d8d8"/>
                        <stop offset="100%" stop-color="#e8c4c4"/>
                    </linearGradient>
                </defs>
                <rect x="95" y="80" width="110" height="250" rx="6" fill="url(#sg1)"/>
                <text x="150" y="175" text-anchor="middle"
                      font-family="'Playfair Display',serif"
                      font-size="28" font-style="italic" font-weight="900"
                      fill="#a05555">Delina</text>
                <rect x="100" y="48" width="100" height="34" rx="3" fill="#d48a8c"/>
                <rect x="108" y="28" width="84" height="22" rx="2" fill="#c87878"/>
                <rect x="118" y="10" width="64" height="20" rx="1" fill="#bc6868"/>
            </svg>
        <?php endif; ?>
    </div>
    <div class="story-copy reveal">
        <div class="story-num" aria-hidden="true">01</div>
        <div class="story-eyebrow">The Origin</div>
        <h2 class="story-headline" id="story-title">Born from the world&rsquo;s most coveted rose</h2>
        <p class="story-body">
            The damascena rose &mdash; harvested for just a few fleeting weeks each May
            in the valleys of Bulgaria &mdash; yields an oil so precious, so impossibly
            complex, that Parfums de Marly has built an entire universe around its
            singular beauty. Delina is its most celebrated expression.
        </p>
        <button class="story-cta" onclick="window.location.href='/delina_store/shop.php'">
            Discover the Collection
        </button>
    </div>
</section>

<!-- NOTES / OLFACTORY PYRAMID -->
<section class="notes-sec" aria-labelledby="notes-title">
    <div class="section-header">
        <div>
            <div class="section-eyebrow">Composition</div>
            <h2 class="section-title" id="notes-title">The Olfactory Pyramid</h2>
        </div>
    </div>
    <div class="notes-grid">
        <?php
        $notes = [
            ['tier' => 'Top Notes',  'name' => 'The Opening',
             'ingredients' => ['Turkish rose', 'Rhubarb', 'Bergamot', 'Nutmeg']],
            ['tier' => 'Heart Notes','name' => 'The Soul',
             'ingredients' => ['Peony', 'Lychee', 'Jasmine', 'Musk']],
            ['tier' => 'Base Notes', 'name' => 'The Trail',
             'ingredients' => ['Cashmeran', 'White musk', 'Patchouli', 'Benzoin']],
            ['tier' => 'Character',  'name' => 'The Spirit',
             'ingredients' => ['Radiant sillage', 'Long-lasting', 'Skin-close warmth', 'Enveloping depth']],
        ];
        foreach ($notes as $note): ?>
            <div class="note-item reveal" role="article" aria-label="<?php echo htmlspecialchars($note['tier']); ?>">
                <div class="note-tier"><?php echo htmlspecialchars($note['tier']); ?></div>
                <div class="note-name"><?php echo htmlspecialchars($note['name']); ?></div>
                <div class="note-ingredients">
                    <?php foreach ($note['ingredients'] as $ingredient) {
                        echo htmlspecialchars($ingredient) . '<br>';
                    } ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- TESTIMONIAL -->
<section class="testi reveal" aria-labelledby="testi-title">
    <blockquote class="testi-quote" style="margin:0;">
        &ldquo;Delina doesn&rsquo;t just smell like roses &mdash; it smells like the memory
        of being the most magnetic woman in the room.&rdquo;
    </blockquote>
    <div class="testi-divider" aria-hidden="true"></div>
    <cite class="testi-author" id="testi-title">Verified Purchase &middot; Paris, France</cite>
    <div class="testi-stars" aria-label="5 out of 5 stars">&#9733; &#9733; &#9733; &#9733; &#9733;</div>
</section>

<!-- REVIEWS -->
<section class="reviews-section reveal" aria-labelledby="reviews-title">
    <div class="section-header">
        <div>
            <div class="section-eyebrow">Loved by Collectors</div>
            <h2 class="section-title" id="reviews-title">Reviews with a lasting trail</h2>
        </div>
        <div class="rating-summary">
            <?php echo render_stars((float)$rating_summary['average_rating']); ?>
            <span><?php echo number_format((float)$rating_summary['average_rating'], 1); ?> from <?php echo (int)$rating_summary['total']; ?> reviews</span>
        </div>
    </div>

    <div class="review-grid">
        <?php foreach ($reviews as $review): ?>
            <article class="review-card">
                <div class="review-card-top">
                    <?php echo render_stars((float)$review['rating']); ?>
                    <span><?php echo e($review['product_name']); ?></span>
                </div>
                <h3><?php echo e($review['title']); ?></h3>
                <p><?php echo e($review['body']); ?></p>
                <footer class="review-author">
                    <span class="avatar-chip" aria-hidden="true">
                        <?php $review_avatar = profile_image_url($review); ?>
                        <?php echo $review_avatar ? '<img src="' . e($review_avatar) . '" alt="">' : e(user_initials($review)); ?>
                    </span>
                    <span><?php echo e($review['first_name']); ?>, verified client</span>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- NEWSLETTER -->
<section class="newsletter reveal" aria-labelledby="newsletter-title">
    <div>
        <div class="nl-eyebrow">The Inner Circle</div>
        <h2 class="nl-headline" id="newsletter-title">Join the Perfumed Court</h2>
    </div>
    <div class="nl-form">
        <?php
        $nl_msg_type = '';
        $nl_msg_text = '';
        if (isset($_POST['subscribe'])):
            $nl_email = trim($_POST['nl_email'] ?? '');
            if (empty($nl_email)):
                $nl_msg_type = 'error';
                $nl_msg_text = 'Please enter your email address.';
            elseif (!filter_var($nl_email, FILTER_VALIDATE_EMAIL)):
                $nl_msg_type = 'error';
                $nl_msg_text = 'Please enter a valid email address.';
            else:
                $user_id = current_user_id();
                $stmt = mysqli_prepare($conn, "INSERT INTO newsletter (user_id, email, status) VALUES (?, ?, 'subscribed') ON DUPLICATE KEY UPDATE user_id = COALESCE(VALUES(user_id), user_id), status = 'subscribed', updated_at = NOW()");
                mysqli_stmt_bind_param($stmt, "is", $user_id, $nl_email);
                mysqli_stmt_execute($stmt);
                $nl_msg_type = 'success';
                $nl_msg_text = 'You have joined the inner circle.';
            endif;
        endif;
        if ($nl_msg_text): ?>
            <p style="font-size:11px;letter-spacing:0.08em;color:<?php echo $nl_msg_type === 'success' ? 'var(--sage)' : 'var(--rose)'; ?>">
                <?php echo htmlspecialchars($nl_msg_text); ?>
            </p>
        <?php endif; ?>
        <form method="POST" action="/delina_store/index.php#newsletter" aria-label="Newsletter subscription">
            <input class="nl-input" type="email" name="nl_email"
                   placeholder="Your email address" required
                   aria-label="Email address for newsletter">
            <button type="submit" name="subscribe" class="nl-submit">Subscribe</button>
        </form>
        <p style="font-size:9px;color:var(--blush3);letter-spacing:0.06em;">
            You may unsubscribe at any time. We never share your data.
        </p>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
