
<?php
require_once __DIR__ . '/config/database.php';

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$slug = trim($_GET['slug'] ?? '');

if ($slug === '') {
    http_response_code(404);
    exit('Product not found.');
}

$stmt = $pdo->prepare("
    SELECT id, name, brand, description, price, image,
           gender, volume, stock
    FROM products
    WHERE slug = :slug
    LIMIT 1
");

$stmt->execute(['slug' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

$pageTitle = $product['name'] . ' | VELORA';

$image = !empty($product['image'])
    ? $product['image']
    : 'assets/images/product-placeholder.jpg';

$price = number_format((float) $product['price']);
$available = (int) $product['stock'] > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f5ef;
            color: #171916;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .topbar {
            padding: 12px 6%;
            background: #171916;
            color: #e9e2d3;
            text-align: center;
            font-size: 11px;
            letter-spacing: 3px;
        }

        header {
            padding: 25px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e5e1d8;
        }

        .logo {
            font-family: Georgia, serif;
            font-size: 29px;
            letter-spacing: 7px;
        }

        nav {
            display: flex;
            gap: 30px;
            font-size: 12px;
            color: #666;
        }

        .container {
            width: min(1100px, 88%);
            margin: 70px auto;
        }

        .product-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 75px;
            align-items: center;
        }

        .product-image {
            min-height: 480px;
            background: #eeeae0;
            display: grid;
            place-items: center;
            padding: 35px;
        }

        .product-image img {
            width: 100%;
            max-height: 430px;
            object-fit: contain;
        }

        .brand {
            color: #9b835d;
            font-size: 12px;
            letter-spacing: 3px;
            margin-bottom: 18px;
        }

        h1 {
            font-family: Georgia, serif;
            font-size: clamp(32px, 4vw, 48px);
            font-weight: 400;
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .description {
            color: #777;
            line-height: 1.9;
            font-size: 14px;
            margin: 25px 0;
        }

        .details {
            border-top: 1px solid #dedbd2;
            border-bottom: 1px solid #dedbd2;
            padding: 20px 0;
            display: grid;
            gap: 15px;
            font-size: 13px;
        }

        .detail {
            display: flex;
            justify-content: space-between;
            gap: 20px;
        }

        .detail span:first-child {
            color: #888;
        }

        .price {
            font-family: Georgia, serif;
            font-size: 30px;
            margin: 28px 0;
        }

        .currency {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #777;
        }

        .stock {
            font-size: 12px;
            margin-bottom: 22px;
        }

        .available {
            color: #52734b;
        }

        .unavailable {
            color: #a04444;
        }

        .back-btn {
            display: inline-block;
            padding: 16px 28px;
            background: #171916;
            color: #fff;
            font-size: 11px;
            letter-spacing: 2px;
            transition: .2s;
        }

        .back-btn:hover {
            background: #9b835d;
        }

        footer {
            background: #171916;
            color: #aaa;
            text-align: center;
            padding: 30px;
            font-size: 11px;
            letter-spacing: 2px;
        }

        @media (max-width: 700px) {
            header {
                flex-direction: column;
                gap: 20px;
            }

            nav {
                gap: 15px;
            }

            .container {
                margin: 35px auto;
            }

            .product-layout {
                grid-template-columns: 1fr;
                gap: 35px;
            }

            .product-image {
                min-height: 320px;
            }
        }
    </style>
</head>

<body>

    <div class="topbar">
        DISCOVER YOUR SIGNATURE SCENT
    </div>

    <header>
        <a href="index.php" class="logo">VELORA.</a>

        <nav>
            <a href="index.php">Home</a>
            <a href="index.php#collection">Collection</a>
            <a href="index.php#story">Our Story</a>
        </nav>
    </header>

    <main class="container">
        <div class="product-layout">

            <div class="product-image">
                <img
                    src="<?= e($image) ?>"
                    alt="<?= e($product['name']) ?>"
                    onerror="this.style.display='none';"
                >
            </div>

            <section class="product-info">

                <p class="brand"><?= e($product['brand']) ?></p>

                <h1><?= e($product['name']) ?></h1>

                <p class="description">
                    <?= nl2br(e($product['description'] ?: 'Discover this fragrance from the VELORA collection.')) ?>
                </p>

                <div class="details">
                    <div class="detail">
                        <span>Gender</span>
                        <strong><?= e($product['gender']) ?></strong>
                    </div>

                    <div class="detail">
                        <span>Volume</span>
                        <strong><?= e($product['volume'] ?: 'Not specified') ?></strong>
                    </div>

                    <div class="detail">
                        <span>Availability</span>
                        <strong><?= $available ? 'In Stock' : 'Out of Stock' ?></strong>
                    </div>
                </div>

                <div class="price">
                    <?= e($price) ?>
                    <span class="currency">Toman</span>
                </div>

                <p class="stock <?= $available ? 'available' : 'unavailable' ?>">
                    <?= $available ? '● Available for purchase' : '● Currently unavailable' ?>
                </p>

                <a href="index.php#collection" class="back-btn">
                    BACK TO COLLECTION
                </a>

            </section>

        </div>
    </main>

    <footer>
        VELORA. — BEYOND THE SCENT.
    </footer>

</body>
</html>
