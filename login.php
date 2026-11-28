<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Redirect if already logged in
redirect_if_logged_in();

$errors = [];
$email = '';

// Generate CSRF token
$csrf_token = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Get and sanitize input
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate email
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Validate password
        if (empty($password)) {
            $errors[] = 'Password is required.';
        }

        // If no validation errors, check database
        if (empty($errors) && $mysqli !== false) {
            $stmt = $mysqli->prepare('SELECT id, name, password, role FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($user = $result->fetch_assoc()) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Login successful
                    login_user($user['id'], $user['name'], $user['role']);
                    header('Location: /charity_portal/index.php');
                    exit;
                }
            }

            // Generic error message (don't reveal whether email or password was wrong)
            $errors[] = 'Invalid email or password.';
            $stmt->close();
        } elseif (empty($errors)) {
            $errors[] = 'Unable to process login at this time. Please try again later.';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section">
        <div class="auth-container">
            <h1>Welcome Back</h1>
            <p class="auth-subtitle">Login to your account</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo esc($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="/charity_portal/login.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo esc($email); ?>" required autocomplete="email" placeholder="john@example.com">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Login</button>
            </form>

            <p class="auth-link">
                Don't have an account? <a href="/charity_portal/register.php">Register</a>
            </p>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>