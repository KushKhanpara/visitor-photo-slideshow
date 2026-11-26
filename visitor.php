<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();
$visitor = require_visitor_page();
if (isset($_GET['ack'])) { unset($_SESSION['new_code']); redirect('visitor.php'); }
$lim = upload_limits();
render_header(['title' => 'My photos', 'active' => 'mine']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Hello, <?= e($visitor['name']) ?></h1>
    <p class="text-muted mb-0">Visitor code ending <strong>••••<?= e($visitor['code_hint']) ?></strong> · member since <?= e(date('d M Y', strtotime($visitor['created_at']))) ?></p>
  </div>
  <a class="btn btn-outline-primary" href="<?= e(url('slideshow.php')) ?>" target="_blank" rel="noopener">Watch the TV slideshow ↗</a>
</div>

<?php if (!empty($_SESSION['new_code'])): ?>
<div class="alert alert-warning">Your visitor code is <strong><?= e($_SESSION['new_code']) ?></strong>. Save it — you need it to return. <a href="<?= e(url('visitor.php?ack=1')) ?>" class="alert-link">Dismiss</a></div>
<?php endif; ?>

<section class="card-soft p-4 mb-4" aria-labelledby="up-h">
  <h2 id="up-h" class="h5">Upload photos</h2>
  <div id="uploader" data-api="<?= e(url('api/upload.php')) ?>" data-max-files="<?= (int)$lim['max_files'] ?>" data-max-bytes="<?= (int)$lim['max_file_bytes'] ?>">
    <div class="dropzone mb-3" id="dropzone" tabindex="0" role="button" aria-label="Choose photos to upload">
      <div class="fs-1" aria-hidden="true">📷</div>
      <strong>Drop photos here or click to choose</strong>
      <div class="small text-muted">JPG, PNG or WEBP · up to <?= (int)($lim['max_file_bytes'] / 1048576) ?> MB each · <?= (int)$lim['max_files'] ?> files per upload batch</div>
      <input type="file" id="fileInput" class="d-none" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
    </div>
    <ul id="fileList" class="list-unstyled small mb-3" aria-live="polite"></ul>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" id="consent">
      <label class="form-check-label" for="consent">
        <strong>I consent</strong> to these photos being shown on a public screen (TV/computer display) at this event.
        I confirm I have the right to share them and that anyone identifiable in them is aware. I can withdraw consent at any time.
      </label>
    </div>
    <div id="progressWrap" class="mb-3 d-none">
      <div class="progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100"><div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%">0%</div></div>
    </div>
    <button id="uploadBtn" class="btn btn-primary" type="button" disabled>Upload selected photos</button>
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
