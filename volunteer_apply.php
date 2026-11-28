<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Require authentication
require_auth();

$errors = [];
$success = false;
$phone = '';
$skills = '';
$availability = '';
$motivation = '';
$user_id = current_user_id();

// Check if user already has an application
$existing_application = null;
if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT id, status FROM volunteers WHERE user_id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing_application = $result->fetch_assoc();
    $stmt->close();
}

if ($existing_application) {
    $errors[] = 'You have already submitted a volunteer application. Current status: ' . ucfirst($existing_application['status']) . '.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Get and sanitize input
        $phone = trim($_POST['phone'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $availability = trim($_POST['availability'] ?? '');
        $motivation = trim($_POST['motivation'] ?? '');

        // Validate phone
        if (empty($phone)) {
            $errors[] = 'Phone number is required.';
        } elseif (!preg_match('/^[\+]?[0-9\s\-\(\)]{7,20}$/', $phone)) {
            $errors[] = 'Invalid phone number format.';
        }

        // Validate skills
        if (empty($skills)) {
            $errors[] = 'Skills / Interests is required.';
        } elseif (strlen($skills) > 2000) {
            $errors[] = 'Skills / Interests cannot exceed 2000 characters.';
        }

        // Validate availability
        if (empty($availability)) {
            $errors[] = 'Availability is required.';
        } elseif (strlen($availability) > 2000) {
            $errors[] = 'Availability cannot exceed 2000 characters.';
        }

        // Validate motivation
        if (empty($motivation)) {
            $errors[] = 'Motivation is required.';
        } elseif (strlen($motivation) > 5000) {
            $errors[] = 'Motivation cannot exceed 5000 characters.';
        }

        // If no validation errors, insert application
        if (empty($errors) && $mysqli !== false) {
            $stmt = $mysqli->prepare('INSERT INTO volunteers (user_id, phone, skills, availability, motivation) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('issss', $user_id, $phone, $skills, $availability, $motivation);

            if ($stmt->execute()) {
                $success = true;
                // Clear form data
                $phone = '';
                $skills = '';
                $availability = '';
                $motivation = '';
            } else {
                if ($mysqli->errno === 1062) { // Duplicate entry
                    $errors[] = 'You have already submitted a volunteer application.';
                } else {
                    $errors[] = 'Failed to submit application. Please try again.';
                }
            }
            $stmt->close();
        } elseif (empty($errors)) {
            $errors[] = 'Unable to process request at this time. Please try again later.';
        }
    }
}

// Redirect on success (PRG pattern)
if ($success) {
    header('Location: /charity_portal/volunteer_applications.php?success=1');
    exit;
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 700px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 0.5rem;">Volunteer Application</h1>
        <p style="text-align: center; color: #666; margin-bottom: 2rem;">Join us in making a difference</p>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <p>Application submitted successfully! <a href="/charity_portal/volunteer_applications.php">View your applications</a>.</p>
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

            <?php if (empty($errors) || !$existing_application): ?>
                <form method="POST" action="/charity_portal/volunteer_apply.php" class="auth-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">

                    <div class="form-group">
                        <label for="phone">Phone Number <span style="color: var(--warm-orange);">*</span></label>
                        <input type="tel" id="phone" name="phone" value="<?php echo esc($phone); ?>" required maxlength="20" placeholder="+1 (555) 123-4567">
                        <span class="password-hint">Include country code if international</span>
                    </div>

                    <div class="form-group">
                        <label for="skills">Skills / Interests <span style="color: var(--warm-orange);">*</span></label>
                        <textarea id="skills" name="skills" required rows="4" maxlength="2000" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem; font-family: inherit; color: var(--charcoal); background-color: var(--white); resize: vertical;"><?php echo esc($skills); ?></textarea>
                        <span class="password-hint">Describe your skills, certifications, languages, or relevant experience (max 2000 characters)</span>
                    </div>

                    <div class="form-group">
                        <label for="availability">Availability <span style="color: var(--warm-orange);">*</span></label>
                        <textarea id="availability" name="availability" required rows="4" maxlength="2000" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem; font-family: inherit; color: var(--charcoal); background-color: var(--white); resize: vertical;"><?php echo esc($availability); ?></textarea>
                        <span class="password-hint">When are you available? (e.g., Weekdays 9am-5pm, Weekends, Remote only, etc.)</span>
                    </div>

                    <div class="form-group">
                        <label for="motivation">Motivation <span style="color: var(--warm-orange);">*</span></label>
                        <textarea id="motivation" name="motivation" required rows="5" maxlength="5000" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem; font-family: inherit; color: var(--charcoal); background-color: var(--white); resize: vertical;"><?php echo esc($motivation); ?></textarea>
                        <span class="password-hint">Why do you want to volunteer with us? (max 5000 characters)</span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">Submit Application</button>
                </form>

                <p class="auth-link" style="margin-top: 1.5rem; text-align: center;">
                    <a href="/charity_portal/causes.php">← Back to Causes</a>
                </p>
            <?php else: ?>
                <div class="alert alert-success" style="text-align: center;">
                    <p>You already have a volunteer application. <a href="/charity_portal/volunteer_applications.php">View your applications</a>.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>