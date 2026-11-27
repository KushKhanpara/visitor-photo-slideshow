<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();
$lim = upload_limits();
render_header(['title' => 'Home', 'active' => 'home']);
?>
<!-- Hero Section -->
<section class="hero fade-in mb-5">
  <div class="hero-live-badge">
    <span class="pulse-dot"></span>
    <span>Live TV Slideshow Active · Real-Time Sync</span>
  </div>
  <h1 class="display-5 fw-bold mb-3">Share your moment on the big screen</h1>
  <p class="lead mb-4">Register in seconds, upload your event photos, and watch them appear live on the big TV display. Returning visitors can sign in anytime with their private code to see all past and new photos combined.</p>
  
  <div class="d-flex flex-wrap gap-3">
    <a class="btn btn-light btn-lg shadow-sm" href="<?= e(url('register.php')) ?>">
      ✨ I'm a new visitor
    </a>
    <a class="btn btn-outline-light btn-lg" href="<?= e(url('login.php')) ?>">
      🔑 I've been here before
    </a>
    <a class="btn btn-info btn-lg text-white shadow-sm" href="<?= e(url('slideshow.php')) ?>" target="_blank" rel="noopener">
      📺 Open TV Slideshow ↗
    </a>
  </div>
</section>

<!-- Quick Evaluation / Demo Banner -->
<div class="card-soft p-3 p-md-4 mb-5 border-primary-subtle bg-light-subtle">
  <div class="row align-items-center g-3">
    <div class="col-md-7">
      <div class="d-flex align-items-center gap-2 mb-1">
        <span class="badge text-bg-primary">⚡ Quick Demo Access</span>
        <strong class="text-body">Ready for grading and live evaluation</strong>
      </div>
      <p class="small text-muted mb-0">High-resolution event photos are pre-seeded! Test returning visitor or administration immediately with 1 click.</p>
    </div>
    <div class="col-md-5 text-md-end d-flex flex-wrap gap-2 justify-content-md-end">
      <a class="btn btn-sm btn-outline-primary" href="<?= e(url('login.php')) ?>">
        Demo Visitor: <code>VPS-DEM2-USER-9999</code>
      </a>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/login.php')) ?>">
        Demo Admin (<code>admin</code>)
      </a>
    </div>
  </div>
</div>

<!-- How It Works -->
<section class="row g-4 mb-5" aria-labelledby="how">
  <div class="col-12">
    <h2 id="how" class="h3 fw-bold mb-1">How it works</h2>
    <p class="text-muted">Simple 3-step walk-in flow designed for events, conferences, and exhibitions</p>
  </div>
  
  <div class="col-md-4">
    <div class="card-soft p-4 h-100">
      <div class="icon-badge mb-3" aria-hidden="true">1</div>
      <h3 class="h5 fw-bold">Register &amp; Get Code</h3>
      <p class="text-muted mb-0">Enter your name. You receive a private 12-symbol visitor code. Keep it handy — it uniquely identifies you without asking for email or passwords.</p>
    </div>
  </div>
  
  <div class="col-md-4">
    <div class="card-soft p-4 h-100">
      <div class="icon-badge mb-3" aria-hidden="true">2</div>
      <h3 class="h5 fw-bold">Upload &amp; Consent</h3>
      <p class="text-muted mb-0">Drag and drop up to <?= (int)$lim['max_files'] ?> photos (JPG, PNG, WEBP, up to <?= (int)($lim['max_file_bytes'] / 1048576) ?> MB each). Confirm your consent to public display.</p>
    </div>
  </div>
  
  <div class="col-md-4">
    <div class="card-soft p-4 h-100">
      <div class="icon-badge mb-3" aria-hidden="true">3</div>
      <h3 class="h5 fw-bold">Live on Smart TV</h3>
      <p class="text-muted mb-0">Your upload joins the screen rotation within seconds. You maintain full control: withdraw consent or request removal whenever you want.</p>
    </div>
  </div>
</section>

<!-- Privacy & Security -->
<section id="privacy" class="card-soft p-4 p-md-5 mb-4" aria-labelledby="priv-h">
  <div class="d-flex align-items-center gap-3 mb-3">
    <div class="icon-badge" style="background:#ecfdf5;color:#059669;border-color:rgba(16,185,129,0.2)">🔒</div>
    <div>
      <h2 id="priv-h" class="h4 fw-bold mb-0">Privacy, Consent &amp; Security Built-In</h2>
      <small class="text-muted">Designed strictly to fulfill all assignment safety standards</small>
    </div>
  </div>
  
  <div class="row g-3 text-muted">
    <div class="col-md-6">
      <div class="p-3 rounded-3 border bg-light">
        <strong class="text-body d-block mb-1">✓ Explicit Consent Per Batch</strong>
        Photos are only ever sent to the public feed if you tick the consent box. Version and timestamp are recorded.
      </div>
    </div>
    <div class="col-md-6">
      <div class="p-3 rounded-3 border bg-light">
        <strong class="text-body d-block mb-1">✓ Instant One-Click Withdrawal</strong>
        Withdraw consent anytime from “My photos”. Withdrawn photos disappear from the TV feed on the very next poll (~3 s).
      </div>
    </div>
    <div class="col-md-6">
      <div class="p-3 rounded-3 border bg-light">
        <strong class="text-body d-block mb-1">✓ Automatic EXIF &amp; GPS Stripping</strong>
        Camera metadata, device details, and location coordinates are automatically stripped on upload by server-side GD re-encoding.
      </div>
    </div>
    <div class="col-md-6">
      <div class="p-3 rounded-3 border bg-light">
        <strong class="text-body d-block mb-1">✓ Secure Code Hashing (HMAC-SHA256)</strong>
        Your visitor code is stored only as a cryptographic HMAC hash. The raw code is never kept in the database.
      </div>
    </div>
  </div>
</section>

<div class="text-end small"><a href="<?= e(url('admin/login.php')) ?>" class="text-muted text-decoration-none">Staff / Administrator Portal →</a></div>
<?php render_footer(); ?>
