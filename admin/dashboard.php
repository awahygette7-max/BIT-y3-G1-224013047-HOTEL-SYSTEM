<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pageTitle = 'Admin Dashboard';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="dashboard-container">

    <h1>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>

    <p>You are logged in as the System Administrator.</p>

    <section class="dashboard-cards">

        <div class="dashboard-card">
            <h3>Hotel Management</h3>
            <p>Manage hotel information and details.</p>
            <a href="#">Manage Hotel</a>
        </div>

        <div class="dashboard-card">
            <h3>Feedback Management</h3>
            <p>View and manage all guest feedback.</p>
            <a href="#">View Feedback</a>
        </div>

        <div class="dashboard-card">
            <h3>Guest Management</h3>
            <p>View registered guest information.</p>
            <a href="#">View Guests</a>
        </div>

        <div class="dashboard-card">
            <h3>Manager Accounts</h3>
            <p>View and manage manager accounts.</p>
            <a href="#">Manage Managers</a>
        </div>

    </section>

    <form action="/hotel-feedback-system/authentication/logout.php" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars(csrfToken()) ?>">
        <button type="submit" class="logout-button">Logout</button>
    </form>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
