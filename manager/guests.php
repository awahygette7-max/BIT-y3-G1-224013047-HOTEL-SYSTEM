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
| HANDLE UPDATE AND DELETE ACTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $guestId = (int) ($_POST['guest_id'] ?? 0);
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($token)) {

        $error = 'Invalid request. Please refresh the page.';

    } elseif ($guestId <= 0) {

        $error = 'Invalid guest selected.';

    } else {

        try {

            /*
            |--------------------------------------------------------------
            | UPDATE GUEST
            |--------------------------------------------------------------
            */

            if ($action === 'update') {

                $fullName = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');

                if ($fullName === '' || $email === '') {

                    $error = 'Full name and email address are required.';

                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

                    $error = 'Please enter a valid email address.';

                } else {

                    $stmt = $pdo->prepare(
                        "UPDATE guests
                         SET full_name = :full_name,
                             email = :email,
                             phone = :phone
                         WHERE guest_id = :guest_id"
                    );

                    $stmt->execute([
                        'full_name' => $fullName,
                        'email' => $email,
                        'phone' => $phone,
                        'guest_id' => $guestId
                    ]);

                    header('Location: guests.php?updated=1');
                    exit;
                }

            /*
            |--------------------------------------------------------------
            | DELETE GUEST AND ALL RELATED FEEDBACK
            |--------------------------------------------------------------
            */

            } elseif ($action === 'delete') {

                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "SELECT guest_id
                     FROM guests
                     WHERE guest_id = :guest_id"
                );

                $stmt->execute([
                    'guest_id' => $guestId
                ]);

                if ($stmt->fetchColumn() === false) {

                    $pdo->rollBack();
                    $error = 'This guest could not be found.';

                } else {

                    // Find hotels affected by this guest's reviews
                    $stmt = $pdo->prepare(
                        "SELECT DISTINCT hotel_id
                         FROM feedbacks
                         WHERE guest_id = :guest_id"
                    );

                    $stmt->execute([
                        'guest_id' => $guestId
                    ]);

                    $hotelIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

                    // Delete all feedback belonging to this guest
                    $stmt = $pdo->prepare(
                        "DELETE FROM feedbacks
                         WHERE guest_id = :guest_id"
                    );

                    $stmt->execute([
                        'guest_id' => $guestId
                    ]);

                    // Recalculate affected hotel ratings
                    $updateRating = $pdo->prepare(
                        "UPDATE hotels
                         SET rating = (
                             SELECT COALESCE(AVG(f.rating), 0)
                             FROM feedbacks f
                             WHERE f.hotel_id = hotels.hotel_id
                         )
                         WHERE hotel_id = :hotel_id"
                    );

                    foreach ($hotelIds as $hotelId) {

                        $updateRating->execute([
                            'hotel_id' => (int) $hotelId
                        ]);
                    }

                    // Delete the guest
                    $stmt = $pdo->prepare(
                        "DELETE FROM guests
                         WHERE guest_id = :guest_id"
                    );

                    $stmt->execute([
                        'guest_id' => $guestId
                    ]);

                    $pdo->commit();

                    header('Location: guests.php?deleted=1');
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

if (isset($_GET['updated'])) {
    $success = 'Guest information has been updated successfully.';
}

if (isset($_GET['deleted'])) {
    $success = 'The guest and all their related feedback have been deleted successfully.';
}


/*
|--------------------------------------------------------------------------
| GET GUEST INFORMATION
|--------------------------------------------------------------------------
*/

$guests = getGuestsWithFeedback($pdo);

$pageTitle = 'Guest Information';

require_once __DIR__ . '/../includes/header.php';
?>

<style>

/* UPDATE BUTTON */

.guest-update-btn {
    background: #17324d;
    color: #fff;
    border: none;
    padding: 9px 15px;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    font-size: 14px;
}

.guest-update-btn:hover {
    background: #244b70;
}


/* DELETE BUTTON */

.guest-delete-btn {
    background: #b42332;
    color: #fff;
    border: none;
    padding: 9px 15px;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    font-size: 14px;
}

.guest-delete-btn:hover {
    background: #8f1926;
}


/* UPDATE DIALOG */

.guest-edit-dialog {
    width: 90%;
    max-width: 450px;
    border: none;
    border-radius: 12px;
    padding: 0;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.25);
    margin: auto;
}

.guest-edit-dialog::backdrop {
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(2px);
}

.guest-dialog-content {
    padding: 28px;
}

.guest-dialog-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 10px;
}

.guest-dialog-header h2 {
    margin: 0;
    color: #17324d;
    font-size: 22px;
}

.guest-dialog-close {
    background: #eeeeee;
    border: none;
    border-radius: 50%;
    width: 32px;
    height: 32px;
    cursor: pointer;
    font-size: 20px;
    color: #333;
}

.guest-dialog-field {
    margin-bottom: 16px;
}

.guest-dialog-field label {
    display: block;
    margin-bottom: 7px;
    font-weight: 600;
    color: #333;
}

.guest-dialog-field input {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}

.guest-dialog-field input:focus {
    outline: none;
    border-color: #17324d;
    box-shadow: 0 0 0 2px rgba(23, 50, 77, 0.12);
}

.guest-dialog-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 24px;
}

