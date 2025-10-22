<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use DB;
use App\Consignment;
use App\ConsignmentUpdate;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\BigBlueUpdateAPI::class,
        Commands\TestDelete::class,
        Commands\WOWStatusSync::class,
        Commands\OnlineExpressStatusSync::class,
        Commands\KerryindevExpressStatusSync::class,
        Commands\PushClientData::class,
        Commands\ShipmentReceivedReport::class,
        Commands\ClientApiScheduler::class,
        Commands\RemoveDuplicateRowsFromConsignmentUpdates::class,
        Commands\clinship_command\MonitorStaleOrders::class,
        Commands\GenerateShcsLoginToken::class,
        Commands\SendMisToClient::class,
        Commands\NykaaDailyMisReport::class,
        Commands\NykaaBranchwisePerformanceReport::class,
        Commands\RtoTat::class,
        Commands\GSBranchwisePerformanceReport::class,
        Commands\OverallDeliveryPerformance::class,
        Commands\OverallBranchwiseProductivityReport::class,
        Commands\AuditReport::class,
        Commands\NykaaBranchwiseNddPerformanceReport::class,
        Commands\GsSddMis::class,
        Commands\ShcsMis::class,
        Commands\RemainingSms::class,
        Commands\DoPickup::class,
        Commands\DemoCron::class,
        Commands\RemoveDuplicateRowsFromOrderUpdates::class,
        Commands\clinship_command\FetchAmazonShipmentStatus::class,
        Commands\DbBackup::class,
        Commands\UpdateOrderTimezones::class,
        Commands\UpdateOrderUpdatesTimezones::class,
        Commands\clinship_command\SendMisToSavana::class,
        Commands\clinship_command\RevertShipmentStatus::class,
        Commands\UpdateDeliveredOrderDates::class,
        Commands\clinship_command\PopulateNdrAttempts::class,
        Commands\clinship_command\ResetOrderStatus::class,
        Commands\clinship_command\FindInvalidBookedTransitions::class,
        Commands\clinship_command\AddBookedAfterSoftData::class,
        Commands\clinship_command\PopulateIntransitOn::class,
        Commands\clinship_command\RestoreOrderTimestamps::class,
        Commands\clinship_command\PopulateRtoInitiatedOn::class,
        Commands\MonitorWebhookFailures::class,
        Commands\clinship_command\ResyncAmazonOrders::class,
        Commands\clinship_command\UpdateOrderWeights::class,
        Commands\clinship_command\UpdateOrderDimensions::class,
        Commands\clinship_command\MonitorSavanaOrders::class,
        Commands\clinship_command\MonitorAmazonLatency::class,
        Commands\CheckDnsHealth::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Monitor stale orders - runs every hour
        $schedule->command('orders:monitor-stale')
                ->hourly()
                ->appendOutputTo(storage_path('app/Commands_logs/stale_orders_monitor.log'));

        // Monitor SAVANA orders - runs every hour to check if orders are being created
        $schedule->command('savana:monitor-orders')
                ->hourly()
                ->appendOutputTo(storage_path('app/Commands_logs/savana_orders_monitor.log'));

        // Monitor Amazon API latency - runs every 15 minutes to detect performance issues
        $schedule->command('amazon:monitor-latency')
                ->everyTenMinutes()
                ->appendOutputTo(storage_path('app/Commands_logs/amazon_latency_monitor.log'));

        // Amazon status polling - runs every 30 minutes as backup to webhooks
        // withoutOverlapping() prevents new instances if previous one is still running
        $schedule->command('amazon:track-shipments')
                ->everyThirtyMinutes()
                ->appendOutputTo(storage_path('app/Commands_logs/amazonStatusSync.log'));

        // Savana MIS Reports - 3 times daily
        $schedule->command('command:sendMisToSavana')
                ->dailyAt('06:00')
                ->appendOutputTo(storage_path('app/Commands_logs/savanaMisReport.log'));

        $schedule->command('command:sendMisToSavana')
                ->dailyAt('12:00')
                ->appendOutputTo(storage_path('app/Commands_logs/savanaMisReport.log'));

        $schedule->command('command:sendMisToSavana')
                ->dailyAt('18:00')
                ->appendOutputTo(storage_path('app/Commands_logs/savanaMisReport.log'));

        // Monitor webhook failures every 15 minutes
        // $schedule->command('webhook:monitor-failures')
        //         ->everyTenMinutes()
        //         ->appendOutputTo(storage_path('app/Commands_logs/webhookMonitoring.log'));

        // Resync orders with status mismatch - runs every 5 minutes
        // $schedule->command('amazon:resync-orders')
        //         ->everyFiveMinutes()
        //         ->appendOutputTo(storage_path('app/Commands_logs/amazonResync.log'));
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        require base_path('routes/console.php');
    }
}
