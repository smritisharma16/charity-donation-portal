<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Start secure session before any session access
session_start_secure();

// Require admin access
require_admin();

$errors = [];
$success = false;
$application = null;
$app_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Validate application ID
if ($app_id <= 0) {
    $errors[] = 'Invalid application ID.';
} else {
    // Fetch the application
    if ($mysqli !== false) {
        $stmt = $mysqli->prepare('SELECT v.id, v.user_id, v.phone, v.skills, v.availability, v.motivation, v.status, v.created_at, v.updated_at, u.name as applicant_name, u.email as applicant_email
                                  FROM volunteers v
                                  JOIN users u ON v.user_id = u.id
                                  WHERE v.id = ?');
        $stmt->bind_param('i', $app_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $application = $result->fetch_assoc();
        $stmt->close();

        if (!$application) {
            $errors[] = 'Application not found.';
        }
    } else {
        $errors[] = 'Unable to load application at this time. Please try again later.';
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors) && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $new_status = $_POST['status'] ?? '';
        if (!in_array($new_status, ['pending', 'approved', 'rejected'])) {
            $errors[] = 'Invalid status.';
        } else {
            if ($mysqli !== false) {
                $stmt = $mysqli->prepare('UPDATE volunteers SET status = ? WHERE id = ?');
                $stmt->bind_param('si', $new_status, $app_id);

                if ($stmt->execute()) {
                    $success = true;
                    $application['status'] = $new_status;
                } else {
                    $errors[] = 'Failed to update status. Please try again.';
                }
                $stmt->close();
            } else {
                $errors[] = 'Unable to process request at this time. Please try again later.';
            }
        }
    }
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors) && isset($_POST['action']) && $_POST['action'] === 'delete') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        if ($mysqli !== false) {
            $stmt = $mysqli->prepare('DELETE FROM volunteers WHERE id = ?');
            $stmt->bind_param('i', $app_id);

            if ($stmt->execute()) {
                header('Location: /charity_portal/admin/volunteers.php?deleted=1');
                exit;
            } else {
                $errors[] = 'Failed to delete application. Please try again.';
            }
            $stmt->close();
        } else {
            $errors[] = 'Unable to process request at this time. Please try again later.';
        }
    }
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 900px; margin: 0 auto;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo esc($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p><a href="/charity_portal/admin/volunteers.php" class="btn btn-secondary">Back to Applications</a></p>
            </div>
        <?php elseif ($application): ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <p>Status updated successfully! <a href="/charity_portal/admin/volunteers.php">Back to Applications</a>.</p>
                </div>
            <?php endif; ?>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                <h1>Application #<?php echo esc($application['id']); ?></h1>
                <a href="/charity_portal/admin/volunteers.php" class="btn btn-secondary">← Back to List</a>
            </div>

            <!-- Applicant Info -->
            <div style="background: var(--ivory); padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; border-left: 4px solid var(--forest-green);">
                <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Applicant Information</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div><strong>Name:</strong> <?php echo esc($application['applicant_name']); ?></div>
                    <div><strong>Email:</strong> <?php echo esc($application['applicant_email']); ?></div>
                    <div><strong>Phone:</strong> <?php echo esc($application['phone']); ?></div>
                    <div><strong>Submitted:</strong> <?php echo esc(date('M j, Y g:i A', strtotime($application['created_at']))); ?></div>
                    <?php if ($application['updated_at'] !== $application['created_at']): ?>
                        <div><strong>Last Updated:</strong> <?php echo esc(date('M j, Y g:i A', strtotime($application['updated_at']))); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Application Details -->
            <div style="margin-bottom: 2rem;">
                <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Skills / Interests</h3>
                <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; border: 1px solid #eee; white-space: pre-wrap;"><?php echo esc($application['skills']); ?></div>
            </div>

            <div style="margin-bottom: 2rem;">
                <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Availability</h3>
                <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; border: 1px solid #eee; white-space: pre-wrap;"><?php echo esc($application['availability']); ?></div>
            </div>

            <div style="margin-bottom: 2rem;">
                <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Motivation</h3>
                <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; border: 1px solid #eee; white-space: pre-wrap;"><?php echo esc($application['motivation']); ?></div>
            </div>

            <!-- Status Update -->
            <div style="background: var(--ivory); padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; border-left: 4px solid var(--warm-orange);">
                <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Update Status</h3>
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <span style="font-weight: 600;">Current Status:</span>
                    <span class="status-badge <?php echo esc($application['status']); ?>" style="font-size: 1rem; padding: 0.5rem 1rem;">
                        <?php echo esc(ucfirst($application['status'])); ?>
                    </span>
                    <form method="POST" action="/charity_portal/admin/volunteer_detail.php?id=<?php echo esc($app_id); ?>" style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">
                        <input type="hidden" name="action" value="update_status">
                        <select name="status" style="padding: 0.5rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem; font-family: inherit;">
                            <option value="pending" <?php echo $application['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $application['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $application['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </form>
                </div>
            </div>

            <!-- Delete Application -->
            <div style="background: #fff0f0; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #c62828;">
                <h3 style="color: #c62828; margin-bottom: 1rem;">Delete Application</h3>
                <p style="color: #666; margin-bottom: 1rem;">This action cannot be undone. The application will be permanently removed.</p>
                <form method="POST" action="/charity_portal/admin/volunteer_detail.php?id=<?php echo esc($app_id); ?>" onsubmit="return confirm('Are you sure you want to permanently delete this application?');" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-sm" style="background: #c62828; border-color: #c62828;">Delete Application</button>
                </form>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/footer.php'; ?>