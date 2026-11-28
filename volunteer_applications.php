<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Require authentication
require_auth();

$applications = [];
$error = null;
$user_id = current_user_id();

if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT id, phone, skills, availability, motivation, status, created_at, updated_at FROM volunteers WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $applications[] = $row;
    }
    $stmt->close();
} else {
    $error = 'Unable to load applications at this time. Please try again later.';
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1000px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h1 style="text-align: center; width: 100%; margin-bottom: 0;">My Volunteer Applications</h1>
            <a href="/charity_portal/volunteer_apply.php" class="btn btn-primary">Submit New Application</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($error); ?></p>
            </div>
        <?php elseif (empty($applications)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>You haven't submitted any volunteer applications yet. <a href="/charity_portal/volunteer_apply.php">Submit your first application</a>.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Phone</th>
                            <th>Skills / Interests</th>
                            <th>Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?php echo esc(date('M j, Y g:i A', strtotime($app['created_at']))); ?></td>
                                <td>
                                    <span class="status-badge <?php echo esc($app['status']); ?>">
                                        <?php echo esc(ucfirst($app['status'])); ?>
                                    </span>
                                    <?php if ($app['updated_at'] !== $app['created_at']): ?>
                                        <br><small style="color: #666;">Updated: <?php echo esc(date('M j, Y', strtotime($app['updated_at']))); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc($app['phone']); ?></td>
                                <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo esc($app['skills']); ?></td>
                                <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo esc($app['availability']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>