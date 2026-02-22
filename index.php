<?php
// index.php
session_start();

// If they are already logged in, redirect them
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') header("Location: admin/dashboard.php");
    elseif ($_SESSION['role'] == 'staff') header("Location: staff/dashboard.php");
    else header("Location: user/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Time Capsule | Preserve Your Legacy</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body, html { height: 100%; background-color: #0a0a0a; }

        /* The Clock Background */
        .hero-section {
            height: 100vh;
            background-image: linear-gradient(rgba(10, 10, 10, 0.85), rgba(10, 10, 10, 0.95)), 
                              url('https://images.unsplash.com/photo-1501139083538-0139583c060f?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 20px;
        }

        .hero-content { max-width: 800px; animation: fadeIn 1.5s ease-in-out; }
        h1 { color: #D4AF37; font-size: 4rem; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 2px; }
        p { color: #C0C0C0; font-size: 1.2rem; line-height: 1.6; margin-bottom: 40px; }

        .btn-container { display: flex; gap: 20px; justify-content: center; }
        .btn { padding: 15px 40px; font-size: 1.1rem; font-weight: bold; text-decoration: none; border-radius: 5px; transition: all 0.3s ease; text-transform: uppercase; }
        .btn-gold { background-color: #D4AF37; color: #0a0a0a; border: 2px solid #D4AF37; }
        .btn-gold:hover { background-color: transparent; color: #D4AF37; box-shadow: 0 0 15px rgba(212, 175, 55, 0.5); }
        .btn-outline { background-color: transparent; color: #C0C0C0; border: 2px solid #C0C0C0; }
        .btn-outline:hover { border-color: #D4AF37; color: #D4AF37; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <div class="hero-section">
        <div class="hero-content">
            <h1>Digital Time Capsule</h1>
            <p>Some memories are meant to be locked away until the perfect moment. Store your videos, photos, and letters today, and set a date for the future.</p>
            <div class="btn-container">
                <a href="login.php" class="btn btn-gold">Unlock Vault</a>
                <a href="choose_role.php" class="btn btn-outline">Start a Legacy</a>
            </div>
        </div>
    </div>
</body>
</html>