<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Services\AmazonLatencyMonitor;
use App\Mail\AmazonLatencyAlert;

class MonitorAmazonLatency extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:monitor-latency {--force : Force send alert even if status is healthy}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor Amazon API latency and send alerts when latency is concerning';

    /**
     * The latency monitor instance
     *
     * @var AmazonLatencyMonitor
     */
    protected $monitor;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->monitor = new AmazonLatencyMonitor();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $executionStartTime = microtime(true);

        $this->info("╔════════════════════════════════════════════════════════════════╗");
        $this->info("║         Amazon API Latency Monitoring System                  ║");
        $this->info("╚════════════════════════════════════════════════════════════════╝");
        $this->info("");

        $this->info("[LATENCY_MONITOR] Starting Amazon API latency tests at " . date('Y-m-d H:i:s'));
        $this->info("");

        try {
            // Run comprehensive latency tests
            $this->info("🔍 Running comprehensive latency tests...");
            $testResults = $this->monitor->runComprehensiveTest();

            $summary = $testResults['summary'];
            $results = $testResults['results'];

            // Display results
            $this->displayResults($summary, $results);

            // Store metrics for historical tracking
            $this->monitor->storeMetrics($testResults);
            $this->info("");
            $this->info("💾 Metrics stored for historical tracking");

            // Check if alert is required
            $requiresAlert = $this->monitor->requiresAlert($testResults);
            $forceAlert = $this->option('force');

            if ($requiresAlert || $forceAlert) {
                if ($forceAlert) {
                    $this->warn("");
                    $this->warn("🔔 Force flag detected - sending alert regardless of status");
                }

                $this->warn("");
                $this->warn("📧 Sending latency alert email...");
                $this->sendAlert($testResults);
                $this->warn("✅ Alert email sent successfully to it@asnmcare.com with CC to team");

                Log::warning("[LATENCY_MONITOR] Alert sent", [
                    'overall_status' => $summary['overall_status'],
                    'average_latency_ms' => $summary['average_latency_ms'],
                    'force_sent' => $forceAlert
                ]);

            } else {
                $this->info("");
                $this->info("✅ Latency is within acceptable limits - no alert required");

                Log::info("[LATENCY_MONITOR] Monitoring completed - status healthy", [
                    'overall_status' => $summary['overall_status'],
                    'average_latency_ms' => $summary['average_latency_ms']
                ]);
            }

        } catch (\Exception $e) {
            $this->error("");
            $this->error("❌ ERROR during latency monitoring: " . $e->getMessage());
            $this->error("");

            Log::error("[LATENCY_MONITOR] Monitoring failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Send error alert
            $this->sendErrorAlert($e);
        }

        $executionEndTime = microtime(true);
        $executionTime = round($executionEndTime - $executionStartTime, 2);

        $this->info("");
        $this->info("⏱️  Total execution time: {$executionTime} seconds");
        $this->info("");
        $this->info("╔════════════════════════════════════════════════════════════════╗");
        $this->info("║              Latency Monitoring Completed                      ║");
        $this->info("╚════════════════════════════════════════════════════════════════╝");

        return 0;
    }

    /**
     * Display test results in console
     *
     * @param array $summary
     * @param array $results
     * @return void
     */
    protected function displayResults($summary, $results)
    {
        $this->info("");
        $this->info("═══════════════════ SUMMARY ═══════════════════");
        $this->info("");

        // Overall status with color
        $statusEmoji = $this->getStatusEmoji($summary['overall_status']);
        $statusColor = $this->getStatusColor($summary['overall_status']);

        $this->line("  <fg={$statusColor}>Overall Status: {$statusEmoji} " . strtoupper($summary['overall_status']) . "</>");
        $this->info("  Average Latency: {$summary['average_latency_ms']}ms ({$summary['average_latency_seconds']}s)");
        $this->info("  Tests Run: {$summary['tests_run']}");
        $this->info("  Successful: {$summary['successful_tests']}");

        if ($summary['failed_tests'] > 0) {
            $this->error("  Failed: {$summary['failed_tests']}");
        }

        $this->info("");
        $this->info("═══════════════ INDIVIDUAL TESTS ══════════════");
        $this->info("");

        foreach ($results as $apiKey => $result) {
            if ($result['success']) {
                $apiStatusEmoji = $this->getStatusEmoji($result['status']);
                $apiStatusColor = $this->getStatusColor($result['status']);

                $this->info("  📊 {$result['api_name']}:");
                $this->line("     Latency: <fg={$apiStatusColor}>{$result['latency_ms']}ms ({$result['latency_seconds']}s)</>");
                $this->line("     Status: <fg={$apiStatusColor}>{$apiStatusEmoji} " . strtoupper($result['status']) . "</>");
                $this->info("     HTTP Code: {$result['status_code']}");
                $this->info("     Tested At: {$result['tested_at']}");

                // Show threshold context
                $thresholds = $summary['thresholds'][$apiKey] ?? $summary['thresholds']['average'];
                $this->comment("     Thresholds: Warning={$thresholds['warning']}ms, Critical={$thresholds['critical']}ms");

            } else {
                $this->error("  ❌ {$result['api_name']}:");
                $this->error("     Error: {$result['error']}");
                $this->info("     Tested At: {$result['tested_at']}");
            }

            $this->info("");
        }
    }

    /**
     * Send alert email
     *
     * @param array $testResults
     * @return void
     */
    protected function sendAlert($testResults)
    {
        try {
            Mail::to('it@asnmcare.com')->send(new AmazonLatencyAlert($testResults));

            $this->info("[LATENCY_MONITOR] Alert email sent successfully");

        } catch (\Exception $e) {
            $this->error("[LATENCY_MONITOR] Failed to send alert email: " . $e->getMessage());

            Log::error("[LATENCY_MONITOR] Alert email failed", [
                'error' => $e->getMessage(),
                'test_results' => $testResults
            ]);
        }
    }

    /**
     * Send error alert when monitoring fails
     *
     * @param \Exception $exception
     * @return void
     */
    protected function sendErrorAlert($exception)
    {
        try {
            $errorData = [
                'summary' => [
                    'overall_status' => 'error',
                    'test_timestamp' => date('Y-m-d H:i:s'),
                    'total_execution_time_ms' => 0,
                    'tests_run' => 0,
                    'successful_tests' => 0,
                    'failed_tests' => 1,
                    'average_latency_ms' => 0,
                    'average_latency_seconds' => 0,
                    'average_status' => 'error',
                    'thresholds' => $this->monitor->getThresholds(),
                ],
                'results' => [
                    'error' => [
                        'success' => false,
                        'api_name' => 'Monitoring System',
                        'error' => $exception->getMessage(),
                        'status' => 'error',
                        'tested_at' => date('Y-m-d H:i:s'),
                    ]
                ],
            ];

            Mail::to('it@asnmcare.com')->send(new AmazonLatencyAlert($errorData));

            $this->info("[LATENCY_MONITOR] Error alert email sent successfully");

        } catch (\Exception $e) {
            $this->error("[LATENCY_MONITOR] Failed to send error alert email: " . $e->getMessage());

            Log::error("[LATENCY_MONITOR] Error alert email failed", [
                'original_error' => $exception->getMessage(),
                'email_error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get emoji for status
     *
     * @param string $status
     * @return string
     */
    protected function getStatusEmoji($status)
    {
        switch ($status) {
            case 'healthy':
                return '✅';
            case 'warning':
                return '⚠️';
            case 'critical':
                return '🔴';
            case 'error':
                return '❌';
            default:
                return 'ℹ️';
        }
    }

    /**
     * Get color for status
     *
     * @param string $status
     * @return string
     */
    protected function getStatusColor($status)
    {
        switch ($status) {
            case 'healthy':
                return 'green';
            case 'warning':
                return 'yellow';
            case 'critical':
                return 'red';
            case 'error':
                return 'red';
            default:
                return 'white';
        }
    }
}
