<?php
require_once __DIR__ . '/../backend/database.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/csrf.php';
require_once __DIR__ . '/../backend/rate_limit.php';
start_app_session();
if (!is_admin_logged_in()) { header('Location: login.php'); exit; }
$db = get_db_connection();
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $adminEmail = $_SESSION['admin_email'] ?? '';
    if (!csrf_verify()) {
        $error = 'Security check failed — please reload the page and try again.';
    } elseif (!$db) {
        $error = 'Database not connected yet.';
    } elseif (login_is_blocked($db, $adminEmail)) {
        $error = 'Too many failed attempts. Please wait 30 minutes and try again.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $stmt = $db->prepare("SELECT password_hash FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['admin_id']]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($current, $row['password_hash'])) {
            login_record_failure($db, $adminEmail);
            $error = 'Current password is incorrect.';
        } else {
            login_clear_failures($db, $adminEmail);
            // Bump session_version so every OTHER session for this admin
            // is logged out, then regenerate this session's ID.
            try {
                $upd = $db->prepare("UPDATE admins SET password_hash = ?, must_change_password = 0, session_version = session_version + 1 WHERE id = ?");
                $upd->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            } catch (Throwable $e) {
                $upd = $db->prepare("UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?");
                $upd->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            }
            session_regenerate_id(true);
            $_SESSION['admin_must_change_password'] = false;
            $_SESSION['admin_session_version'] = admin_session_version($db, (int) $_SESSION['admin_id']);
            $success = 'Password changed. Other sessions for this admin were logged out. You can now use the dashboard.';
        }
    }
}
$mustChange = !empty($_SESSION['admin_must_change_password']);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password — Admin</title><link rel="stylesheet" href="../css/style.css?v=7"></head>
<body>
<?php require __DIR__ . '/_menu.php'; ?>
<section>
  <h1>Change Password</h1>
  <?php if ($mustChange): ?><p class="notice"><strong>Your Dashboard is locked because this account still needs a new password. Change your password below, then the Dashboard will open — that is why clicking Dashboard kept bringing you back here.</strong></p>
  <p class="notice">You must set a new password before the dashboard opens.</p><?php endif; ?>
  <?php if ($error): ?><p class="notice"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <?php if ($success): ?><p><?php echo htmlspecialchars($success); ?></p><p><a href="dashboard.php">Go to Dashboard</a></p><?php endif; ?>
  <form method="post">
    <?php echo csrf_field(); ?>
    <label>Current password <input type="password" name="current_password" required></label>
    <label>New password <input type="password" name="new_password" required></label>
    <label>Confirm new password <input type="password" name="confirm_password" required></label>
    <button class="btn" type="submit">Change password</button>
  </form>
</section>
</body>
</html>
