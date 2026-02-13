<?php
session_start();
require_once '../db-conn.php';
require_once '../includes/auth.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/* ==========================
   AUTH CHECK
========================== */
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}

/* ==========================
   USER ID CONTROL
========================== */
if (isset($_SESSION['admin_id'])) {
    if (!isset($_GET['user_id'])) die("User ID missing");
    $user_id = (int)$_GET['user_id'];
} else {
    $user_id = (int)$_SESSION['user_id'];
}

if (!$user_id) die("Invalid user");

/* ==========================
   GET USER TYPE
========================== */
$stmtUser = $conn->prepare("SELECT user_type FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$user_type = $stmtUser->get_result()->fetch_assoc()['user_type'] ?? '';

/* ==========================
   TABLE MAPPING
========================== */
$tables = [
    'Company'  => 'employee_records',
    'School'   => 'school_students',
    'Pharmacy' => 'pharmacy_students'
];

$table = $tables[$user_type] ?? die('Invalid user type');

/* ==========================
   NAME COLUMN MAPPING
========================== */
$nameCols = [
    'Company'  => 'name',
    'School'   => 'student_name',
    'Pharmacy' => 'student_name'
];

$nameCol = $nameCols[$user_type];

/* ==========================
   CHECK SIGNATURE SUPPORT
========================== */
$hasSignature = ($user_type === 'Company');

$cols = $hasSignature
    ? "$nameCol AS person_name, photo, signature"
    : "$nameCol AS person_name, photo";

/* ==========================
   FETCH RECORDS
========================== */
$stmt = $conn->prepare("SELECT $cols FROM $table WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("No files found");
}

/* ==========================
   ZIP CREATION
========================== */
$baseUploadPath = realpath(__DIR__ . '/../uploads');
$zipFile = sys_get_temp_dir() . "/user_files_{$user_id}.zip";

$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Cannot create ZIP file");
}

$sr = 1;
$added = false;

while ($row = $result->fetch_assoc()) {

    $safeName = strtolower(preg_replace('/[^a-z0-9]/i', '_', $row['person_name']));
    $prefix = str_pad($sr, 2, '0', STR_PAD_LEFT);

    /* ===== PHOTO ===== */
    if (!empty($row['photo'])) {
        $photoPath = realpath($baseUploadPath . '/' . $row['photo']);

        if ($photoPath && file_exists($photoPath)) {
            $ext = pathinfo($photoPath, PATHINFO_EXTENSION);
            $zip->addFile($photoPath, "Photos/{$prefix}_{$safeName}_photo.{$ext}");
            $added = true;
        }
    }

    /* ===== SIGNATURE (Company only) ===== */
    if ($hasSignature && !empty($row['signature'])) {
        $signPath = realpath($baseUploadPath . '/' . $row['signature']);

        if ($signPath && file_exists($signPath)) {
            $ext = pathinfo($signPath, PATHINFO_EXTENSION);
            $zip->addFile($signPath, "Signatures/{$prefix}_{$safeName}_signature.{$ext}");
            $added = true;
        }
    }

    $sr++;
}

$zip->close();

if (!$added) {
    unlink($zipFile);
    die("No valid images found.");
}

/* ==========================
   DOWNLOAD ZIP
========================== */
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="user_'.$user_id.'_files.zip"');
header('Content-Length: ' . filesize($zipFile));

readfile($zipFile);
unlink($zipFile);
exit;
