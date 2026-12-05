# Umer Sajid — Personal Dynamic Website (v6, local only — NOT deployed)

## ADMIN GUIDE — plain steps, no technical words

Every admin page has the same menu at the top: Dashboard | Messages | Clients | Add Client | Users | Inquiries | Blog | Settings | Logout. Each page does only ONE job.

### 1. Check a new message
1. Open Admin Home (Dashboard). If there is a red box at the top, you have a new message.
2. Tap "Read New Messages".
3. Tap the person's name to open their chat.

### 2. Reply to a user
1. Go to Messages.
2. Tap "Open chat" next to the person.
3. Type your reply in the box and tap "Send Reply".
4. The user will see your reply in their own panel.

### 3. Add a client
1. Tap "Add Client" in the top menu.
2. Fill the name (the other boxes are optional) and tap "Add Client".
3. You will see "Client added successfully". To see the client, tap "Back to Clients".

### 4. Archive a client (hide, do not delete)
1. Go to Clients.
2. Tap "Archive (Hide)" next to that client.
3. The client disappears from the main list. To see it again, tap "Show Archived".

### 5. Delete a client (remove for good)
1. Go to Clients.
2. Tap "Delete" next to that client.
3. Read the warning and tap OK only if you are sure. This also deletes that client's messages and cannot be undone.

### 6. Publish a blog post
1. Tap "Blog" in the top menu.
2. Fill Title, Short summary and Full post text.
3. Choose "Published (public)" and tap "Save Post".
4. The post now shows on the public Blog page. Choose "Draft (hidden)" if you want to finish it later.

### 7. Change text on the website (no coding)
1. Tap "Settings" in the top menu.
2. Change the words you want (for example the main title or the quote).
3. Tap Save. Open the front page and refresh to see the new words.
4. This never changes passwords or any code — only the words on the site.

### 8. Archive a chat (hide it, do not delete it)
1. Go to Messages.
2. Next to the person, tap "Archive Chat" — or open their chat and tap "Archive Chat" there.
3. Read the warning and tap OK. The chat disappears from the main list.

### 9. Bring an archived chat back
1. Go to Messages.
2. Tap "Show Archived Chats".
3. Next to the person, tap "Unarchive". The chat is back in the main list.

### 10. Delete a chat (remove it for good)
1. Go to Messages.
2. Next to the person, tap "Delete Chat" — or open their chat and tap "Delete Chat" there.
3. Read the warning and tap OK only if you are sure. ALL messages with that person will be gone for good and cannot be brought back. This does NOT delete the person's account, any client record, or any other person's messages.

## What is new in v6 (local only — NOT deployed to GitHub or InfinityFree)

The v5 dashboard was still one very long page, so v6 splits it into
separate pages — one job per page, no long scrolling:
- Admin Home (`admin/dashboard.php`) is only a home page: greeting,
  4 big numbers, a red New Messages box at the top when there are
  unread messages, and 6 big boxes (Messages, Clients, Add Client,
  Users, Inquiries, Blog). No lists or forms on the home page.
- `admin/messages.php`, `admin/clients.php`, `admin/add-client.php`,
  `admin/users.php`, `admin/inquiries.php` each do exactly one job
  (see the ADMIN GUIDE above). All share the same top menu and the
  same login check. Blog and Settings keep their v5 logic, with the
  same menu added. No database change is needed for v6.

## What is new in v5 (local only — NOT deployed to GitHub or InfinityFree)

- **Real profile photo:** `images/profile.jpg` is now the user's own
  attached photo (verified JPEG, 1056×912), NOT the AI-generated face.
  The old generated photo is kept as
  `images/profile-generated-backup.jpg`. Display is unchanged: centred
  rounded rectangle below the slider, gold border, same size/location.
