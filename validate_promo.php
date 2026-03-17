<?php
/**
 * validate_promo.php - AJAX endpoint for promo code validation
 */
require_once 'config.php';

header('Content-Type: application/json');

// Get POST data
$code = isset($_POST['code']) ? strtoupper(trim($_POST['code'])) : '';
$subtotal = isset($_POST['subtotal']) ? floatval($_POST['subtotal']) : 0;

// Validate input
if (empty($code)) {
    echo json_encode(['valid' => false, 'error' => 'Please enter a promo code']);
    exit;
}

if ($subtotal <= 0) {
    echo json_encode(['valid' => false, 'error' => 'Invalid order amount']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['valid' => false, 'error' => 'Database connection failed']);
    exit;
}

// Validate promo code
$result = validatePromoCode($code, $subtotal);

// Return JSON response
echo json_encode($result);
?>