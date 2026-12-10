<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();

$error = '';
$success = '';
$reviews = [];

/*
|--------------------------------------------------------------------------
| RESET OLD VERIFICATION
|--------------------------------------------------------------------------
| When a visitor opens this page normally, show the verification form.
| Keep verification only after a successful update or delete redirect.
*/

$isActionRedirect = isset($_GET['updated']) || isset($_GET['deleted']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$isActionRedirect) {
    unset($_SESSION['verified_guest_id']);
}


/*
|--------------------------------------------------------------------------
| HANDLE FORM SUBMISSIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($token)) {

        $error = 'Invalid request. Please refresh the page.';

    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY EMAIL AND PHONE
    |--------------------------------------------------------------------------
    */

    elseif ($action === 'verify') {

        // Remove any previous guest verification first
        unset($_SESSION['verified_guest_id']);

        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($email === '' || $phone === '') {

            $error = 'Please enter both your email address and phone number.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Please enter a valid email address.';

        } else {

            $stmt = $pdo->prepare(
                "SELECT guest_id
                 FROM guests
                 WHERE email = :email
                   AND phone = :phone
                 LIMIT 1"
            );

            $stmt->execute([
                'email' => $email,
                'phone' => $phone
            ]);

            $guestId = $stmt->fetchColumn();

            if ($guestId === false) {

                $error = 'Incorrect email address or phone number. Please check your details and try again.';

            } else {

                session_regenerate_id(true);

                $_SESSION['verified_guest_id'] = (int) $guestId;

                // No redirect here: display the reviews immediately.
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE OR DELETE REVIEW
    |--------------------------------------------------------------------------
    */

    elseif (
        in_array($action, ['update', 'delete'], true) &&
        isset($_SESSION['verified_guest_id'])
    ) {

        $guestId = (int) $_SESSION['verified_guest_id'];
        $feedbackId = (int) ($_POST['feedback_id'] ?? 0);

        if ($feedbackId <= 0) {

            $error = 'Invalid review selected.';

        } else {

            try {

                // Check that this review belongs to the verified guest
                $stmt = $pdo->prepare(
                    "SELECT hotel_id
                     FROM feedbacks
                     WHERE feedback_id = :feedback_id
                       AND guest_id = :guest_id
                     LIMIT 1"
                );

                $stmt->execute([
                    'feedback_id' => $feedbackId,
                    'guest_id' => $guestId
                ]);

                $hotelId = $stmt->fetchColumn();

                if ($hotelId === false) {

                    $error = 'You cannot manage this review.';

                } else {

                    $pdo->beginTransaction();

                    if ($action === 'update') {

                        $rating = (int) ($_POST['rating'] ?? 0);
                        $comment = trim($_POST['comment'] ?? '');

                        if ($rating < 1 || $rating > 5 || $comment === '') {

                            $pdo->rollBack();

                            $error = 'Please provide a comment and select a rating from 1 to 5.';

                        } else {

                            $stmt = $pdo->prepare(
                                "UPDATE feedbacks
                                 SET rating = :rating,
                                     comment = :comment
                                 WHERE feedback_id = :feedback_id
                                   AND guest_id = :guest_id"
                            );

                            $stmt->execute([
                                'rating' => $rating,
                                'comment' => $comment,
                                'feedback_id' => $feedbackId,
                                'guest_id' => $guestId
                            ]);
                        }

                    } elseif ($action === 'delete') {

                        $stmt = $pdo->prepare(
                            "DELETE FROM feedbacks
                             WHERE feedback_id = :feedback_id
                               AND guest_id = :guest_id"
                        );

                        $stmt->execute([
                            'feedback_id' => $feedbackId,
                            'guest_id' => $guestId
                        ]);
                    }

                    if ($pdo->inTransaction()) {

                        // Recalculate hotel rating
                        $stmt = $pdo->prepare(
                            "UPDATE hotels
                             SET rating = (
                                 SELECT COALESCE(AVG(f.rating), 0)
                                 FROM feedbacks f
                                 WHERE f.hotel_id = hotels.hotel_id
                             )
                             WHERE hotel_id = :hotel_id"
                        );

                        $stmt->execute([
                            'hotel_id' => (int) $hotelId
                        ]);

                        $pdo->commit();

                        if ($action === 'update') {
                            header('Location: manage-reviews.php?updated=1');
                        } else {
                            header('Location: manage-reviews.php?deleted=1');
                        }

                        exit;
                    }
                }

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());

                $error = 'Your review could not be changed. Please try again.';
            }
        }

    } else {

        $error = 'Please verify your email address and phone number first.';
    }
}


/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGES
|--------------------------------------------------------------------------
*/

if (isset($_GET['updated'])) {
    $success = 'Your review has been updated successfully.';
}

if (isset($_GET['deleted'])) {
    $success = 'Your review has been deleted successfully.';
}


/*
|--------------------------------------------------------------------------
| CHECK VERIFIED GUEST AND GET THEIR REVIEWS
|--------------------------------------------------------------------------
*/

$verified = isset($_SESSION['verified_guest_id']);

if ($verified) {

    $guestId = (int) $_SESSION['verified_guest_id'];

    $stmt = $pdo->prepare(
        "SELECT
            f.feedback_id,
            f.rating,
            f.comment,
            f.created_at,
            f.response,
            h.name AS hotel_name,
            h.location AS hotel_location
         FROM feedbacks f
         INNER JOIN hotels h
            ON f.hotel_id = h.hotel_id
         WHERE f.guest_id = :guest_id
         ORDER BY f.created_at DESC"
    );

    $stmt->execute([
        'guest_id' => $guestId
    ]);

    $reviews = $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| PAGE
|--------------------------------------------------------------------------
*/

$pageTitle = 'Manage My Reviews';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="guest-feedback-page">

    <div class="guest-feedback-box">

        <h1>Manage My Reviews</h1>

        <p class="guest-intro">
            View, update or delete reviews you have submitted.
        </p>

        <?php if ($error !== ''): ?>

            <p class="guest-error">
                <?= htmlspecialchars($error) ?>
            </p>

        <?php endif; ?>

        <?php if ($success !== ''): ?>

            <p class="guest-success">
                <?= htmlspecialchars($success) ?>
            </p>

        <?php endif; ?>


        <!-- IDENTITY VERIFICATION FORM -->

        <?php if (!$verified): ?>

            <h2>Verify Your Identity</h2>

            <p>
                Enter the email address and phone number you used
                when submitting your feedback.
            </p>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrfToken()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="verify"
                >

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

                </div>

                <button
                    type="submit"
                    class="guest-submit-btn"
                >
                    Verify and View My Reviews
                </button>

            </form>


        <!-- VERIFIED GUEST REVIEWS -->

        <?php else: ?>

            <h2>Your Submitted Reviews</h2>

            <?php if (empty($reviews)): ?>

                <p>
                    Your details are correct, but you have not
                    submitted any reviews yet.
                </p>

            <?php else: ?>

                <?php foreach ($reviews as $review): ?>

                    <article
                        class="guest-review-management-card"
                        style="background:#fff; padding:20px; margin:20px 0; border-radius:10px; border:1px solid #ddd;"
                    >

                        <h3>
                            <?= htmlspecialchars($review['hotel_name']) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($review['hotel_location']) ?>
                        </p>

                        <p>
                            Submitted:
                            <?= htmlspecialchars(date(
                                'd M Y',
                                strtotime($review['created_at'])
                            )) ?>
                        </p>

                        <?php if (!empty($review['response'])): ?>

                            <p>
                                <strong>Management response:</strong>
                                <?= nl2br(htmlspecialchars($review['response'])) ?>
                            </p>

                        <?php endif; ?>


                        <!-- UPDATE REVIEW -->

                        <form method="POST" action="">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="update"
                            >

                            <input
                                type="hidden"
                                name="feedback_id"
                                value="<?= (int) $review['feedback_id'] ?>"
                            >

                            <div class="guest-form-group">

                                <label>Update Your Rating</label>

                                <select name="rating" required>

                                    <?php for ($i = 1; $i <= 5; $i++): ?>

                                        <option
                                            value="<?= $i ?>"
                                            <?= (int) $review['rating'] === $i ? 'selected' : '' ?>
                                        >
                                            <?= $i ?> / 5 Stars
                                        </option>

                                    <?php endfor; ?>

                                </select>

                            </div>

                            <div class="guest-form-group">

                                <label>Update Your Comment</label>

                                <textarea
                                    name="comment"
                                    rows="4"
                                    required
                                ><?= htmlspecialchars($review['comment']) ?></textarea>

                            </div>

                            <button
                                type="submit"
                                class="guest-submit-btn"
                            >
                                Update Review
                            </button>

                        </form>


                        <!-- DELETE REVIEW -->

                        <form
                            method="POST"
                            action=""
                            onsubmit="return confirm('Are you sure you want to delete your review? This cannot be undone.');"
                            style="margin-top:15px;"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="feedback_id"
                                value="<?= (int) $review['feedback_id'] ?>"
                            >

                            <button
                                type="submit"
                                style="background:#b42332;color:white;border:0;padding:11px 20px;border-radius:6px;cursor:pointer;"
                            >
                                <i class="fa-solid fa-trash"></i>
                                Delete My Review
                            </button>

                        </form>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        <?php endif; ?>


        <p style="margin-top:20px;">
            <a href="../index.php">Back to Explore Hotels</a>
        </p>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
