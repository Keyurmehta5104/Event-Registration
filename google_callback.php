<?php
session_start();
require_once 'config/google_config.php';
require_once 'db/db_connect.php';

// Check for errors from Google OAuth
if (isset($_GET['error'])) {
    $_SESSION['error'] = 'Google authentication failed: ' . $_GET['error'];
    header('Location: register.html');
    exit();
}

// Ensure authorization code is present
if (!isset($_GET['code'])) {
    $_SESSION['error'] = 'No authorization code received from Google';
    header('Location: register.html');
    exit();
}

// Validate state parameter (CSRF protection)
if (!isset($_GET['state']) || !isset($_SESSION['google_state']) || $_GET['state'] !== $_SESSION['google_state']) {
    $_SESSION['error'] = 'Invalid state parameter';
    header('Location: register.html');
    exit();
}

$code = $_GET['code'];

try {
    // Get access token from Google
    $token_data = getGoogleAccessToken($code);

    if (!isset($token_data['access_token'])) {
        throw new Exception('Failed to get access token from Google: ' . ($token_data['error'] ?? 'Unknown error'));
    }

    // Get user info from Google
    $user_info = getGoogleUserInfo($token_data['access_token']);

    if (!isset($user_info['id'])) {
        throw new Exception('Failed to get user info from Google: ' . ($user_info['error'] ?? 'Unknown error'));
    }

    // Extract user data
    $google_id = $user_info['id'];
    $google_email = $user_info['email'];
    $google_name = $user_info['name'];
    $google_picture = $user_info['picture'] ?? null;

    // Check if user exists in the database
    $check_sql = "SELECT * FROM user WHERE google_id = ? OR email = ?";
    $check_stmt = mysqli_prepare($connection, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "ss", $google_id, $google_email);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);

    if (mysqli_num_rows($result) > 0) {
        // User exists - login
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['auth_provider'] = 'google';

        // Redirect based on role
        if ($user['role'] === 'Admin') {
            header('Location: admin_dashboard.php');
        } else {
            header('Location: user_dashboard.php');
        }
        exit();
    } else {
        // New user - register
        $username = generateUsername($google_name);
        $phone = ''; // Google doesn't provide phone

        $insert_sql = "INSERT INTO user (google_id, google_email, google_name, google_picture,
                        auth_provider, role, name, email, username, phone, password)
                       VALUES (?, ?, ?, ?, 'google', 'User', ?, ?, ?, ?, '')";

        $insert_stmt = mysqli_prepare($connection, $insert_sql);
        mysqli_stmt_bind_param($insert_stmt, "ssssssssss",
            $google_id, $google_email, $google_name, $google_picture,
            $google_name, $google_email, $username, $phone, $username, $phone
        );

        if (mysqli_stmt_execute($insert_stmt)) {
            $user_id = mysqli_insert_id($connection);

            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $google_name;
            $_SESSION['user_role'] = 'User';
            $_SESSION['auth_provider'] = 'google';

            header('Location: user_dashboard.php');
            exit();
        } else {
            throw new Exception('Failed to create user: ' . mysqli_error($connection));
        }
    }

} catch (Exception $e) {
    $_SESSION['error'] = 'Google authentication error: ' . $e->getMessage();
    header('Location: register.html');
    exit();
}

// Function to generate unique username
function generateUsername($name) {
    global $connection;

    $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
    $username = $base_username;
    $counter = 1;

    while (true) {
        $check_sql = "SELECT id FROM user WHERE username = ?";
        $check_stmt = mysqli_prepare($connection, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $username);
        mysqli_stmt_execute($check_stmt);
        $result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($result) == 0) {
            return $username;
        }

        $username = $base_username . $counter;
        $counter++;
    }
}

mysqli_close($connection);
?>
