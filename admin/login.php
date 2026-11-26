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
    <h1 class="h3 mb-3">Administrator login</h1>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" required autocomplete="username" autofocus></div>
      <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary w-100" type="submit">Log in</button>
    </form>
    <p class="small text-muted mt-3 mb-0">The first administrator is created from the command line: <code>php scripts/create_admin.php</code></p>
  </div>
</div></div>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
