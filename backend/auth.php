<?php
// Shared session authentication for admin and user panels.
// No credentials are stored here. Passwords are only ever checked with
// password_verify() against password_hash() values in the database.
//
// v11 security fixes:
// - Session cookie is Secure on HTTPS (live site) — the cookie is never
//   sent over plain HTTP there. On plain-HTTP local dev it stays false
//   so local login still works; the live site is always HTTPS.
// - Idle timeout: 60 minutes for admin, 120 minutes for users. An idle
//   session is cleared, so a session left open on a shared computer
//   does not stay valid forever.
// - Session ID is regenerated on login, on password change, and every
//   30 minutes while a session is active.
// - Admin sessions carry a session_version (admins.session_version in
//   the DB). Changing the admin password bumps the version, which logs
//   out every other session for that admin. If the column does not
//   exist yet (old DB), the check is skipped gracefully.

require_once __DIR__ . '/security_headers.php';

function start_app_session() {
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        session_start([
            'cookie_httponly' => true,
            'cookie_secure' => $isHttps,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
        ]);
    }
    send_security_headers();
    // Idle timeout + periodic session-ID regeneration.
    $now = time();
    $limit = !empty($_SESSION['admin_id']) ? 3600 : (!empty($_SESSION['user_id']) ? 7200 : 3600);
    if (!empty($_SESSION['last_activity']) && $now - (int) $_SESSION['last_activity'] > $limit) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
    if (empty($_SESSION['session_created']) || $now - (int) $_SESSION['session_created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['session_created'] = $now;
    }
}

function is_admin_logged_in() {
    start_app_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_email']);
}

function is_user_logged_in() {
    start_app_session();
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_email']);
}

function admin_session_version($db, $adminId) {
    if (!$db) return null;
    try {
        $stmt = $db->prepare("SELECT session_version FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $adminId]);
        $row = $stmt->fetch();
        return $row && isset($row['session_version']) ? (int) $row['session_version'] : null;
    } catch (Throwable $e) { return null; }
}

function require_admin_login() {
    if (!is_admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
    // Invalidate sessions whose version no longer matches the DB
    // (e.g. the password was changed from another session).
    if (isset($_SESSION['admin_session_version']) && function_exists('get_db_connection')) {
        $db = get_db_connection();
        $current = admin_session_version($db, (int) $_SESSION['admin_id']);
        if ($current !== null && (int) $_SESSION['admin_session_version'] !== $current) {
            app_logout('login.php');
        }
    }
    // Admins whose must_change_password flag is set must change the
    // password before they can use the dashboard at all.
    if (!empty($_SESSION['admin_must_change_password'])) {
        $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($page !== 'change-password.php') {
            header('Location: change-password.php');
            exit;
        }
    }
}

function require_user_login() {
    if (!is_user_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function attempt_admin_login($db, $email, $password) {
    if (!$db) return false;
    $stmt = $db->prepare("SELECT id, name, email, password_hash, must_change_password FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([trim($email)]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        start_app_session();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_must_change_password'] = !empty($admin['must_change_password']);
        $version = admin_session_version($db, (int) $admin['id']);
        if ($version !== null) $_SESSION['admin_session_version'] = $version;
        return true;
    }
    return false;
}

// Returns 'ok', 'invalid' or 'unverified'. 'unverified' means the
// password was right but the email was never confirmed — the account
// must not be logged in until it is verified (see user/verify.php).
function attempt_user_login_status($db, $email, $password) {
    if (!$db) return 'invalid';
    $user = null;
    try {
        $stmt = $db->prepare("SELECT id, name, email, password_hash, is_verified FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        // Old database without is_verified: fall back and treat the
        // account as verified (existing users registered before
        // verification existed stay able to log in).
        try {
            $stmt = $db->prepare("SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([trim($email)]);
            $user = $stmt->fetch();
            if ($user) $user['is_verified'] = 1;
        } catch (Throwable $e2) { return 'invalid'; }
    }
    if (!$user || !password_verify($password, $user['password_hash'])) return 'invalid';
    if (isset($user['is_verified']) && (int) $user['is_verified'] !== 1) return 'unverified';
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    return 'ok';
}

function attempt_user_login($db, $email, $password) {
    return attempt_user_login_status($db, $email, $password) === 'ok';
}

function app_logout($redirect) {
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . $redirect);
    exit;
}
