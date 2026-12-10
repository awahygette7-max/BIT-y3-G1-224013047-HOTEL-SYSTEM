<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('manager');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/queries.php';

$pdo = db();

$error = '';
$success = '';

/*
|--------------------------------------------------------------------------
| SELECT FEEDBACK FILTER
|--------------------------------------------------------------------------
*/

$allowedFilters = ['all', 'responded', 'awaiting'];

$filter = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['filter'] ?? 'all')
    : ($_GET['filter'] ?? 'all');

if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

/*
|--------------------------------------------------------------------------
| HANDLE MANAGER ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $feedbackId = (int) ($_POST['feedback_id'] ?? 0);
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($token)) {

        $error = 'Invalid request. Please refresh the page.';

    } elseif ($feedbackId <= 0) {

        $error = 'Invalid feedback selected.';

    } else {

        try {

            /*
            |--------------------------------------------------------------
            | SUBMIT OR UPDATE MANAGER RESPONSE
            |--------------------------------------------------------------
            */

            if ($action === 'respond') {

                $response = trim($_POST['response'] ?? '');

                if ($response === '') {

                    $error = 'Please write a response before submitting.';

                } else {

                    saveFeedbackResponse($pdo, $feedbackId, $response);

                    header(
                        'Location: feedback.php?filter=' .
                        urlencode($filter) . '&responded=1'
                    );
                    exit;
                }

            /*
            |--------------------------------------------------------------
            | DELETE ENTIRE GUEST REVIEW
            |--------------------------------------------------------------
            */

            } elseif ($action === 'delete') {

                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "SELECT hotel_id
                     FROM feedbacks
                     WHERE feedback_id = :feedback_id"
                );

                $stmt->execute([
                    'feedback_id' => $feedbackId
                ]);

                $hotelId = $stmt->fetchColumn();

                if ($hotelId === false) {

                    $pdo->rollBack();
                    $error = 'This review could not be found.';

                } else {

                    // Delete the complete feedback record.
                    $stmt = $pdo->prepare(
                        "DELETE FROM feedbacks
                         WHERE feedback_id = :feedback_id"
                    );

                    $stmt->execute([
                        'feedback_id' => $feedbackId
                    ]);

                    // Recalculate the hotel's average rating.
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

                    header(
                        'Location: feedback.php?filter=' .
                        urlencode($filter) . '&deleted=1'
                    );
                    exit;
                }

            /*
            |--------------------------------------------------------------
            | DELETE ONLY THE MANAGER RESPONSE
            |--------------------------------------------------------------
            */

            } elseif ($action === 'delete_response') {

                $stmt = $pdo->prepare(
                    "SELECT feedback_id
                     FROM feedbacks
                     WHERE feedback_id = :feedback_id"
                );

                $stmt->execute([
                    'feedback_id' => $feedbackId
                ]);

                if ($stmt->fetchColumn() === false) {

                    $error = 'This review could not be found.';

                } else {

                    // Clear only the manager response.
                    $stmt = $pdo->prepare(
                        "UPDATE feedbacks
                         SET response = ''
                         WHERE feedback_id = :feedback_id"
                    );

                    $stmt->execute([
                        'feedback_id' => $feedbackId
                    ]);

                    header(
                        'Location: feedback.php?filter=' .
                        urlencode($filter) . '&response_deleted=1'
                    );
                    exit;
                }

            } else {

                $error = 'Invalid action selected.';
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = 'The operation could not be completed. Please try again.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| SUCCESS MESSAGES
|--------------------------------------------------------------------------
*/

if (isset($_GET['responded'])) {
    $success = 'Your response has been saved successfully.';
}

if (isset($_GET['deleted'])) {
    $success = 'The guest review has been deleted successfully.';
}

if (isset($_GET['response_deleted'])) {
    $success = 'The management response has been deleted. The guest review remains.';
}

/*
|--------------------------------------------------------------------------
| RETRIEVE ALL FEEDBACK
|--------------------------------------------------------------------------
*/

$allFeedbackList = getAllFeedback($pdo);

/*
|--------------------------------------------------------------------------
| CALCULATE FEEDBACK STATISTICS
|--------------------------------------------------------------------------
*/

$totalFeedback = count($allFeedbackList);

$respondedCount = 0;
$awaitingCount = 0;

foreach ($allFeedbackList as $feedback) {

    if (!empty(trim($feedback['response'] ?? ''))) {
        $respondedCount++;
    } else {
        $awaitingCount++;
    }
}

/*
|--------------------------------------------------------------------------
| FILTER FEEDBACK
|--------------------------------------------------------------------------
*/

$feedbackList = array_filter(
    $allFeedbackList,
    function ($feedback) use ($filter) {

        $hasResponse = !empty(trim($feedback['response'] ?? ''));

        if ($filter === 'responded') {
            return $hasResponse;
        }

        if ($filter === 'awaiting') {
            return !$hasResponse;
        }

        return true;
    }
);

/*
|--------------------------------------------------------------------------
| PAGE TITLE
|--------------------------------------------------------------------------
*/

$pageTitle = 'Manage Guest Feedback';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="manager-feedback-page">

    <div class="manager-feedback-container">

        <!-- PAGE HEADING -->

        <div class="manager-feedback-heading">

            <div>
                <h1>Guest Feedback</h1>

                <p>
                    View guest experiences and respond to their comments.
                </p>
            </div>

            <a href="dashboard.php" class="feedback-back-btn">
                Back to Dashboard
            </a>

        </div>


        <!-- ERROR MESSAGE -->

        <?php if ($error !== ''): ?>

            <div class="feedback-alert feedback-alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>


        <!-- SUCCESS MESSAGE -->

        <?php if ($success !== ''): ?>

            <div class="feedback-alert feedback-alert-success">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>


        <!-- FEEDBACK SUMMARY -->

        <div class="feedback-summary">

            <h2>Feedback Overview</h2>

            <div class="feedback-summary-grid">

                <!-- TOTAL FEEDBACK -->

                <a
                    href="feedback.php?filter=all"
                    class="feedback-summary-card <?= $filter === 'all' ? 'active-filter' : '' ?>"
                >
                    <h3>Total Feedback</h3>

                    <p><?= $totalFeedback ?></p>

                    <small>View all guest feedback</small>
                </a>


                <!-- RESPONDED FEEDBACK -->

                <a
                    href="feedback.php?filter=responded"
                    class="feedback-summary-card <?= $filter === 'responded' ? 'active-filter' : '' ?>"
                >
                    <h3>Responded</h3>

                    <p><?= $respondedCount ?></p>

                    <small>View feedback with responses</small>
                </a>


                <!-- AWAITING FEEDBACK -->

                <a
                    href="feedback.php?filter=awaiting"
                    class="feedback-summary-card <?= $filter === 'awaiting' ? 'active-filter' : '' ?>"
                >
                    <h3>Awaiting Response</h3>

                    <p><?= $awaitingCount ?></p>

                    <small>View feedback without responses</small>
                </a>

            </div>

        </div>


        <!-- CURRENT FILTER HEADING -->

        <div class="feedback-filter-heading">

            <div>

                <?php if ($filter === 'responded'): ?>

                    <h2>Responded Feedback</h2>
                    <p>These guest reviews already have management responses.</p>

                <?php elseif ($filter === 'awaiting'): ?>

                    <h2>Feedback Awaiting Response</h2>
                    <p>These guest reviews still need a management response.</p>

                <?php else: ?>

                    <h2>All Guest Feedback</h2>
                    <p>View every guest review submitted to the system.</p>

                <?php endif; ?>

            </div>

            <?php if ($filter !== 'all'): ?>

                <a href="feedback.php?filter=all">
                    View All Feedback
                </a>

            <?php endif; ?>

        </div>


        <!-- FEEDBACK RECORDS -->

        <?php if (empty($feedbackList)): ?>

            <div class="no-feedback">

                <?php if ($filter === 'responded'): ?>

                    <h2>No Responded Feedback</h2>

                    <p>
                        No guest reviews have received a management response yet.
                    </p>

                <?php elseif ($filter === 'awaiting'): ?>

                    <h2>No Feedback Awaiting Response</h2>

                    <p>
                        All available guest reviews have received responses.
                    </p>

                <?php else: ?>

                    <h2>No Feedback Yet</h2>

                    <p>
                        Guest feedback will appear here after guests submit their reviews.
                    </p>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="feedback-list">

                <?php foreach ($feedbackList as $feedback): ?>

                    <?php
                    $hasResponse = !empty(trim($feedback['response'] ?? ''));
                    ?>

                    <section class="feedback-record">

                        <!-- HOTEL AND RATING -->

                        <div class="feedback-record-header">

                            <div>

                                <h2>
                                    <?= htmlspecialchars($feedback['hotel_name'], ENT_QUOTES, 'UTF-8') ?>
                                </h2>

                                <p class="feedback-location">
                                    <?= htmlspecialchars($feedback['hotel_location'], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                            </div>

                            <div class="feedback-rating">
                                <?= (int) $feedback['rating'] ?> / 5 ★
                            </div>

                        </div>


                        <!-- GUEST INFORMATION -->

                        <div class="feedback-guest-details">

                            <h3>Guest Information</h3>

                            <p>
                                <strong>Name:</strong>
                                <?= htmlspecialchars($feedback['full_name'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p>
                                <strong>Email:</strong>
                                <?= htmlspecialchars($feedback['email'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p>
                                <strong>Phone:</strong>
                                <?= htmlspecialchars($feedback['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?: 'Not provided' ?>
                            </p>

                        </div>


                        <!-- GUEST COMMENT -->

                        <div class="feedback-comment">

                            <h3>Guest Comment</h3>

                            <p>
                                <?= nl2br(htmlspecialchars($feedback['comment'], ENT_QUOTES, 'UTF-8')) ?>
                            </p>

                            <small>
                                Submitted:

                                <?php
                                $submittedDate = strtotime($feedback['created_at']);
                                echo $submittedDate !== false
                                    ? htmlspecialchars(date('d M Y, H:i', $submittedDate))
                                    : 'Date unavailable';
                                ?>
                            </small>

                        </div>


                        <!-- MANAGER RESPONSE -->

                        <div class="manager-response-section">

                            <h3>Manager Response</h3>

                            <?php if ($hasResponse): ?>

                                <span class="response-status responded">
                                    Responded
                                </span>

                                <div class="existing-response">
                                    <?= nl2br(htmlspecialchars($feedback['response'], ENT_QUOTES, 'UTF-8')) ?>
                                </div>

                                <p class="response-edit-note">
                                    You can update your response below.
                                </p>

                            <?php else: ?>

                                <span class="response-status awaiting">
                                    Awaiting Response
                                </span>

                                <p class="no-response">
                                    No response has been given yet.
                                </p>

                            <?php endif; ?>


                            <!-- RESPONSE FORM -->

                            <form method="POST" action="feedback.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="feedback_id"
                                    value="<?= (int) $feedback['feedback_id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="filter"
                                    value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="respond"
                                >

                                <textarea
                                    name="response"
                                    rows="4"
                                    placeholder="Write your response to this guest..."
                                    required
                                ><?= htmlspecialchars($feedback['response'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                                <button
                                    type="submit"
                                    class="feedback-response-btn"
                                >
                                    <?= $hasResponse ? 'Update Response' : 'Submit Response' ?>
                                </button>

                            </form>


                            <!-- DELETE MANAGEMENT RESPONSE ONLY -->

                            <?php if ($hasResponse): ?>

                                <form
                                    method="POST"
                                    action="feedback.php"
                                    onsubmit="return confirm('Delete only the management response? The guest rating and comment will remain.');"
                                    style="margin-top: 15px;"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="feedback_id"
                                        value="<?= (int) $feedback['feedback_id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="filter"
                                        value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_response"
                                    >

                                    <button
                                        type="submit"
                                        class="feedback-delete-btn"
                                        style="background: #d97706; color: white; border: none; padding: 11px 20px; border-radius: 6px; cursor: pointer;"
                                    >
                                        <i class="fa-solid fa-comment-slash"></i>
                                        Delete Management Response
                                    </button>

                                </form>

                            <?php endif; ?>


                            <!-- DELETE ENTIRE GUEST REVIEW -->

                            <form
                                method="POST"
                                action="feedback.php"
                                onsubmit="return confirm('WARNING: This will permanently delete the guest rating, comment, and management response. Are you sure?');"
                                style="margin-top: 15px;"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="feedback_id"
                                    value="<?= (int) $feedback['feedback_id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="filter"
                                    value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <button
                                    type="submit"
                                    class="feedback-delete-btn"
                                    style="background: #b42332; color: white; border: none; padding: 11px 20px; border-radius: 6px; cursor: pointer;"
                                >
                                    <i class="fa-solid fa-trash"></i>
                                    Delete Entire Guest Review
                                </button>

                            </form>

                        </div>

                    </section>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
