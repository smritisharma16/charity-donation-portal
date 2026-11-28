<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

session_start_secure();
require_admin();

$errors = [];
$success = false;
$user = null;
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_user_id = current_user_id();
$current_user_role = current_user_role();

// Validate user ID
if ($user_id <= 0) {
    $errors[] = 'Invalid user ID.';
} else {
    if ($mysqli !== false) {
        $stmt = $mysqli->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $errors[] = 'User not found.';
        }
    } else {
        $errors[] = 'Unable to load user at this time. Please try again later.';
    }
}

$name = $user['name'] ?? '';
$email = $user['email'] ?? '';
$role = $user['role'] ?? 'user';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    // Validate CSRF token
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Get form data
        $new_name = trim($_POST['name'] ?? '');
        $new_email = trim($_POST['email'] ?? '');
        $new_role = $_POST['role'] ?? 'user';

        // Check self-role lock: current admin cannot change their own role
        if ($user_id === $current_user_id && $current_user_role === 'admin') {
            // Allow name/email changes, but keep current role
            $new_role = $user['role'];
        }

        // Validate name
        if (empty($new_name)) {
            $errors[] = 'Name is required.';
        } elseif (strlen($new_name) < 2) {
            $errors[] = 'Name must be at least 2 characters.';
        } elseif (strlen($new_name) > 100) {
            $errors[] = 'Name cannot exceed 100 characters.';
        }

        // Validate email
        if (empty($new_email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (strlen($new_email) > 190) {
            $errors[] = 'Email cannot exceed 190 characters.';
        }

        // Validate role - only allow 'user' or 'admin'
        if (!in_array($new_role, ['user', 'admin'])) {
            $errors[] = 'Invalid role.';
        }

        // Check for duplicate email (if email changed)
        if ($user['email'] !== $new_email && empty($errors)) {
            $dup_stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $dup_stmt->bind_param('si', $new_email, $user_id);
            $dup_stmt->execute();
            $dup_result = $dup_stmt->get_result();
            if ($dup_result->fetch_assoc()) {
                $errors[] = 'This email address is already registered.';
            }
            $dup_stmt->close();
        }

        if (empty($errors)) {
            if ($mysqli !== false) {
                // Handle role changes with transaction and row locking for last-admin protection
                if ($user['role'] !== $new_role) {
                    $mysqli->begin_transaction();

                    try {
                        // Locking read: retrieve admin rows to count them
                        $admin_stmt = $mysqli->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE");
                        $admins = $admin_stmt->fetch_all(MYSQLI_ASSOC);
                        $admin_count = count($admins);
                        $admin_stmt->close();

                        // If role is changing to 'user', check if this would be the last admin
                        if ($new_role === 'user') {
                            if ($admin_count <= 1) {
                                $mysqli->rollback();
                                $errors[] = 'Cannot demote the last administrator.';
                            }
                        }

                        // Perform the update if no error
                        if (empty($errors)) {
                            $stmt = $mysqli->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                            $stmt->bind_param('sssi', $new_name, $new_email, $new_role, $user_id);

                            if (!$stmt->execute()) {
                                $mysqli->rollback();
                                $errors[] = 'Failed to update user. Please try again.';
                            } else {
                                $mysqli->commit();
                                $success = true;
                                $user['name'] = $new_name;
                                $user['email'] = $new_email;
                                $user['role'] = $new_role;
                            }
                            $stmt->close();
                        }
                    } catch (Exception $e) {
                        $mysqli->rollback();
                        $errors[] = 'Database error. Please try again.';
                    }
                } else {
                    // Role unchanged - just update name and email
                    $stmt = $mysqli->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
                    $stmt->bind_param('ssi', $new_name, $new_email, $user_id);

                    if (!$stmt->execute()) {
                        $errors[] = 'Failed to update user. Please try again.';
                    } else {
                        $success = true;
                        $user['name'] = $new_name;
                        $user['email'] = $new_email;
                    }
                    $stmt->close();
                }
            } else {
                $errors[] = 'Unable to process request at this time. Please try again later.';
            }
        }
    }
}

// Pre-fill form with existing data if not POST
if ($user) {
    $name = $user['name'];
    $email = $user['email'];
    $role = $user['role'];
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 700px; margin: 0 auto;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <p><?php echo esc($errors[0]); ?></p>
                <p><a href="/charity_portal/admin/users.php" class="btn btn-secondary">← Back to Users</a></p>
            </div>
        <?php elseif ($success): ?>
            <div class="alert alert-success">
                <p>User updated successfully! <a href="/charity_portal/admin/users.php">View users list</a>.</p>
            </div>
        <?php endif; ?>

        <?php if (empty($errors) || $success): ?>
            <h1 style="text-align: center; margin-bottom: 1rem;">Edit User</h1>
            <form method="POST" action="/charity_portal/admin/edit_user.php?id=<?php echo esc($user_id); ?>" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">

                <div class="form-group">
                    <label for="name">Name <span style="color: var(--warm-orange);">*</span></label>
                    <input type="text" id="name" name="name" value="<?php echo esc($name); ?>" required maxlength="100" placeholder="Enter full name">
                </div>

                <div class="form-group">
                    <label for="email">Email <span style="color: var(--warm-orange);">*</span></label>
                    <input type="email" id="email" name="email" value="<?php echo esc($email); ?>" required maxlength="190" placeholder="user@example.com">
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" style="width: 100%; padding: 0.75rem; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem;">
                        <option value="user" <?php echo $role === 'user' ? 'selected' : ''; ?>>User</option>
                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Save Changes</button>
            </form>

            <p style="margin-top: 1.5rem; text-align: center;">
                <a href="/charity_portal/admin/users.php">← Back to Users List</a>
            </p>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/footer.php'; ?>