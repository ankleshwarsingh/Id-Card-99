<?php require_once 'session-check.php'; ?>
<nav class="navbar navbar-expand-lg navbar-dark py-4" style="background-color: #0B2B5B; border-bottom: 1.5px solid #ffffff;">
    <div class="container">
        <!-- Logo on the Left -->
        <a class="navbar-brand text-light fw-bold" href="https://www.idcard99.com/" style="padding: 0;">
            <img src="https://idcard99.com/assets/logo/logo-t.png" alt="ID Card 99 Logo" height="60" style="max-height: 60px;">
        </a>

        <!-- Toggle button for mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu Items -->
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <li class="nav-item mx-3">
                    <a class="nav-link text-white" href="user-dashboard"><span
                            class="text-white"><?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></span>'s
                        Dashboard</a>
                </li>

            </ul>
            <a href="../user-logout.php" class="btn btn-sm btn-light">Logout</a>
        </div>
    </div>
</nav>