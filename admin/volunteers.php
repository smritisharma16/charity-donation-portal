<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Start secure session before any session access
session_start_secure();

// Require admin access
require_admin();

$applications = [];
$error = null;

if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT v.id, v.user_id, v.phone, v.skills, v.availability, v.motivation, v.status, v.created_at, v.updated_at, u.name as applicant_name, u.email as applicant_email
                              FROM volunteers v
                              JOIN users u ON v.user_id = u.id
                              ORDER BY v.created_at DESC');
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
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1200px; margin: 0 auto;">
        <h1>Admin - Volunteer Applications</h1>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($error); ?></p>
            </div>
        <?php elseif (empty($applications)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>No volunteer applications submitted yet.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Applicant</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><?php echo esc($app['id']); ?></td>
                                <td><?php echo esc(date('M j, Y g:i A', strtotime($app['created_at']))); ?></td>
                                <td>
                                    <strong><?php echo esc($app['applicant_name']); ?></strong><br>
                                    <small style="color: #666;"><?php echo esc($app['applicant_email']); ?></small>
                                </td>
                                <td><?php echo esc($app['phone']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo esc($app['status']); ?>">
                                        <?php echo esc(ucfirst($app['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/charity_portal/admin/volunteer_detail.php?id=<?php echo esc($app['id']); ?>" class="btn btn-secondary btn-sm">View / Update</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/footer.php'; ?>