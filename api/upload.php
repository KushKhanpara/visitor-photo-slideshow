<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
start_secure_session();
require_method('POST');
$visitor = require_visitor_api();
require_csrf_json();
session_write_close();   // release the session lock so parallel uploads are not serialised

$lim = upload_limits();

// If the request exceeded post_max_size, PHP discards $_FILES and $_POST entirely.
$len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
$postMax = ini_to_bytes((string)ini_get('post_max_size'));
if ($postMax > 0 && $len > $postMax) {
    json_response(['ok' => false, 'error' => 'The upload batch is too large for the server (post_max_size). Upload fewer or smaller photos at once.'], 413);
}

if (rate_limited('upload', 60, 600)) {
    json_response(['ok' => false, 'error' => 'You are uploading too quickly. Please wait a few minutes.'], 429);
}
rate_hit('upload');

if (($_POST['consent'] ?? '') !== '1') {
    json_response(['ok' => false, 'error' => 'You must confirm consent to public display before uploading.'], 422);
}

$files = normalize_files_array($_FILES['files'] ?? []);
if (count($files) === 0) {
    json_response(['ok' => false, 'error' => 'No files were received.'], 422);
}
if (count($files) > $lim['max_files']) {
    json_response(['ok' => false, 'error' => 'A maximum of ' . $lim['max_files'] . ' files can be uploaded per request.'], 422);
}

$results = [];
foreach ($files as $f) {
    $label = mb_substr(preg_replace('/[^\p{L}\p{N} ._()\-]/u', '', basename((string)$f['name'])) ?? '', 0, 80);
    try {
        $r = process_photo_upload($f, (int)$visitor['id']);
    } catch (Throwable $ex) {
        error_log('[VPS] upload failure: ' . $ex->getMessage());
        $r = ['ok' => false, 'error' => 'Server error while saving this photo.'];
    }
    $results[] = ['name' => $label, 'ok' => (bool)$r['ok'], 'message' => $r['ok'] ? 'Uploaded — it will appear on the slideshow shortly.' : $r['error']];
}
json_response(['ok' => true, 'results' => $results]);
