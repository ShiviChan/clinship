<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\ApiErrorAlert;
use App\Mail\MySqlConnectionAlert;
use Illuminate\Database\QueryException;

class ApiErrorAlertService
{
    /**
     * Stakeholder email addresses for API error notifications
     */
    private static $stakeholderEmails = [
        'it@asnmcare.com',
        'jyotsna.saxena@asnmcare.com', 
        'vivek.jadon@asnmcare.com',
        'piyush@asnmcare.com',
        'riteshsr@asnmcare.com',
        'shivichan95@gmail.com' // Adding the developer
    ];

    /**
     * Send instant error notification email to stakeholders
     *
     * @param array $errorData
     * @return bool
     */
    public static function sendErrorAlert(array $errorData): bool
    {
        try {
            // Ensure timestamp is set
            if (!isset($errorData['timestamp'])) {
                $errorData['timestamp'] = date('Y-m-d H:i:s');
            }

            // Ensure API name is set
            if (!isset($errorData['api_name'])) {
                $errorData['api_name'] = 'External API';
            }

            // Log the error for debugging
            Log::error('API Error Alert Triggered', $errorData);

            // Send email to all stakeholders
            Mail::to(self::$stakeholderEmails[0]) // Primary recipient
                ->cc(array_slice(self::$stakeholderEmails, 1)) // CC the rest
                ->send(new ApiErrorAlert($errorData));

            Log::info('API error alert email sent successfully to stakeholders', [
                'recipients' => self::$stakeholderEmails,
                'api_name' => $errorData['api_name'],
                'error' => $errorData['error_message'] ?? 'Unknown error'
            ]);

            return true;

        } catch (\Exception $e) {
            // Log email sending failure - don't let email failures crash the API
            Log::error('Failed to send API error alert email', [
                'error' => $e->getMessage(),
                'original_error_data' => $errorData
            ]);
            
            return false;
        }
    }

