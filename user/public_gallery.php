<?php
// user/public_gallery.php

// Step 1: Start the session and check security
session_start();

// If they are not logged in as a user, send them back to the login page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

// Step 2: Connect to the database
require '../includes/db_connect.php';

// We need today's date to check if the public vaults are locked or unlocked
$current_date = date("Y-m-d");

// ==========================================================
// FETCH ONLY "PUBLIC" CAPSULES
// ==========================================================
// We use a JOIN here because we want to know the name of the person who created it.
// The capsules table only stores their 'user_id' (a number), so we JOIN the users table 
// to grab their real 'username' to show on the card!

$sql_public = "SELECT c.*, u.username 
               FROM capsules c 
               JOIN users u ON c.user_id = u.id 
               WHERE c.privacy_level = 'public' 
               ORDER BY c.created_at DESC";

$stmt_public = $pdo->prepare($sql_public);
$stmt_public->execute();

// Save all the public vaults into our list
$public_capsules = $stmt_public->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Gallery | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        body { background-color: var(--color-black); display: flex; min-height: 100vh; }

        /* Navigation Sidebar */
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .header { margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; }
        .header p { color: var(--color-silver); font-size: 1.1rem; margin-top: 5px; }

        /* Vault Cards Grid */
        .capsule-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        
        .capsule-card { background-color: var(--color-dark-gray); border: 1px solid #333; border-radius: 8px; overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; }
        .capsule-card:hover { border-color: var(--color-gold); transform: translateY(-5px); }
        
        /* The image at the top of the card */
        .cover-image { width: 100%; height: 150px; background-size: cover; background-position: center; border-bottom: 2px solid var(--color-gold); }
        
        .card-content { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .capsule-title { color: white; margin-bottom: 5px; font-size: 1.2rem; }
        .capsule-creator { color: var(--color-gold); font-size: 0.9rem; margin-bottom: 15px; font-weight: bold; }

        /* Status Badges */
        .status-badge { display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; margin-top: auto; margin-bottom: 15px; }
        .badge-locked { background-color: rgba(255, 77, 77, 0.1); color: var(--color-red-alert); border: 1px solid var(--color-red-alert); }
        .badge-opened { background-color: rgba(212, 175, 55, 0.1); color: var(--color-gold); border: 1px solid var(--color-gold); }

        /* Open Button */
        .btn-view { display: block; text-align: center; padding: 10px; background-color: #333; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; transition: 0.3s; border: none; cursor: pointer; width: 100%; }
        .btn-view:hover { background-color: var(--color-gold); color: black; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>My Vault</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="create_capsule.php">+ Create Capsule</a>
        <a href="shared_vaults.php">Shared Vaults 🤝</a>
        <a href="public_gallery.php" class="active">Public Gallery 🌍</a>
        
        <a href="notifications.php">Notifications 🔔</a>
        <a href="account_settings.php">Account Settings</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <h1>The Public Gallery</h1>
            <p>Explore memories shared by people all over the world.</p>
        </div>

        <?php if (count($public_capsules) > 0): ?>
            <div class="capsule-grid">
                
                <?php foreach ($public_capsules as $capsule): ?>
                    
                    <?php $is_locked = ($capsule['open_date'] > $current_date); ?>
                    
                    <div class="capsule-card">
                        
                        <?php 
                        $bg_img = '../assets/default_vault.jpg';
                        if ($capsule['cover_image']) {
                            $bg_img = $capsule['cover_image'];
                        }
                        ?>
                        <div class="cover-image" style="background-image: url('<?php echo htmlspecialchars($bg_img); ?>');"></div>
                        
                        <div class="card-content">
                            <h4 class="capsule-title">
                                <?php echo htmlspecialchars($capsule['title']); ?>
                            </h4>
                            
                            <p class="capsule-creator">
                                By: <?php echo htmlspecialchars($capsule['username']); ?>
                            </p>
                            
                            <?php if ($is_locked): ?>
                                <span class="status-badge badge-locked">🔒 Unlocks: <?php echo date("M j, Y", strtotime($capsule['open_date'])); ?></span>
                            <?php else: ?>
                                <span class="status-badge badge-opened">🔓 Available Now</span>
                            <?php endif; ?>

                            <?php if ($is_locked): ?>
                                <button class="btn-view" style="opacity: 0.5; cursor: not-allowed; background-color: #222;" disabled>Sealed</button>
                            <?php else: ?>
                                <a href="view_capsule.php?id=<?php echo $capsule['id']; ?>" class="btn-view">View Memories</a>
                            <?php endif; ?>

                        </div>
                    </div>
                <?php endforeach; ?>
                
            </div>
        <?php else: ?>
            
            <div style="text-align: center; padding: 50px; background-color: var(--color-dark-gray); border-radius: 8px; border: 1px solid #333;">
                <p style="color: #888; font-size: 1.2rem;">The gallery is currently empty. Be the first to share a memory with the world!</p>
            </div>
            
        <?php endif; ?>

    </div>

</body>
</html>