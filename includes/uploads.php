<?php
declare(strict_types=1);
/* Secure photo upload pipeline: validate -> hash -> re-encode (strips EXIF) -> atomic move -> DB transaction. */

function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the allowed size.',
        UPLOAD_ERR_PARTIAL    => 'The upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE    => 'No file was received.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'The server could not store the file.',
        default               => 'The file could not be uploaded.',
    };
}

function photo_file_path(string $name): ?string
{
    if (!is_valid_stored_name($name)) return null;
    return storage_path('uploads/' . substr($name, 0, 2) . '/' . $name);
}

function delete_photo_files(array $photo): void
{
    foreach (array_unique([$photo['stored_name'], $photo['thumb_name']]) as $n) {
        $p = photo_file_path((string)$n);
        if ($p !== null && is_file($p)) @unlink($p);
    }
}

/** Step 1: decide whether an uploaded file is an acceptable image. Never trusts the client's name/type. */
function validate_uploaded_image(array $f, array $lim): array
{
    $fail = fn(string $m): array => ['ok' => false, 'error' => $m];

    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return $fail(upload_error_message((int)$f['error']));
    $tmp = (string)($f['tmp_name'] ?? '');
    if ($tmp === '' || (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli')) return $fail('Invalid upload.');
    $size = (int)filesize($tmp);
    if ($size <= 0) return $fail('The file is empty.');
    if ($size > $lim['max_file_bytes']) return $fail('File is larger than ' . format_bytes($lim['max_file_bytes']) . '.');

    $ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) return $fail('Only JPG, JPEG, PNG and WEBP images are accepted.');

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmp);
    if (canonical_image_mime($ext, $mime) === null) return $fail('The file content does not match an allowed image type.');

    $info = @getimagesize($tmp);
    if ($info === false || ($info['mime'] ?? '') !== $mime) return $fail('The file is not a valid image (corrupted or unsupported).');
    [$w, $h] = [(int)$info[0], (int)$info[1]];
    if ($w < $lim['min_side'] || $h < $lim['min_side']) return $fail('The image is too small.');
    if ($w * $h > $lim['max_pixels']) return $fail('The image has too many pixels (limit ' . (int)($lim['max_pixels'] / 1000000) . ' megapixels).');

    return ['ok' => true, 'mime' => $mime, 'w' => $w, 'h' => $h, 'size' => $size];
}

function gd_load(string $path, string $mime)
{
    return match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png'  => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default      => false,
    };
}

/** Copy onto a white truecolor canvas, scaled so the longest side <= $maxSide. Re-drawing drops all metadata. */
function gd_flatten_resize($img, int $maxSide)
{
    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1.0, $maxSide / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return $dst;
}

function exif_orientation(string $path, string $mime): int
{
    if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) return 1;
    $e = @exif_read_data($path);
    return (int)($e['Orientation'] ?? 1);
}

/**
 * Re-encode to JPEG (main + thumbnail) in the tmp dir. Returns [mainTmp, thumbTmp] or null on failure.
 */
function reencode_to_tmp(string $src, string $mime, array $lim): ?array
{
    $img = gd_load($src, $mime);
    if ($img === false) return null;

    $o = exif_orientation($src, $mime);
    $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($rot !== 0) {
        $r = imagerotate($img, $rot, 0);
        if ($r !== false) $img = $r;
    }
    $main  = gd_flatten_resize($img, $lim['max_side']);
    $thumb = gd_flatten_resize($main, $lim['thumb_side']);
    $a = storage_path('tmp/' . bin2hex(random_bytes(8)) . '.part');
    $b = storage_path('tmp/' . bin2hex(random_bytes(8)) . '.part');
    $ok = imagejpeg($main, $a, 85) && imagejpeg($thumb, $b, 78);
    if (!$ok) {
        @unlink($a);
        @unlink($b);
        return null;
    }
    return [$a, $b];
}

/**
 * Full pipeline for one uploaded file. Returns ['ok'=>bool, 'error'=>?string, 'token'=>?string].
 * A photo row is inserted only AFTER the files are completely written, so incomplete uploads never reach the slideshow.
 */
