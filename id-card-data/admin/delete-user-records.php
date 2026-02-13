<?php
include '../includes/auth.php';
requireAdmin();
require_once '../db-conn.php';

$user_id = (int) ($_GET['user_id'] ?? 0);
if (!$user_id) die("Invalid user");

// =======================
// FETCH USER TYPE
// =======================
$stmtUser = $conn->prepare("SELECT user_type FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$userRes = $stmtUser->get_result();
if ($userRes->num_rows === 0) die("User not found");
$user = $userRes->fetch_assoc();
$user_type = $user['user_type'];

// =======================
// MAP TABLES & FILE DIRS
// =======================
$tables = [
    'Company' => 'employee_records',
    'School'  => 'school_students',
    'Pharmacy'=> 'pharmacy_students'
];

$photoDirs = [
    'Company'  => "../uploads/photos/",
    'School'   => "../uploads/school_photos/",
    'Pharmacy' => "../uploads/pharmacy_photos/"
];

$signDirs = [
    'Company'  => "../uploads/signatures/",
    'School'   => "", // no signatures for school
    'Pharmacy' => ""  // no signatures for pharmacy
];

$table = $tables[$user_type] ?? die('Invalid user type');
$photoDir = $photoDirs[$user_type];
$signDir  = $signDirs[$user_type];
$hasSignature = ($user_type === 'Company');

$conn->begin_transaction();

try {

    // =======================
    // FETCH FILES
    // =======================
    $stmtFiles = $conn->prepare("SELECT photo" . ($hasSignature ? ", signature" : "") . " FROM $table WHERE user_id = ?");
    $stmtFiles->bind_param("i", $user_id);
    $stmtFiles->execute();
    $result = $stmtFiles->get_result();

    while ($row = $result->fetch_assoc()) {

        // Delete photo
        if (!empty($row['photo']) && $photoDir) {
            $photoPath = $photoDir . basename($row['photo']);
            if (file_exists($photoPath)) unlink($photoPath);
        }

        // Delete signature if exists
        if ($hasSignature && !empty($row['signature']) && $signDir) {
            $signPath = $signDir . basename($row['signature']);
            if (file_exists($signPath)) unlink($signPath);
        }
    }

    // =======================
    // DELETE DB RECORDS
    // =======================
    $delStmt = $conn->prepare("DELETE FROM $table WHERE user_id = ?");
    $delStmt->bind_param("i", $user_id);
    $delStmt->execute();

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    die("Deletion failed: " . $e->getMessage());
}

// Redirect back to user-details page with success
header("Location: user-details?id=$user_id&deleted=1");
exit;
