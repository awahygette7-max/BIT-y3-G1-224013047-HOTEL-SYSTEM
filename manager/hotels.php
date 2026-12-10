<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('manager');

require_once __DIR__ . '/../config/database.php';

$pdo = db();

$error = '';

$uploadDirectory = __DIR__ . '/../images/hotels/';

function getHotelImages(string $directory, int $hotelId): array
{
    $images = [];

    foreach (['jpg', 'png', 'webp'] as $extension) {
        $path = $directory . 'hotel-' . $hotelId . '.' . $extension;

        if (is_file($path)) {
            $images[] = $path;
        }
    }

    return $images;
}


// HANDLE UPDATE AND DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

        $action = $_POST['action'] ?? '';
        $hotelId = (int) ($_POST['hotel_id'] ?? 0);

        if ($hotelId <= 0) {

            $error = 'Invalid hotel selected.';

        } else {

            $stmt = $pdo->prepare(
                "SELECT hotel_id, name, location
                 FROM hotels
                 WHERE hotel_id = :hotel_id"
            );

            $stmt->execute(['hotel_id' => $hotelId]);

            $hotel = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$hotel) {

                $error = 'Hotel not found.';

            } else {

                // DELETE HOTEL AND ALL RELATED FEEDBACK
                if ($action === 'delete') {

                    $images = getHotelImages($uploadDirectory, $hotelId);

                    try {

                        $pdo->beginTransaction();

                        // Delete all guest feedback for this hotel.
                        // This also deletes comments, ratings and responses.
                        $stmt = $pdo->prepare(
                            "DELETE FROM feedbacks
                             WHERE hotel_id = :hotel_id"
                        );

                        $stmt->execute(['hotel_id' => $hotelId]);

                        // Delete the hotel.
                        $stmt = $pdo->prepare(
                            "DELETE FROM hotels
                             WHERE hotel_id = :hotel_id"
                        );

                        $stmt->execute(['hotel_id' => $hotelId]);

                        $pdo->commit();

                        // Remove the hotel's pictures after database deletion.
                        foreach ($images as $image) {
                            if (is_file($image)) {
                                unlink($image);
                            }
                        }

                        header('Location: hotels.php?deleted=1');
                        exit;

                    } catch (Throwable $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        $error = 'Unable to delete the hotel. Please try again.';
                    }


                // UPDATE HOTEL
                } elseif ($action === 'update') {

                    $name = trim($_POST['name'] ?? '');
                    $location = trim($_POST['location'] ?? '');

                    $upload = $_FILES['hotel_image'] ?? null;

                    $temporaryFile = null;
                    $newImage = null;

                    if ($name === '' || $location === '') {

                        $error = 'Please enter the hotel name and location.';

                    } elseif (
                        $upload &&
                        $upload['error'] !== UPLOAD_ERR_NO_FILE
                    ) {

                        if ($upload['error'] !== UPLOAD_ERR_OK) {

                            $error = 'There was a problem uploading the picture.';

                        } elseif ($upload['size'] > 5 * 1024 * 1024) {

                            $error = 'The picture must not exceed 5 MB.';

                        } else {

                            $imageInfo = @getimagesize($upload['tmp_name']);
                            $mime = $imageInfo['mime'] ?? '';

                            $allowedTypes = [
                                'image/jpeg' => 'jpg',
                                'image/png'  => 'png',
                                'image/webp' => 'webp'
                            ];

                            if (!$imageInfo || !isset($allowedTypes[$mime])) {

                                $error = 'Please upload a valid JPG, PNG or WEBP picture.';

                            } else {

                                $extension = $allowedTypes[$mime];

                                if (!is_dir($uploadDirectory)) {
                                    mkdir($uploadDirectory, 0755, true);
                                }

                                $temporaryFile = $uploadDirectory
                                    . 'update_' . bin2hex(random_bytes(12)) . '.tmp';

                                $newImage = $uploadDirectory
                                    . 'hotel-' . $hotelId . '.' . $extension;

                                if (!move_uploaded_file(
                                    $upload['tmp_name'],
                                    $temporaryFile
                                )) {

                                    $error = 'Could not upload the new picture.';
                                    $temporaryFile = null;
                                    $newImage = null;
                                }
                            }
                        }
                    }

                    if ($error === '') {

                        $imageMoved = false;

                        try {

                            $pdo->beginTransaction();

                            $stmt = $pdo->prepare(
                                "UPDATE hotels
                                 SET name = :name,
                                     location = :location
                                 WHERE hotel_id = :hotel_id"
                            );

                            $stmt->execute([
                                'name' => $name,
                                'location' => $location,
                                'hotel_id' => $hotelId
                            ]);

                            // Replace the picture only if a new one was uploaded.
                            if ($temporaryFile !== null && $newImage !== null) {

                                if (file_exists($newImage)) {
                                    unlink($newImage);
                                }

                                if (!rename($temporaryFile, $newImage)) {
                                    throw new RuntimeException(
                                        'Could not save the new hotel picture.'
                                    );
                                }

                                $imageMoved = true;
                            }

                            $pdo->commit();

                            // Remove old picture formats after successful update.
                            if ($imageMoved) {

                                foreach (getHotelImages($uploadDirectory, $hotelId) as $image) {

                                    if ($image !== $newImage && is_file($image)) {
                                        unlink($image);
                                    }
                                }
                            }

                            header('Location: hotels.php?updated=1');
                            exit;

                        } catch (Throwable $e) {

                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }

                            if ($temporaryFile && is_file($temporaryFile)) {
                                unlink($temporaryFile);
                            }

                            $error = 'Unable to update the hotel. Please try again.';
                        }
                    }

                    if ($temporaryFile && is_file($temporaryFile)) {
                        unlink($temporaryFile);
                    }

                } else {

                    $error = 'Invalid action.';
                }
            }
        }
    }
}


