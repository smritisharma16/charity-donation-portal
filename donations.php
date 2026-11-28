<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Require authentication
require_auth();

$donations = [];
$error = null;
$user_id = current_user_id();

if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT id, cause_id, cause_title, amount, created_at FROM donations WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->bind_param('i', $user_id);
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
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1000px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 2rem;">My Donations</h1>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($error); ?></p>
            </div>
        <?php elseif (empty($donations)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>You haven't made any donations yet. <a href="/charity_portal/causes.php">Browse causes</a> to get started.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Cause</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donations as $donation): ?>
                            <tr>
                                <td><?php echo esc(date('M j, Y g:i A', strtotime($donation['created_at']))); ?></td>
                                <td style="font-weight: 600;"><?php echo esc($donation['cause_title']); ?></td>
                                <td style="color: var(--forest-green); font-weight: 600;">$<?php echo number_format($donation['amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge simulated">Simulated</span>
                                </td>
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

<?php include 'includes/footer.php'; ?>