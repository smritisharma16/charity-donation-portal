<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Redirect if already logged in
redirect_if_logged_in();

$errors = [];
$success = false;
$name = '';
$email = '';

// Generate CSRF token
$csrf_token = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Get and sanitize input
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validate name
        if (empty($name)) {
            $errors[] = 'Full name is required.';
        } elseif (strlen($name) < 2) {
            $errors[] = 'Full name must be at least 2 characters.';
        } elseif (strlen($name) > 100) {
            $errors[] = 'Full name cannot exceed 100 characters.';
        }

        // Validate email
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 190) {
            $errors[] = 'Email cannot exceed 190 characters.';
        }

        // Validate password
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif (strlen($password) > 72) {
            $errors[] = 'Password cannot exceed 72 characters.';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number.';
        }

        // Validate confirm password
        if (empty($confirm_password)) {
            $errors[] = 'Please confirm your password.';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        // If no validation errors, check database
        if (empty($errors) && $mysqli !== false) {
            // Check if email already exists
            $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $errors[] = 'An account with this email already exists.';
            }
            $stmt->close();

            // Insert new user
            if (empty($errors)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $mysqli->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, \'user\')');
                $stmt->bind_param('sss', $name, $email, $password_hash);

                if ($stmt->execute()) {
                    $success = true;
                    // Clear form data
                    $name = '';
                    $email = '';
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
                $stmt->close();
            }
        } elseif (empty($errors)) {
            $errors[] = 'Unable to process registration at this time. Please try again later.';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section">
        <div class="auth-container">
            <h1>Create Account</h1>
            <p class="auth-subtitle">Join us in making a difference</p>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <p>Registration successful! <a href="/charity_portal/login.php">Login here</a> to continue.</p>
                </div>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo esc($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/charity_portal/register.php" class="auth-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">

                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" value="<?php echo esc($name); ?>" required autocomplete="name" placeholder="John Doe">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo esc($email); ?>" required autocomplete="email" placeholder="john@example.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Create a password">
                        <span class="password-hint">Must be at least 8 characters with uppercase, lowercase, and number</span>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password" placeholder="Confirm your password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">Register</button>
                </form>

                <p class="auth-link">
                    Already have an account? <a href="/charity_portal/login.php">Login</a>
                </p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>