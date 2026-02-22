<?php
// user/account_settings.php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

require '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$success_message = "";
$error_message = "";

// Handle Form 1: Update Profile
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $new_username = $_POST['username'];
    $new_email = $_POST['email'];

    try {
        $check_sql = "SELECT id FROM users WHERE email = :email AND id != :user_id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([':email' => $new_email, ':user_id' => $user_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $error_message = "That email address is already taken by another user.";
        } else {
            $update_sql = "UPDATE users SET username = :username, email = :email WHERE id = :user_id";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([':username' => $new_username, ':email' => $new_email, ':user_id' => $user_id]);
            
            $_SESSION['username'] = $new_username;
            log_activity($pdo, $user_id, "Updated their profile information.");
            $success_message = "Profile updated successfully!";
        }
    } catch (PDOException $e) {
        $error_message = "Database Error: " . $e->getMessage();
    }
}

// Handle Form 2: Change Password
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $pass_sql = "SELECT password FROM users WHERE id = :user_id";
    $pass_stmt = $pdo->prepare($pass_sql);
    $pass_stmt->execute([':user_id' => $user_id]);
    $user_record = $pass_stmt->fetch(PDO::FETCH_ASSOC);

    if (password_verify($current_password, $user_record['password']) == false) {
        $error_message = "Your current password was incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Your new passwords do not match.";
    } else {
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_pass_sql = "UPDATE users SET password = :password WHERE id = :user_id";
        $update_pass_stmt = $pdo->prepare($update_pass_sql);
        $update_pass_stmt->execute([':password' => $hashed_new_password, ':user_id' => $user_id]);
        
        log_activity($pdo, $user_id, "Changed their account password.");
        $success_message = "Password changed securely!";
    }
}

// Fetch current data
$fetch_sql = "SELECT username, email FROM users WHERE id = :user_id";
$fetch_stmt = $pdo->prepare($fetch_sql);
$fetch_stmt->execute([':user_id' => $user_id]);
$current_user_info = $fetch_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* THE MAGIC SIDEBAR FIX */
        body { background-color: var(--color-black); display: flex; height: 100vh; overflow: hidden; }

        .sidebar { width: 250px; background-color: var(--color-dark-gray); padding: 30px 20px; border-right: 1px solid #333; display: flex; flex-direction: column; height: 100vh; }
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        
        .main-content { flex: 1; padding: 40px; overflow-y: auto; height: 100vh; display: flex; flex-direction: column; align-items: center;}
        
        .header { width: 100%; max-width: 600px; margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 20px; }
        .header h1 { color: white; }
        .header p { color: var(--color-silver); }

        .settings-box { background-color: var(--color-dark-gray); padding: 40px; border-radius: 10px; border: 1px solid #333; width: 100%; max-width: 600px; margin-bottom: 30px; }
        .settings-box h3 { color: var(--color-gold); margin-bottom: 20px; text-transform: uppercase; border-bottom: 1px solid #333; padding-bottom: 10px; }

        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; margin-bottom: 8px; font-weight: bold; color: white; }
        .input-group input { width: 100%; padding: 12px; background-color: var(--color-black); border: 1px solid #444; color: white; border-radius: 5px; }
        .input-group input:focus { border-color: var(--color-gold); outline: none; }

        .msg-success { background-color: rgba(212, 175, 55, 0.1); border: 1px solid var(--color-gold); color: var(--color-gold); padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; width: 100%; max-width: 600px;}
        .msg-error { background-color: rgba(255, 77, 77, 0.1); border: 1px solid var(--color-red-alert); color: var(--color-red-alert); padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; width: 100%; max-width: 600px;}
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>My Vault</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="create_capsule.php">+ Create Capsule</a>
        <a href="shared_vaults.php">Shared Vaults 🤝</a>
        <a href="public_gallery.php">Public Gallery 🌍</a>
        <a href="notifications.php">Notifications 🔔</a>
        <a href="account_settings.php" class="active">Account Settings ⚙️</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout 🚪</a>
    </div>

    <div class="main-content">
        
        <div class="header">
            <h1>Account Settings</h1>
            <p>Update your personal vault information.</p>
        </div>

        <?php if ($success_message != ""): ?>
            <div class="msg-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if ($error_message != ""): ?>
            <div class="msg-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="settings-box">
            <h3>Profile Information</h3>
            <form action="account_settings.php" method="POST">
                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($current_user_info['username']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($current_user_info['email']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn-gold" style="width: 100%;">Save Profile Changes</button>
            </form>
        </div>

        <div class="settings-box">
            <h3>Change Password</h3>
            <form action="account_settings.php" method="POST">
                <div class="input-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="input-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="input-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn-gold" style="width: 100%;">Update Password</button>
            </form>
        </div>

    </div>

</body>
</html>