<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

session_start_secure();
require_admin();

$errors = [];
$users = [];
$total_users = 0;
$pages = 0;
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$q = trim($_GET['q'] ?? '');

$offset = ($page - 1) * $per_page;

// Flash messages
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
$flash_success = urldecode($flash_success);
$flash_error = urldecode($flash_error);

if ($mysqli !== false) {
    // Count total matching users
    if ($q !== '') {
        $stmt = $mysqli->prepare('SELECT COUNT(*) FROM users WHERE name LIKE ? OR email LIKE ?');
        $search = '%' . $q . '%';
        $stmt->bind_param('ss', $search, $search);
    } else {
        $stmt = $mysqli->prepare('SELECT COUNT(*) FROM users');
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $total_users = (int) $result->fetch_row()[0];
    $stmt->close();

    $pages = max(1, ceil($total_users / $per_page));

    // Fetch users with pagination
    if ($q !== '') {
        $stmt = $mysqli->prepare('SELECT id, name, email, role, created_at FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $search = '%' . $q . '%';
        $stmt->bind_param('ssii', $search, $search, $per_page, $offset);
    } else {
        $stmt = $mysqli->prepare('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $stmt->bind_param('ii', $per_page, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
} else {
    $errors[] = 'Unable to load users at this time. Please try again later.';
}

// Build pagination URL preserving search query
function build_page_url($target_page, $query) {
    $params = http_build_query(['page' => $target_page, 'q' => $query]);
    return '/charity_portal/admin/users.php?' . $params;
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="section auth-section" style="text-align: left; max-width: 1100px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h1 style="text-align: center; width: 100%; margin-bottom: 0;">User Management</h1>
            <a href="/charity_portal/admin/index.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>

        <div style="display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
            <form method="GET" action="/charity_portal/admin/users.php" style="display: flex; flex: 1; max-width: 300px;">
                <input type="text" name="q" value="<?php echo esc($q); ?>" placeholder="Search by name or email..." style="flex: 1; padding: 0.75rem; border: 2px solid #ddd; border-radius: 4px 0 0 4px; font-size: 1rem;">
                <button type="submit" class="btn btn-primary" style="border-radius: 0 4px 4px 0;">Search</button>
            </form>
        </div>

        <?php if ($flash_success): ?>
            <div class="alert alert-success">
                <p><?php echo esc($flash_success); ?></p>
            </div>
        <?php elseif ($flash_error): ?>
            <div class="alert alert-error">
                <p><?php echo esc($flash_error); ?></p>
            </div>
        <?php elseif (!empty($errors)): ?>
            <div class="alert alert-error">
                <p><?php echo esc($errors[0]); ?></p>
            </div>
        <?php elseif (empty($users)): ?>
            <div class="alert alert-success" style="text-align: center;">
                <p>No users found. <a href="/charity_portal/admin/users.php">View all users</a> or <a href="/charity_portal/register.php">have new users register</a>.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Join Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo esc($user['id']); ?></td>
                                <td style="font-weight: 600;"><?php echo esc($user['name']); ?></td>
                                <td><?php echo esc($user['email']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo esc($user['role']); ?>">
                                        <?php echo esc(ucfirst($user['role'])); ?>
                                    </span>
                                </td>
                                <td><?php echo esc(date('M j, Y', strtotime($user['created_at']))); ?></td>
                                <td>
                                    <a href="/charity_portal/admin/view_user.php?id=<?php echo esc($user['id']); ?>" class="btn btn-secondary btn-sm" style="margin-right: 0.5rem;">View</a>
                                    <a href="/charity_portal/admin/edit_user.php?id=<?php echo esc($user['id']); ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <form action="/charity_portal/admin/delete_user.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? Their donation and volunteer history will be preserved.');">
                                        <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">
                                        <input type="hidden" name="id" value="<?php echo esc($user['id']); ?>">
                                        <button type="submit" class="btn btn-sm" style="background: #c62828; border-color: #c62828;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pages > 1): ?>
                <div style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 1.5rem;">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a href="<?php echo esc(build_page_url($i, $q)); ?>"
                           class="btn btn-sm"
                           style="<?php echo $i === $page ? 'background: var(--forest-green); color: var(--white);' : 'background: var(--ivory); color: var(--charcoal);'; ?>">
                            <?php echo esc($i); ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

<?php include '../includes/footer.php'; ?>