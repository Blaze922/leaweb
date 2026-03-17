<?php
/**
 * print_order.php - Print friendly order receipt
 */
require_once 'config.php';

// Check admin auth
if (!isAdminLoggedIn()) {
    header('Location: dashboard.php?login=required');
    exit;
}

$orderId = intval($_GET['id'] ?? 0);
if ($orderId <= 0) {
    die("Invalid order ID");
}

$conn = getDBConnection();
if (!$conn) die("Database connection failed");

// Fetch order
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) die("Order not found");

// Parse JSON data
$productNames = @json_decode($order['product_names'], true) ?: [];
$products = @json_decode($order['products'], true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo htmlspecialchars($order['order_number']); ?> - LEA Products</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #fff; color: #000; padding: 20px; line-height: 1.6; }
        .receipt { max-width: 800px; margin: 0 auto; border: 3px solid #2e4391; border-radius: 12px; padding: 30px; }
        .header { text-align: center; border-bottom: 3px solid #FFD700; padding-bottom: 20px; margin-bottom: 20px; }
        .header img { height: 60px; margin-bottom: 10px; }
        .header h1 { color: #2e4391; font-size: 24px; }
        .order-info { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .order-info div { padding: 10px; background: #f9fafb; border-radius: 8px; }
        .order-info strong { color: #2e4391; }
        .products { margin: 20px 0; }
        .products table { width: 100%; border-collapse: collapse; }
        .products th { background: #2e4391; color: white; padding: 12px; text-align: left; }
        .products td { padding: 12px; border-bottom: 1px solid #e5e7eb; }
        .totals { margin-top: 20px; text-align: right; }
        .totals div { margin: 5px 0; }
        .totals .total { font-size: 20px; font-weight: bold; color: #2e4391; border-top: 3px solid #2e4391; padding-top: 10px; }
        .status { display: inline-block; padding: 6px 12px; border-radius: 6px; font-weight: bold; }
        .status.unconfirmed { background: #fef3c7; color: #92400e; border: 2px solid #f59e0b; }
        .status.confirmed { background: #d1fae5; color: #065f46; border: 2px solid #059669; }
        .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 2px dashed #ccc; font-size: 12px; color: #666; }
        .no-print { text-align: center; margin-bottom: 20px; }
        .no-print button { background: #2e4391; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .no-print button:hover { background: #1a255f; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .receipt { border: none; border-radius: 0; padding: 0; }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()">🖨️ Print Order</button>
    <button onclick="window.close()">✕ Close</button>
</div>

<div class="receipt">
    <div class="header">
        <img src="uploads/logo.jpeg" alt="LEA Products" onerror="this.style.display='none'">
        <h1>LEA Products</h1>
        <p>Premium Car Care - Algeria</p>
        <p style="margin-top: 5px; color: #666;">📧 leaperformance16@gmail.com | 📱 +213 558 449 107</p>
    </div>

    <div style="text-align: center; margin-bottom: 20px;">
        <h2 style="color: #2e4391;">Order Receipt</h2>
        <p style="font-size: 18px;"><strong>Order #<?php echo htmlspecialchars($order['order_number']); ?></strong></p>
        <p style="color: #666;"><?php echo date('F d, Y - h:i A', strtotime($order['created_at'])); ?></p>
        <span class="status <?php echo $order['status']; ?>">
            <?php echo ucfirst($order['status']); ?>
        </span>
    </div>

    <div class="order-info">
        <div>
            <strong>Customer</strong><br>
            <?php echo htmlspecialchars($order['customer_name']); ?><br>
            📱 <?php echo htmlspecialchars($order['customer_phone']); ?>
        </div>
        <div>
            <strong>Delivery Address</strong><br>
            <?php echo htmlspecialchars($order['customer_address']); ?><br>
            <?php if (!empty($order['wilaya'])): ?><?php echo htmlspecialchars($order['wilaya']); ?>, Algeria<?php endif; ?>
        </div>
        <div>
            <strong>Delivery Type</strong><br>
            <?php echo ucfirst(htmlspecialchars($order['delivery_type'])); ?>
        </div>
        <div>
            <strong>Payment</strong><br>
            Cash on Delivery
        </div>
    </div>

    <div class="products">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $item): 
                    $price = floatval($item['price'] ?? 0);
                    $qty = intval($item['quantity'] ?? 1);
                    $subtotal = $price * $qty;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['name'] ?? 'Product'); ?></td>
                    <td><?php echo $qty; ?></td>
                    <td><?php echo number_format($price, 2); ?> DZD</td>
                    <td><?php echo number_format($subtotal, 2); ?> DZD</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="totals">
        <div>Subtotal: <strong><?php echo number_format(floatval($order['subtotal']), 2); ?> DZD</strong></div>
        <?php if (floatval($order['discount_amount']) > 0): ?>
        <div style="color: #dc2626;">Discount (<?php echo htmlspecialchars($order['promo_code'] ?? ''); ?>): -<?php echo number_format(floatval($order['discount_amount']), 2); ?> DZD</div>
        <?php endif; ?>
        <div>Delivery (<?php echo htmlspecialchars($order['delivery_type']); ?>): <?php echo number_format(floatval($order['delivery_cost']), 2); ?> DZD</div>
        <div class="total">Total: <?php echo number_format(floatval($order['total_amount']), 2); ?> DZD</div>
    </div>

    <div class="footer">
        <p>Thank you for your order!</p>
        <p>We will contact you within 24 hours to confirm delivery.</p>
        <p style="margin-top: 10px;">Printed: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
</div>

<script>
// Auto-print if opened from dashboard
if (document.referrer.includes('dashboard.php')) {
    setTimeout(() => window.print(), 500);
}
</script>

</body>
</html>