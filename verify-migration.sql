-- v11 inquiry-verification migration (CODE version, user approved 2026-12-05)
-- Run in phpMyAdmin on the LIVE database (if0_43275053_website) BEFORE
-- deploying the v11 code. Run each ALTER only if that column does not exist.
-- Check first: SHOW COLUMNS FROM inquiries;
-- admin_note was added live in v9.1, so it may already exist — skip it then.
-- verify_token stores hash('sha256', code) — the 6-digit code itself is
-- NEVER stored. Code expires after 15 minutes, 5 tries (verify_attempts).
-- Existing inquiries are NOT changed and are NOT re-verified.
ALTER TABLE inquiries ADD COLUMN admin_note TEXT NULL AFTER status;
ALTER TABLE inquiries ADD COLUMN verify_token VARCHAR(64) NULL AFTER admin_note;
ALTER TABLE inquiries ADD COLUMN verify_expires_at DATETIME NULL AFTER verify_token;
ALTER TABLE inquiries ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER verify_expires_at;
ALTER TABLE inquiries ADD COLUMN verify_attempts INT NOT NULL DEFAULT 0 AFTER is_verified;
