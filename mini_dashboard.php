<?php
/**
 * LEA Products - Vendor Mini Dashboard
 * Fixed: HTTP 500 error, session handling, function conflicts
 */

// NO OUTPUT BEFORE THIS POINT!
error_reporting(0);
ini_set('display_errors', 0);

// Start session FIRST before ANY output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require config (contains all functions)
require_once 'config.php';

// Get database connection
$conn = getDBConnection();

// Handle Vendor Login
if (isset($_POST['vendor_login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password) && $conn) {
        try {
            $stmt = $conn->prepare("SELECT id, email, password, first_name, last_name FROM vendors WHERE email = ? AND is_active = 1");
            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $vendor = $result->fetch_assoc();
                $stmt->close();
                
                if ($vendor && password_verify($password, $vendor['password'])) {
                    // Set ALL session variables
                    $_SESSION['vendor_logged_in'] = true;
                    $_SESSION['vendor_id'] = $vendor['id'];
                    $_SESSION['vendor_email'] = $vendor['email'];
                    $_SESSION['vendor_name'] = $vendor['first_name'] . ' ' . $vendor['last_name'];
                    
                    // Log activity (check if function exists)
                    if (function_exists('logActivity')) {
                        logActivity('Vendor Login', $vendor['email']);
                    }
                    
                    // Update last login
                    $conn->query("UPDATE vendors SET last_login = NOW() WHERE id = " . intval($vendor['id']));
                    
                    // Force session write before redirect
                    session_write_close();
                    
                    // Redirect with exit
                    header('Location: mini_dashboard.php?tab=home');
                    exit;
                } else {
                    $loginError = 'Invalid email or password';
                }
            } else {
                $loginError = 'Database error';
            }
        } catch (Exception $e) {
            error_log('Vendor Login Error: ' . $e->getMessage());
            $loginError = 'Login error occurred';
        }
    } else {
        $loginError = 'Please fill in all fields';
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    if (function_exists('logActivity') && isset($_SESSION['vendor_email'])) {
        logActivity('Vendor Logout', $_SESSION['vendor_email']);
    }
    session_destroy();
    header('Location: mini_dashboard.php');
    exit;
}

// Check vendor authentication
if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    $showLogin = true;
} else {
    $showLogin = false;
    
    // Verify database connection
    if (!$conn) {
        die('Database connection failed');
    }
    
    // Get current tab
    $currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'home';
    
    // Handle Order Confirmation
    if (isset($_POST['confirm_order'])) {
        $orderId = intval($_POST['order_id'] ?? 0);
        if ($orderId > 0) {
            $conn->query("UPDATE orders SET status = 'confirmed', confirmed_at = NOW(), confirmed_by = '{$_SESSION['vendor_email']}' WHERE id = $orderId");
            $conn->query("UPDATE vendors SET orders_confirmed = orders_confirmed + 1 WHERE id = " . intval($_SESSION['vendor_id']));
            
            if (function_exists('logActivity')) {
                logActivity('Vendor Confirmed Order: #' . $orderId, $_SESSION['vendor_email']);
            }
        }
        header('Location: mini_dashboard.php?tab=pending_orders');
        exit;
    }
    
    // Fetch Data Safely
    $stats = [
        'pending_orders' => 0,
        'confirmed_orders' => 0,
        'service_orders' => 0
    ];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'unconfirmed'");
    if ($result) $stats['pending_orders'] = $result->fetch_assoc()['count'] ?? 0;
    
    $result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'confirmed'");
    if ($result) $stats['confirmed_orders'] = $result->fetch_assoc()['count'] ?? 0;
    
    $result = $conn->query("SELECT COUNT(*) as count FROM service_orders");
    if ($result) $stats['service_orders'] = $result->fetch_assoc()['count'] ?? 0;
    
    // Fetch orders
    $orders = [];
    $result = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    
    // Fetch service orders
    $serviceOrders = [];
    $result = $conn->query("SELECT * FROM service_orders ORDER BY created_at DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $serviceOrders[] = $row;
        }
    }
    
    // Get vendor info safely
    $vendorInfo = [
        'orders_confirmed' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $stmt = $conn->prepare("SELECT orders_confirmed, created_at FROM vendors WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['vendor_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $vendorData = $result->fetch_assoc();
        $stmt->close();
        
        if ($vendorData) {
            $vendorInfo = $vendorData;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEA Products - Vendor Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        leaBlue: '#2e4391',
                        leaYellow: '#FFD700',
                        leaDark: '#1a1a1a'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .sidebar { width: 260px; min-height: 100vh; background: linear-gradient(180deg, #2e4391 0%, #1a255f 100%); position: fixed; left: 0; top: 0; overflow-y: auto; }
        .sidebar-link { display: flex; align-items: center; gap: 12px; padding: 14px 20px; color: rgba(255,255,255,0.8); transition: all 0.3s; border-left: 3px solid transparent; }
        .sidebar-link:hover { background: rgba(255,215,0,0.1); color: #FFD700; border-left-color: #FFD700; }
        .sidebar-link.active { background: rgba(255,215,0,0.15); color: #FFD700; border-left-color: #FFD700; }
        .main-content { margin-left: 260px; padding: 30px; background: #f9fafb; min-height: 100vh; }
        .stats-card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 1px solid #e5e7eb; transition: all 0.3s; }
        .stats-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }
        .btn-primary { background: #2e4391; color: white; font-weight: 600; padding: 12px 28px; border-radius: 10px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-primary:hover { background: #1a255f; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(46,67,145,0.3); }
        .btn-success { background: #059669; color: white; font-weight: 600; padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-success:hover { background: #047857; }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s; z-index: 9999; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body class="bg-gray-50">

<?php if ($showLogin): ?>
<!-- Vendor Login Page -->
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-leaBlue to-leaDark">
    <div class="bg-white p-10 rounded-2xl shadow-2xl w-full max-w-md border-4 border-leaYellow">
        <div class="text-center mb-8">
            <img src="uploads/logo.jpeg" alt="LEA Logo" class="h-20 mx-auto mb-4 rounded-lg" onerror="this.src='https://via.placeholder.com/80x80?text=LEA'">
            <h1 class="text-3xl font-bold text-leaBlue">Vendor Dashboard</h1>
            <p class="text-gray-500 mt-2">Enter your credentials to continue</p>
        </div>
        <?php if (isset($loginError)): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6 border-2 border-red-500"><?php echo htmlspecialchars($loginError); ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-semibold mb-2">Email</label>
                <input type="email" name="email" required class="w-full border-2 border-gray-300 rounded-lg p-3" placeholder="vendor@example.com">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-2">Password</label>
                <input type="password" name="password" required class="w-full border-2 border-gray-300 rounded-lg p-3" placeholder="Enter password">
            </div>
            <button type="submit" name="vendor_login" class="w-full btn-primary btn-lg">Login</button>
        </form>
        <div class="mt-6 text-center">
            <a href="index.php" class="text-leaBlue hover:text-leaYellow transition">← Back to Website</a>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Vendor Dashboard -->
<div class="flex">
    <!-- Left Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="p-6 border-b border-white/10">
            <img src="uploads/logo.jpeg" alt="LEA Logo" class="h-12 bg-white rounded-lg p-2" onerror="this.src='https://via.placeholder.com/60x60?text=LEA'">
            <h2 class="text-white text-xl font-bold mt-3">Vendor Panel</h2>
            <p class="text-white/60 text-sm">Welcome, <?php echo htmlspecialchars($_SESSION['vendor_name'] ?? 'Vendor'); ?></p>
            <p class="text-white/40 text-xs mt-1"><?php echo htmlspecialchars($_SESSION['vendor_email'] ?? ''); ?></p>
        </div>
        <nav class="py-4">
            <a href="?tab=home" class="sidebar-link <?php echo $currentTab === 'home' ? 'active' : ''; ?>"><i class="fas fa-home w-5"></i> Home</a>
            <a href="?tab=pending_orders" class="sidebar-link <?php echo $currentTab === 'pending_orders' ? 'active' : ''; ?>"><i class="fas fa-clock w-5"></i> Pending Orders</a>
            <a href="?tab=confirmed_orders" class="sidebar-link <?php echo $currentTab === 'confirmed_orders' ? 'active' : ''; ?>"><i class="fas fa-check-circle w-5"></i> Confirmed Orders</a>
            <a href="?tab=service_orders" class="sidebar-link <?php echo $currentTab === 'service_orders' ? 'active' : ''; ?>"><i class="fas fa-wrench w-5"></i> Service Orders</a>
        </nav>
        <div class="p-6 border-t border-white/10">
            <a href="mini_dashboard.php?logout=1" class="sidebar-link text-red-400 hover:text-red-300"><i class="fas fa-sign-out-alt w-5"></i> Logout</a>
            <a href="index.php" target="_blank" class="sidebar-link mt-2"><i class="fas fa-external-link-alt w-5"></i> View Website</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- HOME TAB -->
        <?php if ($currentTab === 'home'): ?>
        <div class="space-y-8">
            <div>
                <h1 class="text-4xl font-bold text-leaBlue mb-2">Welcome, <?php echo htmlspecialchars($_SESSION['vendor_name'] ?? 'Vendor'); ?>! 👋</h1>
                <p class="text-gray-600">Here's your order overview.</p>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-orange-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-2xl text-orange-600"></i>
                        </div>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Pending Orders</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['pending_orders']); ?></p>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-check-circle text-2xl text-green-600"></i>
                        </div>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Confirmed Orders</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['confirmed_orders']); ?></p>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-wrench text-2xl text-blue-600"></i>
                        </div>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Service Orders</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['service_orders']); ?></p>
                </div>
            </div>

            <!-- Your Stats -->
            <div class="stats-card">
                <h3 class="text-xl font-bold text-leaBlue mb-4">Your Performance</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-gray-500 text-sm">Orders Confirmed</p>
                        <p class="text-2xl font-bold text-leaBlue"><?php echo intval($vendorInfo['orders_confirmed']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Member Since</p>
                        <p class="text-2xl font-bold text-leaBlue"><?php echo date('M Y', strtotime($vendorInfo['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- PENDING ORDERS TAB -->
        <?php if ($currentTab === 'pending_orders'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Pending Orders</h1>
                <p class="text-gray-600">Orders awaiting confirmation</p>
            </div>

            <div class="space-y-4">
                <?php
                $pendingOrdersList = array_filter($orders, fn($o) => $o['status'] === 'unconfirmed');
                if (empty($pendingOrdersList)):
                ?>
                <div class="bg-white p-12 rounded-xl text-center">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">No pending orders</p>
                </div>
                <?php else: ?>
                <?php foreach ($pendingOrdersList as $order): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-leaBlue">Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                            <p class="text-gray-500 text-sm"><?php echo date('M d, Y - h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <span class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full text-sm font-semibold"><i class="fas fa-clock"></i> Unconfirmed</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <p class="text-sm text-gray-500">Customer</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="text-sm"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Delivery</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                            <p class="text-sm"><?php echo htmlspecialchars($order['wilaya']); ?></p>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg mb-4">
                        <p class="text-sm font-semibold mb-2">Products:</p>
                        <p class="text-sm"><?php $pn = @json_decode($order['product_names'],true); echo is_array($pn) ? htmlspecialchars(implode(', ',$pn)) : 'N/A'; ?></p>
                    </div>
                    <div class="flex justify-between items-center">
                        <p class="text-2xl font-bold text-leaBlue"><?php echo number_format(floatval($order['total_amount']), 2); ?> DZD</p>
                        <div class="flex gap-2">
                            <form method="POST" class="inline">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="confirm_order" class="btn-success"><i class="fas fa-check"></i> Confirm</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- CONFIRMED ORDERS TAB -->
        <?php if ($currentTab === 'confirmed_orders'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Confirmed Orders</h1>
                <p class="text-gray-600">Orders that have been confirmed</p>
            </div>

            <div class="space-y-4">
                <?php
                $confirmedOrdersList = array_filter($orders, fn($o) => $o['status'] === 'confirmed');
                if (empty($confirmedOrdersList)):
                ?>
                <div class="bg-white p-12 rounded-xl text-center">
                    <i class="fas fa-check-circle text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">No confirmed orders</p>
                </div>
                <?php else: ?>
                <?php foreach ($confirmedOrdersList as $order): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-leaBlue">Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                            <p class="text-gray-500 text-sm"><?php echo date('M d, Y - h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <span class="bg-green-100 text-green-800 px-4 py-2 rounded-full text-sm font-semibold"><i class="fas fa-check"></i> Confirmed</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <p class="text-sm text-gray-500">Customer</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="text-sm"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Delivery</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['customer_address']); ?></p>
                            <p class="text-sm"><?php echo htmlspecialchars($order['wilaya']); ?></p>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg mb-4">
                        <p class="text-sm font-semibold mb-2">Products:</p>
                        <p class="text-sm"><?php $pn = @json_decode($order['product_names'],true); echo is_array($pn) ? htmlspecialchars(implode(', ',$pn)) : 'N/A'; ?></p>
                    </div>
                    <div class="flex justify-between items-center">
                        <p class="text-2xl font-bold text-leaBlue"><?php echo number_format(floatval($order['total_amount']), 2); ?> DZD</p>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- SERVICE ORDERS TAB -->
        <?php if ($currentTab === 'service_orders'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Service Orders</h1>
                <p class="text-gray-600">Service booking orders</p>
            </div>

            <div class="space-y-4">
                <?php if (empty($serviceOrders)): ?>
                <div class="bg-white p-12 rounded-xl text-center">
                    <i class="fas fa-wrench text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">No service orders</p>
                </div>
                <?php else: ?>
                <?php foreach ($serviceOrders as $order): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-leaBlue">Service Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                            <p class="text-gray-500 text-sm"><?php echo date('M d, Y - h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <span class="<?php echo $order['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?> px-4 py-2 rounded-full text-sm font-semibold">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <p class="text-sm text-gray-500">Customer</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="text-sm"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Vehicle</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['car_model']); ?> (<?php echo htmlspecialchars($order['car_type']); ?>)</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center">
                        <p class="text-2xl font-bold text-leaBlue"><?php echo number_format(floatval($order['total_amount']), 2); ?> DZD</p>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div>
<?php endif; ?>
</body>
</html>