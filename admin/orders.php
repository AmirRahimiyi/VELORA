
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
// HELPER
// ================================

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ================================
// FILTERS
// ================================

$allowedStatuses = [
    'pending',
    'processing',
    'completed',
    'cancelled'
];

$status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

if (!is_string($status)) {
    $status = '';
}

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

if (!is_string($search)) {
    $search = '';
}

// Limit search length
$search = mb_substr($search, 0, 100);

// ================================
// FETCH ORDERS
// ================================

$sql = "
    SELECT
        id,
        customer_name,
        customer_email,
        customer_phone,
        total_amount,
        status,
        created_at
    FROM orders
    WHERE 1 = 1
";

$params = [];

if ($status !== '') {
    $sql .= " AND status = :status";
    $params['status'] = $status;
}

if ($search !== '') {
    $sql .= "
        AND (
            CAST(id AS CHAR) LIKE :order_id
            OR customer_name LIKE :customer_name
            OR customer_email LIKE :customer_email
            OR customer_phone LIKE :customer_phone
        )
    ";

    $searchTerm = '%' . $search . '%';

    $params['order_id'] = $searchTerm;
    $params['customer_name'] = $searchTerm;
    $params['customer_email'] = $searchTerm;
    $params['customer_phone'] = $searchTerm;
}

$sql .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Orders page error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load orders.');
}

// ================================
// BUILD EXPORT URL
// ================================

$exportParams = [];

if ($status !== '') {
    $exportParams['status'] = $status;
}

if ($search !== '') {
    $exportParams['search'] = $search;
}

$exportUrl = 'orders-export.php';

if (!empty($exportParams)) {
    $exportUrl .= '?' . http_build_query($exportParams);
}

// ================================
// SEARCH CLEAR URL
// ================================

$clearUrl = 'orders.php';

if ($status !== '') {
    $clearUrl .= '?status=' . urlencode($status);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Orders | VELORA Admin</title>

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
            max-width: 1200px;
            margin: auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 35px;
        }

        h1 {
            font-size: 30px;
            margin: 0;
        }

        .subtitle {
            margin: 9px 0 0;
            color: #999;
            font-size: 13px;
        }

        a {
            text-decoration: none;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .export-btn,
        .dashboard-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 18px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
            transition: .2s ease;
        }

        .export-btn {
            background: #c5a77b;
            color: #10110f;
            border: 1px solid #c5a77b;
        }

        .export-btn:hover {
            background: #dfc49b;
        }

        .dashboard-btn {
            background: #252620;
            color: #eee;
            border: 1px solid #44453e;
        }

        .dashboard-btn:hover {
            border-color: #c5a77b;
        }

        /* STATUS FILTERS */

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
        }

        .filters a {
            display: inline-block;
            padding: 10px 15px;
            border: 1px solid #393a35;
            border-radius: 6px;
            color: #c5a77b;
            font-size: 13px;
            transition: .2s ease;
        }

        .filters a:hover {
            border-color: #c5a77b;
        }

        .filters a.active {
            background: #c5a77b;
            color: #10110f;
            border-color: #c5a77b;
        }

        /* SEARCH */

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 22px;
            max-width: 650px;
        }

        .search-input {
            flex: 1;
            min-width: 0;
            padding: 13px 15px;
            background: #191a17;
            border: 1px solid #393a35;
            border-radius: 7px;
            color: #f4f0e8;
            font-size: 14px;
            outline: none;
        }

        .search-input:focus {
            border-color: #c5a77b;
        }

        .search-input::placeholder {
            color: #888;
        }

        .search-btn {
            padding: 13px 20px;
            background: #c5a77b;
            border: none;
            border-radius: 7px;
            color: #10110f;
            font-weight: bold;
            cursor: pointer;
        }

        .search-btn:hover {
            background: #dfc49b;
        }

        .clear-search {
            align-self: center;
            color: #c5a77b;
            font-size: 13px;
            white-space: nowrap;
        }

        /* ORDER COUNT */

        .order-count {
            margin-bottom: 18px;
            color: #aaa;
            font-size: 13px;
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
            border-collapse: collapse;
            min-width: 800px;
        }

        th,
        td {
            padding: 17px;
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
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: #20211d;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #34352f;
            font-size: 12px;
        }

        .details-link {
            color: #c5a77b;
            white-space: nowrap;
        }

        .empty {
            padding: 35px;
            text-align: center;
            color: #aaa;
        }

        @media (max-width: 600px) {
            body {
                padding: 22px 14px;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .header-actions {
                width: 100%;
            }

            .export-btn,
            .dashboard-btn {
                flex: 1;
                padding: 12px 10px;
            }

            h1 {
                font-size: 26px;
            }

            .filters {
                gap: 8px;
            }

            .filters a {
                padding: 9px 11px;
                font-size: 12px;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-input {
                flex-basis: 100%;
            }

            .search-btn {
                flex: 1;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="page-header">

        <div>
            <h1>Orders</h1>

            <p class="subtitle">
                Manage and export your customer orders.
            </p>
        </div>

        <div class="header-actions">

            <a class="export-btn" href="<?= e($exportUrl) ?>">
                ↓ Export CSV
            </a>

            <a class="dashboard-btn" href="index.php">
                Dashboard →
            </a>

        </div>

    </header>

    <!-- STATUS FILTERS -->

    <nav class="filters">

        <a
            class="<?= $status === '' ? 'active' : '' ?>"
            href="orders.php"
        >
            All Orders
        </a>

        <?php foreach ($allowedStatuses as $item): ?>

            <a
                class="<?= $status === $item ? 'active' : '' ?>"
                href="<?= e('orders.php?' . http_build_query(
                    array_filter([
                        'status' => $item,
                        'search' => $search
                    ], static fn($value) => $value !== '')
                )) ?>"
            >
                <?= e(ucfirst($item)) ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <!-- SEARCH FORM -->

    <form class="search-form" method="GET" action="orders.php">

        <?php if ($status !== ''): ?>
            <input
                type="hidden"
                name="status"
                value="<?= e($status) ?>"
            >
        <?php endif; ?>

        <input
            type="search"
            name="search"
            class="search-input"
            placeholder="Search by order ID, name, email or phone..."
            value="<?= e($search) ?>"
        >

        <button type="submit" class="search-btn">
            Search
        </button>

        <?php if ($search !== ''): ?>
            <a class="clear-search" href="<?= e($clearUrl) ?>">
                Clear
            </a>
        <?php endif; ?>

    </form>

    <!-- ORDER COUNT -->

    <div class="order-count">
        <?= count($orders) ?> order(s) found
    </div>

    <!-- ORDERS TABLE -->

    <div class="table-wrap">

        <?php if (empty($orders)): ?>

            <div class="empty">
                No orders found.
            </div>

        <?php else: ?>

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Details</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($orders as $order): ?>

                        <tr>

                            <td>
                                #<?= (int) $order['id'] ?>
                            </td>

                            <td>
                                <?= e($order['customer_name']) ?>
                            </td>

                            <td>
                                <?= e($order['customer_email']) ?>
                            </td>

                            <td>
                                <?= number_format((float) $order['total_amount']) ?> T
                            </td>

                            <td>
                                <span class="status">
                                    <?= e(ucfirst($order['status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($order['created_at']) ?>
                            </td>

                            <td>
                                <a
                                    class="details-link"
                                    href="order-details.php?id=<?= (int) $order['id'] ?>"
                                >
                                    View →
                                </a>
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
