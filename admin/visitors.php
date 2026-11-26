<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$admin = require_admin();
$q = trim((string)($_GET['q'] ?? ''));
$where = $q !== '' ? 'WHERE v.name LIKE ? OR v.code_hint = ?' : '';
$args = $q !== '' ? ['%' . addcslashes($q, '%_\\') . '%', strtoupper($q)] : [];
$cnt = db()->prepare("SELECT COUNT(*) FROM visitors v $where"); $cnt->execute($args);
$pg = paginate((int)$cnt->fetchColumn(), 25, (int)($_GET['page'] ?? 1));
$st = db()->prepare("SELECT v.id, v.name, v.code_hint, v.created_at, v.last_login_at, COUNT(p.id) AS photos,
                            SUM(p.consent_status='granted' AND p.status='active') AS live
                       FROM visitors v LEFT JOIN photos p ON p.visitor_id = v.id $where
                   GROUP BY v.id ORDER BY v.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($args);
$rows = $st->fetchAll();
render_header(['title' => 'Visitors', 'area' => 'admin', 'admin' => $admin, 'active' => 'visitors']);
?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><h1 class="h3 mb-0">Visitors</h1>
  <form class="d-flex gap-2" method="get" role="search"><label class="visually-hidden" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Name or last 4 of code"><button class="btn btn-outline-primary" type="submit">Search</button></form></div>
<div class="card-soft p-0 table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead><tr><th>Name</th><th>Code</th><th class="text-end">Photos</th><th class="text-end">On screen</th><th>Registered</th><th>Last visit</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['name']) ?></td><td><code>••••<?= e($r['code_hint']) ?></code></td><td class="text-end"><?= (int)$r['photos'] ?></td><td class="text-end"><?= (int)$r['live'] ?></td>
      <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= $r['last_login_at'] ? e(date('d M Y H:i', strtotime($r['last_login_at']))) : '—' ?></td>
      <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/visitor_view.php?id=' . (int)$r['id'])) ?>">Details</a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="empty-state">No visitors found.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php pager($pg, 'admin/visitors.php' . ($q !== '' ? '?q=' . urlencode($q) : '')); ?>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
