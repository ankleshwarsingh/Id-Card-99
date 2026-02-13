<?php
require_once 'session-check.php';
require_once '../db-conn.php';
require_once '../includes/auth.php';
requireUser();

$user_type = $_SESSION['user_type'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: user-login");
    exit;
}

/* =========================
   PAGINATION SETUP
========================= */
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;


/* =========================
   DYNAMIC CONFIG BY USER TYPE
========================= */

switch ($user_type) {

    case 'Company':
        $table = 'employee_records';
        $formPage = 'employee-form';
        $title = 'Employee Submitted Data';
        $deleteMsg = 'Employee record deleted successfully.';
        break;

    case 'Pharmacy':
        $table = 'pharmacy_students';
        $formPage = 'pharmacy-form';
        $title = 'Pharmacy Student Data';
        $deleteMsg = 'Pharmacy student record deleted successfully.';
        break;

    case 'School':
        $table = 'school_students';
        $formPage = 'school-form';
        $title = 'School Student Data';
        $deleteMsg = 'School student record deleted successfully.';
        break;

    default:
        die('Invalid user type');
}

/* Total records count */
$countStmt = $conn->prepare("
    SELECT COUNT(*) as total
    FROM $table
    WHERE user_id = ?
");
$countStmt->bind_param("i", $user_id);
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);

