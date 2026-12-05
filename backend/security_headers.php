<?php
// Security headers (v11 security fixes). Sent once per response, before
// any output. Included from backend/database.php, which every page loads
// first, and from backend/auth.php (start_app_session) as a second call
// — the function is idempotent, so calling it twice is harmless.
// CSP notes: style-src allows 'unsafe-inline' because the site uses
// inline style attributes (e.g. verify-inquiry.php, blog cover images);
// img-src allows https: because blog covers are hosted on GitHub raw
// (https://raw.githubusercontent.com/...). No external scripts are used.
function send_security_headers() {
    static $sent = false;
    if ($sent) return;
    if (headers_sent()) return;
    $sent = true;
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' https: data:; font-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
