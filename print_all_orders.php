<?php
/**
 * print_all_orders.php - Print orders with date range filter
 */
require_once 'config.php';

if (!isAdminLoggedIn()) {
    header('Location: dashboard.php?login=required');
    exit;
}

$conn = getDBConnection();
$status = $_GET['status'] ?? 'confirmed';
$fromDate = $_GET['from'] ?? '';
$toDate = $_GET['to'] ?? '';

$query = "SELECT * FROM orders WHERE status = ?";
$params = [$status];
$types = "s";

if ($fromDate) {
    $query .= " AND DATE(created_at) >= ?";
    $params[] = $fromDate;
    $types .= "s";
}

if ($toDate) {
    $query .= " AND DATE(created_at) <= ?";
    $params[] = $toDate;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate total revenue
$totalRevenue = array_sum(array_column($orders, 'total_amount'));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Print Orders - LEA Products</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #2e4391; padding-bottom: 20px; }
        .header img { height: 60px; margin-bottom: 10px; }
        .order { border: 2px solid #2e4391; border-radius: 12px; padding: 20px; margin-bottom: 20px; page-break-inside: avoid; }
        .order-header { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .info-box { background: #f9fafb; padding: 12px; border-radius: 8px; }
        .total-box { text-align: right; font-size: 20px; font-weight: bold; color: #2e4391; border-top: 3px solid #2e4391; padding-top: 15px; margin-top: 15px; }
        .revenue-summary { background: #2e4391; color: white; padding: 20px; border-radius: 12px; margin-bottom: 30px; text-align: center; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .order { border: 1px solid #000; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 12px 24px; background: #2e4391; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px;">🖨️ Print</button>
        <button onclick="window.close()" style="padding: 12px 24px; background: #dc2626; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; margin-left: 10px;">✕ Close</button>
    </div>

    <div class="revenue-summary">
        <h2>Total Revenue: <?php echo number_format($totalRevenue, 2); ?> DZD</h2>
        <p><?php echo count($orders); ?> orders</p>
        <?php if ($fromDate || $toDate): ?>
        <p>Date Range: <?php echo $fromDate ?: 'Start'; ?> to <?php echo $toDate ?: 'End'; ?></p>
        <?php endif; ?>
    </div>

    <?php foreach ($orders as $order): ?>
    <div class="order">
        <div class="header">
            <img src="uploads/logo.jpeg" alt="LEA Products" onerror="this.style.display='none'">
            <h1>Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
            <p><?php echo date('F d, Y - h:i A', strtotime($order['created_at'])); ?></p>
        </div>
        
        <div class="info-grid">
            <div class="info-box">
                <strong>Customer</strong><br>
                <?php echo htmlspecialchars($order['customer_name']); ?><br>
                <?php echo htmlspecialchars($order['customer_phone']); ?>
            </div>
            <div class="info-box">
                <strong>Delivery Address</strong><br>
                <?php echo htmlspecialchars($order['customer_address']); ?><br>
                <?php echo htmlspecialchars($order['wilaya']); ?>, Algeria
            </div>
        </div>
        
        <div class="info-box" style="margin-bottom: 15px;">
            <strong>Products:</strong><br>
            <?php $pn = @json_decode($order['product_names'],true); echo is_array($pn) ? htmlspecialchars(implode(', ',$pn)) : 'N/A'; ?>
        </div>
        
        <div class="total-box">
            Total: <?php echo number_format(floatval($order['total_amount']), 2); ?> DZD
        </div>
    </div>
    <?php endforeach; ?>
</body>
</html>