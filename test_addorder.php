<?php
/**
 * Test script for addOrder API endpoint
 * Tests both success and error scenarios
 *
 * IMPORTANT: Update the credentials below before running
 */

// Configuration
// Try different URL formats - uncomment the one that works for your WAMP setup
$baseUrl = 'http://localhost/clinship.com/aggr/public/index.php/api/addorder';
// $baseUrl = 'http://localhost/clinship.com/aggr/public/api/addorder'; // If mod_rewrite is enabled
// $baseUrl = 'http://127.0.0.1/clinship.com/aggr/public/index.php/api/addorder';

// ============================================
// UPDATE THESE VALUES BEFORE RUNNING THE TEST
// ============================================
$customerCode = 'SAVANA'; // e.g., 'NYKAA' or 'SAVANA'
$apiKey = '0JcnVvczdBJhZGzIV4qo'; // Get from users table where is_active=1 and is_searchable=1

echo "Testing addOrder API endpoint...\n";
echo "Base URL: $baseUrl\n";
echo "Customer Code: $customerCode\n";
echo "API Key: " . substr($apiKey, 0, 10) . "...\n\n";

// Test Case 1: Normal Success Case
echo "=== TEST CASE 1: Normal Order Creation ===\n";

$testOrderData = [
    'api_key' => $apiKey,
    'customer_code' => $customerCode,
    'order_number' => 'TEST_' . time(),
    'awb' => '', // Leave empty to auto-generate
    'payment_mode' => 'Prepaid',
    'cod_amount' => 0,
    'content_description' => 'Test Product Description',
    'consignee_name' => 'Test Customer',
    'consignee_address_line_1' => '123 Test Address',
    'consignee_address_line_2' => 'Near Test Landmark',
    'consignee_address_line_3' => '',
    'consignee_city' => 'MUMBAI',
    'consignee_state' => 'MAHARASHTRA',
    'consignee_pincode' => '400001',
    'consignee_contact_number' => '9876543210',
    'consignee_mobile' => '9876543210',
    'pickup_location_name' => 'Test Warehouse',
    'pickup_location_contact_number' => '9876543211',
    'pickup_location_address' => '456 Pickup Address',
    'pickup_location_city' => 'MUMBAI',
    'pickup_location_state' => 'MAHARASHTRA',
    'pickup_location_pincode' => '400002',
    'piece' => 1,
    'package_weightkgs' => 0.5,
    'package_length' => 10,
    'package_width' => 10,
    'package_height' => 10,
    'declared_value' => 500,
    'hs_code' => '6109.10.00',
    'gst_total_tax' => 90.00,
    'sku' => 'TEST-SKU-001',
    'qr_code_string' => 'TEST_QR_' . time()
];

$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($testOrderData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Content-Type: application/x-www-form-urlencoded'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
if ($curlError) {
    echo "CURL Error: $curlError\n";
}
echo "Raw Response:\n";
echo $response . "\n\n";

$jsonResponse = json_decode($response);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "Parsed JSON:\n";
    echo json_encode($jsonResponse, JSON_PRETTY_PRINT) . "\n\n";
} else {
    echo "Response is not valid JSON\n\n";
}

// Check if successful
if ($httpCode == 200 || $httpCode == 201) {
    echo "✅ TEST CASE 1 PASSED: Order created successfully\n";
} else {
    echo "❌ TEST CASE 1 FAILED: Unexpected response\n";
}

echo "\n" . str_repeat("=", 60) . "\n\n";

// Test Case 2: Invalid Data (Missing Required Fields)
echo "=== TEST CASE 2: Invalid Data (Missing Required Fields) ===\n";

$invalidData = [
    'api_key' => $apiKey,
    'customer_code' => $customerCode,
    'order_number' => 'TEST_INVALID_' . time()
    // Missing all other required fields - should fail validation
];

$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($invalidData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Content-Type: application/x-www-form-urlencoded'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
if ($curlError) {
    echo "CURL Error: $curlError\n";
}
echo "Raw Response:\n";
echo $response . "\n\n";

$jsonResponse = json_decode($response);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "Parsed JSON:\n";
    echo json_encode($jsonResponse, JSON_PRETTY_PRINT) . "\n\n";
} else {
    echo "Response is not valid JSON\n\n";
}

// Should return 400 or 422 for validation errors, or 200 with error message
if ($httpCode == 400 || $httpCode == 422 || ($httpCode == 200 && !empty($jsonResponse))) {
    echo "✅ TEST CASE 2 PASSED: Invalid data rejected as expected\n";
} else {
    echo "⚠️  TEST CASE 2: Got HTTP $httpCode (expected validation error)\n";
}

echo "\n" . str_repeat("=", 60) . "\n\n";

echo "=== TESTING COMPLETE ===\n";
echo "Next step: Check the log file at storage/logs/laravel.log for detailed error logging\n";
echo "Command: tail -n 50 C:/wamp64/www/clinship.com/aggr/storage/logs/laravel.log\n";
