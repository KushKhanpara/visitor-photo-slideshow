<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require_method('POST', false);
$admin = require_admin();

$ret = (string)($_POST['return'] ?? '');
if (preg_match('#^admin/[a-z_]+\.php(\?[A-Za-z0-9_=&%]*)?$#', $ret) !== 1) $ret = 'admin/index.php';   // no open redirects

if (!csrf_valid()) { http_response_code(403); flash('danger', 'Security token missing or expired. Please try again.'); redirect($ret); }

$pdo = db();
$action = (string)($_POST['action'] ?? '');
$token = (string)($_POST['token'] ?? '');

switch ($action) {
    case 'withdraw_consent':
        if (!is_valid_photo_token($token)) break;
        $pdo->prepare("UPDATE photos SET consent_status = 'withdrawn' WHERE token = ?")->execute([$token]);
        flash('success', 'Consent withdrawn; the photo is hidden from the slideshow.');
        break;

    case 'delete_photo':
        if (!is_valid_photo_token($token)) break;
        $st = $pdo->prepare('SELECT id, stored_name, thumb_name FROM photos WHERE token = ?');
        $st->execute([$token]);
        $photo = $st->fetch();
        if (!$photo) { flash('warning', 'Photo not found (already deleted?).'); break; }
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE removal_requests SET status = 'completed', resolved_at = NOW() WHERE photo_token = ? AND status = 'pending'")->execute([$token]);
        $pdo->prepare('DELETE FROM photos WHERE id = ?')->execute([$photo['id']]);
        $pdo->commit();
        delete_photo_files($photo);      // files removed only after the DB row is gone
        flash('success', 'Photo deleted.');
        break;

    case 'delete_visitor':
        $vid = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT id, stored_name, thumb_name FROM photos WHERE visitor_id = ?');
        $st->execute([$vid]);
        $photos = $st->fetchAll();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM visitors WHERE id = ?')->execute([$vid]);   // photos + removal_requests cascade
        $pdo->commit();
        foreach ($photos as $p) delete_photo_files($p);
        flash('success', 'Visitor and ' . count($photos) . ' photo(s) deleted.');
        break;

    default:
        flash('danger', 'Unknown action.');
}
redirect($ret);