.guest-dialog-cancel {
    background: #e5e7eb;
    color: #333;
    border: none;
    padding: 11px 17px;
    border-radius: 6px;
    cursor: pointer;
}

.guest-dialog-save {
    background: #17324d;
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 6px;
    cursor: pointer;
}

.guest-dialog-save:hover {
    background: #244b70;
}

@media (max-width: 480px) {
    .guest-dialog-content {
        padding: 20px;
    }

    .guest-dialog-actions {
        flex-direction: column;
    }

    .guest-dialog-actions button {
        width: 100%;
    }
}

</style>


<main class="manager-guests-page">

    <div class="manager-guests-container">

        <div class="manager-guests-heading">

            <div>
                <h1>Guest Information</h1>
                <p>
                    View and manage information about guests who have submitted feedback.
                </p>
            </div>

            <a href="/hotel-feedback-system/manager/dashboard.php"
               class="guests-back-btn">
                Back to Dashboard
            </a>

        </div>


        <!-- ALERT MESSAGES -->

        <?php if ($error !== ''): ?>

            <div class="feedback-alert feedback-alert-error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($success !== ''): ?>

            <div class="feedback-alert feedback-alert-success">
                <?= htmlspecialchars($success) ?>
            </div>

        <?php endif; ?>


        <!-- GUEST SUMMARY -->

        <div class="guests-summary">
            <h3>Total Guests: <?= count($guests) ?></h3>
        </div>


        <!-- GUEST TABLE -->

        <?php if (empty($guests)): ?>

            <div class="no-guests">
                <h2>No Guests Found</h2>
                <p>
                    Guest information will appear here after guests
                    submit feedback.
                </p>
            </div>

        <?php else: ?>

            <div class="guests-table-wrapper">

                <table class="guests-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Feedback Count</th>
                            <th>Latest Feedback</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($guests as $index => $guest): ?>

                            <?php
                            $guestId = (int) $guest['guest_id'];
                            $dialogId = 'editGuest' . $guestId;
                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($guest['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($guest['email']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($guest['phone'] ?? '') ?: 'Not provided' ?>
                                </td>

                                <td>
                                    <?= (int) $guest['feedback_count'] ?>
                                </td>

                                <td>

                                    <?php if (!empty($guest['last_feedback_date'])): ?>

                                        <?= htmlspecialchars(date(
                                            'd M Y, H:i',
                                            strtotime($guest['last_feedback_date'])
                                        )) ?>

                                    <?php else: ?>

                                        Not available

                                    <?php endif; ?>

                                </td>


                                <!-- ACTION BUTTONS -->

                                <td>

                                    <div style="display:flex; flex-direction:column; gap:8px; min-width:130px;">

                                        <!-- OPEN UPDATE DIALOG -->

                                        <button
                                            type="button"
                                            class="guest-update-btn"
                                            onclick="document.getElementById('<?= $dialogId ?>').showModal();"
                                        >
                                            <i class="fa-solid fa-pen"></i>
                                            Update
                                        </button>


                                        <!-- DELETE GUEST -->

                                        <form
                                            method="POST"
                                            action=""
                                            onsubmit="return confirm('WARNING: This will permanently delete this guest and ALL their feedback, ratings, comments and management responses. Continue?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(csrfToken()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="guest_id"
                                                value="<?= $guestId ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <button
                                                type="submit"
                                                class="guest-delete-btn"
                                            >
                                                <i class="fa-solid fa-trash"></i>
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>


                            <!-- UPDATE GUEST POPUP DIALOG -->

                            <dialog
                                id="<?= $dialogId ?>"
                                class="guest-edit-dialog"
                            >

                                <div class="guest-dialog-content">

                                    <div class="guest-dialog-header">

                                        <h2>
                                            <i class="fa-solid fa-user-pen"></i>
                                            Update Guest
                                        </h2>

                                        <button
                                            type="button"
                                            class="guest-dialog-close"
                                            onclick="this.closest('dialog').close();"
                                            aria-label="Close"
                                        >
                                            &times;
                                        </button>

                                    </div>


                                    <form method="POST" action="">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="guest_id"
                                            value="<?= $guestId ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update"
                                        >


                                        <div class="guest-dialog-field">

                                            <label>Full Name</label>

                                            <input
                                                type="text"
                                                name="full_name"
                                                value="<?= htmlspecialchars($guest['full_name']) ?>"
                                                required
                                            >

                                        </div>


                                        <div class="guest-dialog-field">

                                            <label>Email Address</label>

                                            <input
                                                type="email"
                                                name="email"
                                                value="<?= htmlspecialchars($guest['email']) ?>"
                                                required
                                            >

                                        </div>


                                        <div class="guest-dialog-field">

                                            <label>Phone Number</label>

                                            <input
                                                type="text"
                                                name="phone"
                                                value="<?= htmlspecialchars($guest['phone'] ?? '') ?>"
                                            >

                                        </div>


                                        <div class="guest-dialog-actions">

                                            <button
                                                type="button"
                                                class="guest-dialog-cancel"
                                                onclick="this.closest('dialog').close();"
                                            >
                                                Cancel
                                            </button>

                                            <button
                                                type="submit"
                                                class="guest-dialog-save"
                                            >
                                                <i class="fa-solid fa-floppy-disk"></i>
                                                Save Changes
                                            </button>

                                        </div>

                                    </form>

                                </div>

                            </dialog>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
