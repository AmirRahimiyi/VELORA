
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
// SETTINGS
// ================================

const LOW_STOCK_LIMIT = 5;

// ================================
// HELPER
// ================================

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ================================
// CSRF TOKENS
// ================================

if (empty($_SESSION['product_delete_csrf'])) {
    $_SESSION['product_delete_csrf'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['product_quick_update_csrf'])) {
    $_SESSION['product_quick_update_csrf'] = bin2hex(random_bytes(32));
}

// ================================
// STATUS MESSAGES
// ================================

$successMessage = '';
$errorMessage = '';

if (isset($_GET['created'])) {
    $successMessage = 'Product created successfully.';
} elseif (isset($_GET['updated'])) {
    $successMessage = 'Product updated successfully.';
} elseif (isset($_GET['deleted'])) {
    $successMessage = 'Product deleted successfully.';
} elseif (isset($_GET['quick_updated'])) {
    $successMessage = 'Product inventory and featured status updated successfully.';
}

$errorMessages = [
    'security' => 'Security verification failed. Please try again.',
    'invalid' => 'Invalid product information.',
    'not_found' => 'Product not found.',
    'used' => 'This product is linked to existing orders and cannot be deleted.',
    'delete_failed' => 'Unable to delete the product. Please try again.',
    'update_failed' => 'Unable to update the product. Please try again.'
];

if (isset($_GET['error'])) {
    $errorCode = (string) $_GET['error'];
    $errorMessage = $errorMessages[$errorCode] ?? 'An unexpected error occurred.';
}

// ================================
// FILTER INPUTS
// ================================

$search = trim($_GET['search'] ?? '');
$gender = $_GET['gender'] ?? '';
$stock = $_GET['stock'] ?? '';

$allowedGenders = ['Men', 'Women', 'Unisex'];
$allowedStock = ['in', 'out', 'low'];

if (!in_array($gender, $allowedGenders, true)) {
    $gender = '';
}

if (!in_array($stock, $allowedStock, true)) {
    $stock = '';
}

// ================================
// BUILD SQL QUERY
// ================================

$sql = "
    SELECT
        id,
        name,
        brand,
        price,
        image,
        gender,
        volume,
        stock,
        is_featured,
        created_at
    FROM products
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            name LIKE :search_name
            OR brand LIKE :search_brand
        )
    ";

    $params['search_name'] = '%' . $search . '%';
    $params['search_brand'] = '%' . $search . '%';
}

if ($gender !== '') {
    $sql .= " AND gender = :gender";
    $params['gender'] = $gender;
}

if ($stock === 'in') {
    $sql .= " AND stock > 0";
} elseif ($stock === 'out') {
    $sql .= " AND stock = 0";
} elseif ($stock === 'low') {
    $sql .= " AND stock > 0 AND stock < " . LOW_STOCK_LIMIT;
}

$sql .= " ORDER BY created_at DESC, id DESC";

// ================================
// FETCH PRODUCTS
// ================================

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll();

$totalProducts = count($products);

// ================================
// INVENTORY STATISTICS
// ================================

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(CASE
            WHEN stock > 0 AND stock < " . LOW_STOCK_LIMIT . "
            THEN 1 ELSE 0
        END), 0) AS low_stock_count,
        COALESCE(SUM(CASE
            WHEN stock = 0
            THEN 1 ELSE 0
        END), 0) AS out_of_stock_count
    FROM products
");

$inventoryStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$allProductsCount = (int) $inventoryStats['total_products'];
$lowStockCount = (int) $inventoryStats['low_stock_count'];
$outOfStockCount = (int) $inventoryStats['out_of_stock_count'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Products | VELORA Admin</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px;
            background: #10110f;
            color: #f4f0e8;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1450px;
            margin: auto;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        h1 {
            font-size: 28px;
            margin: 0;
        }

        a {
            color: #c5a77b;
            text-decoration: none;
        }

        a:hover {
            color: #e5c99c;
        }

        .add-button {
            display: inline-block;
            padding: 13px 18px;
            background: #c5a77b;
            color: #10110f;
            border-radius: 5px;
            font-weight: bold;
            transition: .2s;
        }

        .add-button:hover {
            background: #e0c49a;
            color: #10110f;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
        }

        /* ALERTS */

        .alert {
            padding: 14px 18px;
            margin: 20px 0;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.6;
        }

        .alert-success {
            color: #b8d8b2;
            background: #17271d;
            border: 1px solid #35563b;
        }

        .alert-error {
            color: #e8b5ae;
            background: #2b1918;
            border: 1px solid #633b36;
        }

        /* INVENTORY OVERVIEW */

        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 25px 0;
        }

        .inventory-card {
            padding: 22px;
            background: #191a17;
            border: 1px solid #30312c;
            border-radius: 10px;
        }

        .inventory-card span {
            display: block;
            color: #aaa;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .inventory-card strong {
            font-size: 28px;
        }

        .inventory-card.low strong {
            color: #e9bd73;
        }

        .inventory-card.out strong {
            color: #ff9186;
        }

        /* FILTERS */

        .filter-panel {
            background: #191a17;
            border: 1px solid #30312c;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto auto;
            gap: 12px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            color: #c5a77b;
            font-size: 12px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            min-width: 0;
            padding: 12px;
            background: #10110f;
            color: #f4f0e8;
            border: 1px solid #393a34;
            border-radius: 5px;
            outline: none;
            font-size: 14px;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            border-color: #c5a77b;
        }

        .filter-button,
        .clear-button {
            padding: 12px 16px;
            border-radius: 5px;
            font-size: 13px;
            cursor: pointer;
            text-align: center;
            white-space: nowrap;
        }

        .filter-button {
            border: 0;
            background: #c5a77b;
            color: #10110f;
            font-weight: bold;
        }

        .filter-button:hover {
            background: #e0c49a;
        }

        .clear-button {
            border: 1px solid #55564e;
            color: #ddd;
            background: transparent;
        }

        .clear-button:hover {
            background: #292a25;
        }

        .product-count {
            color: #aaa;
            font-size: 14px;
            margin: 20px 0;
        }

        /* TABLE */

        .table-wrap {
            overflow-x: auto;
            background: #191a17;
            border: 1px solid #30312c;
            border-radius: 10px;
        }

        table {
            width: 100%;
            min-width: 1250px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #30312c;
        }

        th {
            color: #c5a77b;
            font-size: 12px;
            text-transform: uppercase;
        }

        td {
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #20211d;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .product-image {
            width: 55px;
            height: 65px;
            object-fit: cover;
            border-radius: 5px;
            background: #292a25;
        }

        /* STOCK STATUS */

        .stock {
            color: #a9e8ba;
        }

        .out-of-stock {
            color: #ff9b91;
        }

        .stock-warning {
            display: inline-block;
            margin-top: 6px;
            padding: 5px 8px;
            border-radius: 4px;
            background: #3a2b17;
            color: #e9bd73;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: .4px;
        }

        .stock-danger {
            display: inline-block;
            margin-top: 6px;
            padding: 5px 8px;
            border-radius: 4px;
            background: #351c1a;
            color: #ff9186;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: .4px;
        }

        /* QUICK UPDATE */

        .quick-update-form {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 220px;
        }

        .quick-stock {
            width: 75px;
            padding: 9px;
            background: #10110f;
            color: #f4f0e8;
            border: 1px solid #393a34;
            border-radius: 5px;
            outline: none;
        }

        .quick-featured {
            padding: 9px;
            background: #10110f;
            color: #f4f0e8;
            border: 1px solid #393a34;
            border-radius: 5px;
            outline: none;
        }

        .quick-stock:focus,
        .quick-featured:focus {
            border-color: #c5a77b;
        }

        .save-button {
            padding: 9px 12px;
            background: #c5a77b;
            color: #10110f;
            border: 0;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-button:hover {
            background: #e0c49a;
        }

        /* ACTIONS */

        .actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .delete-form {
            margin: 0;
        }

        .delete-button {
            border: 0;
            background: transparent;
            color: #ff8e83;
            font: inherit;
            cursor: pointer;
            padding: 0;
        }

        .delete-button:hover {
            color: #ffb0a8;
        }

        .empty {
            padding: 40px;
            text-align: center;
            color: #aaa;
        }

        @media (max-width: 850px) {

            .filter-form {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-group:first-child {
                grid-column: 1 / -1;
            }

            .inventory-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 650px) {

            body {
                padding: 20px 12px;
            }

            header {
                align-items: flex-start;
                flex-direction: column;
            }

            h1 {
                font-size: 24px;
            }

            .filter-form,
            .inventory-grid {
                grid-template-columns: 1fr;
            }

            .filter-group:first-child {
                grid-column: auto;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <!-- HEADER -->

    <header>

        <div>

            <h1>Products</h1>

            <p style="color:#999">
                Manage your VELORA collection
            </p>

        </div>

        <a href="product-create.php" class="add-button">
            + Add Product
        </a>

    </header>

    <a href="index.php" class="back-link">
        ← Back to Dashboard
    </a>

    <!-- ALERTS -->

    <?php if ($successMessage): ?>

        <div class="alert alert-success">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage): ?>

        <div class="alert alert-error">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>

    <!-- INVENTORY OVERVIEW -->

    <section class="inventory-grid">

        <div class="inventory-card">
            <span>Total Products</span>
            <strong><?= $allProductsCount ?></strong>
        </div>

        <div class="inventory-card low">
            <span>Low Stock Products (Below 5)</span>
            <strong><?= $lowStockCount ?></strong>
        </div>

        <div class="inventory-card out">
            <span>Out of Stock Products</span>
            <strong><?= $outOfStockCount ?></strong>
        </div>

    </section>

    <!-- FILTER PANEL -->

    <div class="filter-panel">

        <form method="GET" action="products.php" class="filter-form">

            <div class="filter-group">

                <label for="search">
                    Search Products
                </label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Search by product or brand..."
                    value="<?= e($search) ?>"
                >

            </div>

            <div class="filter-group">

                <label for="gender">
                    Gender
                </label>

                <select name="gender" id="gender">

                    <option value="">All Genders</option>

                    <option value="Men" <?= $gender === 'Men' ? 'selected' : '' ?>>
                        Men
                    </option>

                    <option value="Women" <?= $gender === 'Women' ? 'selected' : '' ?>>
                        Women
                    </option>

                    <option value="Unisex" <?= $gender === 'Unisex' ? 'selected' : '' ?>>
                        Unisex
                    </option>

                </select>

            </div>

            <div class="filter-group">

                <label for="stock">
                    Availability
                </label>

                <select name="stock" id="stock">

                    <option value="">All Products</option>

                    <option value="in" <?= $stock === 'in' ? 'selected' : '' ?>>
                        In Stock
                    </option>

                    <option value="low" <?= $stock === 'low' ? 'selected' : '' ?>>
                        Low Stock (Below 5)
                    </option>

                    <option value="out" <?= $stock === 'out' ? 'selected' : '' ?>>
                        Out of Stock
                    </option>

                </select>

            </div>

            <button type="submit" class="filter-button">
                Search
            </button>

            <a href="products.php" class="clear-button">
                Clear Filters
            </a>

        </form>

    </div>

    <!-- PRODUCT COUNT -->

    <div class="product-count">
        Showing <?= $totalProducts ?> of <?= $allProductsCount ?> products
    </div>

    <!-- PRODUCTS TABLE -->

    <div class="table-wrap">

        <?php if (empty($products)): ?>

            <div class="empty">

                <?php if ($search !== '' || $gender !== '' || $stock !== ''): ?>

                    No products match your filters.

                <?php else: ?>

                    No products found. Add your first product.

                <?php endif; ?>

            </div>

        <?php else: ?>

            <table>

                <thead>

                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Brand</th>
                        <th>Gender</th>
                        <th>Price</th>
                        <th>Stock Status</th>
                        <th>Volume</th>
                        <th>Featured</th>
                        <th>Quick Update</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($products as $product): ?>

                        <?php
                            $productStock = (int) $product['stock'];
                            $isOutOfStock = $productStock === 0;
                            $isLowStock = $productStock > 0 && $productStock < LOW_STOCK_LIMIT;
                        ?>

                        <tr>

                            <td>

                                <?php if (!empty($product['image'])): ?>

                                    <img
                                        class="product-image"
                                        src="../<?= e(ltrim($product['image'], '/')) ?>"
                                        alt="<?= e($product['name']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="product-image"></div>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e($product['name']) ?>
                            </td>

                            <td>
                                <?= e($product['brand']) ?>
                            </td>

                            <td>
                                <?= e($product['gender'] ?? 'Unisex') ?>
                            </td>

                            <td>
                                <?= number_format((float) $product['price']) ?> T
                            </td>

                            <td>

                                <span class="<?= $isOutOfStock ? 'out-of-stock' : 'stock' ?>">
                                    <?= $productStock ?>
                                </span>

                                <?php if ($isOutOfStock): ?>

                                    <div>
                                        <span class="stock-danger">
                                            OUT OF STOCK
                                        </span>
                                    </div>

                                <?php elseif ($isLowStock): ?>

                                    <div>
                                        <span class="stock-warning">
                                            LOW STOCK
                                        </span>
                                    </div>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e($product['volume'] ?? '-') ?>
                            </td>

                            <td>
                                <?= (int) $product['is_featured'] === 1 ? 'Yes' : 'No' ?>
                            </td>

                            <!-- QUICK UPDATE -->

                            <td>

                                <form
                                    class="quick-update-form"
                                    action="product-quick-update.php"
                                    method="POST"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $product['id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION['product_quick_update_csrf']) ?>"
                                    >

                                    <input
                                        type="number"
                                        class="quick-stock"
                                        name="stock"
                                        min="0"
                                        value="<?= $productStock ?>"
                                        aria-label="Product stock"
                                        required
                                    >

                                    <select
                                        class="quick-featured"
                                        name="is_featured"
                                        aria-label="Featured status"
                                    >

                                        <option
                                            value="0"
                                            <?= (int) $product['is_featured'] === 0 ? 'selected' : '' ?>
                                        >
                                            No
                                        </option>

                                        <option
                                            value="1"
                                            <?= (int) $product['is_featured'] === 1 ? 'selected' : '' ?>
                                        >
                                            Yes
                                        </option>

                                    </select>

                                    <button
                                        type="submit"
                                        class="save-button"
                                    >
                                        Save
                                    </button>

                                </form>

                            </td>

                            <!-- ACTIONS -->

                            <td>

                                <div class="actions">

                                    <a href="product-edit.php?id=<?= (int) $product['id'] ?>">
                                        Edit
                                    </a>

                                    <form
                                        class="delete-form"
                                        action="product-delete.php"
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this product?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $product['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['product_delete_csrf']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-button"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
