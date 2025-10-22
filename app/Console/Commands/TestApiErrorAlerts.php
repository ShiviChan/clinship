<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ApiErrorAlertService;
use Illuminate\Support\Facades\Log;

class TestApiErrorAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'alerts:test-api-errors {--type=all : Type of test to run (all, basic, simulation, exception)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the API error alert notification system';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $testType = $this->option('type');
        
        $this->info('🚨 Testing API Error Alert System');
        $this->info('=====================================');
        
        switch ($testType) {
            case 'basic':
                return $this->testBasicAlert();
            case 'simulation':
                return $this->testSimulatedError();
            case 'exception':
                return $this->testExceptionFormatting();
            case 'all':
            default:
                $this->testBasicAlert();
                $this->testSimulatedError();
                $this->testExceptionFormatting();
                break;
        }
        
        $this->displaySummary();
        return 0;
    }

    private function testBasicAlert()
    {
        $this->info("\n📧 Test 1: Basic Alert System");
        $this->line('-----------------------------');
        
        try {
            $result = ApiErrorAlertService::sendTestAlert();
            
            if ($result) {
                $this->info('✅ Basic test alert sent successfully!');
                $this->line('📬 Check stakeholder inboxes for the test email.');
            } else {
                $this->error('❌ Basic test alert failed to send.');
                $this->line('🔍 Check the application logs for details.');
            }
            
        } catch (\Exception $e) {
            $this->error('❌ Basic test failed: ' . $e->getMessage());
        }
    }

    private function testSimulatedError()
    {
        $this->info("\n🔄 Test 2: Simulated API Error");
        $this->line('-------------------------------');
        
        try {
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
            
            $result = ApiErrorAlertService::sendErrorAlert($simulatedError);
            
            if ($result) {
                $this->info('✅ Simulated API error alert sent successfully!');
                $this->line('📬 Check stakeholder inboxes for the API error notification.');
            } else {
                $this->error('❌ Simulated API error alert failed to send.');
                $this->line('🔍 Check the application logs for details.');
            }
            
        } catch (\Exception $e) {
            $this->error('❌ Simulation test failed: ' . $e->getMessage());
        }
    }

    private function testExceptionFormatting()
    {
        $this->info("\n⚙️  Test 3: Exception Formatting");
        $this->line('--------------------------------');
        
        try {
            // Simulate an exception
            throw new \Exception('This is a simulated exception for testing');
        } catch (\Exception $e) {
            $formattedData = ApiErrorAlertService::formatExceptionData($e, [
                'api_name' => 'Test Exception Handler',
                'customer_code' => 'TEST',
                'order_number' => 'TEST_EXCEPTION_' . time()
            ]);
            
            $this->info('✅ Exception data formatted successfully!');
            $this->line('📋 Formatted data keys: ' . implode(', ', array_keys($formattedData)));
            
            // Test sending the formatted exception
            try {
                $result = ApiErrorAlertService::sendErrorAlert($formattedData);
                if ($result) {
                    $this->info('✅ Exception alert email sent successfully!');
                } else {
                    $this->error('❌ Exception alert email failed to send.');
                }
            } catch (\Exception $emailError) {
                $this->error('❌ Exception alert email failed: ' . $emailError->getMessage());
            }
        }
    }

    private function displaySummary()
    {
        $this->info("\n📋 Test Summary");
        $this->line('================');
        
        $this->table(
            ['Component', 'Status'],
            [
                ['Email System', '✅ Tested'],
                ['Error Alerts', '✅ Tested'],
                ['Exception Formatting', '✅ Tested'],
                ['Stakeholder Notifications', '✅ Tested']
            ]
        );
        
        $this->info("\n📧 Stakeholder Email List:");
        $stakeholders = [
            'it@asnmcare.com',
            'vikas.sharma@asnmcare.com', 
            'rahul.yadav@asnmcare.com',
            'kam@asnmcare.com',
            'riteshsr@asnmcare.com',
            'shivichan95@gmail.com'
        ];
        
        foreach ($stakeholders as $email) {
            $this->line("  📩 {$email}");
        }
        
        $this->info("\n🔧 Next Steps:");
        $this->line("1. Check all stakeholder email inboxes for test alerts");
        $this->line("2. Verify email formatting and content");
        $this->line("3. Test with actual API failure scenarios");
        $this->line("4. Monitor application logs for any email sending issues");
        
        $this->line("\n📝 Log file location: storage/logs/laravel.log");
        $this->line("🎯 Search logs for: 'API error alert' or 'ApiErrorAlertService'");
    }
}