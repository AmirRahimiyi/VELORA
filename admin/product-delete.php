
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// ================================
// ADMIN AUTHENTICATION
// ================================

if (
    empty($_SESSION['admin_logged_in']) ||
    empty($_SESSION['admin_id'])
) {
    header('Location: login.php');
    exit;
}

// ================================
// POST REQUEST ONLY
// ================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

// ================================
// CSRF PROTECTION
// ================================

$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['product_delete_csrf']) ||
    !hash_equals($_SESSION['product_delete_csrf'], $csrfToken)
) {
    header('Location: products.php?error=security');
    exit;
}

// ================================
// VALIDATE PRODUCT ID
// ================================

$productId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    header('Location: products.php?error=invalid');
    exit;
}

try {

    // ================================
    // FIND PRODUCT
    // ================================

    $stmt = $pdo->prepare("
        SELECT id, image
        FROM products
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([
        'id' => $productId
    ]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: products.php?error=not_found');
        exit;
    }

    // ================================
    // CHECK EXISTING ORDER ITEMS
    // ================================

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM order_items
        WHERE product_id = :product_id
    ");

    $stmt->execute([
        'product_id' => $productId
    ]);

    $usedInOrders = (int) $stmt->fetchColumn();

    if ($usedInOrders > 0) {
        header('Location: products.php?error=used');
        exit;
    }

    // ================================
    // DELETE PRODUCT
    // ================================

    $stmt = $pdo->prepare("
        DELETE FROM products
        WHERE id = :id
    ");

    $stmt->execute([
        'id' => $productId
    ]);

    // ================================
    // DELETE PRODUCT IMAGE
    // ================================

    $image = $product['image'] ?? '';

    if (
        !empty($image) &&
        strpos($image, 'assets/images/products/') === 0 &&
        strpos($image, '..') === false
    ) {
        $imagePath = dirname(__DIR__) . '/' . $image;

        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }

    // ================================
    // SUCCESS
    // ================================

    header('Location: products.php?deleted=1');
    exit;

} catch (PDOException $e) {

    error_log('Product deletion error: ' . $e->getMessage());

    header('Location: products.php?error=delete_failed');
    exit;
}
