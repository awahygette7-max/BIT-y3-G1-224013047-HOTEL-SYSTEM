<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/queries.php';

$pdo = db();

// Get hotel ID from URL
$hotelId = (int) ($_GET['hotel_id'] ?? 0);

// Get selected hotel
$hotel = $hotelId > 0
    ? getHotelById($pdo, $hotelId)
    : false;

// Get feedback for this hotel
$feedbackList = $hotel
    ? getFeedbackByHotel($pdo, $hotelId)
    : [];

$pageTitle = $hotel
    ? $hotel['name'] . ' - Hotel Details'
    : 'Hotel Not Found';

require_once __DIR__ . '/includes/header.php';
?>

<main class="hotel-details-page">

    <?php if (!$hotel): ?>

        <section class="hotel-not-found">
            <h1>Hotel Not Found</h1>
            <p>Sorry, the hotel you are looking for does not exist.</p>
            <a href="index.php" class="details-back-btn">
                Back to Hotels
            </a>
        </section>

    <?php else: ?>

        <!-- HOTEL INFORMATION -->
        <section class="hotel-details-container">

            <div class="hotel-details-image">
                <img
                    src="images/hotels/hotel-<?= (int) $hotel['hotel_id'] ?>.jpg"
                    alt="<?= htmlspecialchars($hotel['name']) ?>"
                    onerror="this.onerror=null; this.src='images/hotels/default-hotel.jpg';"
                >
            </div>

            <div class="hotel-details-info">

                <span class="details-label">HOTEL INFORMATION</span>

                <h1><?= htmlspecialchars($hotel['name']) ?></h1>

                <p class="details-location">
                    <i class="fa-solid fa-location-dot"></i>
                    <?= htmlspecialchars($hotel['location']) ?>
                </p>

                <div class="details-rating">
                    <i class="fa-solid fa-star"></i>
                    <?= htmlspecialchars((string) $hotel['rating']) ?>/5
                    <span>Hotel Rating</span>
                </div>

                <p class="details-description">
                    Discover what guests say about their experience
                    at this hotel. Read their feedback and see
                    management responses.
                </p>

                <a
                    href="guest/feedback.php?hotel_id=<?= (int) $hotel['hotel_id'] ?>"
                    class="details-feedback-btn"
                >
                    <i class="fa-solid fa-pen-to-square"></i>
                    Give Feedback
                </a>

                <!-- MANAGE REVIEWS LINK -->
                <p style="margin-top: 15px;">
                    <a href="guest/manage-reviews.php">
                        <i class="fa-solid fa-pen-to-square"></i>
                        Manage My Reviews
                    </a>
                </p>

                <a href="index.php" class="details-back-link">
                    Back to All Hotels
                </a>

            </div>

        </section>

        <!-- GUEST FEEDBACK -->
        <section class="hotel-reviews-section">

            <div class="reviews-heading">
                <h2>Guest Reviews</h2>
                <p>
                    Read experiences shared by guests who visited
                    this hotel.
                </p>
            </div>

            <?php if (empty($feedbackList)): ?>

                <div class="no-reviews">
                    <i class="fa-regular fa-comment-dots"></i>
                    <h3>No Reviews Yet</h3>
                    <p>
                        Be the first guest to share your experience
                        at this hotel.
                    </p>
                </div>

            <?php else: ?>

                <div class="hotel-reviews-list">

                    <?php foreach ($feedbackList as $feedback): ?>

                        <article class="hotel-review-card">

                            <div class="review-top">

                                <div>
                                    <h3>
                                        <?= htmlspecialchars($feedback['full_name']) ?>
                                    </h3>

                                    <span class="review-date">
                                        <?= htmlspecialchars(
                                            date('d M Y', strtotime($feedback['created_at']))
                                        ) ?>
                                    </span>
                                </div>

                                <div class="review-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="<?= $i <= (int) $feedback['rating'] ? 'star-filled' : 'star-empty' ?>">
                                            ★
                                        </span>
                                    <?php endfor; ?>
                                </div>

                            </div>

                            <p class="review-comment">
                                <?= nl2br(htmlspecialchars($feedback['comment'])) ?>
                            </p>

                            <?php if (!empty($feedback['response'])): ?>

                                <div class="manager-response">

                                    <h4>
                                        <i class="fa-solid fa-reply"></i>
                                        Management Response
                                    </h4>

                                    <p>
                                        <?= nl2br(htmlspecialchars($feedback['response'])) ?>
                                    </p>

                                </div>

                            <?php else: ?>

                                <p class="awaiting-response">
                                    Management response pending.
                                </p>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- BOTTOM ACTION LINKS -->
            <div class="reviews-bottom-btn">

                <a
                    href="guest/feedback.php?hotel_id=<?= (int) $hotel['hotel_id'] ?>"
                    class="details-feedback-btn"
                >
                    Share Your Experience
                </a>

                <a
                    href="guest/manage-reviews.php"
                    class="details-feedback-btn"
                >
                    Manage My Reviews
                </a>

            </div>

        </section>

    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
