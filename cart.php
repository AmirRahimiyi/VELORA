
<?php
session_start();

require_once __DIR__ . '/config/database.php';

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function redirectToCart(): never
{
    header('Location: cart.php');
    exit;
}

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

        if ($productId) {
            $stmt = $pdo->prepare("
                SELECT id, stock
                FROM products
                WHERE id = :id
                LIMIT 1
            ");

            $stmt->execute(['id' => $productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($product && (int) $product['stock'] > 0) {
                $currentQuantity = (int) ($_SESSION['cart'][$productId] ?? 0);

                if ($currentQuantity < (int) $product['stock']) {
                    $_SESSION['cart'][$productId] = $currentQuantity + 1;
                }
            }
        }

        redirectToCart();
    }

    // Update quantity
    if ($action === 'update') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if ($productId && isset($_SESSION['cart'][$productId])) {
            $stmt = $pdo->prepare("
                SELECT stock
                FROM products
                WHERE id = :id
                LIMIT 1
            ");

            $stmt->execute(['id' => $productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product || $quantity === false || $quantity <= 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $_SESSION['cart'][$productId] = min(
                    $quantity,
                    (int) $product['stock']
                );
            }
        }

        redirectToCart();
    }

    // Remove product
    if ($action === 'remove') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

        if ($productId) {
            unset($_SESSION['cart'][$productId]);
        }

        redirectToCart();
    }

    // Clear cart
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        redirectToCart();
    }
}

// Load cart products
$cartItems = [];
$subtotal = 0;
$totalItems = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT id, name, brand, slug, price, image, volume, stock
        FROM products
        WHERE id IN ($placeholders)
    ");

    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {
        $id = (int) $product['id'];
        $quantity = min(
            (int) $_SESSION['cart'][$id],
            (int) $product['stock']
        );

        if ($quantity <= 0) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $_SESSION['cart'][$id] = $quantity;

        $product['quantity'] = $quantity;
        $product['line_total'] = (float) $product['price'] * $quantity;

        $subtotal += $product['line_total'];
        $totalItems += $quantity;

        $cartItems[] = $product;
    }
}

