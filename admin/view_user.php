<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

session_start_secure();
require_admin();

$errors = [];
$user = null;
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    $errors[] = 'Invalid user ID.';
} else {
    if ($mysqli !== false) {
        // Fetch user
        $stmt = $mysqli->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $errors[] = 'User not found.';
        }
    } else {
        $errors[] = 'Unable to load user at this time. Please try again later.';
    }
}

// Count donations and volunteer applications
$donation_count = 0;
$volunteer_status = 'No application';

if ($user && $mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM donations WHERE user_id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $donation_count = (int) $result->fetch_row()[0];
    $stmt->close();

    $stmt = $mysqli->prepare('SELECT status FROM volunteers WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $vol_app = $result->fetch_assoc();
    if ($vol_app) {
        $volunteer_status = ucfirst($vol_app['status']);
    }
    $stmt->close();
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 800px; margin: 0 auto;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <p><?php echo esc($errors[0]); ?></p>
                <p><a href="/charity_portal/admin/users.php" class="btn btn-secondary">← Back to Users</a></p>
            </div>
        <?php else: ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                <h1>User Details</h1>
                <div>
                    <a href="/charity_portal/admin/edit_user.php?id=<?php echo esc($user['id']); ?>" class="btn btn-secondary btn-sm" style="margin-right: 0.5rem;">Edit</a>
                    <a href="/charity_portal/admin/users.php" class="btn btn-secondary btn-sm">← Back to List</a>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Profile Information</h3>
                    <div style="margin-bottom: 0.75rem;">
                        <strong>ID:</strong> <?php echo esc($user['id']); ?>
                    </div>
                    <div style="margin-bottom: 0.75rem;">
                        <strong>Name:</strong> <?php echo esc($user['name']); ?>
                    </div>
                    <div style="margin-bottom: 0.75rem;">
                        <strong>Email:</strong> <?php echo esc($user['email']); ?>
                    </div>
                    <div style="margin-bottom: 0.75rem;">
                        <strong>Role:</strong>
                        <span class="status-badge <?php echo esc($user['role']); ?>">
                            <?php echo esc(ucfirst($user['role'])); ?>
                        </span>
                    </div>
                    <div>
                        <strong>Member since:</strong> <?php echo esc(date('M j, Y', strtotime($user['created_at']))); ?>
                    </div>
                </div>

                <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <h3 style="color: var(--forest-green); margin-bottom: 1rem;">Activity Summary</h3>
                    <div style="margin-bottom: 0.75rem;">
                        <strong>Donations: </strong>
                        <span><?php echo esc($donation_count); ?></span>
                    </div>
                    <div style="margin-bottom: 0.75rem;">
                        <strong>Volunteer Application: </strong>
                        <span><?php echo esc($volunteer_status); ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/footer.php'; ?>