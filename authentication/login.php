<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/queries.php';

$error = '';
$popupMessage = '';

// Messages for popup
if (isset($_GET['logged_out'])) {
    $popupMessage = 'You have been logged out successfully.';
}

if (isset($_GET['session_expired'])) {
    $popupMessage = 'You must login first to access the dashboard.';
}

// Redirect already logged-in users
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    }

    if ($_SESSION['role'] === 'manager') {
        header('Location: ../manager/dashboard.php');
        exit;
    }
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($token)) {
        $error = 'Invalid request. Please refresh the page.';

    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';

    } else {
        try {
            $pdo = db();
            $user = getUserByEmail($pdo, $email);

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email or password.';

            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                if ($user['role'] === 'admin') {
                    header('Location: ../admin/dashboard.php');
                    exit;
                }

                if ($user['role'] === 'manager') {
                    header('Location: ../manager/dashboard.php');
                    exit;
                }

                $error = 'Unauthorized account role.';
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'A database error occurred. Please try again.';
        }
    }
}

$pageTitle = 'Staff Login';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- JavaScript Popup Message -->
<?php if ($popupMessage !== ''): ?>
<script>
    alert(<?= json_encode($popupMessage) ?>);
</script>
<?php endif; ?>

<main class="login-container">
    <div class="login-box">

        <h2>Staff Login</h2>
        <p>Login to access the Hotel Feedback System.</p>

        <?php if ($error !== ''): ?>
            <p class="error-message">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(csrfToken()) ?>">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required>
            </div>

            <button type="submit">Login</button>

        </form>

        <p class="account-message">
            Don't have a manager account?
            <a href="register.php">Create Manager Account</a>
        </p>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
