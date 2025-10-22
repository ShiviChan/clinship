<!DOCTYPE html>
<html>
<head>
    <title>🚨 CRITICAL: MySQL Connection Error Alert</title>
    <style type="text/css">
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin: 0 auto;
            max-width: 900px;
            padding: 30px;
        }
        .header {
            background-color: #721c24;
            color: white;
            padding: 20px;
            border-radius: 8px 8px 0 0;
            margin: -30px -30px 30px -30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 26px;
        }
        .critical-alert {
            background-color: #f8d7da;
            border: 2px solid #dc3545;
            border-radius: 4px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }
        .info-table {
            background-color: #f8f9fa;
            border-collapse: collapse;
            width: 100%;
            margin: 20px 0;
        }
        .info-table th {
            background-color: #343a40;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        .info-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            word-break: break-word;
        }
        .error-details {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .priority {
            background-color: #dc3545;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
            margin: 10px 0;
            font-size: 16px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            color: #6c757d;
            font-size: 14px;
        }
        .action-required {
            background-color: #721c24;
            color: white;
            padding: 20px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .action-required h3 {
            margin-top: 0;
            color: white;
        }
        .action-required ul {
            margin: 15px 0;
            padding-left: 20px;
        }
        .action-required li {
            margin: 8px 0;
        }
        pre {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 15px;
            white-space: pre-wrap;
            word-wrap: break-word;
            font-size: 12px;
            max-height: 400px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
        }
        .db-info {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .impact-warning {
            background-color: #f8d7da;
            border-left: 5px solid #dc3545;
            padding: 15px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚨 CRITICAL: MySQL Database Connection Error</h1>
            <p style="margin: 10px 0 0 0;">Database connectivity issue detected - Immediate action required</p>
        </div>

        <div class="critical-alert">
            <h2 style="color: #721c24; margin-top: 0;">⚠️ DATABASE CONNECTION FAILURE</h2>
            <p style="font-size: 16px; margin: 10px 0;"><strong>A MySQL connection error has occurred in the production system.</strong></p>
            <p style="font-size: 14px; margin: 10px 0;">This error prevents order processing and requires immediate attention from the technical team.</p>
            <span class="priority">CRITICAL PRIORITY</span>
        </div>

        <div class="action-required">
            <h3>🔥 IMMEDIATE ACTION REQUIRED</h3>
            <p style="font-size: 15px;"><strong>Database connectivity is essential for order processing. Please investigate and resolve immediately.</strong></p>
        </div>

        <table class="info-table">
            <tr>
                <th colspan="2">📊 Error Summary</th>
            </tr>
            <tr>
                <td style="width: 30%;"><strong>Error Type</strong></td>
                <td><span style="color: #dc3545; font-weight: bold;">MySQL Connection Error</span></td>
            </tr>
            <tr>
                <td><strong>Timestamp</strong></td>
                <td>{{ $errorData['timestamp'] ?? date('Y-m-d H:i:s') }}</td>
            </tr>
            <tr>
                <td><strong>Controller Method</strong></td>
                <td>{{ $errorData['method'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Error Code</strong></td>
                <td><code style="color: #dc3545;">{{ $errorData['error_code'] ?? 'N/A' }}</code></td>
            </tr>
            <tr>
                <td><strong>Server Environment</strong></td>
                <td>{{ $errorData['environment'] ?? app()->environment() }}</td>
            </tr>
        </table>

        <div class="impact-warning">
            <h3 style="color: #721c24; margin-top: 0;">⚠️ Business Impact</h3>
            <p><strong>Order Processing Status:</strong> <span style="color: #dc3545;">AFFECTED</span></p>
            <p>This error occurred while processing an order from <strong>{{ $errorData['customer_code'] ?? 'External Client' }}</strong>.</p>
            <ul style="margin: 10px 0;">
                <li>Order creation has failed</li>
                <li>Customer API request could not be fulfilled</li>
                <li>Database transaction was rolled back</li>
                <li>Order data has been saved to failed_orders table for retry</li>
            </ul>
        </div>

        <table class="info-table">
            <tr>
                <th colspan="2">📦 Affected Order Details</th>
            </tr>
            @if(isset($errorData['order_number']))
            <tr>
                <td style="width: 30%;"><strong>Order Number</strong></td>
                <td>{{ $errorData['order_number'] }}</td>
            </tr>
            @endif
            @if(isset($errorData['customer_code']))
            <tr>
                <td><strong>Customer Code</strong></td>
                <td>{{ $errorData['customer_code'] }}</td>
            </tr>
            @endif
            @if(isset($errorData['awb_number']))
            <tr>
                <td><strong>AWB Number</strong></td>
                <td>{{ $errorData['awb_number'] }}</td>
            </tr>
            @endif
            @if(isset($errorData['consignee_name']))
            <tr>
                <td><strong>Consignee Name</strong></td>
                <td>{{ $errorData['consignee_name'] }}</td>
            </tr>
            @endif
        </table>

        <div class="db-info">
            <h3 style="color: #004085; margin-top: 0;">🗄️ Database Connection Details</h3>
            <table style="width: 100%; border: none;">
                <tr>
                    <td style="border: none; padding: 5px;"><strong>Database Host:</strong></td>
                    <td style="border: none; padding: 5px;">{{ $errorData['db_host'] ?? config('database.connections.mysql.host') }}</td>
                </tr>
                <tr>
                    <td style="border: none; padding: 5px;"><strong>Database Name:</strong></td>
                    <td style="border: none; padding: 5px;">{{ $errorData['db_name'] ?? config('database.connections.mysql.database') }}</td>
                </tr>
                <tr>
                    <td style="border: none; padding: 5px;"><strong>Connection Status:</strong></td>
                    <td style="border: none; padding: 5px;"><span style="color: #dc3545; font-weight: bold;">FAILED</span></td>
                </tr>
            </table>
        </div>

        <div class="error-details">
            <h3 style="color: #856404; margin-top: 0;">🐛 Technical Error Details</h3>
            <p><strong>Error Message:</strong></p>
            <pre>{{ $errorData['error_message'] ?? 'No specific error message available' }}</pre>

            @if(isset($errorData['sql_query']))
            <p><strong>Failed SQL Query:</strong></p>
            <pre>{{ $errorData['sql_query'] }}</pre>
            @endif

            @if(isset($errorData['exception_type']))
            <p><strong>Exception Type:</strong></p>
            <pre>{{ $errorData['exception_type'] }}</pre>
            @endif
        </div>

        @if(isset($errorData['stack_trace']))
        <table class="info-table">
            <tr>
                <th>📜 Stack Trace (Last 50 lines)</th>
            </tr>
            <tr>
                <td>
                    <pre>{{ $errorData['stack_trace'] }}</pre>
                </td>
            </tr>
        </table>
        @endif

        @if(isset($errorData['request_payload']))
        <table class="info-table">
            <tr>
                <th>📥 Request Payload (Received from Client)</th>
            </tr>
            <tr>
                <td>
                    <pre>{{ is_array($errorData['request_payload']) ? json_encode($errorData['request_payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $errorData['request_payload'] }}</pre>
                </td>
            </tr>
        </table>
        @endif

        <div class="action-required">
            <h3>📋 Troubleshooting Checklist</h3>
            <ul>
                <li>🔍 <strong>Check Database Server:</strong> Verify MySQL service is running on {{ $errorData['db_host'] ?? 'database server' }}</li>
                <li>🔌 <strong>Network Connectivity:</strong> Test connection from application server to database server</li>
                <li>⏱️ <strong>Connection Timeout:</strong> Review timeout settings in database configuration</li>
                <li>👥 <strong>Connection Pool:</strong> Check if max connections limit has been reached</li>
                <li>🔑 <strong>Credentials:</strong> Verify database username and password are correct</li>
                <li>🔒 <strong>Firewall Rules:</strong> Ensure database port (3306) is accessible</li>
                <li>💾 <strong>Disk Space:</strong> Check available disk space on database server</li>
                <li>📊 <strong>Server Load:</strong> Monitor CPU and memory usage on database server</li>
                <li>🔄 <strong>Retry Failed Order:</strong> Once resolved, retry the failed order from failed_orders table</li>
            </ul>
        </div>

        <table class="info-table">
            <tr>
                <th colspan="2">🔧 System Information</th>
            </tr>
            <tr>
                <td style="width: 30%;"><strong>Application Environment</strong></td>
                <td>{{ app()->environment() }}</td>
            </tr>
            <tr>
                <td><strong>Application URL</strong></td>
                <td>{{ config('app.url') }}</td>
            </tr>
            <tr>
                <td><strong>Server Hostname</strong></td>
                <td>{{ php_uname('n') }}</td>
            </tr>
            <tr>
                <td><strong>PHP Version</strong></td>
                <td>{{ phpversion() }}</td>
            </tr>
            <tr>
                <td><strong>Laravel Version</strong></td>
                <td>{{ app()->version() }}</td>
            </tr>
            @if(isset($errorData['request_ip']))
            <tr>
                <td><strong>Request IP Address</strong></td>
                <td>{{ $errorData['request_ip'] }}</td>
            </tr>
            @endif
            @if(isset($errorData['user_agent']))
            <tr>
                <td><strong>User Agent</strong></td>
                <td>{{ $errorData['user_agent'] }}</td>
            </tr>
            @endif
        </table>

        <div class="action-required">
            <h3>🎯 Recovery Steps</h3>
            <ol style="margin: 15px 0; padding-left: 20px; line-height: 1.8;">
                <li><strong>Immediate:</strong> Verify database server status and connectivity</li>
                <li><strong>Investigate:</strong> Check application and database logs for additional errors</li>
                <li><strong>Fix:</strong> Resolve the database connection issue</li>
                <li><strong>Test:</strong> Verify database connectivity is restored</li>
                <li><strong>Retry:</strong> Process failed orders from the failed_orders table</li>
                <li><strong>Monitor:</strong> Watch for similar errors in the next 24 hours</li>
                <li><strong>Document:</strong> Record root cause and resolution for future reference</li>
            </ol>
        </div>

        <div class="footer">
            <p><strong>This is an automated critical alert from the Clinship Aggregator System.</strong></p>
            <p>📧 <strong>Alert generated at:</strong> {{ date('Y-m-d H:i:s T') }}</p>
            <p>🖥️ <strong>Generated by:</strong> {{ php_uname('n') }}</p>
            <p>⚡ <strong>Alert Type:</strong> Database Connection Error</p>
            <p>📮 <strong>Sent to:</strong> it@asnmcare.com</p>

            <hr style="margin: 20px 0;">
            <p style="font-size: 12px; color: #6c757d;">
                <strong>⚠️ IMPORTANT:</strong> This is a critical system alert. Database connectivity issues can impact order processing and business operations.
                Please prioritize this issue and resolve it as soon as possible.
            </p>
            <p style="font-size: 12px; color: #6c757d;">
                This alert was automatically generated by the error monitoring system.
                Please do not reply to this email. For technical support, contact the development team directly.
            </p>
        </div>
    </div>
</body>
</html>
