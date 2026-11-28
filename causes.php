<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

$causes = [];
$error = null;

if ($mysqli !== false) {
    $stmt = $mysqli->prepare('SELECT id, title, description, target_amount, image FROM causes WHERE status = \'active\' ORDER BY created_at DESC');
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
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1000px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 2rem;">Our Causes</h1>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($error); ?></p>
            </div>
        <?php elseif (empty($causes)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>No active causes at the moment. Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="causes-grid">
                <?php foreach ($causes as $cause): ?>
                    <article class="cause">
                        <?php if (!empty($cause['image'])): ?>
                            <img src="<?php echo esc($cause['image']); ?>" alt="" style="width: 100%; height: 180px; object-fit: cover; border-radius: 4px; margin-bottom: 1rem;">
                        <?php endif; ?>
                        <h3><?php echo esc($cause['title']); ?></h3>
                        <p><?php echo esc($cause['description']); ?></p>
                        <p style="margin-top: 1rem; font-weight: 600; color: var(--forest-green);">
                            Target: $<?php echo number_format($cause['target_amount'], 2); ?>
                        </p>
                        <div style="margin-top: 1.5rem;">
                            <?php if (is_logged_in()): ?>
                                <a href="/charity_portal/donate.php?cause_id=<?php echo esc($cause['id']); ?>" class="btn btn-primary btn-full">Donate</a>
                            <?php else: ?>
                                <a href="/charity_portal/login.php" class="btn btn-primary btn-full">Login to Donate</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>