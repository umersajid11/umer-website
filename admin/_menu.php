<?php
// Shared simple top menu for every admin page. Every page has the
// SAME menu, in the SAME order, so you never get lost.
//
// v11 security fixes:
// - This file guards itself: opened directly (or included from a page
//   that forgot the login check) it redirects to the login page.
// - Logout is a POST form with a CSRF token, never a GET link — a
//   malicious page must not be able to log the admin out (or, with
//   other GET state changes, do worse) just by being visited.
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/csrf.php';
start_app_session();
require_admin_login();
$dashboardLocked = !empty($_SESSION['admin_must_change_password']);
function admin_logout_form() {
    return '<form method="post" action="dashboard.php" style="display:inline">' . csrf_field()
        . '<input type="hidden" name="action" value="logout">'
        . '<button type="submit" class="link-button">Logout</button></form>';
}
?>
<header><strong>Admin Panel</strong><nav><?php if ($dashboardLocked): ?><span>Dashboard — locked until you set a new password</span> <a href="change-password.php">Change Password</a> <?php echo admin_logout_form(); ?><?php else: ?><a href="dashboard.php">Dashboard</a> <a href="messages.php">Messages</a> <a href="clients.php">Clients</a> <a href="add-client.php">Add Client</a> <a href="users.php">Users</a> <a href="inquiries.php">Inquiries</a> <a href="blog.php">Blog</a> <a href="settings.php">Settings</a> <?php echo admin_logout_form(); ?><?php endif; ?></nav></header>
