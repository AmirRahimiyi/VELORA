
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if (
    empty($_SESSION['admin_logged_in']) ||
    empty($_SESSION['admin_id'])
) {
    header('Location: login.php');
    exit;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$allowedStatuses = [
    'pending',
    'processing',
    'completed',
    'cancelled'
];

if (empty($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
    header('Location: orders.php');
    exit;
}

$orderId = (int) $_GET['id'];

if (empty($_SESSION['order_status_csrf'])) {
    $_SESSION['order_status_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $newStatus = $_POST['status'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['order_status_csrf'], $token)
    ) {
        $error = 'Invalid request. Please try again.';
    } elseif (!in_array($newStatus, $allowedStatuses, true)) {
        $error = 'Invalid order status.';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = :status
                WHERE id = :id
            ");

            $stmt->execute([
                'status' => $newStatus,
                'id' => $orderId
            ]);

            $success = 'Order status updated successfully.';
        } catch (PDOException $exception) {
            $error = 'Could not update order status.';
        }
    }
}

$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

$stmt = $pdo->prepare("
    SELECT product_name, quantity, unit_price
    FROM order_items
    WHERE order_id = :order_id
");

$stmt->execute(['order_id' => $orderId]);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Details | VELORA</title>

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
            max-width: 1000px;
            margin: auto;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        h1 {
            font-size: 28px;
        }

        a {
            color: #c5a77b;
            text-decoration: none;
        }

        .card {
            background: #191a17;
            border: 1px solid #30312c;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 22px;
        }

        h2 {
            font-size: 18px;
            margin-top: 0;
            color: #c5a77b;
        }

        .info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 22px;
        }

        .info p {
            color: #aaa;
            margin-bottom: 7px;
            font-size: 13px;
        }

        .info strong {
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 450px;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 10px;
            text-align: left;
            border-bottom: 1px solid #30312c;
        }

        th {
            color: #c5a77b;
            font-size: 12px;
        }

        select, button {
            padding: 12px 15px;
            border-radius: 5px;
            font-size: 14px;
        }

        select {
            background: #10110f;
            color: white;
            border: 1px solid #555;
        }

        button {
            background: #c5a77b;
            color: #10110f;
            border: 0;
            cursor: pointer;
            font-weight: bold;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .message {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .error {
            background: #492522;
            color: #ffb8b0;
        }

        .success {
            background: #203c2b;
            color: #a9e8ba;
        }

        .total {
            text-align: right;
            font-size: 19px;
            color: #c5a77b;
            margin-top: 20px;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            header {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header>
        <h1>Order #<?= (int) $order['id'] ?></h1>
        <a href="orders.php">← Back to Orders</a>
    </header>

    <?php if ($error): ?>
        <div class="message error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= e($success) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>Customer Information</h2>

        <div class="info">
            <div>
                <p>Full Name</p>
                <strong><?= e($order['customer_name']) ?></strong>
            </div>

            <div>
                <p>Email</p>
                <strong><?= e($order['customer_email']) ?></strong>
            </div>

            <div>
                <p>Phone</p>
                <strong><?= e($order['customer_phone']) ?></strong>
            </div>

            <div>
                <p>Order Date</p>
                <strong><?= e($order['created_at']) ?></strong>
            </div>
        </div>

        <p style="color:#aaa;margin-top:25px">Delivery Address</p>
        <strong><?= nl2br(e($order['customer_address'])) ?></strong>
    </section>

    <section class="card">
        <h2>Order Items</h2>

        <?php if (empty($items)): ?>
            <p>No items found for this order.</p>
        <?php else: ?>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['product_name']) ?></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td>
                                    <?= number_format((float) $item['unit_price']) ?> T
                                </td>
                                <td>
                                    <?= number_format(
                                        (float) $item['unit_price'] *
                                        (int) $item['quantity']
                                    ) ?> T
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

        <div class="total">
            Total: <?= number_format((float) $order['total_amount']) ?> T
        </div>
    </section>

    <section class="card">
        <h2>Update Order Status</h2>

        <form method="POST" class="form-row">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['order_status_csrf']) ?>"
            >

            <select name="status" required>
                <?php foreach ($allowedStatuses as $status): ?>
                    <option
                        value="<?= e($status) ?>"
                        <?= $order['status'] === $status ? 'selected' : '' ?>
                    >
                        <?= e(ucfirst($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Update Status</button>
        </form>
    </section>

</div>

</body>
</html>
