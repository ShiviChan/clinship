<!DOCTYPE html>
<html>

<head>
    <title>Amazon Tracking - Execution Summary</title>
    <style type="text/css">
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        
        .header {
            background-color: #f4f4f4;
            padding: 15px;
            border-left: 4px solid #007cba;
            margin-bottom: 20px;
        }
        
        .status-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .status-failed {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .metrics-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        
        .metrics-table th {
            background-color: #007cba;
            color: white;
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        .metrics-table td {
            padding: 8px;
            border: 1px solid #ddd;
            text-align: center;
        }
        
        .metrics-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .warning {
            background-color: #fff3cd;
            color: #856404;
            padding: 10px;
            border-left: 4px solid #ffc107;
            margin: 10px 0;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-left: 4px solid #dc3545;
            margin: 10px 0;
        }
        
        .awb-list {
            background-color: #f8f9fa;
            padding: 10px;
            border: 1px solid #e9ecef;
            margin: 10px 0;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .awb-list ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .section {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #e9ecef;
            border-radius: 5px;
        }
        
        .section h3 {
            margin-top: 0;
            color: #007cba;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>

<body>
    <div class="header {{ $completed_successfully ? 'status-success' : 'status-failed' }}">
        <h2>📊 Amazon Tracking Cron Execution Summary</h2>
        <p><strong>Status:</strong> {{ $completed_successfully ? '✓ COMPLETED SUCCESSFULLY' : '❌ FAILED TO COMPLETE' }}</p>
        <p><strong>Execution Time:</strong> {{ $execution_time }} seconds</p>
        <p><strong>Date:</strong> {{ $date }}</p>
        <p><strong>Date Range:</strong> {{ $date_range }}</p>
    </div>

    <div class="section">
        <h3>📈 Processing Metrics</h3>
        <table class="metrics-table">
            <tr>
                <th>Metric</th>
                <th>Count</th>
                <th>Percentage</th>
            </tr>
            <tr>
                <td>Total Orders Found</td>
                <td>{{ $total_orders }}</td>
                <td>100%</td>
            </tr>
            <tr>
                <td>Successfully Processed</td>
                <td>{{ $processed_orders }}</td>
                <td>{{ $processing_rate }}%</td>
            </tr>
            <tr>
                <td>Database Updates Made</td>
                <td>{{ $updated_orders }}</td>
                <td>{{ $update_rate }}%</td>
            </tr>
            <tr>
                <td>Skipped (Terminal Status)</td>
                <td>{{ $skipped_terminal }}</td>
                <td>{{ $total_orders > 0 ? round(($skipped_terminal / $total_orders) * 100, 1) : 0 }}%</td>
            </tr>
            <tr>
                <td>Skipped (No New Data)</td>
                <td>{{ $skipped_no_new_data }}</td>
                <td>{{ $total_orders > 0 ? round(($skipped_no_new_data / $total_orders) * 100, 1) : 0 }}%</td>
            </tr>
            <tr>
                <td>API Errors</td>
                <td>{{ $api_errors }}</td>
                <td>{{ $processed_orders > 0 ? round(($api_errors / $processed_orders) * 100, 1) : 0 }}%</td>
            </tr>
            <tr>
                <td>Exceptions</td>
                <td>{{ $exceptions }}</td>
                <td>{{ $processed_orders > 0 ? round(($exceptions / $processed_orders) * 100, 1) : 0 }}%</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3>⚡ Performance Metrics</h3>
        <ul>
            <li><strong>Average Time Per Order:</strong> {{ $avg_time_per_order }}s</li>
            <li><strong>Orders Processed Per Second:</strong> {{ $orders_per_second }}</li>
            <li><strong>Processing Rate:</strong> {{ $processing_rate }}% ({{ $processed_orders }}/{{ $total_orders }})</li>
            <li><strong>Update Rate:</strong> {{ $update_rate }}% ({{ $updated_orders }}/{{ $processed_orders }})</li>
            <li><strong>Error Rate:</strong> {{ $error_rate }}% ({{ $api_errors + $exceptions }}/{{ $processed_orders }})</li>
        </ul>
    </div>

    @if($error_rate > 10)
    <div class="warning">
        <strong>⚠️ WARNING:</strong> High error rate detected ({{ $error_rate }}%) - investigate API issues
    </div>
    @endif

    @if($processing_rate < 90 && $total_orders > 10)
    <div class="warning">
        <strong>⚠️ WARNING:</strong> Low processing rate ({{ $processing_rate }}%) - check for systemic issues
    </div>
    @endif

    @if(!$completed_successfully)
    <div class="error">
        <strong>❌ CRITICAL:</strong> Cron execution did not complete - IMMEDIATE ATTENTION REQUIRED<br>
        → Only {{ $processed_orders }}/{{ $total_orders }} orders were processed before failure<br>
        → Check error logs for failure details<br>
        → Manual intervention may be required to process remaining orders
    </div>
    @endif

    @if(!empty($successfully_updated_awbs))
    <div class="section">
        <h3>✅ Successfully Updated AWBs ({{ count($successfully_updated_awbs) }})</h3>
        <div class="awb-list">
            <ul>
                @foreach($successfully_updated_awbs as $awb)
                <li>{{ $awb['awb'] }} | Status: {{ $awb['new_status'] }} | Updated: {{ $awb['updated_at'] }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    @if(!empty($exception_awbs))
    <div class="section">
        <h3>❌ Exception AWBs ({{ count($exception_awbs) }})</h3>
        <div class="awb-list">
            <ul>
                @foreach($exception_awbs as $awb)
                <li>{{ $awb['awb'] }} | Status: {{ $awb['mapped_status'] }} | Error: {{ substr($awb['error'], 0, 100) }}...</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    @if(!empty($api_error_awbs))
    <div class="section">
        <h3>🚫 API Error AWBs ({{ count($api_error_awbs) }})</h3>
        <div class="awb-list">
            <ul>
                @foreach($api_error_awbs as $awb)
                <li>{{ $awb['awb'] }} | Status: {{ $awb['mapped_status'] }} | Error: {{ substr($awb['error'], 0, 100) }}...</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    @if(!empty($status_changes))
    <div class="section">
        <h3>🔄 Status Change Summary ({{ $total_status_changes }} Total Changes)</h3>
        
        @if($total_status_changes > 0)
        <div style="margin-bottom: 15px;">
            <strong>📊 Status Change Breakdown:</strong>
            <table class="metrics-table" style="margin-top: 10px;">
                <tr>
                    <th>Status Change</th>
                    <th>Count</th>
                    <th>Percentage</th>
                    <th>Sample AWBs</th>
                </tr>
                @foreach($status_change_breakdown as $change => $data)
                <tr>
                    <td>{{ $change }}</td>
                    <td>{{ $data['count'] }}</td>
                    <td>{{ $data['percentage'] }}%</td>
                    <td>
                        @if(count($data['awbs']) <= 3)
                            {{ implode(', ', $data['awbs']) }}
                        @else
                            {{ implode(', ', array_slice($data['awbs'], 0, 3)) }}... (+{{ count($data['awbs']) - 3 }} more)
                        @endif
                    </td>
                </tr>
                @endforeach
            </table>
        </div>
        
        @if(!empty($most_common_status_changes))
        <div style="margin-bottom: 15px;">
            <strong>🔝 Top 5 Most Common Status Changes:</strong>
            <ul>
                @foreach($most_common_status_changes as $change => $data)
                <li><strong>{{ $change }}:</strong> {{ $data['count'] }} orders ({{ $data['percentage'] }}%)</li>
                @endforeach
            </ul>
        </div>
        @endif
        
        @if(!empty($critical_status_changes))
        <div style="margin-bottom: 15px;">
            <strong>⚠️ Critical Status Changes (Delivery Related):</strong>
            <ul>
                @foreach($critical_status_changes as $change => $data)
                <li><strong>{{ $change }}:</strong> {{ $data['count'] }} orders ({{ $data['percentage'] }}%)</li>
                @endforeach
            </ul>
        </div>
        @endif
        
        @if(!empty($rto_status_changes))
        <div style="margin-bottom: 15px;">
            <strong>🔄 RTO Status Changes:</strong>
            <ul>
                @foreach($rto_status_changes as $change => $data)
                <li><strong>{{ $change }}:</strong> {{ $data['count'] }} orders ({{ $data['percentage'] }}%)</li>
                @endforeach
            </ul>
        </div>
        @endif
        
        @if(!empty($status_change_details))
        <div style="margin-bottom: 15px;">
            <strong>📋 Status Change Categories:</strong>
            @foreach($status_change_details as $category => $details)
            <div style="margin: 10px 0; padding: 8px; background-color: #f8f9fa; border-left: 3px solid #007cba;">
                <strong>{{ $category }}:</strong> {{ $details['count'] }} changes
                <ul style="margin: 5px 0 0 20px;">
                    @foreach($details['changes'] as $change => $count)
                    <li>{{ $change }}: {{ $count }} orders</li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
        @endif
        
        @else
        <p><em>No status changes detected in this execution.</em></p>
        @endif
    </div>
    @else
    <div class="section">
        <h3>🔄 Status Change Summary</h3>
        <p><em>No status changes detected in this execution.</em></p>
    </div>
    @endif

    @if(!empty($status_distribution))
    <div class="section">
        <h3>📊 Current Status Distribution</h3>
        <table class="metrics-table">
            <tr>
                <th>Status</th>
                <th>Count</th>
                <th>Percentage</th>
            </tr>
            @foreach($status_distribution as $status => $count)
            <tr>
                <td>{{ $status }}</td>
                <td>{{ $count }}</td>
                <td>{{ $status_distribution_percentages[$status] }}%</td>
            </tr>
            @endforeach
        </table>
    </div>
    @endif

    <div class="footer">
        <p><strong>🔄 Next Execution:</strong> {{ $next_execution }}</p>
        <p>This is an automated summary from the Amazon Tracking Cron Job.</p>
        <p><strong>Team Amaze - Clinship Aggregator</strong></p>
    </div>
</body>

</html>