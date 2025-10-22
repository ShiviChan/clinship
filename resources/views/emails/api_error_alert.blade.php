<!DOCTYPE html>
<html>
<head>
    <title>🚨 URGENT: External API Error Alert</title>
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
            max-width: 800px;
            padding: 30px;
        }
        .header {
            background-color: #dc3545;
            color: white;
            padding: 20px;
            border-radius: 8px 8px 0 0;
            margin: -30px -30px 30px -30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .alert-section {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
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
            word-break: break-all;
        }
        .error-details {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .priority {
            background-color: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: bold;
            display: inline-block;
            margin: 10px 0;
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
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            font-weight: bold;
        }
        pre {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 15px;
            white-space: pre-wrap;
            word-wrap: break-word;
            font-size: 12px;
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚨 URGENT: External API Error Alert</h1>
            <p style="margin: 10px 0 0 0;">Immediate attention required for system stability</p>
        </div>

        <div class="alert-section">
            <h2 style="color: #721c24; margin-top: 0;">⚠️ CRITICAL SYSTEM ALERT</h2>
            <p><strong>An external API call has failed and requires immediate attention from the technical team.</strong></p>
            <span class="priority">HIGH PRIORITY</span>
        </div>

        <div class="action-required">
            🔧 <strong>ACTION REQUIRED:</strong> Please investigate and resolve this API error immediately to prevent service disruption.
        </div>

        <table class="info-table">
            <tr>
                <th colspan="2">📊 Error Summary</th>
            </tr>
            <tr>
                <td><strong>API Name</strong></td>
                <td>{{ $errorData['api_name'] ?? 'Unknown API' }}</td>
            </tr>
            <tr>
                <td><strong>Error Timestamp</strong></td>
                <td>{{ $errorData['timestamp'] ?? date('Y-m-d H:i:s') }}</td>
            </tr>
            <tr>
                <td><strong>Customer Code</strong></td>
                <td>{{ $errorData['customer_code'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Order Number</strong></td>
                <td>{{ $errorData['order_number'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>AWB Number</strong></td>
                <td>{{ $errorData['awb_number'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>API Endpoint</strong></td>
                <td>{{ $errorData['api_url'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>HTTP Status Code</strong></td>
                <td>
                    @if(isset($errorData['http_status']))
                        <span style="color: #dc3545; font-weight: bold;">{{ $errorData['http_status'] }}</span>
                    @else
                        N/A
                    @endif
                </td>
            </tr>
        </table>

        <div class="error-details">
            <h3 style="color: #856404; margin-top: 0;">🐛 Error Details</h3>
            <p><strong>Error Message:</strong></p>
            <pre>{{ $errorData['error_message'] ?? 'No specific error message available' }}</pre>
            
            @if(isset($errorData['exception_trace']))
            <p><strong>Exception Trace:</strong></p>
            <pre>{{ $errorData['exception_trace'] }}</pre>
            @endif
        </div>

        @if(isset($errorData['amazon_request_payload']))
        <table class="info-table">
            <tr>
                <th>📤 Amazon API Request Payload (What We Sent to Amazon)</th>
            </tr>
            <tr>
                <td>
                    <pre>{{ is_array($errorData['amazon_request_payload']) ? json_encode($errorData['amazon_request_payload'], JSON_PRETTY_PRINT) : $errorData['amazon_request_payload'] }}</pre>
                </td>
            </tr>
        </table>
        @endif

        @if(isset($errorData['client_request_payload']))
        <table class="info-table">
            <tr>
                <th>📥 Client Request Payload (What Savana Sent to Us)</th>
            </tr>
            <tr>
                <td>
                    <pre>{{ is_array($errorData['client_request_payload']) ? json_encode($errorData['client_request_payload'], JSON_PRETTY_PRINT) : $errorData['client_request_payload'] }}</pre>
                </td>
            </tr>
        </table>
        @endif

        @if(isset($errorData['request_payload']) && !isset($errorData['amazon_request_payload']) && !isset($errorData['client_request_payload']))
        <table class="info-table">
            <tr>
                <th>📤 Request Payload</th>
            </tr>
            <tr>
                <td>
                    <pre>{{ is_array($errorData['request_payload']) ? json_encode($errorData['request_payload'], JSON_PRETTY_PRINT) : $errorData['request_payload'] }}</pre>
                </td>
            </tr>
        </table>
        @endif

        @if(isset($errorData['response_body']))
        <table class="info-table">
            <tr>
                <th>📥 API Response</th>
            </tr>
            <tr>
                <td>
                    <pre>{{ is_array($errorData['response_body']) ? json_encode($errorData['response_body'], JSON_PRETTY_PRINT) : $errorData['response_body'] }}</pre>
                </td>
            </tr>
        </table>
        @endif

        <table class="info-table">
            <tr>
                <th colspan="2">🔧 Debugging Information</th>
            </tr>
            <tr>
                <td><strong>Server Environment</strong></td>
                <td>{{ app()->environment() }}</td>
            </tr>
            <tr>
                <td><strong>Application URL</strong></td>
                <td>{{ config('app.url') }}</td>
            </tr>
            <tr>
                <td><strong>Order ID (Internal)</strong></td>
                <td>{{ $errorData['order_id'] ?? 'N/A' }}</td>
            </tr>
            @if(isset($errorData['user_agent']))
            <tr>
                <td><strong>User Agent</strong></td>
                <td>{{ $errorData['user_agent'] }}</td>
            </tr>
            @endif
        </table>

        <div class="action-required">
            <h3 style="margin-top: 0;">📋 Immediate Actions Required:</h3>
            <ul style="margin: 10px 0;">
                <li>🔍 <strong>Investigate:</strong> Check API documentation and connectivity</li>
                <li>🔄 <strong>Retry:</strong> Verify if this is a temporary or permanent failure</li>
                <li>📞 <strong>Contact:</strong> Reach out to the external API provider if needed</li>
                <li>📊 <strong>Monitor:</strong> Check system logs for similar errors</li>
                <li>✅ <strong>Resolve:</strong> Fix the root cause and confirm system is operational</li>
            </ul>
        </div>

        <div class="footer">
            <p><strong>This is an automated alert from the Clinship Aggregator System.</strong></p>
            <p>📧 <strong>Email generated at:</strong> {{ date('Y-m-d H:i:s T') }}</p>
            <p>🖥️ <strong>Generated by:</strong> {{ php_uname('n') }}</p>
            <p>⚡ <strong>System Status:</strong> Monitoring active external API integrations</p>
            
            @if(isset($errorData['retries_attempted']))
            <p>🔄 <strong>Retry Attempts:</strong> {{ $errorData['retries_attempted'] }}</p>
            @endif
            
            <hr style="margin: 20px 0;">
            <p style="font-size: 12px; color: #6c757d;">
                This alert was sent to ensure rapid response to system issues. 
                Please do not reply to this email. For technical support, contact the development team directly.
            </p>
        </div>
    </div>
</body>
</html>