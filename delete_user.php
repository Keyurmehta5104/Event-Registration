<?php
session_start();
include('db/db_connect.php'); 


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html"); 
    exit();
}


if (!isset($_GET['id'])) {
    header("Location: manage_users.php?error=No user ID provided.");
}

$user_id = $_GET['id'];


$delete_query = "DELETE FROM user WHERE id = $user_id";
if (mysqli_query($connection, $delete_query)) {
    header("Location: manage_users.php?success=User deleted successfully!");
    exit();
} else {
    echo "Error deleting user: " . mysqli_error($connection);
}

mysqli_close($connection);
?>
