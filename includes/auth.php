<?php
declare(strict_types=1);

/* ---------- Visitor ---------- */
function current_visitor(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $id = (int)($_SESSION['visitor_id'] ?? 0);
    if ($id <= 0) return $cache = null;
    $st = db()->prepare('SELECT id, name, code_hint, created_at FROM visitors WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) unset($_SESSION['visitor_id']);
    return $cache = ($row ?: null);
}

function require_visitor_page(): array
{
    $v = current_visitor();
    if (!$v) {
        flash('warning', 'Please enter your visitor code to continue.');
        redirect('login.php');
    }
    return $v;
}

function require_visitor_api(): array
{
    $v = current_visitor();
    if (!$v) json_response(['ok' => false, 'error' => 'Your session has expired. Please sign in again with your visitor code.'], 401);
    return $v;
}

/** Create a visitor with a unique random code. Returns [visitor_id, formatted_code]. */
function create_visitor(string $name): array
{
    $key = app_key();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $raw = generate_visitor_code();
        try {
            $st = db()->prepare('INSERT INTO visitors (name, code_hash, code_hint) VALUES (?, ?, ?)');
            $st->execute([$name, hash_visitor_code($raw, $key), substr($raw, -4)]);
            return [(int)db()->lastInsertId(), format_visitor_code($raw)];
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;   // only retry on duplicate-code collisions
        }
    }
    throw new RuntimeException('Could not generate a unique visitor code.');
}

function find_visitor_by_code(string $input): ?array
{
    $raw = normalize_visitor_code($input);
    if ($raw === null) return null;
    $st = db()->prepare('SELECT id, name FROM visitors WHERE code_hash = ?');
    $st->execute([hash_visitor_code($raw, app_key())]);
    return $st->fetch() ?: null;
}

/* ---------- Admin ---------- */
function current_admin(): ?array
{
    $id = (int)($_SESSION['admin_id'] ?? 0);
    if ($id <= 0) return null;
    $st = db()->prepare('SELECT id, username FROM admins WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        $_SESSION['admin_id'] = null;
        redirect('admin/login.php');
    }
    return $a;
}
