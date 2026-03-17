<?php
/**
 * LEA Products - Modern Storefront
 * Fixed: Phone Header + Order Now Cart Issue
 */

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

$orderMessage = '';
$orderSuccess = false;
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$cartCount = count($_SESSION['cart'] ?? []);
$conn = getDBConnection();

if ($conn) trackVisit($conn);

$deliveryPrices = getDeliveryPrices();
$deliveryHome = $deliveryPrices['home'] ?? 700;
$deliveryDesk = $deliveryPrices['desk'] ?? 400;

// ========================================
// HANDLE PRODUCT ORDER SUBMISSION
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_order']) && $conn) {
    try {
        $name = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['customer_phone'] ?? '');
        $address = trim($_POST['customer_address'] ?? '');
        $wilaya = trim($_POST['wilaya'] ?? '');
        $deliveryType = $_POST['delivery_type'] ?? 'home';
        $promoCode = isset($_POST['promo_code']) ? strtoupper(trim($_POST['promo_code'])) : '';
        $isDirectOrder = isset($_POST['is_direct_order']) && $_POST['is_direct_order'] == '1';
        $directProductId = isset($_POST['direct_product_id']) ? intval($_POST['direct_product_id']) : 0;
        $directQuantity = isset($_POST['direct_quantity']) ? intval($_POST['direct_quantity']) : 1;
        
        $cart = $_SESSION['cart'] ?? [];
        if ($isDirectOrder && $directProductId > 0) {
            $cart = [['product_id' => $directProductId, 'quantity' => $directQuantity]];
        }
        
        if (empty($cart)) throw new Exception(t('your_cart_empty'));
        if (empty($name)) throw new Exception(t('name') . ' ' . t('required'));
        if (empty($phone)) throw new Exception(t('phone') . ' ' . t('required'));
        if (empty($wilaya)) throw new Exception(t('wilaya') . ' ' . t('required'));
        if (empty($address)) throw new Exception(t('address') . ' ' . t('required'));
        
        $productIds = array_map(fn($i) => intval($i['product_id']), $cart);
        $productIdsStr = implode(',', $productIds);
        $productsResult = $conn->query("SELECT id, name_en, name_fr, name_ar, price, discount_price, discount_quantity FROM products WHERE id IN ($productIdsStr)");
        
        $productNames = [];
        $productsData = [];
        $subtotal = 0;
        
        while ($product = $productsResult->fetch_assoc()) {
            $cartItem = array_filter($cart, fn($item) => $item['product_id'] == $product['id']);
            $quantity = reset($cartItem)['quantity'] ?? 1;
            $productName = $product['name_' . $currentLang] ?? $product['name_en'];
            
            $unitPrice = floatval($product['price']);
            $discPrice = floatval($product['discount_price']);
            $discQty = intval($product['discount_quantity']);
            if ($discPrice > 0 && $discQty > 0 && $quantity >= $discQty) {
                $unitPrice = $discPrice;
            }
            
            $productNames[] = "$productName (x$quantity)";
            $productsData[] = ['id' => $product['id'], 'name' => $productName, 'price' => $unitPrice, 'quantity' => $quantity];
            $subtotal += $unitPrice * $quantity;
        }
        
        $discountAmount = 0;
        $finalTotal = 0;
        
        if (!empty($promoCode)) {
            $promoResult = validatePromoCode($promoCode, $subtotal);
            if ($promoResult['valid']) {
                $discountAmount = $promoResult['discount_amount'];
                $finalTotal = $promoResult['final_total'];
                usePromoCode($promoCode);
            } else {
                $promoCode = '';
                $finalTotal = $subtotal;
            }
        } else {
            $finalTotal = $subtotal;
        }
        
        $deliveryCost = ($deliveryType === 'home') ? $deliveryHome : $deliveryDesk;
        $total = $finalTotal + $deliveryCost;
        $orderNumber = generateOrderNumber();
        $productNamesJson = json_encode($productNames);
        $productsJson = json_encode($productsData);
        $fullAddress = "$address, $wilaya, Algeria";
        
        $stmt = $conn->prepare("INSERT INTO orders (order_number, customer_name, customer_phone, customer_address, delivery_type, product_names, products, total_amount, status, wilaya, delivery_cost, subtotal, promo_code, discount_amount, final_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'unconfirmed', ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("sssssssdsdddsd", $orderNumber, $name, $phone, $fullAddress, $deliveryType, $productNamesJson, $productsJson, $total, $wilaya, $deliveryCost, $subtotal, $promoCode, $discountAmount, $finalTotal);
            if ($stmt->execute()) {
                if (!$isDirectOrder) $_SESSION['cart'] = [];
                $orderMessage = t('order_success');
                $orderSuccess = true;
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log('Order Error: ' . $e->getMessage());
        $orderMessage = t('error_occurred') . ': ' . $e->getMessage();
        $orderSuccess = false;
    }
}

// ========================================
// HANDLE SERVICE BOOKING
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_service_booking']) && $conn) {
    try {
        $name = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['customer_phone'] ?? '');
        $address = trim($_POST['customer_address'] ?? '');
        $wilaya = trim($_POST['wilaya'] ?? '');
        $carModel = trim($_POST['car_model'] ?? '');
        $carType = trim($_POST['car_type'] ?? '');
        $serviceIds = isset($_POST['service_ids']) ? json_decode($_POST['service_ids'], true) : [];
        
        if (empty($name)) throw new Exception(t('name') . ' ' . t('required'));
        if (empty($phone)) throw new Exception(t('phone') . ' ' . t('required'));
        if (empty($wilaya)) throw new Exception(t('wilaya') . ' ' . t('required'));
        if (empty($carModel)) throw new Exception('Car model is required');
        if (empty($carType)) throw new Exception('Car type is required');
        if (empty($serviceIds)) throw new Exception('Please select at least one service');
        
        $serviceIdsStr = implode(',', array_map('intval', $serviceIds));
        $servicesResult = $conn->query("SELECT id, name_en, name_fr, name_ar, price FROM services WHERE id IN ($serviceIdsStr) AND is_active = 1");
        
        $serviceNames = [];
        $servicesData = [];
        $total = 0;
        
        while ($service = $servicesResult->fetch_assoc()) {
            $serviceName = $service['name_' . $currentLang] ?? $service['name_en'];
            $serviceNames[] = $serviceName;
            $servicesData[] = [
                'id' => $service['id'],
                'name' => $serviceName,
                'price' => floatval($service['price'])
            ];
            $total += floatval($service['price']);
        }
        
        if (empty($servicesData)) {
            throw new Exception('No valid services selected');
        }
        
        $orderNumber = 'SVC-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $serviceNamesJson = json_encode($serviceNames);
        $servicesJson = json_encode($servicesData);
        
        $stmt = $conn->prepare("INSERT INTO service_orders (order_number, customer_name, customer_phone, customer_address, wilaya, car_model, car_type, service_ids, services, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unconfirmed')");
        
        if ($stmt) {
            $stmt->bind_param("sssssssss", $orderNumber, $name, $phone, $address, $wilaya, $carModel, $carType, $serviceNamesJson, $servicesJson, $total);
            if ($stmt->execute()) {
                $orderMessage = 'Service booking submitted successfully! We will contact you within 24 hours to confirm your appointment.';
                $orderSuccess = true;
                logActivity('Service Order Placed: ' . $orderNumber);
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log('Service Booking Error: ' . $e->getMessage());
        $orderMessage = 'Error: ' . $e->getMessage();
        $orderSuccess = false;
    }
}

// ========================================
// AJAX ADD TO CART
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    header('Content-Type: application/json');
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if ($productId > 0) {
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product_id'] == $productId) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }
        if (!$found) $_SESSION['cart'][] = ['product_id' => $productId, 'quantity' => $quantity];
    }
    echo json_encode(['success' => true, 'cart_count' => count($_SESSION['cart']), 'message' => t('product_added')]);
    exit;
}

// ========================================
// AJAX SEARCH
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'search_products' && $conn) {
    header('Content-Type: application/json');
    $query = trim($_GET['q'] ?? '');
    if (strlen($query) >= 2) {
        $stmt = $conn->prepare("SELECT id, name_en, name_fr, name_ar, price, main_image_url FROM products WHERE is_active = 1 AND (name_en LIKE ? OR name_fr LIKE ? OR name_ar LIKE ?) LIMIT 10");
        $searchTerm = "%$query%";
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
        $suggestions = [];
        while ($row = $result->fetch_assoc()) {
            $name = $row['name_' . $currentLang] ?? $row['name_en'];
            $suggestions[] = ['id' => $row['id'], 'name' => $name, 'price' => number_format(floatval($row['price']), 2), 'image' => $row['main_image_url']];
        }
        echo json_encode(['success' => true, 'suggestions' => $suggestions]);
        exit;
    }
    echo json_encode(['success' => false, 'suggestions' => []]);
    exit;
}

