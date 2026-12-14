<?php
// Start the session only when needed.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require an authenticated user.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../PHP FORM/login.php?error=Please log in first");
    exit();
}
?>
