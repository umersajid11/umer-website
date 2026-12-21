<?php
// User registration (v11 security fixes, code version — user approved 2026-12-05).
// - No dummy mail: the email must pass the same real-domain check as
//   inquiries, and the account stays INACTIVE until the visitor enters
//   the 6-digit code sent to that exact address. Unverified
//   accounts cannot log in and cannot see any inquiries or chats.
//   Code: 6 digits, 15 minutes, 5 tries. Only its SHA-256 hash is stored.
// - No user enumeration: the message after submitting is the SAME
//   whether the email was new or already registered.
// - CSRF token, honeypot field and per-IP rate limit on this form.
// - If the mail system is not configured, registration does NOT
//   silently activate the account: it is created unverified and the
//   visitor is told clearly that verification mail cannot be sent yet.
require_once __DIR__ . '/../backend/database.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/csrf.php';
require_once __DIR__ . '/../backend/rate_limit.php';
require_once __DIR__ . '/../backend/services.php';
require_once __DIR__ . '/../backend/content.php';
require_once __DIR__ . '/../backend/mail.php';
require_once __DIR__ . '/../backend/inquiry_verify.php';
start_app_session();
$db = get_db_connection();
$error = ''; $success = '';
if (is_user_logged_in()) { header('Location: dashboard.php'); exit; }

function users_has_verification($db) {
    if (!$db) return false;
    try {
        $stmt = $db->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_verified'");
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $service = trim($_POST['service_needed'] ?? '');
    $detail = trim($_POST['project_detail'] ?? '');
    $budget = trim($_POST['budget_range'] ?? '');
    $password = $_POST['password'] ?? '';
    // Same message for a new account and for an already-registered
    // email, so nobody can probe which emails have accounts here.
    $genericDone = 'If this email address is new, an account was created and a 6-digit verification code was sent to it. Please check your email (and spam folder) and enter the code on the verification page before logging in. If you already have an account, please log in.';
    if (honeypot_filled()) {
        // Bot filled the hidden field: pretend success, create nothing.
        $success = $genericDone;
    } elseif (!csrf_verify()) {
        $error = 'Security check failed — please reload the page and try again.';
    } elseif (!rate_limit_allow($db, 'register', 5, 600)) {
        $error = 'Too many registrations from this address in a short time. Please wait 10 minutes and try again.';
    } elseif (!$db) {
        $error = 'Something went wrong — please try again later.';
    } elseif (!users_has_verification($db)) {
        $error = 'Registration is not available right now — please try again later.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your full name and a valid email address.';
    } elseif ($service === '' || strlen($detail) < 20) {
        $error = 'Please choose the service you need and describe your project in at least 20 characters, so only serious work requests come through.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        list($emailOk, $emailReason) = inquiry_email_is_real($email);
        if (!$emailOk) {
            $error = $emailReason;
        } else {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $tokenHash = hash('sha256', $code);
            $expires = date('Y-m-d H:i:s', time() + 15 * 60);
            try {
                $stmt = $db->prepare("INSERT INTO users (name, email, phone, city, service_needed, project_detail, budget_range, password_hash, is_verified, verify_token, verify_expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)");
                $stmt->execute([$name, $email, $phone, $city, $service, $detail, $budget, password_hash($password, PASSWORD_DEFAULT), $tokenHash, $expires]);
                $newId = (int) $db->lastInsertId();
                if (!mail_is_configured($db)) {
                    // Created, but NOT activated and no mail was sent —
                    // say so clearly instead of pretending it worked.
                    $error = 'Account created, but the verification email could not be sent — email is not set up on this site yet. Please contact the site owner and ask for a verification code. You cannot log in until your email is verified.';
                } else {
                    list($sent, $mailErr) = send_user_verification_email($db, ['id' => $newId, 'name' => $name, 'email' => $email, 'verify_token' => $code]);
                    $success = $sent ? $genericDone : 'Account created, but the verification email could not be sent. Please ask for a new code on the verification page.';
                }
            } catch (Throwable $e) {
                // Duplicate email (or any other insert failure): same
                // generic message — never confirm or deny the email.
                $success = $genericDone;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Register — Umer Sajid</title><link rel="stylesheet" href="../css/style.css?v=19"></head>
<body>
<header><strong>Umer Sajid</strong><nav><a href="../index.php">Home</a><a href="login.php">Login</a></nav></header>
<section class="auth-wrap">
  <div class="auth-card">
  <h1>Create Your Account</h1>
  <p class="muted">This is a work portal, not a casual message box. Please fill in the detail honestly — it helps the admin understand your project and reply with a real plan. Phone/WhatsApp is optional, but it speeds up serious work.</p>
  <p class="muted">Use your real email address: a 6-digit verification code will be sent to it, and you can log in only after you enter that code.</p>
  <?php if ($error): ?><p class="notice"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <?php if ($success): ?><p><?php echo htmlspecialchars($success); ?></p><p><a href="verify.php">Enter your verification code</a> · <a href="login.php">Go to Login</a></p><?php endif; ?>
  <form method="post">
    <?php echo csrf_field(); ?>
    <label style="display:none" aria-hidden="true">Leave this blank <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
    <label>Full name <input type="text" name="name" required></label>
    <label>Email <input type="email" name="email" required></label>
    <label>Phone / WhatsApp (optional, encouraged) <input type="text" name="phone" placeholder="e.g. 03xx-xxxxxxx"></label>
    <label>City <input type="text" name="city" placeholder="e.g. Muzaffarabad"></label>
    <label>What service do you need?
      <select name="service_needed" required>
        <option value="">— Choose a service —</option>
        <?php foreach (service_catalogue() as $s): ?><option value="<?php echo htmlspecialchars($s['title']); ?>"><?php echo htmlspecialchars($s['title']); ?></option><?php endforeach; ?>
        <option value="Other">Other / Not sure yet</option>
      </select>
    </label>
    <label>Project detail — what do you want, and by when? <textarea name="project_detail" rows="4" required placeholder="At least 20 characters: describe your project, your goal, and your timeline."></textarea></label>
    <label>Budget range
      <select name="budget_range">
        <option value="">— Prefer not to say yet —</option>
        <option>Under PKR 5,000</option><option>PKR 5,000 – 15,000</option><option>PKR 15,000 – 50,000</option><option>PKR 50,000+</option><option>To be discussed</option>
      </select>
    </label>
    <label>Password (min. 8 characters) <input type="password" name="password" required></label>
    <button class="btn" type="submit">Register</button>
  </form>
  <p class="muted">Already have an account? <a href="login.php">Log in</a>.</p>
  </div>
</section>
</body>
</html>
