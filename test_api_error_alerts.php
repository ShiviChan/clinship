<?php
/**
 * Test API Error Alert System
 * This script tests the email notification system for API errors
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Services\ApiErrorAlertService;
use Illuminate\Support\Facades\Log;

echo "=== Testing API Error Alert System ===\n\n";

try {
    echo "📧 Testing email configuration and stakeholder notification...\n";
    
    // Test 1: Send a basic test alert
    echo "\n1. Sending test alert to verify email system...\n";
    $result = ApiErrorAlertService::sendTestAlert();
    
    if ($result) {
        echo "✅ Test alert sent successfully!\n";
        echo "📬 Check stakeholder inboxes for the test email.\n";
    } else {
        echo "❌ Test alert failed to send.\n";
        echo "🔍 Check the application logs for details.\n";
    }
    
    // Test 2: Simulate an external API error
    echo "\n2. Simulating external API error notification...\n";
    
    $simulatedError = [
        'api_name' => 'Amazon Shipping API (Simulated)',
        'timestamp' => date('Y-m-d H:i:s'),
        'error_message' => 'Connection timeout: Unable to reach Amazon Shipping API endpoint',
        'customer_code' => 'SAVANA',
        'order_number' => 'SIMULATE_ERROR_' . time(),
        'awb_number' => 'SIM_AWB_' . time(),
        'api_url' => 'https://sellingpartnerapi-eu.amazon.com/shipping/v2/oneClickShipment',
        'http_status' => 503,
        'http_method' => 'POST',
        'error_type' => 'Simulated External API Error',
        'request_payload' => [
            'requestToken' => 'test_token_' . time(),
            'shipTo' => [
                'name' => 'Test Customer',
                'addressLine1' => 'Test Address'
            ]
        ],
        'response_body' => [
            'error' => 'Service Unavailable',
            'message' => 'The service is temporarily unavailable. Please try again later.'
        ],
        'retries_attempted' => 3
    ];
    
    $result2 = ApiErrorAlertService::sendErrorAlert($simulatedError);
    
    if ($result2) {
        echo "✅ Simulated API error alert sent successfully!\n";
        echo "📬 Check stakeholder inboxes for the API error notification.\n";
    } else {
        echo "❌ Simulated API error alert failed to send.\n";
        echo "🔍 Check the application logs for details.\n";
    }
    
    // Test 3: Test exception formatting
    echo "\n3. Testing exception data formatting...\n";
    
    try {
        // Simulate an exception
        throw new \Exception('This is a simulated exception for testing');
    } catch (\Exception $e) {
        $formattedData = ApiErrorAlertService::formatExceptionData($e, [
            'api_name' => 'Test Exception Handler',
            'customer_code' => 'TEST',
            'order_number' => 'TEST_EXCEPTION_' . time()
        ]);
        
        echo "✅ Exception data formatted successfully!\n";
        echo "📋 Formatted data keys: " . implode(', ', array_keys($formattedData)) . "\n";
    }
    
    echo "\n=== Test Summary ===\n";
    echo "✅ Email system: " . ($result ? "WORKING" : "FAILED") . "\n";
    echo "✅ Error alerts: " . ($result2 ? "WORKING" : "FAILED") . "\n";
    echo "✅ Exception formatting: WORKING\n";
    
    echo "\n📧 Stakeholder email list:\n";
    $stakeholders = [
        'it@asnmcare.com',
        'vikas.sharma@asnmcare.com', 
        'rahul.yadav@asnmcare.com',
        'kam@asnmcare.com',
        'riteshsr@asnmcare.com',
        'shivichan95@gmail.com'
    ];
    
    foreach ($stakeholders as $email) {
        echo "  📩 {$email}\n";
    }
    
    echo "\n🔧 Next Steps:\n";
    echo "1. Check all stakeholder email inboxes for test alerts\n";
    echo "2. Verify email formatting and content\n";
    echo "3. Test with actual API failure scenarios\n";
    echo "4. Monitor application logs for any email sending issues\n";
    
    echo "\n📝 Log file location: storage/logs/laravel.log\n";
    echo "🎯 Search logs for: 'API error alert' or 'ApiErrorAlertService'\n";

} catch (\Exception $e) {
    echo "❌ Test failed with error: " . $e->getMessage() . "\n";
    echo "🔍 Exception details:\n";
    echo $e->getTraceAsString() . "\n";
    
    Log::error('API Error Alert Test Failed', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

echo "\n=== Test Complete ===\n";