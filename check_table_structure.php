<?php
require_once 'db/db_connect.php';

echo "Current structure of user table:\n";
echo "================================\n";

$sql = "DESCRIBE user";
$result = mysqli_query($connection, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        echo sprintf("%-15s | %-20s | %-5s | %-5s | %-10s | %s\n", 
            $row['Field'], 
            $row['Type'], 
            $row['Null'], 
            $row['Key'], 
            $row['Default'], 
            $row['Extra']
        );
    }
} else {
    echo "Error: " . mysqli_error($connection);
}

mysqli_close($connection);
?> 