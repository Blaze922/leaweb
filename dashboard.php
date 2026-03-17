<?php
/**
 * LEA Products - Professional Admin Dashboard
 * Fixed: Stock management, service uploads, no function redeclaration
 */

// Error handling
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

// Handle Login
if (isset($_POST['admin_login'])) {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $admin = validateAdminLogin($username, $password);
    
    if ($admin) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_id'] = $admin['id'];
        
        logActivity('Admin Login', $username);
        
        header('Location: dashboard.php?tab=home');
        exit;
    } else {
        $loginError = 'Invalid credentials';
        logActivity('Failed Admin Login Attempt', $username);
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    logActivity('Admin Logout', $_SESSION['admin_username'] ?? 'Unknown');
    session_destroy();
    header('Location: dashboard.php');
    exit;
}

// Check authentication
if (!isAdminLoggedIn() && !isset($_POST['admin_login'])) {
    $showLogin = true;
} else {
    $showLogin = false;
    requireAdmin();
    
    $conn = getDBConnection();
    
    // Get current tab
    $currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'home';
    $_SESSION['current_tab'] = $currentTab;
    
    // ========================================
    // HANDLE ALL FORM SUBMISSIONS
    // ========================================
    
    // Add Product
    if (isset($_POST['add_product'])) {
        try {
            $nameEn = trim($_POST['name_en'] ?? '');
            $nameFr = trim($_POST['name_fr'] ?? $nameEn);
            $nameAr = trim($_POST['name_ar'] ?? $nameEn);
            $descEn = trim($_POST['description_en'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $categoryId = intval($_POST['category_id'] ?? 0);
            $stock = intval($_POST['stock_quantity'] ?? 100);
            
            if (empty($nameEn) || $price <= 0 || $categoryId <= 0) {
                throw new Exception('Missing required fields');
            }
            
            // Upload main image
            $mainImagePath = '';
            if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'uploads/products/';
                if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
                $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
                if (in_array($_FILES['main_image']['type'], $allowed)) {
                    $ext = pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'main_' . time() . '_' . uniqid() . '.' . $ext;
                    $mainImagePath = $uploadDir . $filename;
                    if (!@move_uploaded_file($_FILES['main_image']['tmp_name'], $mainImagePath)) {
                        throw new Exception('Failed to save main image');
                    }
                }
            }
            if (empty($mainImagePath)) {
                throw new Exception('Main image required');
            }
            
            // Upload additional images
            $allImages = [$mainImagePath];
            if (isset($_FILES['additional_images']['name']) && is_array($_FILES['additional_images']['name'])) {
                $maxImages = 5;
                for ($i = 0; $i < min(count($_FILES['additional_images']['name']), $maxImages); $i++) {
                    if ($_FILES['additional_images']['error'][$i] === UPLOAD_ERR_OK) {
                        if (in_array($_FILES['additional_images']['type'][$i], $allowed)) {
                            if ($_FILES['additional_images']['size'][$i] <= 5 * 1024 * 1024) {
                                $ext = pathinfo($_FILES['additional_images']['name'][$i], PATHINFO_EXTENSION);
                                $filename = 'img_' . time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                                $imagePath = $uploadDir . $filename;
                                if (@move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], $imagePath)) {
                                    $allImages[] = $imagePath;
                                }
                            }
                        }
                    }
                }
            }
            
            // Calculate discount
            $discountPercent = intval($_POST['discount_percent'] ?? 0);
            $discountQuantity = intval($_POST['discount_quantity'] ?? 0);
            $discountPrice = 0;
            if ($discountPercent > 0 && $discountQuantity > 0) {
                $discountPrice = round($price * (1 - ($discountPercent / 100)), 2);
            }
            
            $imagesJson = json_encode($allImages, JSON_UNESCAPED_SLASHES);
            
            $stmt = $conn->prepare("INSERT INTO products (name_en, name_fr, name_ar, description_en, price, category_id, main_image_url, images, stock_quantity, discount_quantity, discount_price, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("ssssdissiid", $nameEn, $nameFr, $nameAr, $descEn, $price, $categoryId, $mainImagePath, $imagesJson, $stock, $discountQuantity, $discountPrice);
            
            if ($stmt->execute()) {
                $productId = $stmt->insert_id;
                // Generate landing page
                if (file_exists('generate_landing.php')) {
                    include_once 'generate_landing.php';
                    if (function_exists('generateLandingPage')) {
                        @generateLandingPage($productId, $conn);
                    }
                }
                logActivity('Added Product: ' . $nameEn, $_SESSION['admin_username']);
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = $e->getMessage();
            logActivity('Failed to Add Product: ' . $e->getMessage(), $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=products');
        exit;
    }
    
    // Edit Product
    if (isset($_POST['edit_product'])) {
        try {
            $productId = intval($_POST['product_id'] ?? 0);
            $nameEn = trim($_POST['name_en'] ?? '');
            $nameFr = trim($_POST['name_fr'] ?? $nameEn);
            $nameAr = trim($_POST['name_ar'] ?? $nameEn);
            $descEn = trim($_POST['description_en'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $categoryId = intval($_POST['category_id'] ?? 0);
            $stock = intval($_POST['stock_quantity'] ?? 0);
            
            if (empty($nameEn) || $price <= 0 || $categoryId <= 0) {
                throw new Exception('Missing required fields');
            }
            
            $discountPercent = intval($_POST['discount_percent'] ?? 0);
            $discountQuantity = intval($_POST['discount_quantity'] ?? 0);
            $discountPrice = 0;
            if ($discountPercent > 0 && $discountQuantity > 0) {
                $discountPrice = round($price * (1 - ($discountPercent / 100)), 2);
            }
            
            $mainImagePath = '';
            if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'uploads/products/';
                $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
                if (in_array($_FILES['main_image']['type'], $allowed)) {
                    $ext = pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'main_' . time() . '_' . uniqid() . '.' . $ext;
                    $mainImagePath = $uploadDir . $filename;
                    if (@move_uploaded_file($_FILES['main_image']['tmp_name'], $mainImagePath)) {
                        $oldProduct = $conn->query("SELECT main_image_url FROM products WHERE id = $productId")->fetch_assoc();
                        if ($oldProduct && !empty($oldProduct['main_image_url']) && file_exists($oldProduct['main_image_url'])) {
                            @unlink($oldProduct['main_image_url']);
                        }
                    }
                }
            }
            
            if (!empty($mainImagePath)) {
                $stmt = $conn->prepare("UPDATE products SET name_en=?, name_fr=?, name_ar=?, description_en=?, price=?, category_id=?, main_image_url=?, stock_quantity=?, discount_quantity=?, discount_price=?, updated_at=NOW() WHERE id=?");
                $stmt->bind_param("ssssdissidi", $nameEn, $nameFr, $nameAr, $descEn, $price, $categoryId, $mainImagePath, $stock, $discountQuantity, $discountPrice, $productId);
            } else {
                $stmt = $conn->prepare("UPDATE products SET name_en=?, name_fr=?, name_ar=?, description_en=?, price=?, category_id=?, stock_quantity=?, discount_quantity=?, discount_price=?, updated_at=NOW() WHERE id=?");
                $stmt->bind_param("ssssdissidi", $nameEn, $nameFr, $nameAr, $descEn, $price, $categoryId, $stock, $discountQuantity, $discountPrice, $productId);
            }
            if ($stmt) {
                $stmt->execute();
                $stmt->close();
                logActivity('Edited Product: ' . $nameEn, $_SESSION['admin_username']);
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
        header('Location: dashboard.php?tab=products');
        exit;
    }
    
    // Delete Product - RESTORE STOCK
    if (isset($_POST['delete_product'])) {
        $productId = intval($_POST['product_id'] ?? 0);
        if ($productId > 0 && $conn) {
            $product = $conn->query("SELECT main_image_url, images, name_en, stock_quantity FROM products WHERE id = $productId")->fetch_assoc();
            if ($product) {
                // RESTORE stock when deleting
                updateProductStock($productId, $product['stock_quantity'], 'restore');
                
                if (!empty($product['main_image_url']) && file_exists($product['main_image_url'])) @unlink($product['main_image_url']);
                $images = @json_decode($product['images'], true);
                if (is_array($images)) foreach ($images as $img) if (!empty($img) && file_exists($img)) @unlink($img);
                logActivity('Deleted Product & Restored Stock: ' . $product['name_en'], $_SESSION['admin_username']);
            }
            $conn->query("DELETE FROM products WHERE id = $productId");
            $landingPath = __DIR__ . "/products/{$productId}.php";
            if (file_exists($landingPath)) @unlink($landingPath);
        }
        header('Location: dashboard.php?tab=products');
        exit;
    }
    
    // Add Service - FIXED UPLOAD
    if (isset($_POST['add_service'])) {
        try {
            $nameEn = trim($_POST['name_en'] ?? '');
            $nameFr = trim($_POST['name_fr'] ?? $nameEn);
            $nameAr = trim($_POST['name_ar'] ?? $nameEn);
            $descEn = trim($_POST['description_en'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            
            // Handle locations
            $locationsInput = $_POST['locations'] ?? '[]';
            if (is_string($locationsInput)) {
                $locations = json_decode($locationsInput, true) ?? [];
            } else {
                $locations = is_array($locationsInput) ? $locationsInput : [];
            }
            $locationsJson = json_encode($locations, JSON_UNESCAPED_UNICODE);
            
            if (empty($nameEn) || $price <= 0) {
                throw new Exception('Missing required fields: Name and Price are required');
            }
            
            // Upload main image
            $mainImagePath = '';
            if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'uploads/services/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
                if (in_array($_FILES['main_image']['type'], $allowed)) {
                    if ($_FILES['main_image']['size'] <= 5 * 1024 * 1024) {
                        $ext = pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION);
                        $filename = 'main_' . time() . '_' . uniqid() . '.' . $ext;
                        $mainImagePath = $uploadDir . $filename;
                        if (!@move_uploaded_file($_FILES['main_image']['tmp_name'], $mainImagePath)) {
                            throw new Exception('Failed to save main image. Check folder permissions.');
                        }
                    } else {
                        throw new Exception('Main image too large (max 5MB)');
                    }
                } else {
                    throw new Exception('Invalid image format for main image');
                }
            }
            if (empty($mainImagePath)) {
                throw new Exception('Main image is required');
            }
            
            // Upload additional images
            $allImages = [$mainImagePath];
            if (isset($_FILES['additional_images']['name']) && is_array($_FILES['additional_images']['name'])) {
                $maxImages = 5;
                $uploadCount = 0;
                for ($i = 0; $i < min(count($_FILES['additional_images']['name']), $maxImages); $i++) {
                    if ($_FILES['additional_images']['error'][$i] === UPLOAD_ERR_OK) {
                        if (in_array($_FILES['additional_images']['type'][$i], $allowed)) {
                            if ($_FILES['additional_images']['size'][$i] <= 5 * 1024 * 1024) {
                                $ext = pathinfo($_FILES['additional_images']['name'][$i], PATHINFO_EXTENSION);
                                $filename = 'img_' . time() . '_' . uniqid() . '_' . $uploadCount . '.' . $ext;
                                $imagePath = $uploadDir . $filename;
                                if (@move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], $imagePath)) {
                                    $allImages[] = $imagePath;
                                    $uploadCount++;
                                }
                            }
                        }
                    }
                }
            }
            
            $imagesJson = json_encode($allImages, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            
            $stmt = $conn->prepare("INSERT INTO services (name_en, name_fr, name_ar, description_en, price, locations, main_image_url, images, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("ssssssss", $nameEn, $nameFr, $nameAr, $descEn, $price, $locationsJson, $mainImagePath, $imagesJson);
            
            if ($stmt->execute()) {
                logActivity('Added Service: ' . $nameEn, $_SESSION['admin_username']);
                header('Location: dashboard.php?tab=services&success=1');
                exit;
            } else {
                throw new Exception('Database error: ' . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log('Add Service Error: ' . $e->getMessage());
            $error = $e->getMessage();
            logActivity('Failed to Add Service: ' . $e->getMessage(), $_SESSION['admin_username']);
        }
        // Stay on page to show error
    }
    
    // Delete Service
    if (isset($_POST['delete_service'])) {
        $serviceId = intval($_POST['service_id'] ?? 0);
        if ($serviceId > 0 && $conn) {
            $service = $conn->query("SELECT main_image_url, images, name_en FROM services WHERE id = $serviceId")->fetch_assoc();
            if ($service) {
                if (!empty($service['main_image_url']) && file_exists($service['main_image_url'])) @unlink($service['main_image_url']);
                logActivity('Deleted Service: ' . $service['name_en'], $_SESSION['admin_username']);
            }
            $conn->query("DELETE FROM services WHERE id = $serviceId");
        }
        header('Location: dashboard.php?tab=services');
        exit;
    }
    
    // Add Category
    if (isset($_POST['add_category'])) {
        $nameEn = trim($_POST['name_en'] ?? '');
        $nameFr = trim($_POST['name_fr'] ?? '');
        $nameAr = trim($_POST['name_ar'] ?? '');
        if (!empty($nameEn) && !empty($nameFr) && !empty($nameAr) && $conn) {
            $stmt = $conn->prepare("INSERT INTO categories (name_en, name_fr, name_ar) VALUES (?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sss", $nameEn, $nameFr, $nameAr);
                $stmt->execute();
                $stmt->close();
                logActivity('Added Category: ' . $nameEn, $_SESSION['admin_username']);
            }
        }
        header('Location: dashboard.php?tab=categories');
        exit;
    }
    
    // Edit Category
    if (isset($_POST['edit_category'])) {
        $categoryId = intval($_POST['category_id'] ?? 0);
        $nameEn = trim($_POST['name_en'] ?? '');
        $nameFr = trim($_POST['name_fr'] ?? '');
        $nameAr = trim($_POST['name_ar'] ?? '');
        if ($categoryId > 0 && !empty($nameEn) && $conn) {
            $stmt = $conn->prepare("UPDATE categories SET name_en=?, name_fr=?, name_ar=? WHERE id=?");
            $stmt->bind_param("sssi", $nameEn, $nameFr, $nameAr, $categoryId);
            $stmt->execute();
            $stmt->close();
            logActivity('Edited Category: ' . $nameEn, $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=categories');
        exit;
    }
    
    // Delete Category
    if (isset($_POST['delete_category'])) {
        $categoryId = intval($_POST['category_id'] ?? 0);
        if ($categoryId > 0 && $conn) {
            $conn->query("DELETE FROM categories WHERE id = $categoryId");
            logActivity('Deleted Category ID: ' . $categoryId, $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=categories');
        exit;
    }
    
    // Confirm Order
    if (isset($_POST['confirm_order'])) {
        $orderId = intval($_POST['order_id'] ?? 0);
        if ($orderId > 0 && $conn) {
            $conn->query("UPDATE orders SET status = 'confirmed', confirmed_at = NOW(), confirmed_by = '{$_SESSION['admin_username']}' WHERE id = $orderId");
            logActivity('Confirmed Order #' . $orderId, $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=pending_orders');
        exit;
    }
    
    // Delete Order - RESTORE STOCK
    if (isset($_POST['delete_order'])) {
        $orderId = intval($_POST['order_id'] ?? 0);
        $fromTab = $_POST['from_tab'] ?? 'pending_orders';
        
        if ($orderId > 0 && $conn) {
            // Get order products to RESTORE stock
            $order = $conn->query("SELECT products FROM orders WHERE id = $orderId")->fetch_assoc();
            if ($order && !empty($order['products'])) {
                $productsData = json_decode($order['products'], true);
                // RESTORE stock
                processOrderStock($productsData, 'restore');
                logActivity('Order Deleted & Stock Restored: #' . $orderId, $_SESSION['admin_username']);
            } else {
                logActivity('Order Deleted: #' . $orderId, $_SESSION['admin_username']);
            }
            
            $conn->query("DELETE FROM orders WHERE id = $orderId");
        }
        header('Location: dashboard.php?tab=' . $fromTab);
        exit;
    }
    
    // Add Promo Code
    if (isset($_POST['add_promo_code'])) {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $discountPercent = intval($_POST['discount_percent'] ?? 0);
        $minOrder = floatval($_POST['min_order_amount'] ?? 0);
        $maxUses = intval($_POST['max_uses'] ?? 0);
        $expiresAt = !empty($_POST['expires_at']) ? $_POST['expires_at'] : NULL;
        
        if (!empty($code) && $discountPercent > 0 && $conn) {
            $stmt = $conn->prepare("INSERT INTO promo_codes (code, discount_percent, min_order_amount, max_uses, expires_at, is_active, created_by) VALUES (?, ?, ?, ?, ?, 1, ?)");
            $stmt->bind_param("sdissi", $code, $discountPercent, $minOrder, $maxUses, $expiresAt, $_SESSION['admin_username']);
            $stmt->execute();
            $stmt->close();
            logActivity('Added Promo Code: ' . $code, $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=promo_codes');
        exit;
    }
    
    // Delete Promo Code
    if (isset($_POST['delete_promo_code'])) {
        $promoId = intval($_POST['promo_id'] ?? 0);
        if ($promoId > 0 && $conn) {
            $conn->query("DELETE FROM promo_codes WHERE id = $promoId");
            logActivity('Deleted Promo Code ID: ' . $promoId, $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=promo_codes');
        exit;
    }
    
    // Toggle Promo Status
    if (isset($_POST['toggle_promo_status'])) {
        $promoId = intval($_POST['promo_id'] ?? 0);
        if ($promoId > 0 && $conn) {
            $conn->query("UPDATE promo_codes SET is_active = NOT is_active WHERE id = $promoId");
        }
        header('Location: dashboard.php?tab=promo_codes');
        exit;
    }
    
    // Add Vendor
    if (isset($_POST['add_vendor'])) {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
        
        if (!empty($email) && !empty($password) && $conn) {
            $stmt = $conn->prepare("INSERT INTO vendors (first_name, last_name, phone, email, password, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("sssss", $firstName, $lastName, $phone, $email, $password);
            if ($stmt->execute()) {
                logActivity('Added Vendor: ' . $email, $_SESSION['admin_username']);
            }
            $stmt->close();
        }
        header('Location: dashboard.php?tab=manage_vendors');
        exit;
    }
    
    // Delete Vendor
    if (isset($_POST['delete_vendor'])) {
        $vendorId = intval($_POST['vendor_id'] ?? 0);
        if ($vendorId > 0 && $conn) {
            $conn->query("DELETE FROM vendors WHERE id = $vendorId");
            logActivity('Deleted Vendor ID: ' . $vendorId, $_SESSION['admin_username']);
        }
        header('Location: dashboard.php?tab=manage_vendors');
        exit;
    }
    
    // ========================================
    // FETCH DASHBOARD DATA
    // ========================================
    
    // Stats
    $totalProducts = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'] ?? 0;
    $totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'] ?? 0;
    $pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'unconfirmed'")->fetch_assoc()['count'] ?? 0;
    $confirmedOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'confirmed'")->fetch_assoc()['count'] ?? 0;
    $revenue = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'confirmed'")->fetch_assoc()['total'] ?? 0;
    $totalServices = $conn->query("SELECT COUNT(*) as count FROM services")->fetch_assoc()['count'] ?? 0;
    $totalCategories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'] ?? 0;
    $totalVendors = $conn->query("SELECT COUNT(*) as count FROM vendors")->fetch_assoc()['count'] ?? 0;
    
    // Products
    $products = [];
    $prodResult = $conn->query("SELECT p.*, c.name_en as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
    if ($prodResult) while ($row = $prodResult->fetch_assoc()) $products[] = $row;
    
    // Services
    $services = [];
    $serviceResult = $conn->query("SELECT * FROM services ORDER BY created_at DESC");
    if ($serviceResult) while ($row = $serviceResult->fetch_assoc()) $services[] = $row;
    
    // Categories
    $categories = [];
    $catResult = $conn->query("SELECT * FROM categories ORDER BY name_en");
    if ($catResult) while ($row = $catResult->fetch_assoc()) $categories[] = $row;
    
    // Orders
    $orders = [];
    $orderResult = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
    if ($orderResult) while ($row = $orderResult->fetch_assoc()) $orders[] = $row;
    
    // Service Orders
    $serviceOrders = [];
    $serviceOrderResult = $conn->query("SELECT * FROM service_orders ORDER BY created_at DESC");
    if ($serviceOrderResult) while ($row = $serviceOrderResult->fetch_assoc()) $serviceOrders[] = $row;
    
    // Promo Codes
    $promoCodes = [];
    $promoResult = $conn->query("SELECT * FROM promo_codes ORDER BY created_at DESC");
    if ($promoResult) while ($row = $promoResult->fetch_assoc()) $promoCodes[] = $row;
    
    // Vendors
    $vendors = [];
    $vendorResult = $conn->query("SELECT v.*, COUNT(o.id) as orders_confirmed FROM vendors v LEFT JOIN orders o ON v.email = o.confirmed_by GROUP BY v.id ORDER BY v.created_at DESC");
    if ($vendorResult) while ($row = $vendorResult->fetch_assoc()) $vendors[] = $row;
    
    // Activity Log (Current Month)
    $activityLog = [];
    $logResult = $conn->query("SELECT * FROM activity_log WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE()) ORDER BY created_at DESC LIMIT 500");
    if ($logResult) while ($row = $logResult->fetch_assoc()) $activityLog[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LEA Products - Admin Dashboard</title>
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
        .data-table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .data-table th { background: #2e4391; color: white; padding: 16px; text-align: left; font-weight: 600; }
        .data-table td { padding: 14px 16px; border-bottom: 1px solid #e5e7eb; }
        .data-table tr:hover { background: #f9fafb; }
        .form-input { width: 100%; border: 2px solid #e5e7eb; border-radius: 10px; padding: 12px 16px; font-size: 15px; transition: all 0.3s; }
        .form-input:focus { border-color: #2e4391; outline: none; box-shadow: 0 0 0 3px rgba(46,67,145,0.1); }
        .btn-primary { background: #2e4391; color: white; font-weight: 600; padding: 12px 28px; border-radius: 10px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-primary:hover { background: #1a255f; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(46,67,145,0.3); }
        .btn-secondary { background: #FFD700; color: #2e4391; font-weight: 600; padding: 12px 28px; border-radius: 10px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-secondary:hover { background: #e6c200; transform: translateY(-2px); }
        .btn-danger { background: #dc2626; color: white; font-weight: 600; padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-success { background: #059669; color: white; font-weight: 600; padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-success:hover { background: #047857; }
        .tag-container { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
        .tag { background: #e5e7eb; padding: 6px 12px; border-radius: 20px; font-size: 13px; display: flex; align-items: center; gap: 6px; }
        .tag button { background: none; border: none; cursor: pointer; color: #6b7280; font-size: 14px; }
        .tag button:hover { color: #dc2626; }
        .mobile-menu-btn { display: none; }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s; z-index: 9999; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .mobile-menu-btn { display: flex; }
        }
        .print-only { display: none; }
        @media print {
            .sidebar, .no-print { display: none !important; }
            .main-content { margin: 0; padding: 0; }
            .print-only { display: block !important; }
            .data-table { box-shadow: none; border: 1px solid #000; }
            .data-table th { background: #ccc !important; color: #000 !important; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-gray-50">

<?php if ($showLogin): ?>
<!-- Login Page -->
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-leaBlue to-leaDark">
    <div class="bg-white p-10 rounded-2xl shadow-2xl w-full max-w-md border-4 border-leaYellow">
        <div class="text-center mb-8">
            <img src="uploads/logo.jpeg" alt="LEA Logo" class="h-20 mx-auto mb-4 rounded-lg" onerror="this.src='https://via.placeholder.com/80x80?text=LEA'">
            <h1 class="text-3xl font-bold text-leaBlue">Admin Dashboard</h1>
            <p class="text-gray-500 mt-2">Enter your credentials to continue</p>
        </div>
        <?php if (isset($loginError)): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6 border-2 border-red-500"><?php echo htmlspecialchars($loginError); ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-semibold mb-2">Username</label>
                <input type="text" name="username" required class="form-input" placeholder="Enter username">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-2">Password</label>
                <input type="password" name="password" required class="form-input" placeholder="Enter password">
            </div>
            <button type="submit" name="admin_login" class="w-full btn-primary btn-lg">Login</button>
        </form>
        <div class="mt-6 text-center">
            <a href="index.php" class="text-leaBlue hover:text-leaYellow transition">← Back to Website</a>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Dashboard -->
<div class="flex">
    <!-- Left Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="p-6 border-b border-white/10">
            <img src="uploads/logo.jpeg" alt="LEA Logo" class="h-12 bg-white rounded-lg p-2" onerror="this.src='https://via.placeholder.com/60x60?text=LEA'">
            <h2 class="text-white text-xl font-bold mt-3">Admin Panel</h2>
            <p class="text-white/60 text-sm">Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
        </div>
        <nav class="py-4">
            <a href="?tab=home" class="sidebar-link <?php echo $currentTab === 'home' ? 'active' : ''; ?>"><i class="fas fa-home w-5"></i> Home</a>
            <a href="?tab=products" class="sidebar-link <?php echo $currentTab === 'products' ? 'active' : ''; ?>"><i class="fas fa-box w-5"></i> Products</a>
            <a href="?tab=add_product" class="sidebar-link <?php echo $currentTab === 'add_product' ? 'active' : ''; ?>"><i class="fas fa-plus-circle w-5"></i> Add Product</a>
            <a href="?tab=services" class="sidebar-link <?php echo $currentTab === 'services' ? 'active' : ''; ?>"><i class="fas fa-tools w-5"></i> Services</a>
            <a href="?tab=add_service" class="sidebar-link <?php echo $currentTab === 'add_service' ? 'active' : ''; ?>"><i class="fas fa-plus-circle w-5"></i> Add Service</a>
            <a href="?tab=categories" class="sidebar-link <?php echo $currentTab === 'categories' ? 'active' : ''; ?>"><i class="fas fa-folder w-5"></i> Categories</a>
            <a href="?tab=pending_orders" class="sidebar-link <?php echo $currentTab === 'pending_orders' ? 'active' : ''; ?>"><i class="fas fa-clock w-5"></i> Pending Orders</a>
            <a href="?tab=confirmed_orders" class="sidebar-link <?php echo $currentTab === 'confirmed_orders' ? 'active' : ''; ?>"><i class="fas fa-check-circle w-5"></i> Confirmed Orders</a>
            <a href="?tab=service_orders" class="sidebar-link <?php echo $currentTab === 'service_orders' ? 'active' : ''; ?>"><i class="fas fa-wrench w-5"></i> Service Orders</a>
            <a href="?tab=promo_codes" class="sidebar-link <?php echo $currentTab === 'promo_codes' ? 'active' : ''; ?>"><i class="fas fa-tags w-5"></i> Promo Codes</a>
            <a href="?tab=manage_vendors" class="sidebar-link <?php echo $currentTab === 'manage_vendors' ? 'active' : ''; ?>"><i class="fas fa-users w-5"></i> Manage Vendors</a>
            <a href="?tab=log" class="sidebar-link <?php echo $currentTab === 'log' ? 'active' : ''; ?>"><i class="fas fa-file-alt w-5"></i> Activity Log</a>
        </nav>
        <div class="p-6 border-t border-white/10">
            <a href="dashboard.php?logout=1" class="sidebar-link text-red-400 hover:text-red-300"><i class="fas fa-sign-out-alt w-5"></i> Logout</a>
            <a href="index.php" target="_blank" class="sidebar-link mt-2"><i class="fas fa-external-link-alt w-5"></i> View Website</a>
        </div>
    </aside>

    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn fixed top-4 left-4 z-[10000] bg-leaBlue text-white p-3 rounded-lg shadow-lg" onclick="toggleSidebar()">
        <i class="fas fa-bars text-xl"></i>
    </button>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Mobile Close Button -->
        <button class="lg:hidden fixed top-4 right-4 z-[10001] bg-red-500 text-white p-3 rounded-lg shadow-lg" onclick="toggleSidebar()" id="closeSidebar" style="display:none;">
            <i class="fas fa-times text-xl"></i>
        </button>

        <?php if (isset($error)): ?>
        <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-6 border-2 border-red-500 no-print"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- HOME TAB -->
        <?php if ($currentTab === 'home'): ?>
        <div class="space-y-8">
            <div>
                <h1 class="text-4xl font-bold text-leaBlue mb-2">Welcome Back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>! 👋</h1>
                <p class="text-gray-600">Here's what's happening with your store today.</p>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-box text-2xl text-leaBlue"></i>
                        </div>
                        <span class="text-green-600 text-sm font-semibold"><i class="fas fa-arrow-up"></i> +12%</span>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Total Products</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalProducts); ?></p>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-yellow-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-shopping-cart text-2xl text-yellow-600"></i>
                        </div>
                        <span class="text-green-600 text-sm font-semibold"><i class="fas fa-arrow-up"></i> +8%</span>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Total Orders</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalOrders); ?></p>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-orange-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-2xl text-orange-600"></i>
                        </div>
                        <span class="text-orange-600 text-sm font-semibold"><?php echo $pendingOrders; ?> pending</span>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Pending Orders</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($pendingOrders); ?></p>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-14 h-14 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-dollar-sign text-2xl text-green-600"></i>
                        </div>
                        <span class="text-green-600 text-sm font-semibold"><i class="fas fa-arrow-up"></i> +15%</span>
                    </div>
                    <h3 class="text-gray-500 text-sm font-medium mb-1">Total Revenue</h3>
                    <p class="text-3xl font-bold text-gray-800"><?php echo number_format($revenue, 2); ?> DZD</p>
                </div>
            </div>

            <!-- Quick Actions with Logout -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="?tab=add_product" class="stats-card hover:border-leaBlue transition">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-leaBlue text-white rounded-xl flex items-center justify-center">
                            <i class="fas fa-plus text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800">Add New Product</h3>
                            <p class="text-sm text-gray-500">List a new product</p>
                        </div>
                    </div>
                </a>
                <a href="?tab=pending_orders" class="stats-card hover:border-leaBlue transition">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-orange-500 text-white rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-800">Pending Orders</h3>
                            <p class="text-sm text-gray-500"><?php echo $pendingOrders; ?> orders to confirm</p>
                        </div>
                    </div>
                </a>
                <a href="dashboard.php?logout=1" class="stats-card hover:border-red-500 transition border-2 border-red-200">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-red-500 text-white rounded-xl flex items-center justify-center">
                            <i class="fas fa-sign-out-alt text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-red-600">Logout</h3>
                            <p class="text-sm text-gray-500">Sign out of dashboard</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- PRODUCTS TAB -->
        <?php if ($currentTab === 'products'): ?>
        <div class="space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-leaBlue mb-2">Products</h1>
                    <p class="text-gray-600">Manage all your products</p>
                </div>
                <a href="?tab=add_product" class="btn-primary"><i class="fas fa-plus"></i> Add Product</a>
            </div>

            <!-- Search & Filter -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="relative">
                        <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="product-search" class="form-input pl-12" placeholder="Search products..." onkeyup="filterProducts()">
                    </div>
                    <select id="category-filter" class="form-input" onchange="filterProducts()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name_en']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Products Table -->
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="products-table">
                        <?php foreach ($products as $product):
                        $discountPercent = 0;
                        if (floatval($product['discount_price']) > 0 && floatval($product['price']) > 0) {
                            $discountPercent = round(((floatval($product['price']) - floatval($product['discount_price'])) / floatval($product['price'])) * 100);
                        }
                        ?>
                        <tr data-category="<?php echo $product['category_id']; ?>" data-name="<?php echo strtolower(htmlspecialchars($product['name_en'])); ?>">
                            <td><img src="<?php echo htmlspecialchars($product['main_image_url']); ?>" class="w-16 h-16 object-cover rounded-lg border-2 border-leaBlue" onerror="this.src='https://via.placeholder.com/100'"></td>
                            <td>
                                <p class="font-semibold"><?php echo htmlspecialchars($product['name_en']); ?></p>
                                <?php if ($discountPercent > 0): ?>
                                <span class="text-xs bg-red-100 text-red-600 px-2 py-1 rounded">-<?php echo $discountPercent; ?>%</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="bg-blue-100 text-leaBlue px-3 py-1 rounded-full text-sm"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span></td>
                            <td class="font-bold text-leaBlue"><?php echo number_format(floatval($product['price']), 2); ?> DZD</td>
                            <td><span class="<?php echo intval($product['stock_quantity']) < 10 ? 'text-red-600 font-bold' : 'text-green-600'; ?>"><?php echo intval($product['stock_quantity']); ?></span></td>
                            <td>
                                <div class="flex gap-2">
                                    <button onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)" class="text-blue-500 hover:text-blue-700 p-2" title="Edit"><i class="fas fa-edit"></i></button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this product?')">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" name="delete_product" class="text-red-500 hover:text-red-700 p-2" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Edit Product Modal -->
        <div id="edit-product-modal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/60" onclick="closeEditModal()"></div>
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="bg-leaBlue text-white p-6 flex justify-between items-center">
                    <h3 class="text-xl font-bold">Edit Product</h3>
                    <button onclick="closeEditModal()" class="text-white hover:text-leaYellow"><i class="fas fa-times text-2xl"></i></button>
                </div>
                <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    <input type="hidden" name="product_id" id="edit-product-id">
                    <div class="grid grid-cols-3 gap-4">
                        <div><label class="block text-sm font-semibold mb-2">Name (English) *</label><input type="text" name="name_en" id="edit-name-en" required class="form-input"></div>
                        <div><label class="block text-sm font-semibold mb-2">Name (French)</label><input type="text" name="name_fr" id="edit-name-fr" class="form-input"></div>
                        <div><label class="block text-sm font-semibold mb-2">Name (Arabic)</label><input type="text" name="name_ar" id="edit-name-ar" class="form-input"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div><label class="block text-sm font-semibold mb-2">Price (DZD) *</label><input type="number" name="price" id="edit-price" step="0.01" min="0" required class="form-input"></div>
                        <div><label class="block text-sm font-semibold mb-2">Category *</label><select name="category_id" id="edit-category" required class="form-input">
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name_en']); ?></option>
                            <?php endforeach; ?>
                        </select></div>
                        <div><label class="block text-sm font-semibold mb-2">Stock *</label><input type="number" name="stock_quantity" id="edit-stock" min="0" required class="form-input"></div>
                    </div>
                    <div><label class="block text-sm font-semibold mb-2">Description</label><textarea name="description_en" id="edit-description" rows="3" class="form-input"></textarea></div>
                    <div><label class="block text-sm font-semibold mb-2">New Image (optional)</label><input type="file" name="main_image" accept="image/*" class="form-input"></div>
                    <div class="flex gap-4 pt-4">
                        <button type="submit" name="edit_product" class="btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                        <button type="button" onclick="closeEditModal()" class="btn-secondary"><i class="fas fa-times"></i> Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- ADD PRODUCT TAB -->
        <?php if ($currentTab === 'add_product'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Add New Product</h1>
                <p class="text-gray-600">Fill in the details below to add a new product</p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-xl shadow-sm border border-gray-200 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (English) *</label>
                        <input type="text" name="name_en" required class="form-input" placeholder="Product name in English">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (French)</label>
                        <input type="text" name="name_fr" class="form-input" placeholder="Product name in French">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (Arabic)</label>
                        <input type="text" name="name_ar" class="form-input" placeholder="Product name in Arabic">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Price (DZD) *</label>
                        <input type="number" name="price" step="0.01" min="0" required class="form-input" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Category *</label>
                        <select name="category_id" required class="form-input">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name_en']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Stock Quantity *</label>
                        <input type="number" name="stock_quantity" min="0" value="100" required class="form-input">
                    </div>
                </div>

                <!-- Discount Section -->
                <div class="bg-red-50 p-6 rounded-xl border-2 border-red-200">
                    <h3 class="font-bold text-red-700 mb-4"><i class="fas fa-percent"></i> Quantity Discount</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-semibold mb-2">Discount %</label>
                            <select name="discount_percent" id="discount-percent" class="form-input" onchange="calculateDiscount()">
                                <option value="0">No Discount</option>
                                <?php for($i=5;$i<=50;$i+=5): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?>%</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Min Quantity</label>
                            <input type="number" name="discount_quantity" id="discount-quantity" min="2" value="5" class="form-input" onchange="calculateDiscount()">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">Discounted Price</label>
                            <input type="text" id="discount-price-display" class="form-input bg-gray-100" readonly>
                        </div>
                    </div>
                </div>

                <!-- Images -->
                <div>
                    <label class="block text-sm font-semibold mb-2">Main Image *</label>
                    <div class="border-2 border-dashed border-leaBlue rounded-xl p-8 text-center">
                        <input type="file" name="main_image" id="main_image" accept="image/*" required onchange="previewImage(this,'main-preview')" class="hidden">
                        <label for="main_image" class="cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-4xl text-leaBlue mb-3"></i>
                            <p class="text-gray-600">Click to upload main image</p>
                            <p class="text-xs text-gray-400">JPEG, PNG, GIF, WebP - Max 5MB</p>
                        </label>
                        <div id="main-preview" class="flex gap-4 mt-4 justify-center"></div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Additional Images (Optional, Max 5)</label>
                    <div class="border-2 border-dashed border-leaBlue rounded-xl p-8 text-center">
                        <input type="file" name="additional_images[]" id="additional_images" accept="image/*" multiple onchange="previewImages(this)" class="hidden">
                        <label for="additional_images" class="cursor-pointer">
                            <i class="fas fa-images text-4xl text-leaBlue mb-3"></i>
                            <p class="text-gray-600">Click to upload additional images</p>
                            <p class="text-xs text-gray-400">Select multiple files - Max 5 images</p>
                        </label>
                        <div id="additional-preview" class="flex gap-4 mt-4 justify-center flex-wrap"></div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Description</label>
                    <textarea name="description_en" rows="4" class="form-input" placeholder="Product description..."></textarea>
                </div>

                <div class="flex gap-4 pt-4">
                    <button type="submit" name="add_product" class="btn-primary"><i class="fas fa-plus"></i> Add Product</button>
                    <button type="reset" class="btn-secondary"><i class="fas fa-undo"></i> Reset</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- SERVICES TAB -->
        <?php if ($currentTab === 'services'): ?>
        <div class="space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-leaBlue mb-2">Services</h1>
                    <p class="text-gray-600">Manage all your services</p>
                </div>
                <a href="?tab=add_service" class="btn-primary"><i class="fas fa-plus"></i> Add Service</a>
            </div>

            <!-- Search -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <div class="relative">
                    <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="service-search" class="form-input pl-12" placeholder="Search services..." onkeyup="filterServices()">
                </div>
            </div>

            <!-- Services Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($services as $service): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition" data-name="<?php echo strtolower(htmlspecialchars($service['name_en'])); ?>">
                    <img src="<?php echo htmlspecialchars($service['main_image_url']); ?>" class="w-full h-48 object-cover" onerror="this.src='https://via.placeholder.com/400x200'">
                    <div class="p-6">
                        <h3 class="font-bold text-lg mb-2"><?php echo htmlspecialchars($service['name_en']); ?></h3>
                        <p class="text-leaBlue font-bold text-xl mb-3"><?php echo number_format(floatval($service['price']), 2); ?> DZD</p>
                        <div class="flex gap-2">
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this service?')">
                                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                <button type="submit" name="delete_service" class="btn-danger text-sm"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ADD SERVICE TAB - FIXED UPLOAD -->
        <?php if ($currentTab === 'add_service'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Add New Service</h1>
                <p class="text-gray-600">Fill in the details below to add a new service</p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-xl shadow-sm border border-gray-200 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (English) *</label>
                        <input type="text" name="name_en" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (French)</label>
                        <input type="text" name="name_fr" class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (Arabic)</label>
                        <input type="text" name="name_ar" class="form-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Price (DZD) *</label>
                        <input type="number" name="price" step="0.01" min="0" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Locations (Press Enter to add)</label>
                        <input type="text" id="location-input" class="form-input" placeholder="Type location and press Enter">
                        <div id="locations-container" class="tag-container"></div>
                        <input type="hidden" name="locations[]" id="locations-hidden">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Main Image *</label>
                    <div class="border-2 border-dashed border-leaBlue rounded-xl p-8 text-center">
                        <input type="file" name="main_image" id="service-main-image" accept="image/*" required onchange="previewImage(this,'service-main-preview')" class="hidden">
                        <label for="service-main-image" class="cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-4xl text-leaBlue mb-3"></i>
                            <p class="text-gray-600">Click to upload main image</p>
                        </label>
                        <div id="service-main-preview" class="flex gap-4 mt-4 justify-center"></div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Additional Images (Optional, Max 5)</label>
                    <div class="border-2 border-dashed border-leaBlue rounded-xl p-8 text-center">
                        <input type="file" name="additional_images[]" id="service-additional-images" accept="image/*" multiple onchange="previewImages(this)" class="hidden">
                        <label for="service-additional-images" class="cursor-pointer">
                            <i class="fas fa-images text-4xl text-leaBlue mb-3"></i>
                            <p class="text-gray-600">Click to upload additional images</p>
                        </label>
                        <div id="service-additional-preview" class="flex gap-4 mt-4 justify-center flex-wrap"></div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Description</label>
                    <textarea name="description_en" rows="4" class="form-input"></textarea>
                </div>

                <div class="flex gap-4 pt-4">
                    <button type="submit" name="add_service" class="btn-primary"><i class="fas fa-plus"></i> Add Service</button>
                    <button type="reset" class="btn-secondary"><i class="fas fa-undo"></i> Reset</button>
                </div>
            </form>
        </div>

        <script>
        // Location Tags
        const locationInput = document.getElementById('location-input');
        const locationsContainer = document.getElementById('locations-container');
        const locationsHidden = document.getElementById('locations-hidden');
        let locations = [];

        locationInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const value = this.value.trim();
                if (value && !locations.includes(value)) {
                    locations.push(value);
                    renderLocations();
                }
                this.value = '';
            }
        });

        function renderLocations() {
            locationsContainer.innerHTML = locations.map((loc, i) => `
                <div class="tag">
                    ${loc}
                    <button type="button" onclick="removeLocation(${i})"><i class="fas fa-times"></i></button>
                </div>
            `).join('');
            locationsHidden.value = JSON.stringify(locations);
        }

        function removeLocation(index) {
            locations.splice(index, 1);
            renderLocations();
        }

        // Preview single image
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            preview.innerHTML = '';
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="'+e.target.result+'" class="w-32 h-32 object-cover rounded-lg border-2 border-leaBlue">';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Preview multiple images
        function previewImages(input) {
            const preview = document.getElementById('service-additional-preview');
            preview.innerHTML = '';
            if (input.files) {
                const maxFiles = Math.min(input.files.length, 5);
                for (let i = 0; i < maxFiles; i++) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'w-24 h-24 object-cover rounded-lg border-2 border-leaBlue';
                        preview.appendChild(img);
                    };
                    reader.readAsDataURL(input.files[i]);
                }
            }
        }
        </script>
        <?php endif; ?>

        <!-- CATEGORIES TAB -->
        <?php if ($currentTab === 'categories'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Categories</h1>
                <p class="text-gray-600">Manage product categories</p>
            </div>

            <!-- Add Category -->
            <form method="POST" class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h3 class="font-bold text-lg mb-4">Add New Category</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (English) *</label>
                        <input type="text" name="name_en" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (French) *</label>
                        <input type="text" name="name_fr" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (Arabic) *</label>
                        <input type="text" name="name_ar" required class="form-input">
                    </div>
                </div>
                <button type="submit" name="add_category" class="btn-primary mt-4"><i class="fas fa-plus"></i> Add Category</button>
            </form>

            <!-- Categories List -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>English</th>
                            <th>French</th>
                            <th>Arabic</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td><?php echo htmlspecialchars($cat['name_en']); ?></td>
                            <td><?php echo htmlspecialchars($cat['name_fr']); ?></td>
                            <td><?php echo htmlspecialchars($cat['name_ar']); ?></td>
                            <td>
                                <div class="flex gap-2">
                                    <button onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)" class="text-blue-500 hover:text-blue-700 p-2"><i class="fas fa-edit"></i></button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this category?')">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" name="delete_category" class="text-red-500 hover:text-red-700 p-2"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Edit Category Modal -->
        <div id="edit-category-modal" class="fixed inset-0 z-[9999] hidden">
            <div class="absolute inset-0 bg-black/60" onclick="closeCategoryModal()"></div>
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white rounded-2xl shadow-2xl w-full max-w-lg">
                <div class="bg-leaBlue text-white p-6 flex justify-between items-center">
                    <h3 class="text-xl font-bold">Edit Category</h3>
                    <button onclick="closeCategoryModal()" class="text-white hover:text-leaYellow"><i class="fas fa-times text-2xl"></i></button>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="category_id" id="edit-category-id">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (English) *</label>
                        <input type="text" name="name_en" id="edit-cat-name-en" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (French) *</label>
                        <input type="text" name="name_fr" id="edit-cat-name-fr" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Name (Arabic) *</label>
                        <input type="text" name="name_ar" id="edit-cat-name-ar" required class="form-input">
                    </div>
                    <div class="flex gap-4 pt-4">
                        <button type="submit" name="edit_category" class="btn-primary"><i class="fas fa-save"></i> Save</button>
                        <button type="button" onclick="closeCategoryModal()" class="btn-secondary"><i class="fas fa-times"></i> Cancel</button>
                    </div>
                </form>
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

            <!-- Date Filter & Print -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 no-print">
                <div class="flex flex-wrap gap-4 items-end">
                    <div>
                        <label class="block text-sm font-semibold mb-2">From Date</label>
                        <input type="date" id="date-from" class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">To Date</label>
                        <input type="date" id="date-to" class="form-input">
                    </div>
                    <button onclick="printOrders('pending')" class="btn-primary"><i class="fas fa-print"></i> Print Selected</button>
                </div>
            </div>

            <!-- Orders List -->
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
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 order-card" data-date="<?php echo date('Y-m-d', strtotime($order['created_at'])); ?>">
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
                        <div class="flex gap-2 no-print">
                            <form method="POST" class="inline">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="from_tab" value="pending_orders">
                                <button type="submit" name="confirm_order" class="btn-success"><i class="fas fa-check"></i> Confirm</button>
                            </form>
                            <a href="print_order.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn-secondary"><i class="fas fa-print"></i> Print</a>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this order?')">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="from_tab" value="pending_orders">
                                <button type="submit" name="delete_order" class="btn-danger"><i class="fas fa-trash"></i> Delete</button>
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

            <!-- Date Filter, Print & Revenue -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 no-print">
                <div class="flex flex-wrap gap-4 items-end justify-between">
                    <div class="flex flex-wrap gap-4">
                        <div>
                            <label class="block text-sm font-semibold mb-2">From Date</label>
                            <input type="date" id="confirmed-date-from" class="form-input" onchange="calculateRevenue()">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-2">To Date</label>
                            <input type="date" id="confirmed-date-to" class="form-input" onchange="calculateRevenue()">
                        </div>
                        <button onclick="printOrders('confirmed')" class="btn-primary"><i class="fas fa-print"></i> Print Selected</button>
                    </div>
                    <div class="bg-green-50 px-6 py-4 rounded-xl border-2 border-green-500">
                        <p class="text-sm text-green-600 font-semibold">Selected Revenue</p>
                        <p class="text-2xl font-bold text-green-700" id="selected-revenue">0.00 DZD</p>
                    </div>
                </div>
            </div>

            <!-- Orders List -->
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
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 order-card" data-date="<?php echo date('Y-m-d', strtotime($order['created_at'])); ?>" data-amount="<?php echo floatval($order['total_amount']); ?>">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-leaBlue">Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                            <p class="text-gray-500 text-sm"><?php echo date('M d, Y - h:i A', strtotime($order['created_at'])); ?></p>
                            <?php if (!empty($order['confirmed_at'])): ?>
                            <p class="text-xs text-green-600">Confirmed: <?php echo date('M d, Y - h:i A', strtotime($order['confirmed_at'])); ?></p>
                            <?php endif; ?>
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
                        <div class="flex gap-2 no-print">
                            <a href="print_order.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn-secondary"><i class="fas fa-print"></i> Print</a>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this order?')">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="from_tab" value="confirmed_orders">
                                <button type="submit" name="delete_order" class="btn-danger"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <script>
        function calculateRevenue() {
            const fromDate = document.getElementById('confirmed-date-from').value;
            const toDate = document.getElementById('confirmed-date-to').value;
            let total = 0;
            document.querySelectorAll('.order-card').forEach(card => {
                const cardDate = card.dataset.date;
                if ((!fromDate || cardDate >= fromDate) && (!toDate || cardDate <= toDate)) {
                    total += parseFloat(card.dataset.amount);
                }
            });
            document.getElementById('selected-revenue').textContent = total.toFixed(2) + ' DZD';
        }
        </script>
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
                        <?php if ($order['status'] === 'unconfirmed'): ?>
                        <div class="flex gap-2">
                            <form method="POST" class="inline">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" name="confirm_order" class="btn-success"><i class="fas fa-check"></i> Confirm</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- PROMO CODES TAB -->
        <?php if ($currentTab === 'promo_codes'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Promo Codes</h1>
                <p class="text-gray-600">Manage discount codes</p>
            </div>

            <!-- Add Promo Code -->
            <form method="POST" class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h3 class="font-bold text-lg mb-4">Add New Promo Code</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-2">Code *</label>
                        <input type="text" name="code" required class="form-input" placeholder="e.g., WELCOME10">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Discount % *</label>
                        <input type="number" name="discount_percent" min="1" max="100" required class="form-input" placeholder="10">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Min Order (DZD)</label>
                        <input type="number" name="min_order_amount" min="0" step="0.01" class="form-input" placeholder="5000">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Max Uses</label>
                        <input type="number" name="max_uses" min="1" class="form-input" placeholder="100">
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-semibold mb-2">Expires At</label>
                    <input type="datetime-local" name="expires_at" class="form-input">
                </div>
                <button type="submit" name="add_promo_code" class="btn-primary mt-4"><i class="fas fa-plus"></i> Add Promo Code</button>
            </form>

            <!-- Promo Codes List -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Min Order</th>
                            <th>Uses</th>
                            <th>Expires</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($promoCodes as $promo):
                        $isExpired = $promo['expires_at'] && strtotime($promo['expires_at']) < time();
                        $isActive = $promo['is_active'] && !$isExpired;
                        ?>
                        <tr>
                            <td><span class="font-bold text-leaBlue"><?php echo htmlspecialchars($promo['code']); ?></span></td>
                            <td><span class="bg-red-100 text-red-600 px-3 py-1 rounded-full text-sm font-semibold">-<?php echo $promo['discount_percent']; ?>%</span></td>
                            <td><?php echo number_format(floatval($promo['min_order_amount']), 2); ?> DZD</td>
                            <td><?php echo $promo['used_count']; ?><?php if ($promo['max_uses']): ?> / <?php echo $promo['max_uses']; ?><?php endif; ?></td>
                            <td><?php if ($promo['expires_at']): echo date('M d, Y H:i', strtotime($promo['expires_at'])); if ($isExpired): ?><span class="text-red-600 font-bold ml-2">(Expired)</span><?php endif; ?><?php else: ?>Never<?php endif; ?></td>
                            <td><span class="<?php echo $isActive ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?> px-3 py-1 rounded-full text-sm font-semibold"><?php echo $isActive ? 'Active' : 'Inactive'; ?></span></td>
                            <td>
                                <div class="flex gap-2">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="promo_id" value="<?php echo $promo['id']; ?>">
                                        <button type="submit" name="toggle_promo_status" class="text-blue-500 hover:text-blue-700 p-2" title="Toggle Status"><i class="fas fa-toggle-<?php echo $isActive ? 'on' : 'off'; ?>"></i></button>
                                    </form>
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this promo code?')">
                                        <input type="hidden" name="promo_id" value="<?php echo $promo['id']; ?>">
                                        <button type="submit" name="delete_promo_code" class="text-red-500 hover:text-red-700 p-2"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- MANAGE VENDORS TAB -->
        <?php if ($currentTab === 'manage_vendors'): ?>
        <div class="space-y-6">
            <div>
                <h1 class="text-3xl font-bold text-leaBlue mb-2">Manage Vendors</h1>
                <p class="text-gray-600">Manage vendor accounts</p>
            </div>

            <!-- Add Vendor -->
            <form method="POST" class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h3 class="font-bold text-lg mb-4">Add New Vendor</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-2">First Name *</label>
                        <input type="text" name="first_name" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Last Name *</label>
                        <input type="text" name="last_name" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Phone *</label>
                        <input type="text" name="phone" required class="form-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-2">Email *</label>
                        <input type="email" name="email" required class="form-input">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold mb-2">Password *</label>
                        <input type="password" name="password" required class="form-input">
                    </div>
                </div>
                <button type="submit" name="add_vendor" class="btn-primary mt-4"><i class="fas fa-user-plus"></i> Add Vendor</button>
            </form>

            <!-- Vendors List -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Orders Confirmed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendors as $vendor): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($vendor['first_name'] . ' ' . $vendor['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($vendor['email']); ?></td>
                            <td><?php echo htmlspecialchars($vendor['phone']); ?></td>
                            <td><span class="bg-blue-100 text-leaBlue px-3 py-1 rounded-full text-sm font-semibold"><?php echo $vendor['orders_confirmed']; ?></span></td>
                            <td>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this vendor?')">
                                    <input type="hidden" name="vendor_id" value="<?php echo $vendor['id']; ?>">
                                    <button type="submit" name="delete_vendor" class="text-red-500 hover:text-red-700 p-2"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ACTIVITY LOG TAB -->
        <?php if ($currentTab === 'log'): ?>
        <div class="space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-leaBlue mb-2">Activity Log</h1>
                    <p class="text-gray-600">Dashboard activity (resets monthly)</p>
                </div>
                <button onclick="copyLog()" class="btn-secondary"><i class="fas fa-copy"></i> Copy Log</button>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div id="activity-log-content" class="p-6 font-mono text-sm bg-gray-900 text-green-400 max-h-[600px] overflow-y-auto">
                    <?php foreach ($activityLog as $log): ?>
                    <div class="mb-2">
                        <span class="text-gray-500">[<?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?>]</span>
                        <span class="text-leaYellow"><?php echo htmlspecialchars($log['user']); ?></span>
                        <span class="text-gray-400">@<?php echo htmlspecialchars($log['ip_address']); ?></span>
                        <span class="text-green-400"><?php echo htmlspecialchars($log['action']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <script>
        function copyLog() {
            const content = document.getElementById('activity-log-content').innerText;
            navigator.clipboard.writeText(content).then(() => {
                alert('Log copied to clipboard!');
            });
        }
        </script>
        <?php endif; ?>

    </main>
</div>

<!-- JavaScript -->
<script>
// Sidebar Toggle (Mobile)
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const closeBtn = document.getElementById('closeSidebar');
    sidebar.classList.toggle('open');
    closeBtn.style.display = sidebar.classList.contains('open') ? 'flex' : 'none';
}

// Filter Products
function filterProducts() {
    const search = document.getElementById('product-search').value.toLowerCase();
    const category = document.getElementById('category-filter').value;
    document.querySelectorAll('#products-table tr').forEach(row => {
        const name = row.dataset.name;
        const cat = row.dataset.category;
        const matchSearch = !search || name.includes(search);
        const matchCategory = !category || cat === category;
        row.style.display = matchSearch && matchCategory ? '' : 'none';
    });
}

// Filter Services
function filterServices() {
    const search = document.getElementById('service-search').value.toLowerCase();
    document.querySelectorAll('.grid .bg-white').forEach(card => {
        const name = card.dataset.name;
        card.style.display = !search || name.includes(search) ? '' : 'none';
    });
}

// Edit Product
function editProduct(product) {
    document.getElementById('edit-product-id').value = product.id;
    document.getElementById('edit-name-en').value = product.name_en;
    document.getElementById('edit-name-fr').value = product.name_fr || '';
    document.getElementById('edit-name-ar').value = product.name_ar || '';
    document.getElementById('edit-price').value = product.price;
    document.getElementById('edit-category').value = product.category_id;
    document.getElementById('edit-stock').value = product.stock_quantity;
    document.getElementById('edit-description').value = product.description_en || '';
    document.getElementById('edit-product-modal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('edit-product-modal').classList.add('hidden');
}

// Edit Category
function editCategory(category) {
    document.getElementById('edit-category-id').value = category.id;
    document.getElementById('edit-cat-name-en').value = category.name_en;
    document.getElementById('edit-cat-name-fr').value = category.name_fr;
    document.getElementById('edit-cat-name-ar').value = category.name_ar;
    document.getElementById('edit-category-modal').classList.remove('hidden');
}

function closeCategoryModal() {
    document.getElementById('edit-category-modal').classList.add('hidden');
}

// Calculate Discount
function calculateDiscount() {
    const price = parseFloat(document.querySelector('input[name="price"]')?.value) || 0;
    const percent = parseInt(document.getElementById('discount-percent')?.value) || 0;
    const qty = parseInt(document.getElementById('discount-quantity')?.value) || 0;
    const display = document.getElementById('discount-price-display');
    if (percent > 0 && price > 0) {
        const discounted = price * (1 - (percent / 100));
        display.value = discounted.toFixed(2) + ' DZD (on ' + qty + '+ items)';
    } else {
        display.value = 'No discount';
    }
}

// Preview Image
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    preview.innerHTML = '';
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = '<img src="'+e.target.result+'" class="w-32 h-32 object-cover rounded-lg border-2 border-leaBlue">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Preview Multiple Images
function previewImages(input) {
    const preview = document.getElementById('additional-preview') || document.getElementById('service-additional-preview');
    preview.innerHTML = '';
    if (input.files) {
        const maxFiles = Math.min(input.files.length, 5);
        for (let i = 0; i < maxFiles; i++) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'w-24 h-24 object-cover rounded-lg border-2 border-leaBlue';
                preview.appendChild(img);
            };
            reader.readAsDataURL(input.files[i]);
        }
    }
}

// Print Orders
function printOrders(type) {
    const fromDate = document.getElementById(type === 'pending' ? 'date-from' : 'confirmed-date-from').value;
    const toDate = document.getElementById(type === 'pending' ? 'date-to' : 'confirmed-date-to').value;
    let url = 'print_all_orders.php?status=' + (type === 'pending' ? 'unconfirmed' : 'confirmed');
    if (fromDate) url += '&from=' + fromDate;
    if (toDate) url += '&to=' + toDate;
    window.open(url, '_blank');
}
</script>
<?php endif; ?>
</body>
</html>