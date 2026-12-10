```php
<?php

session_start();

require_once __DIR__ . '/config/database.php';

// ================================
// HELPERS
// ================================

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function textLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

// ================================
// SESSION & TOKENS
// ================================

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['checkout_token'])) {
    $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
}

// ================================
// SUCCESS PAGE
// ================================

$successOrder = filter_input(INPUT_GET, 'success', FILTER_VALIDATE_INT);

if ($successOrder !== false && $successOrder !== null && $successOrder > 0) {
    // Successful orders can be viewed even after the cart is emptied.
} else {
    $successOrder = null;
}

// ================================
// NORMALIZE CART
// ================================

$cart = [];

foreach ($_SESSION['cart'] as $productId => $quantity) {
    $productId = filter_var($productId, FILTER_VALIDATE_INT);
    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

    if ($productId !== false && $productId > 0 &&
        $quantity !== false && $quantity > 0) {
        $cart[$productId] = $quantity;
    }
}

$_SESSION['cart'] = $cart;

$error = '';
$products = [];
$total = 0;
$totalItems = 0;

// ================================
// LOAD CART PRODUCTS
// ================================

if (!$successOrder) {

    if (empty($cart)) {
        redirect('cart.php');
    }

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT id, name, brand, price, stock
        FROM products
        WHERE id IN ($placeholders)
    ");

    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) !== count($ids)) {
        $error = 'Some products in your cart are no longer available.';
    }

    foreach ($products as $product) {
        $productId = (int) $product['id'];
        $quantity = (int) ($cart[$productId] ?? 0);
        $stock = (int) $product['stock'];

        if ($quantity < 1 || $quantity > $stock) {
            $error = 'One or more products have insufficient stock.';
        }

        $total += (float) $product['price'] * $quantity;
        $totalItems += $quantity;
    }
}

// ================================
// PROCESS ORDER
// ================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$successOrder && !$error) {

    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['customer_address'] ?? '');

    $csrfToken = $_POST['csrf_token'] ?? '';
    $checkoutToken = $_POST['checkout_token'] ?? '';

    // CSRF validation
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $error = 'Invalid request. Please refresh the page.';
    }

    // Prevent duplicate submissions
    elseif (
        !is_string($checkoutToken) ||
        empty($_SESSION['checkout_token']) ||
        !hash_equals($_SESSION['checkout_token'], $checkoutToken)
    ) {
        $error = 'This checkout request has already been submitted. Please refresh the page.';
    }

    // Customer validation
    elseif (
        textLength($name) < 2 ||
        textLength($name) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 180 ||
        !preg_match('/^[0-9+\-\s()]{7,30}$/', $phone) ||
        preg_match_all('/[0-9]/', $phone) < 7 ||
        textLength($address) < 5 ||
        textLength($address) > 1000
    ) {
        $error = 'Please complete all fields correctly.';
    }

    else {

        try {

            $pdo->beginTransaction();

            // Lock products and verify their availability again.
            $lockStmt = $pdo->prepare("
                SELECT id, name, price, stock
                FROM products
                WHERE id IN ($placeholders)
                FOR UPDATE
            ");

            $lockStmt->execute($ids);

            $lockedProducts = $lockStmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($lockedProducts) !== count($ids)) {
                throw new Exception('Some products are no longer available.');
            }

            $finalTotal = 0;

            foreach ($lockedProducts as $product) {

                $productId = (int) $product['id'];
                $quantity = (int) ($cart[$productId] ?? 0);

                if (
                    $quantity < 1 ||
                    $quantity > (int) $product['stock']
                ) {
                    throw new Exception(
                        'Insufficient stock for ' . $product['name']
                    );
                }

                $finalTotal += (float) $product['price'] * $quantity;
            }

            // Create order.
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (
                    customer_name,
                    customer_email,
                    customer_phone,
                    customer_address,
                    total_amount
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $orderStmt->execute([
                $name,
                $email,
                $phone,
                $address,
                $finalTotal
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // Prepare order items.
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (
                    order_id,
                    product_id,
                    product_name,
                    quantity,
                    unit_price
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            // Prepare stock update.
            $stockStmt = $pdo->prepare("
                UPDATE products
                SET stock = stock - ?
                WHERE id = ?
                AND stock >= ?
            ");

            foreach ($lockedProducts as $product) {

                $productId = (int) $product['id'];
                $quantity = (int) $cart[$productId];
                $price = (float) $product['price'];

                $itemStmt->execute([
                    $orderId,
                    $productId,
                    $product['name'],
                    $quantity,
                    $price
                ]);

                $stockStmt->execute([
                    $quantity,
                    $productId,
                    $quantity
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new Exception('Stock update failed.');
                }
            }

            // Commit transaction.
            $pdo->commit();

            // Clear cart and one-time tokens.
            $_SESSION['cart'] = [];

            unset(
                $_SESSION['csrf_token'],
                $_SESSION['checkout_token']
            );

            redirect('checkout.php?success=' . $orderId);

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Keep technical details in the server log only.
            error_log('VELORA checkout error: ' . $exception->getMessage());

            if ($exception instanceof Exception &&
                in_array($exception->getMessage(), [
                    'Some products are no longer available.',
                    'Stock update failed.'
                ], true)) {
                $error = $exception->getMessage();
            } elseif (
                str_starts_with($exception->getMessage(), 'Insufficient stock for ')
            ) {
                $error = 'Insufficient stock. Please review your cart.';
            } else {
                $error = 'Unable to place your order. Please try again.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | VELORA</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .checkout-page {
            max-width: 1100px;
            margin: 70px auto;
            padding: 30px 20px;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1.3fr .7fr;
            gap: 50px;
        }

        .checkout-form,
        .checkout-summary {
            padding: 30px;
            border: 1px solid var(--border);
            background: var(--white);
        }

        .checkout-page h1 {
            font-family: Georgia, serif;
            font-size: clamp(32px, 5vw, 48px);
            margin-bottom: 12px;
        }

        .checkout-page h2 {
            font-size: 19px;
            margin-bottom: 25px;
        }

        .checkout-form label {
            display: block;
            margin: 18px 0 8px;
            font-size: 12px;
            font-weight: 600;
        }

        .checkout-form input,
        .checkout-form textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid var(--border);
            background: var(--ivory);
            font: inherit;
            outline: none;
        }

        .checkout-form textarea {
            min-height: 110px;
            resize: vertical;
        }

        .checkout-form input:focus,
        .checkout-form textarea:focus {
            border-color: var(--gold);
        }

        .checkout-submit {
            width: 100%;
            margin-top: 25px;
            padding: 16px;
            border: 1px solid var(--dark);
            background: var(--dark);
            color: white;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .checkout-submit:hover {
            background: transparent;
            color: var(--dark);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }

        .summary-total {
            font-weight: 700;
            font-size: 16px;
        }

        .checkout-message {
            padding: 20px;
            margin-bottom: 25px;
            background: var(--ivory);
            line-height: 1.7;
        }

        .checkout-error {
            color: #a32626;
            background: #fff0f0;
        }

        .checkout-success {
            border: 1px solid var(--border);
        }

        @media (max-width: 750px) {
            .checkout-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            .checkout-form,
            .checkout-summary {
                padding: 22px;
            }
        }
    </style>

</head>

<body>

<main class="checkout-page">

    <p>VELORA / YOUR ORDER</p>

    <h1>Checkout.</h1>

    <p>Complete your details to place your order.</p>

    <?php if ($successOrder): ?>

        <div class="checkout-message checkout-success">

            <h2>Thank you for your order.</h2>

            Your order has been placed successfully.

            <p>
                Order number:
                <strong>#<?= (int) $successOrder ?></strong>
            </p>

        </div>

        <a href="index.php">CONTINUE SHOPPING</a>

    <?php else: ?>

        <?php if ($error): ?>

            <div class="checkout-message checkout-error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <div class="checkout-grid">

            <section class="checkout-form">

                <h2>Customer Information</h2>

                <form method="POST" action="checkout.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="checkout_token"
                        value="<?= e($_SESSION['checkout_token']) ?>"
                    >

                    <label for="customer_name">Full Name</label>

                    <input
                        type="text"
                        id="customer_name"
                        name="customer_name"
                        value="<?= e($_POST['customer_name'] ?? '') ?>"
                        maxlength="150"
                        autocomplete="name"
                        required
                    >

                    <label for="customer_email">Email Address</label>

                    <input
                        type="email"
                        id="customer_email"
                        name="customer_email"
                        value="<?= e($_POST['customer_email'] ?? '') ?>"
                        maxlength="180"
                        autocomplete="email"
                        required
                    >

                    <label for="customer_phone">Phone Number</label>

                    <input
                        type="tel"
                        id="customer_phone"
                        name="customer_phone"
                        value="<?= e($_POST['customer_phone'] ?? '') ?>"
                        maxlength="30"
                        autocomplete="tel"
                        required
                    >

                    <label for="customer_address">Delivery Address</label>

                    <textarea
                        id="customer_address"
                        name="customer_address"
                        maxlength="1000"
                        autocomplete="street-address"
                        required
                    ><?= e($_POST['customer_address'] ?? '') ?></textarea>

                    <button class="checkout-submit" type="submit">
                        PLACE ORDER
                    </button>

                </form>

            </section>

            <aside class="checkout-summary">

                <h2>Order Summary</h2>

                <?php foreach ($products as $product): ?>

                    <?php
                    $productId = (int) $product['id'];
                    $quantity = (int) ($cart[$productId] ?? 0);
                    ?>

                    <div class="summary-row">

                        <span>
                            <?= e($product['name']) ?>
                            × <?= $quantity ?>
                        </span>

                        <span>
                            <?= number_format(
                                (float) $product['price'] * $quantity
                            ) ?> T
                        </span>

                    </div>

                <?php endforeach; ?>

                <div class="summary-row">
                    <span>Items</span>
                    <span><?= (int) $totalItems ?></span>
                </div>

                <div class="summary-row summary-total">
                    <span>Total</span>
                    <span><?= number_format($total) ?> T</span>
                </div>

            </aside>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
```