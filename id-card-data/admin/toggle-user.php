<?php
include '../includes/auth.php';
requireAdmin();
require_once '../db-conn.php';

// if (!isset($_SESSION['admin'])) {
//     header("Location: admin-login.php");
//     exit;
// }

$id = (int) ($_GET['id'] ?? 0);
$status = $_GET['status'] ?? '';

if (!in_array($status, ['Enable', 'Disable'])) {
    die("Invalid status");
}

$stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $id);
$stmt->execute();


header("Location: manage-users");
exit;
