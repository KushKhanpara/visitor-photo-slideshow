<?php
declare(strict_types=1);

/* ---------- Errors ---------- */
function setup_error_handling(): void
{
    $dev = env('APP_ENV', 'production') === 'development';
    ini_set('display_errors', $dev ? '1' : '0');
    error_reporting(E_ALL);
    set_exception_handler(function (Throwable $ex) use ($dev): void {
        error_log('[VPS] ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
        if (!headers_sent()) {
            http_response_code(500);
        }
        $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
        if ($isApi) {
            if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Something went wrong on the server. Please try again.']);
        } else {
            echo '<!doctype html><meta charset="utf-8"><title>Server error</title>'
               . '<body style="font-family:system-ui;padding:3rem"><h1>Something went wrong</h1>'
               . '<p>The server could not complete your request. Please try again later.</p>'
               . ($dev ? '<pre>' . e($ex->getMessage()) . '</pre>' : '') . '</body>';
        }
    });
}

/* ---------- URLs / responses ---------- */
function base_path(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $override = env('BASE_PATH');
    if ($override !== null) return $b = '/' . trim($override, '/');
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root = str_replace('\\', '/', (string)realpath(APP_ROOT));
    $b = ($doc !== '' && stripos($root, $doc) === 0) ? substr($root, strlen($doc)) : '';
    return $b === '/' ? '' : $b;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_method(string $method, bool $json = true): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        if ($json) json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
        http_response_code(405);
        exit('Method not allowed');
    }
}

/* ---------- Session ---------- */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('VPSSESSID');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $idle = env_int('SESSION_IDLE_MINUTES', 120) * 60;
    if (isset($_SESSION['last_seen']) && time() - (int)$_SESSION['last_seen'] > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(): bool
{
    $t = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

/** For API endpoints: abort with JSON 403. */
function require_csrf_json(): void
{
    if (!csrf_valid()) json_response(['ok' => false, 'error' => 'Security token missing or expired. Reload the page and try again.'], 403);
}

/* ---------- Rate limiting (per IP, stored in MySQL) ---------- */
function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function rate_limited(string $bucket, int $max, int $windowSec): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND ip = ? AND created_at > ?');
    $st->execute([$bucket, client_ip(), gmdate('Y-m-d H:i:s', time() - $windowSec)]);
    return (int)$st->fetchColumn() >= $max;
}

function rate_hit(string $bucket): void
{
    db()->prepare('INSERT INTO rate_limits (bucket, ip, created_at) VALUES (?, ?, ?)')
        ->execute([$bucket, client_ip(), gmdate('Y-m-d H:i:s')]);
    if (random_int(1, 50) === 1) {   // opportunistic cleanup
        db()->prepare('DELETE FROM rate_limits WHERE created_at < ?')->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
    }
}

function rate_clear(string $bucket): void
{
    db()->prepare('DELETE FROM rate_limits WHERE bucket = ? AND ip = ?')->execute([$bucket, client_ip()]);
}

/** Safe string read from $_GET (arrays like ?q[]=x become '' instead of causing TypeErrors/warnings). */
function query_str(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? $v : '';
}

function query_int(string $key, int $default = 1): int
{
    $v = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return $v === false || $v === null ? $default : $v;
}

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage];
}
