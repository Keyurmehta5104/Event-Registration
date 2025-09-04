<?php
session_start();
include 'db/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $role = mysqli_real_escape_string($connection, $_POST['role']);
    $name = mysqli_real_escape_string($connection, $_POST['name']);
    $email = mysqli_real_escape_string($connection, $_POST['email']);
    $username = mysqli_real_escape_string($connection, $_POST['username']);
    $phone = mysqli_real_escape_string($connection, $_POST['phone']);
    $password = mysqli_real_escape_string($connection, $_POST['password']);
    $confirmPassword = mysqli_real_escape_string($connection, $_POST['confirm_password']);

    // Validate required fields
    if (empty($role) || empty($name) || empty($email) || empty($username) || empty($phone) || empty($password)) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: register.html");
        exit();
    }

    // Validate password match
    if ($password !== $confirmPassword) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: register.html");
        exit();
    }

    // Check if email already exists
    $email_check = "SELECT id FROM user WHERE email = ?";
    $email_stmt = mysqli_prepare($connection, $email_check);
    mysqli_stmt_bind_param($email_stmt, "s", $email);
    mysqli_stmt_execute($email_stmt);
    $email_result = mysqli_stmt_get_result($email_stmt);
    
    if (mysqli_num_rows($email_result) > 0) {
        $_SESSION['error'] = "Email address already exists.";
        header("Location: register.html");
        exit();
    }

    // Check if username already exists
    $username_check = "SELECT id FROM user WHERE username = ?";
    $username_stmt = mysqli_prepare($connection, $username_check);
    mysqli_stmt_bind_param($username_stmt, "s", $username);
    mysqli_stmt_execute($username_stmt);
    $username_result = mysqli_stmt_get_result($username_stmt);
    
    if (mysqli_num_rows($username_result) > 0) {
        $_SESSION['error'] = "Username already exists.";
        header("Location: register.html");
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Insert new user
    $sql = "INSERT INTO user (role, name, email, username, phone, password, auth_provider) 
            VALUES (?, ?, ?, ?, ?, ?, 'local')";
    
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_bind_param($stmt, "ssssss", $role, $name, $email, $username, $phone, $hashedPassword);

    if (mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($connection);
        
        // Set session
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_role'] = $role;
        $_SESSION['auth_provider'] = 'local';
        
        $_SESSION['success'] = "Registration successful! Welcome to Event Management Portal.";
        
        mysqli_stmt_close($stmt);
        mysqli_close($connection);
        
        // Redirect based on role
        if ($role == 'Admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: user_dashboard.php");
        }
        exit();
    } else {
        mysqli_stmt_close($stmt);
        mysqli_close($connection);
        
        $_SESSION['error'] = "Registration failed: " . mysqli_error($connection);
        header("Location: register.html");
        exit();
    }
} else {
    // If not POST request, redirect to registration page
    header("Location: register.html");
    exit();
}
?>
