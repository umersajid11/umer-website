-- V11 SECURITY-FIXES migration — run in phpMyAdmin on the LIVE database
-- (if0_43275053_website) BEFORE deploying the v11 code.
-- Run this file AND verify-migration.sql (inquiry verification columns).
-- Each statement is safe to run once; check first with:
--   SHOW COLUMNS FROM users; SHOW COLUMNS FROM admins;
--   SHOW TABLES LIKE 'login_attempts'; SHOW TABLES LIKE 'rate_limits';
-- Skip any statement whose column/table already exists.
--
-- 1. Registration email verification (users table).
ALTER TABLE users ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER password_hash;
ALTER TABLE users ADD COLUMN verify_token VARCHAR(64) NULL AFTER is_verified;
ALTER TABLE users ADD COLUMN verify_expires_at DATETIME NULL AFTER verify_token;
ALTER TABLE users ADD COLUMN verify_attempts INT NOT NULL DEFAULT 0 AFTER verify_expires_at;
-- Existing users registered BEFORE verification existed: keep them able
-- to log in. New registrations after the deploy start unverified.
UPDATE users SET is_verified = 1 WHERE is_verified = 0;
--
-- 2. Admin session invalidation on password change.
ALTER TABLE admins ADD COLUMN session_version INT NOT NULL DEFAULT 1 AFTER must_change_password;
--
-- 3. Brute-force protection: 5 failed logins = blocked for 30 minutes.
CREATE TABLE IF NOT EXISTS login_attempts (
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(150) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    last_attempt_at DATETIME NOT NULL,
    PRIMARY KEY (ip, email),
    INDEX idx_login_attempts_email (email),
    INDEX idx_login_attempts_ip (ip)
);
--
-- 4. Public-form rate limiting: 5 submissions per IP per 10 minutes.
CREATE TABLE IF NOT EXISTS rate_limits (
    ip VARCHAR(45) NOT NULL,
    action VARCHAR(50) NOT NULL,
    attempts INT NOT NULL DEFAULT 1,
    window_start DATETIME NOT NULL,
    PRIMARY KEY (ip, action)
);
--
-- 5. Cleanup (LOCAL ONLY, do NOT run on live until the owner confirms):
--    the live /htdocs/setup.php stub, /htdocs/import.php,
--    /htdocs/database.sql, /htdocs/index2.html and
--    /htdocs/backend/config-backup.php are still on the live server from
--    the old stub cleanup (deferred by the owner). The v11 code deletes
--    setup.php, backend/chatbot.php and js/chatbot.js from the WORKSPACE
--    only — the matching live files must be deleted in File Manager
--    after the deploy, by hand, so backend/config.php is never deleted
--    by mistake. Never delete backend/config.php (live, 162 bytes).
