<?php
// register.php

// Include our database connection
require 'includes/db_connect.php';

// Create empty variables to hold our messages
$error_message = ""; 
$success_message = "";

// Step 1: Find out what role they clicked on the previous page
// If they didn't click a role, we will just assume they are a normal 'user'
$selected_role = "user";
if (isset($_GET['role'])) {
    $selected_role = $_GET['role'];
}

// Step 2: Did the user click the "Create Account" button?
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Grab all the information they typed into the form
    $form_username = $_POST['username'];
    $form_email = $_POST['email'];
    $form_password = $_POST['password'];
    $form_confirm = $_POST['confirm_password'];
    $form_role = $_POST['role'];
    
    // If they are registering as staff, grab the staff ID. Otherwise, leave it empty.
    $form_staff_id = null;
    if ($form_role == 'staff') {
        $form_staff_id = $_POST['staff_id'];
    }

    // Step 3: Check if the two passwords match
    if ($form_password !== $form_confirm) {
        $error_message = "Oops! Your passwords do not match. Please try again.";
    } else {
        
        // Step 4: Check if this email is already registered in our database
        $check_sql = "SELECT id FROM users WHERE email = :email";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([':email' => $form_email]);
        
        if ($check_stmt->rowCount() > 0) {
            $error_message = "An account with that email already exists!";
        } else {
            
            // Step 5: Hash the password
            $hashed_password = password_hash($form_password, PASSWORD_DEFAULT);

            // --- THE NEW LOGIC: Determine their account status ---
            $initial_status = 'active'; // Regular users are active right away!
            
            if ($form_role == 'staff') {
                $initial_status = 'pending'; // Staff still needs Admin approval
            }
            // -----------------------------------------------------

            // Step 6: Save the new user to the database!
            try {
                // Notice we replaced 'pending' with :status so it changes dynamically!
                $insert_sql = "INSERT INTO users (username, email, password, role, staff_id, status) 
                               VALUES (:username, :email, :password, :role, :staff_id, :status)";
                
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([
                    ':username' => $form_username,
                    ':email' => $form_email,
                    ':password' => $hashed_password,
                    ':role' => $form_role,
                    ':staff_id' => $form_staff_id,
                    ':status' => $initial_status // This saves either 'active' or 'pending'
                ]);

                // Grab the ID of the user we just created
                $new_user_id = $pdo->lastInsertId();

                // Log this action in our activity tracker!
                log_activity($pdo, $new_user_id, "Created a new " . $form_role . " account.");

                // Show them the correct success message based on their role
                if ($form_role == 'staff') {
                    $success_message = "Account created! Please wait for an Admin to approve your Staff account before logging in.";
                } else {
                    $success_message = "Vault registered successfully! You can now log in immediately.";
                }
                
            } catch (PDOException $e) {
                // If something goes wrong with the database, show the error safely
                $error_message = "Database Error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Specific styles just for the register page to center the box */
        body {
            justify-content: center;
            align-items: center;
            background-color: var(--color-black);
        }
        .register-box {
            background-color: var(--color-dark-gray);
            padding: 40px;
            border-radius: 10px;
            border: 1px solid var(--color-silver);
            width: 100%;
            max-width: 500px;
        }
        .register-box h2 {
            color: var(--color-gold);
            margin-bottom: 20px;
            text-align: center;
            text-transform: uppercase;
        }
        .input-group {
            margin-bottom: 20px;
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
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-box {
            background-color: rgba(0, 200, 80, 0.1);
            color: #00c850;
            border: 1px solid #00c850;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="register-box">
        <h2>Join the Vault</h2>
        <p style="text-align: center; margin-bottom: 20px; color: #888;">
            Registering as: <strong style="color: var(--color-gold); text-transform: capitalize;"><?php echo $selected_role; ?></strong>
        </p>

        <?php if ($error_message != ""): ?>
            <div class="error-box"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if ($success_message != ""): ?>
            <div class="success-box">
                <?php echo $success_message; ?><br><br>
                <a href="login.php" class="btn-gold" style="display: inline-block;">Go to Login</a>
            </div>
        <?php else: ?>

            <form action="register.php?role=<?php echo $selected_role; ?>" method="POST">
                
                <input type="hidden" name="role" value="<?php echo $selected_role; ?>">

                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>

                <div class="input-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <?php if ($selected_role == 'staff'): ?>
                    <div class="input-group">
                        <label for="staff_id" style="color: var(--color-gold);">Staff ID Badge Number</label>
                        <input type="text" id="staff_id" name="staff_id" required>
                    </div>
                <?php endif; ?>
                
                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="input-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn-gold" style="width: 100%; margin-top: 10px;">Create Account</button>
            </form>

        <?php endif; ?>

        <p style="text-align: center; margin-top: 20px; font-size: 0.9rem;">
            Already have a vault? <br>
            <a href="login.php" style="color: var(--color-gold); font-weight: bold; text-decoration: none;">Login Here</a>
        </p>
    </div>

</body>
</html>