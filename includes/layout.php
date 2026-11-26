<?php
declare(strict_types=1);
/* Shared page chrome. $o: title, area (public|admin), active, scripts[] */

function render_header(array $o): void
{
    $title  = $o['title'] ?? 'Visitor Photo Slideshow';
    $area   = $o['area'] ?? 'public';
    $active = $o['active'] ?? '';
    $visitor = $area === 'public' ? current_visitor() : null;
    $nav = function (string $key, string $href, string $label) use ($active): string {
        return '<li class="nav-item"><a class="nav-link' . ($active === $key ? ' active' : '') . '" href="' . e(url($href)) . '"'
             . ($active === $key ? ' aria-current="page"' : '') . '>' . e($label) . '</a></li>';
    };
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; script-src 'self' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; frame-ancestors 'self'");
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Visitor Photo Slideshow</title>
<?php if (session_status() === PHP_SESSION_ACTIVE): ?><meta name="csrf-token" content="<?= e(csrf_token()) ?>"><?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="area-<?= e($area) ?>">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>
<nav class="navbar navbar-expand-md app-nav" aria-label="Main navigation">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= e(url($area === 'admin' ? 'admin/index.php' : 'index.php')) ?>"><span class="brand-dot" aria-hidden="true"></span>Visitor Photo Slideshow</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto align-items-md-center gap-md-1">
<?php if ($area === 'admin'): ?>
        <?php if (!empty($o['admin'])): ?>
        <?= $nav('dashboard', 'admin/index.php', 'Dashboard') ?>
        <?= $nav('visitors', 'admin/visitors.php', 'Visitors') ?>
        <?= $nav('photos', 'admin/photos.php', 'Photos') ?>
        <?= $nav('settings', 'admin/settings.php', 'Settings') ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('slideshow.php')) ?>" target="_blank" rel="noopener">TV slideshow ↗</a></li>
        <li class="nav-item">
          <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-sm btn-outline-light ms-md-2" type="submit">Log out (<?= e($o['admin']['username']) ?>)</button></form>
        </li>
        <?php endif; ?>
<?php else: ?>
        <?= $nav('home', 'index.php', 'Home') ?>
        <?= $nav('register', 'register.php', 'New visitor') ?>
        <?= $nav('login', 'login.php', 'Returning visitor') ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('slideshow.php')) ?>" target="_blank" rel="noopener">TV slideshow ↗</a></li>
        <?php if ($visitor): ?>
        <?= $nav('mine', 'visitor.php', 'My photos') ?>
        <li class="nav-item">
          <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-sm btn-outline-light ms-md-2" type="submit">Sign out</button></form>
        </li>
        <?php else: ?>
        <?= $nav('admin', 'admin/login.php', 'Admin') ?>
        <?php endif; ?>
<?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main id="main" class="container py-4 py-md-5">
<?php
    if (session_status() === PHP_SESSION_ACTIVE) {
        foreach (take_flashes() as $f) {
            echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">' . e($f['msg'])
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        }
    }
}

function render_footer(array $o = []): void
{
    $area = $o['area'] ?? 'public';
    ?>
</main>
<footer class="app-footer py-4">
  <div class="container small d-flex flex-wrap justify-content-between gap-2">
    <span>Visitor Photo Slideshow System · MCA Assignment 1</span>
    <span>Photos you consent to are shown on a public screen. <a href="<?= e(url('index.php#privacy')) ?>">Privacy information</a></span>
  </div>
</footer>
<div id="toasts" class="toast-stack" aria-live="polite" aria-atomic="true"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach (($o['scripts'] ?? []) as $s): ?><script src="<?= e(url($s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
