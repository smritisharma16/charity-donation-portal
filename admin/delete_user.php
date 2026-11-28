<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

session_start_secure();
require_admin();

$errors = [];
$success = false;
$message = '';
$user_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$current_user_id = current_user_id();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Method Not Allowed</title></head><body><h1>405 Method Not Allowed</h1><p>Deletion requires a POST request.</p><p><a href="/charity_portal/admin/users.php">← Back to Users</a></p></body></html>';
    exit;
}

// Validate CSRF token
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Invalid Request</title></head><body><h1>400 Bad Request</h1><p>Invalid CSRF token. Please try again.</p><p><a href="/charity_portal/admin/users.php">← Back to Users</a></p></body></html>';
    exit;
}

// Validate user ID
if ($user_id <= 0) {
    http_response_code(400);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html><head><title>Invalid Request</title></head><body><h1>400 Bad Request</h1><p>Invalid user ID.</p><p><a href="/charity_portal/admin/users.php">← Back to Users</a></p></body></html>';
    exit;
}

// Check for self-deletion
if ($user_id === $current_user_id) {
    $errors[] = 'Cannot delete your own account. Please log out and delete yourself from another admin account.';
}

// Perform deletion with transaction and last-admin protection
if ($mysqli !== false && empty($errors)) {
    $mysqli->begin_transaction();

    try {
        // Locking read: retrieve admin rows to count them
        $admin_stmt = $mysqli->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE");
        $admins = $admin_stmt->fetch_all(MYSQLI_ASSOC);
        $admin_count = count($admins);
        $admin_stmt->close();

        // Check if this would delete the last admin
        // Get the user's current role first
        $user_stmt = $mysqli->prepare('SELECT role FROM users WHERE id = ?');
        $user_stmt->bind_param('i', $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        $user_row = $user_result->fetch_assoc();
        $user_stmt->close();

        if (!$user_row) {
            $mysqli->rollback();
            $errors[] = 'User not found.';
        } elseif ($user_row['role'] === 'admin' && $admin_count <= 1) {
            $mysqli->rollback();
            $errors[] = 'Cannot delete the last administrator.';
        } else {
            // Attempt deletion - this may fail due to FK constraints
            $stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
            $stmt->bind_param('i', $user_id);

            if ($stmt->execute()) {
                if ($stmt->affected_rows === 0) {
                    $mysqli->rollback();
                    $errors[] = 'User not found.';
                } else {
                    $mysqli->commit();
                    $message = 'User deleted successfully.';
                }
            } else {
                $mysqli->rollback();
                // Check MySQL error code for FK constraint violation
                $errno = $mysqli->errno;
                if ($errno === 1451) { // ER_NO_REFERENCED_CONSTRAINT_2
                    // Determine what's preventing deletion
                    $donation_stmt = $mysqli->prepare('SELECT COUNT(*) FROM donations WHERE user_id = ?');
                    $donation_stmt->bind_param('i', $user_id);
                    $donation_stmt->execute();
                    $donation_result = $donation_stmt->get_result();
                    $donation_count = (int) $donation_result->fetch_row()[0];
                    $donation_stmt->close();

                    $volunteer_stmt = $mysqli->prepare('SELECT COUNT(*) FROM volunteers WHERE user_id = ?');
                    $volunteer_stmt->bind_param('i', $user_id);
                    $volunteer_stmt->execute();
                    $volunteer_result = $volunteer_stmt->get_result();
                    $volunteer_count = (int) $volunteer_result->fetch_row()[0];
                    $volunteer_stmt->close();

                    if ($donation_count > 0 && $volunteer_count > 0) {
                        $errors[] = 'Cannot delete user: existing donations and volunteer applications must be resolved first.';
                    } elseif ($donation_count > 0) {
                        $errors[] = 'Cannot delete user: existing donations are recorded. Donation history is preserved.';
                    } elseif ($volunteer_count > 0) {
                        $errors[] = 'Cannot delete user: volunteer application(s) exist. Volunteer history is preserved.';
                    } else {
                        $errors[] = 'Cannot delete user: related records exist. Donation and volunteer history is preserved.';
                    }
                } else {
                    $errors[] = 'Database error. Please try again.';
                }
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        $mysqli->rollback();
        $errors[] = 'Database error. Please try again.';
    }
} else {
    $errors[] = 'Unable to process request at this time. Please try again later.';
}

// Handle POST response - redirect with status or show error
if (!empty($errors)) {
    $_SESSION['flash_error'] = implode(' ', $errors);
    header('Location: /charity_portal/admin/users.php');
    exit;
} else {
    $_SESSION['flash_success'] = urlencode($message);
    header('Location: /charity_portal/admin/users.php');
    exit;
}
?>