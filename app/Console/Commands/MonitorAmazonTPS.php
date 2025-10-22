<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AmazonRateLimiter;
use Illuminate\Support\Facades\Log;

class MonitorAmazonTPS extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:monitor-tps {--reset : Reset the rate limiter counters}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor Amazon API TPS usage and reset counters if needed';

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
        $rateLimiter = app(AmazonRateLimiter::class);
        $clientId = 'amazon_global';

        if ($this->option('reset')) {
            $rateLimiter->reset($clientId);
            $this->info('Amazon API rate limiter has been reset.');
            Log::info('Amazon API rate limiter manually reset via console command');
            return 0;
        }

        // Get current stats
        $stats = $rateLimiter->getStats($clientId);
        
        $this->info('=== Amazon API TPS Monitor ===');
        $this->info('Current Requests: ' . $stats['current_requests'] . '/' . $stats['max_requests']);
        $this->info('Utilization: ' . round($stats['utilization_percent'], 2) . '%');
        
        if ($stats['last_request_time'] > 0) {
            $timeSinceLastRequest = (microtime(true) - $stats['last_request_time']) * 1000;
            $this->info('Time since last request: ' . round($timeSinceLastRequest, 2) . 'ms');
        } else {
            $this->info('No recent requests recorded');
        }

        // Color coding for utilization
        if ($stats['utilization_percent'] > 80) {
            $this->error('WARNING: High TPS utilization - consider slowing down requests');
        } elseif ($stats['utilization_percent'] > 60) {
            $this->comment('CAUTION: Moderate TPS utilization');
        } else {
            $this->info('Status: TPS utilization is healthy');
        }

        return 0;
    }
}