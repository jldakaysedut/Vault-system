<?php
// user/dashboard.php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$current_date = date("Y-m-d"); 
$message = "";

// Handle User Action: Asking Staff for Help
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_report'])) {
    $capsule_id = $_POST['capsule_id'];
    $reason = $_POST['reason'];

    try {
        $sql_report = "INSERT INTO reports (capsule_id, reported_by, reason, status) 
                       VALUES (:capsule_id, :user_id, :reason, 'pending')";
        $stmt_report = $pdo->prepare($sql_report);
        $stmt_report->execute([':capsule_id' => $capsule_id, ':user_id' => $user_id, ':reason' => $reason]);
        
        log_activity($pdo, $user_id, "Submitted a support request for Capsule ID: $capsule_id");
        $message = "<div class='msg-success'>Support Request sent! A Staff member will review your capsule shortly.</div>";
    } catch (PDOException $e) {
        $message = "<div class='msg-error'>Error submitting report: " . $e->getMessage() . "</div>";
    }
}

// 1. Fetch Unread Notifications
$sql_notif = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
$stmt_notif = $pdo->prepare($sql_notif);
$stmt_notif->execute([':user_id' => $user_id]);
$unread_count = $stmt_notif->fetchColumn();

// 2. Fetch User's Capsules
$sql_capsules = "SELECT c.*, COUNT(cf.id) as file_count 
                 FROM capsules c 
                 LEFT JOIN capsule_files cf ON c.id = cf.capsule_id 
                 WHERE c.user_id = :user_id 
                 GROUP BY c.id 
                 ORDER BY c.open_date ASC";
$stmt_capsules = $pdo->prepare($sql_capsules);
$stmt_capsules->execute([':user_id' => $user_id]);
$capsules = $stmt_capsules->fetchAll(PDO::FETCH_ASSOC);

// 3. Calculate Storage Space
$sql_storage = "SELECT SUM(cf.file_size) as total_bytes 
                FROM capsule_files cf 
                JOIN capsules c ON cf.capsule_id = c.id 
                WHERE c.user_id = :user_id";
$stmt_storage = $pdo->prepare($sql_storage);
$stmt_storage->execute([':user_id' => $user_id]);
$storage_result = $stmt_storage->fetch(PDO::FETCH_ASSOC);

$total_mb = 0; 
if ($storage_result['total_bytes'] > 0) {
    $total_mb = round($storage_result['total_bytes'] / 1048576, 2);
}

$max_mb = 500; 
$storage_percentage = ($total_mb / $max_mb) * 100;
if ($storage_percentage > 100) { $storage_percentage = 100; }

