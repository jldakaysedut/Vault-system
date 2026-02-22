<?php
// user/view_capsule.php

// Step 1: Start the session and check security
session_start();

// If they are not logged in as a user, send them to login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

// Step 2: Connect to the database
require '../includes/db_connect.php';

// Save the user's ID and today's date
$user_id = $_SESSION['user_id'];
$current_date = date("Y-m-d");

// Step 3: Did they click a valid link? 
if (!isset($_GET['id'])) {
    die("<h1 style='color: white; text-align: center; margin-top: 50px;'>Error: No capsule selected!</h1>");
}

$capsule_id = $_GET['id'];

// ==========================================================
// FETCH THE CAPSULE INFORMATION (THE FIX!)
// ==========================================================
// We use a LEFT JOIN to check the 'capsule_shares' table.
// We let them view the vault IF:
// 1. They created it (c.user_id = :user_id)
// 2. Or it was shared with them (cs.shared_with_user_id = :user_id)
// 3. Or the creator made it public to the whole system (c.privacy_level = 'public')

$sql_capsule = "SELECT c.* FROM capsules c 
                LEFT JOIN capsule_shares cs ON c.id = cs.capsule_id AND cs.shared_with_user_id = :user_id
                WHERE c.id = :capsule_id 
                AND (c.user_id = :user_id OR cs.shared_with_user_id = :user_id OR c.privacy_level = 'public')
                LIMIT 1";

$stmt_capsule = $pdo->prepare($sql_capsule);
$stmt_capsule->execute([
    ':capsule_id' => $capsule_id,
    ':user_id' => $user_id
]);

$capsule = $stmt_capsule->fetch(PDO::FETCH_ASSOC);

if (!$capsule) {
    die("<h1 style='color: white; text-align: center; margin-top: 50px;'>Error: Vault not found or access denied.</h1>");
}

// ==========================================================
// CHECK THE LOCK DATE!
// ==========================================================
$is_locked = false;

if ($capsule['open_date'] > $current_date) {
    $is_locked = true;
}

$files = [];

if ($is_locked == false) {
    $sql_files = "SELECT * FROM capsule_files WHERE capsule_id = :capsule_id";
    $stmt_files = $pdo->prepare($sql_files);
    $stmt_files->execute([':capsule_id' => $capsule_id]);
    $files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($capsule['title']); ?> | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* === THE MAGIC CSS FIX === */
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; }

        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; height: 100vh; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh; }
        /* ========================= */

        .hero-banner { 
            width: 100%; 
            height: 300px; 
            background-image: linear-gradient(rgba(10, 10, 10, 0.6), rgba(10, 10, 10, 0.9)), 
                              url('<?php if ($capsule['cover_image']) { echo htmlspecialchars($capsule['cover_image']); } else { echo "../assets/default_vault.jpg"; } ?>');
            background-size: cover; 
            background-position: center; 
            border-radius: 10px; 
            border: 1px solid var(--color-gold); 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            align-items: center; 
            text-align: center;
            margin-bottom: 40px;
        }

        .hero-banner h1 { color: var(--color-gold); font-size: 3rem; text-transform: uppercase; letter-spacing: 2px; text-shadow: 2px 2px 10px rgba(0,0,0,0.8); margin-bottom: 10px; }
        .hero-banner p { color: white; font-size: 1.2rem; }

        .locked-container { text-align: center; background-color: var(--color-dark-gray); padding: 50px; border-radius: 10px; border: 1px solid #333; margin-top: -50px; }
        .locked-icon { font-size: 5rem; margin-bottom: 20px; }
        .locked-container h2 { color: var(--color-red-alert); margin-bottom: 15px; }
        .locked-container p { font-size: 1.1rem; color: #888; }
        .unlock-date { font-size: 2rem; color: var(--color-gold); font-weight: bold; margin-top: 20px; display: block; }

        .message-box { font-size: 1.2rem; line-height: 1.6; color: white; background-color: var(--color-dark-gray); padding: 30px; border-left: 5px solid var(--color-gold); border-radius: 5px; margin-bottom: 40px; }
        
        .gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .media-card { background-color: var(--color-dark-gray); border: 1px solid #333; border-radius: 8px; overflow: hidden; }
        
        .media-container { width: 100%; height: 250px; background-color: #000; display: flex; justify-content: center; align-items: center; }
        .media-container img { width: 100%; height: 100%; object-fit: cover; }
        .media-container video { width: 100%; height: 100%; object-fit: cover; }
        .doc-icon { font-size: 4rem; color: var(--color-gold); }
        
        .media-footer { padding: 15px; text-align: center; border-top: 1px solid #333; }
        
        .btn-download { display: inline-block; padding: 8px 15px; background-color: var(--color-gold); color: black; text-decoration: none; font-weight: bold; border-radius: 4px; font-size: 0.9rem; transition: 0.3s; }
        .btn-download:hover { background-color: #b5952f; }
        
        .btn-back { display: inline-block; color: var(--color-silver); text-decoration: none; margin-bottom: 20px; font-weight: bold; }
        .btn-back:hover { color: var(--color-gold); }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>My Vault</h2>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="create_capsule.php">+ Create Capsule</a>
        
        <a href="shared_vaults.php">Shared Vaults 🤝</a>
        
        <a href="public_gallery.php">Public Gallery 🌍</a>
        <a href="notifications.php">Notifications 🔔</a>
        <a href="account_settings.php">Account Settings ⚙️</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <a href="javascript:history.back()" class="btn-back">← Back</a>

        <div class="hero-banner">
            <h1><?php echo htmlspecialchars($capsule['title']); ?></h1>
            <p>Category: <?php echo htmlspecialchars($capsule['category']); ?></p>
        </div>

        <?php if ($is_locked == true): ?>
            
            <div class="locked-container">
                <div class="locked-icon">🔒</div>
                <h2>This memory is not ready yet.</h2>
                <p>This vault is sealed. It cannot be opened until the exact unlock date arrives.</p>
                <span class="unlock-date"><?php echo date("F j, Y", strtotime($capsule['open_date'])); ?></span>
            </div>

        <?php else: ?>
            
            <?php if ($capsule['description'] != ""): ?>
                <div class="message-box">
                    "<?php echo nl2br(htmlspecialchars($capsule['description'])); ?>"
                </div>
            <?php endif; ?>

            <h3 style="color: var(--color-gold); margin-bottom: 20px; text-transform: uppercase; border-bottom: 1px solid #333; padding-bottom: 10px;">Vault Contents</h3>
            
            <?php if (count($files) > 0): ?>
                
                <div class="gallery">
                    <?php foreach ($files as $file): ?>
                        <div class="media-card">
                            
                            <div class="media-container">
                                <?php if ($file['file_type'] == 'image'): ?>
                                    <img src="<?php echo htmlspecialchars($file['file_path']); ?>" alt="Memory">
                                <?php elseif ($file['file_type'] == 'video'): ?>
                                    <video controls>
                                        <source src="<?php echo htmlspecialchars($file['file_path']); ?>" type="video/mp4">
                                    </video>
                                <?php else: ?>
                                    <div class="doc-icon">📄</div>
                                <?php endif; ?>
                            </div>

                            <div class="media-footer">
                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" download class="btn-download">Download File</a>
                            </div>
                            
                        </div>
                    <?php endforeach; ?>
                </div>
                
            <?php else: ?>
                <p style="text-align:center; color:#888;">No media files were attached to this vault.</p>
            <?php endif; ?>

        <?php endif; ?>

    </div>

</body>
</html>