<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAVANA No Orders Alert</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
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
            background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            color: white;
            padding: 30px;
            text-align: center;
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
        .alert-summary {
            background-color: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
        }
        .alert-summary h2 {
            margin-top: 0;
            color: #e65100;
            font-size: 18px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background-color: #fafafa;
        }
        .info-table th {
            background-color: #ff9800;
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
            width: 200px;
        }
        .info-value {
            color: #333;
        }
        .warning-box {
            background-color: #fff3e0;
            border: 1px solid #ffb74d;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .warning-box h3 {
            margin-top: 0;
            color: #e65100;
            font-size: 16px;
        }
        .action-items {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .action-items h3 {
            margin-top: 0;
            color: #1565c0;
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
        .last-order-box {
            background-color: #f1f8e9;
            border: 1px solid #aed581;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .last-order-box h3 {
            margin-top: 0;
            color: #558b2f;
            font-size: 16px;
        }
        .no-orders-box {
            background-color: #ffebee;
            border: 1px solid #ef5350;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
        .no-orders-box h3 {
            margin-top: 0;
            color: #c62828;
            font-size: 18px;
        }
        .timestamp {
            color: #666;
            font-size: 14px;
            margin-top: 10px;
        }
        .footer {
            background-color: #f5f5f5;
            padding: 20px;
            text-align: center;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #e0e0e0;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-warning {
            background-color: #fff3e0;
            color: #e65100;
            border: 1px solid #ffb74d;
        }
        .highlight {
            background-color: #fff9c4;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="alert-icon">⚠️</div>
            <h1>SAVANA Client - No Orders Alert</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">Order Activity Monitoring System</p>
        </div>

        <!-- Content -->
        <div class="content">
            <!-- Alert Summary -->
            <div class="alert-summary">
                <h2>⚠️ Alert Summary</h2>
                <p><strong>No orders have been received from the SAVANA client in the last 1 hour.</strong></p>
                <p>This could indicate a potential issue with the client's order creation system or API integration.</p>
            </div>

            <!-- Alert Details -->
            <table class="info-table">
                <thead>
                    <tr>
                        <th colspan="2">Alert Details</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="info-label">Client Name</td>
                        <td class="info-value"><span class="highlight">SAVANA</span></td>
                    </tr>
                    <tr>
                        <td class="info-label">Alert Type</td>
                        <td class="info-value"><span class="status-badge status-warning">No Orders Alert</span></td>
                    </tr>
                    <tr>
                        <td class="info-label">Alert Triggered At</td>
                        <td class="info-value">{{ $alertData['alert_time'] }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Monitoring Period</td>
                        <td class="info-value">Last <strong>1 Hour</strong></td>
                    </tr>
                    <tr>
                        <td class="info-label">Check Window</td>
                        <td class="info-value">{{ $alertData['check_from'] }} to {{ $alertData['check_to'] }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Orders Found</td>
                        <td class="info-value"><strong style="color: #c62828;">0 Orders</strong></td>
                    </tr>
                </tbody>
            </table>

            <!-- Last Order Information -->
            @if(isset($alertData['last_order']) && $alertData['last_order'])
            <div class="last-order-box">
                <h3>📦 Last Order Received</h3>
                <table class="info-table" style="margin: 10px 0;">
                    <tbody>
                        <tr>
                            <td class="info-label">Order Number</td>
                            <td class="info-value">{{ $alertData['last_order']['order_id'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">AWB Number</td>
                            <td class="info-value">{{ $alertData['last_order']['delivery_partner_awb'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Created At</td>
                            <td class="info-value">{{ $alertData['last_order']['created_at'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Time Since Last Order</td>
                            <td class="info-value"><strong style="color: #e65100;">{{ $alertData['time_since_last_order'] ?? 'N/A' }}</strong></td>
                        </tr>
                        <tr>
                            <td class="info-label">Status</td>
                            <td class="info-value">{{ $alertData['last_order']['mapped_status'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Consignee</td>
                            <td class="info-value">{{ $alertData['last_order']['consignee'] ?? 'N/A' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @else
            <div class="no-orders-box">
                <h3>⚠️ No Previous Orders Found</h3>
                <p>No orders from SAVANA client found in the system, or unable to retrieve last order information.</p>
            </div>
            @endif

            <!-- Business Impact -->
            <div class="warning-box">
                <h3>⚠️ Potential Business Impact</h3>
                <ul style="margin: 10px 0; padding-left: 25px;">
                    <li><strong>Order Processing:</strong> Client may be unable to create new orders</li>
                    <li><strong>API Integration:</strong> Potential API connectivity or authentication issues</li>
                    <li><strong>Client System:</strong> SAVANA's order management system may be down</li>
                    <li><strong>Revenue Impact:</strong> Loss of order volume during the downtime period</li>
                </ul>
            </div>

            <!-- Immediate Actions -->
            <div class="action-items">
                <h3>🔧 Immediate Actions Required</h3>
                <ul>
                    <li><strong>Contact SAVANA Client:</strong> Verify if their order creation system is operational</li>
                    <li><strong>Check API Logs:</strong> Review WebserviceController logs for any failed requests from SAVANA</li>
                    <li><strong>Verify API Credentials:</strong> Ensure SAVANA's API key and credentials are active</li>
                    <li><strong>Database Connection:</strong> Check for any MySQL connection errors in the logs</li>
                    <li><strong>Network Issues:</strong> Verify if there are any network connectivity issues</li>
                    <li><strong>Server Health:</strong> Check overall server health and resource availability</li>
                    <li><strong>Recent Changes:</strong> Review any recent code deployments or configuration changes</li>
                </ul>
            </div>

            <!-- Troubleshooting Checklist -->
            <div class="action-items" style="background-color: #f3e5f5; border-left-color: #9c27b0;">
                <h3 style="color: #6a1b9a;">📋 Troubleshooting Checklist</h3>
                <ul>
                    <li>✅ Check Laravel logs: <code>storage/logs/laravel.log</code></li>
                    <li>✅ Check WebserviceController logs for SAVANA requests</li>
                    <li>✅ Verify SAVANA API credentials in users table</li>
                    <li>✅ Test SAVANA API endpoint manually with their credentials</li>
                    <li>✅ Check MySQL connection status and active connections</li>
                    <li>✅ Review server resource usage (CPU, Memory, Disk)</li>
                    <li>✅ Contact SAVANA technical team to verify their system status</li>
                    <li>✅ Check if other clients are facing similar issues</li>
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
                        <td class="info-value">{{ $alertData['environment'] ?? 'Production' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Server Time</td>
                        <td class="info-value">{{ $alertData['server_time'] ?? date('Y-m-d H:i:s') }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Monitoring Command</td>
                        <td class="info-value"><code>savana:monitor-orders</code></td>
                    </tr>
                    <tr>
                        <td class="info-label">Alert Frequency</td>
                        <td class="info-value">Hourly Check</td>
                    </tr>
                </tbody>
            </table>

            <!-- Contact Information -->
            <div class="warning-box" style="background-color: #e8f5e9; border-color: #66bb6a;">
                <h3 style="color: #2e7d32;">📞 SAVANA Contact Information</h3>
                <p style="margin: 5px 0;"><strong>Email:</strong> lm@urbanic.com, rishi.gaurav@urbanic.com</p>
                <p style="margin: 5px 0;"><strong>Action:</strong> Immediate notification recommended</p>
            </div>

            <p class="timestamp">
                <strong>Alert ID:</strong> {{ $alertData['alert_id'] ?? uniqid('SAVANA_ALERT_') }}<br>
                <strong>Generated:</strong> {{ $alertData['alert_time'] }}<br>
                <strong>Next Check:</strong> {{ $alertData['next_check'] ?? 'In 1 hour' }}
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Clinship Aggregator - Order Monitoring System</strong></p>
            <p>This is an automated alert from the SAVANA order monitoring system.</p>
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
