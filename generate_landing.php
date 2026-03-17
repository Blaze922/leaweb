<?php
/**
 * generate_landing.php - Auto-generate SEO landing pages for products
 * FEATURES: Fake ratings, Language selector, Promo Code, Auto Price Change
 */

if (!function_exists('generateLandingPage')) {
    function generateLandingPage($productId, $conn) {
        if (!$conn || !$productId) return false;
        
        // Fetch product data
        $stmt = $conn->prepare("SELECT p.*, c.name_en as category_name_en, c.name_fr as category_name_fr, c.name_ar as category_name_ar FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        if (!$product) return false;
        
        // Create landing directory
        $landingDir = __DIR__ . '/products/';
        if (!is_dir($landingDir)) @mkdir($landingDir, 0755, true);
        
        $landingPath = $landingDir . "{$productId}.php";
        
        // Parse images from JSON and convert to ABSOLUTE PATHS
        $images = json_decode($product['images'] ?? '[]', true);
        if (!is_array($images) || empty($images)) {
            $images = [$product['main_image_url']];
        }
        
        // Generate fake random rating for display (3.5 to 5.0)
        $displayRating = round(rand(35, 50) / 10, 1); // 3.5 to 5.0
        $reviewCount = rand(100, 300);
        
        // Get wilayas for order form
        $wilayasJson = json_encode(getWilayas());
        
        // Generate HTML content - USE ABSOLUTE PATHS FOR ALL ASSETS
        $html = <<<'HTMLEND'
<?php
/**
 * Landing Page - Product ID: PRODUCT_ID_PLACEHOLDER
 * Auto-generated - LEA Products
 */
// FIXED: Use absolute path to avoid open_basedir restriction
require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';

$productId = PRODUCT_ID_PLACEHOLDER;
$conn = getDBConnection();
if (!$conn) die("Database error");

// Fetch product
$stmt = $conn->prepare("SELECT p.*, c.name_en as cat_en, c.name_fr as cat_fr, c.name_ar as cat_ar FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND is_active = 1");
$stmt->bind_param("i", $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) { header("HTTP/1.0 404 Not Found"); die("Product not found"); }

// Language & Direction
$lang = isset($_GET["lang"]) && in_array($_GET["lang"], ["en","fr","ar"]) ? $_GET["lang"] : "fr";
$dir = $lang === "ar" ? "rtl" : "ltr";
$name = $product["name_{$lang}"] ?? $product["name_en"];
$catName = $product["cat_{$lang}"] ?? $product["cat_en"];
$basePrice = floatval($product["price"]);
$price = number_format($basePrice, 2);
$discPrice = floatval($product["discount_price"] ?? 0);
$discQty = intval($product["discount_quantity"] ?? 0);

// Convert image paths to absolute for this page
$images = json_decode($product["images"] ?? "[]", true);
if (!is_array($images) || empty($images)) $images = [$product["main_image_url"]];
$images = array_map(function($img) {
    if ($img && strpos($img, '/') !== 0) return '/' . ltrim($img, './');
    return $img;
}, $images);
$mainImageAbs = $product["main_image_url"];
if ($mainImageAbs && strpos($mainImageAbs, '/') !== 0) $mainImageAbs = '/' . ltrim($mainImageAbs, './');

// FAKE RATINGS FOR SOCIAL PROOF (3.5 to 5.0 stars, 100-300 reviews)
$displayRating = round(rand(35, 50) / 10, 1);
$reviewCount = rand(100, 300);

$stock = intval($product["stock_quantity"] ?? 0);
$wilayas = WILAYAS_PLACEHOLDER;
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $dir; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($name); ?> - LEA Products</title>
    <meta name="description" content="<?php echo htmlspecialchars(substr($product["description_en"] ?? "", 0, 160)); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script>tailwind.config = { theme: { extend: { colors: { leaBlue: "#2e4391", leaYellow: "#FFD700", leaDark: "#1a1a1a" }, fontFamily: { sans: ["Inter","sans-serif"], arabic: ["Cairo","sans-serif"] } } } };</script>
    <style>
        body { font-family: "Inter", sans-serif; }
        html[dir="rtl"] body { font-family: "Cairo", sans-serif; }
        .btn-primary { background:#2e4391; color:white; font-weight:700; padding:12px 24px; border-radius:8px; border:3px solid #2e4391; transition:all 0.3s; cursor:pointer; }
        .btn-primary:hover { background:#1a255f; border-color:#FFD700; transform:translateY(-2px); }
        .btn-secondary { background:#FFD700; color:#2e4391; font-weight:700; padding:12px 24px; border-radius:8px; border:3px solid #FFD700; transition:all 0.3s; cursor:pointer; }
        .btn-secondary:hover { background:#e6c200; border-color:#2e4391; }
        .stock-available { color:#059669; font-weight:700; padding:8px 12px; background:rgba(5,150,105,0.1); border-radius:6px; border:2px solid #059669; display:inline-block; }
        .stock-warning { color:#dc2626; font-weight:700; padding:8px 12px; background:rgba(220,38,38,0.1); border-radius:6px; border:2px solid #dc2626; display:inline-block; }
        .discount-badge { background:#dc2626; color:white; font-size:12px; font-weight:700; padding:4px 8px; border-radius:9999px; position:absolute; top:12px; right:12px; border:2px solid #FFD700; animation: pulse 2s infinite; }
        html[dir="rtl"] .discount-badge { right:auto; left:12px; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.7} }
        .quantity-selector { display:flex; align-items:center; gap:8px; border:3px solid #2e4391; border-radius:8px; padding:4px; background:white; width:fit-content; }
        .quantity-btn { width:32px; height:32px; background:#f3f4f6; border:2px solid #2e4391; border-radius:6px; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#2e4391; font-weight:700; }
        .quantity-btn:hover { background:#2e4391; color:#FFD700; border-color:#FFD700; }
        .quantity-input { width:48px; text-align:center; border:none; font-weight:700; font-size:18px; color:#2e4391; background:transparent; }
        .timer-badge { background:linear-gradient(135deg,#dc2626,#b91c1c); color:white; font-weight:700; padding:8px 16px; border-radius:50px; display:inline-flex; align-items:center; gap:8px; animation: pulse 2s infinite; border:2px solid #FFD700; }
        .timer-badge i { animation: spin 2s linear infinite; }
        @keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }
        .image-gallery { display:grid; grid-template-columns:repeat(auto-fit,minmax(80px,1fr)); gap:8px; }
        .image-gallery img { width:100%; height:80px; object-fit:cover; border-radius:8px; border:2px solid transparent; cursor:pointer; transition:all 0.3s; }
        .image-gallery img:hover, .image-gallery img.active { border-color:#FFD700; transform:scale(1.05); }
        .main-image { width:100%; height:400px; object-fit:contain; background:#f9fafb; border-radius:12px; border:4px solid #2e4391; }
        .order-form { background:white; border:4px solid #2e4391; border-radius:16px; padding:24px; box-shadow:0 8px 24px rgba(46,67,145,0.15); }
        .form-input { width:100%; border:3px solid #2e4391; border-radius:8px; padding:12px; font-size:16px; background:white; outline:none; transition:all 0.3s; }
        .form-input:focus { border-color:#FFD700; box-shadow:0 0 0 4px rgba(255,215,0,0.2); }
        select.form-input { appearance:none; background-image:url("image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%232e4391' viewBox='0 0 20 20'%3E%3Cpath d='M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 12px center; padding-right:40px; }
        html[dir="rtl"] select.form-input { background-position:left 12px center; padding-right:16px; padding-left:40px; }
        .success-message { background:#d1fae5; border:2px solid #059669; color:#059669; padding:16px; border-radius:8px; margin-bottom:16px; display:none; }
        .error-message { background:#fee2e2; border:2px solid #dc2626; color:#dc2626; padding:16px; border-radius:8px; margin-bottom:16px; display:none; }
        .lang-selector { background:white/90; color:#2e4391; border:2px solid #2e4391; border-radius:8px; padding:8px 12px; font-size:14px; font-weight:600; cursor:pointer; }
        .price-original { color: #9ca3af; text-decoration: line-through; font-size: 16px; }
        .price-discount { color: #dc2626; font-weight: bold; font-size: 28px; }
        .promo-applied { background: #d1fae5; border: 2px solid #059669; color: #059669; padding: 8px; border-radius: 6px; margin-top: 8px; }
        @media (max-width: 768px) { .main-image { height:300px; } .order-form { padding:16px; } }
    </style>
</head>
<body class="bg-gray-50">

<!-- Success/Error Messages -->
<?php if (isset($_GET["order_success"])): ?>
<div class="fixed top-4 left-1/2 transform -translate-x-1/2 z-50 success-message" style="display:block;">
    <i class="fas fa-check-circle mr-2"></i><strong><?php echo $lang==="ar"?"تم الطلب بنجاح!":($lang==="fr"?"Commande réussie!":"Order placed successfully!"); ?></strong>
</div>
<?php endif; ?>
<?php if (isset($_GET["order_error"])): ?>
<div class="fixed top-4 left-1/2 transform -translate-x-1/2 z-50 error-message" style="display:block;">
    <i class="fas fa-exclamation-circle mr-2"></i><strong><?php echo $lang==="ar"?"حدث خطأ":($lang==="fr"?"Une erreur est survenue":"An error occurred"); ?></strong>
</div>
<?php endif; ?>

<!-- Header -->
<header class="bg-leaBlue text-white py-4 shadow-lg sticky top-0 z-40">
    <div class="container mx-auto px-4 flex justify-between items-center">
        <a href="/index.php" class="flex items-center gap-3">
            <img src="/uploads/logo.jpeg" alt="LEA" class="h-12 bg-white rounded-lg p-2 border-2 border-leaYellow" onerror="this.src='https://via.placeholder.com/48x48?text=LEA'">
            <span class="font-bold text-xl hidden sm:block">LEA Products</span>
        </a>
        
        <!-- Language Selector -->
        <div class="flex items-center gap-4">
            <select onchange="window.location.href='?lang='+this.value" class="lang-selector">
                <option value="en" <?php echo $lang==='en'?'selected':''; ?>>🇬🇧 EN</option>
                <option value="fr" <?php echo $lang==='fr'?'selected':''; ?>>🇫🇷 FR</option>
                <option value="ar" <?php echo $lang==='ar'?'selected':''; ?>>🇩🇿 AR</option>
            </select>
            <a href="/index.php" class="btn-secondary text-sm"><?php echo $lang==="ar"?"الرئيسية":($lang==="fr"?"Accueil":"Home"); ?></a>
        </div>
    </div>
</header>

<!-- 24h Timer Banner -->
<div class="bg-gradient-to-r from-red-600 to-red-700 text-white py-3 text-center">
    <div class="container mx-auto px-4">
        <div class="timer-badge inline-flex items-center gap-2">
            <i class="fas fa-clock"></i>
            <span id="countdown"><?php echo $lang==="ar"?"24 ساعة متبقية":($lang==="fr"?"24h restantes":"24 hours left"); ?></span>
        </div>
        <p class="text-sm mt-1 opacity-90"><?php echo $lang==="ar"?"اشترِ الآن بهذا السعر قبل انتهاء العرض!":($lang==="fr"?"Achetez maintenant à ce prix avant la fin de l'offre!":"Buy now at this price before the offer ends!"); ?></p>
    </div>
</div>

<!-- Main Content -->
<main class="container mx-auto px-4 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Images Section -->
        <div class="space-y-4">
            <div class="bg-white rounded-xl p-4 border-4 border-leaBlue shadow-lg">
                <img id="main-img" src="<?php echo htmlspecialchars($mainImageAbs); ?>" alt="<?php echo htmlspecialchars($name); ?>" class="main-image" onerror="this.src='https://via.placeholder.com/500x500?text=No+Image'">
            </div>
            <?php if (count($images) > 1): ?>
            <div class="image-gallery">
                <?php foreach ($images as $idx => $img): ?>
                <img src="<?php echo htmlspecialchars($img); ?>" onclick="document.getElementById('main-img').src=this.src; document.querySelectorAll('.image-gallery img').forEach(i=>i.classList.remove('active')); this.classList.add('active')" class="<?php echo $idx===0?'active':''; ?>" alt="Image <?php echo $idx+1; ?>">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Product Details + Order Form -->
        <div class="space-y-6">
            <!-- Category & Title -->
            <div>
                <span class="text-leaYellow font-bold uppercase text-sm bg-leaBlue px-3 py-1 rounded border-2 border-leaYellow inline-block"><?php echo htmlspecialchars($catName); ?></span>
                <h1 class="text-3xl font-bold text-leaBlue mt-4"><?php echo htmlspecialchars($name); ?></h1>
            </div>

            <!-- Rating (FAKE for social proof) -->
            <div class="flex items-center gap-2">
                <div class="flex">
                    <?php for($i=1;$i<=5;$i++): ?>
                        <i class="fas fa-star <?php echo $i <= round($displayRating) ? "text-leaYellow" : "text-gray-300"; ?>"></i>
                    <?php endfor; ?>
                </div>
                <span class="text-gray-600">(<?php echo $displayRating; ?>/5) • <?php echo $reviewCount; ?> <?php echo $lang==="ar"?"مراجعة":($lang==="fr"?"avis":"reviews"); ?></span>
            </div>

            <!-- Price & Discount -->
            <div class="space-y-3">
                <?php if ($discPrice > 0 && $discQty > 0): 
                    $discPct = round((($basePrice - $discPrice) / $basePrice) * 100 / 5) * 5;
                ?>
                <div><p class="price-original"><?php echo $price; ?> DZD</p><p class="price-discount" id="display-price"><?php echo number_format($discPrice, 2); ?> DZD</p><p class="text-sm text-green-600"><i class="fas fa-info-circle"></i> Buy <?php echo $discQty; ?>+ for discount price</p></div>
                <div class="bg-red-50 border-4 border-red-200 rounded-lg p-4">
                    <p class="text-red-600 font-bold"><i class="fas fa-tag mr-2"></i><?php echo $lang==="ar"?"اشترِ أكثر ووفر!":($lang==="fr"?"Achetez plus et économisez!":"Buy more & save!"); ?></p>
                    <p class="text-sm text-gray-600"><?php echo $lang==="ar"?"خصم":($lang==="fr"?"Réduction":"Discount"); ?> <?php echo $discQty; ?>+ <?php echo $lang==="ar"?"قطع":"pièces"; ?> - <?php echo number_format($discPrice, 2); ?> DZD (-<?php echo $discPct; ?>%)</p>
                </div>
                <?php else: ?>
                <p class="text-4xl font-bold text-gray-800" id="display-price"><?php echo $price; ?> DZD</p>
                <?php endif; ?>
            </div>

            <!-- Stock Status -->
            <div>
                <?php if ($stock >= 10): ?>
                    <p class="stock-available"><i class="fas fa-check-circle mr-1"></i><?php echo $lang==="ar"?"متوفر للطلب":($lang==="fr"?"En stock - Commandez maintenant":"In Stock - Order Now"); ?></p>
                <?php elseif ($stock > 0): ?>
                    <p class="stock-warning"><i class="fas fa-exclamation-triangle mr-1"></i><?php echo $lang==="ar"?"متبقي فقط":($lang==="fr"?"Seulement":"Only"); ?> <?php echo $stock; ?> <?php echo $lang==="ar"?"قطع":"pièces"; ?>!</p>
                <?php else: ?>
                    <p class="text-red-600 font-bold"><?php echo $lang==="ar"?"نفذ من المخزون":($lang==="fr"?"Rupture de stock":"Out of Stock"); ?></p>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div>
                <h3 class="font-bold text-lg text-leaBlue mb-2"><?php echo $lang==="ar"?"الوصف":($lang==="fr"?"Description":"Description"); ?></h3>
                <p class="text-gray-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($product["description_en"] ?? "")); ?></p>
            </div>

            <!-- DIRECT ORDER FORM with Promo Code -->
            <div class="order-form">
                <h3 class="font-bold text-xl text-leaBlue mb-4 flex items-center gap-2">
                    <i class="fas fa-shopping-cart"></i>
                    <?php echo $lang==="ar"?"اطلب الآن":($lang==="fr"?"Commander maintenant":"Order Now"); ?>
                </h3>
                
                <form method="POST" action="/index.php" class="space-y-4" onsubmit="return validateForm()">
                    <input type="hidden" name="is_direct_order" value="1">
                    <input type="hidden" name="direct_product_id" value="<?php echo $productId; ?>">
                    <input type="hidden" name="submit_order" value="1">
                    
                    <!-- Quantity -->
                    <div>
                        <label class="text-sm font-medium mb-1 block"><?php echo $lang==="ar"?"الكمية":($lang==="fr"?"Quantité":"Quantity"); ?></label>
                        <div class="quantity-selector">
                            <button type="button" class="quantity-btn" onclick="updatePrice(Math.max(1,parseInt(document.getElementById('qty').value)-1))">-</button>
                            <input type="text" id="qty" name="direct_quantity" value="1" class="quantity-input" onchange="updatePrice(parseInt(this.value)||1)">
                            <button type="button" class="quantity-btn" onclick="updatePrice(parseInt(document.getElementById('qty').value)+1)">+</button>
                        </div>
                    </div>
                    
                    <!-- Customer Info -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm font-medium mb-1 block"><?php echo $lang==="ar"?"الاسم":($lang==="fr"?"Nom":"Name"); ?> *</label>
                            <input type="text" name="customer_name" required class="form-input" placeholder="<?php echo $lang==="ar"?"أدخل اسمك":($lang==="fr"?"Entrez votre nom":"Enter your name"); ?>">
                        </div>
                        <div>
                            <label class="text-sm font-medium mb-1 block"><?php echo $lang==="ar"?"الهاتف":($lang==="fr"?"Téléphone":"Phone"); ?> *</label>
                            <input type="tel" name="customer_phone" required class="form-input" placeholder="05XXXXXXXX">
                        </div>
                    </div>
                    
                    <div>
                        <label class="text-sm font-medium mb-1 block"><?php echo $lang==="ar"?"الولاية":($lang==="fr"?"Wilaya":"Wilaya"); ?> *</label>
                        <select name="wilaya" required class="form-input">
                            <option value=""><?php echo $lang==="ar"?"اختر الولاية":($lang==="fr"?"Choisir la wilaya":"Select Wilaya"); ?></option>
                            <?php foreach($wilayas as $w): ?>
                            <option value="<?php echo htmlspecialchars($w); ?>"><?php echo htmlspecialchars($w); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="text-sm font-medium mb-1 block"><?php echo $lang==="ar"?"العنوان":($lang==="fr"?"Adresse":"Address"); ?> *</label>
                        <textarea name="customer_address" required rows="2" class="form-input" placeholder="<?php echo $lang==="ar"?"أدخل عنوانك الكامل":($lang==="fr"?"Entrez votre adresse complète":"Enter your full address"); ?>"></textarea>
                    </div>
                    
                    <!-- Delivery Type -->
                    <div>
                        <label class="text-sm font-medium mb-2 block"><?php echo $lang==="ar"?"طريقة التوصيل":($lang==="fr"?"Mode de livraison":"Delivery Type"); ?></label>
                        <div class="flex gap-3">
                            <label class="flex-1 flex items-center gap-2 p-3 rounded-lg border-2 border-leaBlue cursor-pointer hover:border-leaYellow transition">
                                <input type="radio" name="delivery_type" value="home" checked class="accent-leaBlue" onchange="updateTotal()">
                                <span><?php echo $lang==="ar"?"منزل (700 دج)":($lang==="fr"?"Domicile (700 DA)":"Home (700 DZD)"); ?></span>
                            </label>
                            <label class="flex-1 flex items-center gap-2 p-3 rounded-lg border-2 border-leaBlue cursor-pointer hover:border-leaYellow transition">
                                <input type="radio" name="delivery_type" value="desk" class="accent-leaBlue" onchange="updateTotal()">
                                <span><?php echo $lang==="ar"?"مكتب (400 دج)":($lang==="fr"?"Bureau (400 DA)":"Desk (400 DZD)"); ?></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Promo Code -->
                    <div class="bg-blue-50 p-4 rounded-lg border-2 border-leaBlue">
                        <label class="text-sm font-medium">Promo Code (Optional)</label>
                        <div class="flex gap-2 mt-2">
                            <input type="text" id="promo-code-input" placeholder="Enter code" class="form-input flex-1">
                            <button type="button" onclick="applyPromoCode()" class="btn-secondary btn-sm">Apply</button>
                        </div>
                        <div id="promo-message" class="text-sm mt-2"></div>
                        <input type="hidden" name="promo_code" id="promo-code-hidden" value="">
                    </div>
                    
                    <!-- Total Price Display -->
                    <div class="bg-blue-50 p-4 rounded-lg border-2 border-leaBlue">
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-medium">Subtotal:</span>
                            <span class="text-xl font-bold" id="subtotal-display"><?php echo $price; ?> DZD</span>
                        </div>
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-medium">Delivery:</span>
                            <span class="text-lg" id="delivery-display">700 DZD</span>
                        </div>
                        <div id="promo-discount-row" class="flex justify-between items-center mb-2" style="display:none;">
                            <span class="font-medium text-green-600">Discount:</span>
                            <span class="text-lg text-green-600" id="discount-display">-0 DZD</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t-2 border-leaBlue">
                            <span class="font-bold text-lg">Total:</span>
                            <span class="text-2xl font-bold text-leaBlue" id="total-display"><?php echo number_format($basePrice + 700, 2); ?> DZD</span>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="w-full btn-primary btn-lg py-4 text-lg flex items-center justify-center gap-2">
                        <i class="fas fa-bolt"></i>
                        <?php echo $lang==="ar"?"تأكيد الطلب":($lang==="fr"?"Confirmer la commande":"Confirm Order"); ?>
                    </button>
                    
                    <p class="text-xs text-center text-gray-500"><?php echo $lang==="ar"?"الدفع عند الاستلام":($lang==="fr"?"Paiement à la livraison":"Cash on Delivery"); ?> ✓</p>
                </form>
            </div>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="bg-leaDark text-white py-8 border-t-4 border-leaYellow mt-12">
    <div class="container mx-auto px-4 text-center">
        <p>&copy; <?php echo date("Y"); ?> LEA Products. <?php echo $lang==="ar"?"جميع الحقوق محفوظة.":($lang==="fr"?"Tous droits réservés.":"All rights reserved."); ?></p>
        <a href="/index.php" class="text-leaYellow hover:underline mt-2 inline-block"><?php echo $lang==="ar"?"العودة للمتجر":($lang==="fr"?"Retour à la boutique":"Back to Store"); ?></a>
    </div>
</footer>

<!-- WhatsApp Float Button -->
<div class="fixed bottom-6 z-50" style="<?php echo $dir==='rtl'?'left:20px':'right:20px'; ?>">
    <a href="https://wa.me/213558449107" target="_blank" class="bg-green-500 hover:bg-green-600 text-white p-4 rounded-full shadow-2xl flex items-center gap-3 transition hover:scale-110 border-4 border-leaYellow">
        <i class="fab fa-whatsapp text-3xl"></i>
        <span class="font-bold hidden md:inline"><?php echo $lang==="ar"?"دعم واتساب":($lang==="fr"?"Support WhatsApp":"WhatsApp Support"); ?></span>
    </a>
</div>

<script>
// Product data for calculations
const basePrice = <?php echo $basePrice; ?>;
const discPrice = <?php echo $discPrice; ?>;
const discQty = <?php echo $discQty; ?>;
const deliveryHome = 700;
const deliveryDesk = 400;
let currentDiscount = 0;

// Update price based on quantity
function updatePrice(qty) {
    document.getElementById('qty').value = qty;
    let unitPrice = basePrice;
    if (discPrice > 0 && discQty > 0 && qty >= discQty) {
        unitPrice = discPrice;
    }
    const subtotal = unitPrice * qty;
    document.getElementById('subtotal-display').textContent = subtotal.toFixed(2) + ' DZD';
    updateTotal(subtotal);
}

// Update total with delivery and promo
function updateTotal(subtotal = null) {
    if (subtotal === null) {
        const qty = parseInt(document.getElementById('qty').value) || 1;
        let unitPrice = basePrice;
        if (discPrice > 0 && discQty > 0 && qty >= discQty) {
            unitPrice = discPrice;
        }
        subtotal = unitPrice * qty;
    }
    
    const delivery = document.querySelector('input[name="delivery_type"]:checked')?.value === 'home' ? deliveryHome : deliveryDesk;
    document.getElementById('delivery-display').textContent = delivery + ' DZD';
    
    const total = subtotal + delivery - currentDiscount;
    document.getElementById('total-display').textContent = total.toFixed(2) + ' DZD';
}

// Apply promo code
function applyPromoCode() {
    const code = document.getElementById('promo-code-input').value.trim().toUpperCase();
    const messageEl = document.getElementById('promo-message');
    if (!code) { messageEl.textContent = 'Please enter a code'; messageEl.className = 'text-sm mt-2 text-red-600'; return; }
    
    const subtotalText = document.getElementById('subtotal-display').textContent || '0';
    const subtotal = parseFloat(subtotalText.replace(/[^0-9.]/g, '')) || 0;
    
    const xhr = new XMLHttpRequest();
    xhr.open('POST', '/validate_promo.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = () => {
        if (xhr.status === 200) {
            try {
                const data = JSON.parse(xhr.responseText);
                if (data.valid) {
                    currentDiscount = data.discount_amount;
                    document.getElementById('promo-code-hidden').value = data.code;
                    document.getElementById('promo-discount-row').style.display = 'flex';
                    document.getElementById('discount-display').textContent = '-' + data.discount_amount.toFixed(2) + ' DZD';
                    updateTotal(subtotal);
                    messageEl.textContent = '✓ Code applied! You save ' + data.discount_amount.toFixed(2) + ' DZD';
                    messageEl.className = 'text-sm mt-2 text-green-600 promo-applied';
                } else {
                    messageEl.textContent = '✗ ' + data.error;
                    messageEl.className = 'text-sm mt-2 text-red-600';
                    currentDiscount = 0;
                    document.getElementById('promo-discount-row').style.display = 'none';
                    updateTotal(subtotal);
                }
            } catch(e) { messageEl.textContent = 'Error validating code'; messageEl.className = 'text-sm mt-2 text-red-600'; }
        }
    };
    xhr.send('code=' + encodeURIComponent(code) + '&subtotal=' + subtotal);
}

// 24-Hour Countdown Timer
function startCountdown() {
    const timerEl = document.getElementById('countdown');
    if (!timerEl) return;
    const endTime = Date.now() + (24 * 60 * 60 * 1000);
    function update() {
        const now = Date.now();
        const diff = endTime - now;
        if (diff <= 0) {
            timerEl.innerHTML = '<?php echo $lang==="ar"?"انتهى العرض!":($lang==="fr"?"Offre terminée!":"Offer ended!"); ?>';
            return;
        }
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);
        timerEl.innerHTML = hours + "h " + minutes + "m " + seconds + "s";
        requestAnimationFrame(update);
    }
    update();
}

// Form validation
function validateForm() {
    const name = document.querySelector('input[name="customer_name"]').value.trim();
    const phone = document.querySelector('input[name="customer_phone"]').value.trim();
    const wilaya = document.querySelector('select[name="wilaya"]').value;
    const address = document.querySelector('textarea[name="customer_address"]').value.trim();
    
    if (!name || !phone || !wilaya || !address) {
        alert('<?php echo $lang==="ar"?"يرجى ملء جميع الحقول المطلوبة":($lang==="fr"?"Veuillez remplir tous les champs requis":"Please fill all required fields"); ?>');
        return false;
    }
    return true;
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    startCountdown();
    updatePrice(1);
    document.querySelectorAll('input[name="delivery_type"]').forEach(radio => {
        radio.addEventListener('change', () => updateTotal());
    });
    setTimeout(() => {
        document.querySelectorAll('.success-message, .error-message').forEach(el => {
            el.style.display = 'none';
        });
    }, 5000);
});
</script>
</body>
</html>
HTMLEND;

        // Replace placeholders with actual values
        $html = str_replace('PRODUCT_ID_PLACEHOLDER', $productId, $html);
        $html = str_replace('WILAYAS_PLACEHOLDER', $wilayasJson, $html);
        
        // Write file
        if (@file_put_contents($landingPath, $html)) {
            return true;
        }
        return false;
    }
}
?>