// GET ALL HOTELS
$stmt = $pdo->query(
    "SELECT hotel_id, name, location, rating
     FROM hotels
     ORDER BY hotel_id DESC"
);

$hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Hotels';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="manager-guests-page">

    <div class="manager-guests-container">

        <!-- Page Heading -->
        <section class="manager-guests-heading">

            <div>
                <h1>Manage Hotels</h1>

                <p>
                    View, update and delete hotels registered in the system.
                </p>
            </div>

            <a href="dashboard.php" class="guests-back-btn">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Dashboard
            </a>

        </section>


        <!-- Messages -->
        <?php if (isset($_GET['updated'])): ?>

            <div class="feedback-alert feedback-alert-success">
                Hotel updated successfully!
            </div>

        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>

            <div class="feedback-alert feedback-alert-success">
                Hotel and all its related feedback have been deleted successfully!
            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="feedback-alert feedback-alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>


        <!-- Hotel Summary -->
        <div class="guests-summary">

            <strong>Total Hotels:</strong>
            <?= count($hotels) ?>

        </div>


        <!-- Hotels Table -->
        <?php if (!empty($hotels)): ?>

            <div class="guests-table-wrapper">

                <table class="guests-table">

                    <thead>
                        <tr>
                            <th>Hotel ID</th>
                            <th>Hotel Name</th>
                            <th>Location</th>
                            <th>Rating</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($hotels as $hotel): ?>

                            <?php
                            $hotelId = (int) $hotel['hotel_id'];
                            ?>

                            <tr>

                                <td>
                                    <?= $hotelId ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($hotel['name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($hotel['location'], ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= number_format((float) $hotel['rating'], 1) ?> / 5
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="guest-edit-btn"
                                        onclick="document.getElementById('editHotel<?= $hotelId ?>').showModal();"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                        Edit
                                    </button>

                                    <form
                                        method="POST"
                                        action="hotels.php"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this hotel and ALL its guest feedback and management responses? This action cannot be undone.');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="hotel_id"
                                            value="<?= $hotelId ?>"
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

                                </td>

                            </tr>


                            <!-- EDIT HOTEL DIALOG -->
                            <dialog id="editHotel<?= $hotelId ?>" class="hotel-edit-dialog">

                                <div class="hotel-dialog-header">

                                    <h2>Update Hotel</h2>

                                    <button
                                        type="button"
                                        class="hotel-dialog-close"
                                        onclick="document.getElementById('editHotel<?= $hotelId ?>').close();"
                                    >
                                        &times;
                                    </button>

                                </div>

                                <form
                                    method="POST"
                                    action="hotels.php"
                                    enctype="multipart/form-data"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="hotel_id"
                                        value="<?= $hotelId ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update"
                                    >

                                    <div class="guest-form-group">

                                        <label>Hotel Name</label>

                                        <input
                                            type="text"
                                            name="name"
                                            value="<?= htmlspecialchars($hotel['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            required
                                        >

                                    </div>

                                    <div class="guest-form-group">

                                        <label>Hotel Location</label>

                                        <input
                                            type="text"
                                            name="location"
                                            value="<?= htmlspecialchars($hotel['location'], ENT_QUOTES, 'UTF-8') ?>"
                                            required
                                        >

                                    </div>

                                    <div class="guest-form-group">

                                        <label>Change Hotel Picture (Optional)</label>

                                        <input
                                            type="file"
                                            name="hotel_image"
                                            accept=".jpg,.jpeg,.png,.webp"
                                        >

                                        <small>
                                            JPG, PNG or WEBP. Maximum size: 5 MB.
                                            Leave empty to keep the current picture.
                                        </small>

                                    </div>

                                    <div class="hotel-dialog-actions">

                                        <button
                                            type="button"
                                            class="hotel-cancel-btn"
                                            onclick="document.getElementById('editHotel<?= $hotelId ?>').close();"
                                        >
                                            Cancel
                                        </button>

                                        <button
                                            type="submit"
                                            class="hotel-save-btn"
                                        >
                                            Save Changes
                                        </button>

                                    </div>

                                </form>

                            </dialog>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="no-guests">
                <i class="fa-solid fa-hotel"></i>

                <h3>No Hotels Found</h3>

                <p>There are currently no hotels registered in the system.</p>

                <a href="add-hotel.php" class="manager-card-link">
                    Add New Hotel
                </a>
            </div>

        <?php endif; ?>

        <p style="margin-top: 25px;">
            <a href="add-hotel.php" class="manager-card-link">
                <i class="fa-solid fa-plus"></i>
                Add New Hotel
            </a>
        </p>

    </div>

</main>

<style>
.hotel-edit-dialog {
    width: 90%;
    max-width: 520px;
    border: none;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 10px 35px rgba(0,0,0,0.2);
}

.hotel-edit-dialog::backdrop {
    background: rgba(0,0,0,0.55);
}

.hotel-dialog-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.hotel-dialog-header h2 {
    color: #17324d;
}

.hotel-dialog-close {
    border: none;
    background: none;
    font-size: 30px;
    cursor: pointer;
    color: #555;
}

.hotel-edit-dialog .guest-form-group {
    margin-bottom: 18px;
}

.hotel-edit-dialog label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #17324d;
}

.hotel-edit-dialog input[type="text"],
.hotel-edit-dialog input[type="file"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #d5dce5;
    border-radius: 6px;
    box-sizing: border-box;
}

.hotel-edit-dialog small {
    display: block;
    margin-top: 7px;
    color: #687789;
    line-height: 1.5;
}

.hotel-dialog-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 25px;
}

.hotel-cancel-btn,
.hotel-save-btn {
    padding: 11px 18px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
}

.hotel-cancel-btn {
    background: #e5e7eb;
    color: #333;
}

.hotel-save-btn {
    background: #17324d;
    color: white;
}

.hotel-save-btn:hover {
    background: #285477;
}

.guest-edit-btn,
.guest-delete-btn {
    border: none;
    padding: 9px 12px;
    border-radius: 5px;
    cursor: pointer;
    margin: 3px;
    font-weight: bold;
}

.guest-edit-btn {
    background: #e4edf5;
    color: #17324d;
}

.guest-delete-btn {
    background: #ffe5e5;
    color: #bd3333;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
