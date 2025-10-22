<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DnsHealthCheck;

class CheckDnsHealth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dns:check {--report : Generate full diagnostic report}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check DNS health for critical Amazon API hostnames';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $this->info("╔════════════════════════════════════════════════════════════════╗");
        $this->info("║              DNS Health Check - Amazon APIs                    ║");
        $this->info("╚════════════════════════════════════════════════════════════════╝");
        $this->info("");

        $dnsCheck = new DnsHealthCheck();
        $health = $dnsCheck->checkDnsHealth();

        // Overall status
        if ($health['overall_healthy']) {
            $this->info("✅ Overall DNS Status: <fg=green>HEALTHY</>");
        } else {
            $this->error("❌ Overall DNS Status: <fg=red>UNHEALTHY</>");
        }

        $this->info("Timestamp: " . $health['timestamp']);
        $this->info("");

        // Critical hosts
        $this->info("═══════════ Critical Hosts ═══════════");
        $this->info("");

        foreach ($health['host_results'] as $host => $result) {
            if ($result['resolved']) {
                $this->line("<fg=green>✓</> {$host}");
                $this->info("  IP Address: {$result['ip_address']}");
                $this->info("  Resolution Time: {$result['resolution_time_ms']}ms");

                if ($result['resolution_time_ms'] > 1000) {
                    $this->warn("  ⚠️  WARNING: Slow DNS resolution (> 1 second)");
                } elseif ($result['resolution_time_ms'] > 500) {
                    $this->comment("  ⚠️  Resolution slower than optimal (> 500ms)");
                }
            } else {
                $this->line("<fg=red>✗</> {$host}");
                $this->error("  Error: {$result['error']}");
                $this->error("  ❌ CRITICAL: Cannot resolve hostname!");
            }
            $this->info("");
        }

        // DNS servers
        $this->info("═══════════ DNS Servers ═══════════");
        $this->info("");

        foreach ($health['dns_server_results'] as $server => $result) {
            if ($result['reachable']) {
                $this->line("<fg=green>✓</> {$server} - Reachable ({$result['response_time_ms']}ms)");
            } else {
                $this->line("<fg=red>✗</> {$server} - Unreachable");
            }
        }
        $this->info("");

        // System DNS
        if (!empty($health['system_dns'])) {
            $this->info("═══════════ System DNS Servers ═══════════");
            $this->info("");
            foreach ($health['system_dns'] as $dns) {
                $this->info("  • {$dns}");
            }
            $this->info("");
        }

        // Recommended DNS
        $this->info("═══════════ Recommended DNS Servers ═══════════");
        $this->info("");
        $recommended = $dnsCheck->getRecommendedDns();
        foreach ($recommended as $provider => $servers) {
            $this->comment("  " . ucfirst($provider) . ":");
            foreach ($servers as $server) {
                $this->info("    - {$server}");
            }
        }
        $this->info("");

        // Full report if requested
        if ($this->option('report')) {
            $this->info("═══════════ Full Diagnostic Report ═══════════");
            $this->info("");
            $report = $dnsCheck->generateDiagnosticReport();
            $this->line($report);
        }

        // Recommendations
        if (!$health['overall_healthy']) {
            $this->info("═══════════ Recommendations ═══════════");
            $this->info("");
            $this->warn("⚠️  DNS resolution issues detected!");
            $this->info("");
            $this->info("Immediate actions:");
            $this->info("  1. Update /etc/resolv.conf with reliable DNS servers:");
            $this->info("     nameserver 8.8.8.8");
            $this->info("     nameserver 8.8.4.4");
            $this->info("     nameserver 1.1.1.1");
            $this->info("");
            $this->info("  2. Make resolv.conf immutable:");
            $this->info("     sudo chattr +i /etc/resolv.conf");
            $this->info("");
            $this->info("  3. Increase Amazon API timeouts in config/amazon.php:");
            $this->info("     'connect_timeout' => 15 (currently 10)");
            $this->info("");
            $this->info("  4. Clear config cache:");
            $this->info("     php artisan config:cache");
            $this->info("");
            $this->info("See DNS_RESOLUTION_FIX.md for detailed troubleshooting.");
        }

        $this->info("");
        $this->info("╔════════════════════════════════════════════════════════════════╗");
        $this->info("║                   DNS Check Completed                          ║");
        $this->info("╚════════════════════════════════════════════════════════════════╝");

        return $health['overall_healthy'] ? 0 : 1;
    }
}
