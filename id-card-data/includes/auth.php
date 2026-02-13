<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: admin-login.php");
        exit;
    }
}

function requireUser() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: user-login.php");
        exit;
    }
}
