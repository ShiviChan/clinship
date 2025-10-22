<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amazon API Latency Alert</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header-critical {
            background: linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%);
        }
        .header-warning {
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
        }
        .header-error {
            background: linear-gradient(135deg, #e91e63 0%, #c2185b 100%);
        }
        .header-healthy {
            background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .alert-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .content {
            padding: 30px;
        }
        .status-summary {
            border-left: 4px solid;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        .status-critical {
            background-color: #ffebee;
            border-color: #d32f2f;
        }
        .status-warning {
            background-color: #fff3e0;
            border-color: #ff9800;
        }
        .status-error {
            background-color: #fce4ec;
            border-color: #e91e63;
        }
        .status-healthy {
            background-color: #e8f5e9;
            border-color: #4caf50;
        }
        .status-summary h2 {
            margin-top: 0;
            font-size: 18px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background-color: #fafafa;
        }
        .info-table th {
            background-color: #424242;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }
        .info-table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        .info-table tr:last-child td {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #555;
            width: 250px;
        }
        .info-value {
            color: #333;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-healthy {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #81c784;
        }
        .badge-warning {
            background-color: #fff3e0;
            color: #e65100;
            border: 1px solid #ffb74d;
        }
        .badge-critical {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ef5350;
        }
        .badge-error {
            background-color: #fce4ec;
            color: #ad1457;
            border: 1px solid #ec407a;
        }
        .api-test-card {
            background-color: #f5f5f5;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
        }
        .api-test-card h3 {
            margin-top: 0;
            color: #424242;
            font-size: 16px;
        }
        .latency-display {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
        }
        .latency-healthy {
            color: #2e7d32;
        }
        .latency-warning {
            color: #e65100;
        }
        .latency-critical {
            color: #c62828;
        }
        .latency-error {
            color: #ad1457;
        }
        .threshold-info {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .threshold-info h3 {
            margin-top: 0;
            color: #1565c0;
            font-size: 16px;
        }
        .action-items {
            background-color: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .action-items h3 {
            margin-top: 0;
            color: #e65100;
            font-size: 16px;
        }
        .action-items ul {
            margin: 10px 0;
            padding-left: 25px;
        }
        .action-items li {
            margin: 8px 0;
            color: #333;
        }
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .metric-card {
            background-color: #f5f5f5;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 15px;
            text-align: center;
        }
        .metric-value {
            font-size: 28px;
            font-weight: bold;
            color: #424242;
            margin: 10px 0;
        }
        .metric-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }
        .footer {
            background-color: #f5f5f5;
            padding: 20px;
            text-align: center;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #e0e0e0;
        }
        .progress-bar {
            background-color: #e0e0e0;
            border-radius: 10px;
            height: 20px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-fill {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 11px;
            font-weight: bold;
        }
        .progress-healthy {
            background: linear-gradient(90deg, #66bb6a 0%, #4caf50 100%);
        }
        .progress-warning {
            background: linear-gradient(90deg, #ffa726 0%, #ff9800 100%);
        }
        .progress-critical {
            background: linear-gradient(90deg, #ef5350 0%, #d32f2f 100%);
        }
        code {
            background-color: #f5f5f5;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        @php
            $status = $alertData['summary']['overall_status'];
            $headerClass = 'header-' . $status;
            $statusClass = 'status-' . $status;
            $badgeClass = 'badge-' . $status;
        @endphp
        <div class="header {{ $headerClass }}">
            <div class="alert-icon">
                @if($status === 'critical')
                    🔴
                @elseif($status === 'error')
                    ❌
                @elseif($status === 'warning')
                    ⚠️
                @else
                    ✅
                @endif
            </div>
            <h1>Amazon API Latency Alert</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">Performance Monitoring System</p>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Status Summary -->
            <div class="status-summary {{ $statusClass }}">
                <h2>
                    @if($status === 'critical')
                        🔴 Critical Latency Detected
                    @elseif($status === 'error')
                        ❌ API Error Detected
                    @elseif($status === 'warning')
                        ⚠️ Warning: Elevated Latency
                    @else
                        ✅ APIs Operating Normally
                    @endif
                </h2>
                <p>
                    @if($status === 'critical')
                        <strong>Amazon API latency has exceeded critical thresholds.</strong> Immediate investigation required.
                    @elseif($status === 'error')
                        <strong>Amazon API tests encountered errors.</strong> System connectivity or authentication issues detected.
                    @elseif($status === 'warning')
                        <strong>Amazon API latency is higher than normal.</strong> Monitor closely for degradation.
                    @else
                        <strong>All Amazon APIs are responding within acceptable latency limits.</strong>
                    @endif
                </p>
            </div>

            <!-- Summary Metrics -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-label">Overall Status</div>
                    <div class="metric-value">
                        <span class="status-badge {{ $badgeClass }}">{{ strtoupper($status) }}</span>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-label">Average Latency</div>
                    <div class="metric-value">{{ $alertData['summary']['average_latency_ms'] }}ms</div>
                </div>
                <div class="metric-card">
                    <div class="metric-label">Tests Run</div>
                    <div class="metric-value">{{ $alertData['summary']['tests_run'] }}</div>
                </div>
                <div class="metric-card">
                    <div class="metric-label">Successful</div>
                    <div class="metric-value" style="color: #4caf50;">{{ $alertData['summary']['successful_tests'] }}</div>
                </div>
                @if($alertData['summary']['failed_tests'] > 0)
                <div class="metric-card">
                    <div class="metric-label">Failed</div>
                    <div class="metric-value" style="color: #d32f2f;">{{ $alertData['summary']['failed_tests'] }}</div>
                </div>
                @endif
            </div>

            <!-- Test Timestamp -->
            <table class="info-table">
                <thead>
                    <tr>
                        <th colspan="2">Test Information</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="info-label">Test Timestamp</td>
                        <td class="info-value">{{ $alertData['summary']['test_timestamp'] }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Total Execution Time</td>
                        <td class="info-value">{{ $alertData['summary']['total_execution_time_ms'] }}ms ({{ round($alertData['summary']['total_execution_time_ms'] / 1000, 2) }}s)</td>
                    </tr>
                    <tr>
                        <td class="info-label">Average Latency</td>
                        <td class="info-value">
                            <strong>{{ $alertData['summary']['average_latency_ms'] }}ms</strong> ({{ $alertData['summary']['average_latency_seconds'] }}s)
                            <span class="status-badge badge-{{ $alertData['summary']['average_status'] }}">{{ strtoupper($alertData['summary']['average_status']) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Individual API Test Results -->
            <h3 style="margin-top: 30px; color: #424242;">📊 Individual API Test Results</h3>

            @foreach($alertData['results'] as $apiKey => $result)
            <div class="api-test-card">
                <h3>{{ $result['api_name'] }}</h3>

                @if($result['success'])
                    <div class="latency-display latency-{{ $result['status'] }}">
                        {{ $result['latency_ms'] }}ms
                        <span style="font-size: 14px;">({{ $result['latency_seconds'] }}s)</span>
                    </div>

                    <div class="progress-bar">
                        @php
                            $apiType = str_replace('_api', '_api', $apiKey);
                            $threshold = $alertData['summary']['thresholds'][$apiType] ?? $alertData['summary']['thresholds']['average'];
                            $percentage = min(100, ($result['latency_ms'] / $threshold['critical']) * 100);
                            $progressClass = $result['status'] === 'critical' ? 'progress-critical' : ($result['status'] === 'warning' ? 'progress-warning' : 'progress-healthy');
                        @endphp
                        <div class="progress-fill {{ $progressClass }}" style="width: {{ $percentage }}%;">
                            {{ round($percentage) }}%
                        </div>
                    </div>

                    <table style="width: 100%; margin-top: 10px;">
                        <tr>
                            <td><strong>Status:</strong> <span class="status-badge badge-{{ $result['status'] }}">{{ strtoupper($result['status']) }}</span></td>
                            <td><strong>HTTP Status:</strong> {{ $result['status_code'] }}</td>
                        </tr>
                        <tr>
                            <td colspan="2"><strong>Tested At:</strong> {{ $result['tested_at'] }}</td>
                        </tr>
                    </table>
                @else
                    <div class="latency-display latency-error">
                        ERROR
                    </div>
                    <p style="color: #d32f2f; margin-top: 10px;">
                        <strong>Error:</strong> {{ $result['error'] }}
                    </p>
                    <p><strong>Tested At:</strong> {{ $result['tested_at'] }}</p>
                @endif
            </div>
            @endforeach

            <!-- Threshold Information -->
            <div class="threshold-info">
                <h3>📏 Configured Latency Thresholds</h3>
                <table style="width: 100%; margin-top: 10px;">
                    <tr style="background-color: rgba(255,255,255,0.5);">
                        <th style="padding: 8px; text-align: left;">API</th>
                        <th style="padding: 8px; text-align: left;">Warning Threshold</th>
                        <th style="padding: 8px; text-align: left;">Critical Threshold</th>
                    </tr>
                    @foreach($alertData['summary']['thresholds'] as $api => $threshold)
                    <tr>
                        <td style="padding: 8px;"><strong>{{ ucfirst(str_replace('_', ' ', $api)) }}</strong></td>
                        <td style="padding: 8px;">{{ $threshold['warning'] }}ms</td>
                        <td style="padding: 8px;">{{ $threshold['critical'] }}ms</td>
                    </tr>
                    @endforeach
                </table>
            </div>

            <!-- Action Items (only show if not healthy) -->
            @if($status !== 'healthy')
            <div class="action-items">
                <h3>🔧 Immediate Actions Required</h3>
                <ul>
                    @if($status === 'critical')
                        <li><strong>URGENT:</strong> Investigate Amazon API infrastructure immediately</li>
                        <li><strong>Check AWS Status:</strong> Verify Amazon Web Services health dashboard</li>
                        <li><strong>Network Diagnostics:</strong> Run traceroute to Amazon API endpoints</li>
                        <li><strong>Review Logs:</strong> Check application logs for patterns or errors</li>
                        <li><strong>Contact Amazon:</strong> If persistent, escalate to Amazon SP-API support</li>
                    @elseif($status === 'error')
                        <li><strong>Verify Credentials:</strong> Check Amazon API credentials are valid</li>
                        <li><strong>Check Token:</strong> Ensure access token refresh is working</li>
                        <li><strong>Network Connectivity:</strong> Verify internet connectivity and DNS resolution</li>
                        <li><strong>Firewall Rules:</strong> Check if firewall is blocking Amazon API endpoints</li>
                        <li><strong>Review Logs:</strong> Check for authentication or connection errors</li>
                    @elseif($status === 'warning')
                        <li><strong>Monitor Closely:</strong> Continue monitoring for further degradation</li>
                        <li><strong>Check Server Load:</strong> Verify server resources (CPU, Memory, Network)</li>
                        <li><strong>Review Recent Changes:</strong> Check for recent code deployments or config changes</li>
                        <li><strong>Database Performance:</strong> Ensure database queries are optimized</li>
                        <li><strong>AWS Status:</strong> Check Amazon service health status</li>
                    @endif
                    <li><strong>Run Manual Test:</strong> Execute <code>php artisan amazon:monitor-latency</code></li>
                    <li><strong>Check Historical Metrics:</strong> Compare with previous latency measurements</li>
                    <li><strong>Notify Stakeholders:</strong> Alert team if issue persists beyond 15 minutes</li>
                </ul>
            </div>
            @endif

            <!-- Troubleshooting Guide -->
            <div class="action-items" style="background-color: #f3e5f5; border-left-color: #9c27b0;">
                <h3 style="color: #6a1b9a;">📋 Troubleshooting Guide</h3>
                <ul>
                    <li>✅ Check Amazon SP-API status: <a href="https://status.aws.amazon.com/" target="_blank">AWS Service Health Dashboard</a></li>
                    <li>✅ Verify API credentials in <code>.env</code> file</li>
                    <li>✅ Test network connectivity to Amazon endpoints:
                        <br>&nbsp;&nbsp;&nbsp;&nbsp;<code>curl -I https://sellingpartnerapi-eu.amazon.com</code>
                    </li>
                    <li>✅ Check application logs: <code>storage/logs/laravel.log</code></li>
                    <li>✅ Review rate limiter status: <code>php artisan tinker</code> → <code>app(AmazonRateLimiter::class)->getStats('amazon_global')</code></li>
                    <li>✅ Test token refresh manually: <code>php artisan tinker</code> → <code>app(AmazonApiService::class)->getAccessTokenWithRetry()</code></li>
                    <li>✅ Check server resource usage: <code>top</code>, <code>free -h</code>, <code>df -h</code></li>
                    <li>✅ Verify DNS resolution: <code>nslookup sellingpartnerapi-eu.amazon.com</code></li>
                    <li>✅ Review firewall rules and security groups</li>
                    <li>✅ Compare with historical latency metrics in cache</li>
                </ul>
            </div>

            <!-- System Information -->
            <table class="info-table">
                <thead>
                    <tr>
                        <th colspan="2">System Information</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="info-label">Environment</td>
                        <td class="info-value">{{ app()->environment() }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Server Time</td>
                        <td class="info-value">{{ date('Y-m-d H:i:s') }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Monitoring Command</td>
                        <td class="info-value"><code>amazon:monitor-latency</code></td>
                    </tr>
                    <tr>
                        <td class="info-label">Amazon Base URL</td>
                        <td class="info-value"><code>https://sellingpartnerapi-eu.amazon.com</code></td>
                    </tr>
                    <tr>
                        <td class="info-label">Amazon Auth URL</td>
                        <td class="info-value"><code>https://api.amazon.co.uk/auth/o2/token</code></td>
                    </tr>
                </tbody>
            </table>

            <p style="margin-top: 20px; color: #666; font-size: 14px;">
                <strong>Alert ID:</strong> AMAZON_LATENCY_{{ date('YmdHis') }}<br>
                <strong>Generated:</strong> {{ date('Y-m-d H:i:s') }}<br>
                <strong>Next Scheduled Check:</strong> {{ date('Y-m-d H:i:s', strtotime('+15 minutes')) }}
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Clinship Aggregator - Amazon API Latency Monitoring</strong></p>
            <p>This is an automated alert from the Amazon API latency monitoring system.</p>
            <p style="margin-top: 10px;">
                Primary Recipient: it@asnmcare.com<br>
                CC: jyotsna.saxena@asnmcare.com, vivek.jadon@asnmcare.com, piyush@asnmcare.com, riteshsr@asnmcare.com, shivichan95@gmail.com
            </p>
            <p style="margin-top: 15px; color: #999;">
                Alert generated at {{ date('Y-m-d H:i:s') }}
            </p>
        </div>
    </div>
</body>
</html>
