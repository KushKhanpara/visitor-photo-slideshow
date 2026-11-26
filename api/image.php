<?php
declare(strict_types=1);
/* Controlled image endpoint. Physical paths are never exposed; access is decided per request. */
require __DIR__ . '/../includes/bootstrap.php';

$token = (string)($_GET['t'] ?? '');
if (!is_valid_photo_token($token)) { http_response_code(404); exit; }

$st = db()->prepare('SELECT visitor_id, stored_name, thumb_name, mime, consent_status, status FROM photos WHERE token = ?');
$st->execute([$token]);
$p = $st->fetch();
if (!$p) { http_response_code(404); exit; }

$public = $p['consent_status'] === 'granted' && $p['status'] === 'active';
$allowed = $public;
if (!$allowed) {
    // Non-public photos: only the owner or an administrator may see them.
    start_secure_session();
    $allowed = ((int)($_SESSION['visitor_id'] ?? 0) === (int)$p['visitor_id']) || ((int)($_SESSION['admin_id'] ?? 0) > 0 && current_admin() !== null);
    session_write_close();
}
if (!$allowed) { http_response_code(404); exit; }   // 404 (not 403) so tokens cannot be probed

$thumb = isset($_GET['thumb']);
$name = $thumb ? $p['thumb_name'] : $p['stored_name'];
$path = photo_file_path($name);
if ($path === null || !is_file($path)) { http_response_code(404); exit; }

$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=120');
header('Content-Disposition: inline; filename="photo.' . $ext . '"');
readfile($path);
