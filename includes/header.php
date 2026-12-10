<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Hotel Feedback System';

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet" href="/hotel-feedback-system/css/manager.css">
    <link rel="stylesheet" href="/hotel-feedback-system/css/guest.css">
    <link rel="stylesheet" href="/hotel-feedback-system/css/style.css">
    <link rel="stylesheet" href="/hotel-feedback-system/css/homepage.css">
    <link rel="stylesheet" href="/hotel-feedback-system/css/hotel-details.css">
    <link rel="stylesheet" href="/hotel-feedback-system/css/about.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

<header class="navbar">

    <h2>Hotel Feedback System</h2>

    <nav>

        <a href="/hotel-feedback-system/index.php">
            <i class="fa-solid fa-house"></i> Home
        </a>

        <a href="/hotel-feedback-system/about.php">
            <i class="fa-solid fa-circle-info"></i> About
        </a>

        <?php if ($isLoggedIn): ?>

            <?php if ($userRole === 'manager'): ?>

                <a href="/hotel-feedback-system/manager/dashboard.php">
                    <i class="fa-solid fa-gauge"></i> Dashboard
                </a>

            <?php endif; ?>

            <?php if ($userRole === 'admin'): ?>

                <a href="/hotel-feedback-system/admin/dashboard.php">
                    <i class="fa-solid fa-gauge"></i> Dashboard
                </a>

            <?php endif; ?>

            <form
                action="/hotel-feedback-system/authentication/logout.php"
                method="POST"
                style="display: inline;"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                >

                <button type="submit" class="nav-logout">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>

            </form>

        <?php else: ?>

            <a href="/hotel-feedback-system/authentication/login.php">
                <i class="fa-solid fa-user-lock"></i> Staff Login
            </a>

        <?php endif; ?>

    </nav>

</header>
