<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/queries.php';

$error = '';

$pdo = db();
$hotels = getAllHotels($pdo);

// Handle guest feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $hotelId = (int) ($_POST['hotel_id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    $validHotelIds = array_map(
        'intval',
        array_column($hotels, 'hotel_id')
    );

    if (!verifyCsrfToken($token)) {
        $error = 'Invalid request. Please refresh the page.';

    } elseif (!in_array($hotelId, $validHotelIds, true)) {
        $error = 'Please select a valid hotel.';

    } elseif (
        $fullName === '' ||
        $email === '' ||
        $phone === '' ||
        $comment === ''
    ) {
        $error = 'Please fill in all required fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating from 1 to 5 stars.';

    } else {

        try {

            saveGuestFeedback(
                $pdo,
                $hotelId,
                $fullName,
                $email,
                $phone,
                $rating,
                $comment
            );

            header('Location: success.php');
            exit;

        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Your feedback could not be submitted. Please try again.';
        }
    }
}

// Hotel selected from homepage or submitted form
$selectedHotel = (int) (
    $_POST['hotel_id'] ?? $_GET['hotel_id'] ?? 0
);

$pageTitle = 'Submit Guest Feedback';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="guest-feedback-page">

    <div class="guest-feedback-box">

        <h1>Share Your Experience</h1>

        <p class="guest-intro">
            Your feedback helps us improve our hotel services.
            Please tell us about your stay.
        </p>

        <!-- Manage reviews link -->
        <p style="text-align:center; margin: 20px 0;">
            <a href="manage-reviews.php">
                Manage My Reviews
            </a>
        </p>

        <?php if ($error !== ''): ?>
            <p class="guest-error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if (empty($hotels)): ?>

            <p>No hotels are currently available.</p>

        <?php else: ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrfToken()) ?>"
                >

                <!-- Hotel selection -->
                <div class="guest-form-group">

                    <label for="hotel_id">Hotel You Visited *</label>

                    <select id="hotel_id" name="hotel_id" required>

                        <option value="">Select a hotel</option>

                        <?php foreach ($hotels as $hotel): ?>

                            <option
                                value="<?= (int) $hotel['hotel_id'] ?>"
                                <?= $selectedHotel === (int) $hotel['hotel_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($hotel['name']) ?>
                                - <?= htmlspecialchars($hotel['location']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Guest name -->
                <div class="guest-form-group">

                    <label for="full_name">Full Name *</label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                        required
                    >

                </div>

                <!-- Guest email -->
                <div class="guest-form-group">

                    <label for="email">Email Address *</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        required
                    >

                </div>

                <!-- Guest phone -->
                <div class="guest-form-group">

                    <label for="phone">Phone Number *</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                        required
                    >

                    <small>
                        Your email and phone number will help you manage your reviews later.
                    </small>

                </div>

                <!-- Star rating -->
                <div class="guest-form-group">

                    <label>How would you rate your experience? *</label>

                    <div class="guest-rating-options">

                        <?php for ($i = 1; $i <= 5; $i++): ?>

                            <label>
                                <input
                                    type="radio"
                                    name="rating"
                                    value="<?= $i ?>"
                                    <?= ((int) ($_POST['rating'] ?? 0) === $i) ? 'checked' : '' ?>
                                    required
                                >

                                <?= $i ?> ★

                            </label>

                        <?php endfor; ?>

                    </div>

                    <small>1 = Poor, 5 = Excellent</small>

                </div>

                <!-- Guest comment -->
                <div class="guest-form-group">

                    <label for="comment">Your Feedback *</label>

                    <textarea
                        id="comment"
                        name="comment"
                        rows="5"
                        placeholder="Tell us about your experience..."
                        required
                    ><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>

                </div>

                <button
                    type="submit"
                    class="guest-submit-btn"
                >
                    Submit Feedback
                </button>

            </form>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
