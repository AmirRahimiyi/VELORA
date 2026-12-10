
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
// DATE VALIDATION
// =====================================

function validDate(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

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
// FETCH ORDERS
// =====================================

$query = $pdo->prepare("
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

    WHERE created_at BETWEEN :start_date AND :end_date

    ORDER BY created_at DESC
");

$query->execute([
    ':start_date' => $startDateTime,
    ':end_date' => $endDateTime
]);

$orders = $query->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// CSV SECURITY
// =====================================

function csvSafe($value): string
{
    $value = (string) $value;

    // Prevent CSV formula injection.
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        return "'" . $value;
    }

    return $value;
}

// =====================================
// CSV DOWNLOAD
// =====================================

$filename = 'velora-sales-report-' .
    $startDate . '-to-' . $endDate . '.csv';

header('Content-Type: text/csv; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="' .
    $filename .
    '"'
);

header('Pragma: no-cache');
header('Expires: 0');

// UTF-8 BOM for Excel compatibility.
$output = fopen('php://output', 'w');

if ($output === false) {
    exit;
}

fwrite($output, "\xEF\xBB\xBF");

// CSV header.
fputcsv($output, [
    'Order ID',
    'Customer Name',
    'Customer Email',
    'Customer Phone',
    'Customer Address',
    'Total Amount',
    'Status',
    'Order Date'
]);

// CSV rows.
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
