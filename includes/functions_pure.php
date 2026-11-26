<?php
declare(strict_types=1);
/* Pure helper functions (no DB / session / globals) so they can be unit-tested from the CLI. */

const VISITOR_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // 32 symbols, no 0/O/1/I

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 12 random symbols from a 32-symbol alphabet = 60 bits of entropy (CSPRNG). */
function generate_visitor_code(): string
{
    $raw = '';
    for ($i = 0; $i < 12; $i++) {
        $raw .= VISITOR_CODE_ALPHABET[random_int(0, 31)];
    }
    return $raw;
}

function format_visitor_code(string $raw): string
{
    return 'VPS-' . implode('-', str_split($raw, 4));
}

/** Accepts "VPS-ABCD-EFGH-JKLM", lower-case, with spaces, or without the prefix. Returns 12-char code or null. */
function normalize_visitor_code(string $input): ?string
{
    $c = strtoupper(preg_replace('/[\s\-]+/', '', $input) ?? '');
    if (strlen($c) === 15 && str_starts_with($c, 'VPS')) {
        $c = substr($c, 3);
    }
    return preg_match('/^[A-HJ-NP-Z2-9]{12}$/', $c) === 1 ? $c : null;
}

function hash_visitor_code(string $raw, string $key): string
{
    return hash_hmac('sha256', $raw, $key);
}

/** @return array{0:bool,1:string} [ok, cleaned name | error message] */
function validate_visitor_name(string $name): array
{
    $n = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    $len = mb_strlen($n, 'UTF-8');
    if ($len < 2 || $len > 60) {
        return [false, 'Please enter a name between 2 and 60 characters.'];
    }
    if (preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M} .'’-]*$/u", $n) !== 1) {
        return [false, 'Names may contain letters, spaces, apostrophes, dots and hyphens only.'];
    }
    return [true, $n];
}

function ini_to_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '' || $v === '-1') {
        return -1;
    }
    $n = (int)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;   // fall through
        case 'm': $n *= 1024;   // fall through
        case 'k': $n *= 1024;
    }
    return $n;
}

function format_bytes(int $b): string
{
    if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
    if ($b >= 1024)    return round($b / 1024) . ' KB';
    return $b . ' B';
}

function is_valid_photo_token(string $t): bool
{
    return preg_match('/^[a-f0-9]{32}$/', $t) === 1;
}

/** Only names we generate ourselves are ever mapped to a disk path (blocks path traversal). */
function is_valid_stored_name(string $n): bool
{
    return preg_match('/^[a-f0-9]{40}(_t)?\.(jpg|png|webp)$/', $n) === 1;
}

/** Map an uploaded file's extension/MIME to a canonical MIME or null when they disagree / are unsupported. */
function canonical_image_mime(string $ext, string $mime): ?string
{
    $ext = strtolower($ext);
    $map = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    if (!isset($map[$ext]) || $map[$ext] !== $mime) {
        return null;
    }
    return $mime;
}
