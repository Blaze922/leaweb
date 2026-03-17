<?php
/**
 * LEA Products - Configuration File
 * Optimized for Supabase PostgreSQL
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========================================
// SUPABASE DATABASE CONFIGURATION
// ========================================
define('DB_HOST', 'db.rsqfrtkbygjvgzexrtez.supabase.co');
define('DB_PORT', '5432');
define('DB_NAME', 'postgres');
define('DB_USER', 'postgres');
define('DB_PASS', 'leaPRODUCT2026');

// ========================================
// LANGUAGE SETTINGS
// ========================================
$availableLangs = ['en', 'fr', 'ar'];
$currentLang = isset($_GET['lang']) && in_array($_GET['lang'], $availableLangs) 
    ? $_GET['lang'] 
    : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'en');
$_SESSION['lang'] = $currentLang;

// ========================================
// DATABASE CONNECTION (Supabase PostgreSQL)
// ========================================
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $conn = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database Connection Error: ' . $e->getMessage());
            return null;
        }
    }
    
    return $conn;
}

// ========================================
// HELPER FUNCTIONS
// ========================================

function getDir() {
    global $currentLang;
    return $currentLang === 'ar' ? 'rtl' : 'ltr';
}

function t($key) {
    global $currentLang;
    $translations = [
        'nav_home' => ['en' => 'Home', 'fr' => 'Accueil', 'ar' => 'الرئيسية'],
        'nav_shop' => ['en' => 'Shop', 'fr' => 'Boutique', 'ar' => 'المتجر'],
        'nav_services' => ['en' => 'Services', 'fr' => 'Services', 'ar' => 'الخدمات'],
        'nav_categories' => ['en' => 'Categories', 'fr' => 'Catégories', 'ar' => 'الفئات'],
        'nav_contacts' => ['en' => 'Contacts', 'fr' => 'Contacts', 'ar' => 'اتصل بنا'],
        'home_hero_title' => ['en' => 'Premium Auto Parts & Services', 'fr' => 'Pièces Auto Premium & Services', 'ar' => 'قطع غيار سيارات متميزة وخدمات'],
        'home_hero_sub' => ['en' => 'Quality products for your vehicle', 'fr' => 'Produits de qualité pour votre véhicule', 'ar' => 'منتجات عالية الجودة لسيارتك'],
        'typing_repair' => ['en' => 'Repair', 'fr' => 'Réparation', 'ar' => 'الإصلاح'],
        'typing_maintenance' => ['en' => 'Maintenance', 'fr' => 'Entretien', 'ar' => 'الصيانة'],
        'typing_performance' => ['en' => 'Performance', 'fr' => 'Performance', 'ar' => 'الأداء'],
        'search_placeholder' => ['en' => 'Search products...', 'fr' => 'Rechercher des produits...', 'ar' => 'البحث عن المنتجات...'],
        'chat_support' => ['en' => 'Chat Support', 'fr' => 'Support Chat', 'ar' => 'الدردشة'],
        'home_best_sellers' => ['en' => 'Best Sellers', 'fr' => 'Meilleures Ventes', 'ar' => 'الأكثر مبيعاً'],
        'customer_reviews' => ['en' => 'Customer Reviews', 'fr' => 'Avis Clients', 'ar' => 'آراء العملاء'],
        'review' => ['en' => 'Review', 'fr' => 'Avis', 'ar' => 'مراجعة'],
        'footer_desc' => ['en' => 'Your trusted source for premium automotive parts and services in Algeria.', 'fr' => 'Votre source de confiance pour pièces auto premium en Algérie.', 'ar' => 'مصدرك الموثوق لقطع الغيار والخدمات الممتازة في الجزائر.'],
        'made_in_algeria' => ['en' => 'Made in Algeria', 'fr' => 'Fabriqué en Algérie', 'ar' => 'صنع في الجزائر'],
        'follow_us' => ['en' => 'Follow Us', 'fr' => 'Suivez-nous', 'ar' => 'تابعنا'],
        'all_rights_reserved' => ['en' => 'All rights reserved', 'fr' => 'Tous droits réservés', 'ar' => 'جميع الحقوق محفوظة'],
        'hours_sat_thu' => ['en' => 'Sat - Thu: 9:00 AM - 6:00 PM', 'fr' => 'Sam - Jeu: 9h00 - 18h00', 'ar' => 'السبت - الخميس: 9:00 ص - 6:00 م'],
        'email' => ['en' => 'Email', 'fr' => 'Email', 'ar' => 'البريد الإلكتروني'],
        'whatsapp' => ['en' => 'WhatsApp', 'fr' => 'WhatsApp', 'ar' => 'واتساب'],
        'working_hours' => ['en' => 'Working Hours', 'fr' => 'Heures de Travail', 'ar' => 'ساعات العمل'],
        'cart' => ['en' => 'Cart', 'fr' => 'Panier', 'ar' => 'السلة'],
        'total' => ['en' => 'Total', 'fr' => 'Total', 'ar' => 'المجموع'],
        'checkout' => ['en' => 'Checkout', 'fr' => 'Paiement', 'ar' => 'الدفع'],
        'confirm_order' => ['en' => 'Confirm Order', 'fr' => 'Confirmer Commande', 'ar' => 'تأكيد الطلب'],
        'name' => ['en' => 'Name', 'fr' => 'Nom', 'ar' => 'الاسم'],
        'phone' => ['en' => 'Phone', 'fr' => 'Téléphone', 'ar' => 'الهاتف'],
        'wilaya' => ['en' => 'Wilaya', 'fr' => 'Wilaya', 'ar' => 'الولاية'],
        'address' => ['en' => 'Address', 'fr' => 'Adresse', 'ar' => 'العنوان'],
        'delivery' => ['en' => 'Delivery', 'fr' => 'Livraison', 'ar' => 'التوصيل'],
        'home_delivery' => ['en' => 'Home Delivery', 'fr' => 'Livraison à Domicile', 'ar' => 'التوصيل للمنزل'],
        'desk_delivery' => ['en' => 'Desk Pickup', 'fr' => 'Retrait au Bureau', 'ar' => 'الاستلام من المكتب'],
        'order_success' => ['en' => 'Order placed successfully! We will contact you soon.', 'fr' => 'Commande passée avec succès! Nous vous contacterons bientôt.', 'ar' => 'تم تقديم الطلب بنجاح! سنتصل بك قريباً.'],
        'continue_shopping' => ['en' => 'Continue Shopping', 'fr' => 'Continuer les Achats', 'ar' => 'متابعة التسوق'],
        'your_cart_empty' => ['en' => 'Your cart is empty', 'fr' => 'Votre panier est vide', 'ar' => 'سلة التسوق فارغة'],
        'product_added' => ['en' => 'Product added to cart', 'fr' => 'Produit ajouté au panier', 'ar' => 'تمت إضافة المنتج إلى السلة'],
        'error_occurred' => ['en' => 'An error occurred', 'fr' => 'Une erreur est survenue', 'ar' => 'حدث خطأ'],
        'add_to_cart' => ['en' => 'Add to Cart', 'fr' => 'Ajouter au Panier', 'ar' => 'أضف إلى السلة'],
        'order_now' => ['en' => 'Order Now', 'fr' => 'Commander', 'ar' => 'اطلب الآن'],
        'select_wilaya' => ['en' => 'Select Wilaya', 'fr' => 'Sélectionner Wilaya', 'ar' => 'اختر الولاية'],
        'required' => ['en' => 'is required', 'fr' => 'est requis', 'ar' => 'مطلوب'],
        'loading_categories' => ['en' => 'Loading categories...', 'fr' => 'Chargement des catégories...', 'ar' => 'جاري تحميل الفئات...']
    ];
    
    return $translations[$key][$currentLang] ?? $key;
}

function getWilayas() {
    return [
        'Adrar', 'Chlef', 'Laghouat', 'Oum El Bouaghi', 'Batna', 'Béjaïa', 'Biskra', 'Béchar',
        'Blida', 'Bouira', 'Tamanrasset', 'Tébessa', 'Tlemcen', 'Tiaret', 'Tizi Ouzou', 'Algiers',
        'Djelfa', 'Jijel', 'Sétif', 'Saïda', 'Skikda', 'Sidi Bel Abbès', 'Annaba', 'Guelma',
        'Constantine', 'Médéa', 'Mostaganem', 'M\'Sila', 'Mascara', 'Ouargla', 'Oran', 'El Bayadh',
        'Illizi', 'Bordj Bou Arréridj', 'Boumerdès', 'El Tarf', 'Tindouf', 'Tissemsilt', 'El Oued',
        'Khenchela', 'Souk Ahras', 'Tipaza', 'Mila', 'Aïn Defla', 'Naâma', 'Aïn Témouchent',
        'Ghardaïa', 'Relizane'
    ];
}

function getCategoryName($categoryId) {
    global $currentLang;
    $conn = getDBConnection();
    if (!$conn || !$categoryId) return 'Category';
    
    try {
        $stmt = $conn->prepare("SELECT name_en, name_fr, name_ar FROM categories WHERE id = ?");
        $stmt->execute([$categoryId]);
        $category = $stmt->fetch();
        
        if ($category) {
            $field = 'name_' . $currentLang;
            return $category[$field] ?? $category['name_en'] ?? 'Category';
        }
    } catch (Exception $e) {
        error_log('getCategoryName Error: ' . $e->getMessage());
    }
    
    return 'Category';
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function getDeliveryPrices() {
    $conn = getDBConnection();
    if (!$conn) return ['home' => 700, 'desk' => 400];
    
    try {
        $result = $conn->query("SELECT delivery_type, price FROM delivery_settings WHERE is_active = TRUE");
        $prices = [];
        while ($row = $result->fetch()) {
            $prices[$row['delivery_type']] = floatval($row['price']);
        }
        return $prices ?: ['home' => 700, 'desk' => 400];
    } catch (Exception $e) {
        error_log('getDeliveryPrices Error: ' . $e->getMessage());
        return ['home' => 700, 'desk' => 400];
    }
}

function validatePromoCode($code, $subtotal) {
    $conn = getDBConnection();
    if (!$conn) return ['valid' => false, 'error' => 'Database error'];
    
    try {
        $stmt = $conn->prepare("
            SELECT * FROM promo_codes 
            WHERE code = ? 
            AND is_active = TRUE 
            AND (valid_from IS NULL OR valid_from <= CURRENT_TIMESTAMP)
            AND (valid_until IS NULL OR valid_until >= CURRENT_TIMESTAMP)
            AND (max_uses IS NULL OR used_count < max_uses)
            AND min_order_amount <= ?
        ");
        $stmt->execute([$code, $subtotal]);
        $promo = $stmt->fetch();
        
        if (!$promo) {
            return ['valid' => false, 'error' => 'Invalid or expired code'];
        }
        
        $discountAmount = 0;
        if ($promo['discount_type'] === 'percentage') {
            $discountAmount = ($subtotal * $promo['discount_value']) / 100;
        } else {
            $discountAmount = $promo['discount_value'];
        }
        
        $finalTotal = max(0, $subtotal - $discountAmount);
        
        return [
            'valid' => true,
            'code' => $promo['code'],
            'discount_amount' => $discountAmount,
            'final_total' => $finalTotal
        ];
    } catch (Exception $e) {
        error_log('validatePromoCode Error: ' . $e->getMessage());
        return ['valid' => false, 'error' => 'Validation error'];
    }
}

function usePromoCode($code) {
    $conn = getDBConnection();
    if (!$conn) return false;
    
    try {
        $stmt = $conn->prepare("UPDATE promo_codes SET used_count = used_count + 1 WHERE code = ?");
        return $stmt->execute([$code]);
    } catch (Exception $e) {
        error_log('usePromoCode Error: ' . $e->getMessage());
        return false;
    }
}

function logActivity($action) {
    $conn = getDBConnection();
    if (!$conn) return false;
    
    try {
        $user = $_SESSION['admin_username'] ?? $_SESSION['vendor_email'] ?? 'guest';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $stmt = $conn->prepare("INSERT INTO activity_log (action, user, ip_address) VALUES (?, ?, ?)");
        return $stmt->execute([$action, $user, $ip]);
    } catch (Exception $e) {
        error_log('logActivity Error: ' . $e->getMessage());
        return false;
    }
}

function trackVisit($conn) {
    if (!$conn) return;
    
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $page = $_SERVER['REQUEST_URI'] ?? 'unknown';
        
        $stmt = $conn->prepare("INSERT INTO visits (ip_address, page) VALUES (?, ?)");
        $stmt->execute([$ip, $page]);
    } catch (Exception $e) {
        error_log('trackVisit Error: ' . $e->getMessage());
    }
}
?>