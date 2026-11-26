<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$admin = require_admin();
$pdo = db();
$one = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$stats = [
    ['Total visitors', $one('SELECT COUNT(*) FROM visitors'), 'primary'],
    ['Total photos', $one('SELECT COUNT(*) FROM photos'), 'primary'],
    ['Consent-approved (on screen)', $one("SELECT COUNT(*) FROM photos WHERE consent_status='granted' AND status='active'"), 'success'],
    ['Consent withdrawn', $one("SELECT COUNT(*) FROM photos WHERE consent_status='withdrawn' AND status='active'"), 'secondary'],
    ['Pending removal requests', $one("SELECT COUNT(*) FROM removal_requests WHERE status='pending'"), 'warning'],
];
$pending = $pdo->query("SELECT p.token, p.visitor_id, p.consent_status, p.consent_at, p.status, p.created_at, v.name, r.reason, r.created_at AS requested_at
                          FROM removal_requests r JOIN photos p ON p.id = r.photo_id JOIN visitors v ON v.id = p.visitor_id
                         WHERE r.status='pending' ORDER BY r.created_at ASC LIMIT 50")->fetchAll();
$recent = $pdo->query("SELECT p.token, p.visitor_id, p.consent_status, p.consent_at, p.status, p.created_at, v.name
                         FROM photos p JOIN visitors v ON v.id = p.visitor_id ORDER BY p.created_at DESC, p.id DESC LIMIT 8")->fetchAll();
render_header(['title' => 'Dashboard', 'area' => 'admin', 'admin' => $admin, 'active' => 'dashboard']);
?>
<h1 class="h3 mb-4">Dashboard</h1>
<div class="row g-3 mb-4">
<?php foreach ($stats as [$label, $n, $c]): ?>
  <div class="col-6 col-lg"><div class="card-soft stat-card p-3 h-100"><div class="small text-muted"><?= e($label) ?></div><div class="num text-<?= e($c) ?>"><?= (int)$n ?></div></div></div>
<?php endforeach; ?>
</div>

<section class="mb-5" aria-labelledby="pend-h">
  <h2 id="pend-h" class="h5">Removal requests awaiting action</h2>
  <?php if (!$pending): ?><div class="card-soft p-4 text-muted">Nothing pending. 🎉</div><?php else: ?>
  <div class="card-soft p-3">
    <?php foreach ($pending as $p): ?>
    <div class="d-flex flex-wrap align-items-center gap-3 border-bottom py-2">
      <img src="<?= e(url('api/image.php?t=' . $p['token'] . '&thumb=1')) ?>" alt="" width="88" height="66" style="object-fit:cover;border-radius:8px">
      <div class="flex-grow-1 small"><strong><?= e($p['name']) ?></strong> requested removal on <?= e(date('d M Y H:i', strtotime($p['requested_at']))) ?><?= $p['reason'] ? '<br>Reason: ' . e($p['reason']) : '' ?></div>
      <div class="table-actions"><?= admin_action_form('delete_photo', ['token' => $p['token']], 'admin/index.php', 'Delete photo', 'btn-danger', 'Permanently delete this photo?') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section aria-labelledby="rec-h">
  <div class="d-flex justify-content-between align-items-center"><h2 id="rec-h" class="h5">Latest uploads</h2><a href="<?= e(url('admin/photos.php')) ?>">All photos →</a></div>
  <?php admin_photo_grid($recent, 'admin/index.php'); ?>
</section>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
