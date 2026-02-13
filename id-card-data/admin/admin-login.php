<?php
session_start();
include '../db-conn.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $conn->prepare("SELECT * FROM admins WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $_POST['email']);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $admin = $res->fetch_assoc();

        if (password_verify($_POST['password'], $admin['password'])) {

            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_email'] = $admin['email'];

            header("Location: admin-dashboard");
            exit;
        }
    }

    $error = "Invalid email or password";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login - ID Card 99</title>
     <!-- SEO -->
    <meta name="description" content="Login securely to your Admin account at ID Card 99. Manage users, employee data, and ID card requests with your provided credentials.">
    <meta name="robots" content="noindex, nofollow">

    <!-- Open Graph / Social Sharing -->
    <meta property="og:title" content="Admin Login - ID Card 99">
    <meta property="og:description" content="Access your Admin account at ID Card 99 to manage users, employee submissions, and ID card processing securely.">
    <meta property="og:image" content="https://idcard99.com/assets/logo/logo-t.png">
    <meta property="og:url" content="https://idcard99.com/id-card-data/public/admin-login">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Favicon -->
    <link rel="shortcut icon" href="../../assets/logo/99.ico" type="image/x-icon">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="robots" content="noindex, nofollow">

</head>

<body class="bg-light">

<div class="container">
    <div class="row justify-content-center align-items-center" style="min-height:100vh;">
        <div class="col-md-4">

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h4 class="text-center mb-4 fw-bold">Admin Login</h4>

                    <?php if (!empty($error)) { ?>
                        <div class="alert alert-danger text-center">
                            <?= $error ?>
                        </div>
                    <?php } ?>

                    <form method="POST">
                        <div class="mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Email" required>
                        </div>

                        <div class="mb-3">
                            <input type="password" name="password" class="form-control" placeholder="Password" required>
                        </div>

                        <button type="submit" class="btn w-100 text-white" style="background-color:#ea5c1f;">
                            Login
                        </button>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
