<?php
echo "✅ PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Current Time: " . date('Y-m-d H:i:s') . "<br>";
echo "Working Directory: " . getcwd() . "<br>";

// Test if we can access Laravel
if (file_exists(__DIR__.'/../bootstrap/autoload.php')) {
    echo "✅ Laravel bootstrap files found<br>";
    try {
        require __DIR__.'/../bootstrap/autoload.php';
        echo "✅ Autoloader loaded successfully<br>";
    } catch (Exception $e) {
        echo "❌ Autoloader error: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ Laravel bootstrap files not found<br>";
}

if (file_exists(__DIR__.'/../.env')) {
    echo "✅ Environment file exists<br>";
} else {
    echo "❌ Environment file missing<br>";
}
?>