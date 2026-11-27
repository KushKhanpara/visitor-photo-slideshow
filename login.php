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
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="h3 mb-0">Welcome back</h1>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">Returning Visitor</span>
    </div>
    <p class="text-muted">Enter the personal visitor code you received when you registered to view or upload more photos.</p>

    <!-- One-Click Demo Visitor Card -->
    <div class="demo-box p-3 mb-4 rounded-3 border bg-light-subtle">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <span class="badge text-bg-info mb-1">⚡ Quick Demo Visitor</span>
          <div class="small fw-semibold text-body">Aarav Sharma (VIP Guest)</div>
          <code class="text-primary fw-bold" id="demoCodeText">VPS-DEM2-USER-9999</code>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnFillDemo">
          Fill Demo Code
        </button>
      </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" id="loginForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-4">
        <label for="code" class="form-label fw-semibold">Visitor code</label>
        <input class="form-control form-control-lg text-uppercase fw-mono" id="code" name="code" placeholder="VPS-XXXX-XXXX-XXXX" maxlength="40" required autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
      </div>
      <button class="btn btn-primary btn-lg w-100 shadow-sm" type="submit">Show my photos →</button>
    </form>
    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top small text-muted">
      <span>New to the event? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Register here</a></span>
      <a href="<?= e(url('slideshow.php')) ?>" target="_blank" class="text-decoration-none">Watch TV ↗</a>
    </div>
  </div>
</div></div>
<script>
document.getElementById('btnFillDemo')?.addEventListener('click', function() {
  var codeIn = document.getElementById('code');
  if (codeIn) {
    codeIn.value = 'VPS-DEM2-USER-9999';
    codeIn.focus();
  }
});
</script>
<?php render_footer(); ?>
