<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/queries.php';

$pdo = db();

$hotels = getAllHotels($pdo);

$pageTitle = 'Discover Hotels - Hotel Feedback System';

require_once __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION -->
<section class="hero">

    <div class="hero-content">

        <h1>Discover Your Perfect Stay</h1>

        <p>
            Explore hotels, discover beautiful places and read
            guest experiences before choosing where to stay.
        </p>

        <a href="#available-hotels" class="hero-btn">
            Explore Hotels
        </a>

    </div>

</section>


<!-- AVAILABLE HOTELS -->
<main class="container hotels-section" id="available-hotels">

    <div class="section-heading">

        <h2>Explore Our Hotels</h2>

        <p>
            Find a hotel, discover more about it and share your experience.
        </p>

    </div>


    <div class="hotel-list">

        <?php if (!empty($hotels)): ?>

            <?php foreach ($hotels as $hotel): ?>

                <article class="hotel-card">

                    <!-- HOTEL IMAGE -->
                    <div class="hotel-image-container">

                        <img
                            src="images/hotels/hotel-<?= (int) $hotel['hotel_id'] ?>.jpg"
                            alt="<?= htmlspecialchars($hotel['name']) ?>"
                            class="hotel-image"
                            onerror="this.onerror=null; this.src='images/hotels/default-hotel.jpg';"
                        >

                    </div>


                    <!-- HOTEL INFORMATION -->
                    <div class="hotel-card-content">

                        <h3>
                            <?= htmlspecialchars($hotel['name']) ?>
                        </h3>

                        <p class="hotel-location">

                            <i class="fa-solid fa-location-dot"></i>

                            <?= htmlspecialchars($hotel['location']) ?>

                        </p>


                        <div class="hotel-rating">

                            <i class="fa-solid fa-star"></i>

                            <strong>
                                <?= htmlspecialchars((string) $hotel['rating']) ?>/5
                            </strong>

                            <span>Hotel Rating</span>

                        </div>


                        <!-- VIEW HOTEL BUTTON -->
                        <a
                            href="hotel-details.php?hotel_id=<?= (int) $hotel['hotel_id'] ?>"
                            class="hotel-view-btn"
                        >

                            View Hotel

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="no-hotels">

                <i class="fa-solid fa-hotel"></i>

                <h3>No Hotels Available</h3>

                <p>
                    There are currently no hotels available.
                    Please check again later.
                </p>

            </div>

        <?php endif; ?>

    </div>


    <!-- GUEST EXPERIENCE SECTION -->
    <section class="homepage-guest-actions">

        <div class="section-heading">

            <h2>Share Your Experience</h2>

            <p>
                Have you stayed at one of our hotels?
                Share your experience and help other guests make better choices.
            </p>

            <a href="guest/feedback.php" class="hero-btn">
                Give Feedback
            </a>

        </div>


        <div class="section-heading">

            <h2>Manage My Reviews</h2>

            <p>
                Already submitted feedback?
                View, update or delete your reviews using your email address and phone number.
            </p>

            <a href="guest/manage-reviews.php" class="hero-btn">
                Manage My Reviews
            </a>

        </div>

    </section>

</main>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
