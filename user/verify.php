<?php
// Account email verification (v11, code version — user approved 2026-12-05).
// A registered account stays inactive until the owner of the email enters
// the 6-digit code sent to it. POST email+code = verify, POST resend = new code.
// Code: 6 digits, 15 minutes, 5 tries. Only its SHA-256 hash is stored.
// Messages are deliberately generic on resend, so they never confirm or
// deny whether an account exists for an email address.
require __DIR__ . '/../backend/database.php';
require __DIR__ . '/../backend/content.php';
require __DIR__ . '/../backend/csrf.php';
require __DIR__ . '/../backend/mail.php';
// Start the session BEFORE any HTML is printed (see index.php).
start_app_session();
$db = get_db_connection();
$title = 'Verify your account';
$heading = 'Enter your verification code';
$body = 'We sent a 6-digit code to your email. Enter it below to confirm your account.';
$showForm = true;
$showResend = true;
$prefillEmail = trim($_POST['email'] ?? $_POST['resend_email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_email'])) {
    $email = trim($_POST['resend_email'] ?? '');
    $prefillEmail = $email;
    if (!csrf_verify()) {
        $heading = 'Security check failed';
        $body = 'Please reload the page and try again.';
    } else {
        if ($db && $email !== '') {
            try {
                $stmt = $db->prepare("SELECT id, name, email, is_verified FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $row = $stmt->fetch();
                if ($row && isset($row['is_verified']) && (int) $row['is_verified'] !== 1 && mail_is_configured($db)) {
                    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $expires = date('Y-m-d H:i:s', time() + 15 * 60);
                    try {
                        $upd = $db->prepare("UPDATE users SET verify_token = ?, verify_expires_at = ?, verify_attempts = 0 WHERE id = ?");
                        $upd->execute([hash('sha256', $code), $expires, (int) $row['id']]);
                    } catch (Throwable $e) {
                        $upd = $db->prepare("UPDATE users SET verify_token = ?, verify_expires_at = ? WHERE id = ?");
                        $upd->execute([hash('sha256', $code), $expires, (int) $row['id']]);
                    }
                    $row['verify_token'] = $code;
                    send_user_verification_email($db, $row);
                }
            } catch (Throwable $e) {}
        }
        $heading = 'Check your email';
        $body = 'If an unverified account exists for that email address, a new 6-digit code has been sent. The code works for 15 minutes.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    $email = trim($_POST['email'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $prefillEmail = $email;
    if (!csrf_verify()) {
        $heading = 'Security check failed';
        $body = 'Please reload the page and try again.';
    } elseif (!$db) {
        $heading = 'Database not connected';
        $body = 'Verification could not be checked. Please try again later.';
    } elseif (!preg_match('/^[0-9]{6}$/', $code)) {
        $heading = 'Code not accepted';
        $body = 'Please enter the 6-digit code from your email.';
    } else {
        $row = null;
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_verified = 0 LIMIT 1");
            $stmt->execute([$email]);
            $row = $stmt->fetch() ?: null;
        } catch (Throwable $e) {}
        if (!$row) {
            $heading = 'Code not accepted';
            $body = 'No unverified account for that email. Please register first, or log in if you already verified your account.';
        } elseif (!empty($row['verify_expires_at']) && strtotime($row['verify_expires_at']) < time()) {
            $heading = 'This code has expired';
            $body = 'Verification codes work for 15 minutes. Please ask for a new code below.';
        } elseif ((int) ($row['verify_attempts'] ?? 0) >= 5) {
            $heading = 'Too many wrong tries';
            $body = 'Please ask for a new code below.';
        } elseif (empty($row['verify_token']) || !hash_equals((string) $row['verify_token'], hash('sha256', $code))) {
            try {
                $upd = $db->prepare("UPDATE users SET verify_attempts = verify_attempts + 1 WHERE id = ?");
                $upd->execute([(int) $row['id']]);
            } catch (Throwable $e) {}
            $left = max(0, 5 - ((int) ($row['verify_attempts'] ?? 0) + 1));
            $heading = 'Wrong code';
            $body = 'Wrong code. ' . $left . ' tries left.';
        } else {
            try {
                $upd = $db->prepare("UPDATE users SET is_verified = 1, verify_token = NULL, verify_expires_at = NULL WHERE id = ?");
                $upd->execute([(int) $row['id']]);
                $heading = 'Thank you — your account is verified';
                $body = 'Your email address is confirmed. You can now log in and use your panel.';
                $showForm = false;
                $showResend = false;
            } catch (Throwable $e) {
                $heading = 'Verification could not be saved';
                $body = 'Please try again, or ask for a new code below.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($title); ?> — Umer Sajid</title>
<link rel="stylesheet" href="../css/style.css?v=19">
</head>
<body>
<header><strong>Umer Sajid</strong><nav><a href="../index.php">Home</a><a href="login.php">Login</a></nav></header>
<section class="auth-wrap">
  <div class="auth-card">
  <h1><?php echo htmlspecialchars($heading); ?></h1>
  <p><?php echo htmlspecialchars($body); ?></p>
  <?php if ($showForm): ?>
  <form method="post" action="verify.php">
    <?php echo csrf_field(); ?>
    <label>Your email address
      <input type="email" name="email" required placeholder="you@example.com" value="<?php echo htmlspecialchars($prefillEmail); ?>">
    </label>
    <label>6-digit code from your email
      <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="123456">
    </label>
    <button type="submit" class="btn" name="verify_code" value="1">Confirm account</button>
  </form>
  <?php endif; ?>
  <?php if ($showResend): ?>
  <form method="post" action="verify.php" style="margin-top: 1rem;">
    <?php echo csrf_field(); ?>
    <label>Did not get a code? Enter your email to send a new one
      <input type="email" name="resend_email" required placeholder="you@example.com" value="<?php echo htmlspecialchars($prefillEmail); ?>">
    </label>
    <button type="submit" class="btn">Send a new code</button>
  </form>
  <?php endif; ?>
  <p><a href="login.php">Go to Login</a> · <a href="../index.php">Back to Home</a></p>
  </div>
</section>
</body>
</html>
