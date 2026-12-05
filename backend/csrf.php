<?php
// CSRF protection (v11 security fixes).
// Every state-changing POST form on the site must include csrf_field()
// and every POST handler must call csrf_verify() before acting.
// Token: one per session, random_bytes(32), compared with hash_equals().
// Login pages are protected too (login CSRF: an attacker could otherwise
// log a victim into the attacker's account, so the victim's later
// inquiries/messages go to the attacker).
require_once __DIR__ . '/auth.php';

function csrf_token() {
    start_app_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return false;
    start_app_session();
    $sent = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sent) || $sent === '' || !is_string($expected) || $expected === '') return false;
    return hash_equals($expected, $sent);
}

// Call at the top of a POST handler: returns true when the token is
// valid, false when the request must be refused (do not act on it).
function csrf_check() {
    return csrf_verify();
}
