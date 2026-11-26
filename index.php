<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();
$lim = upload_limits();
render_header(['title' => 'Home', 'active' => 'home']);
?>
<section class="hero fade-in mb-5">
  <h1 class="display-5 fw-bold mb-3">Share your moment on the big screen</h1>
  <p class="lead mb-4">Register, upload your photos and watch them appear on the live slideshow within seconds. Come back any time with your personal visitor code and all your earlier photos will play again.</p>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-light btn-lg" href="<?= e(url('register.php')) ?>">I'm a new visitor</a>
    <a class="btn btn-outline-light btn-lg" href="<?= e(url('login.php')) ?>">I've been here before</a>
    <a class="btn btn-outline-light btn-lg" href="<?= e(url('slideshow.php')) ?>" target="_blank" rel="noopener">Open TV slideshow ↗</a>
  </div>
</section>

<section class="row g-4 mb-5" aria-labelledby="how">
  <h2 id="how" class="visually-hidden">How it works</h2>
  <div class="col-md-4"><div class="card-soft p-4 h-100"><div class="icon-badge mb-3" aria-hidden="true">1</div><h3 class="h5">Register</h3><p class="text-muted mb-0">Tell us your name. You receive a private visitor code — keep it safe; it is how we recognise you next time.</p></div></div>
  <div class="col-md-4"><div class="card-soft p-4 h-100"><div class="icon-badge mb-3" aria-hidden="true">2</div><h3 class="h5">Upload &amp; consent</h3><p class="text-muted mb-0">Choose up to <?= (int)$lim['max_files'] ?> photos at a time (JPG, PNG or WEBP, max <?= (int)($lim['max_file_bytes'] / 1048576) ?> MB each) and confirm you agree to public display.</p></div></div>
  <div class="col-md-4"><div class="card-soft p-4 h-100"><div class="icon-badge mb-3" aria-hidden="true">3</div><h3 class="h5">Watch it play</h3><p class="text-muted mb-0">Your photos join the live slideshow automatically. You can withdraw consent or request removal whenever you like.</p></div></div>
</section>

<section id="privacy" class="card-soft p-4 mb-4" aria-labelledby="priv-h">
  <h2 id="priv-h" class="h4">Privacy &amp; consent</h2>
  <ul class="mb-0 text-muted">
    <li>Photos are shown on a <strong>public screen</strong> only if you tick the consent box when uploading.</li>
    <li>You can <strong>withdraw consent</strong> at any time from “My photos”; the photo leaves the slideshow within a few seconds.</li>
    <li>You can <strong>request removal</strong>; the photo is hidden immediately and an administrator deletes it.</li>
    <li>Location and camera metadata (EXIF) are removed from uploaded photos where the server supports it.</li>
    <li>Your visitor code is stored only as a one-way hash. Anyone who knows your code can manage your photos, so do not share it.</li>
  </ul>
</section>
<div class="text-end small"><a href="<?= e(url('admin/login.php')) ?>">Administrator login</a></div>
<?php render_footer(); ?>
