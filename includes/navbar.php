<?php
require_once __DIR__ . '/auth.php';
?>
<header>
    <nav>
        <div class="logo">CharityPortal</div>
        <button class="nav-toggle" aria-expanded="false" aria-label="Toggle navigation">Menu</button>
        <ul class="nav-links">
            <li><a href="/charity_portal/index.php#home">Home</a></li>
            <li><a href="/charity_portal/index.php#mission">About Us</a></li>
            <li><a href="/charity_portal/causes.php">Causes</a></li>
            <li>
                <?php if (is_logged_in()): ?>
                    <a href="/charity_portal/volunteer_apply.php">Volunteer</a>
                <?php else: ?>
                    <a href="/charity_portal/login.php">Volunteer</a>
                <?php endif; ?>
            </li>
            <li><a href="/charity_portal/index.php#contact">Contact Us</a></li>
            <?php if (is_logged_in()): ?>
                <li class="user-info">
                    <span class="user-name"><?php echo esc(current_user_name()); ?></span>
                </li>
                <li><a href="/charity_portal/donations.php" class="btn btn-secondary btn-sm">My Donations</a></li>
                <li><a href="/charity_portal/volunteer_applications.php" class="btn btn-secondary btn-sm">My Volunteer Applications</a></li>
                <?php if (is_admin()): ?>
                    <li><a href="/charity_portal/admin/index.php" class="btn btn-secondary btn-sm">Admin Dashboard</a></li>
                    <li><a href="/charity_portal/admin/users.php" class="btn btn-secondary btn-sm">Admin / Users</a></li>
                    <li><a href="/charity_portal/admin/causes.php" class="btn btn-secondary btn-sm">Admin / Causes</a></li>
                    <li><a href="/charity_portal/admin/donations.php" class="btn btn-secondary btn-sm">Admin / Donations</a></li>
                    <li><a href="/charity_portal/admin/volunteers.php" class="btn btn-secondary btn-sm">Admin / Volunteers</a></li>
                <?php endif; ?>
                <li>
                    <form action="/charity_portal/logout.php" method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo esc(generate_csrf_token()); ?>">
                        <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="/charity_portal/login.php" class="btn btn-primary btn-sm">Login</a></li>
                <li><a href="/charity_portal/register.php" class="btn btn-secondary btn-sm">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>