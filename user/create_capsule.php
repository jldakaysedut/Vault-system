<?php
// user/create_capsule.php

// Step 1: Start the session and check security
session_start();

// Kick them out if they are not a logged-in user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

// Step 2: Connect to the database
require '../includes/db_connect.php';

$message = "";
$user_id = $_SESSION['user_id'];

// Step 3: Fetch all other active users so we can share vaults with them
// We use "!=" which means "Not Equal To", so the user doesn't see their own name in the list!
$sql_users = "SELECT id, username FROM users WHERE id != :user_id AND status = 'active'";
$stmt_users = $pdo->prepare($sql_users);
$stmt_users->execute([':user_id' => $user_id]);
$all_users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

// ==========================================================
// HANDLE THE FORM WHEN THE USER CLICKS "SEAL CAPSULE"
// ==========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Grab all the text they typed into the form
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $open_date = $_POST['open_date'];
    $privacy_level = $_POST['privacy_level'];
    
    // 2. Create a random secret link just in case they make it public later
    $share_link = uniqid('vault_'); 
    
    // 3. Handle the Cover Image Upload
    $cover_image_path = null; // Default to empty
    
    // Check if they uploaded a file, and make sure there were no errors
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        
        // Find out if it's a jpg, png, etc.
        $ext = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        
        // Give the file a brand new, random name so it doesn't overwrite other files
        $cover_name = uniqid("cover_") . "." . $ext;
        
        // Tell PHP where to save the actual file on our computer/server
        $cover_image_path = '../assets/uploads/' . $cover_name;
        
        // Move the file from the temporary upload folder to our real folder!
        move_uploaded_file($_FILES['cover_image']['tmp_name'], $cover_image_path);
    }

    try {
        // 4. Save the Main Capsule Details to the Database
        $sql_insert = "INSERT INTO capsules (user_id, title, description, category, open_date, privacy_level, cover_image, share_link) 
                       VALUES (:user_id, :title, :description, :category, :open_date, :privacy, :cover_image, :share_link)";
        
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([
            ':user_id' => $user_id, 
            ':title' => $title, 
            ':description' => $description, 
            ':category' => $category, 
            ':open_date' => $open_date, 
            ':privacy' => $privacy_level, 
            ':cover_image' => $cover_image_path, 
            ':share_link' => $share_link
        ]);
        
        // Grab the ID of the capsule we literally just created!
        $capsule_id = $pdo->lastInsertId();

        // Log this awesome action
        log_activity($pdo, $user_id, "Sealed a new Time Capsule: " . $title);

        // 5. Did they choose "Shared" and select friends?
        if ($privacy_level == 'shared' && isset($_POST['shared_users'])) {
            
            // Loop through every friend they checked the box for
            foreach ($_POST['shared_users'] as $shared_user_id) {
                
                // Save the share in the database
                $sql_share = "INSERT INTO capsule_shares (capsule_id, shared_with_user_id) VALUES (:cap_id, :friend_id)";
                $stmt_share = $pdo->prepare($sql_share);
                $stmt_share->execute([':cap_id' => $capsule_id, ':friend_id' => $shared_user_id]);
                
                // Send that friend a Notification Bell alert!
                $notif_msg = $_SESSION['username'] . " shared a new Time Capsule with you: '" . $title . "'";
                $sql_notif = "INSERT INTO notifications (user_id, message) VALUES (:friend_id, :msg)";
                $stmt_notif = $pdo->prepare($sql_notif);
                $stmt_notif->execute([':friend_id' => $shared_user_id, ':msg' => $notif_msg]);
            }
        }

        // 6. Handle the Multiple Files Upload (The Memories inside the vault!)
        if (isset($_FILES['capsule_files'])) {
            
            // Count exactly how many files they uploaded
            $total_files = count($_FILES['capsule_files']['name']);
            
            // Loop through them one by one
            for ($i = 0; $i < $total_files; $i++) {
                
                if ($_FILES['capsule_files']['error'][$i] == 0) {
                    
                    // Get the file extension (jpg, mp4, pdf, etc.)
                    $file_ext = strtolower(pathinfo($_FILES['capsule_files']['name'][$i], PATHINFO_EXTENSION));
                    
                    // Decide if it's an image, video, or document
                    $file_type = 'document'; // Default
                    if ($file_ext == 'jpg' || $file_ext == 'png' || $file_ext == 'jpeg' || $file_ext == 'gif') {
                        $file_type = 'image';
                    } else if ($file_ext == 'mp4' || $file_ext == 'mov' || $file_ext == 'avi') {
                        $file_type = 'video';
                    }
                    
                    // Create a random name and save it to the folder
                    $new_file_name = uniqid("cap_" . $capsule_id . "_") . "." . $file_ext;
                    $file_path = '../assets/uploads/' . $new_file_name;
                    
                    if (move_uploaded_file($_FILES['capsule_files']['tmp_name'][$i], $file_path)) {
                        // If it successfully moved to the folder, save the path in the database!
                        $sql_file = "INSERT INTO capsule_files (capsule_id, file_path, file_type, file_size) VALUES (:cap_id, :path, :type, :size)";
                        $stmt_file = $pdo->prepare($sql_file);
                        $stmt_file->execute([
                            ':cap_id' => $capsule_id,
                            ':path' => $file_path,
                            ':type' => $file_type,
                            ':size' => $_FILES['capsule_files']['size'][$i]
                        ]);
                    }
                }
            }
        }
        
        $message = "<div class='msg-success'>Vault Sealed! Your cover image and memories have been safely stored.</div>";
        
    } catch (PDOException $e) {
        $message = "<div class='msg-error'>Error: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Capsule | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* 1. Lock the body to the exact height of the screen so it NEVER scrolls */
body { 
    background-color: var(--color-black); 
    display: flex; 
    height: 100vh; 
    overflow: hidden; 
}

/* 2. Lock the sidebar to the exact height of the screen */
.sidebar { 
    width: 250px; 
    background-color: var(--color-dark-gray); 
    padding: 30px 20px; 
    border-right: 1px solid #333; 
    display: flex; 
    flex-direction: column; 
    height: 100vh; 
}

/* 3. Tell the main content area that IT is the only thing allowed to scroll! */
.main-content { 
    flex: 1; 
    padding: 40px; 
    overflow-y: auto; /* This creates the scrollbar just for the right side */
    height: 100vh; 
    /* For account settings specifically, keep these next two: */
    display: flex; 
    flex-direction: column; 
    align-items: center; 
}
        .sidebar h2 { color: var(--color-gold); margin-bottom: 30px; text-transform: uppercase; }
        .sidebar a { display: block; color: var(--color-silver); text-decoration: none; padding: 12px; margin-bottom: 10px; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: var(--color-gold); color: var(--color-black); }
        

        
        /* Form Box Styles */
        .form-container { background-color: var(--color-dark-gray); padding: 40px; border-radius: 10px; border: 1px solid #333; width: 100%; max-width: 600px; height: fit-content; }
        .form-container h1 { color: var(--color-gold); margin-bottom: 20px; text-transform: uppercase; }

        .input-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: white; }
        input, select, textarea { width: 100%; padding: 12px; background-color: var(--color-black); border: 1px solid #444; color: white; border-radius: 5px; }
        input:focus, select:focus, textarea:focus { border-color: var(--color-gold); outline: none; }
        
        /* Special Box for File Uploads */
        .file-box { border: 2px dashed var(--color-gold); padding: 20px; text-align: center; background-color: rgba(212, 175, 55, 0.05); color: var(--color-gold); cursor: pointer; }
        
        /* Success/Error Messages */
        .msg-success { background-color: rgba(212, 175, 55, 0.1); border: 1px solid var(--color-gold); color: var(--color-gold); padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .msg-error { background-color: rgba(255, 77, 77, 0.1); border: 1px solid var(--color-red-alert); color: var(--color-red-alert); padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        
        /* Hidden by default until "Shared" is selected */
        #shared-users-group { display: none; }
        
        /* Hide all users in the box by default until they search */
        .user-item { display: none; margin-bottom: 8px; cursor: pointer; padding: 8px; border-radius: 4px; border: 1px solid #333; background-color: var(--color-black); }
        .user-item:hover { background-color: #222; border-color: var(--color-gold); }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>My Vault</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="create_capsule.php" class="active">+ Create Capsule</a>
        <a href="shared_vaults.php">Shared Vaults 🤝</a>
        <a href="public_gallery.php">Public Gallery 🌍</a>
        <a href="notifications.php">Notifications 🔔</a>
        <a href="account_settings.php">Account Settings</a>
        <a href="../logout.php" style="color: var(--color-red-alert); margin-top: auto;">Logout</a>
    </div>

    <div class="main-content">
        <div class="form-container">
            <h1>Seal a New Memory</h1>
            
            <?php if ($message != "") { echo $message; } ?>

            <form action="create_capsule.php" method="POST" enctype="multipart/form-data">
                
                <div class="input-group">
                    <label>Capsule Title</label>
                    <input type="text" name="title" required>
                </div>
                
                <div class="input-group">
                    <label>Message / Description</label>
                    <textarea name="description" rows="3" placeholder="Write a note to the future..."></textarea>
                </div>

                <div style="display: flex; gap: 20px;">
                    <div class="input-group" style="flex: 1;">
                        <label>Category</label>
                        <select name="category">
                            <option value="Personal">Personal Growth</option>
                            <option value="Family">Family & Friends</option>
                            <option value="Career">Career & Education</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="input-group" style="flex: 1;">
                        <label>Unlock Date</label>
                        <input type="date" name="open_date" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                    </div>
                </div>

                <div class="input-group">
                    <label>Privacy Level</label>
                    <select id="privacy_level" name="privacy_level" onchange="toggleUserSelect()">
                        <option value="private">🔒 Private (Only Me)</option>
                        <option value="shared">🤝 Shared (Pick specific friends)</option>
                        <option value="public">🌍 Public (Anyone with the link)</option>
                    </select>
                </div>

                <div class="input-group" id="shared-users-group">
                    <label style="color: var(--color-gold);">Search & Select Friends</label>
                    <input type="text" id="userSearch" onkeyup="filterUsers()" placeholder="🔍 Type a username to search..." style="margin-bottom: 10px;">
                    
                    <div id="userList" style="max-height: 150px; overflow-y: auto; background: var(--color-black); border: 1px solid #444; border-radius: 5px; padding: 10px;">
                        
                        <?php foreach ($all_users as $u): ?>
                            <label class="user-item">
                                <input type="checkbox" name="shared_users[]" value="<?php echo $u['id']; ?>" style="width: auto; margin-right: 10px;"> 
                                <span class="uname"><?php echo htmlspecialchars($u['username']); ?></span>
                            </label>
                        <?php endforeach; ?>
                        
                        <div id="no-results" style="display:none; color:#888; font-size:0.9rem; text-align:center;">No users match that search.</div>
                    </div>
                </div>

                <div class="input-group">
                    <label style="color: var(--color-gold);">🖼️ Vault Cover Image</label>
                    <input type="file" name="cover_image" class="file-box" accept="image/*" required>
                </div>

                <div class="input-group">
                    <label>Memories Inside (Upload Photos, Videos, Documents)</label>
                    <input type="file" name="capsule_files[]" class="file-box" multiple required>
                </div>

                <button type="submit" class="btn-gold" style="width: 100%; padding: 15px; font-size: 1.1rem; text-transform: uppercase;">Seal Capsule</button>
            </form>
        </div>
    </div>

    <script>
        // Function 1: Show or Hide the Search Box
        function toggleUserSelect() {
            // Find out what the user picked in the dropdown
            let privacyChoice = document.getElementById("privacy_level").value;
            let sharedBox = document.getElementById("shared-users-group");
            
            // If they picked 'shared', make the box visible. Otherwise, hide it!
            if(privacyChoice === 'shared') {
                sharedBox.style.display = 'block';
            } else {
                sharedBox.style.display = 'none';
                
                // If they hide it, we should un-check any boxes they accidentally clicked
                let allCheckboxes = document.querySelectorAll('input[name="shared_users[]"]');
                allCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = false;
                });
            }
        }

        // Function 2: The Search Filter
        function filterUsers() {
            // Get what the user typed and make it lowercase
            let typedText = document.getElementById('userSearch').value.toLowerCase();
            
            // Get all the user labels in the box
            let allUserItems = document.querySelectorAll('.user-item');
            
            let noResultsMessage = document.getElementById('no-results');
            let matchCount = 0; // Keep track of how many we find
            
            // Look at every single user item one by one
            allUserItems.forEach(function(item) {
                // Get the username text inside that item
                let username = item.querySelector('.uname').innerText.toLowerCase();
                let checkbox = item.querySelector('input[type="checkbox"]');
                
                // Rule 1: If they typed something AND it matches the username... show it!
                if (typedText !== "" && username.includes(typedText)) {
                    item.style.display = 'block';
                    matchCount = matchCount + 1;
                } 
                // Rule 2: If they already checked the box, keep showing it even if they search for someone else!
                else if (checkbox.checked == true) {
                    item.style.display = 'block'; 
                } 
                // Rule 3: Hide it
                else {
                    item.style.display = 'none';
                }
            });

            // If they typed something but we found 0 matches, show the "No Results" message
            if (typedText !== "" && matchCount === 0) {
                noResultsMessage.style.display = 'block';
            } else {
                noResultsMessage.style.display = 'none';
            }
        }
    </script>
</body>
</html>