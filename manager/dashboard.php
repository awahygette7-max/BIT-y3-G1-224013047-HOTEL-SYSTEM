<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('manager');

$pageTitle = 'Manager Dashboard';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="manager-page">

    <!-- Welcome Section -->
    <section class="manager-welcome">

        <div>
            <h1>
                Welcome back,
                <?= htmlspecialchars($_SESSION['username'] ?? 'Manager', ENT_QUOTES, 'UTF-8') ?>!
            </h1>

            <p>
                You are logged in to the Hotel Feedback System as a Manager.
            </p>
        </div>

        <div class="manager-role">
            Hotel Manager
        </div>

    </section>


    <!-- Management Overview -->
    <section class="manager-section">

        <h2>Management Overview</h2>

        <p class="manager-section-description">
            Manage hotels, guest feedback, guest information, and responses.
        </p>

        <div class="manager-grid">

            <!-- Feedback Management -->
            <article class="manager-card">

                <div class="manager-card-icon feedback-icon">
                    <i class="fa-solid fa-comments"></i>
                </div>

                <h3>Feedback Management</h3>

                <p>
                    Review guest ratings, read comments, and understand
                    guest experiences at the hotel.
                </p>

                <a href="feedback.php" class="manager-card-link">
                    View Feedback
                </a>

            </article>


            <!-- Guest Information -->
            <article class="manager-card">

                <div class="manager-card-icon guest-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

                <h3>Guest Information</h3>

                <p>
                    View guest details and find information about
                    guests who have submitted feedback.
                </p>

                <a href="guests.php" class="manager-card-link">
                    View Guests
                </a>

            </article>


            <!-- Guest Responses -->
            <article class="manager-card">

                <div class="manager-card-icon response-icon">
                    <i class="fa-solid fa-reply"></i>
                </div>

                <h3>Guest Responses</h3>

                <p>
                    Respond to guest feedback, address concerns,
                    and improve the guest experience.
                </p>

                <a href="feedback.php" class="manager-card-link">
                    Manage Responses
                </a>

            </article>


            <!-- Add New Hotel -->
            <article class="manager-card">

                <div class="manager-card-icon hotel-icon">
                    <i class="fa-solid fa-hotel"></i>
                </div>

                <h3>Add New Hotel</h3>

                <p>
                    Add new hotels to the system by entering their
                    names, locations, and pictures.
                </p>

                <a href="add-hotel.php" class="manager-card-link">
                    Add Hotel
                </a>

            </article> 
                       
<!-- Manage Hotels -->
<article class="manager-card">

    <div class="manager-card-icon hotel-icon">
        <i class="fa-solid fa-hotel"></i>
    </div>

    <h3>Manage Hotels</h3>

    <p>
        View all registered hotels, update hotel information,
        change pictures, or delete hotels and their related feedback.
    </p>

    <a href="hotels.php" class="manager-card-link">
        View Hotels
    </a>

</article>

        </div>

    </section>


    <!-- Logout Section -->
    <section class="manager-logout-section">

        <form
            action="/hotel-feedback-system/authentication/logout.php"
            method="POST"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit" class="manager-logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                Logout
            </button>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
