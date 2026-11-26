<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$admin = require_admin();
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $dur = filter_var($_POST['slideshow_duration'] ?? '', FILTER_VALIDATE_INT);
        $title = trim((string)($_POST['event_title'] ?? ''));
        if ($dur === false || $dur < 3 || $dur > 300) $errors[] = 'Duration must be a whole number between 3 and 300 seconds.';
        if ($title === '' || mb_strlen($title) > 80) $errors[] = 'Display title must be 1–80 characters.';
        if (!$errors) {
            set_setting('slideshow_duration', (string)$dur);
            set_setting('show_caption', isset($_POST['show_caption']) ? '1' : '0');
            set_setting('event_title', $title);
            flash('success', 'Settings saved. The TV slideshow picks them up automatically.');
            redirect('admin/settings.php');
        }
    }
}
$s = get_settings();
$lim = upload_limits();
render_header(['title' => 'Settings', 'area' => 'admin', 'admin' => $admin, 'active' => 'settings']);
?>
<h1 class="h3 mb-4">Settings</h1>
<div class="row g-4">
<div class="col-lg-7"><div class="card-soft p-4">
  <?php foreach ($errors as $er): ?><div class="alert alert-danger" role="alert"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="mb-3"><label class="form-label" for="d">Seconds each photo is shown</label>
      <input class="form-control" id="d" name="slideshow_duration" type="number" min="3" max="300" required value="<?= e($_POST['slideshow_duration'] ?? $s['slideshow_duration']) ?>"><div class="form-text">Default 8. Applies from the next slide; the TV page does not need a refresh.</div></div>
    <div class="mb-3"><label class="form-label" for="t">Display title (shown on the empty screen)</label>
      <input class="form-control" id="t" name="event_title" maxlength="80" required value="<?= e($_POST['event_title'] ?? $s['event_title']) ?>"></div>
    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="c" name="show_caption" value="1"<?= $s['show_caption'] === '1' ? ' checked' : '' ?>>
      <label class="form-check-label" for="c">Show the visitor's first name under each photo</label><div class="form-text">Off by default for privacy.</div></div>
    <button class="btn btn-primary" type="submit">Save settings</button>
  </form></div></div>
<div class="col-lg-5"><div class="card-soft p-4">
  <h2 class="h6">Server limits (read-only)</h2>
  <p class="small text-muted">Configured in <code>.env</code> and <code>php.ini</code>.</p>
  <dl class="small mb-0">
    <dt>Max file size</dt><dd><?= e(format_bytes($lim['max_file_bytes'])) ?></dd>
    <dt>Max files per request</dt><dd><?= (int)$lim['max_files'] ?></dd>
    <dt>Max photos per visitor</dt><dd><?= (int)$lim['max_per_visitor'] ?></dd>
    <dt>GD image library (EXIF stripping)</dt><dd><?= extension_loaded('gd') ? '<span class="text-success">Available</span>' : '<span class="text-danger">Missing — originals stored unchanged</span>' ?></dd>
    <dt>PHP upload_max_filesize / post_max_size</dt><dd><?= e((string)ini_get('upload_max_filesize')) ?> / <?= e((string)ini_get('post_max_size')) ?></dd>
    <dt>PHP max_file_uploads</dt><dd><?= e((string)ini_get('max_file_uploads')) ?></dd>
  </dl></div></div>
</div>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
