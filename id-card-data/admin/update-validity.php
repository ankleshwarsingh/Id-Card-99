<?php
include '../includes/auth.php';
requireAdmin();
require_once '../db-conn.php';

$user_id = intval($_POST['user_id'] ?? 0);
$expiry  = $_POST['expiry_date'] ?? '';

if ($user_id === 0) {
    header("Location: manage-users");
    exit;
}

if ($expiry === '') {
    // Unlimited
    $stmt = $conn->prepare("UPDATE users SET expiry_date = NULL WHERE id = ?");
    $stmt->bind_param("i", $user_id);
} else {
    $stmt = $conn->prepare("UPDATE users SET expiry_date = ? WHERE id = ?");
    $stmt->bind_param("si", $expiry, $user_id);
}

$stmt->execute();

header("Location: manage-users");
exit;
