<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;

class MonitorWebhookFailures extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'webhook:monitor-failures';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor webhook processing failures and send alerts';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $this->info('Starting webhook failure monitoring...');

        // Check for failures in last hour
        $recentFailures = DB::table('failed_jobs')
            ->where('failed_at', '>', Carbon::now()->subHour())
            ->where('payload', 'LIKE', '%ProcessAmazonWebhook%')
            ->count();

        $this->info("Found {$recentFailures} webhook failures in the last hour");

        // Alert if high failure rate (more than 10 failures per hour)
        if ($recentFailures > 10) {
            Log::alert("HIGH WEBHOOK FAILURE RATE: {$recentFailures} jobs failed in last hour");

            try {
                $telegram = new TelegramNotificationService();
                $telegram->sendAlert(
                    '⚠️ HIGH WEBHOOK FAILURE RATE',
                    "Count: {$recentFailures} failures in last hour\n" .
                    "Check: SELECT * FROM failed_jobs WHERE failed_at > NOW() - INTERVAL 1 HOUR\n" .
                    "Action: Investigate root cause immediately"
                );
                $this->warn("Alert sent: High failure rate detected ({$recentFailures} failures)");
            } catch (\Exception $e) {
                $this->error("Failed to send Telegram alert: " . $e->getMessage());
            }
        }

        // Check for specific error patterns - Database connectivity issues
        $dbErrors = DB::table('failed_jobs')
            ->where('failed_at', '>', Carbon::now()->subHour())
            ->where(function($query) {
                $query->where('exception', 'LIKE', '%MySQL server has gone away%')
                      ->orWhere('exception', 'LIKE', '%Connection refused%')
                      ->orWhere('exception', 'LIKE', '%SQLSTATE%');
            })
            ->count();

        if ($dbErrors > 5) {
            Log::alert("DATABASE CONNECTIVITY ISSUES: {$dbErrors} jobs failed due to DB errors");

            try {
                $telegram = new TelegramNotificationService();
                $telegram->sendAlert(
                    '🔴 DATABASE ISSUES DETECTED',
                    "Count: {$dbErrors} jobs failed with DB errors in last hour\n" .
                    "Likely cause: Connection pool exhaustion or DB downtime\n" .
                    "Action: Check database server health and connection pool settings"
                );
                $this->warn("Alert sent: Database connectivity issues detected ({$dbErrors} errors)");
            } catch (\Exception $e) {
                $this->error("Failed to send Telegram alert: " . $e->getMessage());
            }
        }

        // Check for status mapping errors
        $mappingErrors = DB::table('failed_jobs')
            ->where('failed_at', '>', Carbon::now()->subHour())
            ->where('exception', 'LIKE', '%status%mapping%')
            ->count();

        if ($mappingErrors > 3) {
            Log::alert("STATUS MAPPING ERRORS: {$mappingErrors} jobs failed due to mapping issues");

            try {
                $telegram = new TelegramNotificationService();
                $telegram->sendAlert(
                    '🟠 STATUS MAPPING ERRORS',
                    "Count: {$mappingErrors} jobs failed with mapping errors\n" .
                    "Likely cause: Missing or incorrect status_mappings entries\n" .
                    "Action: Check status_mappings table for Amazon carrier"
                );
                $this->warn("Alert sent: Status mapping errors detected ({$mappingErrors} errors)");
            } catch (\Exception $e) {
                $this->error("Failed to send Telegram alert: " . $e->getMessage());
            }
        }

        // Summary of unresolved failures in webhook_failures table
        try {
            $unresolvedCount = DB::table('webhook_failures')
                ->whereNull('resolved_at')
                ->count();

            if ($unresolvedCount > 0) {
                $this->info("Unresolved webhook failures: {$unresolvedCount}");

                if ($unresolvedCount > 50) {
                    $this->warn("High number of unresolved failures! Consider reviewing and retrying.");
                }
            }
        } catch (\Exception $e) {
            // Table might not exist yet
            $this->comment("Note: webhook_failures table not found. Run the SQL creation script.");
        }

        $this->info('Webhook failure monitoring completed successfully.');

        return 0;
    }
}
