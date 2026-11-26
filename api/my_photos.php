<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
start_secure_session();
$visitor = require_visitor_api();
session_write_close();

$st = db()->prepare('SELECT token, consent_status, status, created_at FROM photos WHERE visitor_id = ? ORDER BY created_at DESC, id DESC');
$st->execute([$visitor['id']]);
$photos = [];
foreach ($st as $p) {
    $state = $p['status'] === 'removal_requested' ? 'removal_requested' : ($p['consent_status'] === 'granted' ? 'on_screen' : 'withdrawn');
    $photos[] = ['token' => $p['token'], 'state' => $state, 'uploaded' => date('d M Y, H:i', strtotime($p['created_at']))];
}
json_response(['ok' => true, 'photos' => $photos]);
