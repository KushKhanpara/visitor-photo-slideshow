<?php
declare(strict_types=1);
/* CLI-only: remove orphan files (on disk but not in the database) and stale temp files.
 *   php scripts/cleanup_orphans.php          -> dry run (lists what would be removed)
 *   php scripts/cleanup_orphans.php --apply  -> delete
 * Files younger than 1 hour are ignored so in-flight uploads are never touched. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
require __DIR__ . '/../includes/bootstrap.php';
$apply = in_array('--apply', $argv ?? [], true);

$known = [];
foreach (db()->query('SELECT stored_name, thumb_name FROM photos') as $r) { $known[$r['stored_name']] = true; $known[$r['thumb_name']] = true; }

$count = 0;
$cutoff = time() - 3600;
$consider = function (string $path, bool $isOrphan) use (&$count, $apply, $cutoff): void {
    if (!$isOrphan || filemtime($path) > $cutoff) return;
    echo ($apply ? 'Deleting ' : 'Orphan   ') . $path . "\n";
    if ($apply) @unlink($path);
    $count++;
};
foreach (glob(storage_path('uploads/*/*')) ?: [] as $f) {
    if (is_file($f)) $consider($f, !isset($known[basename($f)]));
}
foreach (glob(storage_path('tmp/*.part')) ?: [] as $f) $consider($f, true);
echo $count . ($apply ? ' file(s) deleted.' : ' orphan file(s) found (dry run; use --apply to delete).') . "\n";
