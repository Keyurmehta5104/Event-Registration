<?php
require_once 'config/google_config.php';

echo "=== Google OAuth Configuration Test ===\n\n";

// Check if credentials are still placeholder values
if (strpos(GOOGLE_CLIENT_ID, 'YOUR_ACTUAL_CLIENT_ID') !== false) {
    echo "❌ ERROR: You still have placeholder values in your configuration!\n";
    echo "Please update the following in config/google_config.php:\n";
    echo "- GOOGLE_CLIENT_ID: Replace with your actual Client ID\n";
    echo "- GOOGLE_CLIENT_SECRET: Replace with your actual Client Secret\n\n";
    echo "To get these credentials:\n";
    echo "1. Go to https://console.cloud.google.com/\n";
    echo "2. Create a new project or select existing one\n";
    echo "3. Enable Google+ API (APIs & Services > Library > Google+ API)\n";
    echo "4. Create OAuth 2.0 credentials (APIs & Services > Credentials > Create Credentials > OAuth 2.0 Client IDs)\n";
    echo "5. Set authorized redirect URI to: http://localhost/EventManagement/google_callback.php\n";
    echo "6. Copy the Client ID and Client Secret to your config file\n\n";
    exit;
}

echo "✅ Configuration loaded successfully\n";
echo "Client ID: " . substr(GOOGLE_CLIENT_ID, 0, 20) . "...\n";
echo "Redirect URI: " . GOOGLE_REDIRECT_URI . "\n\n";

// Test if we can generate the auth URL
try {
    $auth_url = getGoogleAuthUrl();
    echo "✅ Auth URL generated successfully\n";
    echo "Auth URL: " . $auth_url . "\n\n";
    
    echo "To test the Google Sign Up:\n";
    echo "1. Open your register.html page\n";
    echo "2. Click 'Sign up with Google'\n";
    echo "3. You should be redirected to Google's authorization page\n";
    echo "4. After authorization, you'll be redirected back to your site\n\n";
    
} catch (Exception $e) {
    echo "❌ Error generating auth URL: " . $e->getMessage() . "\n";
}

echo "=== Test Complete ===\n";
?> 