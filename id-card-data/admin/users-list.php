<?php
if (!defined('ADMIN_PANEL')) {
    header("HTTP/1.1 403 Forbidden");
    exit("Access denied");
}

require_once '../db-conn.php';

$stmt = $conn->prepare("
    SELECT id, name, username, mobile 
    FROM users
    ORDER BY id DESC
");
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">

    <h4 class="mb-3 fw-bold">All Users</h4>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Sr. No.</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Mobile No.</th>
                        <th>View</th>
                    </tr>
                </thead>
                    <tbody>
                    <?php
                    $i = 1;
                    if ($result->num_rows === 0) { ?>
                        <tr>
                            <td colspan="5" class="text-center text-danger">
                                No users found
                            </td>
                        </tr>
                    <?php } else {
                        while ($user = $result->fetch_assoc()) { ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['mobile']) ?></td>
                                <td>
                                    <a href="user-details?id=<?= $user['id'] ?>" class="btn btn-sm btn-primary">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        <?php }
                    } ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>
</div>