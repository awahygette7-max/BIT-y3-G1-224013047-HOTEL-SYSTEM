<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/queries.php';

$error = '';
$success = '';

$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $password === '' || $confirmPassword === '') {

        $error = 'Please fill in all fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 8) {

        $error = 'Password must be at least 8 characters long.';

    } elseif ($password !== $confirmPassword) {

        $error = 'Passwords do not match.';

    } else {

        try {

            $pdo = db();

            // Check whether the email is already registered
            $existingUser = getUserByEmail($pdo, $email);

            if ($existingUser) {

                $error = 'This email is already registered.';

            } else {

                // Create account with manager role
                createManagerAccount($pdo, $username, $email, $password);

                $success = 'Account created successfully! You can now log in.';

                $username = '';
                $email = '';
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = 'Registration failed. Please try again.';
        }
    }
}

$pageTitle = 'Create Manager Account';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="login-container">

    <div class="login-box">

        <h2>Create Manager Account</h2>

        <p>Register to access the hotel feedback system.</p>

        <?php if ($error !== ''): ?>
            <p class="error-message">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <p class="success-message">
                <?= htmlspecialchars($success) ?>
        </p>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    value="<?= htmlspecialchars($username) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create a password (minimum 8 characters)"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm your password"
                    required
                >
            </div>

            <button type="submit">Create Account</button>

        </form>

        <p class="account-message">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
