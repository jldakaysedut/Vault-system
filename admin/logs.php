<?php
// admin/logs.php

// Step 1: Start the session and check security
session_start();

// If they are not an admin, send them back to login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Step 2: Connect to the database
require '../includes/db_connect.php';

// Step 3: Fetch the activity logs from the database
$sql_logs = "SELECT a.action, a.created_at, u.username, u.role 
             FROM activity_logs a 
             JOIN users u ON a.user_id = u.id 
             ORDER BY a.created_at DESC 
             LIMIT 100";

$stmt_logs = $pdo->prepare($sql_logs);
$stmt_logs->execute();
$all_logs = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs | Admin</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        body { background-color: var(--color-black); display: flex; min-height: 100vh; overflow: hidden; }

        /* Sidebar Layout */
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; height: 100vh; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        /* Main Content Layout */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; }

        .table-container { background-color: var(--color-dark-gray); padding: 20px; border-radius: 8px; border: 1px solid #333; }
        .table-container h3 { color: white; margin-bottom: 20px; text-transform: uppercase; }
        
        /* =========================================
           THE MAGIC SCROLL BOX CSS
           This keeps the table from breaking the page!
        ========================================= */
        .scroll-box {
            max-height: 500px; /* Forces the box to stop growing */
            overflow-y: auto;  /* Adds a vertical scrollbar */
            border: 1px solid #333;
        }
        
        /* Making the scrollbar look Gold and Premium */
        .scroll-box::-webkit-scrollbar { width: 8px; }
        .scroll-box::-webkit-scrollbar-track { background: var(--color-black); }
        .scroll-box::-webkit-scrollbar-thumb { background: var(--color-gold); border-radius: 4px; }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 15px; border-bottom: 1px solid #333; }
        th { color: var(--color-gold); text-transform: uppercase; font-size: 0.9rem; position: sticky; top: 0; background-color: var(--color-dark-gray); }

        .role-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; text-transform: uppercase; font-weight: bold; background-color: #333; color: var(--color-silver); }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>System Admin</h2>
        <a href="dashboard.php">User Management 👥</a>
        <a href="logs.php" class="active">Activity Logs 📜</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <h1>System Activity Logs</h1>
            <div style="color: var(--color-gold); font-weight: bold;">
                Overseer: <?php echo htmlspecialchars($_SESSION['username']); ?> 👑
            </div>
        </div>

        <div class="table-container">
            <h3>Recent System Actions</h3>
            
            <div class="scroll-box">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>User</th>
                            <th>Account Role</th>
                            <th>Action Performed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_logs as $single_log): ?>
                            <tr>
                                <td style="color: #888; font-size: 0.85rem;">
                                    <?php echo date("M j, Y - h:i A", strtotime($single_log['created_at'])); ?>
                                </td>
                                <td style="color: var(--color-gold); font-weight: bold;">
                                    <?php echo htmlspecialchars($single_log['username']); ?>
                                </td>
                                <td>
                                    <span class="role-badge">
                                        <?php echo htmlspecialchars($single_log['role']); ?>
                                    </span>
                                </td>
                                <td style="color: white;">
                                    <?php echo htmlspecialchars($single_log['action']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (count($all_logs) == 0): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #888; padding: 20px;">
                                    No activity recorded yet. The system is quiet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </div>
    </div>
</body>
</html>