<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();

$error = null;
$name = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = (string)($_POST['name'] ?? '');
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (rate_limited('register', 10, 3600)) {
        $error = 'Too many registrations from your network. Please try again later.';
    } else {
        [$ok, $res] = validate_visitor_name($name);
        if (!$ok) {
            $error = $res;
        } else {
            [$id, $code] = create_visitor($res);
            rate_hit('register');
            session_regenerate_id(true);
            $_SESSION['visitor_id'] = $id;
            $_SESSION['new_code'] = $code;
            redirect('register.php?done=1');
        }
    }
}

$newCode = (isset($_GET['done']) && !empty($_SESSION['new_code']) && current_visitor()) ? (string)$_SESSION['new_code'] : null;
render_header(['title' => 'New visitor', 'active' => 'register']);
?>
<div class="row justify-content-center"><div class="col-lg-7">
<?php if ($newCode): ?>
  <div class="card-soft p-4 p-md-5 fade-in">
    <h1 class="h3">Welcome, <?= e(current_visitor()['name']) ?>! 🎉</h1>
    <p class="text-muted">This is your personal <strong>visitor code</strong>. You need it to sign in again and see or manage your photos.</p>
    <div id="codeBox" class="visitor-code mb-3" aria-label="Your visitor code"><?= e($newCode) ?></div>
    <div class="alert alert-warning small">Save it now — for security we only store a one-way hash, so we <strong>cannot show it to you again</strong> or recover it.</div>
    <div class="d-flex flex-wrap gap-2">
      <button class="btn btn-outline-primary" type="button" data-copy="#codeBox">Copy code</button>
      <button class="btn btn-outline-secondary" type="button" data-print>Print code</button>
      <a class="btn btn-primary ms-md-auto" href="<?= e(url('visitor.php?ack=1')) ?>">I've saved it — upload photos →</a>
    </div>
  </div>
<?php else: ?>
  <div class="card-soft p-4 p-md-5 fade-in">
    <h1 class="h3">New visitor</h1>
    <p class="text-muted">Enter your name. We will create a private visitor code for you.</p>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label for="name" class="form-label">Your name</label>
        <input class="form-control form-control-lg" id="name" name="name" value="<?= e($name) ?>" maxlength="60" minlength="2" required autocomplete="name" autofocus>
        <div class="form-text">Names are not unique identifiers — your visitor code is what identifies you.</div>
      </div>
      <button class="btn btn-primary btn-lg w-100" type="submit">Create my visitor code</button>
    </form>
    <p class="small text-muted mt-3 mb-0">Already registered? <a href="<?= e(url('login.php')) ?>">Sign in with your code</a>.</p>
  </div>
<?php endif; ?>
</div></div>
<?php render_footer(); ?>
