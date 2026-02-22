<?php
// includes/db_connect.php

// Step 1: Set up the database login details
$host = 'localhost'; 
$dbname = 'yisha_love_baynas_db'; 
$db_username = 'root'; 
$db_password = ''; 

// Step 2: Try to connect to the database securely using PDO
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_username, $db_password);
    
    // This tells the database to show us exact error messages if we make a mistake
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // If the connection fails, stop the website and show the error
    die("Database connection failed: " . $e->getMessage());
}

// Step 3: Create a helper function to save activity logs easily
// We can call this function from ANY page to record what a user did!
function log_activity($pdo, $user_id, $action_message) {
    $sql = "INSERT INTO activity_logs (user_id, action) VALUES (:user_id, :action_message)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':user_id' => $user_id,
        ':action_message' => $action_message
    ]);
}
?>

