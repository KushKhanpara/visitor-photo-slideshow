<?php
declare(strict_types=1);
/* Unit tests for the pure PHP helpers. No database or web server required.
 *   php tests/automated/run_tests.php
 * STATUS: written but NOT yet executed by the author (no PHP in the build environment) — run on XAMPP and record the result in tests/manual-test-plan.md. */
require __DIR__ . '/../../includes/functions_pure.php';

$pass = 0; $fail = 0;
function t(string $name, bool $ok): void { global $pass, $fail; if ($ok) { $pass++; echo "  ok   $name\n"; } else { $fail++; echo "  FAIL $name\n"; } }

// Visitor codes
$c = generate_visitor_code();
t('code has 12 chars from the safe alphabet', preg_match('/^[A-HJ-NP-Z2-9]{12}$/', $c) === 1);
t('1000 generated codes are unique', count(array_unique(array_map(fn() => generate_visitor_code(), range(1, 1000)))) === 1000);
t('formatted code looks like VPS-XXXX-XXXX-XXXX', preg_match('/^VPS(-[A-Z2-9]{4}){3}$/', format_visitor_code($c)) === 1);
t('normalize accepts formatted code', normalize_visitor_code(format_visitor_code($c)) === $c);
t('normalize accepts lower-case with spaces', normalize_visitor_code(strtolower(chunk_split($c, 4, ' '))) === $c);
t('normalize rejects short code', normalize_visitor_code('ABC') === null);
t('normalize rejects forbidden characters (0,O,1,I)', normalize_visitor_code('0O1IAAAAAAAA') === null);
t('normalize rejects empty input', normalize_visitor_code('') === null);
t('hash is deterministic per key', hash_visitor_code($c, 'k1') === hash_visitor_code($c, 'k1'));
t('hash differs with a different key', hash_visitor_code($c, 'k1') !== hash_visitor_code($c, 'k2'));
t('hash does not contain the code', stripos(hash_visitor_code($c, 'k1'), $c) === false);

// Names
t('valid simple name', validate_visitor_name('Asha Patel') === [true, 'Asha Patel']);
t('name whitespace is collapsed', validate_visitor_name("  Asha    Patel ") === [true, 'Asha Patel']);
t('unicode name accepted', validate_visitor_name('રાહુલ શાહ')[0] === true);
t("apostrophe/hyphen accepted", validate_visitor_name("Mary-Jane O'Neil")[0] === true);
t('1-char name rejected', validate_visitor_name('A')[0] === false);
t('61-char name rejected', validate_visitor_name(str_repeat('a', 61))[0] === false);
t('HTML in name rejected', validate_visitor_name('<script>alert(1)</script>')[0] === false);
t('digits-only name rejected', validate_visitor_name('12345')[0] === false);

// Escaping, tokens, filenames
t('e() escapes quotes and tags', e('<a href="x">\'') === '&lt;a href=&quot;x&quot;&gt;&#039;');
t('valid photo token accepted', is_valid_photo_token(bin2hex(random_bytes(16))));
t('token with traversal rejected', !is_valid_photo_token('../../etc/passwd'));
t('sequential id is not a valid token', !is_valid_photo_token('12'));
t('generated stored name accepted', is_valid_stored_name(bin2hex(random_bytes(20)) . '.jpg'));
t('thumb name accepted', is_valid_stored_name(bin2hex(random_bytes(20)) . '_t.jpg'));
t('path traversal in stored name rejected', !is_valid_stored_name('../config/.env'));
t('php extension rejected', !is_valid_stored_name(bin2hex(random_bytes(20)) . '.php'));

// MIME / extension consistency
t('jpg + image/jpeg ok', canonical_image_mime('jpg', 'image/jpeg') === 'image/jpeg');
t('JPEG (upper) + image/jpeg ok', canonical_image_mime('JPEG', 'image/jpeg') === 'image/jpeg');
t('png named .jpg rejected', canonical_image_mime('jpg', 'image/png') === null);
t('gif rejected', canonical_image_mime('gif', 'image/gif') === null);
t('php-as-jpg rejected', canonical_image_mime('jpg', 'text/x-php') === null);

// Misc
t('ini_to_bytes 10M', ini_to_bytes('10M') === 10485760);
t('ini_to_bytes 1G', ini_to_bytes('1G') === 1073741824);
t('ini_to_bytes -1 is unlimited', ini_to_bytes('-1') === -1);
t('format_bytes MB', format_bytes(5 * 1048576) === '5 MB');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
