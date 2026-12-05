<?php
// Verify an inquiry with the 6-digit code sent to the visitor's email
// (v11, code version — user approved 2026-12-05). No link, no token in a URL.
// Code: 6 digits, 15 minutes, 5 tries. Only its hash is stored in the DB.
require __DIR__ . '/backend/database.php';
require __DIR__ . '/backend/content.php';
require __DIR__ . '/backend/csrf.php';
require __DIR__ . '/backend/mail.php';
require __DIR__ . '/backend/inquiry_verify.php';
// Start the session BEFORE any HTML is printed (see index.php).
start_app_session();
$db = get_db_connection();
$title = 'Confirm your inquiry';
$heading = 'Enter your verification code';
$body = 'We sent a 6-digit code to your email. Enter it below to confirm your inquiry.';
$showForm = true;
$prefillEmail = trim($_POST['email'] ?? $_GET['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_email'])) {
    $email = trim($_POST['resend_email'] ?? '');
    $prefillEmail = $email;
    if (!csrf_verify()) {
        $heading = 'Security check failed';
        $body = 'Please reload the page and try again.';
        $showForm = true;
    } else {
        if ($db && $email !== '') {
            inquiry_resend_verification($db, $email);
        }
        $heading = 'Check your email';
        $body = 'If an unverified inquiry exists for that email address, a new 6-digit code has been sent. The code works for 15 minutes.';
        $showForm = true;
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
    } else {
        $result = inquiry_verify_code($db, $email, $code);
        if ($result['ok']) {
            $heading = 'Thank you — your inquiry is confirmed';
            $body = 'Your email address is confirmed. Your inquiry is now in the Admin Panel and a notification has also been sent to the admin email. You will be answered as soon as possible.';
            if (isset($result['notified']) && !$result['notified']) {
                $body .= ' (Note: the admin email notification could not be sent this time, but your inquiry is saved in the Admin Panel.)';
            }
            $showForm = false;
        } else {
            $heading = 'Code not accepted';
            $body = $result['error'];
            $showForm = true;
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
<link rel="stylesheet" href="css/style.css?v=11">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="index.php">Umer Sajid</a>
    <nav class="main-nav">
      <a href="index.php">Home</a>
      <a href="services.php">Services</a>
      <a href="about.php">About</a>
      <a href="blog.php">Blog</a>
    </nav>
  </div>
</header>
<main class="container">
  <section class="card" style="max-width: 640px; margin: 2rem auto;">
    <h1><?php echo htmlspecialchars($heading); ?></h1>
    <p><?php echo htmlspecialchars($body); ?></p>
    <?php if ($showForm): ?>
    <form method="post" action="verify-inquiry.php">
      <?php echo csrf_field(); ?>
      <label>Your email address
        <input type="email" name="email" required placeholder="you@example.com" value="<?php echo htmlspecialchars($prefillEmail); ?>">
      </label>
      <label>6-digit code from your email
        <input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="123456">
      </label>
      <button type="submit" class="btn" name="verify_code" value="1">Confirm inquiry</button>
    </form>
    <form method="post" action="verify-inquiry.php" style="margin-top: 1rem;">
      <?php echo csrf_field(); ?>
      <label>Did not get a code? Enter your email to send a new one
        <input type="email" name="resend_email" required placeholder="you@example.com" value="<?php echo htmlspecialchars($prefillEmail); ?>">
      </label>
      <button type="submit" class="btn">Send a new code</button>
    </form>
    <?php endif; ?>
    <p><a href="index.php">Back to Home</a></p>
  </section>
</main>
</body>
</html>
