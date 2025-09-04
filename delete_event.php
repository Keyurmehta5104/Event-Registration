<?php
session_start();
include('db/db_connect.php'); 


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html"); 
    exit();
}


if (!isset($_GET['id'])) {
    header("Location: manage_events.php?error=No event ID provided!"); 
    exit();
}

$event_id = mysqli_real_escape_string($connection, $_GET['id']);

$delete_query = "DELETE FROM events WHERE id = '$event_id'";

if (mysqli_query($connection, $delete_query)) {
    
    header("Location: manage_events.php?success=Event deleted successfully!");
    exit();
} else {
   
    echo "Error deleting event: " . mysqli_error($connection);
}

mysqli_close($connection);
?>
