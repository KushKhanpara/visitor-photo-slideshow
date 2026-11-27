<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();
$visitor = require_visitor_page();
if (isset($_GET['ack'])) { unset($_SESSION['new_code']); redirect('visitor.php'); }
$lim = upload_limits();
render_header(['title' => 'My photos', 'active' => 'mine']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 p-4 rounded-4 bg-white border shadow-sm">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <h1 class="h3 fw-bold mb-0">Hello, <?= e($visitor['name']) ?></h1>
      <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill small">Active Visitor</span>
    </div>
    <p class="text-muted mb-0">Private visitor code ending in <strong>••••<?= e($visitor['code_hint']) ?></strong> · Member since <?= e(date('d M Y', strtotime($visitor['created_at']))) ?></p>
  </div>
  <a class="btn btn-outline-primary fw-semibold px-3 py-2 shadow-sm" href="<?= e(url('slideshow.php')) ?>" target="_blank" rel="noopener">
    📺 Open Live TV Slideshow ↗
  </a>
</div>

<?php if (!empty($_SESSION['new_code'])): ?>
<div class="alert alert-warning border-warning-subtle shadow-sm d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>Your visitor code is <strong class="fs-5 fw-mono text-dark"><?= e($_SESSION['new_code']) ?></strong>. Save this code to sign in and view your photos anytime.</div>
  <a href="<?= e(url('visitor.php?ack=1')) ?>" class="btn btn-sm btn-warning fw-semibold">Dismiss</a>
</div>
<?php endif; ?>

<section class="card-soft p-4 mb-5" aria-labelledby="up-h">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h2 id="up-h" class="h5 fw-bold mb-0">Upload New Photos</h2>
    <span class="badge text-bg-light border text-muted">Batch limit: <?= (int)$lim['max_files'] ?> files / max <?= (int)($lim['max_file_bytes'] / 1048576) ?> MB</span>
  </div>
  <div id="uploader" data-api="<?= e(url('api/upload.php')) ?>" data-max-files="<?= (int)$lim['max_files'] ?>" data-max-bytes="<?= (int)$lim['max_file_bytes'] ?>">
    <div class="dropzone mb-3" id="dropzone" tabindex="0" role="button" aria-label="Choose photos to upload">
      <div class="dropzone-icon" aria-hidden="true">📸</div>
      <h3 class="h6 fw-bold mb-1">Drop your photos here or click to browse</h3>
      <div class="small text-muted">Supports JPG, PNG or WEBP · up to <?= (int)($lim['max_file_bytes'] / 1048576) ?> MB each</div>
      <input type="file" id="fileInput" class="d-none" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
    </div>
    <ul id="fileList" class="list-unstyled small mb-3" aria-live="polite"></ul>
    <div class="form-check p-3 rounded-3 bg-light-subtle border mb-3">
      <input class="form-check-input ms-0 me-2" type="checkbox" id="consent">
      <label class="form-check-label text-dark fw-medium" for="consent">
        <strong>I consent</strong> to these photos being displayed publicly on the live event TV screen.
        <div class="small text-muted fw-normal mt-1">I confirm I have rights to share these images and that individuals in them are aware. Consent can be revoked anytime below.</div>
      </label>
    </div>
    <div id="progressWrap" class="mb-3 d-none">
      <div class="progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" style="height: 12px; border-radius: 999px;">
        <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width:0%">0%</div>
      </div>
    </div>
    <button id="uploadBtn" class="btn btn-primary btn-lg shadow-sm" type="button" disabled>
      Upload &amp; Display On TV Screen
    </button>
    <div id="results" class="mt-3" aria-live="polite"></div>
  </div>
</section>

<section aria-labelledby="mine-h">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 id="mine-h" class="h5 mb-0">Your photos</h2>
    <span id="photoCount" class="badge text-bg-secondary"></span>
  </div>
  <div id="photoGrid" class="row g-3" data-list="<?= e(url('api/my_photos.php')) ?>" data-action="<?= e(url('api/photo_action.php')) ?>" data-img="<?= e(url('api/image.php')) ?>">
    <?php for ($i = 0; $i < 4; $i++): ?><div class="col-6 col-md-4 col-lg-3"><div class="skeleton"></div></div><?php endfor; ?>
  </div>
  <p class="small text-muted mt-3">“On screen” photos are in the live slideshow. “Withdrawn” and “Removal requested” photos are hidden from the public screen immediately.</p>
</section>
<?php render_footer(['scripts' => ['assets/js/visitor.js']]); ?>
