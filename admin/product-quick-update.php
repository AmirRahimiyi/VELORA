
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
// CSRF VALIDATION
// ================================

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['product_quick_update_csrf']) ||
    !hash_equals($_SESSION['product_quick_update_csrf'], $token)
) {
    header('Location: products.php?error=security');
    exit;
}

// ================================
// VALIDATE INPUT
// ================================

$productId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

$featured = $_POST['is_featured'] ?? '';

if (
    !$productId ||
    $productId < 1 ||
    $stock === false ||
    $stock === null ||
    $stock < 0 ||
    !in_array($featured, ['0', '1'], true)
) {
    header('Location: products.php?error=invalid');
    exit;
}

try {

    // ================================
    // CHECK PRODUCT
    // ================================

    $check = $pdo->prepare("
        SELECT id
        FROM products
        WHERE id = :id
        LIMIT 1
    ");

    $check->execute([
        'id' => $productId
    ]);

    if (!$check->fetch()) {
        header('Location: products.php?error=not_found');
        exit;
    }

    // ================================
    // UPDATE PRODUCT
    // ================================

    $update = $pdo->prepare("
        UPDATE products
        SET
            stock = :stock,
            is_featured = :featured
        WHERE id = :id
    ");

    $update->execute([
        'stock' => $stock,
        'featured' => (int) $featured,
        'id' => $productId
    ]);

    header('Location: products.php?quick_updated=1');
    exit;

} catch (PDOException $e) {

    error_log('Quick product update error: ' . $e->getMessage());

    header('Location: products.php?error=update_failed');
    exit;
}
