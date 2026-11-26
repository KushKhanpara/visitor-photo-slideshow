<?php
declare(strict_types=1);
/* CLI-only: create (or reset the password of) an administrator.
 *   php scripts/create_admin.php            -> interactive
 *   php scripts/create_admin.php --reset    -> allow changing the password of an existing username
 * The password is never stored in the repository, the web app or shell history (it is typed at the prompt). */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("This script can only be run from the command line.\n"); }

require __DIR__ . '/../includes/bootstrap.php';
$reset = in_array('--reset', $argv ?? [], true);
$windows = stripos(PHP_OS_FAMILY, 'Windows') === 0;

function prompt(string $label, bool $hidden = false): string
{
    global $windows;
    echo $label;
    if ($hidden && !$windows) shell_exec('stty -echo');
    $v = trim((string)fgets(STDIN));
    if ($hidden && !$windows) { shell_exec('stty echo'); echo "\n"; }
    return $v;
}

$username = prompt('Admin username (3-50 letters/digits/._-): ');
if (preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) !== 1) exit("Invalid username.\n");
if ($windows) echo "Note: on Windows the password is visible while typing. Clear the console afterwards (cls).\n";
$p1 = prompt('Password (min 10 characters): ', true);
$p2 = prompt('Repeat password: ', true);
if ($p1 !== $p2) exit("Passwords do not match.\n");
if (mb_strlen($p1) < 10) exit("Password must be at least 10 characters.\n");

$hash = password_hash($p1, PASSWORD_DEFAULT);
$st = db()->prepare('SELECT id FROM admins WHERE username = ?');
$st->execute([$username]);
if ($st->fetchColumn()) {
    if (!$reset) exit("That username already exists. Re-run with --reset to change its password.\n");
    db()->prepare('UPDATE admins SET password_hash = ? WHERE username = ?')->execute([$hash, $username]);
    exit("Password updated for '$username'.\n");
}
db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$username, $hash]);
echo "Administrator '$username' created. Log in at /admin/login.php\n";
