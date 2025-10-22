<?php
/**
 * Test addOrder function directly without HTTP
 * This bypasses URL/routing issues and tests the actual controller logic
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

// Mock request data
$testData = [
    'api_key' => '0JcnVvczdBJhZGzIV4qo',
    'customer_code' => 'SAVANA',
    'order_number' => 'TEST_' . time(),
    'awb' => '',
    'payment_mode' => 'Prepaid',
    'cod_amount' => 0,
    'content_description' => 'Test Product',
    'consignee_name' => 'Test Customer',
    'consignee_address_line_1' => '123 Test Address',
    'consignee_address_line_2' => 'Test Landmark',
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

echo "=== Testing addOrder Function Directly ===\n\n";
echo "Test Order Number: " . $testData['order_number'] . "\n\n";

try {
    // Create a mock request
    $request = \Illuminate\Http\Request::create('/api/addorder', 'POST', $testData);

    // Instantiate the controller with Response dependency
    $response = app('EllipseSynergie\ApiResponse\Contracts\Response');
    $controller = new \App\Http\Controllers\WebserviceController($response);

    // Call addOrder method
    echo "Calling addOrder method...\n";
    $response = $controller->addOrder($request);

    echo "Response received:\n";
    echo "Status Code: " . $response->getStatusCode() . "\n";
    echo "Content:\n";
    echo $response->getContent() . "\n\n";

    // Check if order was created
    $orderCheck = \App\Order::where('order_number', $testData['order_number'])->first();
    if ($orderCheck) {
        echo "✅ SUCCESS: Order was created in database!\n";
        echo "Order ID: " . $orderCheck->id . "\n";
        echo "AWB: " . $orderCheck->awb . "\n";
        echo "Status: " . $orderCheck->current_status . "\n";
        echo "Push Status: " . $orderCheck->push_status . "\n";
    } else {
        echo "⚠️  Order was not found in database\n";
    }

} catch (\Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== Test Complete ===\n";
