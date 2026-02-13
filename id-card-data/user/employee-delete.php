<?php
require_once 'session-check.php';
require_once '../db-conn.php';
require_once '../includes/auth.php';
requireUser();

$id = (int) ($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id || $id === 0) {
    die("Invalid request");
}

// ==========================
// DETERMINE USER TYPE AND TABLE
// ==========================
$stmtUser = $conn->prepare("SELECT user_type FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$userRes = $stmtUser->get_result();
if ($userRes->num_rows === 0) die("User not found");

$user = $userRes->fetch_assoc();
$user_type = $user['user_type'];

// Table & directories mapping
$tables = [
    'Company'  => 'employee_records',
    'School'   => 'school_students',
    'Pharmacy' => 'pharmacy_students'
];

$photoDirs = [
    'Company'  => "../uploads/photos/",
    'School'   => "../uploads/school_photos/",
    'Pharmacy' => "../uploads/pharmacy_photos/"
];

$signDirs = [
    'Company'  => "../uploads/signatures/",
    'School'   => "", // no signatures
    'Pharmacy' => ""  // no signatures
];

$table = $tables[$user_type] ?? die('Invalid user type');
$photoDir = rtrim($photoDirs[$user_type], '/') . '/';
$signDir  = rtrim($signDirs[$user_type], '/') . '/';
$hasSignature = ($user_type === 'Company');

// ==========================
// FETCH FILES TO DELETE
// ==========================
$stmt = $conn->prepare(
    "SELECT photo" . ($hasSignature ? ", signature" : "") . " FROM $table WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();

if ($row) {
    // -------------------------
    // DELETE PHOTO
    // -------------------------
    if (!empty($row['photo'])) {
        // Remove any folder prefix stored in DB
        $photoName = basename($row['photo']);
        $photoPath = $photoDir . $photoName;

        if (file_exists($photoPath)) {
            unlink($photoPath);
        }
    }

    // -------------------------
    // DELETE SIGNATURE
    // -------------------------
    if ($hasSignature && !empty($row['signature'])) {
        $signName = basename($row['signature']);
        $signPath = $signDir . $signName;

        if (file_exists($signPath)) {
            unlink($signPath);
        }
    }

    // -------------------------
    // DELETE DB RECORD
    // -------------------------
    $stmtDel = $conn->prepare("DELETE FROM $table WHERE id = ? AND user_id = ?");
    $stmtDel->bind_param("ii", $id, $user_id);
    $stmtDel->execute();
}

// Redirect back to dashboard with success flag
header("Location: user-dashboard?deleted=1");
exit;
