<?php
declare(strict_types=1);
/* Full-screen TV / computer display. Public page, no session, no Bootstrap: lightweight for Smart TV browsers. */
require __DIR__ . '/includes/bootstrap.php';
$settings = get_settings();
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'");
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($settings['event_title']) ?> · Live slideshow</title>
<link rel="stylesheet" href="<?= e(url('assets/css/slideshow.css')) ?>">
</head>
<body>
<div id="stage" data-api="<?= e(url('api/slideshow.php')) ?>" data-img="<?= e(url('api/image.php')) ?>" data-poll="3000">
  <img id="layerA" class="layer" alt="" aria-hidden="true">
  <img id="layerB" class="layer" alt="" aria-hidden="true">
  <div id="caption" class="caption" hidden></div>
  <div id="empty" class="empty" hidden>
    <div class="empty-icon" aria-hidden="true">📷</div>
    <h1><?= e($settings['event_title']) ?></h1>
    <p>No photos yet — upload yours and see it here in seconds.</p>
    <p class="url"><?= e(($_SERVER['HTTP_HOST'] ?? '') . url('index.php')) ?></p>
  </div>
  <div id="status" class="status" role="status" hidden>Reconnecting…</div>
  <div id="controls" class="controls">
    <span id="counter" class="counter" aria-live="off"></span>
    <button id="fsBtn" type="button" aria-label="Toggle fullscreen">⛶ Fullscreen (F)</button>
  </div>
  <noscript><p class="empty" style="display:block">JavaScript is required for the slideshow.</p></noscript>
</div>
<script src="<?= e(url('assets/js/queue.js')) ?>"></script>
<script src="<?= e(url('assets/js/slideshow.js')) ?>"></script>
</body>
</html>
