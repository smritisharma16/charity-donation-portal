<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Start secure session before any session access
session_start_secure();

// Require admin access
require_admin();

$donations = [];
$error = null;

if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT d.id, d.user_id, d.cause_id, d.cause_title, d.amount, d.status, d.created_at, u.name as donor_name, u.email as donor_email
                              FROM donations d
                              JOIN users u ON d.user_id = u.id
                              ORDER BY d.created_at DESC');
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $donations[] = $row;
    }
    $stmt->close();
} else {
    $error = 'Unable to load donations at this time. Please try again later.';
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1200px; margin: 0 auto;">
        <h1>Admin - Donation Records</h1>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($error); ?></p>
            </div>
        <?php elseif (empty($donations)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>No donations recorded yet.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Donor</th>
                            <th>Cause</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><?php echo esc($donation['id']); ?></td>
                                <td><?php echo esc(date('M j, Y g:i A', strtotime($donation['created_at']))); ?></td>
                                <td>
                                    <strong><?php echo esc($donation['donor_name']); ?></strong><br>
                                    <small style="color: #666;"><?php echo esc($donation['donor_email']); ?></small>
                                </td>
                                <td>
                                    <?php echo esc($donation['cause_title']); ?>
                                    <?php if ($donation['cause_id']): ?>
                                        <br><small style="color: #666;">Cause ID: <?php echo esc($donation['cause_id']); ?></small>
                                    <?php else: ?>
                                        <br><small style="color: #999;">(Cause deleted)</small>
                                    <?php endif; ?>
                                </td>
                                <td style="color: var(--forest-green); font-weight: 600;">$<?php echo number_format($donation['amount'], 2); ?></td>
                                <td><span class="status-badge simulated">Simulated</span></td>
                                <td>
                                    <a href="/charity_portal/receipt.php?id=<?php echo esc($donation['id']); ?>" class="btn btn-secondary btn-sm">View Receipt</a>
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