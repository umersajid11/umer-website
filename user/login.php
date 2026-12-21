<?php
require_once __DIR__ . '/../backend/database.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/csrf.php';
require_once __DIR__ . '/../backend/rate_limit.php';
start_app_session();
$db = get_db_connection();
$error = '';
if (is_user_logged_in()) { header('Location: dashboard.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginEmail = trim($_POST['email'] ?? '');
    if (!csrf_verify()) {
        $error = 'Security check failed — please reload the page and try again.';
    } elseif (!$db) {
        $error = 'Something went wrong — please try again later.';
    } elseif (login_is_blocked($db, $loginEmail)) {
        $error = 'Too many failed login attempts. Please wait 30 minutes and try again.';
    } else {
        $status = attempt_user_login_status($db, $loginEmail, $_POST['password'] ?? '');
        if ($status === 'ok') {
            login_clear_failures($db, $loginEmail);
            header('Location: dashboard.php'); exit;
        } elseif ($status === 'unverified') {
            $error = 'Please verify your email first — check your inbox (and spam folder) for the 6-digit verification code, or ask for a new one on the verification page.';
        } else {
            login_record_failure($db, $loginEmail);
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Login — Umer Sajid</title><link rel="stylesheet" href="../css/style.css?v=19"></head>
<body>
<header><strong>Umer Sajid</strong><nav><a href="../index.php">Home</a></nav></header>
<section class="auth-wrap">
  <div class="auth-card">
  <h1>User Login</h1>
  <?php if ($error): ?><p class="notice"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <?php if (!$db): ?><p class="notice">Database not connected yet.</p><?php endif; ?>
  <form method="post">
    <?php echo csrf_field(); ?>
    <label>Email <input type="email" name="email" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button class="btn" type="submit">Log in</button>
  </form>
  <p>No account yet? <a href="register.php">Register here</a>.</p>
  <p>Didn't get the verification email? <a href="verify.php">Ask for a new code</a>.</p>
  </div>
</section>
</body>
</html>
