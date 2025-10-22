<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class DnsHealthCheck
{
    /**
     * Critical hostnames that need to be resolvable
     */
    protected $criticalHosts = [
        'api.amazon.co.uk',
        'sellingpartnerapi-eu.amazon.com',
    ];

    /**
     * DNS servers to test (Google DNS, Cloudflare DNS, System DNS)
     */
    protected $dnsServers = [
        '8.8.8.8',      // Google Primary DNS
        '8.8.4.4',      // Google Secondary DNS
        '1.1.1.1',      // Cloudflare Primary DNS
        '1.0.0.1',      // Cloudflare Secondary DNS
    ];

    /**
     * Check if DNS resolution is working for critical hosts
     *
     * @return array
     */
    public function checkDnsHealth()
    {
        $results = [];
        $overallHealthy = true;

        foreach ($this->criticalHosts as $host) {
            $result = $this->checkHost($host);
            $results[$host] = $result;

            if (!$result['resolved']) {
                $overallHealthy = false;
            }
        }

        // Test DNS servers
        $dnsServerResults = $this->testDnsServers();

        return [
            'overall_healthy' => $overallHealthy,
            'timestamp' => date('Y-m-d H:i:s'),
            'host_results' => $results,
            'dns_server_results' => $dnsServerResults,
            'system_dns' => $this->getSystemDns(),
        ];
    }

    /**
     * Check if a specific host can be resolved
     *
     * @param string $host
     * @return array
     */
    protected function checkHost($host)
    {
        $startTime = microtime(true);

        try {
            // Use gethostbyname which is faster than full DNS lookup
            $ip = gethostbyname($host);

            $endTime = microtime(true);
            $resolutionTime = round(($endTime - $startTime) * 1000, 2);

            // gethostbyname returns the hostname itself if resolution fails
            if ($ip === $host) {
                Log::warning("[DNS_CHECK] Failed to resolve {$host}");
                return [
                    'resolved' => false,
                    'ip_address' => null,
                    'resolution_time_ms' => $resolutionTime,
                    'error' => 'DNS resolution failed',
                ];
            }

            Log::debug("[DNS_CHECK] Successfully resolved {$host} to {$ip} in {$resolutionTime}ms");

            return [
                'resolved' => true,
                'ip_address' => $ip,
                'resolution_time_ms' => $resolutionTime,
                'error' => null,
            ];

        } catch (\Exception $e) {
            $endTime = microtime(true);
            $resolutionTime = round(($endTime - $startTime) * 1000, 2);

            Log::error("[DNS_CHECK] Exception resolving {$host}: " . $e->getMessage());

            return [
                'resolved' => false,
                'ip_address' => null,
                'resolution_time_ms' => $resolutionTime,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test connectivity to DNS servers
     *
     * @return array
     */
    protected function testDnsServers()
    {
        $results = [];

        foreach ($this->dnsServers as $dnsServer) {
            $results[$dnsServer] = $this->testDnsServer($dnsServer);
        }

        return $results;
    }

    /**
     * Test a specific DNS server
     *
     * @param string $dnsServer
     * @return array
     */
    protected function testDnsServer($dnsServer)
    {
        $startTime = microtime(true);

        // Use exec to run nslookup with specific DNS server (if available)
        // This is a basic connectivity test
        $command = sprintf('ping -c 1 -W 2 %s 2>&1', escapeshellarg($dnsServer));

        exec($command, $output, $returnCode);

        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2);

        $reachable = ($returnCode === 0);

        return [
            'reachable' => $reachable,
            'response_time_ms' => $responseTime,
            'return_code' => $returnCode,
        ];
    }

    /**
     * Get system DNS configuration
     *
     * @return array
     */
    protected function getSystemDns()
    {
        $dnsServers = [];

        // Try to read /etc/resolv.conf (Linux/Unix)
        if (file_exists('/etc/resolv.conf')) {
            $content = file_get_contents('/etc/resolv.conf');
            preg_match_all('/nameserver\s+([0-9.]+)/', $content, $matches);

            if (!empty($matches[1])) {
                $dnsServers = $matches[1];
            }
        }

        return $dnsServers;
    }

    /**
     * Get cached DNS health status
     *
     * @return array|null
     */
    public function getCachedHealth()
    {
        return Cache::get('dns_health_check');
    }

    /**
     * Store DNS health check results in cache
     *
     * @param array $results
     * @param int $minutes
     * @return void
     */
    public function cacheHealth($results, $minutes = 5)
    {
        Cache::put('dns_health_check', $results, $minutes);
    }

    /**
     * Check if DNS issue is currently happening
     *
     * @return bool
     */
    public function isDnsIssueActive()
    {
        $health = $this->checkDnsHealth();
        $this->cacheHealth($health, 5);

        return !$health['overall_healthy'];
    }

    /**
     * Get recommended DNS servers
     *
     * @return array
     */
    public function getRecommendedDns()
    {
        return [
            'google' => ['8.8.8.8', '8.8.4.4'],
            'cloudflare' => ['1.1.1.1', '1.0.0.1'],
            'quad9' => ['9.9.9.9', '149.112.112.112'],
        ];
    }

    /**
     * Generate diagnostic report
     *
     * @return string
     */
    public function generateDiagnosticReport()
    {
        $health = $this->checkDnsHealth();

        $report = "DNS Health Check Report\n";
        $report .= "======================\n";
        $report .= "Timestamp: " . $health['timestamp'] . "\n";
        $report .= "Overall Status: " . ($health['overall_healthy'] ? 'HEALTHY' : 'UNHEALTHY') . "\n\n";

        $report .= "Critical Hosts:\n";
        foreach ($health['host_results'] as $host => $result) {
            $status = $result['resolved'] ? '✓' : '✗';
            $report .= "  {$status} {$host}\n";
            if ($result['resolved']) {
                $report .= "      IP: {$result['ip_address']}\n";
                $report .= "      Resolution Time: {$result['resolution_time_ms']}ms\n";
            } else {
                $report .= "      Error: {$result['error']}\n";
            }
        }

        $report .= "\nDNS Servers:\n";
        foreach ($health['dns_server_results'] as $server => $result) {
            $status = $result['reachable'] ? '✓' : '✗';
            $report .= "  {$status} {$server} ({$result['response_time_ms']}ms)\n";
        }

        if (!empty($health['system_dns'])) {
            $report .= "\nSystem DNS Servers:\n";
            foreach ($health['system_dns'] as $dns) {
                $report .= "  - {$dns}\n";
            }
        }

        return $report;
    }
}