- **Admin dashboard redesigned — simple, separate sections, in order:**
  1. Overview (cards + status bars, plus a New/Unread count)
  2. ✉️ New Messages — immediately after Overview, grouped by user,
     with sender name, message preview and time, and a "new" badge, so
     it is obvious a new message arrived and from whom. Opening a chat
     marks it read.
  3. 💬 Messages by User — one thread per user, full previous history
     in that user's own chat, with reply form (admin blue left, user
     gold/brown right, as before).
  4. Clients — list with status (new/contacted/done), Archive and
     Delete actions. Archive sets status to `archived` and hides the
     client by default (Show Archived toggle restores the view; Restore
     puts it back to `new`). Delete asks for confirmation first and
     also deletes that client's messages (matched by email), never
     other clients' data.
  5. ➕ Add Client — completely separate section/form, not mixed into
     the clients list.
  6. Registered Users detail table (as before).
  7. Recent Inquiries (as before, with portal reply + status).
  Admin header now links: Dashboard | Blog | Settings | Home.
- **Blog (for AdSense / SEO):** `blog_posts` table
  (id, slug unique, title, excerpt, body, cover_image, status
  draft/published, created_at, updated_at). `admin/blog.php` (admin
  only): list, create, edit, delete, draft/publish. Public `blog.php`
  lists Published posts newest first; `blog-post.php?slug=...` shows
  the full post with title/excerpt SEO meta. All output is escaped
  with htmlspecialchars — no raw HTML is executed. Workflow: Admin →
  Blog → New Post → save as Draft, then Publish when ready; the post
  appears at once on the public Blog page. Front nav and footer now
  link to Blog.
- **Website settings (no-code content management):**
  `site_settings` table (setting_key unique, setting_value TEXT).
  `admin/settings.php` (admin only) edits: hero title, hero intro
  text, motivational quote, About intro paragraph, contact notice
  text, with a save confirmation. `index.php` reads these when the
  DB/table exists and falls back to the current built-in text
  otherwise. Settings editing NEVER touches `backend/config.php`,
  credentials, or code files.
- **Read tracking:** `messages.is_read` (TINYINT, default 0).
  User-sent messages start unread; opening the thread in the admin
  dashboard marks them read. `backend/messages.php` checks for the
  column first and falls back gracefully on old databases.

### Live-DB migration statements for v5 (run in phpMyAdmin, existing DB only)
```sql
ALTER TABLE messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message;
-- No ALTER is needed for archived clients: clients.status is VARCHAR(30).
-- Then create the two new tables (CREATE TABLE IF NOT EXISTS, safe to import):
--   blog_posts   (see database.sql)
--   site_settings (see database.sql)
-- Or simply import the new blog_posts + site_settings blocks from database.sql.
```
After migration, deploy the v5 files (index.php, blog.php,
blog-post.php, admin/dashboard.php, admin/blog.php, admin/settings.php,
backend/content.php, backend/messages.php, css/style.css,
images/profile.jpg). Do NOT deploy backend/config.php changes and do
NOT re-create setup.php (it was deleted in the v11 security fixes).

# Umer Sajid — Personal Dynamic Website (v3 portfolio fix, local only — NOT deployed)

## What is new in v3
- **Slider overflow fixed:** the header slider is now a fixed-height, fully
  contained box (`width: 100%`, `height: clamp(280px, 46vw, 460px)`,
  `overflow: hidden`, images `object-fit: cover`), with `overflow-x: hidden`
  on the whole page — images can no longer spill outside. Same 3 AI/tech
  slider images, auto-advance, dots/arrows, mobile height 260px.
- **Professional profile photo:** `images/profile.jpg` is now the generated
  professional portrait (same person, dark suit + tie, 1600×1600 JPEG),
  displayed CENTRED as a rounded rectangle (280×340px, 24px corners,
  gold border, shadow) directly below the slider, then the intro below it:
  Umer Sajid, MS in Software Engineering, One-year diploma from China,
  motivational line. No circle crop any more.
- **All services always listed:** the front page now merges DB services
  into the 8-service catalogue (`backend/services.php`), so all 8 show
  even though the DB services table only has 5 rows: Website Design,
  Website Fixing & Maintenance, Video Editing, Voiceover & Scripts,
  Social Media Management, Logo & Thumbnail Design, SEO & AdSense Setup,
  Content Writing — each card links to `service.php?slug=...`.
- **Portfolio sections added:** Skills chips and a 4-step "How I Work"
  process section, plus cleaner spacing/typography; sticky nav now has
  About / Skills / Services / Process / Contact / User Panel, footer
  Admin link only.
