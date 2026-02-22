<?php
// staff/dashboard.php

// Step 1: Start the session
session_start();

// Step 2: Security Check
// If they are not logged in, OR if their role is not 'staff', kick them out!
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit(); 
}

// Step 3: Connect to the database
require '../includes/db_connect.php';

// Variables to hold our success or error messages
$success_message = "";
$error_message = "";

// ==========================================================
// HANDLE STAFF ACTIONS (Taking Down Capsules & Resolving Reports)
// ==========================================================

// Check if the URL has an action in it (like ?action=takedown&id=5)
if (isset($_GET['action']) && isset($_GET['id'])) {
    
    $action = $_GET['action'];
    $target_id = $_GET['id'];

    try {
        if ($action == 'takedown') {
            // Change the capsule's privacy to 'private' so the public can't see it anymore
            $update_sql = "UPDATE capsules SET privacy_level = 'private' WHERE id = :id";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([':id' => $target_id]);
            
            // Log this action!
            log_activity($pdo, $_SESSION['user_id'], "Removed Capsule ID $target_id from the Public Gallery.");
            
            $success_message = "Capsule has been successfully removed from the Public Gallery!";
        } 
        elseif ($action == 'resolve_report') {
            // Mark the user's help report as 'resolved' (finished)
            $update_sql = "UPDATE reports SET status = 'resolved' WHERE id = :id";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([':id' => $target_id]);
            
            // Log this action!
            log_activity($pdo, $_SESSION['user_id'], "Resolved User Report ID $target_id.");
            
            $success_message = "Report marked as resolved. Great job!";
        }
    } catch (PDOException $e) {
        $error_message = "Database Error: " . $e->getMessage();
    }
}

// ==========================================================
// FETCH DATA FOR THE STAFF TO REVIEW
// ==========================================================

// 1. Fetch Pending User Reports
// We use JOIN to get the Capsule Title and the Username of who reported it
$sql_reports = "SELECT r.id as report_id, r.reason, r.created_at, 
                       c.id as capsule_id, c.title, 
                       u.username as reporter_name
                FROM reports r 
                JOIN capsules c ON r.capsule_id = c.id 
                JOIN users u ON r.reported_by = u.id 
                WHERE r.status = 'pending' 
                ORDER BY r.created_at ASC";
$stmt_reports = $pdo->prepare($sql_reports);
$stmt_reports->execute();
$pending_reports = $stmt_reports->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch all Public Capsules currently visible to the world
// We use JOIN to see which user created the capsule
$sql_public = "SELECT c.*, u.username 
               FROM capsules c 
               JOIN users u ON c.user_id = u.id 
               WHERE c.privacy_level = 'public' 
               ORDER BY c.created_at DESC";
$stmt_public = $pdo->prepare($sql_public);
$stmt_public->execute();
$public_capsules = $stmt_public->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Queue | Staff</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        body { background-color: var(--color-black); display: flex; min-height: 100vh; }

        /* Navigation Sidebar */
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; }

        .table-container { background-color: var(--color-dark-gray); padding: 20px; border-radius: 8px; border: 1px solid #333; margin-bottom: 40px; }
        .table-container h3 { color: white; margin-bottom: 20px; text-transform: uppercase; border-bottom: 1px solid #333; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 15px; border-bottom: 1px solid #333; }
        th { color: var(--color-gold); text-transform: uppercase; font-size: 0.9rem; }

        .btn-resolve { background-color: var(--color-gold); color: black; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.8rem; margin-right: 5px; }
        .btn-takedown { border: 1px solid var(--color-red-alert); color: var(--color-red-alert); padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.8rem; }
        .btn-takedown:hover { background-color: var(--color-red-alert); color: white; }

        .msg-success { background-color: rgba(0, 200, 80, 0.1); color: #00c850; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #00c850; }
        .msg-error { background-color: rgba(255, 77, 77, 0.1); color: var(--color-red-alert); padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid var(--color-red-alert); }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Moderation</h2>
        
        <a href="dashboard.php" class="active">Task Queue 📋</a>
        <a href="manage_vaults.php">Manage Vaults 🗄️</a>
        
        <a href="logs.php">Activity Logs 📜</a>
        
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <h1>Staff Task Queue</h1>
            <div style="color: var(--color-gold); font-weight: bold;">
                On Duty: <?php echo htmlspecialchars($_SESSION['username']); ?> 🛡️
            </div>
        </div>

        <?php if ($success_message != ""): ?>
            <div class="msg-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message != ""): ?>
            <div class="msg-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <h3><span style="color: var(--color-red-alert);">●</span> Pending User Reports</h3>
            
            <?php if (count($pending_reports) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Reported By</th>
                            <th>Capsule Title</th>
                            <th>Reason for Report</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_reports as $single_report): ?>
                            <tr>
                                <td style="color: #888; font-weight: bold;"><?php echo htmlspecialchars($single_report['reporter_name']); ?></td>
                                <td style="color: white;"><?php echo htmlspecialchars($single_report['title']); ?></td>
                                <td style="color: var(--color-silver);"><?php echo htmlspecialchars($single_report['reason']); ?></td>
                                <td>
                                    <a href="dashboard.php?action=resolve_report&id=<?php echo $single_report['report_id']; ?>" class="btn-resolve">Dismiss Report</a>
                                    <a href="dashboard.php?action=takedown&id=<?php echo $single_report['capsule_id']; ?>" class="btn-takedown" onclick="return confirm('Force this capsule to private?');">Take Down Capsule</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #888; text-align: center; padding: 20px;">No pending reports! Great job keeping the queue clean.</p>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h3>Monitoring: Public Gallery</h3>
            
            <?php if (count($public_capsules) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Creator</th>
                            <th>Capsule Title</th>
                            <th>Unlock Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($public_capsules as $public_cap): ?>
                            <tr>
                                <td style="color: #888; font-weight: bold;"><?php echo htmlspecialchars($public_cap['username']); ?></td>
                                <td style="color: white;"><?php echo htmlspecialchars($public_cap['title']); ?></td>
                                <td style="color: var(--color-silver);"><?php echo date("M j, Y", strtotime($public_cap['open_date'])); ?></td>
                                <td>
                                    <a href="dashboard.php?action=takedown&id=<?php echo $public_cap['id']; ?>" class="btn-takedown" onclick="return confirm('Force this capsule to private?');">Force Private</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #888; text-align: center; padding: 20px;">There are no public capsules right now.</p>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>