<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('manager');

require_once __DIR__ . '/../config/database.php';

$pdo = db();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');

        $upload = $_FILES['hotel_image'] ?? null;

        if ($name === '' || $location === '') {
            $error = 'Please enter the hotel name and location.';
        } elseif (!$upload || $upload['error'] !== UPLOAD_ERR_OK) {
            $error = 'Please select a hotel picture.';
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

                $uploadDirectory = __DIR__ . '/../images/hotels/';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }

                $temporaryFile = $uploadDirectory
                    . 'upload_' . bin2hex(random_bytes(12)) . '.tmp';

                $finalFile = null;

                try {

                    if (!move_uploaded_file(
                        $upload['tmp_name'],
                        $temporaryFile
                    )) {
                        throw new RuntimeException(
                            'Could not upload the picture.'
                        );
                    }

                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare(
                        "INSERT INTO hotels (name, location, rating)
                         VALUES (:name, :location, 0)"
                    );

                    $stmt->execute([
                        ':name' => $name,
                        ':location' => $location
                    ]);

                    $hotelId = (int) $pdo->lastInsertId();

                    $finalFile = $uploadDirectory
                        . 'hotel-' . $hotelId . '.' . $extension;

                    if (!rename($temporaryFile, $finalFile)) {
                        throw new RuntimeException(
                            'Hotel was not saved because the picture could not be stored.'
                        );
                    }

                    $pdo->commit();

                    header('Location: add-hotel.php?added=1');
                    exit;

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if (file_exists($temporaryFile)) {
                        unlink($temporaryFile);
                    }

                    if ($finalFile && file_exists($finalFile)) {
                        unlink($finalFile);
                    }

                    $error = 'Unable to add the hotel. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'Add New Hotel';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="manager-page">

    <section class="manager-section">

        <h2>Add New Hotel</h2>

        <p class="manager-section-description">
            Enter the hotel details and upload its picture.
        </p>

        <?php if (isset($_GET['added'])): ?>
            <div class="guest-success">
                Hotel added successfully!
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="guest-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="manager-card">

            <form
                method="POST"
                action=""
                enctype="multipart/form-data"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrfToken()) ?>"
                >

                <div class="guest-form-group">

                    <label for="name">Hotel Name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter hotel name"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="guest-form-group">

                    <label for="location">Hotel Location</label>

                    <input
                        type="text"
                        id="location"
                        name="location"
                        placeholder="Enter hotel location"
                        value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="guest-form-group">

                    <label for="hotel_image">Hotel Picture</label>

                    <input
                        type="file"
                        id="hotel_image"
                        name="hotel_image"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                    >

                    <small>
                        Accepted formats: JPG, PNG and WEBP.
                        Maximum size: 5 MB.
                    </small>

                </div>

                <button
                    type="submit"
                    class="manager-card-link"
                >
                    Add Hotel
                </button>

            </form>

        </div>

        <p style="margin-top: 20px;">
            <a href="dashboard.php">Back to Dashboard</a>
        </p>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
