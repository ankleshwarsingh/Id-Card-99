<?php
include '../includes/auth.php';
requireAdmin();

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || $_GET['id'] <= 0) {
    die("Invalid User ID");
}
$user_id = (int) $_GET['id'];

require_once '../db-conn.php';

/* =========================
   FETCH USER INFO
========================= */
$userStmt = $conn->prepare("
    SELECT name, email, mobile, status, expiry_date, user_type
    FROM users
    WHERE id = ?
");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();

if ($userResult->num_rows === 0) {
    die("User not found");
}

$user = $userResult->fetch_assoc();
$user_type = $user['user_type'];

/* ========================= TABLE MAPPING ========================= */
$tables = [
    'Company' => 'employee_records',
    'School' => 'school_students',
    'Pharmacy' => 'pharmacy_students'
];

$table = $tables[$user_type] ?? die('Invalid user type');

/* =========================
   PAGINATION SETUP
========================= */
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$countStmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM $table
    WHERE user_id = ?
");

$countStmt->bind_param("i", $user_id);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();

$totalRecords = $countResult['total'];
$totalPages = ceil($totalRecords / $limit);

/* =========================
   FETCH EMPLOYEE RECORDS
========================= */
$recStmt = $conn->prepare("
    SELECT *
    FROM $table
    WHERE user_id = ?
    ORDER BY id ASC
    LIMIT ? OFFSET ?
");

$recStmt->bind_param("iii", $user_id, $limit, $offset);

$recStmt->execute();
$records = $recStmt->get_result();


/* =========================
   COLUMN CONFIG PER USER TYPE
========================= */
$columnConfig = [

    'School' => [
        'student_name' => 'Student Name',
        'father_name' => 'Father Name',
        'mother_name' => 'Mother Name',
        'surname' => 'Surname',
        'father_mobile' => 'Father Mobile',
        'mother_mobile' => 'Mother Mobile',
        'address' => 'Address',
        'standard' => 'Standard',
        'class_section' => 'Section',
        'gr_no' => 'GR No',
        'roll_no' => 'Roll No',
        'id_no' => 'ID No',
        'bus_no' => 'Bus No',
        'birth_date' => 'DOB',
        'blood_group' => 'Blood Group',
        'gender' => 'Gender',
        'photo' => 'Photo'
    ],

    'Pharmacy' => [
        'course_type' => 'Course',
        'enrollment_no' => 'Enrollment No',
        'name' => 'Name',
        'address' => 'Address',
        'student_mobile' => 'Mobile',
        'parents_mobile' => 'Parents Mobile',
        'birth_date' => 'DOB',
        'blood_group' => 'Blood Group',
        'gender' => 'Gender',
        'duration' => 'Duration',
        'photo' => 'Photo'
    ],

    'Company' => [
        'name' => 'Name',
        'designation' => 'Designation',
        'dob' => 'DOB',
        'mobile' => 'Mobile',
        'blood_group' => 'Blood Group',
        'aadhar' => 'Aadhar',
        'pan' => 'Pan',
        'emergency_mobile' => 'Emergency Mob. No.',
        'joining_date' => 'Joining Date',
        'resi_address' => 'Resi. Address',
        'permanent_address' => 'Permanent Address',
        'photo' => 'Photo',
        'signature' => 'Signature'
    ]
];

$columns = $columnConfig[$user_type];


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Details - ID Card 99</title>
    <!-- Favicon -->
    <link rel="shortcut icon" href="../../assets/logo/99.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <?php include 'admin-header.php' ?>

    <main class="flex-fill">
        <div class="container mt-4">

            <!-- User Info -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">User Information</h5>
                    <div class="row">
                        <div class="col-md-6"><b>Name:</b> <?= htmlspecialchars($user['name']) ?></div>
                        <div class="col-md-6"><b>Email:</b> <?= htmlspecialchars($user['email']) ?></div>
                        <div class="col-md-6"><b>Mobile:</b> <?= htmlspecialchars($user['mobile']) ?></div>
                        <div class="col-md-6"><b>Status:</b> <?= htmlspecialchars($user['status']) ?></div>

                        <div class="col-md-6">
                            <b>Valid Till:</b>
                            <?= $user['expiry_date']
                                ? date('d-m-Y', strtotime($user['expiry_date'])) : '-' ?>

                        </div>


                    </div>

                </div>

            </div>

            <!-- Data Filled by User -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <div
                        class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">

                        <h5 class="fw-bold mb-0 text-center text-md-start">
                            Data from <?= htmlspecialchars($user['name']) ?>
                            <span class="badge bg-dark ms-2">
                                Total Entries: <?= $totalRecords ?>
                            </span>
                        </h5>


                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <a href="download-user-files?user_id=<?= $user_id ?>"
                                class="btn btn-primary btn-sm w-100 w-sm-auto">
                                Download Photos & Signatures
                            </a>

                            <a href="export-excel?user_id=<?= $user_id ?>"
                                class="btn btn-success btn-sm w-100 w-sm-auto">
                                Download Excel
                            </a>
                        </div>

                    </div>

                    <div class="table-responsive">
                        <div class="mb-2 text-muted small">
                            Showing <?= $offset + 1 ?>
                            to <?= min($offset + $limit, $totalRecords) ?>
                            of <?= $totalRecords ?> entries
                        </div>

                        <table class="table table-bordered table-striped table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Sr. No.</th>
                                    <?php foreach ($columns as $label): ?>
                                        <th><?= $label ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>


                            <tbody>
                                <?php $i = $offset + 1; ?>
                                <?php while ($row = $records->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>

                                        <?php foreach ($columns as $field => $label): ?>
                                            <td>
                                                <?php
                                                $value = $row[$field] ?? '';

                                                if (in_array($field, ['photo', 'signature'])) {
                                                    echo '<img src="../uploads/' . htmlspecialchars($value) . '" width="60">';
                                                } elseif (strpos($field, 'date') !== false || $field === 'dob' || $field === 'birth_date') {
                                                    echo $value ? date('d-m-Y', strtotime($value)) : '-';
                                                } else {
                                                    echo htmlspecialchars($value);
                                                }
                                                ?>
                                            </td>
                                        <?php endforeach; ?>

                                    </tr>
                                <?php endwhile; ?>
                            </tbody>

                        </table>
                        <?php if ($totalPages > 1): ?>
                            <nav class="mt-3">
                                <ul class="pagination pagination-sm justify-content-center">

                                    <!-- Previous -->
                                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?id=<?= $user_id ?>&page=<?= $page - 1 ?>">Previous</a>
                                    </li>

                                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                        <li class="page-item <?= ($p == $page) ? 'active' : '' ?>">
                                            <a class="page-link" href="?id=<?= $user_id ?>&page=<?= $p ?>">
                                                <?= $p ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <!-- Next -->
                                    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?id=<?= $user_id ?>&page=<?= $page + 1 ?>">Next</a>
                                    </li>

                                </ul>
                            </nav>
                        <?php endif; ?>


                        <!-- Delete All Records Start -->
                        <button class="btn btn-danger mb-3" data-bs-toggle="modal" data-bs-target="#deleteModal">
                            Delete All Records
                        </button>
                        <!-- Delete Confirmation Modal -->
                        <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel"
                            aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        Are you sure you want to <b>delete all employee records</b> for
                                        <?= htmlspecialchars($user['name']) ?>?
                                        <p class="text-danger mt-2">This action cannot be undone!</p>
                                    </div>
                                    <div class="modal-footer justify-content-center">
                                        <button type="button" class="btn btn-secondary"
                                            data-bs-dismiss="modal">Cancel</button>
                                        <a href="delete-user-records?user_id=<?= $user_id ?>"
                                            class="btn btn-danger">Yes, Delete</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if (isset($_GET['deleted'])) { ?>
                            <!-- Modal -->
                            <div class="modal fade show" id="deletedModal" tabindex="-1" style="display:block;">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title">Deleted</h5>
                                        </div>
                                        <div class="modal-body text-center">
                                            <p>Employee record deleted successfully.<br>The form can be refilled now.</p>
                                        </div>
                                        <div class="modal-footer justify-content-center">
                                            <button class="btn btn-success" onclick="closeDeletedModal()">OK</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Backdrop -->
                            <div class="modal-backdrop fade show"></div>

                            <script>
                                function closeDeletedModal() {
                                    // Hide modal and backdrop
                                    document.getElementById('deletedModal').style.display = 'none';
                                    document.querySelector('.modal-backdrop').remove();

                                    // Remove ?deleted=1 from URL without reloading
                                    const url = new URL(window.location);
                                    url.searchParams.delete('deleted');
                                    window.history.replaceState({}, document.title, url);
                                }
                            </script>
                        <?php } ?>
                        <!-- Delete All Records Ends -->
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>