// 4. Find the "Next Unlocking" Capsule
$next_capsule = null;
foreach ($capsules as $capsule) {
    if ($capsule['open_date'] > $current_date) {
        $next_capsule = $capsule;
        break; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Vault | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* === THE MAGIC CSS FIX FOR THE SIDEBAR === */
        /* We changed min-height to strictly height: 100vh, and added overflow: hidden */
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; position: relative; }
        
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; height: 100vh;}
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; font-size: 1.5rem; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; transition: 0.3s; font-weight: bold; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }

        /* The main content handles the scrolling now! */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh;}
        /* ========================================= */
        
        .header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; font-size: 2.5rem; }
        
        .notif-bell { position: relative; font-size: 1.5rem; cursor: pointer; text-decoration: none; }
        .notif-badge { position: absolute; top: -5px; right: -10px; background: var(--color-red-alert); color: white; font-size: 0.7rem; padding: 2px 6px; border-radius: 50%; font-weight: bold; }

        .storage-container { width: 250px; text-align: right; }
        .storage-text { font-size: 0.85rem; margin-bottom: 5px; color: #888; }
        .progress-bg { background-color: #333; height: 10px; border-radius: 5px; overflow: hidden; }
        .progress-fill { background-color: var(--color-gold); height: 100%; width: <?php echo $storage_percentage; ?>%; transition: 1s ease-in-out; }

        .hero-banner { background: linear-gradient(135deg, var(--color-dark-gray) 0%, var(--color-black) 100%); border: 1px solid var(--color-gold); border-radius: 10px; padding: 30px; margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 5px 15px rgba(212, 175, 55, 0.1); }
        .hero-banner h2 { color: var(--color-gold); margin-bottom: 10px; }
        .hero-banner .date { font-size: 2rem; color: white; font-weight: bold; }

        h3.section-title { color: white; margin-bottom: 20px; text-transform: uppercase; font-size: 1.2rem; }
        .capsule-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        
        .capsule-card { background-color: var(--color-dark-gray); border: 1px solid #333; border-radius: 8px; overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; }
        .capsule-card:hover { border-color: var(--color-gold); transform: translateY(-5px); }
        
        .cover-image { width: 100%; height: 150px; background-size: cover; background-position: center; border-bottom: 2px solid var(--color-gold); }
        .card-content { padding: 20px; flex: 1; display: flex; flex-direction: column; }

        .privacy-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; border: 1px solid transparent; }
        .priv-private { background-color: rgba(136, 136, 136, 0.1); color: var(--color-silver); border-color: #555; }
        .priv-shared { background-color: rgba(77, 168, 218, 0.1); color: #4DA8DA; border-color: #4DA8DA; }
        .priv-public { background-color: rgba(0, 200, 80, 0.1); color: #00c850; border-color: #00c850; }

        .status-badge { display: inline-block; padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; margin-top: auto; margin-bottom: 15px; }
        .badge-locked { background-color: rgba(255, 77, 77, 0.1); color: var(--color-red-alert); border: 1px solid var(--color-red-alert); }
        .badge-opened { background-color: rgba(212, 175, 55, 0.1); color: var(--color-gold); border: 1px solid var(--color-gold); }

        .action-buttons { display: flex; gap: 10px; }
        .btn-view { flex: 1; text-align: center; padding: 10px; background-color: #333; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; transition: 0.3s; border: none; cursor: pointer; }
        .btn-view:hover { background-color: var(--color-gold); color: black; }
        .btn-help { background-color: transparent; border: 1px solid #888; color: #888; padding: 10px; border-radius: 5px; cursor: pointer; transition: 0.3s; }
        .btn-help:hover { border-color: var(--color-red-alert); color: var(--color-red-alert); }

        .msg-success { background-color: rgba(212, 175, 55, 0.1); border: 1px solid var(--color-gold); color: var(--color-gold); padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .msg-error { background-color: rgba(255, 77, 77, 0.1); border: 1px solid var(--color-red-alert); color: var(--color-red-alert); padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); justify-content: center; align-items: center; z-index: 1000; }
        .modal-box { background-color: var(--color-dark-gray); border: 1px solid var(--color-gold); padding: 30px; border-radius: 10px; width: 100%; max-width: 400px; }
        .modal-box h3 { color: var(--color-gold); margin-bottom: 15px; text-transform: uppercase; }
        .modal-box textarea { width: 100%; padding: 10px; background: var(--color-black); color: white; border: 1px solid #444; border-radius: 5px; margin-bottom: 15px; resize: none; }
        .modal-box textarea:focus { outline: none; border-color: var(--color-red-alert); }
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
        <a href="account_settings.php">Account Settings</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <div>
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
                <p>Your legacy is securely stored.</p>
            </div>
            
            <div style="display: flex; align-items: center; gap: 30px;">
                <a href="notifications.php" class="notif-bell" title="Notifications">
                    🔔 <?php if($unread_count > 0): ?><span class="notif-badge"><?php echo $unread_count; ?></span><?php endif; ?>
                </a>
                
                <div class="storage-container">
                    <div class="storage-text"><?php echo $total_mb; ?> MB / <?php echo $max_mb; ?> MB Used</div>
                    <div class="progress-bg"><div class="progress-fill"></div></div>
                </div>
            </div>
        </div>

        <?php if ($message != "") { echo $message; } ?>

        <?php if ($next_capsule): ?>
            <div class="hero-banner">
                <div>
                    <h2>Next Capsule Unlocks On:</h2>
                    <p>Title: <?php echo htmlspecialchars($next_capsule['title']); ?></p>
                </div>
                <div class="date"><?php echo date("F j, Y", strtotime($next_capsule['open_date'])); ?> 🔒</div>
            </div>
        <?php else: ?>
            <div class="hero-banner" style="justify-content: center; text-align: center;">
                <div>
                    <h2>No Upcoming Capsules</h2>
                    <a href="create_capsule.php" class="btn-gold" style="display:inline-block; margin-top:15px;">+ Create New</a>
                </div>
            </div>
        <?php endif; ?>

        <h3 class="section-title">Your Time Capsules</h3>
        
        <?php if (count($capsules) > 0): ?>
            <div class="capsule-grid">
                <?php foreach ($capsules as $capsule): ?>
                    <?php $is_locked = ($capsule['open_date'] > $current_date); ?>
                    
                    <div class="capsule-card">
                        <?php 
                        $bg_img = '../assets/default_vault.jpg';
                        if ($capsule['cover_image']) { $bg_img = $capsule['cover_image']; }
                        ?>
                        <div class="cover-image" style="background-image: url('<?php echo htmlspecialchars($bg_img); ?>');"></div>
                        
                        <div class="card-content">
                            <h4 style="color: white; margin-bottom: 5px; font-size: 1.2rem;"><?php echo htmlspecialchars($capsule['title']); ?></h4>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <p style="color: #888; font-size: 0.9rem; margin: 0;"><?php echo $capsule['file_count']; ?> Items Inside</p>
                                
                                <?php if ($capsule['privacy_level'] == 'private'): ?>
                                    <span class="privacy-badge priv-private">🔒 Private</span>
                                <?php elseif ($capsule['privacy_level'] == 'shared'): ?>
                                    <span class="privacy-badge priv-shared">🤝 Shared</span>
                                <?php elseif ($capsule['privacy_level'] == 'public'): ?>
                                    <span class="privacy-badge priv-public">🌍 Public</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($is_locked): ?>
                                <span class="status-badge badge-locked">🔒 Unlocks: <?php echo date("M j, Y", strtotime($capsule['open_date'])); ?></span>
                            <?php else: ?>
                                <span class="status-badge badge-opened">🔓 Available Now</span>
                            <?php endif; ?>

                            <div class="action-buttons">
                                <?php if ($is_locked): ?>
                                    <button class="btn-view" style="opacity: 0.5; cursor: not-allowed; background-color: #222;" disabled>Sealed</button>
                                <?php else: ?>
                                    <a href="view_capsule.php?id=<?php echo $capsule['id']; ?>" class="btn-view">Open</a>
                                <?php endif; ?>
                                
                                <button class="btn-help" onclick="openReportModal(<?php echo $capsule['id']; ?>, '<?php echo htmlspecialchars(addslashes($capsule['title'])); ?>')" title="Request Staff Help">🚩 Help</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: #888;">Your vault is currently empty. Click "+ Create Capsule" to get started.</p>
        <?php endif; ?>

    </div>

    <div class="modal-overlay" id="reportModal">
        <div class="modal-box">
            <h3>Request Staff Help</h3>
            <p style="font-size: 0.9rem; color: #888; margin-bottom: 15px;">Having an issue with capsule: <strong id="modalCapsuleTitle" style="color: white;"></strong>?</p>
            
            <form action="dashboard.php" method="POST">
                <input type="hidden" name="capsule_id" id="modalCapsuleId" value="">
                <label for="reason" style="color: var(--color-silver); font-size: 0.9rem; margin-bottom: 5px; display:block;">Describe the problem:</label>
                <textarea name="reason" rows="4" placeholder="e.g. My video won't play..." required></textarea>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="submit_report" class="btn-view" style="background-color: var(--color-red-alert); color: white;">Submit Report</button>
                    <button type="button" class="btn-view" style="background-color: #333;" onclick="closeReportModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openReportModal(capsuleId, capsuleTitle) {
            document.getElementById('modalCapsuleId').value = capsuleId;
            document.getElementById('modalCapsuleTitle').innerText = capsuleTitle;
            document.getElementById('reportModal').style.display = 'flex';
        }
        function closeReportModal() {
            document.getElementById('reportModal').style.display = 'none';
        }
    </script>
</body>
</html>