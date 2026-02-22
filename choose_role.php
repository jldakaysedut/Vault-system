<?php
// choose_role.php

// This page does not need to connect to the database!
// Its only job is to ask the visitor what type of account they want,
// and then send them to the registration page with their choice.
// For example: clicking "Staff" sends them to "register.php?role=staff"

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Your Role | Digital Time Capsule</title>
    
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Specific styles just for this page to center everything */
        body {
            justify-content: center; /* Centers the box horizontally */
            align-items: center;     /* Centers the box vertically */
            background-color: var(--color-black);
        }
        
        .role-container {
            background-color: var(--color-dark-gray);
            padding: 40px;
            border-radius: 10px;
            border: 1px solid var(--color-silver);
            width: 100%;
            max-width: 600px;
            text-align: center;
        }

        .role-container h1 {
            color: var(--color-gold);
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .role-container p {
            color: var(--color-silver);
            margin-bottom: 30px;
            font-size: 1.1rem;
        }

        /* Styling the 3 Role Buttons */
        .role-card {
            display: block; /* Makes the whole box clickable */
            background-color: var(--color-black);
            border: 1px solid #444;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            text-decoration: none; /* Removes the blue link underline */
            transition: 0.3s; /* Makes the hover effect smooth */
        }

        /* When the mouse hovers over a card, make it glow Gold! */
        .role-card:hover {
            border-color: var(--color-gold);
            transform: translateY(-3px); /* Slightly lifts the box up */
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.1);
        }

        .role-title {
            color: var(--color-gold);
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .role-desc {
            color: var(--color-silver);
            font-size: 0.9rem;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--color-silver);
            text-decoration: none;
        }

        .back-link:hover {
            color: var(--color-gold);
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="role-container">
        <h1>Join the Vault</h1>
        <p>Select the type of account you want to create.</p>

        <a href="register.php?role=user" class="role-card">
            <div class="role-title">👤 Vault Owner (User)</div>
            <div class="role-desc">Create your own time capsules, upload memories, and share them with the world.</div>
        </a>

        <a href="register.php?role=staff" class="role-card">
            <div class="role-title">🛡️ Moderator (Staff)</div>
            <div class="role-desc">Help keep the public gallery safe by reviewing reports and removing bad content.</div>
        </a>

       

        <a href="index.php" class="back-link">← Back to Home</a>
    </div>

</body>
</html>