<?php

// Simple script to test email configuration
require_once __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Mail;

try {
    echo "Testing email configuration...\n";
    
    Mail::raw('Test email from Amazon tracking system - ' . date('Y-m-d H:i:s'), function($message) {
        $message->to('shivichan95@gmail.com')
                ->subject('Test Email - Amazon Tracking System - ' . date('Y-m-d H:i:s'));
    });
    
    echo "✓ Email sent successfully!\n";
    echo "Check your inbox: shivichan95@gmail.com\n";
    
} catch (Exception $e) {
    echo "❌ Email failed: " . $e->getMessage() . "\n";
    echo "Error details: " . $e->getTraceAsString() . "\n";
}