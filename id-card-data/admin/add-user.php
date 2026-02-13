<?php
include '../includes/auth.php';
requireAdmin(); // Only admin can access

include '../db-conn.php';

$msg = '';

if (isset($_POST['add_user'])) {

    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $status = $_POST['status'];
    $expiry = $_POST['expiry_date'];
    $user_type = $_POST['user_type'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Check if email or username already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email=? OR username=?");
    $check->bind_param("ss", $email, $username);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $msg = "User with this email or username already exists!";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO users 
            (name, username, email, mobile, password, status, expiry_date, user_type) 
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param(
            "ssssssss",
            $name,
            $username,
            $email,
            $mobile,
            $password,
            $status,
            $expiry,
            $user_type
        );

        if ($stmt->execute()) {
            $msg = "User added successfully!";
        } else {
            $msg = "Something went wrong! Error: " . $stmt->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add User - ID Card 99</title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="https://idcard99.com/assets/logo/99.ico" type="image/x-icon">


    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="robots" content="index, follow">

</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <?php include 'admin-header.php'; ?>
    <main class="flex-fill">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10 p-4">

                    <h3 class="fw-bold mb-4">Add New User</h3>

                    <?php if (!empty($msg)) { ?>
                        <div class="alert alert-info"><?= htmlspecialchars($msg) ?></div>
                    <?php } ?>

                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <form method="POST">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">User's Id Type</label>
                                        <select name="user_type" id="userType" class="form-select" required>
                                            <option value="Company">Company (Employee ID)</option>
                                            <option value="Pharmacy">Pharmacy College</option>
                                            <option value="School">School</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                    <label class="form-label" id="nameLabel">Full Name</label>
                                        <input type="text" name="name" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">User's Name</label>
                                        <input type="text" name="username" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Mobile</label>
                                        <input type="text" name="mobile" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="Enable">Enable</option>
                                            <option value="Disable">Disable</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Access Valid Till</label>
                                        <input type="date" name="expiry_date" class="form-control" required>
                                    </div>

                                </div>

                                <div class="mt-4">
                                    <button type="submit" name="add_user" class="btn text-white px-4"
                                        style="background:#ea5c1f;">
                                        Add User
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </main>
    <?php include '../includes/footer.php'; ?>
    <script>
    const userType = document.getElementById('userType');
    const nameLabel = document.getElementById('nameLabel');

    function changeLabel() {
        const type = userType.value;

        if (type === 'School') {
            nameLabel.innerText = 'School Name';
        } 
        else if (type === 'Pharmacy') {
            nameLabel.innerText = 'College Name';
        } 
        else if (type === 'Company') {
            nameLabel.innerText = 'Company Name';
        }
        else {
            nameLabel.innerText = 'Full Name';
        }
    }

    // Run on change
    userType.addEventListener('change', changeLabel);

    // Run on page load (important when editing or refresh)
    changeLabel();
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>