<?php
declare(strict_types=1);

$pageTitle = 'About Us';

require_once __DIR__ . '/includes/header.php';
?>

<main class="about-page">

    <!-- ABOUT HERO -->
    <section class="about-hero">
        <div class="about-hero-content">
            <h1>About Our Hotel Feedback System</h1>
            <p>
                Making every hotel stay better through guest
                feedback and continuous improvement.
            </p>
        </div>
    </section>

    <!-- INTRODUCTION -->
    <section class="about-section">
        <div class="about-container">
            <h2>Who We Are</h2>

            <p>
                The Online Hotel Feedback System is a platform
                designed to help guests share their experiences
                about hotels and help hotel management understand
                their customers' needs.
            </p>

            <p>
                Guests can rate hotels, leave comments about
                their stays and share their suggestions.
                Hotel managers can view guest feedback and
                respond to their comments.
            </p>
        </div>
    </section>

    <!-- MISSION AND VISION -->
    <section class="about-cards">
        <div class="about-card">
            <h2>Our Mission</h2>
            <p>
                To provide a simple and convenient way for
                guests to express their opinions and help
                hotels improve their services.
            </p>
        </div>

        <div class="about-card">
            <h2>Our Vision</h2>
            <p>
                To encourage better hotel services through
                communication, customer satisfaction and
                continuous improvement.
            </p>
        </div>
    </section>

    <!-- HOW IT WORKS -->
    <section class="about-section how-it-works">
        <div class="about-container">
            <h2>How Our System Works</h2>

            <div class="about-steps">

                <div class="about-step">
                    <span>01</span>
                    <h3>Explore Hotels</h3>
                    <p>
                        Guests browse available hotels and
                        view their information.
                    </p>
                </div>

                <div class="about-step">
                    <span>02</span>
                    <h3>Share Feedback</h3>
                    <p>
                        Guests submit ratings and comments
                        about their hotel experiences.
                    </p>
                </div>

                <div class="about-step">
                    <span>03</span>
                    <h3>Manager Responds</h3>
                    <p>
                        Hotel managers view feedback and
                        provide responses to guests.
                    </p>
                </div>

                <div class="about-step">
                    <span>04</span>
                    <h3>Improve Services</h3>
                    <p>
                        Hotels use guest opinions to identify
                        areas that need improvement.
                    </p>
                </div>

            </div>
        </div>
    </section>

    <!-- OUR PURPOSE -->
    <section class="about-purpose">
        <h2>Your Feedback Matters</h2>
        <p>
            Every review helps hotels understand their guests
            better. Together, we can encourage better services
            and more satisfying hotel experiences.
        </p>

        <a href="index.php" class="about-button">
            Explore Hotels
        </a>
    </section>

</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
