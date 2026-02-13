<?php
session_start();

// Set timeout duration in seconds (30 minutes = 1800 seconds)
$timeout_duration = 1800;

// Check if user is logged in
if (isset($_SESSION['user_id'])) {

    // Check if last activity timestamp is set
    if (isset($_SESSION['LAST_ACTIVITY'])) {

        // Calculate inactive time
        $inactive_time = time() - $_SESSION['LAST_ACTIVITY'];

        if ($inactive_time > $timeout_duration) {
            // Timeout: destroy session and redirect to login
            session_unset();
            session_destroy();
            header("Location: user-login?timeout=1");
            exit;
        }
    }

    // Update last activity time
    $_SESSION['LAST_ACTIVITY'] = time();
} else {
    // Not logged in, redirect to login
    header("Location: user-login");
    exit;
}
?>
