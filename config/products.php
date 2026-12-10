
<?php

require_once __DIR__ . '/database.php';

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
        stock
    FROM products
    WHERE stock > 0
    ORDER BY is_featured DESC, created_at DESC
");

$stmt->execute();

$products = $stmt->fetchAll();
