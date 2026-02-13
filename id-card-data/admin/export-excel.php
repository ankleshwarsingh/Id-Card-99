<?php
session_start();
require_once '../db-conn.php';
require_once '../includes/auth.php';

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=user-data.xls");
header("Pragma: no-cache");
header("Expires: 0");

/* ======================
   AUTH CHECK
====================== */
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    die("Unauthorized Access");
}

/* ======================
   DETERMINE USER ID
====================== */
if (isset($_SESSION['admin_id'])) {
    if (!isset($_GET['user_id']))
        die("User ID missing");
    $user_id = (int) $_GET['user_id'];
} else {
    $user_id = (int) $_SESSION['user_id'];
}

/* ======================
   GET USER TYPE
====================== */
$stmtUser = $conn->prepare("SELECT user_type FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$userRes = $stmtUser->get_result();
if ($userRes->num_rows === 0)
    die("User not found");
$user_type = $userRes->fetch_assoc()['user_type'];

/* ======================
   TABLE & DIR MAPPING
====================== */
$tables = [
    'Company' => 'employee_records',
    'School' => 'school_students',
    'Pharmacy' => 'pharmacy_students'
];

$photoDirs = [
    'Company' => "../uploads/photos/",
    'School' => "../uploads/school_photos/",
    'Pharmacy' => "../uploads/pharmacy_photos/"
];

$signDirs = [
    'Company' => "../uploads/signatures/",
    'School' => "",
    'Pharmacy' => ""
];

$table = $tables[$user_type] ?? die('Invalid user type');
$photoDir = $photoDirs[$user_type];
$signDir = $signDirs[$user_type];
$hasSignature = ($user_type === 'Company');

/* ======================
   FETCH DATA
====================== */
$stmt = $conn->prepare("SELECT * FROM $table WHERE user_id = ? ORDER BY id ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

/* ======================
   EXCEL HEADERS
====================== */
if ($user_type === 'Company') {
    echo "Sr No\tName\tDesignation\tDOB\tMobile\tBlood Group\tAadhar\tPAN\tEmergency Mobile\tJoining Date\tResidential Address\tPermanent Address\tPhoto\tSignature\n";
} elseif ($user_type === 'Pharmacy') {
    echo "Sr No\tCourse\tEnrollment No\tName\tAddress\tMobile\tParents Mobile\tDOB\tBlood Group\tGender\tDuration\tPhoto\n";
} elseif ($user_type === 'School') {
    echo "Sr No\tStudent Name\tFather Name\tMother Name\tSurname\tFather Mobile\tMother Mobile\tAddress\tStandard\tSection\tGR No\tRoll No\tID No\tBus No\tDOB\tBlood Group\tGender\tPhoto\n";
}

/* ======================
   DATA ROWS
====================== */
$i = 1;
function toUpper($value)
{
    return mb_strtoupper($value, 'UTF-8');
}

while ($r = $res->fetch_assoc()) {
    // ==========================
// COMMON PHOTO NAME FOR ALL
// ==========================
$userName = strtolower(str_replace(' ', '_', $r['name'] ?? $r['student_name'] ?? 'user'));
$dobStr = $r['dob'] ?? $r['birth_date'] ?? '';
$dobFormatted = $dobStr ? date('d-m-Y', strtotime($dobStr)) : '';

$photoName = '';
$signatureName = '';

if (!empty($r['photo'])) {
    $photoName = $userName . '_photo_' . $dobFormatted . '.' . pathinfo($r['photo'], PATHINFO_EXTENSION);
}

if (!empty($r['signature'])) {
    $signatureName = $userName . '_signature_' . $dobFormatted . '.' . pathinfo($r['signature'], PATHINFO_EXTENSION);
}

    // ==========================
// Prepare name and DOB
// ==========================
    $userName = strtolower(str_replace(' ', '_', $r['name'] ?? $r['student_name'] ?? 'user'));
    $dobStr = $r['dob'] ?? $r['birth_date'] ?? '';
    $dobFormatted = $dobStr ? date('d-m-Y', strtotime($dobStr)) : '';


    if ($user_type === 'Company') {
        $dob = $r['dob'] ? '="' . date('d-m-Y', strtotime($r['dob'])) . '"' : '';
        $joining = $r['joining_date'] ? '="' . date('d-m-Y', strtotime($r['joining_date'])) . '"' : '';
        $mobile = '="' . $r['mobile'] . '"';
        $aadhar = '="' . $r['aadhar'] . '"';
        $emobile = '="' . $r['emergency_mobile'] . '"';
        // Prepare photo and signature names
        $photoName = $r['photo'] ? $userName . '_photo_' . $dobFormatted . '.' . pathinfo($r['photo'], PATHINFO_EXTENSION) : '';
        $signatureName = $r['signature'] ? $userName . '_signature_' . $dobFormatted . '.' . pathinfo($r['signature'], PATHINFO_EXTENSION) : '';

        echo $i++ . "\t" .
            toUpper($r['name']) . "\t" .
            toUpper($r['designation']) . "\t" .
            $dob . "\t" .
            $mobile . "\t" .
            $r['blood_group'] . "\t" .
            $aadhar . "\t" .
            toUpper($r['pan']) . "\t" .
            $emobile . "\t" .
            $joining . "\t" .
            toUpper(str_replace(["\n", "\r"], ' ', $r['resi_address'])) . "\t" .
            toUpper(str_replace(["\n", "\r"], ' ', $r['permanent_address'])) . "\t" .
            $photoName . "\n" .
            $signatureName . "\n"; 

    } elseif ($user_type === 'Pharmacy') {
        $dob = $r['birth_date'] ? '="' . date('d-m-Y', strtotime($r['birth_date'])) . '"' : '';
        $mobile = '="' . $r['student_mobile'] . '"';
        $pMobile = '="' . $r['parents_mobile'] . '"';

        echo $i++ . "\t" .
            $r['course_type'] . "\t" .
            $r['enrollment_no'] . "\t" .
            toUpper($r['name']) . "\t" .
            toUpper(str_replace(["\n", "\r"], ' ', $r['address'])) . "\t" .
            $mobile . "\t" .
            $pMobile . "\t" .
            $dob . "\t" .
            $r['blood_group'] . "\t" .
            $r['gender'] . "\t" .
            $r['duration'] . "\t" .
            $photoName . "\n";

    } elseif ($user_type === 'School') {
        $dob = $r['birth_date'] ? '="' . date('d-m-Y', strtotime($r['birth_date'])) . '"' : '';

        echo $i++ . "\t" .
            toUpper($r['student_name']) . "\t" .
            toUpper($r['father_name']) . "\t" .
            toUpper($r['mother_name']) . "\t" .
            toUpper($r['surname']) . "\t" .
            '="' . $r['father_mobile'] . '"' . "\t" .
            '="' . $r['mother_mobile'] . '"' . "\t" .
            toUpper(str_replace(["\n", "\r"], ' ', $r['address'])) . "\t" .
            $r['standard'] . "\t" .
            $r['class_section'] . "\t" .
            $r['gr_no'] . "\t" .
            $r['roll_no'] . "\t" .
            $r['id_no'] . "\t" .
            $r['bus_no'] . "\t" .
            $dob . "\t" .
            $r['blood_group'] . "\t" .
            $r['gender'] . "\t" .
            $photoName . "\n";
    }
}

exit;
