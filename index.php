<?php
require_once __DIR__ . '/backend/database.php';
require_once __DIR__ . '/backend/services.php';
require_once __DIR__ . '/backend/content.php';
require_once __DIR__ . '/backend/csrf.php';
require_once __DIR__ . '/backend/rate_limit.php';
// Start the session BEFORE any HTML is printed: the contact form's
// CSRF token lives in the session, and session_start() after output
// has started cannot set the session cookie (the token would never
// match on submit).
start_app_session();
require_once __DIR__ . '/backend/mail.php';
require_once __DIR__ . '/backend/inquiry_verify.php';
$db = get_db_connection();
// v5 site settings: read from DB when available, otherwise the built-in text below.
$heroTitle = get_site_setting($db, 'hero_title');
$heroIntro = get_site_setting($db, 'hero_intro');
$motivationQuote = get_site_setting($db, 'motivation_quote');
$aboutIntro = get_site_setting($db, 'about_intro');
$contactNotice = get_site_setting($db, 'contact_notice');
$services = [];
if ($db) {
    try { $services = $db->query("SELECT title, slug, description FROM services WHERE is_active = 1 ORDER BY id")->fetchAll(); } catch (Throwable $e) { $services = []; }
}
// v3: always show ALL 8 catalogue services. DB rows overlay catalogue
// titles/descriptions where they match by slug, so nothing is ever
// hidden just because the services table only has 5 rows.
$merged = [];
foreach (service_catalogue() as $slug => $s) {
    $merged[$slug] = ['title' => $s['title'], 'slug' => $slug, 'description' => $s['short'], 'icon' => $s['icon']];
}
foreach ($services as $row) {
    $slug = $row['slug'] ?? '';
    if (!$slug) { $f = find_service($row['title']); $slug = $f['slug'] ?? ''; }
    if ($slug && isset($merged[$slug])) {
        $merged[$slug]['title'] = $row['title'] ?: $merged[$slug]['title'];
        $merged[$slug]['description'] = $row['description'] ?: $merged[$slug]['description'];
    } elseif (!empty($row['title'])) {
        $merged[$slug ?: $row['title']] = ['title' => $row['title'], 'slug' => $slug, 'description' => $row['description'] ?? '', 'icon' => '✦'];
    }
}
$services = array_values($merged);
$preselected = trim($_GET['service'] ?? '');
$profilePhoto = 'images/profile.jpg'; // Owner's Facebook profile DP (150x150, low-res — replace with a higher-res photo when sent; no code change needed).
$hasPhoto = file_exists(__DIR__ . '/' . $profilePhoto);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Umer Sajid — Personal Portfolio</title>
<meta name="description" content="Umer Sajid — BSc Software Engineer, PEC Registered Engineer, IT Engineer at AJK Electricity Department, Muzaffarabad. I design and develop modern websites, build full-stack software applications and create smart AI chatbots for businesses — clean, honest work delivered on time.">
<meta property="og:type" content="website">
<meta property="og:title" content="Umer Sajid — Personal Portfolio">
<meta property="og:description" content="BSc Software Engineer, PEC Registered Engineer, IT Engineer at AJK Electricity Department, Muzaffarabad. Modern websites, full-stack software and smart AI chatbots for businesses — clean, honest work delivered on time.">
<meta property="og:url" content="https://umersajid.infinityfreeapp.com/">
<meta property="og:image" content="https://umersajid.infinityfreeapp.com/images/share-preview.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="stylesheet" href="css/style.css?v=18">
</head>
<body>
<header>
  <div class="header-brand">
    <strong>Umer Sajid</strong>
  </div>
  <nav>
    <a href="index.php">Home</a>
    <a href="about.php">About</a>
    <a href="services.php">Services</a>
    <a href="index.php#projects">Projects</a>
    <a href="blog.php">Blog</a>
    <a href="index.php#contact">Contact</a>
    <a href="user/login.php" class="nav-profile" title="User Panel" aria-label="User Panel"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="7" r="4" fill="#ffffff"/><path d="M12 12c-4.4 0-8 3.1-8 7.5V21h16v-1.5C20 15.1 16.4 12 12 12z" fill="#ffffff"/></svg><span class="sr-only">User Panel</span></a>
  </nav>
</header>

