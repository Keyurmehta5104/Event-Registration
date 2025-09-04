<?php
// Test script to verify Google OAuth configuration
require_once 'config/google_config.php';
require_once 'db/db_connect.php';

echo "<h1>Google OAuth Configuration Test</h1>";

// Test 1: Check if configuration file is loaded
echo "<h2>1. Configuration Test</h2>";
if (defined('GOOGLE_CLIENT_ID') && defined('GOOGLE_CLIENT_SECRET')) {
    echo "✅ Configuration loaded successfully<br>";
    echo "Client ID: " . (strpos(GOOGLE_CLIENT_ID, 'YOUR_') === 0 ? '❌ Not configured' : '✅ Configured') . "<br>";
    echo "Client Secret: " . (strpos(GOOGLE_CLIENT_SECRET, 'YOUR_') === 0 ? '❌ Not configured' : '✅ Configured') . "<br>";
} else {
    echo "❌ Configuration not loaded<br>";
}

// Test 2: Check database connection
echo "<h2>2. Database Connection Test</h2>";
if ($connection) {
    echo "✅ Database connection successful<br>";
    
    // Check if user table has Google OAuth columns
    $result = mysqli_query($connection, "DESCRIBE user");
    $columns = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $columns[] = $row['Field'];
    }
    
    $required_columns = ['google_id', 'google_email', 'google_name', 'google_picture', 'auth_provider'];
    $missing_columns = array_diff($required_columns, $columns);
    
    if (empty($missing_columns)) {
        echo "✅ Database schema updated for Google OAuth<br>";
    } else {
        echo "❌ Missing database columns: " . implode(', ', $missing_columns) . "<br>";
        echo "Run the SQL in db/update_user_table.sql to fix this.<br>";
    }
} else {
    echo "❌ Database connection failed<br>";
}

// Test 3: Check if CURL is available
echo "<h2>3. CURL Test</h2>";
if (function_exists('curl_init')) {
    echo "✅ CURL is available<br>";
} else {
    echo "❌ CURL is not available. Install CURL extension for PHP.<br>";
}

// Test 4: Check file permissions
echo "<h2>4. File Permissions Test</h2>";
$files_to_check = [
    'config/google_config.php',
    'google_auth.php',
    'google_callback.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file missing<br>";
    }
}

// Test 5: Generate OAuth URL
echo "<h2>5. OAuth URL Test</h2>";
try {
    $auth_url = getGoogleAuthUrl();
    echo "✅ OAuth URL generated: " . substr($auth_url, 0, 100) . "...<br>";
} catch (Exception $e) {
    echo "❌ Error generating OAuth URL: " . $e->getMessage() . "<br>";
}

echo "<h2>Next Steps:</h2>";
echo "1. Configure your Google OAuth credentials in config/google_config.php<br>";
echo "2. Update your database schema if needed<br>";
echo "3. Test the Google Sign Up button on register.html<br>";

mysqli_close($connection);
?> 