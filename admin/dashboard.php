<?php
// admin/dashboard.php

session_start();

// Step 2: Check if they are allowed to be here
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit(); 
}

require '../includes/db_connect.php';

$success_message = "";
$error_message = "";

// ==========================================================
// HANDLE ADMIN ACTIONS (Approve, Ban, OR Reactivate)
// ==========================================================
if (isset($_GET['action']) && isset($_GET['id'])) {
    
    $action = $_GET['action'];
    $target_user_id = $_GET['id'];

    try {
        if ($action == 'approve' || $action == 'reactivate') {
            // Both "Approve" and "Reactivate" set the status back to 'active'
            $update_sql = "UPDATE users SET status = 'active' WHERE id = :id";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([':id' => $target_user_id]);
            
            $log_msg = ($action == 'approve') ? "Approved user ID: " : "Reactivated user ID: ";
            log_activity($pdo, $_SESSION['user_id'], $log_msg . $target_user_id);
            $success_message = "User account is now Active!";
        } 
        elseif ($action == 'ban') {
            // Lock the user out
            $update_sql = "UPDATE users SET status = 'deactivated' WHERE id = :id";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([':id' => $target_user_id]);
            
            log_activity($pdo, $_SESSION['user_id'], "Banned user account ID: " . $target_user_id);
            $error_message = "User account has been locked/banned.";
        }
    } catch (PDOException $e) {
        $error_message = "Database Error: " . $e->getMessage();
    }
}

// ==========================================================
// FETCH SYSTEM STATS
// ==========================================================

$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); 
$total_capsules = $pdo->query("SELECT COUNT(*) FROM capsules")->fetchColumn();
$total_files = $pdo->query("SELECT COUNT(*) FROM capsule_files")->fetchColumn();

// Get the User List (We also count how many capsules each user has made!)
$sql_all_users = "SELECT u.*, (SELECT COUNT(c.id) FROM capsules c WHERE c.user_id = u.id) as capsule_count 
                  FROM users u ORDER BY created_at DESC";
$stmt_all_users = $pdo->prepare($sql_all_users);
$stmt_all_users->execute();
$all_users = $stmt_all_users->fetchAll(PDO::FETCH_ASSOC); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .stats-grid { display: flex; gap: 20px; margin-bottom: 40px; }
        .stat-card { background-color: var(--color-dark-gray); padding: 20px; border-radius: 8px; border: 1px solid #333; flex: 1; text-align: center; }
        .stat-card .number { color: var(--color-gold); font-size: 2rem; font-weight: bold; }

        .table-container { background-color: var(--color-dark-gray); padding: 20px; border-radius: 8px; border: 1px solid #333; }
        table { width: 100%; border-collapse: collapse; text-align: left; color: white; }
        th, td { padding: 15px; border-bottom: 1px solid #333; }
        th { color: var(--color-gold); font-size: 0.8rem; text-transform: uppercase; }

        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; }
        .status-active { background-color: rgba(0, 200, 80, 0.1); color: #00c850; border: 1px solid #00c850; }
        .status-banned { background-color: rgba(255, 77, 77, 0.1); color: var(--color-red-alert); border: 1px solid var(--color-red-alert); }

        .btn-action { padding: 6px 10px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.75rem; display: inline-block; }
        .btn-approve { background-color: var(--color-gold); color: black; }
        .btn-ban { border: 1px solid var(--color-red-alert); color: var(--color-red-alert); }
        
        .msg-success { background-color: rgba(0, 200, 80, 0.1); color: #00c850; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #00c850; }
        .msg-error { background-color: rgba(255, 77, 77, 0.1); color: var(--color-red-alert); padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid var(--color-red-alert); }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Overseer</h2>
        <a href="dashboard.php" class="active">User Management 👥</a>
        <a href="logs.php">Activity Logs 📜</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>System Management</h1>
            <div style="color: var(--color-gold);">Admin: <?php echo $_SESSION['username']; ?> 👑</div>
        </div>

        <?php if ($success_message): ?><div class="msg-success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="msg-error"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card"><h3>Users</h3><div class="number"><?php echo $total_users; ?></div></div>
            <div class="stat-card"><h3>Vaults</h3><div class="number"><?php echo $total_capsules; ?></div></div>
            <div class="stat-card"><h3>Files</h3><div class="number"><?php echo $total_files; ?></div></div>
        </div>

        <div class="table-container">
            <h3>User Directory</h3>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Vaults</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_users as $user): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong><br><small><?php echo htmlspecialchars($user['email']); ?></small></td>
                            <td style="text-transform: capitalize;"><?php echo $user['role']; ?></td>
                            <td><?php echo $user['capsule_count']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo ($user['status'] == 'active') ? 'active' : (($user['status'] == 'pending') ? 'pending' : 'banned'); ?>">
                                    <?php echo $user['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['role'] !== 'admin'): ?>
                                    
                                    <?php if ($user['status'] == 'pending'): ?>
                                        <a href="dashboard.php?action=approve&id=<?php echo $user['id']; ?>" class="btn-action btn-approve">Activate</a>
                                    <?php elseif ($user['status'] == 'deactivated'): ?>
                                        <a href="dashboard.php?action=reactivate&id=<?php echo $user['id']; ?>" class="btn-action btn-approve">Activate</a>
                                    <?php else: ?>
                                        <a href="dashboard.php?action=ban&id=<?php echo $user['id']; ?>" class="btn-action btn-ban" onclick="return confirm('Deactivate this user?');">Deactivate</a>
                                    <?php endif; ?>
                                    
                                    <?php else: ?>
                                    <small>Immune</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>