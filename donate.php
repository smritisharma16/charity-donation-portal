<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// Start secure session before any session access
session_start_secure();

// Require authentication
require_auth();

$errors = [];
$success = false;
$donation_id = 0;
$cause = null;
$cause_id = isset($_GET['cause_id']) ? (int)$_GET['cause_id'] : 0;

// Validate cause ID
if ($cause_id <= 0) {
    $errors[] = 'Invalid cause ID.';
} else {
    // Fetch the active cause
    if ($mysqli !== false) {
        $stmt = $mysqli->prepare('SELECT id, title, description, target_amount, image FROM causes WHERE id = ? AND status = \'active\'');
        $stmt->bind_param('i', $cause_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $cause = $result->fetch_assoc();
        $stmt->close();

        if (!$cause) {
            $errors[] = 'Cause not found or no longer accepting donations.';
        }
    } else {
        $errors[] = 'Unable to process request at this time. Please try again later.';
    }
}

$amount = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Get and sanitize input
        $amount = trim($_POST['amount'] ?? '');
        $posted_cause_id = isset($_POST['cause_id']) ? (int)$_POST['cause_id'] : 0;

        // Validate amount
        if (empty($amount)) {
            $errors[] = 'Donation amount is required.';
        } elseif (!is_numeric($amount) || (float)$amount <= 0) {
            $errors[] = 'Donation amount must be a positive number.';
        } elseif ((float)$amount > 9999999999.99) {
            $errors[] = 'Donation amount is too large.';
        }

        // Validate cause_id matches
        if ($posted_cause_id !== $cause_id) {
            $errors[] = 'Invalid cause selection.';
        }

        // If no validation errors, insert donation
        if (empty($errors) && $mysqli !== false) {
            $stmt = $mysqli->prepare('INSERT INTO donations (user_id, cause_id, cause_title, amount) VALUES (?, ?, ?, ?)');
            $user_id = current_user_id();
            $cause_title = $cause['title'];
            $stmt->bind_param('iisd', $user_id, $cause_id, $cause_title, $amount);

            if ($stmt->execute()) {
                $success = true;
                $donation_id = $mysqli->insert_id;
                // Clear form data
                $amount = '';
            } else {
                $errors[] = 'Failed to process donation. Please try again.';
            }
            $stmt->close();
        } elseif (empty($errors)) {
            $errors[] = 'Unable to process request at this time. Please try again later.';
        }
    }
}

// Redirect on success (PRG pattern)
if ($success) {
    header('Location: /charity_portal/receipt.php?id=' . $donation_id);
    exit;
}
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 700px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 0.5rem;">Make a Donation</h1>
        <p style="text-align: center; color: #666; margin-bottom: 2rem;">Support: <strong><?php echo esc($cause['title'] ?? 'this cause'); ?></strong></p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo esc($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($cause && empty($errors)): ?>
            <form method="POST" action="/charity_portal/donate.php?cause_id=<?php echo esc($cause_id); ?>" class="auth-form" novalidate id="donation-form">
                <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">
                <input type="hidden" name="cause_id" value="<?php echo esc($cause_id); ?>">

                <?php if (!empty($cause['image'])): ?>
                    <div style="margin-bottom: 1.5rem; text-align: center;">
                        <img src="<?php echo esc($cause['image']); ?>" alt="" style="max-width: 100%; height: 200px; object-fit: cover; border-radius: 8px;">
                    </div>
                <?php endif; ?>

                <div style="background: var(--ivory); padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; border-left: 4px solid var(--forest-green);">
                    <h3 style="color: var(--forest-green); margin-bottom: 0.5rem;"><?php echo esc($cause['title']); ?></h3>
                    <p style="color: var(--charcoal); margin-bottom: 1rem;"><?php echo esc($cause['description']); ?></p>
                    <p style="font-weight: 600; color: var(--forest-green);">Target: $<?php echo number_format($cause['target_amount'], 2); ?></p>
                </div>

                <div class="form-group">
                    <label for="amount">Donation Amount ($) <span style="color: var(--warm-orange);">*</span></label>
                    <input type="number" id="amount" name="amount" value="<?php echo esc($amount); ?>" required step="0.01" min="0.01" max="9999999999.99" placeholder="e.g., 50.00">
                    <span class="password-hint">Simulated test donation — no money will be transferred.</span>
                </div>

                <button type="submit" class="btn btn-primary btn-full" id="donate-btn">Donate $<?php echo esc($amount ?: '0.00'); ?></button>
            </form>

            <p class="auth-link" style="margin-top: 1.5rem; text-align: center;">
                <a href="/charity_portal/causes.php">← Back to Causes</a>
            </p>
        <?php else: ?>
            <div class="alert alert-error" style="text-align: center;">
                <p>Unable to load donation form. <a href="/charity_portal/causes.php">Browse causes</a>.</p>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
<script>
    // Client-side donation amount validation and dynamic button text
    (function () {
        const form = document.getElementById('donation-form');
        const amountInput = document.getElementById('amount');
        const donateBtn = document.getElementById('donate-btn');

        if (!form || !amountInput || !donateBtn) return;

        function updateButton() {
            const val = parseFloat(amountInput.value);
            if (!isNaN(val) && val > 0) {
                donateBtn.textContent = 'Donate $' + val.toFixed(2);
            } else {
                donateBtn.textContent = 'Donate $0.00';
            }
        }

        amountInput.addEventListener('input', updateButton);

        form.addEventListener('submit', function (e) {
            const val = parseFloat(amountInput.value);
            if (isNaN(val) || val <= 0) {
                e.preventDefault();
                alert('Please enter a valid donation amount greater than zero.');
                amountInput.focus();
                return;
            }
            if (val > 9999999999.99) {
                e.preventDefault();
                alert('Donation amount is too large.');
                amountInput.focus();
                return;
            }
            // Disable button to prevent double-submit
            donateBtn.disabled = true;
            donateBtn.textContent = 'Processing...';
        });
    })();
</script>