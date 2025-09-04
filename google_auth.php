<?php
require_once 'config/google_config.php';

// Generate state parameter for security
$state = bin2hex(random_bytes(16));
$_SESSION['google_state'] = $state;

// Redirect to Google OAuth
$auth_url = getGoogleAuthUrl() . '&state=' . $state;
header('Location: ' . $auth_url);
exit();
?> 