$pageTitle = 'Shopping Bag | VELORA';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap"
        rel="stylesheet"
    >

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "DM Sans", sans-serif;
            background: #f7f5ef;
            color: #171916;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button,
        input {
            font: inherit;
        }

        .announcement {
            padding: 12px;
            background: #171916;
            color: #e9e2d3;
            text-align: center;
            font-size: 10px;
            letter-spacing: 3px;
        }

        header {
            padding: 24px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e6e2d9;
        }

        .logo {
            font-family: "Playfair Display", serif;
            font-size: 28px;
            letter-spacing: 6px;
        }

        .logo span {
            color: #a18a65;
        }

        .back-link {
            font-size: 12px;
            color: #777;
        }

        .container {
            width: min(1100px, 88%);
            margin: 65px auto;
        }

        .page-heading {
            margin-bottom: 40px;
        }

        .eyebrow {
            color: #a18a65;
            font-size: 10px;
            letter-spacing: 3px;
        }

        h1 {
            font-family: "Playfair Display", serif;
            font-size: clamp(36px, 5vw, 54px);
            font-weight: 400;
            margin-top: 12px;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 45px;
            align-items: start;
        }

        .cart-list {
            display: grid;
            gap: 18px;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 115px 1fr;
            gap: 22px;
            padding: 20px;
            background: #fff;
        }

        .product-image {
            width: 115px;
            height: 130px;
            object-fit: contain;
            background: #eeeae0;
        }

        .product-brand {
            color: #a18a65;
            font-size: 10px;
            letter-spacing: 2px;
        }

        .product-name {
            font-family: "Playfair Display", serif;
            font-size: 21px;
            font-weight: 400;
            margin: 8px 0;
        }

        .product-volume {
            color: #888;
            font-size: 11px;
        }

        .item-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-top: 20px;
        }

        .quantity-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .quantity-form input {
            width: 55px;
            padding: 8px;
            border: 1px solid #ddd8ce;
            background: #fff;
        }

        .small-btn {
            padding: 9px 12px;
            border: 0;
            cursor: pointer;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .update-btn {
            background: #171916;
            color: #fff;
        }

        .remove-btn {
            background: transparent;
            color: #9c5550;
            text-decoration: underline;
        }

        .line-price {
            font-size: 13px;
            font-weight: 600;
        }

        .summary {
            padding: 28px;
            background: #fff;
        }

        .summary h2 {
            font-family: "Playfair Display", serif;
            font-size: 25px;
            font-weight: 400;
            margin-bottom: 25px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #eeeae0;
            font-size: 12px;
        }

        .summary-total {
            font-size: 15px;
            font-weight: 700;
        }

        .checkout-btn {
            display: block;
            width: 100%;
            padding: 16px;
            margin-top: 25px;
            background: #171916;
            color: #fff;
            border: 0;
            text-align: center;
            font-size: 10px;
            letter-spacing: 2px;
        }

        .checkout-btn:hover {
            background: #a18a65;
        }

        .clear-btn {
            width: 100%;
            margin-top: 15px;
            padding: 12px;
            background: transparent;
            border: 1px solid #ddd8ce;
            cursor: pointer;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .empty-cart {
            padding: 70px 20px;
            background: #fff;
            text-align: center;
        }

        .empty-cart h2 {
            font-family: "Playfair Display", serif;
            font-size: 30px;
            font-weight: 400;
        }

        .empty-cart p {
            color: #888;
            margin: 15px 0 25px;
            font-size: 13px;
        }

        .continue-btn {
            display: inline-block;
            padding: 15px 25px;
            background: #171916;
            color: #fff;
            font-size: 10px;
            letter-spacing: 2px;
        }

        footer {
            padding: 30px;
            background: #171916;
            color: #aaa;
            text-align: center;
            font-size: 10px;
            letter-spacing: 2px;
        }

        @media (max-width: 750px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }

            .container {
                margin: 40px auto;
            }

            .cart-item {
                grid-template-columns: 85px 1fr;
                gap: 15px;
                padding: 14px;
            }

            .product-image {
                width: 85px;
                height: 110px;
            }

            .item-bottom {
                align-items: flex-start;
                flex-direction: column;
            }

            header {
                padding: 20px 6%;
            }
        }
    </style>
</head>

<body>

    <div class="announcement">
        DISCOVER YOUR SIGNATURE SCENT
    </div>

    <header>
        <a href="index.php" class="logo">VELORA<span>.</span></a>
        <a href="index.php#collection" class="back-link">
            ← CONTINUE SHOPPING
        </a>
    </header>


    <main class="container">

        <div class="page-heading">
            <span class="eyebrow">YOUR SELECTION</span>
            <h1>Shopping Bag.</h1>
        </div>


        <?php if (!empty($cartItems)): ?>

            <div class="cart-layout">

                <section class="cart-list">

                    <?php foreach ($cartItems as $item): ?>

                        <article class="cart-item">

                            <?php if (!empty($item['image'])): ?>
                                <img
                                    class="product-image"
                                    src="<?= e($item['image']) ?>"
                                    alt="<?= e($item['name']) ?>"
                                >
                            <?php else: ?>
                                <div class="product-image"></div>
                            <?php endif; ?>


                            <div>

                                <span class="product-brand">
                                    <?= e($item['brand']) ?>
                                </span>

                                <h2 class="product-name">
                                    <a href="product.php?slug=<?= rawurlencode($item['slug']) ?>">
                                        <?= e($item['name']) ?>
                                    </a>
                                </h2>

                                <span class="product-volume">
                                    <?= e($item['volume']) ?>
                                </span>


                                <div class="item-bottom">

                                    <form method="POST" class="quantity-form">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int) $item['id'] ?>"
                                        >

                                        <input
                                            type="number"
                                            name="quantity"
                                            min="1"
                                            max="<?= (int) $item['stock'] ?>"
                                            value="<?= (int) $item['quantity'] ?>"
                                            aria-label="Quantity"
                                            required
                                        >

                                        <button
                                            type="submit"
                                            class="small-btn update-btn"
                                        >
                                            UPDATE
                                        </button>

                                    </form>


                                    <span class="line-price">
                                        <?= number_format($item['line_total']) ?> T
                                    </span>


                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="remove"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int) $item['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="small-btn remove-btn"
                                        >
                                            REMOVE
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </section>



                <aside class="summary">

                    <h2>Order Summary</h2>

                    <div class="summary-row">
                        <span>Items</span>
                        <strong><?= $totalItems ?></strong>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong><?= number_format($subtotal) ?> T</strong>
                    </div>

                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <strong><?= number_format($subtotal) ?> T</strong>
                    </div>

                    <p style="font-size:11px;color:#888;line-height:1.8;margin-top:18px">
                        Shipping costs will be calculated during checkout.
                    </p>

                   
<a href="checkout.php" class="checkout-submit">
    PROCEED TO CHECKOUT
</a>



                    <form method="POST">

                        <input
                            type="hidden"
                            name="action"
                            value="clear"
                        >

                        <button type="submit" class="clear-btn">
                            CLEAR SHOPPING BAG
                        </button>

                    </form>

                </aside>

            </div>


        <?php else: ?>

            <section class="empty-cart">

                <h2>Your bag is empty.</h2>

                <p>
                    Discover your next signature fragrance.
                </p>

                <a
                    href="index.php#collection"
                    class="continue-btn"
                >
                    EXPLORE COLLECTION
                </a>

            </section>

        <?php endif; ?>

    </main>


    <footer>
        © <?= e(date('Y')) ?> VELORA. BEYOND THE SCENT.
    </footer>

</body>
</html>