function process_photo_upload(array $file, int $visitorId): array
{
    $lim = upload_limits();
    $v = validate_uploaded_image($file, $lim);
    if (!$v['ok']) return $v;

    $hasGd = extension_loaded('gd');
    if (!$hasGd && $lim['require_gd']) {
        return ['ok' => false, 'error' => 'The server image library (GD) is not available.'];
    }

    $hash = hash_file('sha256', $file['tmp_name']);
    $dup = db()->prepare('SELECT 1 FROM photos WHERE visitor_id = ? AND content_hash = ?');
    $dup->execute([$visitorId, $hash]);
    if ($dup->fetchColumn()) return ['ok' => false, 'error' => 'You have already uploaded this photo.'];

    // Memory guard before GD decodes the full bitmap.
    if ($hasGd) {
        $memLimit = ini_to_bytes((string)ini_get('memory_limit'));
        if ($memLimit > 0 && memory_get_usage(true) + $v['w'] * $v['h'] * 4 * 3 > $memLimit) {
            return ['ok' => false, 'error' => 'The image is too large for the server to process.'];
        }
    }

    $base = bin2hex(random_bytes(20));
    $sub = substr($base, 0, 2);
    $dir = storage_path('uploads/' . $sub);
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create upload directory.');
    }
    if (!is_dir(storage_path('tmp'))) @mkdir(storage_path('tmp'), 0750, true);

    if ($hasGd) {
        $tmp = reencode_to_tmp($file['tmp_name'], $v['mime'], $lim);
        if ($tmp === null) return ['ok' => false, 'error' => 'The image could not be processed (it may be corrupted).'];
        $mime = 'image/jpeg';
        $stored = $base . '.jpg';
        $thumbName = $base . '_t.jpg';
        [$mainTmp, $thumbTmp] = $tmp;
    } else {
        // Documented fallback: originals are stored unchanged (EXIF is NOT removed).
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$v['mime']];
        $mime = $v['mime'];
        $stored = $base . '.' . $ext;
        $thumbName = $stored;
        $mainTmp = storage_path('tmp/' . bin2hex(random_bytes(8)) . '.part');
        $thumbTmp = null;
        if (!copy($file['tmp_name'], $mainTmp)) return ['ok' => false, 'error' => 'The server could not store the file.'];
    }

    $finalMain = $dir . '/' . $stored;
    $finalThumb = $dir . '/' . $thumbName;
    $cleanup = function () use ($mainTmp, $thumbTmp, $finalMain, $finalThumb): void {
        foreach ([$mainTmp, $thumbTmp, $finalMain, $finalThumb] as $p) {
            if ($p !== null && is_file($p)) @unlink($p);
        }
    };

    if (!rename($mainTmp, $finalMain) || ($thumbTmp !== null && !rename($thumbTmp, $finalThumb))) {
        $cleanup();
        return ['ok' => false, 'error' => 'The server could not store the file.'];
    }

    $dims = @getimagesize($finalMain) ?: [$v['w'], $v['h']];
    $token = bin2hex(random_bytes(16));
    $pdo = db();
    try {
        $pdo->beginTransaction();
        // Row lock serialises concurrent uploads by the SAME visitor (count check + duplicate check stay consistent).
        $lock = $pdo->prepare('SELECT id FROM visitors WHERE id = ? FOR UPDATE');
        $lock->execute([$visitorId]);
        if (!$lock->fetchColumn()) throw new RuntimeException('Visitor not found.');
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM photos WHERE visitor_id = ?');
        $cnt->execute([$visitorId]);
        if ((int)$cnt->fetchColumn() >= $lim['max_per_visitor']) {
            $pdo->rollBack();
            $cleanup();
            return ['ok' => false, 'error' => 'You have reached the maximum of ' . $lim['max_per_visitor'] . ' photos.'];
        }
        $ins = $pdo->prepare(
            "INSERT INTO photos (visitor_id, token, stored_name, thumb_name, mime, width, height, size_bytes, content_hash,
                                 consent_status, consent_at, consent_version, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'granted', NOW(), ?, 'active')"
        );
        $ins->execute([$visitorId, $token, $stored, $thumbName, $mime, (int)$dims[0], (int)$dims[1],
                       (int)filesize($finalMain), $hash, CONSENT_VERSION]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $cleanup();
        if ($ex instanceof PDOException && $ex->getCode() === '23000') {
            return ['ok' => false, 'error' => 'You have already uploaded this photo.'];
        }
        throw $ex;
    }
    return ['ok' => true, 'token' => $token];
}

/** Normalise PHP's awkward $_FILES['files'] structure into a list of single-file arrays. */
function normalize_files_array(array $f): array
{
    $out = [];
    if (!isset($f['name']) || !is_array($f['name'])) return $out;
    foreach (array_keys($f['name']) as $i) {
        $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
                  'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}
