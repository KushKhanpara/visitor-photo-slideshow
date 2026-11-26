<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('CONSENT_VERSION', 'v1');

function load_env(string $path): array
{
    $vars = [];
    if (!is_readable($path)) {
        return $vars;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $v = trim($v);
        if ($v !== '' && ($v[0] === '"' || $v[0] === "'")) {
            $q = $v[0];
            $end = strpos($v, $q, 1);
            $v = $end === false ? substr($v, 1) : substr($v, 1, $end - 1);
        } else {
            $v = trim(preg_replace('/\s+#.*$/', '', $v) ?? $v);   // strip trailing " # comment"
        }
        $vars[trim($k)] = $v;
    }
    return $vars;
}

$GLOBALS['__env'] = load_env(APP_ROOT . '/.env');

function env(string $key, ?string $default = null): ?string
{
    $v = $GLOBALS['__env'][$key] ?? null;
    return ($v === null || $v === '') ? $default : $v;
}

function env_int(string $key, int $default): int
{
    $v = env($key);
    return ($v !== null && ctype_digit($v)) ? (int)$v : $default;
}

/** Upload limits, all configurable through .env */
function upload_limits(): array
{
    return [
        'max_file_bytes'   => env_int('MAX_FILE_MB', 10) * 1024 * 1024,
        'max_files'        => max(1, env_int('MAX_FILES_PER_REQUEST', 10)),
        'max_per_visitor'  => max(1, env_int('MAX_PHOTOS_PER_VISITOR', 200)),
        'max_side'         => max(480, env_int('MAX_IMAGE_SIDE', 1920)),
        'max_pixels'       => 40000000,   // decompression-bomb guard (original image)
        'min_side'         => 16,
        'thumb_side'       => 480,
        'require_gd'       => env('REQUIRE_GD', '0') === '1',
    ];
}

function app_key(): string
{
    $k = env('APP_KEY', '');
    if ($k === '' || $k === 'CHANGE_ME_TO_A_LONG_RANDOM_STRING') {
        throw new RuntimeException('APP_KEY is not configured. Set a long random value in .env.');
    }
    return $k;
}

function storage_path(string $relative = ''): string
{
    return APP_ROOT . '/storage' . ($relative !== '' ? '/' . ltrim($relative, '/') : '');
}