// ========================================
// FETCH DATA
// ========================================
$categories = [];
if ($conn) {
    $catResult = $conn->query("SELECT * FROM categories ORDER BY name_en");
    if ($catResult) while ($row = $catResult->fetch_assoc()) $categories[] = $row;
}

$products = [];
if ($conn) {
    $prodResult = $conn->query("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC LIMIT 200");
    if ($prodResult) while ($row = $prodResult->fetch_assoc()) {
        $row['price'] = floatval($row['price'] ?? 0);
        $row['stock_quantity'] = intval($row['stock_quantity'] ?? 0);
        $row['rating'] = floatval($row['rating'] ?? 0);
        $row['discount_price'] = floatval($row['discount_price'] ?? 0);
        $row['discount_quantity'] = intval($row['discount_quantity'] ?? 0);
        $row['category_id'] = intval($row['category_id'] ?? 0);
        $products[] = $row;
    }
}

$services = [];
if ($conn) {
    $serviceResult = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY created_at DESC");
    if ($serviceResult) while ($row = $serviceResult->fetch_assoc()) {
        $row['price'] = floatval($row['price'] ?? 0);
        $row['rating'] = floatval($row['rating'] ?? 0);
        $services[] = $row;
    }
}

$wilayas = getWilayas();
$carTypes = ['SUV', 'Sedan', 'Pickup Truck', 'Hatchback', 'Coupe', 'Convertible', 'Van', 'Truck', 'Other'];
$productsJson = json_encode($products, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
if ($productsJson === false) $productsJson = '[]';
$servicesJson = json_encode($services, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
if ($servicesJson === false) $servicesJson = '[]';
$landingPageChecks = array_map(fn($p) => @file_exists(__DIR__ . "/products/{$p['id']}.php"), $products);
$landingPageJson = json_encode($landingPageChecks, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
$categoriesJson = json_encode($categories, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);

$typingWords = [t('typing_repair'), t('typing_maintenance'), t('typing_performance')];
$typingWordsJson = json_encode($typingWords);

// Count reviews
$reviewCount = 0;
$reviewFiles = [];
for($i=0;$i<=10;$i++) {
    $reviewPath = "uploads/review/review{$i}.png";
    if(file_exists($reviewPath)) {
        $reviewCount++;
        $reviewFiles[] = $reviewPath;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>" dir="<?php echo getDir(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEA Products - <?php echo t('home_hero_sub'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        leaBlue: '#2e4391',
                        leaBlueLight: '#3d52a8',
                        leaYellow: '#FFD700',
                        leaYellowLight: '#ffe44d',
                        leaDark: '#1a1a1a'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        arabic: ['Cairo', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        html[dir="rtl"] body { font-family: 'Cairo', sans-serif; }
        html { scroll-behavior: smooth; }
        
        .header-glass {
            background: rgba(46, 67, 145, 0.97);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
        }
        .header-wrapper {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 20px;
            width: 100%;
        }
        .header-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
            margin-inline-end: auto;
        }
        .header-nav {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: nowrap;
        }
        .header-cart {
            display: flex;
            align-items: center;
            flex-shrink: 0;
            margin-inline-start: auto;
        }
        .nav-link {
            position: relative;
            font-weight: 500;
            transition: color 0.3s;
            padding: 8px 0;
            cursor: pointer;
            white-space: nowrap;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            inset-inline-start: 0;
            width: 0;
            height: 2px;
            background: #FFD700;
            transition: width 0.3s;
        }
        .nav-link:hover::after { width: 100%; }
        .nav-link:hover { color: #FFD700; }
        .lang-selector {
            background: white !important;
            color: #1a1a1a !important;
            border: 2px solid #FFD700 !important;
            font-weight: 600 !important;
            border-radius: 20px !important;
            padding: 6px 14px !important;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
        }
        .lang-selector:hover {
            background: #FFD700 !important;
            border-color: #FFD700 !important;
        }
        .lang-selector option {
            background: white !important;
            color: #1a1a1a !important;
        }
        .cart-badge {
            position: absolute;
            top: -8px;
            inset-inline-end: -8px;
            background: #FFD700;
            color: #2e4391;
            font-size: 11px;
            font-weight: 700;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #2e4391;
        }
        
        .hero-section {
            position: relative;
            background: linear-gradient(135deg, #2e4391 0%, #1a255f 100%);
            overflow: hidden;
            min-height: 90vh;
            display: none;
            align-items: center;
        }
        .hero-section.visible {
            display: flex;
        }
        .hero-pattern {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-image: url("image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M50 15 L52 8 L55 8 L57 15 C61 16 64 18 67 21 L74 18 L76 20 L73 27 C75 31 76 35 76 39 L83 42 L83 46 L76 49 C76 53 75 57 73 61 L76 68 L74 70 L67 67 C64 70 61 72 57 73 L55 80 L52 80 L50 73 C46 72 43 70 40 67 L33 70 L31 68 L34 61 C32 57 31 53 31 49 L24 46 L24 42 L31 39 C31 35 32 31 34 27 L31 20 L33 18 L40 21 C43 18 46 16 50 15 Z'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 100px 100px;
            opacity: 0.5;
        }
        .typing-container {
            display: inline-block;
            min-width: 200px;
        }
        .typing-text {
            color: #FFD700;
            font-weight: 800;
            border-right: 3px solid #FFD700;
            padding-right: 8px;
            animation: blink 0.7s infinite;
        }
        html[dir="rtl"] .typing-text {
            border-right: none;
            border-left: 3px solid #FFD700;
            padding-right: 0;
            padding-left: 8px;
        }
        @keyframes blink {
            0%, 100% { border-color: #FFD700; }
            50% { border-color: transparent; }
        }
        .hero-car-image {
            display: none;
            max-width: 1000px;
            width: 100%;
            animation: float 3s ease-in-out infinite;
        }
        @media (min-width: 1024px) {
            .hero-car-image { display: block; }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
        
        .search-container { position: relative; max-width: 600px; margin: 0 auto; }
        .search-input {
            width: 100%;
            padding: 18px 28px;
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.95);
            font-size: 16px;
            outline: none;
            transition: all 0.3s;
            color: #1a1a1a !important;
        }
        .search-input::placeholder {
            color: #666 !important;
        }
        .search-input:focus {
            background: white;
            border-color: #FFD700;
            box-shadow: 0 0 30px rgba(255, 215, 0, 0.4);
            transform: scale(1.02);
        }
        .search-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            inset-inline-end: 8px;
            background: #FFD700;
            border: none;
            border-radius: 50px;
            padding: 12px 28px;
            font-weight: 600;
            color: #2e4391;
            cursor: pointer;
            transition: all 0.3s;
        }
        .search-btn:hover {
            background: #2e4391;
            color: #FFD700;
            transform: translateY(-50%) scale(1.05);
        }
        .search-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid #2e4391;
            border-radius: 16px;
            margin-top: 12px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .search-suggestion-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px 20px;
            cursor: pointer;
            transition: background 0.2s;
            border-bottom: 1px solid #f0f0f0;
        }
        .search-suggestion-item:hover { background: #f9fafb; }
        .search-suggestion-item:last-child { border-bottom: none; }
        .search-suggestion-image { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
        .search-suggestion-info { flex: 1; }
        .search-suggestion-name { font-weight: 600; color: #1a1a1a; font-size: 15px; }
        .search-suggestion-price { color: #2e4391; font-weight: 700; font-size: 14px; }
        
        .btn-primary {
            background: #2e4391;
            color: white;
            font-weight: 600;
            padding: 14px 32px;
            border-radius: 50px;
            border: 2px solid #2e4391;
            transition: all 0.3s;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 15px;
        }
        .btn-primary:hover {
            background: #1a255f;
            border-color: #FFD700;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(46, 67, 145, 0.3);
        }
        .btn-secondary {
            background: #FFD700;
            color: #2e4391;
            font-weight: 600;
            padding: 14px 32px;
            border-radius: 50px;
            border: 2px solid #FFD700;
            transition: all 0.3s;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 15px;
        }
        .btn-secondary:hover {
            background: #e6c200;
            border-color: #2e4391;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.3);
        }
        .btn-outline {
            background: transparent;
            color: white;
            font-weight: 600;
            padding: 14px 32px;
            border-radius: 50px;
            border: 2px solid rgba(255, 255, 255, 0.5);
            transition: all 0.3s;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 15px;
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: #FFD700;
            color: #FFD700;
            transform: translateY(-3px);
        }
        
        .product-card {
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s;
            background: white;
            position: relative;
        }
        .product-card:hover {
            border-color: #2e4391;
            box-shadow: 0 20px 40px rgba(46, 67, 145, 0.15);
            transform: translateY(-8px);
        }
        .product-image-container {
            height: 240px;
            overflow: hidden;
            background: #f9fafb;
            position: relative;
        }
        .product-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .product-card:hover .product-image-container img {
            transform: scale(1.1);
        }
        .product-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(46, 67, 145, 0.85);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 10;
        }
        .product-card:hover .product-overlay {
            opacity: 1;
        }
        .product-overlay .btn-secondary,
        .product-overlay .btn-outline {
            padding: 10px 20px;
            font-size: 13px;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }
        .product-card:hover .product-overlay .btn-secondary,
        .product-card:hover .product-overlay .btn-outline {
            transform: translateY(0);
        }
        .discount-badge {
            background: #dc2626;
            color: white;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 20px;
            position: absolute;
            top: 12px;
            inset-inline-end: 12px;
            border: 2px solid #FFD700;
            z-index: 10;
        }
        
        /* ========================================
        SERVICES CARDS
        ======================================== */
        .service-card {
            border: 2px solid #2e4391;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s;
            background: white;
            cursor: pointer;
        }
        .service-card:hover {
            border-color: #FFD700;
            box-shadow: 0 20px 40px rgba(46, 67, 145, 0.15);
            transform: translateY(-8px);
        }
        .service-card.selected {
            border-color: #059669;
            background: #f0fdf4;
        }
        .service-card.selected .service-badge {
            background: #059669;
            color: white;
        }
        .service-image-container {
            height: 200px;
            overflow: hidden;
            background: linear-gradient(135deg, #2e4391 0%, #1a255f 100%);
            position: relative;
        }
        .service-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.8;
        }
        .service-badge {
            background: #FFD700;
            color: #2e4391;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 20px;
            position: absolute;
            top: 12px;
            inset-inline-start: 12px;
            border: 2px solid #2e4391;
            z-index: 10;
        }
        .service-checkbox {
            position: absolute;
            top: 12px;
            inset-inline-end: 12px;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: white;
            border: 3px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
            transition: all 0.3s;
        }
        .service-card.selected .service-checkbox {
            background: #059669;
            border-color: #059669;
            color: white;
        }
        
        html[dir="rtl"] .mr-1 { margin-right: 0 !important; margin-left: 0.25rem !important; }
        html[dir="rtl"] .mr-2 { margin-right: 0 !important; margin-left: 0.5rem !important; }
        html[dir="rtl"] .ml-1 { margin-left: 0 !important; margin-right: 0.25rem !important; }
        html[dir="rtl"] .ml-2 { margin-left: 0 !important; margin-right: 0.5rem !important; }
        
        /* Phone numbers always LTR */
        .phone-number { direction: ltr !important; unicode-bidi: isolate !important; }
        
        .form-input {
            width: 100%;
            border: 2px solid #2e4391;
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 15px;
            background: white;
            outline: none;
            transition: all 0.3s;
        }
        html[dir="rtl"] .form-input { text-align: right; }
        .form-input:focus {
            border-color: #FFD700;
            box-shadow: 0 0 0 4px rgba(255, 215, 0, 0.15);
        }
        
        .toast {
            position: fixed;
            bottom: 40px;
            inset-inline-end: 30px;
            padding: 16px 28px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s;
            z-index: 10000;
            color: white;
            font-weight: 600;
            border: 2px solid #FFD700;
        }
        .toast.show { transform: translateY(0); opacity: 1; }
        .toast.success { background: #059669; }
        .toast.error { background: #dc2626; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideUp { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease-out; }
        .animate-slide-up { animation: slideUp 0.5s ease-out; }
        
        @media (max-width: 768px) {
            .header-wrapper {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
            }
            .header-logo {
                order: 1;
                width: 100%;
                justify-content: center;
                margin-bottom: 12px;
            }
            .header-nav { display: none; }
            .header-cart {
                order: 2;
                position: absolute;
                top: 20px;
            }
            html[dir="ltr"] .header-cart { right: 20px; }
            html[dir="rtl"] .header-cart { left: 20px; }
            .hero-section { min-height: 80vh; }
            .typing-container { min-width: 150px; }
        }
        
        @media (min-width: 769px) {
            .mobile-menu-btn { display: none !important; }
            .mobile-nav-overlay { display: none !important; }
        }
        
        .reviews-slider { overflow: hidden; }
        .reviews-track { display: flex; animation: slideReviews 30s linear infinite; }
        @keyframes slideReviews { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        html[dir="rtl"] .reviews-track { animation-direction: reverse; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">

<?php if ($orderSuccess): ?>
<div class="fixed inset-0 z-[10000] flex items-center justify-center p-4" style="background:rgba(0,0,0,0.7);">
    <div class="bg-white rounded-2xl shadow-2xl p-10 max-w-md text-center animate-fade-in border-4 border-green-500">
        <i class="fas fa-check-circle text-7xl text-green-500 mb-6"></i>
        <h2 class="text-2xl font-bold text-green-700 mb-4">Success!</h2>
        <p class="text-gray-700 mb-6"><?php echo htmlspecialchars($orderMessage); ?></p>
        <a href="index.php" class="btn-primary"><?php echo t('continue_shopping'); ?></a>
    </div>
</div>
<?php endif; ?>

<!-- Header -->
<header class="header-glass sticky top-0 z-50 transition-all">
    <div class="container mx-auto px-5 py-3">
        <div class="header-wrapper" id="header-wrapper">
            <div class="header-logo">
                <img src="uploads/logo.jpeg" alt="LEA Products" class="h-12 w-auto bg-white rounded-xl p-1.5 shadow-lg" onerror="this.src='https://via.placeholder.com/60x60?text=LEA'">
                <div class="hidden sm:block"><h1 class="font-bold text-lg tracking-wide text-white">LEA Products</h1></div>
            </div>
            
            <nav class="header-nav text-white" id="header-nav">
                <button onclick="app.loadPage('home');closeMobileNav();" class="nav-link"><?php echo t('nav_home'); ?></button>
                <button onclick="app.loadPage('shop');closeMobileNav();" class="nav-link"><?php echo t('nav_shop'); ?></button>
                <button onclick="app.loadPage('services');closeMobileNav();" class="nav-link"><i class="fas fa-tools"></i> <?php echo t('nav_services'); ?></button>
                <div class="relative group">
                    <button class="nav-link flex items-center gap-1">
                        <span><?php echo t('nav_categories'); ?></span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    <div class="absolute top-full left-1/2 transform -translate-x-1/2 mt-2 w-64 bg-white rounded-2xl shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50 border-2 border-leaBlue">
                        <div class="py-3">
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                <a href="#" onclick="app.filterByCategory(<?php echo intval($cat['id']); ?>); closeMobileNav(); return false;" class="block px-6 py-3 text-gray-800 hover:bg-leaBlue hover:text-white transition"><?php echo htmlspecialchars(getCategoryName($cat['id'])); ?></a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="block px-6 py-3 text-gray-400"><?php echo t('loading_categories'); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <button onclick="app.loadPage('contacts');closeMobileNav();" class="nav-link"><?php echo t('nav_contacts'); ?></button>
                <select onchange="window.location.href='?lang='+this.value" class="lang-selector">
                    <option value="en" <?php echo $currentLang==='en'?'selected':''; ?>>EN</option>
                    <option value="fr" <?php echo $currentLang==='fr'?'selected':''; ?>>FR</option>
                    <option value="ar" <?php echo $currentLang==='ar'?'selected':''; ?>>AR</option>
                </select>
            </nav>
            
            <button class="mobile-menu-btn text-white p-2 rounded-lg hover:bg-white/20 transition" id="hamburger-btn" onclick="toggleMobileNav()" aria-label="Menu">
                <i class="fas fa-bars text-2xl" id="hamburger-icon"></i>
            </button>
            
            <div class="header-cart">
                <button onclick="app.toggleCart()" class="relative hover:text-leaYellow transition p-2 text-white">
                    <i class="fas fa-shopping-cart text-2xl"></i>
                    <span id="cart-count" class="cart-badge"><?php echo $cartCount; ?></span>
                </button>
            </div>
        </div>
    </div>
    <div class="mobile-nav-overlay fixed inset-0 bg-black/50 z-[9996]" id="mobile-nav-overlay" onclick="closeMobileNav()" style="display:none;"></div>
</header>

<script>
function toggleMobileNav() {
    const wrapper = document.getElementById('header-wrapper');
    const overlay = document.getElementById('mobile-nav-overlay');
    const icon = document.getElementById('hamburger-icon');
    const isOpen = wrapper.classList.toggle('mobile-nav-open');
    overlay.style.display = isOpen ? 'block' : 'none';
    icon.className = isOpen ? 'fas fa-times text-2xl' : 'fas fa-bars text-2xl';
    document.body.style.overflow = isOpen ? 'hidden' : '';
}
function closeMobileNav() {
    const wrapper = document.getElementById('header-wrapper');
    const overlay = document.getElementById('mobile-nav-overlay');
    const icon = document.getElementById('hamburger-icon');
    wrapper.classList.remove('mobile-nav-open');
    overlay.style.display = 'none';
    icon.className = 'fas fa-bars text-2xl';
    document.body.style.overflow = '';
}
</script>

<!-- Hero Section -->
<section class="hero-section" id="hero-section">
    <div class="hero-pattern"></div>
    <div class="container mx-auto px-6 py-20 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div class="text-white animate-slide-up">
                <h1 class="text-5xl md:text-7xl font-extrabold mb-6 leading-tight">
                    <?php echo t('home_hero_title'); ?>
                </h1>
                <p class="text-xl md:text-2xl mb-8 text-gray-200 font-light">
                    <?php echo t('home_hero_sub'); ?>
                </p>
                <div class="mb-10">
                    <p class="text-lg text-gray-300 mb-2">Professional Car Care for</p>
                    <div class="typing-container">
                        <span class="typing-text text-3xl font-bold" id="typing-text"></span>
                    </div>
                </div>
                <div class="search-container mb-8">
                    <form method="GET" action="index.php" class="hero-search-form">
                        <input type="text" name="search" class="search-input" placeholder="<?php echo t('search_placeholder'); ?>" value="<?php echo htmlspecialchars($searchQuery); ?>" autocomplete="off">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                            <span class="hidden md:inline ms-2"><?php echo t('nav_shop'); ?></span>
                        </button>
                    </form>
                </div>
                <div class="flex flex-wrap gap-4">
                    <button onclick="app.loadPage('shop')" class="btn-secondary">
                        <?php echo t('nav_shop'); ?>
                        <i class="fas fa-arrow-<?php echo getDir()==='rtl'?'left':'right'; ?>"></i>
                    </button>
                    <a href="https://wa.me/213558449107" class="btn-outline">
                        <i class="fab fa-whatsapp"></i>
                        <?php echo t('chat_support'); ?>
                    </a>
                </div>
            </div>
            <div class="hidden lg:flex justify-center animate-fade-in">
                <img src="uploads/car.PNG" alt="Car Care" class="hero-car-image" onerror="this.style.display='none'">
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<main id="main-content" class="min-h-screen"></main>

<!-- Reviews Section -->
<div class="bg-white py-16 border-t-4 border-leaBlue border-b-4">
    <div class="container mx-auto px-6 mb-10">
        <h2 class="text-4xl font-bold text-leaBlue text-center"><?php echo t('customer_reviews'); ?></h2>
        <?php if($reviewCount > 0): ?>
        <p class="text-center text-gray-600 mt-2"><?php echo $reviewCount; ?> Customer Reviews</p>
        <?php endif; ?>
    </div>
    <?php if($reviewCount > 0): ?>
    <div class="reviews-slider">
        <div class="reviews-track">
            <?php for($loop=0;$loop<2;$loop++): foreach($reviewFiles as $reviewPath): ?>
            <div class="flex-shrink-0 w-[300px] mx-4">
                <img src="<?php echo $reviewPath; ?>" alt="Customer Review" class="w-full rounded-2xl border-4 border-leaBlue" loading="lazy">
            </div>
            <?php endforeach; endfor; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center text-gray-500 py-10">
        <i class="fas fa-star text-6xl mb-4 text-gray-300"></i>
        <p class="text-xl">No reviews yet</p>
    </div>
    <?php endif; ?>
</div>

<!-- Footer -->
<footer class="bg-leaDark text-white py-16 border-t-4 border-leaYellow">
    <div class="container mx-auto px-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
            <div>
                <div class="flex items-center gap-4 mb-6">
                    <img src="uploads/logo.jpeg" alt="LEA Products" class="h-20 bg-white rounded-xl p-3 shadow-xl" onerror="this.src='https://via.placeholder.com/80x80?text=LEA'">
                    <h3 class="text-2xl font-bold text-leaYellow">LEA Products</h3>
                </div>
                <p class="text-gray-400 mb-6"><?php echo t('footer_desc'); ?></p>
                <div class="flex gap-3 items-center">
                    <img src="https://flagcdn.com/w40/dz.png" alt="Algeria" class="h-8 rounded">
                    <span class="text-sm text-gray-400"><?php echo t('made_in_algeria'); ?></span>
                </div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-leaYellow mb-6"><?php echo t('nav_contacts'); ?></h3>
                <ul class="space-y-4 text-gray-400">
                    <li><i class="fas fa-envelope text-leaYellow me-2"></i><a href="mailto:leaperformance16@gmail.com" class="hover:text-leaYellow transition">leaperformance16@gmail.com</a></li>
                    <li class="phone-number"><i class="fas fa-phone text-leaYellow me-2"></i><a href="tel:+213558449107" class="hover:text-leaYellow transition phone-number">+213 558 449 107</a></li>
                    <li><i class="fas fa-clock text-leaYellow me-2"></i><?php echo t('hours_sat_thu'); ?></li>
                </ul>
            </div>
            <div>
                <h3 class="text-xl font-bold text-leaYellow mb-6"><?php echo t('follow_us'); ?></h3>
                <div class="flex gap-4">
                    <a href="https://www.facebook.com/lounas.espace" target="_blank" class="w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center hover:bg-blue-700 transition transform hover:scale-110"><i class="fab fa-facebook-f text-xl"></i></a>
                    <a href="https://www.instagram.com/lea_leader_electronics_auto/" target="_blank" class="w-12 h-12 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center hover:opacity-90 transition transform hover:scale-110"><i class="fab fa-instagram text-xl"></i></a>
                    <a href="https://www.tiktok.com/@leader_electronics_auto" target="_blank" class="w-12 h-12 bg-black rounded-full flex items-center justify-center hover:bg-gray-800 transition transform hover:scale-110"><i class="fab fa-tiktok text-xl"></i></a>
                </div>
            </div>
        </div>
        <div class="border-t border-gray-700 mt-12 pt-8 text-center text-gray-500">
            <p>&copy; <?php echo date('Y'); ?> LEA Products. <?php echo t('all_rights_reserved'); ?></p>
        </div>
    </div>
</footer>

<!-- WhatsApp Float -->
<div class="fixed bottom-6 z-50" style="inset-inline-end:30px">
    <a href="https://wa.me/213558449107" target="_blank" class="bg-green-500 hover:bg-green-600 text-white p-5 rounded-full shadow-2xl flex items-center gap-3 transition hover:scale-110 border-4 border-leaYellow">
        <i class="fab fa-whatsapp text-4xl"></i>
        <span class="font-bold hidden md:inline"><?php echo t('chat_support'); ?></span>
    </a>
</div>

<!-- Cart Modal -->
<div id="cart-modal" class="fixed inset-0 z-[9997] hidden">
    <div class="absolute inset-0 bg-black/50" onclick="app.toggleCart()"></div>
    <div class="absolute top-0 h-full w-full md:w-96 bg-white shadow-2xl flex flex-col" style="inset-inline-end:0">
        <div class="p-6 bg-leaBlue text-white flex justify-between items-center border-b-4 border-leaYellow">
            <h2 class="text-xl font-bold"><?php echo t('cart'); ?></h2>
            <button onclick="app.toggleCart()" class="hover:bg-white/20 rounded-full p-2 transition"><i class="fas fa-times text-xl"></i></button>
        </div>
        <div id="cart-items" class="flex-1 overflow-y-auto p-6 space-y-4"></div>
        <div class="p-6 border-t-4 border-leaBlue bg-gray-50">
            <div class="flex justify-between text-2xl font-bold mb-6">
                <span><?php echo t('total'); ?></span>
                <span id="cart-total">0 DZD</span>
            </div>
            <button onclick="app.openCheckout()" class="w-full btn-primary"><?php echo t('checkout'); ?></button>
        </div>
    </div>
</div>

<!-- Checkout Modal -->
<div id="checkout-modal" class="fixed inset-0 z-[9997] hidden flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/60" onclick="app.closeCheckout()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg relative z-10 max-h-[90vh] overflow-y-auto border-4 border-leaBlue">
        <div class="bg-gradient-to-r from-leaBlue to-blue-800 p-6 text-white flex justify-between items-center sticky top-0 border-b-4 border-leaYellow rounded-t-3xl">
            <h3 class="font-bold text-xl"><?php echo t('confirm_order'); ?></h3>
            <button onclick="app.closeCheckout()" class="hover:bg-white/20 rounded-full p-2 transition"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="index.php" class="p-8 space-y-6">
            <input type="hidden" name="submit_order" value="1">
            <input type="hidden" name="is_direct_order" id="is-direct-order" value="0">
            <input type="hidden" name="direct_product_id" id="direct-product-id" value="">
            <input type="hidden" name="direct_quantity" id="direct-quantity" value="">
            <div class="grid grid-cols-2 gap-4">
                <div><label class="text-sm font-semibold mb-2 block"><?php echo t('name'); ?> *</label><input type="text" name="customer_name" id="customer_name" required class="form-input"></div>
                <div><label class="text-sm font-semibold mb-2 block"><?php echo t('phone'); ?> *</label><input type="tel" name="customer_phone" id="customer_phone" required class="form-input phone-number"></div>
            </div>
            <div><label class="text-sm font-semibold mb-2 block"><?php echo t('wilaya'); ?> *</label><select name="wilaya" id="wilaya-select" required class="form-input">
                <option value=""><?php echo t('select_wilaya'); ?></option>
                <?php foreach($wilayas as $w): ?><option value="<?php echo htmlspecialchars($w); ?>"><?php echo htmlspecialchars($w); ?></option><?php endforeach; ?>
            </select></div>
            <div><label class="text-sm font-semibold mb-2 block"><?php echo t('address'); ?> *</label><textarea name="customer_address" id="customer_address" required rows="3" class="form-input"></textarea></div>
            <div><label class="text-sm font-semibold mb-3 block"><?php echo t('delivery'); ?></label>
                <div class="flex gap-4">
                    <label class="flex-1 flex items-center gap-3 p-4 rounded-xl border-2 border-leaBlue cursor-pointer hover:border-leaYellow transition bg-blue-50">
                        <input type="radio" name="delivery_type" value="home" checked onchange="app.updateOrderSummary()" class="w-5 h-5 accent-leaBlue">
                        <span class="font-semibold"><?php echo t('home_delivery'); ?> (<?php echo number_format($deliveryHome, 2); ?> DZD)</span>
                    </label>
                    <label class="flex-1 flex items-center gap-3 p-4 rounded-xl border-2 border-leaBlue cursor-pointer hover:border-leaYellow transition bg-blue-50">
                        <input type="radio" name="delivery_type" value="desk" onchange="app.updateOrderSummary()" class="w-5 h-5 accent-leaBlue">
                        <span class="font-semibold"><?php echo t('desk_delivery'); ?> (<?php echo number_format($deliveryDesk, 2); ?> DZD)</span>
                    </label>
                </div>
            </div>
            <div class="bg-blue-50 p-6 rounded-xl border-2 border-leaBlue">
                <label class="text-sm font-semibold">Promo Code</label>
                <div class="flex gap-3 mt-3">
                    <input type="text" id="promo-code-input" placeholder="Enter code" class="form-input flex-1">
                    <button type="button" onclick="app.applyPromoCode()" class="btn-secondary text-sm">Apply</button>
                </div>
                <p id="promo-message" class="text-sm mt-3"></p>
                <input type="hidden" name="promo_code" id="promo-code-hidden" value="">
            </div>
            <div class="bg-gradient-to-br from-blue-50 to-yellow-50 p-6 rounded-xl border-2 border-leaBlue">
                <h4 class="font-bold text-leaBlue text-lg mb-4"><i class="fas fa-receipt me-2"></i>Order Summary</h4>
                <div class="space-y-3">
                    <div class="flex justify-between"><span class="font-semibold"><i class="fas fa-shopping-bag text-blue-500 me-2"></i>Subtotal</span><span class="font-bold" id="order-subtotal">0 DZD</span></div>
                    <div class="flex justify-between"><span class="font-semibold"><i class="fas fa-truck text-green-500 me-2"></i>Delivery</span><span class="font-bold" id="order-delivery"><?php echo number_format($deliveryHome, 2); ?> DZD</span></div>
                    <div class="flex justify-between" id="promo-row" style="display:none;"><span class="font-semibold"><i class="fas fa-tag text-leaYellow me-2"></i>Discount</span><span class="font-bold text-red-600" id="order-discount">-0 DZD</span></div>
                    <div class="flex justify-between pt-4 border-t-2 border-leaBlue mt-4"><span class="text-lg font-bold"><i class="fas fa-calculator text-leaYellow me-2"></i>Total</span><span class="text-2xl font-extrabold text-leaBlue" id="order-total">0 DZD</span></div>
                </div>
            </div>
            <button type="submit" class="w-full btn-primary text-lg"><?php echo t('confirm_order'); ?></button>
            <button type="button" onclick="app.closeCheckout()" class="w-full btn-outline"><?php echo t('cancel'); ?></button>
        </form>
    </div>
</div>

<!-- Service Booking Modal -->
<div id="service-booking-modal" class="fixed inset-0 z-[9998] hidden flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/60" onclick="app.closeServiceBooking()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl relative z-10 max-h-[90vh] overflow-y-auto border-4 border-leaBlue">
        <div class="bg-gradient-to-r from-leaBlue to-blue-800 p-6 text-white flex justify-between items-center sticky top-0 border-b-4 border-leaYellow rounded-t-3xl">
            <h3 class="font-bold text-xl"><i class="fas fa-calendar-check me-2"></i>Book Service</h3>
            <button onclick="app.closeServiceBooking()" class="hover:bg-white/20 rounded-full p-2 transition"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="index.php" class="p-8 space-y-6">
            <input type="hidden" name="submit_service_booking" value="1">
            <input type="hidden" name="service_ids" id="booking-service-ids" value="">
            
            <div class="bg-green-50 p-4 rounded-xl border-2 border-green-500">
                <h4 class="font-bold text-green-700 mb-2"><i class="fas fa-check-circle me-2"></i>Selected Services:</h4>
                <div id="selected-services-list" class="space-y-2"></div>
                <div class="mt-3 pt-3 border-t-2 border-green-200">
                    <div class="flex justify-between font-bold text-lg">
                        <span>Total:</span>
                        <span class="text-green-700" id="service-total">0 DZD</span>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div><label class="text-sm font-semibold mb-2 block"><?php echo t('name'); ?> *</label><input type="text" name="customer_name" required class="form-input"></div>
                <div><label class="text-sm font-semibold mb-2 block"><?php echo t('phone'); ?> *</label><input type="tel" name="customer_phone" required class="form-input phone-number"></div>
            </div>
            <div><label class="text-sm font-semibold mb-2 block"><?php echo t('wilaya'); ?> *</label><select name="wilaya" required class="form-input">
                <option value=""><?php echo t('select_wilaya'); ?></option>
                <?php foreach($wilayas as $w): ?><option value="<?php echo htmlspecialchars($w); ?>"><?php echo htmlspecialchars($w); ?></option><?php endforeach; ?>
            </select></div>
            <div><label class="text-sm font-semibold mb-2 block"><?php echo t('address'); ?> *</label><textarea name="customer_address" required rows="3" class="form-input"></textarea></div>
            
            <div class="grid grid-cols-2 gap-4">
                <div><label class="text-sm font-semibold mb-2 block">Car Model *</label><input type="text" name="car_model" required class="form-input" placeholder="e.g., Toyota Corolla 2020"></div>
                <div><label class="text-sm font-semibold mb-2 block">Car Type *</label><select name="car_type" required class="form-input">
                    <option value="">Select Type</option>
                    <?php foreach($carTypes as $type): ?><option value="<?php echo $type; ?>"><?php echo $type; ?></option><?php endforeach; ?>
                </select></div>
            </div>
            
            <div class="flex gap-4 pt-4">
                <button type="submit" class="flex-1 btn-primary text-lg"><i class="fas fa-calendar-check"></i> Confirm Booking</button>
                <button type="button" onclick="app.closeServiceBooking()" class="flex-1 btn-outline"><i class="fas fa-times"></i> Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Product Modal -->
<div id="product-modal" class="fixed inset-0 z-[9997] hidden flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/70" onclick="app.closeProductModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-5xl relative z-10 max-h-[90vh] overflow-y-auto border-4 border-leaBlue">
        <button onclick="app.closeProductModal()" class="absolute top-6 z-10 bg-white rounded-full p-3 shadow-lg hover:bg-gray-100 transition border-2 border-leaBlue" style="inset-inline-end:24px">
            <i class="fas fa-times text-xl"></i>
        </button>
        <div id="product-modal-content" class="p-0"></div>
    </div>
</div>

<div id="toast" class="toast"></div>

<script>
// Typing Animation
const typingWords = <?php echo $typingWordsJson; ?>;
let wordIndex = 0;
let charIndex = 0;
let isDeleting = false;
const typingElement = document.getElementById('typing-text');

function type() {
    const currentWord = typingWords[wordIndex];
    if (isDeleting) {
        typingElement.textContent = currentWord.substring(0, charIndex - 1);
        charIndex--;
    } else {
        typingElement.textContent = currentWord.substring(0, charIndex + 1);
        charIndex++;
    }
    let typeSpeed = isDeleting ? 50 : 100;
    if (!isDeleting && charIndex === currentWord.length) {
        typeSpeed = 2000;
        isDeleting = true;
    } else if (isDeleting && charIndex === 0) {
        isDeleting = false;
        wordIndex = (wordIndex + 1) % typingWords.length;
        typeSpeed = 500;
    }
    setTimeout(type, typeSpeed);
}

document.addEventListener('DOMContentLoaded', function() {
    setTimeout(type, 1000);
});

// App
const app = {
    cart: <?php echo json_encode($_SESSION['cart'] ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>,
    products: <?php echo $productsJson; ?>,
    services: <?php echo $servicesJson; ?>,
    categories: <?php echo $categoriesJson; ?>,
    landingPages: <?php echo $landingPageJson; ?>,
    lang: '<?php echo $currentLang; ?>',
    deliveryHome: <?php echo $deliveryHome; ?>,
    deliveryDesk: <?php echo $deliveryDesk; ?>,
    currentCategory: null,
    tempCheckoutCart: null,
    currentPromoCode: null,
    currentDiscount: 0,
    selectedServices: [],
    currentPage: 'home',
    
    init: function() {
        console.log('✅ App initialized');
        this.loadPage('home');
        this.updateCartCount();
        this.initSearchAutocomplete();
    },
    
    initSearchAutocomplete: function() {
        const searchInput = document.querySelector('.search-input');
        if (!searchInput) return;
        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();
            if (query.length < 2) {
                document.getElementById('search-suggestions')?.remove();
                return;
            }
            debounceTimer = setTimeout(() => {
                fetch('?action=search_products&q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => app.showSearchSuggestions(data.suggestions))
                    .catch(err => console.error('Search error:', err));
            }, 300);
        });
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-container')) {
                document.getElementById('search-suggestions')?.remove();
            }
        });
    },
    
    showSearchSuggestions: function(suggestions) {
        const searchInput = document.querySelector('.search-input');
        if (!searchInput) return;
        let suggestionsDiv = document.getElementById('search-suggestions');
        if (!suggestionsDiv) {
            suggestionsDiv = document.createElement('div');
            suggestionsDiv.id = 'search-suggestions';
            suggestionsDiv.className = 'search-suggestions';
            searchInput.parentElement.appendChild(suggestionsDiv);
        }
        if (suggestions.length === 0) {
            suggestionsDiv.innerHTML = '<div class="search-suggestion-item"><span class="search-suggestion-name">No products found</span></div>';
            return;
        }
        suggestionsDiv.innerHTML = suggestions.map(s => `
            <div class="search-suggestion-item" onclick="app.selectSearchProduct(${s.id})">
                <img src="${s.image || 'https://via.placeholder.com/60'}" class="search-suggestion-image" onerror="this.src='https://via.placeholder.com/60'">
                <div class="search-suggestion-info">
                    <div class="search-suggestion-name">${s.name}</div>
                    <div class="search-suggestion-price">${s.price} DZD</div>
                </div>
            </div>
        `).join('');
    },
    
    selectSearchProduct: function(productId) {
        this.openProductModal(productId);
        document.getElementById('search-suggestions')?.remove();
        document.querySelector('.search-input').value = '';
    },
    
    loadPage: function(page) {
        const main = document.getElementById('main-content');
        const hero = document.getElementById('hero-section');
        if (!main) return;
        
        this.currentPage = page;
        
        if (page === 'home') {
            hero.classList.add('visible');
        } else {
            hero.classList.remove('visible');
        }
        
        main.innerHTML = '';
        if (page === 'home') this.renderHome(main);
        else if (page === 'shop') this.renderShop(main);
        else if (page === 'services') this.renderServices(main);
        else if (page === 'contacts') this.renderContacts(main);
        window.scrollTo({top:0, behavior:'smooth'});
    },
    
    filterByCategory: function(categoryId) {
        this.currentCategory = categoryId;
        this.loadPage('shop');
    },
    
    toggleCart: function() {
        const modal = document.getElementById('cart-modal');
        if (!modal) return;
        modal.classList.toggle('hidden');
        if (!modal.classList.contains('hidden')) this.renderCart();
    },
    
    renderCart: function() {
        const container = document.getElementById('cart-items');
        const totalEl = document.getElementById('cart-total');
        if (!container || !totalEl) return;
        if (!this.cart || this.cart.length === 0) {
            container.innerHTML = '<p class="text-center text-gray-500 mt-10"><?php echo t('your_cart_empty'); ?></p>';
            totalEl.textContent = '0 DZD';
            return;
        }
        let total = 0;
        container.innerHTML = this.cart.map((item,i) => {
            const p = this.products.find(x => x && x.id == item.product_id) || {name_en:'Product', price:0, main_image_url:'', discount_price:0, discount_quantity:0};
            const basePrice = parseFloat(p.price) || 0;
            const discPrice = parseFloat(p.discount_price) || 0;
            const discQty = parseInt(p.discount_quantity) || 0;
            const qty = item.quantity || 1;
            let unitPrice = basePrice;
            if (discPrice > 0 && discQty > 0 && qty >= discQty) unitPrice = discPrice;
            total += unitPrice * qty;
            const name = p['name_'+this.lang] || p.name_en || 'Product';
            return `<div class="flex gap-4 bg-gray-50 p-4 rounded-xl border-2 border-leaBlue">
                <img src="${p.main_image_url||'https://via.placeholder.com/80'}" class="w-20 h-20 object-cover rounded-xl" onerror="this.src='https://via.placeholder.com/80'">
                <div class="flex-1">
                    <h4 class="font-bold text-sm">${name}</h4>
                    <p class="text-leaBlue font-bold">${unitPrice.toFixed(2)} DZD</p>
                    <div class="flex items-center gap-2 mt-2">
                        <button onclick="app.updateQty(${i},${qty-1})" class="px-3 py-1 bg-gray-200 rounded-lg">-</button>
                        <span>${qty}</span>
                        <button onclick="app.updateQty(${i},${qty+1})" class="px-3 py-1 bg-gray-200 rounded-lg">+</button>
                        <button onclick="app.removeFromCart(${i})" class="text-red-500 ms-auto"><i class="fas fa-times"></i></button>
                    </div>
                </div>
            </div>`;
        }).join('');
        totalEl.textContent = total.toFixed(2) + ' DZD';
    },
    
    updateQty: function(i, qty) {
        if (!this.cart[i]) return;
        if (qty < 1) this.removeFromCart(i);
        else { this.cart[i].quantity = qty; this.renderCart(); }
    },
    
    removeFromCart: function(i) {
        if (!this.cart[i]) return;
        this.cart.splice(i,1);
        this.updateCartCount();
        this.renderCart();
    },
    
    updateCartCount: function() {
        const el = document.getElementById('cart-count');
        const count = this.cart ? this.cart.length : 0;
        if (el) el.textContent = count;
    },
    
    // AJAX ADD TO CART - NO REFRESH
    addToCart: function(productId, qty=1) {
        if (!productId) return;
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'index.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.onload = () => {
            if (xhr.status === 200) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data && data.success) {
                        const existing = this.cart.find(item => item.product_id == productId);
                        if (existing) {
                            existing.quantity += qty;
                        } else {
                            if (!this.cart) this.cart = [];
                            this.cart.push({product_id: productId, quantity: qty});
                        }
                        this.updateCartCount();
                        this.showToast(data.message || '<?php echo t('product_added'); ?>', 'success');
                    }
                } catch(e) {
                    this.showToast('<?php echo t('error_occurred'); ?>', 'error');
                }
            }
        };
        xhr.onerror = () => this.showToast('<?php echo t('error_occurred'); ?>', 'error');
        xhr.send('action=add_to_cart&product_id='+productId+'&quantity='+qty);
    },
    
    // FIXED: Check both cart AND tempCheckoutCart
    openCheckout: function() {
        // Check if using temp cart (from Buy Now) or regular cart
        const hasTempCart = this.tempCheckoutCart && this.tempCheckoutCart.length > 0;
        const hasCart = this.cart && this.cart.length > 0;
        
        if (!hasTempCart && !hasCart) {
            this.showToast('<?php echo t('your_cart_empty'); ?>', 'error');
            return;
        }
        
        this.updateOrderSummary();
        const modal = document.getElementById('checkout-modal');
        if (modal) modal.classList.remove('hidden');
    },
    
    closeCheckout: function() {
        const modal = document.getElementById('checkout-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.getElementById('promo-code-input').value = '';
            document.getElementById('promo-code-hidden').value = '';
            document.getElementById('promo-row').style.display = 'none';
            document.getElementById('promo-message').textContent = '';
            this.currentPromoCode = null;
            this.currentDiscount = 0;
        }
    },
    
    updateOrderSummary: function() {
        let subtotal = 0;
        
        // Check if using temp cart (from Buy Now)
        if (this.tempCheckoutCart && this.tempCheckoutCart.length > 0) {
            this.tempCheckoutCart.forEach(item => {
                subtotal += (item.price || 0) * (item.quantity || 1);
            });
        } else if (this.cart && Array.isArray(this.cart)) {
            this.cart.forEach(item => {
                const p = this.products.find(x => x && x.id == item.product_id);
                if (p) {
                    let price = parseFloat(p.price) || 0;
                    const disc = parseFloat(p.discount_price) || 0;
                    const discQty = parseInt(p.discount_quantity) || 0;
                    if (disc > 0 && discQty > 0 && (item.quantity || 1) >= discQty) price = disc;
                    subtotal += price * (item.quantity || 1);
                }
            });
        }
        
        const deliveryRadio = document.querySelector('input[name="delivery_type"]:checked');
        const delivery = deliveryRadio?.value === 'home' ? this.deliveryHome : this.deliveryDesk;
        const total = subtotal + delivery;
        
        const subEl = document.getElementById('order-subtotal');
        const delEl = document.getElementById('order-delivery');
        const totEl = document.getElementById('order-total');
        
        if (subEl) subEl.textContent = subtotal.toFixed(2) + ' DZD';
        if (delEl) delEl.textContent = delivery.toFixed(2) + ' DZD';
        if (totEl) totEl.textContent = total.toFixed(2) + ' DZD';
    },
    
    applyPromoCode: function() {
        const code = document.getElementById('promo-code-input')?.value.trim().toUpperCase();
        const messageEl = document.getElementById('promo-message');
        if (!code) { messageEl.textContent = 'Please enter a code'; messageEl.className = 'text-sm mt-2 text-red-600'; return; }
        const subtotalText = document.getElementById('order-subtotal')?.textContent || '0';
        const subtotal = parseFloat(subtotalText.replace(/[^0-9.]/g, '')) || 0;
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'validate_promo.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = () => {
            if (xhr.status === 200) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.valid) {
                        this.currentDiscount = data.discount_amount;
                        document.getElementById('promo-code-hidden').value = data.code;
                        document.getElementById('promo-row').style.display = 'flex';
                        document.getElementById('order-discount').textContent = '-' + data.discount_amount.toFixed(2) + ' DZD';
                        const delivery = parseFloat(document.getElementById('order-delivery').textContent) || this.deliveryHome;
                        const total = data.final_total + delivery;
                        document.getElementById('order-total').textContent = total.toFixed(2) + ' DZD';
                        messageEl.textContent = '✅ Code applied! Save ' + data.discount_amount.toFixed(2) + ' DZD';
                        messageEl.className = 'text-sm mt-2 text-green-600 font-semibold';
                    } else {
                        messageEl.textContent = '❌ ' + data.error;
                        messageEl.className = 'text-sm mt-2 text-red-600';
                    }
                } catch(e) { messageEl.textContent = 'Error'; messageEl.className = 'text-sm mt-2 text-red-600'; }
            }
        };
        xhr.send('code=' + encodeURIComponent(code) + '&subtotal=' + subtotal);
    },
    
    closeProductModal: function() {
        document.getElementById('product-modal').classList.add('hidden');
        document.body.style.overflow = '';
    },
    
    openProductModal: function(productId) {
        const p = this.products.find(x => x && x.id == productId);
        if (!p) return;
        const modal = document.getElementById('product-modal');
        const content = document.getElementById('product-modal-content');
        if (!modal || !content) return;
        const name = p['name_'+this.lang] || p.name_en;
        const price = parseFloat(p.price).toFixed(2);
        const discPrice = parseFloat(p.discount_price) || 0;
        const discQty = parseInt(p.discount_quantity) || 0;
        const stock = p.stock_quantity || 0;
        let priceDisplay = `<p class="text-4xl font-bold text-gray-800 border-2 border-leaBlue inline-block px-6 py-3 rounded-2xl">${price} DZD</p>`;
        if (discPrice > 0 && discQty > 0) {
            priceDisplay = `<div><p class="text-lg text-gray-400 line-through">${price} DZD</p><p class="text-4xl font-bold text-red-600 border-2 border-leaBlue inline-block px-6 py-3 rounded-2xl">${discPrice.toFixed(2)} DZD</p><p class="text-sm text-green-600 mt-2 font-semibold"><i class="fas fa-info-circle"></i> Buy ${discQty}+ for discount</p></div>`;
        }
        const stockHtml = stock >= 10 ? '<p class="text-green-600 font-semibold"><i class="fas fa-check-circle me-1"></i>In Stock</p>' : (stock > 0 ? `<p class="text-red-600 font-semibold"><i class="fas fa-exclamation-triangle me-1"></i>Only ${stock} left</p>` : '<p class="text-red-600 font-semibold">Out of Stock</p>');
        content.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-2">
                <div class="p-8 bg-gray-50">
                    <img src="${p.main_image_url||'https://via.placeholder.com/500'}" class="w-full rounded-2xl border-4 border-leaBlue" onerror="this.src='https://via.placeholder.com/500'">
                </div>
                <div class="p-8">
                    <h1 class="text-3xl font-bold text-leaBlue mb-4">${name}</h1>
                    <div class="mb-6">${priceDisplay}</div>
                    <div class="mb-6">${stockHtml}</div>
                    <div class="space-y-4">
                        <button onclick="app.addToCart(${p.id});app.closeProductModal();" class="w-full btn-primary text-lg"><i class="fas fa-shopping-cart"></i> <?php echo t('add_to_cart'); ?></button>
                        <button onclick="app.buyNow(${p.id});" class="w-full btn-secondary text-lg"><i class="fas fa-bolt"></i> Buy Now</button>
                    </div>
                </div>
            </div>`;
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    },
    
    buyNow: function(productId, qty=1) {
        this.tempCheckoutCart = [{
            product_id: productId,
            quantity: qty,
            name: (this.products.find(p => p && p.id == productId) || {})['name_'+this.lang] || 'Product',
            price: parseFloat((this.products.find(p => p && p.id == productId) || {}).price) || 0
        }];
        document.getElementById('is-direct-order').value = '1';
        document.getElementById('direct-product-id').value = productId;
        document.getElementById('direct-quantity').value = qty;
        this.showToast('Product added to checkout', 'success');
        this.updateOrderSummary();
        setTimeout(() => {
            this.openCheckout();
        }, 300);
    },
    
    // SERVICE BOOKING FUNCTIONS
    toggleServiceSelection: function(serviceId) {
        const service = this.services.find(s => s && s.id == serviceId);
        if (!service) return;
        
        const index = this.selectedServices.findIndex(s => s.id == serviceId);
        const card = document.querySelector(`.service-card[data-service-id="${serviceId}"]`);
        
        if (index > -1) {
            this.selectedServices.splice(index, 1);
            if (card) card.classList.remove('selected');
        } else {
            this.selectedServices.push({
                id: service.id,
                name: service['name_'+this.lang] || service.name_en,
                price: parseFloat(service.price)
            });
            if (card) card.classList.add('selected');
        }
        
        this.updateServiceBookingSummary();
    },
    
    updateServiceBookingSummary: function() {
        const listEl = document.getElementById('selected-services-list');
        const totalEl = document.getElementById('service-total');
        const idsInput = document.getElementById('booking-service-ids');
        
        if (this.selectedServices.length === 0) {
            listEl.innerHTML = '<p class="text-gray-500 text-sm">No services selected</p>';
            totalEl.textContent = '0 DZD';
            idsInput.value = '';
        } else {
            let total = 0;
            listEl.innerHTML = this.selectedServices.map(s => {
                total += s.price;
                return `<div class="flex justify-between text-sm"><span>${s.name}</span><span class="font-semibold">${s.price.toFixed(2)} DZD</span></div>`;
            }).join('');
            totalEl.textContent = total.toFixed(2) + ' DZD';
            idsInput.value = JSON.stringify(this.selectedServices.map(s => s.id));
        }
    },
    
    openServiceBooking: function() {
        if (this.selectedServices.length === 0) {
            this.showToast('Please select at least one service', 'error');
            return;
        }
        this.updateServiceBookingSummary();
        document.getElementById('service-booking-modal').classList.remove('hidden');
    },
    
    closeServiceBooking: function() {
        document.getElementById('service-booking-modal').classList.add('hidden');
    },
    
    renderHome: function(container) {
        const prods = this.products.slice(0, 8);
        container.innerHTML = `
            <div class="py-16 animate-fade-in">
                <div class="container mx-auto px-6">
                    <h2 class="text-4xl font-bold text-leaBlue mb-10 text-center"><?php echo t('home_best_sellers'); ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                        ${prods.map(p => this.createProductCard(p)).join('')}
                    </div>
                </div>
            </div>`;
    },
    
    renderShop: function(container) {
        let prods = this.products || [];
        if (this.currentCategory && this.currentCategory > 0) {
            prods = prods.filter(p => parseInt(p.category_id) === this.currentCategory);
        }
        container.innerHTML = `
            <div class="py-16 animate-fade-in">
                <div class="container mx-auto px-6">
                    <h2 class="text-4xl font-bold text-leaBlue mb-10 text-center"><?php echo t('nav_shop'); ?></h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                        ${prods.length > 0 ? prods.map(p => this.createProductCard(p)).join('') : '<p class="col-span-full text-center text-gray-500 py-10">No products found</p>'}
                    </div>
                </div>
            </div>`;
    },
    
    renderServices: function(container) {
        let svcs = this.services || [];
        container.innerHTML = `
            <div class="py-16 animate-fade-in">
                <div class="container mx-auto px-6">
                    <h2 class="text-4xl font-bold text-leaBlue mb-4 text-center"><i class="fas fa-tools"></i> Our Services</h2>
                    <p class="text-gray-600 text-center mb-10 text-lg">Select services to book an appointment</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                        ${svcs.length > 0 ? svcs.map(s => this.createServiceCard(s)).join('') : '<div class="col-span-full text-center text-gray-500 py-10"><i class="fas fa-tools text-6xl mb-4 text-gray-300"></i><p class="text-xl">Services coming soon!</p></div>'}
                    </div>
                    ${svcs.length > 0 ? `<div class="text-center mt-10"><button onclick="app.openServiceBooking()" class="btn-primary btn-lg"><i class="fas fa-calendar-check"></i> Book Selected Services</button></div>` : ''}
                </div>
            </div>`;
    },
    
    renderContacts: function(container) {
        container.innerHTML = `
            <div class="py-16 animate-fade-in">
                <div class="container mx-auto px-6">
                    <h2 class="text-4xl font-bold text-leaBlue mb-10 text-center"><?php echo t('nav_contacts'); ?></h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                        <div class="bg-white p-8 rounded-2xl shadow-lg text-center border-2 border-leaBlue">
                            <div class="w-20 h-20 bg-leaBlue text-white rounded-full flex items-center justify-center mx-auto mb-6"><i class="fas fa-envelope text-3xl"></i></div>
                            <h3 class="text-xl font-bold text-leaBlue mb-3"><?php echo t('email'); ?></h3>
                            <p><a href="mailto:leaperformance16@gmail.com" class="text-leaBlue hover:text-leaYellow transition font-semibold">leaperformance16@gmail.com</a></p>
                        </div>
                        <div class="bg-white p-8 rounded-2xl shadow-lg text-center border-2 border-leaBlue">
                            <div class="w-20 h-20 bg-leaBlue text-white rounded-full flex items-center justify-center mx-auto mb-6"><i class="fab fa-whatsapp text-3xl"></i></div>
                            <h3 class="text-xl font-bold text-leaBlue mb-3"><?php echo t('whatsapp'); ?></h3>
                            <p class="phone-number"><a href="https://wa.me/213558449107" class="text-leaBlue hover:text-leaYellow transition font-semibold phone-number">+213 558 449 107</a></p>
                        </div>
                        <div class="bg-white p-8 rounded-2xl shadow-lg text-center border-2 border-leaBlue">
                            <div class="w-20 h-20 bg-leaBlue text-white rounded-full flex items-center justify-center mx-auto mb-6"><i class="fas fa-clock text-3xl"></i></div>
                            <h3 class="text-xl font-bold text-leaBlue mb-3"><?php echo t('working_hours'); ?></h3>
                            <p class="font-semibold"><?php echo t('hours_sat_thu'); ?></p>
                        </div>
                    </div>
                </div>
            </div>`;
    },
    
    createProductCard: function(p) {
        if (!p) return '';
        const name = p['name_'+this.lang] || p.name_en || 'Product';
        const price = parseFloat(p.price) || 0;
        const discPrice = parseFloat(p.discount_price) || 0;
        const discQty = parseInt(p.discount_quantity) || 0;
        const stock = p.stock_quantity || 0;
        const rating = parseFloat(p.rating) || 0;
        let discountHtml = '';
        if (discPrice > 0 && discQty > 0 && discPrice < price) {
            const discPct = Math.round(((price - discPrice) / price) * 100 / 5) * 5;
            discountHtml = `<span class="discount-badge">-${discPct}%</span>`;
        }
        const idx = this.products.findIndex(x => x && x.id == p.id);
        const landingExists = this.landingPages && this.landingPages[idx];
        const productLink = landingExists ? `product/${p.id}` : '#';
        let priceDisplay = `<p class="text-leaBlue font-bold text-xl mb-3">${price.toFixed(2)} DZD</p>`;
        if (discPrice > 0 && discQty > 0 && discPrice < price) {
            priceDisplay = `<div class="mb-3"><p class="text-gray-400 text-sm line-through">${price.toFixed(2)} DZD</p><p class="text-leaBlue font-bold text-xl">${discPrice.toFixed(2)} DZD</p><p class="text-xs text-green-600 font-semibold">Buy ${discQty}+</p></div>`;
        }
        const stockHtml = stock >= 10 ? '<p class="text-green-600 font-semibold text-sm"><i class="fas fa-check-circle me-1"></i>In Stock</p>' : (stock > 0 ? `<p class="text-red-600 font-semibold text-sm"><i class="fas fa-exclamation-triangle me-1"></i>${stock} left</p>` : '<p class="text-red-600 font-semibold text-sm">Out of Stock</p>');
        return `
            <div class="product-card">
                ${discountHtml}
                <div class="product-image-container">
                    <img src="${p.main_image_url||'https://via.placeholder.com/400x300'}" alt="${name}" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image'">
                    <div class="product-overlay">
                        <a href="${productLink}" target="_blank" class="btn-secondary">
                            <i class="fas fa-eye"></i> View More
                        </a>
                        <button onclick="app.buyNow(${p.id})" class="btn-outline" style="border-color: white; color: white;">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                    </div>
                </div>
                <div class="p-5">
                    <h3 class="font-bold text-lg text-gray-800 mb-2 truncate">${name}</h3>
                    <div class="flex items-center gap-1 mb-3">
                        ${this.generateStars(rating, false)}
                        <span class="text-xs text-gray-500">(${rating})</span>
                    </div>
                    ${priceDisplay}
                    ${stockHtml}
                    <div class="flex gap-2 mt-4">
                        <button onclick="app.addToCart(${p.id})" class="flex-1 btn-primary text-sm"><i class="fas fa-cart-plus"></i> <?php echo t('add_to_cart'); ?></button>
                    </div>
                </div>
            </div>`;
    },
    
    createServiceCard: function(s) {
        if (!s) return '';
        const name = s['name_'+this.lang] || s.name_en || 'Service';
        const price = parseFloat(s.price) || 0;
        const rating = parseFloat(s.rating) || 0;
        return `
            <div class="service-card" data-service-id="${s.id}" onclick="app.toggleServiceSelection(${s.id})">
                <span class="service-badge"><i class="fas fa-tools"></i> Service</span>
                <div class="service-image-container">
                    <img src="${s.main_image_url||'https://via.placeholder.com/400x300?text=Service'}" alt="${name}" onerror="this.src='https://via.placeholder.com/400x300?text=Service'">
                </div>
                <div class="p-5">
                    <h3 class="font-bold text-lg text-gray-800 mb-2">${name}</h3>
                    <div class="flex items-center gap-1 mb-3">
                        ${this.generateStars(rating, false)}
                        <span class="text-xs text-gray-500">(${rating})</span>
                    </div>
                    <p class="text-leaBlue font-bold text-xl mb-4">${price.toFixed(2)} DZD</p>
                    <p class="text-sm text-gray-600">Click to select for booking</p>
                </div>
            </div>`;
    },
    
    generateStars: function(rating=0) {
        let html = '<div class="flex gap-1">';
        for (let i=1; i<=5; i++) html += i <= rating ? '<i class="fas fa-star text-leaYellow"></i>' : '<i class="far fa-star text-gray-300"></i>';
        return html + '</div>';
    },
    
    getCategoryName: function(categoryId) {
        const cat = this.categories.find(c => c.id == categoryId);
        return cat ? (cat['name_'+this.lang] || cat.name_en) : 'Category';
    },
    
    showToast: function(msg, type='success') {
        const toast = document.getElementById('toast');
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'toast show ' + type;
        setTimeout(() => toast.classList.remove('show'), 3000);
    }
};

document.addEventListener('DOMContentLoaded', function() {
    if (typeof app !== 'undefined' && typeof app.init === 'function') app.init();
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.getElementById('cart-modal')?.classList.contains('hidden') || app.toggleCart();
            document.getElementById('checkout-modal')?.classList.contains('hidden') || app.closeCheckout();
            document.getElementById('product-modal')?.classList.contains('hidden') || app.closeProductModal();
            document.getElementById('service-booking-modal')?.classList.contains('hidden') || app.closeServiceBooking();
        }
    });
});
</script>
</body>
</html>