    /**
     * Format exception data for email alert
     *
     * @param \Exception $exception
     * @param array $additionalData
     * @return array
     */
    public static function formatExceptionData(\Exception $exception, array $additionalData = []): array
    {
        $errorData = [
            'api_name' => $additionalData['api_name'] ?? 'External API',
            'timestamp' => date('Y-m-d H:i:s'),
            'error_message' => $exception->getMessage(),
            'exception_trace' => $exception->getTraceAsString(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ];

        // Add additional context data
        return array_merge($errorData, $additionalData);
    }

    /**
     * Format HTTP request/response error data for email alert
     *
     * @param \GuzzleHttp\Exception\RequestException $exception
     * @param array $additionalData
     * @return array
     */
    public static function formatHttpErrorData(\GuzzleHttp\Exception\RequestException $exception, array $additionalData = []): array
    {
        $errorData = [
            'api_name' => $additionalData['api_name'] ?? 'External API',
            'timestamp' => date('Y-m-d H:i:s'),
            'error_message' => $exception->getMessage(),
            'exception_trace' => $exception->getTraceAsString(),
        ];

        // Add HTTP-specific data if response exists
        if ($exception->hasResponse()) {
            $response = $exception->getResponse();
            $errorData['http_status'] = $response->getStatusCode();
            $errorData['response_body'] = $response->getBody()->getContents();
            
            // Reset body stream for any subsequent reads
            if ($response->getBody()->isSeekable()) {
                $response->getBody()->rewind();
            }
        }

        // Add request data if available
        if ($exception->getRequest()) {
            $request = $exception->getRequest();
            $errorData['api_url'] = (string) $request->getUri();
            $errorData['http_method'] = $request->getMethod();
            
            // Safely get request body
            if ($request->getBody()) {
                $errorData['request_payload'] = (string) $request->getBody();
            }
        }

        // Add additional context data
        return array_merge($errorData, $additionalData);
    }

    /**
     * Send a quick test alert to verify email configuration
     *
     * @return bool
     */
    public static function sendTestAlert(): bool
    {
        $testData = [
            'api_name' => 'Test API',
            'timestamp' => date('Y-m-d H:i:s'),
            'error_message' => 'This is a test alert to verify the email notification system is working correctly.',
            'customer_code' => 'TEST',
            'order_number' => 'TEST_ORDER_' . time(),
            'awb_number' => 'TEST_AWB_' . time(),
            'api_url' => 'https://test-api.example.com/test',
            'http_status' => 'TEST',
            'request_payload' => ['test' => 'data'],
            'response_body' => ['message' => 'This is a test response']
        ];

        return self::sendErrorAlert($testData);
    }

    /**
     * Check if the exception is a MySQL connection error
     *
     * @param \Exception $exception
     * @return bool
     */
    public static function isMySqlConnectionError(\Exception $exception): bool
    {
        if (!($exception instanceof QueryException) && !($exception instanceof \PDOException)) {
            return false;
        }

        $errorMessage = $exception->getMessage();

        // MySQL connection error patterns
        $connectionErrorPatterns = [
            'Connection timed out',
            'SQLSTATE[HY000] [2002]',
            'SQLSTATE[HY000] [2003]', // Can't connect to MySQL server
            'SQLSTATE[HY000] [2006]', // MySQL server has gone away
            'SQLSTATE[08S01]',         // Communication link failure
            'SQLSTATE[08004]',         // Server rejected connection
            'Lost connection',
            'Too many connections',
            'Can\'t connect to MySQL',
            'MySQL server has gone away',
            'Connection refused',
            'No such file or directory', // Unix socket connection error
        ];

        // Check if error message matches any connection error pattern
        foreach ($connectionErrorPatterns as $pattern) {
            if (stripos($errorMessage, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Send MySQL connection error alert to IT team
     *
     * @param \Exception $exception
     * @param array $context
     * @return bool
     */
    public static function sendMySqlConnectionAlert(\Exception $exception, array $context = []): bool
    {
        try {
            // Extract SQL query from QueryException if available
            $sqlQuery = null;
            if ($exception instanceof QueryException) {
                $sqlQuery = $exception->getSql();
                if ($sqlQuery && method_exists($exception, 'getBindings')) {
                    $bindings = $exception->getBindings();
                    if (!empty($bindings)) {
                        $sqlQuery .= "\nBindings: " . json_encode($bindings);
                    }
                }
            }

            // Get error code
            $errorCode = $exception->getCode();
            if ($exception instanceof QueryException && method_exists($exception, 'errorInfo')) {
                $errorInfo = $exception->errorInfo;
                if (isset($errorInfo[1])) {
                    $errorCode = $errorInfo[1];
                }
            }

            // Format stack trace (limit to last 50 lines)
            $stackTrace = $exception->getTraceAsString();
            $stackLines = explode("\n", $stackTrace);
            if (count($stackLines) > 50) {
                $stackLines = array_slice($stackLines, -50);
                array_unshift($stackLines, "... (showing last 50 lines of stack trace)");
            }
            $formattedStackTrace = implode("\n", $stackLines);

            // Prepare comprehensive error data
            $errorData = [
                'timestamp' => date('Y-m-d H:i:s'),
                'environment' => app()->environment(),
                'error_message' => $exception->getMessage(),
                'error_code' => $errorCode,
                'exception_type' => get_class($exception),
                'method' => $context['method'] ?? 'Unknown Method',
                'sql_query' => $sqlQuery,
                'stack_trace' => $formattedStackTrace,

                // Database connection details
                'db_host' => config('database.connections.mysql.host'),
                'db_name' => config('database.connections.mysql.database'),

                // Request context
                'order_number' => $context['order_number'] ?? null,
                'customer_code' => $context['customer_code'] ?? null,
                'awb_number' => $context['awb_number'] ?? null,
                'consignee_name' => $context['consignee_name'] ?? null,

                // Request payload
                'request_payload' => isset($context['request_payload'])
                    ? (is_array($context['request_payload'])
                        ? $context['request_payload']
                        : json_decode($context['request_payload'], true))
                    : null,

                // Request metadata
                'request_ip' => request()->ip() ?? null,
                'user_agent' => request()->header('User-Agent') ?? null,
            ];

            // Send email alert specifically to IT team
            Mail::to('it@asnmcare.com')->send(new MySqlConnectionAlert($errorData));

            Log::info("[DB_ALERT] MySQL connection error alert sent successfully to it@asnmcare.com", [
                'method' => $errorData['method'],
                'error_code' => $errorCode,
                'order_number' => $context['order_number'] ?? null
            ]);

            return true;

        } catch (\Exception $mailException) {
            // If email sending fails, log the error but don't throw
            Log::error("[DB_ALERT] Failed to send MySQL connection alert email: " . $mailException->getMessage(), [
                'original_error' => $exception->getMessage(),
                'mail_error' => $mailException->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Handle database exception - check if it's a connection error and send appropriate alert
     *
     * @param \Exception $exception
     * @param array $context
     * @return bool True if it was a connection error
     */
    public static function handleDatabaseError(\Exception $exception, array $context = []): bool
    {
        if (self::isMySqlConnectionError($exception)) {
            Log::error("[DB_CONNECTION_ERROR] MySQL connection error detected in {$context['method']}", [
                'error' => $exception->getMessage(),
                'error_code' => $exception->getCode(),
                'order_number' => $context['order_number'] ?? null
            ]);

            // Send MySQL-specific alert email
            self::sendMySqlConnectionAlert($exception, $context);

            return true;
        }

        return false;
    }
}