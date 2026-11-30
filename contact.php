<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

session_start_secure();

$errors = [];
$success = false;
$name = '';
$email = '';
$subject = '';
$message = '';
$csrf_token = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name)) $errors[] = 'Name is required.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (empty($subject)) $errors[] = 'Subject is required.';
        if (empty($message)) $errors[] = 'Message is required.';

        if (empty($errors) && $mysqli !== false) {
            $stmt = $mysqli->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $name, $email, $subject, $message);
            if ($stmt->execute()) {
                $success = true;
                $name = $email = $subject = $message = '';
            } else {
                $errors[] = 'Submission failed. Please try again later.';
            }
            $stmt->close();
        }
    }
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="max-width: 600px; margin: 0 auto;">
        <h1>Contact Us</h1>
        <p>If you have any questions or feedback, please reach out to us using the form below.</p>

        <?php if ($success): ?>
            <div class="alert alert-success">Message received successfully! We will review your inquiry shortly.</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul><?php foreach ($errors as $error): ?><li><?php echo esc($error); ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="/charity_portal/contact.php" class="auth-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo esc($csrf_token); ?>">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?php echo esc($name); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo esc($email); ?>" required>
            </div>
            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" value="<?php echo esc($subject); ?>" required>
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" required rows="5" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #ddd; border-radius: 4px;"><?php echo esc($message); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Send Message</button>
        </form>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
