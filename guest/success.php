<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Feedback Submitted';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="feedback-success-page">

    <div class="feedback-success-box">

        <div class="success-icon">✓</div>

        <h1>Thank You!</h1>

        <p>
            Your feedback has been submitted successfully.
            We appreciate you taking the time to share your experience.
        </p>

        <p style="margin: 20px 0;">
            Would you like to manage your submitted reviews?
        </p>

        <a href="manage-reviews.php"
           class="success-home-btn"
           style="margin-bottom: 15px; display: inline-block;">
            Manage My Reviews
        </a>

        <p class="redirect-message">
            You will be redirected to the homepage in
            <strong><span id="countdown">5</span> seconds.</strong>
        </p>

        <a href="/hotel-feedback-system/index.php"
           class="success-home-btn">
            Return to Homepage
        </a>

    </div>

</main>

<script>
    let seconds = 5;

    const countdown = document.getElementById('countdown');

    const redirectTimer = setInterval(function () {
        seconds--;
        countdown.textContent = seconds;

        if (seconds <= 0) {
            clearInterval(redirectTimer);
            window.location.href = '/hotel-feedback-system/index.php';
        }
    }, 1000);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
