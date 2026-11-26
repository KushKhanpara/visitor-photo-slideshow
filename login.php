<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();

if (current_visitor()) redirect('visitor.php');

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (rate_limited('code_login', 10, 900)) {
        $error = 'Too many unsuccessful attempts. Please wait 15 minutes and try again.';
    } else {
        $found = find_visitor_by_code((string)($_POST['code'] ?? ''));
        if ($found === null) {
            rate_hit('code_login');
            $error = 'That code was not recognised. Check it and try again (letters and numbers, e.g. VPS-ABCD-EFGH-JKLM).';
        } else {
            rate_clear('code_login');
            session_regenerate_id(true);
            $_SESSION['visitor_id'] = (int)$found['id'];
            db()->prepare('UPDATE visitors SET last_login_at = NOW() WHERE id = ?')->execute([$found['id']]);
            flash('success', 'Welcome back, ' . $found['name'] . '! Your earlier photos are still in the slideshow.');
            redirect('visitor.php');
        }
    }
}
render_header(['title' => 'Returning visitor', 'active' => 'login']);
?>
<div class="row justify-content-center"><div class="col-lg-6">
  <div class="card-soft p-4 p-md-5 fade-in">
    <h1 class="h3">Welcome back</h1>
    <p class="text-muted">Enter the visitor code you received when you registered.</p>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label for="code" class="form-label">Visitor code</label>
        <input class="form-control form-control-lg text-uppercase" id="code" name="code" placeholder="VPS-XXXX-XXXX-XXXX" maxlength="40" required autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
      </div>
      <button class="btn btn-primary btn-lg w-100" type="submit">Show my photos</button>
    </form>
    <p class="small text-muted mt-3 mb-0">Lost your code? Ask an administrator at the event — a name alone cannot be used to look you up. New here? <a href="<?= e(url('register.php')) ?>">Register</a>.</p>
  </div>
</div></div>
<?php render_footer(); ?>
