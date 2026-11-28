<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Start secure session before any session access
session_start_secure();

// Require admin access
require_admin();

$causes = [];
$error = null;

if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT id, title, description, target_amount, image, status, created_at, updated_at FROM causes ORDER BY created_at DESC');
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $causes[] = $row;
    }
    $stmt->close();
} else {
    $error = 'Unable to load causes at this time. Please try again later.';
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1100px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h1>Admin - Cause Management</h1>
            <a href="/charity_portal/admin/add_cause.php" class="btn btn-primary">Add New Cause</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($error); ?></p>
            </div>
        <?php elseif (empty($causes)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>No causes found. <a href="/charity_portal/admin/add_cause.php">Add your first cause</a>.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; background: var(--white); border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                    <thead>
                        <tr style="background: var(--forest-green); color: var(--white);">
                            <th style="padding: 1rem; text-align: left;">ID</th>
                            <th style="padding: 1rem; text-align: left;">Title</th>
                            <th style="padding: 1rem; text-align: left;">Description</th>
                            <th style="padding: 1rem; text-align: left;">Target Amount</th>
                            <th style="padding: 1rem; text-align: left;">Image</th>
                            <th style="padding: 1rem; text-align: left;">Status</th>
                            <th style="padding: 1rem; text-align: left;">Created</th>
                            <th style="padding: 1rem; text-align: left;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($causes as $cause): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 1rem;"><?php echo esc($cause['id']); ?></td>
                                <td style="padding: 1rem; font-weight: 600;"><?php echo esc($cause['title']); ?></td>
                                <td style="padding: 1rem; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo esc($cause['description']); ?></td>
                                <td style="padding: 1rem;">$<?php echo number_format($cause['target_amount'], 2); ?></td>
                                <td style="padding: 1rem;">
                                    <?php if (!empty($cause['image'])): ?>
                                        <img src="<?php echo esc($cause['image']); ?>" alt="" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                                    <?php else: ?>
                                        <span style="color: #999;">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 1rem;">
                                    <span style="padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.85rem; font-weight: 600;
                                        <?php echo $cause['status'] === 'active' ? 'background: #e8f5e9; color: #2e7d32;' : 'background: #fff0f0; color: #c62828;'; ?>">
                                        <?php echo esc(ucfirst($cause['status'])); ?>
                                    </span>
                                </td>
                                <td style="padding: 1rem;"><?php echo esc(date('M j, Y', strtotime($cause['created_at']))); ?></td>
                                <td style="padding: 1rem;">
                                    <a href="/charity_portal/admin/edit_cause.php?id=<?php echo esc($cause['id']); ?>" class="btn btn-secondary btn-sm" style="margin-right: 0.5rem;">Edit</a>
                                    <form action="/charity_portal/admin/delete_cause.php" method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?php echo esc($cause['id']); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">
                                        <button type="submit" class="btn btn-primary btn-sm" style="background: #c62828; border-color: #c62828;" onclick="return confirm('Are you sure you want to delete this cause?');">Delete</button>
                                    </form>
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