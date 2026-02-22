<?php
// staff/view_user_vaults.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit(); 
}

require '../includes/db_connect.php';

$target_user_id = $_GET['user_id'];

// Get user info
$stmt_user = $pdo->prepare("SELECT username FROM users WHERE id = :id");
$stmt_user->execute([':id' => $target_user_id]);
$target_user = $stmt_user->fetch(PDO::FETCH_ASSOC);

// Get all their capsules
$sql_capsules = "SELECT * FROM capsules WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt_capsules = $pdo->prepare($sql_capsules);
$stmt_capsules->execute([':user_id' => $target_user_id]);
$capsules = $stmt_capsules->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vault Inventory | Staff</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: black; }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .header { margin-bottom: 30px; border-bottom: 1px solid #333; padding-bottom: 20px; color: white; }
        
        .vault-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .vault-card { background-color: var(--color-dark-gray); border: 1px solid #333; border-radius: 10px; padding: 20px; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; }
        .badge-private { background: #222; color: #666; border: 1px solid #444; }
        .badge-public { background: rgba(212, 175, 55, 0.1); color: var(--color-gold); border: 1px solid var(--color-gold); }
        
        .btn-view-live { display: block; width: 100%; text-align: center; background: var(--color-gold); color: black; padding: 8px; margin-top: 15px; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .btn-back { display: inline-block; color: var(--color-silver); text-decoration: none; margin-bottom: 20px; font-weight: bold; }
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
        <a href="manage_vaults.php" class="btn-back">← Back to Directory</a>
        
        <div class="header">
            <h1>Vaults of <?php echo htmlspecialchars($target_user['username']); ?></h1>
            <p>Total Records: <?php echo count($capsules); ?></p>
        </div>

        <div class="vault-grid">
            <?php foreach ($capsules as $vault): ?>
                <div class="vault-card">
                    <span class="badge <?php echo ($vault['privacy_level'] == 'public') ? 'badge-public' : 'badge-private'; ?>">
                        <?php echo $vault['privacy_level']; ?>
                    </span>
                    
                    <h3 style="color: white; margin: 10px 0;"><?php echo htmlspecialchars($vault['title']); ?></h3>
                    <p style="color: #888; font-size: 0.85rem;">Category: <?php echo htmlspecialchars($vault['category']); ?></p>

                    <?php if ($vault['privacy_level'] == 'public'): ?>
                        <a href="view_public_content.php?id=<?php echo $vault['id']; ?>" class="btn-view-live">View Public Content</a>
                    <?php else: ?>
                        <div style="text-align:center; padding: 10px; color: #444; font-size: 0.8rem; border: 1px dashed #444; margin-top: 15px;">Private Vault (Hidden)</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>