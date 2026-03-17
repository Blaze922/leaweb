<?php
/**
 * product.php - Landing Page Router
 * Access via: /product/{ID} or /p/{ID}
 */

require_once 'config.php';

// Get product ID from URL
$productId = intval($_GET['id'] ?? 0);

if ($productId <= 0) {
    header("HTTP/1.0 404 Not Found");
    die("Product not found");
}

// Path to landing page (stored in /products/ folder)
$landingPath = __DIR__ . "/products/{$productId}.php";

// Check if landing page exists
if (file_exists($landingPath)) {
    include $landingPath;
    exit;
}

// Auto-generate if missing
if (file_exists('generate_landing.php')) {
    include_once 'generate_landing.php';
    if (function_exists('generateLandingPage')) {
        $conn = getDBConnection();
        if ($conn && generateLandingPage($productId, $conn)) {
            if (file_exists($landingPath)) {
                include $landingPath;
                exit;
            }
        }
    }
}

// If still not found
header("HTTP/1.0 404 Not Found");
die("Landing page not found. Product may not exist.");
?>