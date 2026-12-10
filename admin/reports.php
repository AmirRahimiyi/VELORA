
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// =====================================
// ADMIN AUTHENTICATION
// =====================================

if (
    empty($_SESSION['admin_logged_in']) ||
    empty($_SESSION['admin_id'])
) {
    header('Location: login.php');
    exit;
}

// =====================================
// HELPERS
// =====================================

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function validDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

// =====================================
// DATE FILTER
// =====================================

$today = date('Y-m-d');
$defaultStart = date('Y-m-d', strtotime('-29 days'));

$startDate = $_GET['start_date'] ?? $defaultStart;
$endDate = $_GET['end_date'] ?? $today;

if (!is_string($startDate) || !validDate($startDate)) {
    $startDate = $defaultStart;
}

if (!is_string($endDate) || !validDate($endDate)) {
    $endDate = $today;
}

if ($startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$startDateTime = $startDate . ' 00:00:00';
$endDateTime = $endDate . ' 23:59:59';

// =====================================
// REPORT STATISTICS
// =====================================

$statsQuery = $pdo->prepare("
    SELECT
        COUNT(*) AS total_orders,

        SUM(CASE
            WHEN status = 'completed' THEN 1
            ELSE 0
        END) AS completed_orders,

        SUM(CASE
            WHEN status = 'pending' THEN 1
            ELSE 0
        END) AS pending_orders,

        SUM(CASE
            WHEN status = 'processing' THEN 1
            ELSE 0
        END) AS processing_orders,

        SUM(CASE
            WHEN status = 'cancelled' THEN 1
            ELSE 0
        END) AS cancelled_orders,

        COALESCE(SUM(
            CASE
                WHEN status = 'completed' THEN total_amount
                ELSE 0
            END
        ), 0) AS total_revenue,

        COALESCE(AVG(
            CASE
                WHEN status = 'completed' THEN total_amount
                ELSE NULL
            END
        ), 0) AS average_order_value

    FROM orders

    WHERE created_at BETWEEN :start_date AND :end_date
");

$statsQuery->execute([
    ':start_date' => $startDateTime,
    ':end_date' => $endDateTime
]);

$stats = $statsQuery->fetch(PDO::FETCH_ASSOC) ?: [];

$totalOrders = (int) ($stats['total_orders'] ?? 0);
$completedOrders = (int) ($stats['completed_orders'] ?? 0);
$pendingOrders = (int) ($stats['pending_orders'] ?? 0);
$processingOrders = (int) ($stats['processing_orders'] ?? 0);
$cancelledOrders = (int) ($stats['cancelled_orders'] ?? 0);

$totalRevenue = (float) ($stats['total_revenue'] ?? 0);
$averageOrderValue = (float) ($stats['average_order_value'] ?? 0);

// =====================================
// STATUS PERCENTAGES
// =====================================

$completionRate = $totalOrders > 0
    ? ($completedOrders / $totalOrders) * 100
    : 0;

$pendingRate = $totalOrders > 0
    ? ($pendingOrders / $totalOrders) * 100
    : 0;

$processingRate = $totalOrders > 0
    ? ($processingOrders / $totalOrders) * 100
    : 0;

$cancelledRate = $totalOrders > 0
    ? ($cancelledOrders / $totalOrders) * 100
    : 0;

// =====================================
// RECENT ORDERS
// =====================================

$recentQuery = $pdo->prepare("
    SELECT
        id,
        customer_name,
        customer_email,
        total_amount,
        status,
        created_at

    FROM orders

    WHERE created_at BETWEEN :start_date AND :end_date

    ORDER BY created_at DESC

    LIMIT 10
");

$recentQuery->execute([
    ':start_date' => $startDateTime,
    ':end_date' => $endDateTime
]);

$recentOrders = $recentQuery->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// BEST-SELLING PRODUCTS
// =====================================

$bestSellingQuery = $pdo->prepare("
    SELECT
        oi.product_id,
        oi.product_name,
        COALESCE(NULLIF(p.brand, ''), '—') AS brand,
        SUM(oi.quantity) AS units_sold,
        SUM(oi.quantity * oi.unit_price) AS product_revenue

    FROM order_items oi

    INNER JOIN orders o
        ON o.id = oi.order_id

    LEFT JOIN products p
        ON p.id = oi.product_id

    WHERE
        o.status = 'completed'
        AND o.created_at BETWEEN :start_date AND :end_date

    GROUP BY
        oi.product_id,
        oi.product_name,
        p.brand

    ORDER BY
        units_sold DESC,
        product_revenue DESC,
        oi.product_name ASC

    LIMIT 10
");

$bestSellingQuery->execute([
    ':start_date' => $startDateTime,
    ':end_date' => $endDateTime
]);

$bestSellingProducts = $bestSellingQuery->fetchAll(PDO::FETCH_ASSOC);

$adminName = $_SESSION['admin_username'] ?? 'Administrator';

$exportUrl = 'reports-export.php?' . http_build_query([
    'start_date' => $startDate,
    'end_date' => $endDate
]);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales Reports | VELORA Admin</title>

    <style>

        :root {
            --dark: #171916;
            --dark-soft: #22251f;
            --champagne: #e9e2d3;
            --gold: #a18a65;
            --ivory: #f7f5ef;
            --white: #fff;
            --muted: #88877f;
            --border: #e5e1d8;
            --green: #64866b;
            --orange: #b68a52;
            --red: #a9655d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: var(--ivory);
            color: var(--dark);
            font-family: Arial, sans-serif;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button,
        input {
            font: inherit;
        }

        .dashboard {
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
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
            font-size: 27px;
            letter-spacing: 6px;
        }

        .sidebar-label {
            margin-bottom: 15px;
            color: #8d8e84;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .sidebar nav {
            display: grid;
            gap: 8px;
        }

        .sidebar nav a,
        .sidebar-bottom a {
            padding: 13px 14px;
            color: #c5c5bc;
            font-size: 12px;
            transition: .2s ease;
        }

        .sidebar nav a:hover,
        .sidebar nav a.active,
        .sidebar-bottom a:hover {
            background: #292d26;
            color: var(--champagne);
        }

        .sidebar nav a.active {
            border-left: 2px solid var(--gold);
        }

        .sidebar-bottom {
            display: grid;
            gap: 8px;
            margin-top: auto;
        }

        .logout-button {
            width: 100%;
            padding: 13px 14px;
            border: 0;
            background: transparent;
            color: #c5c5bc;
            text-align: left;
            cursor: pointer;
            font-size: 12px;
        }

        .logout-button:hover {
            background: #292d26;
            color: var(--champagne);
        }

        /* MAIN */

        .main {
            min-width: 0;
            padding: 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 35px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--border);
        }

        .page-title {
            font-family: Georgia, serif;
            font-size: clamp(25px, 3vw, 34px);
            font-weight: 400;
        }

        .admin-info {
            color: var(--muted);
            font-size: 12px;
        }

        .admin-info strong {
            color: var(--dark);
        }

        /* PAGE HEADING */

        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h2 {
            margin-bottom: 9px;
            font-family: Georgia, serif;
            font-size: 25px;
            font-weight: 400;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        /* FILTER */

        .filter-panel {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 15px;
            margin-bottom: 28px;
            padding: 22px;
            border: 1px solid var(--border);
            background: var(--white);
        }

        .filter-field {
            display: grid;
            gap: 9px;
        }

        .filter-field label {
            color: var(--muted);
            font-size: 10px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .filter-field input {
            min-width: 175px;
            padding: 11px 12px;
            border: 1px solid var(--border);
            background: var(--ivory);
            color: var(--dark);
            outline: none;
        }

        .filter-field input:focus {
            border-color: var(--gold);
        }

        .filter-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 11px 17px;
            border: 1px solid var(--gold);
            background: var(--dark);
            color: var(--white);
            cursor: pointer;
            font-size: 10px;
            letter-spacing: 1px;
            transition: .2s ease;
        }

        .button:hover {
            background: var(--gold);
            color: var(--dark);
        }

        .button-outline {
            background: transparent;
            color: var(--dark);
        }

        .button-outline:hover {
            background: var(--gold);
            color: var(--dark);
        }

        /* REPORT META */

        .report-meta {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
            color: var(--muted);
            font-size: 11px;
        }

        /* STATISTICS */

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .stat-card {
            min-height: 145px;
            padding: 24px;
            border: 1px solid var(--border);
            background: var(--white);
        }

        .stat-card p {
            margin-bottom: 18px;
            color: var(--muted);
            font-size: 11px;
        }

        .stat-card strong {
            display: block;
            margin-bottom: 10px;
            font-family: Georgia, serif;
            font-size: clamp(23px, 2.5vw, 31px);
            font-weight: 400;
            overflow-wrap: anywhere;
        }

        .stat-card small {
            color: #99958d;
            font-size: 10px;
        }

        .stat-card.revenue {
            background: var(--dark);
            color: var(--champagne);
        }

        .stat-card.revenue p,
        .stat-card.revenue small {
            color: #b8b3a7;
        }

        .stat-card.revenue strong {
            color: var(--champagne);
        }

        /* PANELS */

        .panel {
            margin-bottom: 25px;
            padding: 25px;
            border: 1px solid var(--border);
            background: var(--white);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 24px;
        }

        .panel-header h3 {
            font-family: Georgia, serif;
            font-size: 21px;
            font-weight: 400;
        }

        .panel-header span {
            color: var(--muted);
            font-size: 10px;
        }

        /* STATUS */

        .status-list {
            display: grid;
            gap: 20px;
        }

        .status-item {
            display: grid;
            gap: 9px;
        }

        .status-info {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            color: #625f58;
            font-size: 11px;
        }

        .status-info strong {
            color: var(--dark);
        }

        .progress {
            height: 7px;
            overflow: hidden;
            background: #eeece6;
        }

        .progress span {
            display: block;
            height: 100%;
            min-width: 0;
        }

        .progress .completed {
            background: var(--green);
        }

        .progress .pending {
            background: var(--orange);
        }

        .progress .processing {
            background: var(--gold);
        }

        .progress .cancelled {
            background: var(--red);
        }

        /* TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            white-space: nowrap;
        }

        th {
            padding: 14px 12px;
            border-bottom: 1px solid var(--border);
            color: #99958d;
            font-size: 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #f0eee9;
            color: #625f58;
            font-size: 11px;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .order-id {
            color: var(--dark);
            font-weight: 700;
        }

        .customer-name {
            display: block;
            margin-bottom: 5px;
            color: var(--dark);
            font-weight: 600;
        }

        .customer-email {
            color: #99958d;
            font-size: 10px;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 9px;
            background: #eeece6;
            color: #625f58;
            font-size: 9px;
            text-transform: uppercase;
        }

        .status-badge.completed {
            background: #e8efe8;
            color: #527258;
        }

        .status-badge.pending {
            background: #f5eee2;
            color: #99713e;
        }

        .status-badge.processing {
            background: #f0eadf;
            color: #8d744c;
        }

        .status-badge.cancelled {
            background: #f3e8e6;
            color: #a05f58;
        }

        .view-link {
            color: var(--gold);
            font-size: 10px;
        }

        .empty-state {
            padding: 35px 15px;
            color: var(--muted);
            text-align: center;
            white-space: normal;
        }

        /* BEST-SELLING PRODUCTS */

        .product-name {
            display: block;
            margin-bottom: 5px;
            color: var(--dark);
            font-weight: 600;
        }

        .product-brand {
            color: #99958d;
            font-size: 10px;
        }

        .rank-number {
            display: inline-grid;
            place-items: center;
            width: 25px;
            height: 25px;
            background: #f0eee8;
            color: var(--dark);
            font-size: 10px;
            font-weight: 700;
        }

        .sales-number {
            color: var(--dark);
            font-weight: 700;
        }

        .product-revenue {
            color: var(--green);
            font-weight: 700;
        }

        .footer-note {
            padding-top: 15px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.7;
        }

        /* RESPONSIVE */

        @media (max-width: 1050px) {
            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .dashboard {
                grid-template-columns: 1fr;
            }

            .sidebar {
                padding: 20px;
            }

            .logo {
                margin-bottom: 22px;
            }

            .sidebar nav {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .sidebar-bottom {
                margin-top: 20px;
            }

            .main {
                padding: 22px 16px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .filter-field,
            .filter-field input {
                width: 100%;
            }

            .filter-panel {
                align-items: stretch;
                flex-direction: column;
            }

            .filter-actions {
                width: 100%;
            }

            .filter-actions .button {
                flex: 1;
            }
        }

        /* PRINT */

        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }

            body {
                min-height: auto;
                background: #fff !important;
                color: #000 !important;
                font-size: 10px;
            }

            .dashboard {
                display: block;
            }

            .sidebar,
            .topbar,
            .filter-panel,
            .no-print {
                display: none !important;
            }

            .main {
                padding: 0 !important;
            }

            .page-heading {
                margin-bottom: 18px;
            }

            .page-heading h2,
            .panel-header h3 {
                color: #000 !important;
            }

            .report-meta {
                color: #444 !important;
            }

            .stats {
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
            }

            .stat-card,
            .stat-card.revenue,
            .panel {
                min-height: auto;
                padding: 13px;
                border: 1px solid #ccc !important;
                background: #fff !important;
                color: #000 !important;
                box-shadow: none !important;
                break-inside: avoid;
            }

            .stat-card p,
            .stat-card small,
            .stat-card strong,
            .stat-card.revenue p,
            .stat-card.revenue small,
            .stat-card.revenue strong {
                color: #000 !important;
            }

            .panel {
                margin-bottom: 12px;
            }

            .progress {
                border: 1px solid #ccc;
                background: #eee !important;
            }

            .progress span {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            table {
                width: 100%;
                white-space: normal;
            }

            th,
            td {
                padding: 8px 5px;
                border-bottom: 1px solid #ccc !important;
                color: #000 !important;
                font-size: 8px;
            }

            .status-badge {
                border: 1px solid #ccc;
                background: #fff !important;
                color: #000 !important;
            }

            .view-link,
            .footer-note {
                color: #000 !important;
            }
        }

    </style>

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="logo">VELORA.</div>

        <p class="sidebar-label">Main Menu</p>

        <nav>

            <a href="index.php">Dashboard</a>

            <a href="orders.php">Orders</a>

            <a href="products.php">Products</a>

            <a href="reports.php" class="active">Sales Reports</a>

        </nav>

        <div class="sidebar-bottom">

            <p class="sidebar-label">Account</p>

            <form action="logout.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['admin_logout_csrf'] ?? '') ?>"
                >

                <button type="submit" class="logout-button">
                    Logout
                </button>

            </form>

            <a href="../index.php">View Store</a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->

    <main class="main">

        <header class="topbar">

            <h1 class="page-title">Sales Reports.</h1>

            <div class="admin-info">
                Welcome back,
                <strong><?= e($adminName) ?></strong>
            </div>

        </header>

        <section class="page-heading">

            <h2>Sales Overview</h2>

            <p>
                Monitor orders, revenue and sales performance
                across your selected date range.
            </p>

        </section>

        <!-- DATE FILTER -->

        <form method="GET" action="reports.php" class="filter-panel">

            <div class="filter-field">

                <label for="start_date">Start Date</label>

                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?= e($startDate) ?>"
                    required
                >

            </div>

            <div class="filter-field">

                <label for="end_date">End Date</label>

                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="<?= e($endDate) ?>"
                    required
                >

            </div>

            <div class="filter-actions">

                <button type="submit" class="button">
                    APPLY FILTER
                </button>

                <a href="reports.php" class="button button-outline">
                    RESET
                </a>

                <a href="<?= e($exportUrl) ?>" class="button button-outline export-button">
                    EXPORT CSV
                </a>

                <button
                    type="button"
                    class="button button-outline print-button"
                    onclick="window.print()"
                >
                    PRINT REPORT
                </button>

            </div>

        </form>

        <!-- REPORT DATE -->

        <div class="report-meta">

            <span>
                Report period:
                <?= e($startDate) ?> — <?= e($endDate) ?>
            </span>

            <span>
                Generated: <?= date('Y-m-d H:i') ?>
            </span>

        </div>

        <!-- STATISTICS -->

        <section class="stats">

            <article class="stat-card">

                <p>Total Orders</p>

                <strong><?= number_format($totalOrders) ?></strong>

                <small>All orders in selected period</small>

            </article>

            <article class="stat-card revenue">

                <p>Total Revenue</p>

                <strong><?= number_format($totalRevenue) ?> T</strong>

                <small>Completed orders only</small>

            </article>

            <article class="stat-card">

                <p>Average Order Value</p>

                <strong><?= number_format($averageOrderValue) ?> T</strong>

                <small>Average of completed orders</small>

            </article>

            <article class="stat-card">

                <p>Completed Orders</p>

                <strong><?= number_format($completedOrders) ?></strong>

                <small><?= number_format($completionRate, 1) ?>% of all orders</small>

            </article>

            <article class="stat-card">

                <p>Pending Orders</p>

                <strong><?= number_format($pendingOrders) ?></strong>

                <small><?= number_format($pendingRate, 1) ?>% of all orders</small>

            </article>

            <article class="stat-card">

                <p>Processing Orders</p>

                <strong><?= number_format($processingOrders) ?></strong>

                <small><?= number_format($processingRate, 1) ?>% of all orders</small>

            </article>

        </section>

        <!-- ORDER STATUS -->

        <section class="panel">

            <div class="panel-header">

                <h3>Order Status Overview</h3>

                <span><?= number_format($totalOrders) ?> total orders</span>

            </div>

            <div class="status-list">

                <div class="status-item">

                    <div class="status-info">
                        <span>Completed</span>
                        <strong>
                            <?= number_format($completedOrders) ?>
                            (<?= number_format($completionRate, 1) ?>%)
                        </strong>
                    </div>

                    <div class="progress">
                        <span
                            class="completed"
                            style="width: <?= min(100, $completionRate) ?>%"
                        ></span>
                    </div>

                </div>

                <div class="status-item">

                    <div class="status-info">
                        <span>Pending</span>
                        <strong>
                            <?= number_format($pendingOrders) ?>
                            (<?= number_format($pendingRate, 1) ?>%)
                        </strong>
                    </div>

                    <div class="progress">
                        <span
                            class="pending"
                            style="width: <?= min(100, $pendingRate) ?>%"
                        ></span>
                    </div>

                </div>

                <div class="status-item">

                    <div class="status-info">
                        <span>Processing</span>
                        <strong>
                            <?= number_format($processingOrders) ?>
                            (<?= number_format($processingRate, 1) ?>%)
                        </strong>
                    </div>

                    <div class="progress">
                        <span
                            class="processing"
                            style="width: <?= min(100, $processingRate) ?>%"
                        ></span>
                    </div>

                </div>

                <div class="status-item">

                    <div class="status-info">
                        <span>Cancelled</span>
                        <strong>
                            <?= number_format($cancelledOrders) ?>
                            (<?= number_format($cancelledRate, 1) ?>%)
                        </strong>
                    </div>

                    <div class="progress">
                        <span
                            class="cancelled"
                            style="width: <?= min(100, $cancelledRate) ?>%"
                        ></span>
                    </div>

                </div>

            </div>

        </section>

        <!-- BEST-SELLING PRODUCTS -->

        <section class="panel">

            <div class="panel-header">
                <h3>Best-Selling Products</h3>
                <span>Top 10 by units sold · Completed orders only</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Product</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($bestSellingProducts)): ?>

                            <?php foreach ($bestSellingProducts as $index => $product): ?>

                                <tr>

                                    <td>
                                        <span class="rank-number">
                                            <?= $index + 1 ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="product-name">
                                            <?= e($product['product_name']) ?>
                                        </span>

                                        <span class="product-brand">
                                            <?= e($product['brand']) ?>
                                            · Product #<?= (int) $product['product_id'] ?>
                                        </span>
                                    </td>

                                    <td class="sales-number">
                                        <?= number_format((int) $product['units_sold']) ?>
                                    </td>

                                    <td class="product-revenue">
                                        <?= number_format((float) $product['product_revenue']) ?> T
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty-state">
                                    No completed product sales found in this date range.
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

                <h3>Recent Orders</h3>

                <span>Latest 10 orders in this period</span>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="no-print">Action</th>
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

                                        <span class="customer-name">
                                            <?= e($order['customer_name']) ?>
                                        </span>

                                        <span class="customer-email">
                                            <?= e($order['customer_email']) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= number_format((float) $order['total_amount']) ?> T
                                    </td>

                                    <td>

                                        <span class="status-badge <?= e($order['status']) ?>">
                                            <?= e($order['status']) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= e($order['created_at']) ?>
                                    </td>

                                    <td class="no-print">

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
                                    No orders found in this date range.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <p class="footer-note">
            Revenue and product sales are calculated from completed orders only.
            Pending, processing and cancelled orders are excluded. Product revenue
            is calculated using the saved unit price multiplied by quantity.
        </p>

    </main>

</div>

</body>
</html>
