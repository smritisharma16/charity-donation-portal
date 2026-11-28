<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

session_start_secure();
require_admin();

$errors = [];
$success = false;
$cause = null;
$cause_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Validate cause ID
if ($cause_id <= 0) {
    $errors[] = 'Invalid cause ID.';
} else {
    if ($mysqli !== false) {
        $stmt = $mysqli->prepare('SELECT id, title, description, target_amount, image, status FROM causes WHERE id = ?');
        $stmt->bind_param('i', $cause_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $cause = $result->fetch_assoc();
        $stmt->close();

        if (!$cause) {
            $errors[] = 'Cause not found.';
        }
    } else {
        $errors[] = 'Unable to process request at this time. Please try again later.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $target_amount = trim($_POST['target_amount'] ?? '');
        $image = trim($_POST['image'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (empty($title)) {
            $errors[] = 'Title is required.';
        } elseif (strlen($title) > 150) {
            $errors[] = 'Title cannot exceed 150 characters.';
        }

        if (empty($description)) {
            $errors[] = 'Description is required.';
        }

        if (empty($target_amount)) {
            $errors[] = 'Target amount is required.';
        } elseif (!is_numeric($target_amount) || (float)$target_amount <= 0) {
            $errors[] = 'Target amount must be a positive number.';
        } elseif ((float)$target_amount > 9999999999.99) {
            $errors[] = 'Target amount is too large.';
        }

        // Validate image (optional - secure URL/local path validation)
        if (!empty($image)) {
            $image_error = false;
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $local_images_dir = dirname(__DIR__) . '/assets/images';

            // Reject control characters and whitespace
            if (preg_match('/[\x00-\x1F\x7F]/', $image) || preg_match('/\s/', $image)) {
                $errors[] = 'Image path contains invalid characters.';
                $image_error = true;
            }

            // Reject path traversal attempts
            if (!$image_error && (strpos($image, '../') !== false || strpos($image, "..\\") !== false || strpos($image, '%2e%2e/') !== false || strpos($image, '%252e') !== false)) {
                $errors[] = 'Image path contains invalid characters.';
                $image_error = true;
            }

            // Reject null bytes
            if (!$image_error && strpos($image, "\0") !== false) {
                $errors[] = 'Image path contains invalid characters.';
                $image_error = true;
            }

            // Reject query strings and fragments
            if (!$image_error && (strpos($image, '?') !== false || strpos($image, '#') !== false)) {
                $errors[] = 'Image path cannot contain query strings or fragments.';
                $image_error = true;
            }

            // Check for HTTPS URL
            if (!$image_error && preg_match('/^https:\/\//i', $image)) {
                // Validate URL structure
                $parsed = parse_url($image);
                if ($parsed === false || !isset($parsed['scheme']) || strtolower($parsed['scheme']) !== 'https') {
                    $errors[] = 'Invalid image URL.';
                    $image_error = true;
                } elseif (!isset($parsed['host']) || empty($parsed['host'])) {
                    $errors[] = 'Invalid image URL: missing hostname.';
                    $image_error = true;
                } elseif (isset($parsed['user']) || isset($parsed['pass'])) {
                    $errors[] = 'Image URL cannot contain credentials.';
                    $image_error = true;
                } elseif (strlen($image) > 2048) {
                    $errors[] = 'Image URL is too long.';
                    $image_error = true;
                }
            }

            // Check for local path
            if (!$image_error && preg_match('#^/charity_portal/assets/images/[^/]+$#i', $image)) {
                // Extract filename only (no nested directories allowed)
                $filename = basename($image);
                $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                // Validate extension
                if (!in_array($file_ext, $allowed_extensions)) {
                    $errors[] = 'Image must be jpg, jpeg, png, gif, or webp.';
                    $image_error = true;
                }

                // Validate filename contains only safe characters
                if (!$image_error && !preg_match('/^[a-zA-Z0-9_\-\.]+$/', $filename)) {
                    $errors[] = 'Image filename contains invalid characters.';
                    $image_error = true;
                }

                // Resolve images directory and verify it exists
                if (!$image_error) {
                    $resolved_images_dir = realpath($local_images_dir);
                    if ($resolved_images_dir === false) {
                        $errors[] = 'Image directory not accessible.';
                        $image_error = true;
                    }
                }

                // Resolve candidate file and verify it exists, is a regular file, and is inside images directory
                if (!$image_error) {
                    $candidate_path = $resolved_images_dir . DIRECTORY_SEPARATOR . $filename;
                    $resolved_file = realpath($candidate_path);
                    if ($resolved_file === false) {
                        $errors[] = 'Image file does not exist.';
                        $image_error = true;
                    } elseif (!is_file($resolved_file)) {
                        $errors[] = 'Image path is not a valid file.';
                        $image_error = true;
                    } else {
                        // Proper directory boundary check using resolved paths
                        $resolved_dir_with_sep = rtrim($resolved_images_dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                        if (strpos($resolved_file, $resolved_dir_with_sep) !== 0) {
                            $errors[] = 'Image path is not allowed.';
                            $image_error = true;
                        }
                    }
                }
            }

            // If not an HTTPS URL or valid local path
            if (!$image_error) {
                $errors[] = 'Image must be an HTTPS URL or a valid file in the project image directory.';
                $image_error = true;
            }
        }

        if (!in_array($status, ['active', 'inactive'])) {
            $errors[] = 'Invalid status.';
        }

        if (empty($errors) && $mysqli !== false) {
            $stmt = $mysqli->prepare('UPDATE causes SET title = ?, description = ?, target_amount = ?, image = ?, status = ? WHERE id = ?');
            $stmt->bind_param('ssdssi', $title, $description, $target_amount, $image, $status, $cause_id);

            if ($stmt->execute()) {
                $success = true;
                $cause = [
                    'id' => $cause_id,
                    'title' => $title,
                    'description' => $description,
                    'target_amount' => $target_amount,
                    'image' => $image,
                    'status' => $status
                ];
            } else {
                $errors[] = 'Failed to update cause. Please try again.';
            }
            $stmt->close();
        } elseif (empty($errors)) {
            $errors[] = 'Unable to process request at this time. Please try again later.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $cause) {
    $title = $cause['title'];
    $description = $cause['description'];
    $target_amount = $cause['target_amount'];
    $image = $cause['image'];
    $status = $cause['status'];
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 700px; margin: 0 auto;">
        <h1 style="text-align: center; margin-bottom: 0.5rem;">Edit Cause</h1>
        <p style="text-align: center; color: #666; margin-bottom: 2rem;">Update cause information</p>

        <?php if (!empty($errors) && !$success): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo esc($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <p>Cause updated successfully! <a href="/charity_portal/admin/causes.php">View all causes</a>.</p>
            </div>
        <?php endif; ?>

        <?php if (empty($errors) || $success): ?>
            <form method="POST" action="/charity_portal/admin/edit_cause.php?id=<?php echo esc($cause_id); ?>" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">

                <div class="form-group">
                    <label for="title">Title <span style="color: var(--warm-orange);">*</span></label>
                    <input type="text" id="title" name="title" value="<?php echo esc($title); ?>" required maxlength="150" placeholder="Enter cause title">
                </div>

                <div class="form-group">
                    <label for="description">Description <span style="color: var(--warm-orange);">*</span></label>
                    <textarea id="description" name="description" required rows="5" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem; font-family: inherit; color: var(--charcoal); background-color: var(--white); resize: vertical;"><?php echo esc($description); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="target_amount">Target Amount ($) <span style="color: var(--warm-orange);">*</span></label>
                    <input type="number" id="target_amount" name="target_amount" value="<?php echo esc($target_amount); ?>" required step="0.01" min="0.01" placeholder="1000.00">
                </div>

                <div class="form-group">
                    <label for="image">Image URL or Path (optional)</label>
                    <input type="text" id="image" name="image" value="<?php echo esc($image); ?>" placeholder="https://example.com/image.jpg or /path/to/image.jpg">
                    <span class="password-hint">Must be a valid URL or absolute path to an image file (jpg, jpeg, png, gif, webp)</span>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem; font-family: inherit; color: var(--charcoal); background-color: var(--white);">
                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Update Cause</button>
            </form>

            <p class="auth-link" style="margin-top: 1.5rem;">
                <a href="/charity_portal/admin/causes.php">← Back to Causes List</a>
            </p>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/footer.php'; ?>