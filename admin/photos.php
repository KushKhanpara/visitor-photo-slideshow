<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$admin = require_admin();
$filters = ['all' => ['All', '1=1'], 'live' => ['On screen', "p.consent_status='granted' AND p.status='active'"],
            'withdrawn' => ['Consent withdrawn', "p.consent_status='withdrawn' AND p.status='active'"], 'removal' => ['Removal requested', "p.status='removal_requested'"]];
$f = isset($filters[$_GET['filter'] ?? '']) ? (string)$_GET['filter'] : 'all';   // whitelist: the SQL fragment is never user-supplied
$cond = $filters[$f][1];
$total = (int)db()->query("SELECT COUNT(*) FROM photos p WHERE $cond")->fetchColumn();
$pg = paginate($total, 24, (int)($_GET['page'] ?? 1));
$rows = db()->query("SELECT p.token, p.visitor_id, p.consent_status, p.consent_at, p.status, p.created_at, v.name
                       FROM photos p JOIN visitors v ON v.id = p.visitor_id WHERE $cond
                   ORDER BY p.created_at DESC, p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}")->fetchAll();
render_header(['title' => 'Photos', 'area' => 'admin', 'admin' => $admin, 'active' => 'photos']);
?>
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><h1 class="h3 mb-0">Photo gallery <span class="badge text-bg-secondary fs-6"><?= $total ?></span></h1>
  <div class="btn-group" role="group" aria-label="Filter photos">
  <?php foreach ($filters as $k => [$label]): ?><a class="btn btn-sm btn-outline-primary<?= $k === $f ? ' active' : '' ?>" href="<?= e(url('admin/photos.php?filter=' . $k)) ?>"><?= e($label) ?></a><?php endforeach; ?>
  </div></div>
<?php admin_photo_grid($rows, 'admin/photos.php?filter=' . $f); pager($pg, 'admin/photos.php?filter=' . $f); ?>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
