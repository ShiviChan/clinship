#!/bin/bash

# Clinship Laravel Application Startup Script
# Compatible with PHP 7.3 and Laravel 5.4

echo "🚀 Starting Clinship Laravel Application..."
echo "=================================================="
echo "Framework: Laravel 5.4"
echo "PHP Version: 7.3.33"
echo "Server: http://localhost:8000"
echo "=================================================="
echo ""
echo "✅ Setting PHP 7.3 environment..."

# Set PHP 7.3 path
export PATH="/opt/homebrew/opt/php@7.3/bin:$PATH"

# Verify PHP version
echo "Current PHP version:"
php --version | head -1

echo ""
echo "✅ Starting Laravel development server..."
echo "   Access your application at: http://localhost:8000"
echo "   Press Ctrl+C to stop the server"
echo ""

# Start Laravel server
php artisan serve --host=0.0.0.0 --port=8000