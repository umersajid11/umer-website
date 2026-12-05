-- Umer Sajid personal website — database schema
-- Import this file in phpMyAdmin (XAMPP locally, or cPanel / InfinityFree later).
-- No real user data is included, and no password hash is hard-coded here:
-- after importing, create the seed admin row directly in phpMyAdmin
-- (see README.md "Seed admin" — setup.php was deleted in the v11
-- security fixes and must never be re-created, and no password may
-- ever be written in this repo).
--
-- UPGRADE NOTE (existing live databases): the users table gained
-- phone, city, service_needed, project_detail and budget_range columns,
-- services gained a slug column, and a messages table was added.
-- For an existing database, run these before importing new code:
--   ALTER TABLE users ADD COLUMN phone VARCHAR(50) NULL AFTER email;
--   ALTER TABLE users ADD COLUMN city VARCHAR(100) NULL AFTER phone;
--   ALTER TABLE users ADD COLUMN service_needed VARCHAR(150) NULL AFTER city;
--   ALTER TABLE users ADD COLUMN project_detail TEXT NULL AFTER service_needed;
--   ALTER TABLE users ADD COLUMN budget_range VARCHAR(100) NULL AFTER project_detail;
--   ALTER TABLE services ADD COLUMN slug VARCHAR(100) NULL AFTER title;
--   (Then import/create the messages table below, and update service slugs.)
--
-- V6.1 UPGRADE NOTE (existing live databases): run this before deploying
-- the chat Archive/Delete buttons in admin/messages.php. No existing
-- table is changed and no data is deleted by this statement:
--   CREATE TABLE IF NOT EXISTS archived_chats (
--       user_id INT UNSIGNED NOT NULL PRIMARY KEY,
--       archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
--   );
--
-- V5 UPGRADE NOTE (existing live databases): run these before deploying v5:
--   ALTER TABLE messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message;
--   -- 'archived' needs NO schema change: clients.status is VARCHAR(30),
--   -- so UPDATE clients SET status = 'archived' already works.
--   -- Then CREATE the blog_posts and site_settings tables below
--   -- (they use CREATE TABLE IF NOT EXISTS, so importing is safe).

CREATE DATABASE IF NOT EXISTS umer_website CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE umer_website;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(50) NULL,
    city VARCHAR(100) NULL,
    service_needed VARCHAR(150) NULL,
    project_detail TEXT NULL,
    budget_range VARCHAR(100) NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    verify_token VARCHAR(64) NULL,
    verify_expires_at DATETIME NULL,
    verify_attempts INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    must_change_password TINYINT(1) DEFAULT 0,
    session_version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(50),
    service_needed VARCHAR(150),
    notes TEXT,
    status VARCHAR(30) DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(100) NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS inquiries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    service VARCHAR(150),
    message TEXT NOT NULL,
    status VARCHAR(30) DEFAULT 'new',
    admin_note TEXT NULL,
    verify_token VARCHAR(64) NULL,
    verify_expires_at DATETIME NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    verify_attempts INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- v11 upgrade for an EXISTING database (run in phpMyAdmin, only the
-- columns that are missing — check with SHOW COLUMNS FROM inquiries first):
-- ALTER TABLE inquiries ADD COLUMN admin_note TEXT NULL AFTER status;
-- ALTER TABLE inquiries ADD COLUMN verify_token VARCHAR(64) NULL AFTER admin_note;
-- ALTER TABLE inquiries ADD COLUMN verify_expires_at DATETIME NULL AFTER verify_token;
-- ALTER TABLE inquiries ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER verify_expires_at;
-- Existing inquiries stay as they are (status 'new', is_verified 0) —
-- they are NOT re-verified. Only new inquiries go through verification.
-- 'pending' is a new status value: not verified yet, shown in the Pending
-- tab in admin/inquiries.php, not counted as a new inquiry on the dashboard.

