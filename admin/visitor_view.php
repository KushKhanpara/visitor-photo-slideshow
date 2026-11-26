<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$admin = require_admin();
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT id, name, code_hint, created_at, last_login_at FROM visitors WHERE id = ?');
$st->execute([$id]);
$v = $st->fetch();
if (!$v) { http_response_code(404); flash('warning', 'Visitor not found.'); redirect('admin/visitors.php'); }
$ph = db()->prepare('SELECT p.token, p.visitor_id, p.consent_status, p.consent_at, p.status, p.created_at, v.name
                       FROM photos p JOIN visitors v ON v.id = p.visitor_id WHERE p.visitor_id = ? ORDER BY p.created_at DESC, p.id DESC');
$ph->execute([$id]);
render_header(['title' => 'Visitor ' . $v['name'], 'area' => 'admin', 'admin' => $admin, 'active' => 'visitors']);
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('admin/visitors.php')) ?>">Visitors</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($v['name']) ?></li></ol></nav>
<div class="card-soft p-4 mb-4 d-flex flex-wrap justify-content-between gap-3">
  <div><h1 class="h4 mb-1"><?= e($v['name']) ?></h1>
    <div class="text-muted small">Code ending <code>••••<?= e($v['code_hint']) ?></code> · registered <?= e(date('d M Y H:i', strtotime($v['created_at']))) ?> · last visit <?= $v['last_login_at'] ? e(date('d M Y H:i', strtotime($v['last_login_at']))) : '—' ?></div></div>
  <div class="table-actions"><?= admin_action_form('delete_visitor', ['id' => $id], 'admin/visitors.php', 'Delete visitor & all photos', 'btn-danger', 'Delete this visitor and ALL their photos permanently?') ?></div>
</div>
<?php admin_photo_grid($ph->fetchAll(), 'admin/visitor_view.php?id=' . $id); ?>
<?php render_footer(['area' => 'admin', 'scripts' => ['assets/js/admin.js']]); ?>
