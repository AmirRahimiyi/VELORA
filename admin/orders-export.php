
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
// VALIDATE FILTERS
// ================================

$allowedStatuses = [
    'pending',
    'processing',
    'completed',
    'cancelled'
];

$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

if (!is_string($status) || !is_string($search)) {
    http_response_code(400);
    exit('Invalid filter.');
}

if (
    $status !== '' &&
    !in_array($status, $allowedStatuses, true)
) {
    http_response_code(400);
    exit('Invalid status filter.');
}

$search = trim($search);
$search = mb_substr($search, 0, 100);

// ================================
// CSV SECURITY
// ================================

function csvSafe($value): string
{
    $value = (string) $value;

    if (
        preg_match('/^[\s]*[=+\-@]/u', $value) ||
        preg_match('/^[\t\r]/', $value)
    ) {
        return "'" . $value;
    }

    return $value;
}

// ================================
// FETCH ORDERS
// ================================

$sql = "
    SELECT
        id,
        customer_name,
        customer_email,
        customer_phone,
        customer_address,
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
    error_log('Orders export error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to export orders.');
}

// ================================
// DOWNLOAD CSV
// ================================

$filename = 'velora-orders-' . date('Y-m-d') . '.csv';

if ($status !== '') {
    $filename = 'velora-' . $status . '-orders-' . date('Y-m-d') . '.csv';
}

header('Content-Type: text/csv; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="' .
    $filename .
    '"'
);

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

if ($output === false) {
    http_response_code(500);
    exit('Unable to create CSV file.');
}

// UTF-8 BOM for Excel
fwrite($output, "\xEF\xBB\xBF");

// ================================
// CSV HEADERS
// ================================

fputcsv($output, [
    'Order ID',
    'Customer Name',
    'Email',
    'Phone',
    'Address',
    'Total Amount',
    'Status',
    'Created At'
]);

// ================================
// EXPORT DATA
// ================================

foreach ($orders as $order) {

    fputcsv($output, [
        csvSafe($order['id']),
        csvSafe($order['customer_name']),
        csvSafe($order['customer_email']),
        csvSafe($order['customer_phone']),
        csvSafe($order['customer_address']),
        csvSafe($order['total_amount']),
        csvSafe($order['status']),
        csvSafe($order['created_at'])
    ]);

}

fclose($output);
exit;