-- Admin <-> user messaging portal. sender_role is 'admin' or 'user';
-- user_id is the registered user the conversation belongs to.
-- Admin replies to an inquiry are also stored here when the inquiry
-- email matches a registered user, so they appear in that user's portal.
CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    sender_role VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    inquiry_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_user (user_id)
);
-- is_read: 0 = a user-sent message the admin has not opened yet
-- (shown in Dashboard section 2, "New Messages"); 1 = seen / admin-sent.
-- Existing databases: run the ALTER in the V5 UPGRADE NOTE above.

-- v5 Blog (AdSense / SEO): public visitors only see status = 'published'.
CREATE TABLE IF NOT EXISTS blog_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(200) NOT NULL UNIQUE,
    title VARCHAR(250) NOT NULL,
    excerpt TEXT NULL,
    body TEXT NOT NULL,
    cover_image VARCHAR(500) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_blog_status (status)
);

-- v6.1 Chat archiving: a user_id listed here has its thread hidden
-- from the main Messages list (shown again via "Show Archived Chats").
-- Archiving never deletes messages; deleting a chat is a separate
-- DELETE FROM messages WHERE user_id = ? action in admin/messages.php.
CREATE TABLE IF NOT EXISTS archived_chats (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- v5 Website settings: front-page wording editable from admin/settings.php.
-- Keys used: hero_title, hero_intro, motivation_quote, about_intro,
-- contact_notice. Editing these rows never touches config or code files.
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- V11 SECURITY FIXES (2026-12-05) — run security-migration.sql on an
-- existing live database BEFORE deploying the v11 code. Summary:
--   * login_attempts: failed logins / password changes, 5 failures =
--     blocked for 30 minutes (per IP and per account).
--   * rate_limits: public submissions (contact form, chatbot save,
--     registration), 5 per IP per 10 minutes.
--   * users.is_verified / verify_token / verify_expires_at: accounts
--     stay inactive until the email is confirmed. The migration sets
--     is_verified = 1 for EXISTING users (they registered before
--     verification existed), so nobody already registered is locked out.
--   * admins.session_version: bumped on password change, which logs
--     out every other session for that admin.
CREATE TABLE IF NOT EXISTS login_attempts (
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(150) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    last_attempt_at DATETIME NOT NULL,
    PRIMARY KEY (ip, email),
    INDEX idx_login_attempts_email (email),
    INDEX idx_login_attempts_ip (ip)
);

CREATE TABLE IF NOT EXISTS rate_limits (
    ip VARCHAR(45) NOT NULL,
    action VARCHAR(50) NOT NULL,
    attempts INT NOT NULL DEFAULT 1,
    window_start DATETIME NOT NULL,
    PRIMARY KEY (ip, action)
);

-- Starter service rows (shown on the front-end if the DB is connected).
INSERT INTO services (title, slug, description) VALUES
('Website Design', 'website-design', 'Modern, fast, mobile-friendly personal and business websites, built folder-wise.'),
('Website Fixing & Maintenance', 'website-fixing', 'Fix errors, broken pages and slow sites — and keep an existing site running smoothly.'),
('Video Editing', 'video-editing', 'Short-form and cinematic edits from your own clips — clean cuts, text and music.'),
('Voiceover & Scripts', 'voiceover-scripts', 'Natural voiceover in English and Urdu, plus scripts, captions and story ideas.'),
('Social Media Management', 'social-media-management', 'Posts, captions, hashtags and posting plans for Facebook, Instagram and YouTube.'),
('Logo & Thumbnail Design', 'logo-thumbnail', 'Clean logos and eye-catching thumbnails that make your page instantly recognisable.'),
('SEO & AdSense Setup', 'seo-adsense', 'Make your site search-friendly and ready for AdSense — setup only, approval is never guaranteed.'),
('Content Writing', 'content-writing', 'Clear, positive writing for websites, pages and videos — in simple, readable language.');
