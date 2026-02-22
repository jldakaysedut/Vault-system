<?php
// login.php

// Start the session so we can remember who is logged in
session_start();

// Include our database connection
require 'includes/db_connect.php';

// Create an empty variable to hold error messages (like "Wrong password")
$error_message = ""; 

// Step 1: Did the user click the "Login" button?
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Get the email and password they typed into the form
    $user_email = $_POST['email'];
    $user_password = $_POST['password'];

    // Step 2: Search the database for this exact email
    $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $user_email]);
    $found_user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Step 3: Did we find a user?
    if ($found_user) {
        
        // Step 4: Does the typed password match the hidden password in the database?
        if (password_verify($user_password, $found_user['password'])) {
            
            // Step 5: Check if their account is allowed to log in
            if ($found_user['status'] == 'deactivated') {
                $error_message = "Your account has been locked by an Admin.";
            } else if ($found_user['status'] == 'pending') {
                $error_message = "Your account is still waiting for Admin approval.";
            } else {
                
                // SUCCESS! The account is active and password is correct.
                // Save their info in the session so other pages know who they are.
                $_SESSION['user_id'] = $found_user['id'];
                $_SESSION['username'] = $found_user['username'];
                $_SESSION['role'] = $found_user['role'];

                // Save this action in our activity log!
                log_activity($pdo, $found_user['id'], "Logged in to the system successfully.");

                // Step 6: Send them to the right dashboard based on their role
                if ($found_user['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                } else if ($found_user['role'] == 'staff') {
                    header("Location: staff/dashboard.php");
                } else {
                    header("Location: user/dashboard.php");
                }
                
                // Always use exit() after a header redirect!
                exit(); 
            }
        } else {
            // Password did not match
            $error_message = "Incorrect password. Please try again.";
        }
    } else {
        // Email was not found in the database
        $error_message = "No account found with that email address.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Specific styles just for the login page */
        body {
            justify-content: center; /* Centers the box horizontally */
            align-items: center;     /* Centers the box vertically */
            background-color: var(--color-black); /* Using our CSS variable! */
        }
        .login-box {
            background-color: var(--color-dark-gray);
            padding: 40px;
            border-radius: 10px;
            border: 1px solid var(--color-silver);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .login-box h2 {
            color: var(--color-gold);
            margin-bottom: 20px;
            text-transform: uppercase;
        }
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--color-silver);
        }
        .input-group input {
            width: 100%;
            padding: 12px;
            background-color: var(--color-black);
            border: 1px solid #444;
            color: white;
            border-radius: 5px;
        }
        .input-group input:focus {
            border-color: var(--color-gold);
            outline: none;
        }
        .error-box {
            background-color: rgba(255, 77, 77, 0.1);
            color: var(--color-red-alert);
            border: 1px solid var(--color-red-alert);
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <div class="login-box">
        <h2>Unlock Your Vault</h2>

        <?php if ($error_message != ""): ?>
            <div class="error-box">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn-gold" style="width: 100%;">Enter Vault</button>
        </form>

        <p style="margin-top: 20px; font-size: 0.9rem;">
            Don't have a vault yet? <br>
            <a href="choose_role.php" style="color: var(--color-gold); font-weight: bold; text-decoration: none;">Register Here</a>
        </p>
    </div>

</body>
</html>