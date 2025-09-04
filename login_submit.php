<?php

ob_start();
session_start();


require_once 'db/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = mysqli_real_escape_string($connection, $_POST['username']);
    $password = $_POST['password'];
    
    
    $query = "SELECT * FROM USER WHERE username = '$username' LIMIT 1";
    $result = mysqli_query($connection, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
     
        if (password_verify($password, $user['password'])) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            
            if ($user['role'] === 'Admin') {
                header("Location: admin_dashboard.php");
                exit();
            } else if ($user['role'] === 'User') {
                header("Location: user_dashboard.php");
                exit();
            } else {
                echo "Invalid role specified.";
            }
        } else {
            
            echo "Invalid username or password.";
        }
    } else {
       
        echo "Invalid username or password.";
    }

   
    mysqli_free_result($result);
} else {
    echo "Invalid request.";
}


mysqli_close($connection);
ob_end_flush();
?>