/* Fetch employee data */
$stmt = $conn->prepare("
    SELECT * FROM $table 
    WHERE user_id = ?
    ORDER BY id ASC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("iii", $user_id, $limit, $offset);

$stmt->execute();
$data = $stmt->get_result();

/* Fetch or create form link */
$link = $conn->prepare("
    SELECT token FROM user_form_links 
    WHERE user_id = ? AND is_active = 1
    LIMIT 1
");
$link->bind_param("i", $user_id);
$link->execute();
$linkRes = $link->get_result();

if ($linkRes->num_rows === 0) {
    $token = bin2hex(random_bytes(16));
    $insert = $conn->prepare("
        INSERT INTO user_form_links (user_id, token, is_active)
        VALUES (?, ?, 1)
    ");
    $insert->bind_param("is", $user_id, $token);
    $insert->execute();
} else {
    $token = $linkRes->fetch_assoc()['token'];
}

$formLink = "http://localhost/live_id_card_99/id-card-data/public/$formPage?token=" . $token;


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Favicon -->
    <link rel="shortcut icon" href="../../assets/logo/99.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>

<body class="bg-light d-flex flex-column min-vh-100">
    <?php include 'user-header.php'; ?>

    <main class="flex-fill">
        <div class="container mt-4">

            <!-- Form Link -->
            <div class="card mb-3">
                <div class="card-body">
                    <h6>Employee Form Link (Share on WhatsApp)</h6>

                    <div class="input-group">
                        <input class="form-control" id="formLink" value="<?= htmlspecialchars($formLink) ?>" readonly>
                        <button class="btn btn-outline-secondary" id="copyBtn" onclick="copyLink()">
                            Copy Link
                        </button>
                        <a href="https://wa.me/?text=<?= urlencode('Please fill the form using this link for ID Card: ' . $formLink) ?>"
                            target="_blank" class="btn btn-success" title="Share on WhatsApp">
                            Share
                        </a>


                    </div>
                </div>
            </div>

            <script>
                function copyLink() {
                    const input = document.getElementById("formLink");
                    input.select();
                    input.setSelectionRange(0, 99999);
                    document.execCommand("copy");

                    const btn = document.getElementById("copyBtn");
                    const originalText = btn.innerHTML;

                    btn.innerHTML = "Copied";
                    btn.classList.remove("btn-outline-secondary");
                    btn.classList.add("btn-success");

                    setTimeout(() => {
                        btn.innerHTML = originalText;
                        btn.classList.remove("btn-success");
                        btn.classList.add("btn-outline-secondary");
                    }, 2000);
                }
            </script>



            <!-- Table -->
            <div class="card mb-4">
                <div class="card-body">

                    <div
                        class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">

                        <h5 class="mb-0 text-center text-md-start">
                            <?= $title ?>
                            <span class="badge bg-dark ms-2">
                                Total Entries: <?= $totalRecords ?>
                            </span>
                        </h5>


                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <a href="../admin/download-user-files.php?user_id=<?= $_SESSION['user_id'] ?>"
                                class="btn btn-primary btn-sm w-100 w-sm-auto">
                                Download Photos & Signatures
                            </a>

                            <a href="../admin/export-excel.php?user_id=<?= $_SESSION['user_id'] ?>"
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

                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr class="text-center">
                                    <th>Sr.</th>

                                    <?php if ($user_type == 'Company'): ?>
                                        <th>Name</th>
                                        <th>Designation</th>
                                        <th>DOB</th>
                                        <th>Mobile</th>
                                        <th>Blood</th>
                                        <th>Aadhar</th>
                                        <th>Pan</th>
                                        <th>Emergency</th>
                                        <th>Joining</th>
                                        <th>Resi. Address</th>
                                        <th>Permanent Address</th>
                                        <th>Photo</th>
                                        <th>Signature</th>

                                    <?php elseif ($user_type == 'Pharmacy'): ?>
                                        <th>Name</th>
                                        <th>Enrollment</th>
                                        <th>Course</th>
                                        <th>DOB</th>
                                        <th>Mobile</th>
                                        <th>Blood</th>
                                        <th>Photo</th>

                                    <?php elseif ($user_type == 'School'): ?>
                                        <th>Name</th>
                                        <th>Father</th>
                                        <th>Standard</th>
                                        <th>Class</th>
                                        <th>GR No</th>
                                        <th>DOB</th>
                                        <th>Photo</th>
                                    <?php endif; ?>

                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $i = $offset + 1;

                                while ($row = $data->fetch_assoc()) {
                                    echo "<tr class='text-center text-uppercase'>";
                                    echo "<td>" . $i++ . "</td>";

                                    if ($user_type == 'Company') {
                                        echo "<td>{$row['name']}</td>
                                    <td>{$row['designation']}</td>
                                    <td>{$row['dob']}</td>
                                    <td>{$row['mobile']}</td>
                                    <td>{$row['blood_group']}</td>
                                    <td>{$row['aadhar']}</td>
                                    <td>{$row['pan']}</td>
                                    <td>{$row['emergency_mobile']}</td>
                                    <td>{$row['joining_date']}</td>
                                    <td>{$row['resi_address']}</td>
                                    <td>{$row['permanent_address']}</td>
                                    <td><img src='../uploads/{$row['photo']}' width='40'></td>
                                    <td><img src='../uploads/{$row['signature']}' width='40'></td>";
                                    } elseif ($user_type == 'Pharmacy') {
                                        echo "<td>{$row['name']}</td>
                                    <td>{$row['enrollment_no']}</td>
                                    <td>{$row['course_type']}</td>
                                    <td>{$row['birth_date']}</td>
                                    <td>{$row['student_mobile']}</td>
                                    <td>{$row['blood_group']}</td>
                                    <td><img src='../uploads/{$row['photo']}' width='40'></td>";
                                    } elseif ($user_type == 'School') {
                                        echo "<td>{$row['student_name']}</td>
                                    <td>{$row['father_name']}</td>
                                    <td>{$row['standard']}</td>
                                    <td>{$row['class_section']}</td>
                                    <td>{$row['gr_no']}</td>
                                    <td>{$row['birth_date']}</td>
                                    <td><img src='../uploads/{$row['photo']}' width='40'></td>";
                                    }

                                    echo "<td>
                                    <a href='employee-delete?id={$row['id']}' 
                                    class='btn btn-sm btn-danger'
                                    onclick=\"return confirmDelete()\">
                                    Delete
                                    </a>
                                </td>";


                                    echo "</tr>";
                                }
                                ?>
                            </tbody>


                        </table>
                        <?php if ($totalPages > 1): ?>
                            <nav class="mt-3">
                                <ul class="pagination pagination-sm justify-content-center">

                                    <!-- Previous -->
                                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
                                    </li>

                                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                        <li class="page-item <?= ($p == $page) ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $p ?>">
                                                <?= $p ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <!-- Next -->
                                    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
                                    </li>

                                </ul>
                            </nav>
                        <?php endif; ?>

                    </div>

                </div>
            </div>
            <?php if (isset($_GET['deleted'])) { ?>
                <!-- Modal -->
                <div class="modal fade show" id="deletedModal" tabindex="-1" style="display:block;">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header bg-success text-white">
                                <h5 class="modal-title">Success</h5>
                                <button type="button" class="btn-close" onclick="closeDeletedModal()"></button>
                            </div>
                            <div class="modal-body text-center">
                            <h5><?= $deleteMsg ?></h5>
                                <p>The form can now be refilled.</p>
                            </div>
                            <div class="modal-footer justify-content-center">
                                <button type="button" class="btn btn-success" onclick="closeDeletedModal()">OK</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Backdrop -->
                <div class="modal-backdrop fade show"></div>

                <script>
                    function closeDeletedModal() {
                        // Hide modal
                        document.getElementById('deletedModal').style.display = 'none';
                        // Remove backdrop
                        const backdrop = document.querySelector('.modal-backdrop');
                        if (backdrop) backdrop.remove();
                        // Remove URL param so modal doesn’t show again on refresh
                        const url = new URL(window.location);
                        url.searchParams.delete('deleted');
                        window.history.replaceState({}, document.title, url);
                    }
                </script>
            <?php } ?>

            <script>
                function confirmDelete(message = "Are you sure you want to delete this record? This will allow the user to refill the form.") {
                    return confirm(message);
                }
            </script>

        </div>
    </main>
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>