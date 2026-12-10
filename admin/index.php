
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
// SECURITY
// ================================

if (empty($_SESSION['admin_logout_csrf'])) {
    $_SESSION['admin_logout_csrf'] = bin2hex(random_bytes(32));
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ================================
// DASHBOARD STATISTICS
// ================================

$totalOrders = (int) $pdo->query("
    SELECT COUNT(*)
    FROM orders
")->fetchColumn();

$totalProducts = (int) $pdo->query("
    SELECT COUNT(*)
    FROM products
")->fetchColumn();

$pendingOrders = (int) $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'pending'
")->fetchColumn();

$processingOrders = (int) $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'processing'
")->fetchColumn();

$totalRevenue = (float) $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE status IN ('processing', 'completed')
")->fetchColumn();

// ================================
// INVENTORY STATISTICS
// ================================

$inventoryStmt = $pdo->query("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN stock > 0 AND stock < " . LOW_STOCK_LIMIT . "
                THEN 1 ELSE 0
            END
        ), 0) AS low_stock_count,

        COALESCE(SUM(
            CASE
                WHEN stock = 0
                THEN 1 ELSE 0
            END
        ), 0) AS out_of_stock_count

    FROM products
");

$inventoryStats = $inventoryStmt->fetch(PDO::FETCH_ASSOC);

$lowStockCount = (int) $inventoryStats['low_stock_count'];
$outOfStockCount = (int) $inventoryStats['out_of_stock_count'];

// ================================
// LOW STOCK PRODUCTS
// ================================

$lowStockProducts = $pdo->query("
    SELECT
        id,
        name,
        brand,
        stock
    FROM products
    WHERE stock < " . LOW_STOCK_LIMIT . "
    ORDER BY stock ASC, name ASC
    LIMIT 8
")->fetchAll();

// ================================
// RECENT ORDERS
// ================================

$recentOrders = $pdo->query("
    SELECT
        id,
        customer_name,
        total_amount,
        status,
        created_at
    FROM orders
    ORDER BY created_at DESC
    LIMIT 8
")->fetchAll();

$adminName = $_SESSION['admin_username'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | VELORA Admin</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --dark: #171916;
            --dark-soft: #22251f;
            --champagne: #e9e2d3;
            --gold: #a18a65;
            --ivory: #f7f5ef;
            --white: #fff;
            --muted: #88877f;
            --border: #e5e1d8;
            --warning: #a16d25;
            --danger: #a34b42;
        }

        body {
            min-height: 100vh;
            background: var(--ivory);
            color: var(--dark);
            font-family: Arial, sans-serif;
        }

        a {
            text-decoration: none;
        }

        /* LAYOUT */

        .dashboard {
            display: grid;
            grid-template-columns: 240px 1fr;
            min-height: 100vh;
        }

        /* SIDEBAR */

        .sidebar {
            display: flex;
            flex-direction: column;
            padding: 35px 22px;
            background: var(--dark);
            color: var(--white);
        }

        .logo {
            margin-bottom: 55px;
            font-family: Georgia, serif;
            font-size: 28px;
            letter-spacing: 6px;
        }

        .sidebar-label {
            margin: 0 10px 12px;
            color: #77796f;
            font-size: 9px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .sidebar a,
        .logout-button {
            display: block;
            width: 100%;
            padding: 14px 10px;
            border: 0;
            background: transparent;
            color: #d7d4ca;
            text-align: left;
            font-family: inherit;
            font-size: 13px;
            cursor: pointer;
            transition: color .2s ease;
        }

        .sidebar a:hover,
        .logout-button:hover {
            color: var(--gold);
        }

        .sidebar .active {
            color: var(--gold);
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 30px;
            border-top: 1px solid #34362f;
        }

        /* MAIN */

        .main {
            min-width: 0;
            padding: 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 38px;
        }

        .page-title {
            font-family: Georgia, serif;
            font-size: clamp(30px, 4vw, 40px);
            font-weight: 400;
        }

        .admin-info {
            color: var(--muted);
            font-size: 12px;
        }

        .admin-info strong {
            color: var(--dark);
        }

        /* STATISTICS */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat {
            min-width: 0;
            padding: 25px;
            background: var(--white);
            border: 1px solid var(--border);
        }

        .stat p {
            margin-bottom: 15px;
            color: var(--muted);
            font-size: 12px;
        }

        .stat strong {
            font-family: Georgia, serif;
            font-size: clamp(22px, 3vw, 30px);
            font-weight: 400;
        }

        .stat small {
            display: block;
            margin-top: 10px;
            color: var(--muted);
            font-size: 10px;
        }

        /* REPORTS CARD */

        .reports-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            padding: 27px 30px;
            margin-bottom: 25px;
            background: var(--dark);
            color: var(--white);
            border: 1px solid var(--dark);
        }

        .reports-content {
            min-width: 0;
        }

        .reports-label {
            color: var(--gold);
            font-size: 10px;
            letter-spacing: 3px;
            margin-bottom: 12px;
        }

        .reports-card h2 {
            font-family: Georgia, serif;
            font-size: 24px;
            font-weight: 400;
            margin-bottom: 9px;
        }

        .reports-description {
            color: #aaa99f;
            font-size: 12px;
            line-height: 1.7;
        }

        .reports-count {
            margin-top: 16px;
            color: #d7d4ca;
            font-size: 12px;
        }

        .reports-count strong {
            color: var(--gold);
            font-size: 17px;
            margin-right: 5px;
        }

        .reports-button {
            flex-shrink: 0;
            display: inline-block;
            padding: 13px 20px;
            background: var(--gold);
            color: var(--dark);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            transition: .2s ease;
        }

        .reports-button:hover {
            background: var(--champagne);
        }

        /* INVENTORY ALERTS */

        .inventory-section {
            margin-bottom: 35px;
            padding: 28px;
            background: var(--white);
            border: 1px solid var(--border);
        }

        .inventory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .inventory-header h2 {
            font-family: Georgia, serif;
            font-size: 23px;
            font-weight: 400;
        }

        .inventory-link {
            color: var(--gold);
            font-size: 11px;
            letter-spacing: 1px;
        }

        .inventory-summary {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 22px;
        }

        .inventory-box {
            padding: 20px;
            background: #f8f6f0;
            border: 1px solid var(--border);
        }

        .inventory-box p {
            margin-bottom: 10px;
            color: var(--muted);
            font-size: 11px;
        }

        .inventory-box strong {
            font-family: Georgia, serif;
            font-size: 27px;
            font-weight: 400;
        }

        .inventory-box.warning strong {
            color: var(--warning);
        }

        .inventory-box.danger strong {
            color: var(--danger);
        }

        .inventory-notice {
            padding: 14px 17px;
            margin-bottom: 22px;
            background: #fff3e8;
            border-left: 3px solid var(--danger);
            color: #87453d;
            font-size: 12px;
            line-height: 1.7;
        }

        .inventory-notice.safe {
            background: #edf5ed;
            border-left-color: #638968;
            color: #466c4b;
        }

        .inventory-table {
            overflow-x: auto;
        }

        .inventory-table table {
            min-width: 420px;
        }

        .stock-value {
            font-weight: bold;
            color: var(--warning);
        }

        .stock-zero {
            font-weight: bold;
            color: var(--danger);
        }

        .stock-badge {
            display: inline-block;
            margin-left: 7px;
            padding: 5px 7px;
            background: #fff0dc;
            color: var(--warning);
            font-size: 9px;
            font-weight: bold;
        }

        .stock-badge.danger {
            background: #fae9e7;
            color: var(--danger);
        }

        /* PANELS */

        .panel {
            padding: 28px;
            margin-bottom: 25px;
            background: var(--white);
            border: 1px solid var(--border);
            overflow-x: auto;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .panel-header h2 {
            font-family: Georgia, serif;
            font-size: 23px;
            font-weight: 400;
        }

        .view-all {
            color: var(--gold);
            font-size: 11px;
            letter-spacing: 1px;
        }

        .view-all:hover {
            color: var(--dark);
        }

        table {
            width: 100%;
            min-width: 680px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 16px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 12px;
        }

        th {
            color: var(--muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        td {
            color: #44463f;
        }

        .order-id {
            color: var(--dark);
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 2px;
            background: #f0eee8;
            color: #777;
            font-size: 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .status.pending {
            background: #fff4df;
            color: #9a6b22;
        }

        .status.processing {
            background: #e9f0fa;
            color: #456b9c;
        }

        .status.completed {
            background: #e8f4e9;
            color: #47764b;
        }

        .status.cancelled {
            background: #fae9e7;
            color: #a34b42;
        }

        .view-link {
            color: var(--gold);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .view-link:hover {
            color: var(--dark);
        }

        .empty-state {
            padding: 35px;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        /* RESPONSIVE */

        @media (max-width: 1050px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 700px) {

            .dashboard {
                grid-template-columns: 1fr;
            }

            .sidebar {
                padding: 20px;
            }

            .logo {
                margin-bottom: 20px;
            }

            .sidebar-label {
                display: none;
            }

            .sidebar a {
                display: inline-block;
                width: auto;
                padding: 12px 10px;
            }

            .sidebar-bottom {
                margin-top: 10px;
                padding-top: 10px;
            }

            .logout-button {
                width: auto;
                padding: 12px 10px;
            }

            .main {
                padding: 25px 16px;
            }

            .stats {
                gap: 10px;
            }

            .stat {
                padding: 18px;
            }

            .panel,
            .inventory-section {
                padding: 18px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .reports-card {
                align-items: flex-start;
                flex-direction: column;
                padding: 23px;
            }

            .reports-button {
                width: 100%;
                text-align: center;
            }

            .inventory-summary {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 380px) {

            .stats {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo">VELORA.</div>

        <p class="sidebar-label">Management</p>

        <a href="index.php" class="active">
            Dashboard
        </a>

        <a href="orders.php">
            Orders
        </a>

        <a href="products.php">
            Products
        </a>

        <a href="reports.php">
            Sales Reports
        </a>

        <div class="sidebar-bottom">

            <p class="sidebar-label">Account</p>

            <form action="logout.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['admin_logout_csrf']) ?>"
                >

                <button type="submit" class="logout-button">
                    Logout
                </button>

            </form>

            <a href="../index.php">
                View Store
            </a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->

    <main class="main">

        <header class="topbar">

            <h1 class="page-title">
                Dashboard.
            </h1>

            <div class="admin-info">
                Welcome back,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <!-- STATISTICS -->

        <section class="stats">

            <div class="stat">

                <p>Total Orders</p>

                <strong>
                    <?= number_format($totalOrders) ?>
                </strong>

                <small>All registered orders</small>

            </div>

            <div class="stat">

                <p>Total Products</p>

                <strong>
                    <?= number_format($totalProducts) ?>
                </strong>

                <small>Products in catalog</small>

            </div>

            <div class="stat">

                <p>Pending Orders</p>

                <strong>
                    <?= number_format($pendingOrders) ?>
                </strong>

                <small>
                    <?= number_format($processingOrders) ?> processing orders
                </small>

            </div>

            <div class="stat">

                <p>Confirmed Revenue</p>

                <strong>
                    <?= number_format($totalRevenue) ?> T
                </strong>

                <small>Processing and completed orders</small>

            </div>

        </section>

        <!-- SALES REPORTS CARD -->

        <section class="reports-card">

            <div class="reports-content">

                <p class="reports-label">
                    VELORA ANALYTICS
                </p>

                <h2>Sales Reports</h2>

                <p class="reports-description">
                    Monitor revenue, order performance and sales statistics.
                    Choose a date range to generate detailed reports.
                </p>

                <p class="reports-count">
                    Total registered orders:
                    <strong><?= number_format($totalOrders) ?></strong>
                </p>

            </div>

            <a href="reports.php" class="reports-button">
                VIEW REPORTS →
            </a>

        </section>

        <!-- INVENTORY ALERTS -->

        <section class="inventory-section">

            <div class="inventory-header">

                <h2>Inventory Alerts</h2>

                <a href="products.php" class="inventory-link">
                    MANAGE PRODUCTS →
                </a>

            </div>

            <div class="inventory-summary">

                <div class="inventory-box warning">

                    <p>Low Stock Products (1–4 units)</p>

                    <strong>
                        <?= number_format($lowStockCount) ?>
                    </strong>

                </div>

                <div class="inventory-box danger">

                    <p>Out of Stock Products</p>

                    <strong>
                        <?= number_format($outOfStockCount) ?>
                    </strong>

                </div>

            </div>

            <?php if ($outOfStockCount > 0): ?>

                <div class="inventory-notice">
                    Attention: <?= number_format($outOfStockCount) ?>
                    product(s) are currently out of stock.
                    Please review your inventory.
                </div>

            <?php elseif ($lowStockCount > 0): ?>

                <div class="inventory-notice">
                    <?= number_format($lowStockCount) ?>
                    product(s) have low inventory.
                    Consider restocking them soon.
                </div>

            <?php else: ?>

                <div class="inventory-notice safe">
                    All products currently have sufficient inventory.
                </div>

            <?php endif; ?>

            <div class="inventory-table">

                <table>

                    <thead>

                        <tr>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Available Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!empty($lowStockProducts)): ?>

                            <?php foreach ($lowStockProducts as $product): ?>

                                <?php $productStock = (int) $product['stock']; ?>

                                <tr>

                                    <td>
                                        <?= e($product['name']) ?>
                                    </td>

                                    <td>
                                        <?= e($product['brand']) ?>
                                    </td>

                                    <td class="<?= $productStock === 0 ? 'stock-zero' : 'stock-value' ?>">
                                        <?= $productStock ?>
                                    </td>

                                    <td>

                                        <?php if ($productStock === 0): ?>

                                            <span class="stock-badge danger">
                                                OUT OF STOCK
                                            </span>

                                        <?php else: ?>

                                            <span class="stock-badge">
                                                LOW STOCK
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <a
                                            href="product-edit.php?id=<?= (int) $product['id'] ?>"
                                            class="view-link"
                                        >
                                            UPDATE STOCK
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="empty-state">
                                    No inventory alerts. All products are sufficiently stocked.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- RECENT ORDERS -->

        <section class="panel">

            <div class="panel-header">

                <h2>Recent Orders</h2>

                <a href="orders.php" class="view-all">
                    VIEW ALL →
                </a>

            </div>

            <table>

                <thead>

                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($recentOrders)): ?>

                        <?php foreach ($recentOrders as $order): ?>

                            <tr>

                                <td class="order-id">
                                    #<?= (int) $order['id'] ?>
                                </td>

                                <td>
                                    <?= e($order['customer_name']) ?>
                                </td>

                                <td>
                                    <?= number_format((float) $order['total_amount']) ?> T
                                </td>

                                <td>

                                    <span class="status <?= e($order['status']) ?>">
                                        <?= e($order['status']) ?>
                                    </span>

                                </td>

                                <td>
                                    <?= e($order['created_at']) ?>
                                </td>

                                <td>

                                    <a
                                        href="order-details.php?id=<?= (int) $order['id'] ?>"
                                        class="view-link"
                                    >
                                        VIEW
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-state">
                                No orders found yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>
