<?php
define('ADMIN_PANEL', true);
include '../includes/auth.php';
requireAdmin();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - ID CARD 99</title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="../../assets/logo/99.ico" type="image/x-icon">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    
    <?php include 'admin-header.php';?>
    <main class="flex-fill">
        <?php include 'users-list.php';
    // include '../components/footer.php';
    ?>
    </main>
<?php include '../includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>