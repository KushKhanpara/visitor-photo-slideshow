<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
if (current_admin()) redirect('admin/index.php');

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (rate_limited('admin_login', 5, 900)) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM admins WHERE username = ?');
        $st->execute([$user]);
        $row = $st->fetch();
        // Unknown user: still perform one bcrypt hash so response time does not reveal which usernames exist.
        $valid = false;
        if ($row) {
            $valid = password_verify($pass, $row['password_hash']);
        } else {
            password_hash($pass, PASSWORD_DEFAULT);
        }
        if ($valid) {
            rate_clear('admin_login');
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$row['id'];
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
            redirect('admin/index.php');
        }
        rate_hit('admin_login');
        $error = 'Invalid username or password.';
    }
}
render_header(['title' => 'Admin login', 'area' => 'admin']);
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
  <div class="card-soft p-4 p-md-5 fade-in">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="h3 mb-0">Administrator login</h1>
      <span class="badge bg-secondary-subtle text-secondary border px-3 py-2 rounded-pill">Staff Portal</span>
    </div>
    <p class="text-muted">Sign in to manage visitors, view consent status, review removal requests, and customize TV settings.</p>

    <!-- One-Click Demo Admin Card -->
    <div class="demo-box p-3 mb-4 rounded-3 border bg-light-subtle">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <span class="badge text-bg-warning mb-1">⚡ Quick Demo Admin</span>
          <div class="small text-body">User: <strong>admin</strong> · Pass: <strong>AdminPassword123!</strong></div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnFillAdmin">
          Fill Demo Login
        </button>
      </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" id="adminLoginForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label class="form-label fw-semibold" for="username">Username</label>
        <input class="form-control form-control-lg" id="username" name="username" required autocomplete="username" autofocus>
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold" for="password">Password</label>
        <input class="form-control form-control-lg" id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary btn-lg w-100 shadow-sm" type="submit">Sign in to Dashboard →</button>
    </form>
    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top small text-muted">
      <span>Visitor at the event? <a href="<?= e(url('index.php')) ?>" class="text-decoration-none">Back to Home</a></span>
      <a href="<?= e(url('slideshow.php')) ?>" target="_blank" class="text-decoration-none">Watch TV ↗</a>
    </div>
  </div>
</div></div>
<script>
document.getElementById('btnFillAdmin')?.addEventListener('click', function() {
  var u = document.getElementById('username');
  var p = document.getElementById('password');
  if (u && p) {
    u.value = 'admin';
    p.value = 'AdminPassword123!';
    p.focus();
  }
});
</script>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
