<?php
include '../includes/auth.php';
requireAdmin();

require_once '../db-conn.php';

// Fetch users
$stmt = $conn->prepare("
    SELECT id, username, email, status, expiry_date
    FROM users
    ORDER BY id DESC
");
$stmt->execute();
$users = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Users - Digrow World</title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="../../assets/logo/99.ico" type="image/x-icon">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icon Link -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

</head>

<body class="bg-light d-flex flex-column min-vh-100">


    <?php include 'admin-header.php'; ?>
<main class="flex-fill">
    <div class="container-fluid">
        <div class="row justify-content-center">


            <!-- Main Content -->
            <div class="col-md-10 p-4">

                <h3 class="fw-bold mb-4">Manage Users</h3>

                <div class="card shadow-sm border-0">
                    <div class="card-body">

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-center">
                                        <th>#</th>
                                        <th>User Name</th>
                                        <th>Email</th>
                                        <th>Valid Till</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>

                                    <?php
                                    $i = 1;
                                    while ($user = $users->fetch_assoc()) {
                                        ?>

                                        <tr class="text-center">
                                            <td><?= $i++ ?></td>
                                            <td><?= $user['username'] ?></td>
                                            <td><?= $user['email'] ?></td>
                                            <td>
                                                <?php
                                                if ($user['expiry_date']) {
                                                    $expired = strtotime($user['expiry_date']) < strtotime(date('Y-m-d'));
                                                    echo $expired
                                                        ? '<span class="text-danger fw-bold">' . date('d/m/Y', strtotime($user['expiry_date'])) . '</span>'
                                                        : date('d/m/Y', strtotime($user['expiry_date']));
                                                } else {
                                                    echo 'Unlimited';
                                                }
                                                ?>
                                            </td>

                                            <td>
                                                <?php if ($user['status'] === "Enable") { ?>
                                                    <span class="badge bg-success">Enabled</span>
                                                <?php } else { ?>
                                                    <span class="badge bg-danger">Disabled</span>
                                                <?php } ?>
                                            </td>

                                            <td>
                                                <div class="d-flex flex-column flex-md-row gap-2">
                                            
                                                    <button
                                                        class="btn btn-sm btn-info w-100 w-md-auto"
                                                        onclick="openValidityModal(<?= $user['id'] ?>, '<?= $user['expiry_date'] ?>')">
                                                        Update Validity
                                                    </button>
                                            
                                                    <?php if ($user['status'] === "Enable") { ?>
                                                        <a href="toggle-user?id=<?= $user['id'] ?>&status=Disable"
                                                           class="btn btn-sm btn-danger w-100 w-md-auto"
                                                           onclick="return confirm('Disable this user?')">
                                                            Disable
                                                        </a>
                                                    <?php } else { ?>
                                                        <a href="toggle-user?id=<?= $user['id'] ?>&status=Enable"
                                                           class="btn btn-sm btn-success w-100 w-md-auto"
                                                           onclick="return confirm('Enable this user?')">
                                                           Enable
                                                        </a>
                                                    <?php } ?>
                                            
                                                </div>
                                            </td>


                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
    <!-- Update Validity Modal -->
<div class="modal fade" id="validityModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="update-validity" class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Update User Validity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="user_id" id="validityUserId">

                <label class="fw-bold">Valid Till Date</label>
                <input type="date"
                       name="expiry_date"
                       id="validityDate"
                       class="form-control"
                       required>

                <small class="text-muted">
                    Leave blank to make user Unlimited
                </small>
            </div>

            <div class="modal-footer">
                <button class="btn btn-success">Save</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Cancel
                </button>
            </div>

        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>

<script>
function openValidityModal(userId, expiryDate) {
    document.getElementById('validityUserId').value = userId;
    document.getElementById('validityDate').value = expiryDate || '';

    const modal = new bootstrap.Modal(
        document.getElementById('validityModal')
    );
    modal.show();
}
</script>


    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>