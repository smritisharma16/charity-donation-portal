<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Require authentication
require_auth();

$errors = [];
$donation = null;
$donation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = current_user_id();
$is_admin = is_admin();

// Validate donation ID
if ($donation_id <= 0) {
    $errors[] = 'Invalid receipt ID.';
} else {
    // Fetch the donation with ownership check
    if ($mysqli !== false) {
        $sql = 'SELECT d.id, d.user_id, d.cause_id, d.cause_title, d.amount, d.status, d.created_at, u.name as donor_name
                FROM donations d
                JOIN users u ON d.user_id = u.id
                WHERE d.id = ?';
        if (!$is_admin) {
            $sql .= ' AND d.user_id = ?';
        }
        $stmt = $mysqli->prepare($sql);
        if ($is_admin) {
            $stmt->bind_param('i', $donation_id);
        } else {
            $stmt->bind_param('ii', $donation_id, $user_id);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $donation = $result->fetch_assoc();
        $stmt->close();

        if (!$donation) {
            $errors[] = 'Receipt not found or you do not have permission to view it.';
        }
    } else {
        $errors[] = 'Unable to load receipt at this time. Please try again later.';
    }
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section" style="max-width: 700px; margin: 0 auto;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="text-align: center;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo esc($error); ?></p>
                <?php endforeach; ?>
                <p><a href="/charity_portal/donations.php" class="btn btn-secondary">Back to My Donations</a></p>
            </div>
        <?php else: ?>
            <article class="receipt" id="receipt-content" style="background: var(--white); padding: 3rem; border-radius: 12px; box-shadow: 0 2px 20px rgba(0,0,0,0.08);">
                <!-- Header -->
                <header style="text-align: center; border-bottom: 2px solid var(--forest-green); padding-bottom: 2rem; margin-bottom: 2rem;">
                    <div style="display: inline-block; background: var(--forest-green); color: var(--white); padding: 0.5rem 1.5rem; border-radius: 4px; font-weight: 700; font-size: 1.5rem; letter-spacing: 0.1em; margin-bottom: 1rem;">
                        Charity Portal
                    </div>
                    <h1 style="color: var(--charcoal); font-size: 2rem; margin-bottom: 0.5rem;">Donation Receipt</h1>
                    <p style="color: var(--warm-orange); font-weight: 600; font-size: 1.1rem;">Simulated Test Donation — No Money Was Transferred</p>
                </header>

                <!-- Receipt Details -->
                <div style="margin-bottom: 2rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div><strong>Receipt #:</strong> <?php echo esc('CP-' . str_pad($donation['id'], 6, '0', STR_PAD_LEFT)); ?></div>
                        <div style="text-align: right;"><strong>Date:</strong> <?php echo esc(date('F j, Y \a\t g:i A', strtotime($donation['created_at']))); ?></div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div><strong>Donor:</strong> <?php echo esc($donation['donor_name']); ?></div>
                        <div style="text-align: right;"><strong>Status:</strong> <span class="status-badge simulated">Simulated</span></div>
                    </div>
                </div>

                <!-- Cause Info -->
                <div style="background: var(--ivory); border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem; border-left: 4px solid var(--forest-green);">
                    <h3 style="color: var(--forest-green); margin-bottom: 0.5rem;">Cause Supported</h3>
                    <p style="font-weight: 600; font-size: 1.2rem; color: var(--charcoal); margin-bottom: 0.5rem;"><?php echo esc($donation['cause_title']); ?></p>
                    <?php if ($donation['cause_id']): ?>
                        <p style="color: #666; font-size: 0.9rem;">Cause ID: <?php echo esc($donation['cause_id']); ?></p>
                    <?php else: ?>
                        <p style="color: #666; font-size: 0.9rem;">(This cause has been removed, but your donation record is preserved.)</p>
                    <?php endif; ?>
                </div>

                <!-- Amount -->
                <div style="text-align: center; background: var(--forest-green); color: var(--white); padding: 2rem; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="font-size: 1rem; opacity: 0.9; margin-bottom: 0.5rem;">Donation Amount</p>
                    <p style="font-size: 3rem; font-weight: 700;">$<?php echo number_format($donation['amount'], 2); ?></p>
                </div>

                <!-- Disclaimer -->
                <div style="background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem; text-align: center;">
                    <p style="color: #e65100; font-weight: 600; margin: 0;">⚠ This is a simulated test donation for demonstration purposes only.</p>
                    <p style="color: #e65100; margin: 0.5rem 0 0 0;">No money was transferred. No real payment was processed.</p>
                </div>

                <!-- Footer -->
                <footer style="text-align: center; color: #666; font-size: 0.9rem; border-top: 1px solid #eee; padding-top: 1.5rem;">
                    <p>Charity Portal — Empowering Communities Together</p>
                    <p>Generated on <?php echo date('F j, Y \a\t g:i A'); ?></p>
                    <p style="margin-top: 1rem;"><a href="/charity_portal/donations.php" style="color: var(--forest-green);">← Back to My Donations</a></p>
                </footer>
            </article>

            <div style="text-align: center; margin-top: 1.5rem;">
                <button onclick="window.print()" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">
                    Print / Save as PDF
                </button>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
<style>
    /* Print-specific styles for receipt */
    @media print {
        header, nav, footer, .nav-toggle, .btn, .auth-link { display: none !important; }
        body { background: var(--white) !important; }
        main { padding: 0 !important; }
        .section { padding: 0 !important; max-width: 100% !important; }
        .receipt { box-shadow: none !important; border: 1px solid #ddd; padding: 2rem !important; max-width: 100%; }
        .receipt header { border-bottom: 2px solid var(--forest-green) !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .status-badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>