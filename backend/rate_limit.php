<?php
// Brute-force protection + per-IP rate limiting (v11 security fixes).
// Two tables (see database.sql / security-migration.sql):
//   login_attempts (ip, email, attempts, last_attempt_at) — failed logins
//     and failed password changes. 5 failures = blocked for 30 minutes.
//   rate_limits (ip, action, attempts, window_start) — public submissions
//     (contact form, chatbot save, registration): 5 per IP per 10 minutes.
// Every function fails OPEN (returns "allowed") when the DB or the table
// is missing, so an un-migrated database never locks the owner out —
// the migration must still be run for the protection to actually apply.

function client_ip() {
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($ip === '') $ip = '0.0.0.0';
    // Only REMOTE_ADDR is trusted: X-Forwarded-For can be spoofed by a
    // visitor, so it must never be used as the limiter key.
    return substr($ip, 0, 45);
}

// --- Login brute-force ---

function login_is_blocked($db, $email) {
    if (!$db) return false;
    try {
        $stmt = $db->prepare("SELECT attempts, last_attempt_at FROM login_attempts WHERE (ip = ? OR email = ?) AND last_attempt_at > DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
        $stmt->execute([client_ip(), strtolower(trim((string) $email))]);
        foreach ($stmt->fetchAll() as $row) {
            if ((int) $row['attempts'] >= 5) return true;
        }
    } catch (Throwable $e) {}
    return false;
}

function login_record_failure($db, $email) {
    if (!$db) return;
    try {
        $stmt = $db->prepare("INSERT INTO login_attempts (ip, email, attempts, last_attempt_at) VALUES (?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt_at = NOW()");
        $stmt->execute([client_ip(), strtolower(trim((string) $email))]);
    } catch (Throwable $e) {}
}

function login_clear_failures($db, $email) {
    if (!$db) return;
    try {
        $stmt = $db->prepare("DELETE FROM login_attempts WHERE ip = ? AND email = ?");
        $stmt->execute([client_ip(), strtolower(trim((string) $email))]);
    } catch (Throwable $e) {}
}

// --- Generic per-IP rate limit: $max attempts per $windowSeconds. ---

function rate_limit_allow($db, $action, $max = 5, $windowSeconds = 600) {
    if (!$db) return true;
    $ip = client_ip();
    try {
        $stmt = $db->prepare("SELECT attempts, window_start FROM rate_limits WHERE ip = ? AND action = ? LIMIT 1");
        $stmt->execute([$ip, $action]);
        $row = $stmt->fetch();
        if (!$row) {
            $ins = $db->prepare("INSERT INTO rate_limits (ip, action, attempts, window_start) VALUES (?, ?, 1, NOW())");
            $ins->execute([$ip, $action]);
            return true;
        }
        $windowStart = strtotime($row['window_start']);
        if ($windowStart === false || $windowStart + $windowSeconds < time()) {
            $upd = $db->prepare("UPDATE rate_limits SET attempts = 1, window_start = NOW() WHERE ip = ? AND action = ?");
            $upd->execute([$ip, $action]);
            return true;
        }
        if ((int) $row['attempts'] >= $max) return false;
        $upd = $db->prepare("UPDATE rate_limits SET attempts = attempts + 1 WHERE ip = ? AND action = ?");
        $upd->execute([$ip, $action]);
        return true;
    } catch (Throwable $e) {
        return true; // table missing: fail open, do not break the form
    }
}

// Honeypot: a field real visitors never see and never fill. Bots fill it.
// Returns true when the submission looks like a bot (field non-empty).
function honeypot_filled($field = 'website') {
    return trim((string) ($_POST[$field] ?? '')) !== '';
}
