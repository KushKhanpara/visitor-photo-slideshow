<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
start_secure_session();
require_method('POST');
$visitor = require_visitor_api();
require_csrf_json();
session_write_close();

$token = (string)($_POST['token'] ?? '');
$action = (string)($_POST['action'] ?? '');
if (!is_valid_photo_token($token)) json_response(['ok' => false, 'error' => 'Invalid photo.'], 422);

// Ownership is enforced in every statement: WHERE token = ? AND visitor_id = <session visitor>.
$pdo = db();
$own = $pdo->prepare('SELECT id, status FROM photos WHERE token = ? AND visitor_id = ?');
$own->execute([$token, $visitor['id']]);
$photo = $own->fetch();
if (!$photo) json_response(['ok' => false, 'error' => 'Photo not found.'], 404);

switch ($action) {
    case 'withdraw_consent':
        $pdo->prepare("UPDATE photos SET consent_status = 'withdrawn' WHERE id = ? AND visitor_id = ?")->execute([$photo['id'], $visitor['id']]);
        json_response(['ok' => true, 'message' => 'Consent withdrawn. The photo is no longer shown on the public screen.']);

    case 'grant_consent':
        if ($photo['status'] !== 'active') json_response(['ok' => false, 'error' => 'This photo has a pending removal request.'], 409);
        $pdo->prepare("UPDATE photos SET consent_status = 'granted', consent_at = NOW(), consent_version = ? WHERE id = ? AND visitor_id = ?")
            ->execute([CONSENT_VERSION, $photo['id'], $visitor['id']]);
        json_response(['ok' => true, 'message' => 'Thanks — the photo can appear on the public screen again.']);

    case 'request_removal':
        $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 255);
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE photos SET status = 'removal_requested', consent_status = 'withdrawn' WHERE id = ? AND visitor_id = ?")
            ->execute([$photo['id'], $visitor['id']]);
        $exists = $pdo->prepare("SELECT 1 FROM removal_requests WHERE photo_id = ? AND status = 'pending'");
        $exists->execute([$photo['id']]);
        if (!$exists->fetchColumn()) {
            $pdo->prepare('INSERT INTO removal_requests (photo_id, photo_token, visitor_id, reason) VALUES (?, ?, ?, ?)')
                ->execute([$photo['id'], $token, $visitor['id'], $reason !== '' ? $reason : null]);
        }
        $pdo->commit();
        json_response(['ok' => true, 'message' => 'Removal requested. The photo is hidden now and an administrator will delete it.']);

    default:
        json_response(['ok' => false, 'error' => 'Unknown action.'], 422);
}