<main>
  <section class="hero">
    <div class="hero-inner">
      <div class="hero-slider" id="heroSlider" aria-label="AI and technology slider">
        <div class="hero-slide is-active">
          <img class="slide-image" src="images/media-generation-slider-ai-1-0-59ab8d95-8c65-4b68-a4f8-3f4f60c6f4f1.webp" alt="Artificial intelligence and technology">
          <div class="slide-text">
            <h2 class="slide-title">AI &amp; Technology</h2>
            <p class="slide-sub">Smart ideas · Modern tools</p>
            <p class="muted">Using today's technology to build work that is useful, modern and easy to use.</p>
          </div>
        </div>
        <div class="hero-slide">
          <img class="slide-image" src="images/media-generation-slider-tech-2-0-65d7dd84-8bb6-4226-bc60-d28d6ce8c6af.webp" alt="Modern technology">
          <div class="slide-text">
            <h2 class="slide-title">Modern Technology</h2>
            <p class="slide-sub">Web · Software · Digital</p>
            <p class="muted">Clean, fast and professional digital work — built for real people, not just screens.</p>
          </div>
        </div>
        <div class="hero-slide">
          <img class="slide-image" src="images/media-generation-slider-code-3-0-b1481f35-d15c-4c8e-8d10-84274e47183e.webp" alt="Software and code">
          <div class="slide-text">
            <h2 class="slide-title">Code &amp; Software</h2>
            <p class="slide-sub">Development · Problem solving</p>
            <p class="muted">From an idea to a working product — planned, built and tested properly.</p>
          </div>
        </div>
        <button class="slide-arrow slide-prev" type="button" aria-label="Previous slide">‹</button>
        <button class="slide-arrow slide-next" type="button" aria-label="Next slide">›</button>
        <div class="slide-dots" role="tablist" aria-label="Choose slide">
          <button class="slide-dot is-active" type="button" data-slide="0" aria-label="Slide 1"></button>
          <button class="slide-dot" type="button" data-slide="1" aria-label="Slide 2"></button>
          <button class="slide-dot" type="button" data-slide="2" aria-label="Slide 3"></button>
        </div>
      </div>
      <span class="tag">Personal Portfolio</span>
      <h1><?php echo htmlspecialchars($heroTitle); ?></h1>
      <p class="hero-credentials">MS in Software Engineering · BSc in Software Engineering</p>
      <p><?php echo htmlspecialchars($heroIntro); ?></p>
      <blockquote class="motivation"><?php echo htmlspecialchars($motivationQuote); ?></blockquote>
      <div class="intro-video">
        <video id="introVideo" poster="images/intro-poster-v2.jpg" preload="none" playsinline>
          <source src="videos/intro.mp4" type="video/mp4">
        </video>
        <button class="intro-play" id="introPlay" type="button" aria-label="Play introduction video">
          <span class="intro-play-icon">&#9654;</span>
          <span class="intro-play-text">Watch my introduction</span>
        </button>
      </div>
      <p>
        <a class="btn" href="services.php">My Services</a>
        <a class="btn" href="#contact">Work With Me</a>
      </p>
      <div class="hero-cards">
        <div class="hero-card">🎓 MS Software Engineering</div>
        <div class="hero-card">🎓 BSc in Software Engineering</div>
        <div class="hero-card">🎬 Video &amp; Voiceover</div>
        <div class="hero-card">🌐 Websites</div>
      </div>
    </div>
  </section>

  <?php if (!$db): ?>
    <section><p class="notice">We're having a technical issue at the moment — please try again later.</p></section>
  <?php endif; ?>

  <section id="about">
    <h2>About Me</h2>
    <p class="about-intro"><?php echo htmlspecialchars($aboutIntro); ?></p>
    <blockquote class="motivation"><?php echo htmlspecialchars($motivationQuote); ?></blockquote>
    <p><a class="btn" href="about.php">Read full About →</a></p>
  </section>

  <section id="services">
    <h2>Services</h2>
    <p>A few of the services I offer — see them all on the Services page.</p>
    <div class="grid">
      <?php
      $featured = ['website-design', 'video-editing', 'voiceover-scripts'];
      foreach ($featured as $slug):
        $s = $merged[$slug] ?? null;
        if (!$s) continue;
      ?>
        <div class="card service-card">
          <p class="service-card-icon"><?php echo htmlspecialchars($s['icon'] ?? '✦'); ?></p>
          <h3><?php echo htmlspecialchars($s['title']); ?></h3>
          <p><?php echo htmlspecialchars($s['description']); ?></p>
          <p><a href="service.php?slug=<?php echo urlencode($slug); ?>">View details →</a></p>
        </div>
      <?php endforeach; ?>
    </div>
    <p style="text-align:center"><a class="btn" href="services.php">View All Services →</a></p>
  </section>


  <section id="projects">
    <h2>Projects</h2>
    <p class="section-lead">Real systems I have built and work on — new projects are added here as they are completed.</p>
    <div class="projects-slider">
      <button type="button" class="slider-arrow slider-prev" aria-label="Previous projects">&#8249;</button>
      <div class="projects-track">
      <div class="card project-card">
        <img class="project-img" src="images/project-ajked-mis.webp" alt="AJKED MIS dashboard on a laptop" loading="lazy">
        <p class="project-tag">Government System</p>
        <h3>AJKED MIS — Department Management System</h3>
        <p>A complete management information system for the AJK Electricity Department: HR and employees, commercial data, damaged transformers and complaints, planning and network strength, and inventory / store stock. Every office sees only its own area, figures roll up from Sub-Division to Secretariat, and official reports print in proforma format with PDF download.</p>
        <p class="project-tech">PHP · MySQL · Role-based access · Reports &amp; Print</p>
        <p><a class="btn" href="#contact">Request a Demo →</a></p>
      </div>
      <div class="card project-card">
        <img class="project-img" src="images/project-vetx.webp" alt="Vet X pharmacy shop counter with stock and billing software" loading="lazy">
        <p class="project-tag">Business Software</p>
        <h3>Vet X Pharmacy Software</h3>
        <p>Pharmacy management software for a veterinary medicine shop: medicine stock with expiry tracking, sales and billing, and simple daily reports so the shop owner always knows what is in stock and what is expiring soon.</p>
        <p class="project-tech">Inventory · Billing · Expiry alerts · Reports</p>
        <p><a class="btn" href="#contact">Request a Demo →</a></p>
      </div>
      <div class="card project-card">
        <img class="project-img" src="images/project-restaurant.webp" alt="Zaiqa Restaurant dining hall with BBQ and biryani" loading="lazy">
        <p class="project-tag">Restaurant Website</p>
        <h3>Zaiqa Restaurant</h3>
        <p>Elegant restaurant website with a full menu, chef specials, gallery, guest reviews and online table booking with confirmation.</p>
        <p><a class="btn" href="https://zaiqa-restaurant-khaki.vercel.app" target="_blank" rel="noopener">Visit Website →</a></p>
      </div>
      <div class="card project-card">
        <img class="project-img" src="images/project-store.webp" alt="TechNest online tech store products" loading="lazy">
        <p class="project-tag">Online Store</p>
        <h3>TechNest Store</h3>
        <p>Complete online tech store with product search and filters, a working cart, checkout and order confirmation with order number.</p>
        <p><a class="btn" href="https://technest-store-nine.vercel.app" target="_blank" rel="noopener">Visit Website →</a></p>
      </div>
      <div class="card project-card">
        <img class="project-img" src="images/project-clinic.webp" alt="Shifa Care Clinic reception and waiting area" loading="lazy">
        <p class="project-tag">Clinic Website</p>
        <h3>Shifa Care Clinic</h3>
        <p>Clinic website with departments, doctor profiles with fees and timings, and online appointment booking with token number.</p>
        <p><a class="btn" href="https://shifa-care-clinic-two.vercel.app" target="_blank" rel="noopener">Visit Website →</a></p>
      </div>
      </div>
      <button type="button" class="slider-arrow slider-next" aria-label="Next projects">&#8250;</button>
    </div>
    <div class="slider-dots"></div>
  </section>

  <section id="skills">
    <h2>Skills</h2>
    <p class="section-lead">Tools and skills I use every day to deliver clean, professional work.</p>
    <div class="skill-chips">
      <span>Web Development</span><span>Chatbot Development</span>
      <span>Machine Learning</span><span>Deep Learning</span><span>Computer Vision</span><span>Image Processing</span>
      <span>Video Editing</span>
    </div>
  </section>

  <section id="process">
    <h2>How I Work</h2>
    <p class="section-lead">A simple, honest process — no confusion, no hidden steps.</p>
    <div class="grid steps-grid">
      <div class="card"><h3>1 · Tell Me</h3><p>Send your idea through the contact form or your user panel, with as much detail as you can.</p></div>
      <div class="card"><h3>2 · Plan</h3><p>I confirm the scope, price range and timeline before any work starts.</p></div>
      <div class="card"><h3>3 · Build</h3><p>You get updates in your portal, and you can reply there at any time.</p></div>
      <div class="card"><h3>4 · Deliver</h3><p>Final work is delivered, checked with you, and revised on the main message if needed.</p></div>
    </div>
  </section>

  <section id="contact">
    <h2>Contact / Inquiry</h2>
    <p><?php echo htmlspecialchars($contactNotice); ?></p>
    <p class="muted">No account needed — just ask your question here. Use your real email address: a 6-digit code will be sent to it, and your inquiry reaches the admin only after you enter that code. Dummy or example addresses are not accepted. If you want the admin's reply to appear in your own panel, register in the User Panel with this same email address.</p>
    <form method="post" action="index.php#contact">
    <?php echo csrf_field(); ?>
      <label style="display:none" aria-hidden="true">Leave this blank <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
      <label>Name <input type="text" name="name" required></label>
      <label>Email <input type="email" name="email" required></label>
      <label>Service
        <select name="service">
          <option value="">— Choose a service —</option>
          <?php foreach (service_catalogue() as $slug => $s): ?>
            <option value="<?php echo htmlspecialchars($s['title']); ?>" <?php echo ($preselected === $slug || $preselected === $s['title']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['title']); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Message <textarea name="message" rows="4" required></textarea></label>
      <button class="btn" type="submit">Send Inquiry</button>
    </form>
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $cName = trim($_POST['name'] ?? '');
        $cEmail = trim($_POST['email'] ?? '');
        $cService = trim($_POST['service'] ?? '');
        $cMessage = trim($_POST['message'] ?? '');
        if (honeypot_filled()) {
            // Bot filled the hidden field: pretend success, save nothing.
            echo '<p>Thank you — a 6-digit code has been sent to your email. Please enter it on the verification page. Your inquiry will reach the admin only after you enter the code.</p>';
        } elseif (!csrf_verify()) {
            echo '<p class="notice">Security check failed — please reload the page and try again.</p>';
        } elseif (!rate_limit_allow($db, 'contact', 5, 600)) {
            echo '<p class="notice">Too many inquiries from this address in a short time. Please wait 10 minutes and try again.</p>';
        } elseif (!$db) {
            echo '<p class="notice">Your inquiry could not be saved right now — please try again later.</p>';
        } elseif ($cName === '' || !filter_var($cEmail, FILTER_VALIDATE_EMAIL) || $cMessage === '') {
            echo '<p class="notice">Please enter your name, a valid email address, and a message.</p>';
        } else {
            list($emailOk, $emailReason) = inquiry_email_is_real($cEmail, $reason);
            if (!$emailOk) {
                echo '<p class="notice">' . htmlspecialchars($emailReason) . '</p>';
            } else {
                list($newId, $token) = inquiry_create_pending($db, $cName, $cEmail, $cService, $cMessage);
                if ($newId === 0) {
                    echo '<p class="notice">Something went wrong saving your inquiry. Please try again.</p>';
                } else {
                    $inquiry = ['id' => $newId, 'name' => $cName, 'email' => $cEmail, 'service' => $cService, 'message' => $cMessage, 'verify_token' => $token];
                    if ($token === '') {
                        echo '<p class="notice">Your inquiry was saved, but verification is not set up yet. The admin will still see it in the Inquiries list.</p>';
                    } else {
                        list($sent, $mailErr) = send_inquiry_verification_email($db, $inquiry);
                        if ($sent) {
                            echo '<p>Thank you — a 6-digit code has been sent to your email. Please enter it on the <a href="verify-inquiry.php">verification page</a> (it works for 15 minutes). Your inquiry will reach the admin only after you enter the code. If you register in the User Panel with this same email, admin replies will appear in your portal.</p>';
                        } else {
                            echo '<p class="notice">Your inquiry was saved, but the verification email could not be sent (' . htmlspecialchars($mailErr) . '). Please ask for a new code on the <a href="verify-inquiry.php">verification page</a> and try again.</p>';
                        }
                    }
                }
            }
        }
    }
    ?>
  </section>
</main>

<footer>
  <p>© Umer Sajid · MS Software Engineering · BSc in Software Engineering</p>
  <p><a href="about.php">About</a> · <a href="services.php">Services</a> · <a href="blog.php">Blog</a> · <a href="user/login.php">User Panel</a></p>
  <p class="footer-admin"><a href="admin/login.php">Admin</a></p>
</footer>
<script src="js/script.js?v=3"></script>
<script src="js/assistant.js"></script>
</body>
</html>
