<?php
// staff/manage_vaults.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit(); 
}

require '../includes/db_connect.php';

// Fetch all standard users
$sql_users = "SELECT id, username, email FROM users WHERE role = 'user' ORDER BY created_at DESC";
$stmt_users = $pdo->prepare($sql_users);
$stmt_users->execute();
$users = $stmt_users->fetchAll(PDO::FETCH_ASSOC); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Vaults | Staff</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        
        .header { margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; color: white; }
        .table-container { background-color: var(--color-dark-gray); padding: 20px; border-radius: 8px; border: 1px solid #333; }
        table { width: 100%; border-collapse: collapse; text-align: left; color: white; }
        th, td { padding: 15px; border-bottom: 1px solid #333; }
        th { color: var(--color-gold); font-size: 0.8rem; text-transform: uppercase; }
        .btn-view { background-color: var(--color-silver); color: black; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.8rem; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Moderation</h2>
        <a href="dashboard.php">Task Queue 📋</a>
        <a href="manage_vaults.php" class="active">Manage Vaults 🗄️</a>
        <a href="logs.php">Activity Logs 📜</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>User Directory</h1>
            <p style="color: var(--color-silver);">Select a user to inspect their public time capsules.</p>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td style="color: #888;"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <a href="view_user_vaults.php?user_id=<?php echo $user['id']; ?>" class="btn-view">Inspect Vaults</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>