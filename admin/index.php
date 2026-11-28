<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

session_start_secure();
require_admin();

$stats = [];

if ($mysqli !== false) {
    // Registered users (role='user')
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM users WHERE role = \'user\'');
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['registered_users'] = (int) $result->fetch_row()[0];
    $stmt->close();

    // Administrators (role='admin')
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM users WHERE role = \'admin\'');
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['administrators'] = (int) $result->fetch_row()[0];
    $stmt->close();

    // Active causes
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM causes WHERE status = \'active\'');
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['active_causes'] = (int) $result->fetch_row()[0];
    $stmt->close();

    // Recorded donations (all records, simulated/test)
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM donations');
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['donations'] = (int) $result->fetch_row()[0];
    $stmt->close();

    // Pending volunteer applications
    $stmt = $mysqli->prepare('SELECT COUNT(*) FROM volunteers WHERE status = \'pending\'');
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['pending_applications'] = (int) $result->fetch_row()[0];
    $stmt->close();
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1100px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 1rem;">Admin Dashboard</h1>
        <p style="text-align: center; color: #666; margin-bottom: 2rem;">Charity Portal Administration</p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
            <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; color: var(--forest-green);"><?php echo esc($stats['registered_users'] ?? 0); ?></div>
                <div style="color: #666; font-size: 0.9rem;">Registered Users</div>
                <p style="margin-top: 0.5rem;"><a href="/charity_portal/admin/users.php" class="btn btn-secondary btn-sm">Manage Users</a></p>
            </div>

            <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; color: var(--forest-green);"><?php echo esc($stats['administrators'] ?? 0); ?></div>
                <div style="color: #666; font-size: 0.9rem;">Administrators</div>
            </div>

            <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; color: var(--forest-green);"><?php echo esc($stats['active_causes'] ?? 0); ?></div>
                <div style="color: #666; font-size: 0.9rem;">Active Causes</div>
                <p style="margin-top: 0.5rem;"><a href="/charity_portal/admin/causes.php" class="btn btn-secondary btn-sm">Manage Causes</a></p>
            </div>

            <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; color: var(--forest-green);"><?php echo esc($stats['donations'] ?? 0); ?></div>
                <div style="color: #666; font-size: 0.9rem;">Recorded Donations<br><small style="font-size: 0.8rem; color: #888;">(simulated)</small></div>
                <p style="margin-top: 0.5rem;"><a href="/charity_portal/admin/donations.php" class="btn btn-secondary btn-sm">View Donations</a></p>
            </div>

            <div style="background: var(--white); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                <div style="font-size: 2rem; font-weight: 700; color: var(--forest-green);"><?php echo esc($stats['pending_applications'] ?? 0); ?></div>
                <div style="color: #666; font-size: 0.9rem;">Pending Applications</div>
                <p style="margin-top: 0.5rem;"><a href="/charity_portal/admin/volunteers.php" class="btn btn-secondary btn-sm">View Applications</a></p>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>