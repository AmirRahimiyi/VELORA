
<?php

// =====================================
// VELORA - HOME PAGE
// =====================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/database.php';

// =====================================
// HELPERS
// =====================================

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================
// PAGE DATA
// =====================================

$pageTitle = 'VELORA | Beyond the Scent';
$year = date('Y');

$cart = $_SESSION['cart'] ?? [];
$cartCount = array_sum($cart);

$products = [];
$databaseError = false;

// =====================================
// LOAD PRODUCTS
// =====================================

try {
    $stmt = $pdo->prepare("
        SELECT
            id,
            name,
            brand,
            slug,
            description,
            price,
            image,
            gender,
            volume,
            stock,
            is_featured
        FROM products
        WHERE stock > 0
        ORDER BY is_featured DESC, created_at DESC
    ");

    $stmt->execute();

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $exception) {

    error_log('VELORA database error: ' . $exception->getMessage());

    $databaseError = true;
}

// =====================================
// PRODUCT VISUALS
// =====================================

$visualClasses = [
    'bottle-dark',
    'bottle-blue',
    'bottle-red',
    'bottle-gold'
];

$tags = [
    'SIGNATURE',
    'ICONIC',
    'EXCLUSIVE',
    'NEW ARRIVAL'
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Discover exceptional fragrances at VELORA. Explore an exclusive collection of luxury perfumes."
    >

    <meta name="theme-color" content="#171916">

    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="assets/css/style.css">

    <script src="assets/js/main.js" defer></script>

</head>

<body>

    <!-- ANNOUNCEMENT -->

    <div class="announcement">
        <p>DISCOVER YOUR SIGNATURE SCENT</p>
    </div>


    <!-- HEADER -->

    <header class="header">

        <div class="header-inner container">

            <button
                class="menu-toggle"
                type="button"
                aria-label="Open menu"
                aria-expanded="false"
                aria-controls="main-nav"
            >
                <span></span>
                <span></span>
            </button>


            <a href="index.php" class="logo">
                VELORA<span>.</span>
            </a>


            <nav class="nav" id="main-nav">

                <a href="#home" class="nav-link active">
                    Home
                </a>

                <a href="#collection" class="nav-link">
                    Collection
                </a>

                <a href="#story" class="nav-link">
                    Our Story
                </a>

                <a href="#newsletter" class="nav-link">
                    Journal
                </a>

            </nav>


            <div class="header-actions">

                <!-- SEARCH -->

                <a
                    href="#collection"
                    class="icon-link"
                    aria-label="Explore collection"
                >
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="10.8" cy="10.8" r="6.8"/>
                        <path d="m16 16 5 5"/>
                    </svg>
                </a>


                <!-- SHOPPING BAG -->

                <a
                    href="cart.php"
                    class="icon-link bag-link"
                    aria-label="Shopping bag"
                >
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M5 8h14l1 13H4L5 8Z"/>
                        <path d="M9 9V6a3 3 0 0 1 6 0v3"/>
                    </svg>

                    <span class="bag-count">
                        <?= (int) $cartCount ?>
                    </span>
                </a>

            </div>

        </div>

    </header>


    <main>

        <!-- HERO -->

        <section class="hero" id="home">

            <div class="hero-content container">

                <div class="hero-text">

                    <span class="eyebrow">
                        THE ART OF FRAGRANCE
                    </span>

                    <h1>
                        Beyond<br>
                        the <em>Scent.</em>
                    </h1>

                    <p>
                        Discover fragrances that define your presence.
                        A collection of timeless scents, carefully selected
                        for those who appreciate the extraordinary.
                    </p>

                    <a href="#collection" class="btn btn-dark">
                        EXPLORE COLLECTION
                        <span>↗</span>
                    </a>

                    <div class="hero-note">
                        <span class="line"></span>
                        <span>AN EXPERIENCE BEYOND ORDINARY</span>
                    </div>

                </div>


                <div class="hero-visual">

                    <div class="hero-circle"></div>

                    <div class="hero-caption">
                        <span>01 / SIGNATURE COLLECTION</span>
                        <span>EAU DE PARFUM</span>
                    </div>

                    <div class="hero-bottle">

                        <div class="hero-cap"></div>

                        <div class="hero-neck"></div>

                        <div class="hero-bottle-body">

                            <div class="hero-bottle-label">
                                <strong>VELORA</strong>
                                <span>NO. 001</span>
                                <small>PARFUM</small>
                            </div>

                        </div>

                    </div>

                    <span class="visual-number">V.</span>

                </div>

            </div>

        </section>


        <!-- BRAND VALUES -->

        <section class="values">

            <div class="container values-grid">

                <div>
                    <span class="value-number">01</span>
                    <p>CURATED SELECTION</p>
                </div>

                <div>
                    <span class="value-number">02</span>
                    <p>AUTHENTIC FRAGRANCES</p>
                </div>

                <div>
                    <span class="value-number">03</span>
                    <p>TIMELESS ELEGANCE</p>
                </div>

            </div>

        </section>


        <!-- COLLECTION -->

        <section class="collection section" id="collection">

            <div class="container">

                <div class="section-heading">

                    <div>

                        <span class="eyebrow">
                            DISCOVER VELORA
                        </span>

                        <h2>
                            Selected <em>Fragrances</em>
                        </h2>

                    </div>

                    <a href="#collection" class="text-link">
                        VIEW ALL PRODUCTS ↗
                    </a>

                </div>


                <!-- CATEGORY FILTERS -->

                <div class="category-list">

                    <button
                        class="category-btn active"
                        type="button"
                        data-filter="all"
                    >
                        All Fragrances
                    </button>

                    <button
                        class="category-btn"
                        type="button"
                        data-filter="men"
                    >
                        For Him
                    </button>

                    <button
                        class="category-btn"
                        type="button"
                        data-filter="women"
                    >
                        For Her
                    </button>

                    <button
                        class="category-btn"
                        type="button"
                        data-filter="unisex"
                    >
                        Unisex
                    </button>

                </div>


                <!-- PRODUCTS GRID -->

                <div class="products-grid">

                    <?php if ($databaseError): ?>

                        <div class="empty-products">

                            <h3>Something went wrong</h3>

                            <p>
                                We could not load our collection.
                                Please try again later.
                            </p>

                        </div>


                    <?php elseif (!empty($products)): ?>

                        <?php foreach ($products as $index => $product): ?>

                            <?php

                                $visualClass = $visualClasses[
                                    $index % count($visualClasses)
                                ];

                                $tag = !empty($product['is_featured'])
                                    ? 'FEATURED'
                                    : $tags[$index % count($tags)];

                                $gender = strtolower(
                                    (string) ($product['gender'] ?? 'unisex')
                                );

                                $productUrl = 'product.php?slug=' .
                                    rawurlencode((string) $product['slug']);

                            ?>

                            <article
                                class="product-card"
                                data-category="<?= e($gender) ?>"
                            >

                                <!-- PRODUCT IMAGE -->

                                <div class="product-image">

                                    <span class="product-tag">
                                        <?= e($tag) ?>
                                    </span>


                                    <button
                                        class="favorite-btn"
                                        type="button"
                                        aria-label="Add to favorites"
                                    >
                                        ♡
                                    </button>


                                    <!-- CSS PERFUME BOTTLE -->

                                    <a
                                        href="<?= e($productUrl) ?>"
                                        class="product-bottle-link"
                                        aria-label="View <?= e($product['name']) ?>"
                                    >

                                        <div class="product-bottle <?= e($visualClass) ?>">

                                            <div class="product-cap"></div>

                                            <div class="product-neck"></div>

                                            <div class="product-body">

                                                <div class="product-label">

                                                    <span>
                                                        <?= e($product['brand']) ?>
                                                    </span>

                                                    <strong>
                                                        <?= e($product['name']) ?>
                                                    </strong>

                                                    <small>
                                                        EAU DE PARFUM
                                                    </small>

                                                </div>

                                            </div>

                                        </div>

                                    </a>


                                    <a
                                        href="<?= e($productUrl) ?>"
                                        class="quick-view"
                                    >
                                        QUICK VIEW
                                    </a>

                                </div>


                                <!-- PRODUCT INFORMATION -->

                                <div class="product-info">

                                    <div>

                                        <span class="product-brand">
                                            <?= e($product['brand']) ?>
                                        </span>

                                        <h3>
                                            <a href="<?= e($productUrl) ?>">
                                                <?= e($product['name']) ?>
                                            </a>
                                        </h3>

                                    </div>

                                    <span class="product-volume">
                                        <?= e($product['volume'] ?: 'N/A') ?>
                                    </span>

                                </div>


                                <!-- PRODUCT PRICE -->

                                <div class="product-bottom">

                                    <span class="product-price">
                                        <?= number_format((float) $product['price']) ?> T
                                    </span>

                                    <button
                                        class="add-cart"
                                        type="button"
                                        data-product-id="<?= (int) $product['id'] ?>"
                                    >
                                        ADD TO BAG +
                                    </button>

                                </div>

                            </article>

                        <?php endforeach; ?>


                    <?php else: ?>

                        <div class="empty-products">

                            <h3>No Products Available</h3>

                            <p>
                                Our collection is being updated.
                                Please check back soon.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <!-- STORY -->

        <section class="story section" id="story">

            <div class="container story-grid">

                <div class="story-visual">

                    <div class="story-art">

                        <span>THE ART OF</span>
                        <strong>VELORA</strong>
                        <small>EST. 2026</small>

                    </div>

                    <span class="story-side-label">
                        A WORLD OF FRAGRANCE
                    </span>

                </div>


                <div class="story-content">

                    <span class="eyebrow">
                        OUR PHILOSOPHY
                    </span>

                    <h2>
                        More than<br>
                        a <em>fragrance.</em>
                    </h2>

                    <p>
                        We believe a fragrance is more than a scent.
                        It is a memory, an emotion, and an invisible
                        expression of individuality.
                    </p>

                    <p>
                        At VELORA, we bring together exceptional
                        fragrances for those who find beauty in
                        the details.
                    </p>

                    <a href="#newsletter" class="text-link">
                        DISCOVER OUR WORLD ↗
                    </a>

                </div>

            </div>

        </section>


        <!-- NEWSLETTER -->

        <section class="newsletter section" id="newsletter">

            <div class="container newsletter-inner">

                <span class="eyebrow">
                    THE VELORA LETTER
                </span>

                <h2>
                    Stay close to <em>beauty.</em>
                </h2>

                <p>
                    Discover new arrivals, exclusive selections
                    and stories from the world of fragrance.
                </p>

                <form class="newsletter-form" id="newsletter-form">

                    <input
                        type="email"
                        name="email"
                        placeholder="Your email address"
                        aria-label="Your email address"
                        required
                    >

                    <button type="submit" aria-label="Subscribe">
                        JOIN US ↗
                    </button>

                </form>

                <p
                    class="newsletter-message"
                    aria-live="polite"
                ></p>

            </div>

        </section>

    </main>


    <!-- FOOTER -->

    <footer class="footer">

        <div class="container">

            <div class="footer-main">

                <div class="footer-brand">

                    <a href="index.php" class="logo footer-logo">
                        VELORA<span>.</span>
                    </a>

                    <p>Beyond the Scent.</p>

                </div>


                <div class="footer-column">

                    <h4>EXPLORE</h4>

                    <a href="#home">Home</a>
                    <a href="#collection">Collection</a>
                    <a href="#story">Our Story</a>

                </div>


                <div class="footer-column">

                    <h4>INFORMATION</h4>

                    <a href="#newsletter">Contact</a>
                    <a href="#newsletter">Shipping</a>
                    <a href="#newsletter">Privacy Policy</a>

                </div>


                <div class="footer-column">

                    <h4>FOLLOW US</h4>

                    <a href="#">Instagram ↗</a>
                    <a href="#">Pinterest ↗</a>

                </div>

            </div>


            <div class="footer-bottom">

                <p>
                    © <?= e($year) ?> VELORA. ALL RIGHTS RESERVED.
                </p>

                <span>CRAFTED WITH ELEGANCE.</span>

            </div>

        </div>

    </footer>

</body>
</html>
