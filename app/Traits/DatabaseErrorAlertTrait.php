<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\MySqlConnectionAlert;
use Illuminate\Database\QueryException;

/**
 * Trait DatabaseErrorAlertTrait
 *
 * Provides methods to detect MySQL connection errors and send alert emails
 * to the IT team with comprehensive error details.
 *
 * Usage: Include this trait in any controller where you want to monitor
 * database connection errors and send alerts.
 */
trait DatabaseErrorAlertTrait
{
    /**
     * Check if the exception is a MySQL connection error
     *
     * @param \Exception $exception
     * @return bool
     */
    protected function isMySqlConnectionError($exception)
    {
        if (!($exception instanceof QueryException)) {
            return false;
        }

        $errorMessage = $exception->getMessage();
        $errorCode = $exception->getCode();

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

        // Check error codes (common MySQL connection error codes)
        $connectionErrorCodes = [2002, 2003, 2006, 2013];
        if (in_array($errorCode, $connectionErrorCodes)) {
            return true;
        }

        return false;
    }

    /**
     * Send MySQL connection error alert email
     *
     * @param \Exception $exception
     * @param array $context Additional context data
     * @return bool Success status
     */
    protected function sendMySqlConnectionAlert($exception, $context = [])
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

            // Prepare comprehensive error data
            $errorData = [
                'timestamp' => date('Y-m-d H:i:s'),
                'environment' => app()->environment(),
                'error_message' => $exception->getMessage(),
                'error_code' => $errorCode,
                'exception_type' => get_class($exception),
                'method' => $context['method'] ?? 'Unknown Method',
                'sql_query' => $sqlQuery,
                'stack_trace' => $this->formatStackTrace($exception->getTraceAsString()),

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

            // Send email alert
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
     * Format stack trace for better readability (limit to last 50 lines)
     *
     * @param string $stackTrace
     * @return string
     */
    private function formatStackTrace($stackTrace)
    {
        $lines = explode("\n", $stackTrace);

        // Take last 50 lines to avoid email being too large
        if (count($lines) > 50) {
            $lines = array_slice($lines, -50);
            array_unshift($lines, "... (showing last 50 lines of stack trace)");
        }

        return implode("\n", $lines);
    }

    /**
     * Handle database exception - check if it's a connection error and send alert
     *
     * This is a convenience method that combines detection and alerting.
     *
     * @param \Exception $exception
     * @param array $context
     * @return bool True if it was a connection error and alert was sent
     */
    protected function handleDatabaseError($exception, $context = [])
    {
        if ($this->isMySqlConnectionError($exception)) {
            Log::error("[DB_CONNECTION_ERROR] MySQL connection error detected in {$context['method']}", [
                'error' => $exception->getMessage(),
                'error_code' => $exception->getCode(),
                'order_number' => $context['order_number'] ?? null
            ]);

            // Send alert email
            $this->sendMySqlConnectionAlert($exception, $context);

            return true;
        }

        return false;
    }
}
