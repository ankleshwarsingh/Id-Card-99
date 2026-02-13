<?php
session_start();
require_once '../db-conn.php';

$error = '';
if (isset($_GET['timeout'])) { ?>
    <div class="alert alert-warning text-center">
        You have been logged out due to inactivity.
    </div>
<?php } 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("
        SELECT * FROM users 
        WHERE email = ?
        AND status = 'Enable'
        AND (expiry_date IS NULL OR expiry_date >= CURDATE())
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_type'] = $user['user_type'];

            header("Location: user-dashboard");
            exit;
        }
    }

    $error = "Invalid login or account expired";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Login - Id Card 99</title>
    <link rel="shortcut icon" href="https://idcard99.com/assets/logo/logo-t.png" type="image/x-icon">
    <!-- Meta Description -->
    <meta name="description" content="Login to your Id Card 99 account securely. Use your provided ID and password to access your dashboard and submit employee information.">
    
    <!-- Open Graph / Social Sharing -->
    <meta property="og:title" content="User Login - Id Card 99">
    <meta property="og:description" content="Access your Id Card 99 account using your login ID and password to submit employee details and manage your ID cards.">
    <meta property="og:image" content="https://idcard99.com/assets/logo/logo-t.png">
    <meta property="og:url" content="https://idcard99.com/id-card-data/user/user-login">
    <meta name="twitter:card" content="summary_large_image">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <meta name="robots" content="noindex, nofollow">

</head>

<body class="bg-light">

<div class="container">
    <div class="row justify-content-center align-items-center" style="min-height:100vh;">
        <div class="col-md-4">

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h4 class="text-center mb-4 fw-bold">User Login</h4>

                    <?php if (!empty($error)) { ?>
                        <div class="alert alert-danger text-center">
                            <?= htmlspecialchars($error) ?>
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
