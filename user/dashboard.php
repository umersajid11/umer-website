<?php
require_once __DIR__ . '/../backend/database.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/csrf.php';
require_once __DIR__ . '/../backend/rate_limit.php';
require_once __DIR__ . '/../backend/services.php';
require_once __DIR__ . '/../backend/messages.php';
start_app_session();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'logout' && csrf_verify()) { app_logout('login.php'); }
require_user_login();
$db = get_db_connection();
$msg = '';
$uid = (int) $_SESSION['user_id'];
// v11: unverified accounts cannot send anything or see their inquiries
// or chats. Accounts created before verification existed have no
// is_verified column value and are treated as verified.
$accountVerified = true;
if ($db) {
    try {
        $stmt = $db->prepare("SELECT is_verified FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $vrow = $stmt->fetch();
        if ($vrow && isset($vrow['is_verified'])) $accountVerified = (int) $vrow['is_verified'] === 1;
    } catch (Throwable $e) {}
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['send_message']) || isset($_POST['new_inquiry']))) {
    if (!csrf_verify()) {
        $msg = 'Security check failed — please reload the page and try again.';
    } elseif (!$accountVerified) {
        $msg = 'Please verify your email first — check your inbox for the 6-digit verification code, or ask for a new one on the verification page.';
    } elseif (isset($_POST['send_message'])) {
        if (send_message($db, $uid, 'user', $_POST['message'] ?? '')) $msg = 'Message sent to admin.';
        else $msg = 'Message could not be sent — database may not be connected yet.';
    } elseif (isset($_POST['new_inquiry']) && $db) {
        try {
            $stmt = $db->prepare("INSERT INTO inquiries (name, email, service, message, status) VALUES (?, ?, ?, ?, 'new')");
            $stmt->execute([$_SESSION['user_name'], $_SESSION['user_email'], trim($_POST['service'] ?? ''), trim($_POST['message'] ?? '')]);
            $msg = 'Your request was saved. It now shows below as an order with status "new".';
        } catch (Throwable $e) { $msg = 'Request could not be saved.'; }
    }
}
$profile = null; $services = []; $myInquiries = []; $messages = [];
if ($db) {
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1"); $stmt->execute([$uid]); $profile = $stmt->fetch();
    } catch (Throwable $e) {}
    try { $services = $db->query("SELECT title, slug, description FROM services WHERE is_active = 1 ORDER BY id")->fetchAll(); } catch (Throwable $e) {}
    if ($accountVerified) {
        try {
            $stmt = $db->prepare("SELECT id, service, message, status, created_at FROM inquiries WHERE email = ? ORDER BY created_at DESC");
            $stmt->execute([$_SESSION['user_email']]); $myInquiries = $stmt->fetchAll();
        } catch (Throwable $e) {}
        $messages = get_user_messages($db, $uid);
    }
}
if (empty($services)) {
    foreach (service_catalogue() as $slug => $s) $services[] = ['title' => $s['title'], 'slug' => $slug, 'description' => $s['short']];
}
function status_badge($s) { return '<span class="badge badge-' . htmlspecialchars($s) . '">' . htmlspecialchars($s) . '</span>'; }
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Panel — Umer Sajid</title><link rel="stylesheet" href="../css/style.css?v=9"></head>
<body>
<header><strong>Your Panel</strong><nav><a href="../index.php">Home</a> <form method="post" action="dashboard.php" style="display:inline"><?php echo csrf_field(); ?><input type="hidden" name="action" value="logout"><button type="submit" class="link-button">Logout</button></form></nav></header>
<section>
  <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?> 👋</h1>
  <p class="page-intro">This panel has only three things, in this order:<br>
  <strong>1 · Your Inquiries</strong> — questions/requests you sent (from here or the Contact form). Their stage tells you where they stand.<br>
  <strong>2 · Chat with Admin</strong> — your conversation with the admin.<br>
  <strong>3 · Browse Services</strong> — at the bottom, only when you want to look around.</p>
  <?php if ($msg): ?><p><?php echo htmlspecialchars($msg); ?></p><?php endif; ?>
  <?php if (!$accountVerified): ?><p class="notice">Your email is not verified yet — your inquiries and chats are hidden until you verify it. Check your inbox for the 6-digit verification code, or <a href="verify.php">ask for a new code</a>.</p><?php endif; ?>
  <?php if (!$db): ?><p class="notice">Database not connected yet — your profile, requests and messages will appear here once the database is connected.</p><?php endif; ?>

  <h2>Your Profile</h2>
  <div class="card profile-card">
    <p><strong><?php echo htmlspecialchars($profile['name'] ?? $_SESSION['user_name'] ?? ''); ?></strong> · <?php echo htmlspecialchars($profile['email'] ?? $_SESSION['user_email'] ?? ''); ?></p>
    <?php if ($profile): ?>
      <p class="muted">
        <?php if (!empty($profile['city'])) echo '📍 ' . htmlspecialchars($profile['city']) . ' · '; ?>
        <?php if (!empty($profile['phone'])) echo '📞 ' . htmlspecialchars($profile['phone']) . ' · '; ?>
        <?php if (!empty($profile['service_needed'])) echo '🎯 ' . htmlspecialchars($profile['service_needed']); ?>
      </p>
      <?php if (!empty($profile['project_detail'])): ?><p><?php echo htmlspecialchars($profile['project_detail']); ?></p><?php endif; ?>
      <?php if (!empty($profile['budget_range'])): ?><p class="muted">Budget: <?php echo htmlspecialchars($profile['budget_range']); ?></p><?php endif; ?>
    <?php else: ?><p class="muted">Profile detail will show here after registration with the detailed form.</p><?php endif; ?>
  </div>

  <h2>1 · Your Inquiries (<?php echo count($myInquiries); ?>)</h2>
  <p class="muted">Every question or request you sent, with its stage: <strong>new</strong> = just arrived, <strong>contacted</strong> = admin talked to you, <strong>done</strong> = finished. The same inquiry also shows in the admin's Inquiries — it is one thing, not two.</p>
  <?php if (empty($myInquiries)): ?>
    <p>No inquiries yet. Use "Send a new inquiry" below to place your first one.</p>
  <?php else: ?>
    <table>
      <tr><th>Service</th><th>Message</th><th>Status</th><th>Created</th></tr>
      <?php foreach ($myInquiries as $q): ?>
        <tr><td><?php echo htmlspecialchars($q['service'] ?? '—'); ?></td><td><?php echo htmlspecialchars($q['message']); ?></td><td><?php echo status_badge($q['status']); ?></td><td><?php echo htmlspecialchars($q['created_at']); ?></td></tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <h2>Send a new inquiry</h2>
  <p class="muted">This appears above, under Your Inquiries, and in the admin's Inquiries.</p>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="new_inquiry" value="1">
    <label>Service
      <select name="service">
        <?php foreach (service_catalogue() as $s): ?><option value="<?php echo htmlspecialchars($s['title']); ?>"><?php echo htmlspecialchars($s['title']); ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Your message <textarea name="message" rows="3" required></textarea></label>
    <button class="btn" type="submit">Send Inquiry</button>
  </form>

  <h2>2 · Chat with Admin (<?php echo count($messages); ?>)</h2>
  <p class="muted">Your conversation with the admin. Admin replies to your inquiries appear here too — this is the same chat the admin sees in Messages.</p>
  <?php if (empty($messages)): ?><p class="chat-empty">No messages yet — start the conversation below. Your reply will appear here for both sides.</p><?php else: ?>
    <div class="chat-box" id="chatBox">
      <?php foreach ($messages as $m): ?>
        <div class="chat-msg <?php echo $m['sender_role'] === 'admin' ? 'from-admin' : 'from-user'; ?>">
          <div class="chat-meta"><strong><?php echo $m['sender_role'] === 'admin' ? 'Admin' : 'You'; ?></strong>
          <span><?php echo htmlspecialchars($m['created_at']); ?></span></div>
          <p><?php echo nl2br(htmlspecialchars($m['message'])); ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="send_message" value="1">
    <label class="sr-only" for="chatInput">Write to admin</label><textarea id="chatInput" name="message" rows="3" required></textarea>
    <button class="btn" type="submit">Send Message</button>
  </form>
  <h2>3 · Browse Services</h2>
  <p class="muted">Only for looking around. To actually ask for work, use "Send a new inquiry" above.</p>
  <div class="grid">
    <?php foreach ($services as $s):
      $slug = $s['slug'] ?? ''; if (!$slug) { $f = find_service($s['title']); $slug = $f['slug'] ?? ''; }
    ?>
      <div class="card product-card">
        <h3><?php echo htmlspecialchars($s['title']); ?></h3>
        <p><?php echo htmlspecialchars($s['description']); ?></p>
        <p>
          <?php if ($slug): ?><a class="btn btn-small" href="../service.php?slug=<?php echo urlencode($slug); ?>">View Details</a> <?php endif; ?>
          <a href="../index.php?service=<?php echo urlencode($slug ?: $s['title']); ?>#contact">Start →</a>
        </p>
      </div>
    <?php endforeach; ?>
  </div>
</section>
</body>
</html>