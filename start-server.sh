#!/bin/bash
echo "Starting Clinship PHP Application..."
echo "Access your application at: http://localhost:8000"
echo "Press Ctrl+C to stop the server"
echo "----------------------------------------"

php -d display_errors=0 -d log_errors=0 -d error_reporting=0 -S 0.0.0.0:8000 server.php