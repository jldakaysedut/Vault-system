<?php
// user/shared_vaults.php

// Step 1: Start the session and check security
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$current_date = date("Y-m-d");

// ==========================================================
// FETCH ONLY VAULTS SHARED DIRECTLY WITH ME
// ==========================================================
// 1. We SELECT from capsules (c).
// 2. We JOIN capsule_shares (cs) to make sure this user_id is allowed to see it.
// 3. We JOIN users (u) to get the name of the person who created the vault.
$sql_shared = "SELECT c.*, u.username as owner_name 
               FROM capsules c 
               JOIN capsule_shares cs ON c.id = cs.capsule_id 
               JOIN users u ON c.user_id = u.id 
               WHERE cs.shared_with_user_id = :user_id 
               ORDER BY c.open_date ASC";

$stmt_shared = $pdo->prepare($sql_shared);
$stmt_shared->execute([':user_id' => $user_id]);

// Put all the shared vaults into our list!
$shared_capsules = $stmt_shared->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared Vaults | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* Exact same fixed layout as the dashboard */
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; }

        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; height: 100vh; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh; }
        .header { margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; }
        .header p { color: var(--color-silver); font-size: 1.1rem; margin-top: 5px; }

        .capsule-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .capsule-card { background-color: var(--color-dark-gray); border: 1px solid #333; border-radius: 8px; overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; }
        .capsule-card:hover { border-color: var(--color-gold); transform: translateY(-5px); }
        
        .cover-image { width: 100%; height: 150px; background-size: cover; background-position: center; border-bottom: 2px solid #4DA8DA; } /* Blue border for shared vaults! */
        
        .card-content { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .capsule-title { color: white; margin-bottom: 5px; font-size: 1.2rem; }
        .capsule-creator { color: #4DA8DA; font-size: 0.9rem; margin-bottom: 15px; font-weight: bold; }

        .status-badge { display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; margin-top: auto; margin-bottom: 15px; }
        .badge-locked { background-color: rgba(255, 77, 77, 0.1); color: var(--color-red-alert); border: 1px solid var(--color-red-alert); }
        .badge-opened { background-color: rgba(212, 175, 55, 0.1); color: var(--color-gold); border: 1px solid var(--color-gold); }

        .btn-view { display: block; text-align: center; padding: 10px; background-color: #333; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; transition: 0.3s; border: none; cursor: pointer; width: 100%; }
        .btn-view:hover { background-color: #4DA8DA; color: black; } /* Blue hover! */
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>My Vault</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="create_capsule.php">+ Create Capsule</a>
        
        <a href="shared_vaults.php" class="active">Shared Vaults 🤝</a>
        
        <a href="public_gallery.php">Public Gallery 🌍</a>
        <a href="notifications.php">Notifications 🔔</a>
        <a href="account_settings.php">Account Settings</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <h1>Shared With Me</h1>
            <p>Memories your friends have trusted you to keep.</p>
        </div>

        <?php if (count($shared_capsules) > 0): ?>
            <div class="capsule-grid">
                
                <?php foreach ($shared_capsules as $capsule): ?>
                    <?php $is_locked = ($capsule['open_date'] > $current_date); ?>
                    
                    <div class="capsule-card">
                        <?php 
                        $bg_img = '../assets/default_vault.jpg';
                        if ($capsule['cover_image']) { $bg_img = $capsule['cover_image']; }
                        ?>
                        <div class="cover-image" style="background-image: url('<?php echo htmlspecialchars($bg_img); ?>');"></div>
                        
                        <div class="card-content">
                            <h4 class="capsule-title">
                                <?php echo htmlspecialchars($capsule['title']); ?>
                            </h4>
                            
                            <p class="capsule-creator">
                                Sent by: <?php echo htmlspecialchars($capsule['owner_name']); ?>
                            </p>
                            
                            <?php if ($is_locked): ?>
                                <span class="status-badge badge-locked">🔒 Unlocks: <?php echo date("M j, Y", strtotime($capsule['open_date'])); ?></span>
                            <?php else: ?>
                                <span class="status-badge badge-opened">🔓 Available Now</span>
                            <?php endif; ?>

                            <?php if ($is_locked): ?>
                                <button class="btn-view" style="opacity: 0.5; cursor: not-allowed; background-color: #222;" disabled>Sealed</button>
                            <?php else: ?>
                                <a href="view_capsule.php?id=<?php echo $capsule['id']; ?>" class="btn-view">Open Vault</a>
                            <?php endif; ?>

                        </div>
                    </div>
                <?php endforeach; ?>
                
            </div>
        <?php else: ?>
            
            <div style="text-align: center; padding: 50px; background-color: var(--color-dark-gray); border-radius: 8px; border: 1px solid #333;">
                <p style="color: #888; font-size: 1.2rem;">Nobody has shared a private memory with you yet.</p>
            </div>
            
        <?php endif; ?>

    </div>

</body>
</html>