<?php
// logout.php

// Step 1: Start the session so PHP knows WHICH user is currently logged in
session_start();

// Step 2: Clear all their personal variables (like user_id and role) out of the memory
session_unset();

// Step 3: Completely destroy the session file on the server to lock them out
session_destroy();

// Step 4: Send them safely back to the login page!
header("Location: login.php");

// Always use exit() after a header redirect so the script stops running instantly
exit();
?>