<?php
// user/notifications.php

// Step 1: Start the session and check security
session_start();

// If they are not logged in as a 'user', send them to the login page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

// Step 2: Connect to the database
require '../includes/db_connect.php';

// Save the user's ID into a simple variable so we can use it easily
$user_id = $_SESSION['user_id'];

// ==========================================================
// 1. FETCH ALL NOTIFICATIONS FOR THIS USER
// ==========================================================
// We use 'ORDER BY created_at DESC' so the newest alerts show up at the top
$sql_fetch = "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt_fetch = $pdo->prepare($sql_fetch);
$stmt_fetch->execute([':user_id' => $user_id]);

// Grab all the notifications and put them in our list array
$all_notifications = $stmt_fetch->fetchAll(PDO::FETCH_ASSOC);

// ==========================================================
// 2. MARK ALL NOTIFICATIONS AS "READ"
// ==========================================================
// Because they are looking at this page right now, we can tell the database 
// to update 'is_read' to 1 (which means True/Yes). This turns off the red bell badge!
$sql_update = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id";
$stmt_update = $pdo->prepare($sql_update);
$stmt_update->execute([':user_id' => $user_id]);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        body { background-color: var(--color-black); display: flex; min-height: 100vh; }

        /* The Sidebar */
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        
        /* The active link turns Gold */
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        /* Main Content Layout */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .header { margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; }
        
        /* The Notification Cards */
        .notif-card { 
            background-color: var(--color-dark-gray); 
            border-left: 4px solid #555; /* Default gray border for old messages */
            padding: 20px; 
            border-radius: 5px; 
            margin-bottom: 15px; 
            border-top: 1px solid #333;
            border-right: 1px solid #333;
            border-bottom: 1px solid #333;
        }
        
        /* If the message is brand new (unread), we make the border Gold! */
        .notif-card.unread { 
            border-left-color: var(--color-gold); 
            background-color: rgba(212, 175, 55, 0.05); /* Very light gold background */
        }
        
        .notif-time { 
            font-size: 0.8rem; 
            color: #888; 
            margin-bottom: 8px; 
            display: block; 
            font-weight: bold;
        }
        
        .notif-message {
            color: white;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>My Vault</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="create_capsule.php">+ Create Capsule</a>
        <a href="shared_vaults.php">Shared Vaults 🤝</a>
        <a href="public_gallery.php">Public Gallery 🌍</a>
        
        <a href="notifications.php" class="active">Notifications 🔔</a>
        
        <a href="account_settings.php">Account Settings</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <h1>Your Notifications</h1>
            <p style="color: var(--color-silver);">Updates, alerts, and shared vaults.</p>
        </div>
        
        <?php if (count($all_notifications) > 0): ?>
            
            <?php foreach ($all_notifications as $notif): ?>
                
                <div class="notif-card <?php if ($notif['is_read'] == 0) { echo 'unread'; } ?>">
                    
                    <span class="notif-time">
                        <?php echo date("M j, Y - h:i A", strtotime($notif['created_at'])); ?>
                        
                        <?php if ($notif['is_read'] == 0): ?>
                            <span style="color: var(--color-gold); margin-left: 10px;">★ NEW</span>
                        <?php endif; ?>
                    </span>
                    
                    <p class="notif-message">
                        <?php echo htmlspecialchars($notif['message']); ?>
                    </p>
                    
                </div>
                
            <?php endforeach; ?>
            
        <?php else: ?>
            
            <div style="text-align: center; padding: 40px; background-color: var(--color-dark-gray); border-radius: 8px; border: 1px solid #333;">
                <p style="color: #888; font-size: 1.2rem;">You have no new notifications.</p>
            </div>
            
        <?php endif; ?>

    </div>

</body>
</html>