- **Chat UI rebuilt (admin + user):** scrollable chat box (440px, latest
  message at bottom via JS auto-scroll), coloured bubbles — admin blue
  left, user amber right — with name + timestamp meta row, empty state,
  and a clear Send input. Message-table logic (`backend/messages.php`)
  is unchanged.
- Social links and credentials unchanged. PHP/MySQL logic, auth,
  messaging and dashboards are otherwise intact.

# Umer Sajid — Personal Dynamic Website (v2 upgrade)

## What is new in v2 (all in this folder, NOT deployed by this build)

- Hero: owner's real photo in a rounded gradient-border frame in the site
  header ONLY (not in the slider). Large hero slider uses 3 generated
  service/IT images, in order: `images/slider-website.webp` (website/IT),
  `images/slider-video.webp` (video editing),
  `images/slider-voiceover.webp` (voiceover/social) — clean copies of the
  supplied media-generation files. Slider auto-advances every 5s, has
  dots/arrows, pauses on hover or focus, and works on mobile.
  Photo file: `images/profile.jpg`
  (copied from the owner's Facebook profile DP reference — see note below).
- Intro: MS in Software Engineering + One-year diploma from China +
  motivational line: “Dream big, work honestly, and let every small step
  take you further.”
- Services expanded to 8 (Website Design, Website Fixing & Maintenance,
  Video Editing, Voiceover & Scripts, Social Media Management, Logo &
  Thumbnail Design, SEO & AdSense Setup, Content Writing), each with a
  beautiful detail page at `service.php?slug=...` and a “Start this service”
  button that pre-selects the service in the contact form.
- User registration is now detailed: full name, email, phone/WhatsApp
  (optional, encouraged), city, service needed, project detail (min.
  20 characters), budget range — stored in the `users` table. This filters
  casual messages so only serious work requests come through.
- Admin ↔ user messaging portal: new `messages` table
  (`user_id, sender_role admin/user, message, inquiry_id, created_at`).
  Admin picks a registered user, sees the full conversation and replies;
  the reply appears in that user's portal. Admin replies to an inquiry
  also land in the user's portal when the inquiry email matches a
  registered user. Users reply from their own dashboard.
- Admin login moved: NO Admin link in the front-page top navigation any
  more — only a discreet Admin link in the footer. User Panel stays
  prominent in the navigation. `admin/login.php` is restyled as a card.
- Admin dashboard rebuilt chart-wise (pure CSS, no external libraries):
  summary cards (clients, inquiries, users, messages), CSS bars for
  clients/inquiries by status, registered-user detail table, messaging
  area, Add Client, client/inquiry status updates.
- User panel rebuilt e-commerce-style: profile summary, services as
  product-like cards with View Details / Start, requests/orders with
  new/contacted/done badges, a new-request form, and messages with admin.
- Shared catalogue: `backend/services.php` (detail text, what's included,
  who it's for) and `backend/messages.php` (messaging helpers).
- Database: `database.sql` now includes the new `users` columns, a `slug`
  column on `services`, the 8 seed services, and the `messages` table.
  Existing live databases must run the ALTER statements at the top of
  `database.sql` before this code is deployed (otherwise registration
  falls back to the old 3-column insert and project detail is not stored).

## Photo note — please read before sharing widely

- `images/profile.jpg` is the owner's Facebook profile DP reference photo,
  verified as JPEG image bytes — but it is only **150×150 px, 4.1 KB**,
  so it will look soft if shown large. It is used for now exactly as
  supplied (no stock face, no other person). For a sharper hero, the owner
  should send a higher-resolution photo later; then simply replace
  `images/profile.jpg` — no code change is needed.
- No other personal photos have been sent yet, so slides 2–3 deliberately
  use gradients/icons, not photos of other people.

# Umer Sajid — Personal Dynamic Website (v1)

Folder-wise, cPanel-ready personal portfolio for Umer Sajid, MS in Software
Engineering student at the University of AJK, Muzaffarabad.

## What is included

- Front-end: modern 3D-style hero (CSS/JS only, no heavy libraries), About,
  Services, Contact/Inquiry form.
- Services listed: website building and fixing, video editing, voiceover,
  scripts, social media posts and management.
- Back-end: PHP + MySQL (`backend/config.php`, `backend/database.php`).
- Admin panel: `admin/login.php` (real session + password_verify login) +
  `admin/dashboard.php` (list clients, add a client, change client status,
  view recent inquiries) + `admin/change-password.php`.
- User panel: `user/register.php` + `user/login.php` (real session +
  password_verify login) + `user/dashboard.php` (services and that user's
  own inquiries, matched by email).
- Seed admin: `setup.php` was DELETED in the v11 security fixes
  (2026-12-05) — it must never be put back, and no password may ever be
  written in this repo. To create the first admin on a fresh install,
  insert the row directly in phpMyAdmin with a password_hash() value
  generated by a one-off local PHP script, then delete that script.
- Database: `database.sql` creates `users`, `admins`, `clients`, `services`,
  `inquiries` tables, plus starter service rows.

## Placeholders left in v1 (do not treat as verified)

- **Facebook and Instagram profile links** in `index.php` are CONFIRMED
  (not placeholders): Facebook
  `https://www.facebook.com/profile.php?id=61595644480292` (Rang Birangi
  Duniya Page) and Instagram `https://www.instagram.com/ii_umermughal/`.
  Do not change them in this upgrade.
- LinkedIn link is `https://linkedin.com/umersajid`, as supplied by Umer.
  It has not been independently verified in this build.
- **Authentication is real now (PHP sessions + password_hash /
  password_verify).** Admin and user dashboards redirect to their login
  pages when not logged in, and both have working logout links.
- **Seed admin (v11 security fix, 2026-12-05):** `setup.php` and its
  publicly known placeholder password were DELETED from this repo —
  the password is not written anywhere here, on purpose. The live site
  already has its admin account; no new admin is needed. On a fresh
  install only, create the admin row directly in phpMyAdmin with a
  password_hash() value from a one-off local script (never a password
  in the repo), then change the password on first login at
  `admin/change-password.php`.
- User accounts are self-registered at `user/register.php` (passwords are
  stored only as password_hash values, never in plain text).
- **No real credentials are in the code.** `backend/config.php` uses
  environment-style placeholders (`YOUR_DB_USERNAME`, `YOUR_DB_PASSWORD`).
  Never commit real passwords to GitHub.
- No hosting, GitHub, or InfinityFree deployment was attempted in this build.

## Run locally (XAMPP)

1. Copy the whole `umer-website` folder into XAMPP's `htdocs/` folder.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin, create a database, and import `database.sql`.
4. Set the database name/user/password in `backend/config.php`
   (or via `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables).
5. Open `http://localhost/umer-website/` in a browser.
6. Create the seed admin directly in phpMyAdmin (see "Seed admin"
   above — `setup.php` no longer exists), log in at `admin/login.php`,
   and change the password when forced.
7. Without a database, pages still load and show a clear
   "database not connected yet" message instead of crashing, and the
   login/dashboard pages redirect or show that notice instead of
   exposing data.

## Deploy to InfinityFree / cPanel (later, same folders — no rebuild)

1. Upload the contents of `umer-website/` to `public_html/` (InfinityFree
   file manager or cPanel File Manager / FTP).
2. In the host's control panel, create a MySQL database and user.
3. In phpMyAdmin, import `database.sql`.
4. Update `backend/config.php` with the host's database host, name, user
   and password (or set the environment variables if the host supports them).
5. Visit the site's live URL and log in with the existing admin
   account (`setup.php` no longer exists — never re-create it).
6. Check Home (contact form saves to `inquiries`), Admin Dashboard (add a
   client, change its status) and User Panel (register, log in, see your
   own inquiries).
7. Replace the Facebook/Instagram placeholder links before sharing the site
   with clients.

Note: GitHub Pages alone cannot run this dynamic PHP/MySQL site — it is for
static files only. Use GitHub for code/revisions, and a PHP host
(InfinityFree for preview, paid cPanel later) for the live dynamic site.
