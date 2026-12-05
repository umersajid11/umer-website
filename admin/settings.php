<?php
// Website Settings (v5) — admin only, same session auth as the dashboard.
// Lets a non-coder change the site's front-page wording from a form.
// This page NEVER touches backend/config.php, credentials, or code files:
// it only saves rows in the site_settings table, which index.php reads
// when the table exists and otherwise falls back to the built-in text.
require_once __DIR__ . '/../backend/database.php';
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/csrf.php';
require_once __DIR__ . '/../backend/rate_limit.php';
require_once __DIR__ . '/../backend/content.php';
start_app_session();
require_admin_login();
$db = get_db_connection();
$message = '';
$keys = array_keys(site_setting_defaults());
$values = [];
foreach ($keys as $k) $values[$k] = get_site_setting($db, $k);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!csrf_verify()) {
        $message = 'Security check failed — please reload the page and try again.';
    } elseif (!$db) {
        $message = 'Something went wrong — settings cannot be saved right now.';
    } else {
        $ok = true;
        foreach ($keys as $k) {
            if (!save_site_setting($db, $k, $_POST[$k] ?? '')) $ok = false;
        }
        $message = $ok ? 'Settings saved — the front page now uses this text.' : 'Settings could not be saved — please try again later.';
        foreach ($keys as $k) $values[$k] = get_site_setting($db, $k);
    }
}
$labels = [
    'hero_title' => 'Hero title (big name at the top)',
    'hero_intro' => 'Hero intro text (under the name)',
    'motivation_quote' => 'Motivational quote',
    'about_intro' => 'About intro paragraph',
    'contact_notice' => 'Contact section notice text',
    'mail_notify_email' => 'Mail: where verified inquiries are also sent (your Gmail)',
    'mail_smtp_host' => 'Mail: SMTP server (smtp.gmail.com)',
    'mail_smtp_user' => 'Mail: Gmail address used to send verification mails',
    'mail_smtp_pass' => 'Mail: Gmail App Password (16 characters — never your Gmail login password, never share it)',
];
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Website Settings — Admin</title><link rel="stylesheet" href="../css/style.css?v=7"></head>
<body>
<?php require __DIR__ . '/_menu.php'; ?>
<section>
  <h1>⚙️ Website Settings</h1>
  <p class="muted">Change the front-page wording here — no coding needed. Saving here only changes text shown on the site; it never changes passwords, database settings, or any code file.</p>
  <?php if ($message): ?><p><?php echo htmlspecialchars($message); ?></p><?php endif; ?>
  <?php if (!$db): ?><p class="notice">Database not connected yet — the form below shows the built-in text, but saving needs the database.</p><?php endif; ?>
  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="save_settings" value="1">
    <?php foreach ($keys as $k): ?>
      <?php if ($k === 'mail_notify_email'): ?><h3>Mail settings — verification and notifications</h3>
      <p class="muted">These are only used to send inquiry verification codes and to email you each verified inquiry. The App Password is stored in the database, never in code or on GitHub.</p><?php endif; ?>
      <label><?php echo htmlspecialchars($labels[$k]); ?>
        <?php if ($k === 'hero_title' || strpos($k, 'mail_') === 0 && $k !== 'mail_smtp_pass'): ?>
          <input type="text" name="<?php echo $k; ?>" value="<?php echo htmlspecialchars($values[$k]); ?>">
        <?php elseif ($k === 'mail_smtp_pass'): ?>
          <input type="password" name="<?php echo $k; ?>" value="<?php echo htmlspecialchars($values[$k]); ?>" autocomplete="new-password">
        <?php else: ?>
          <textarea name="<?php echo $k; ?>" rows="3"><?php echo htmlspecialchars($values[$k]); ?></textarea>
        <?php endif; ?>
      </label>
    <?php endforeach; ?>
    <button class="btn" type="submit">Save Settings</button>
  </form>
  <p class="muted">Tip: after saving, open the <a href="../index.php">front page</a> and refresh to see the new text.</p>
</section>
</body>
</html>
