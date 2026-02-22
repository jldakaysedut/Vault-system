<?php
// staff/view_public_content.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit(); 
}

require '../includes/db_connect.php';

if (!isset($_GET['id'])) { die("ID Missing"); }
$id = $_GET['id'];

// Fetch Capsule (Must be Public)
$stmt = $pdo->prepare("SELECT * FROM capsules WHERE id = :id AND privacy_level = 'public'");
$stmt->execute([':id' => $id]);
$capsule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$capsule) {
    die("Unauthorized: Staff can only view Public vaults directly.");
}

// Fetch Files
$stmt_files = $pdo->prepare("SELECT * FROM capsule_files WHERE capsule_id = :id");
$stmt_files->execute([':id' => $id]);
$files = $stmt_files->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Public View | Staff</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; margin: 0; }
        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: black; }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; color: white; }
        .header { border-bottom: 1px solid #333; margin-bottom: 30px; padding-bottom: 20px; }
        .header h1 { color: var(--color-gold); margin: 0 0 10px 0; }
        
        .gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .media-card { background: #111; border: 1px solid #333; border-radius: 8px; overflow: hidden; }
        .media-card img, .media-card video { width: 100%; height: 200px; object-fit: cover; display: block; }
        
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
        <a href="javascript:history.back()" class="btn-back">← Back to Vaults</a>

        <div class="header">
            <h1>Inspecting: <?php echo htmlspecialchars($capsule['title']); ?></h1>
            <p style="color: var(--color-silver);"><?php echo htmlspecialchars($capsule['description']); ?></p>
        </div>

        <div class="gallery">
            <?php foreach ($files as $f): ?>
                <div class="media-card">
                    <?php 
                        // Fix the path to point to assets/uploads properly!
                        $file_url = "../assets/uploads/" . basename($f['file_path']); 
                    ?>
                    <?php if ($f['file_type'] == 'image'): ?>
                        <img src="<?php echo $file_url; ?>" alt="Vault Image">
                    <?php elseif ($f['file_type'] == 'video'): ?>
                        <video controls src="<?php echo $file_url; ?>"></video>
                    <?php else: ?>
                        <div style="padding: 50px 10px; text-align: center; color: var(--color-gold);">📄 Document File</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (count($files) == 0): ?>
                <p style="color: #666;">This vault has no uploaded files.</p>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>