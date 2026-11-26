<?php
declare(strict_types=1);
/* End-to-end HTTP smoke test against a RUNNING XAMPP instance (needs PHP curl + GD extensions, both enabled in XAMPP).
 *   php tests/automated/smoke_test.php http://localhost/visitor-photo-slideshow
 * It registers two throw-away visitors ("SmokeTest A/B") and uploads generated images. Delete them afterwards in Admin -> Visitors.
 * STATUS: written but NOT yet executed by the author (no PHP/MySQL in the build environment). Registration is limited to 10/hour/IP. */

$base = rtrim($argv[1] ?? 'http://localhost/visitor-photo-slideshow', '/');
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok ? '' : "  [$detail]") . "\n"; }

class Client {
    public string $jar; public string $csrf = '';
    function __construct() { $this->jar = tempnam(sys_get_temp_dir(), 'vps'); }
    function req(string $method, string $url, array $post = [], array $headers = []): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => $headers]);
        if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $post); }
        $raw = (string)curl_exec($ch);
        $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $head = substr($raw, 0, $hs); $body = substr($raw, $hs);
        preg_match('/^Location:\s*(.+)$/mi', $head, $m);
        return ['code' => $code, 'body' => $body, 'loc' => trim($m[1] ?? ''), 'head' => $head];
    }
    function page(string $url): array { $r = $this->req('GET', $url); if (preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $r['body'], $m)) $this->csrf = $m[1]; return $r; }
    function json(string $url, array $post = [], bool $withCsrf = true): array {
        $r = $this->req('POST', $url, $post, $withCsrf ? ['X-CSRF-Token: ' . $this->csrf] : []);
        return ['code' => $r['code'], 'data' => json_decode($r['body'], true) ?? []];
    }
}
function png(int $seed): string {
    $f = tempnam(sys_get_temp_dir(), 'img') . '.png'; $im = imagecreatetruecolor(240, 180);
    mt_srand($seed); imagefill($im, 0, 0, imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
    for ($i = 0; $i < 30; $i++) imagefilledellipse($im, mt_rand(0, 240), mt_rand(0, 180), mt_rand(10, 80), mt_rand(10, 80), imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
    imagepng($im, $f); return $f;
}
function up(Client $c, array $files, string $consent = '1', bool $csrf = true): array {
    $post = ['consent' => $consent]; foreach ($files as $i => [$path, $name, $type]) $post["files[$i]"] = new CURLFile($path, $type, $name);
    return $c->json("$GLOBALS[base]/api/upload.php", $post, $csrf);
}
function feed(): array { $d = json_decode((string)file_get_contents("$GLOBALS[base]/api/slideshow.php"), true); return array_column($d['photos'] ?? [], 'token'); }

// ---- registration ----
$a = new Client(); $a->page("$base/register.php");
$r = $a->req('POST', "$base/register.php", ['name' => 'SmokeTest A']);                       // no CSRF token
check('registration without CSRF token is rejected', $r['code'] === 200 && $r['loc'] === '' && stripos($r['body'], 'expired') !== false);
$r = $a->req('POST', "$base/register.php", ['name' => '<b>x</b>', 'csrf_token' => $a->csrf]);
check('invalid name is rejected', $r['loc'] === '' && stripos($r['body'], 'letters') !== false);
$r = $a->req('POST', "$base/register.php", ['name' => 'SmokeTest A', 'csrf_token' => $a->csrf]);
check('valid registration redirects', in_array($r['code'], [302, 303], true) && str_contains($r['loc'], 'done=1'), (string)$r['code']);
$p = $a->page("$base/register.php?done=1");
preg_match('/VPS(?:-[A-Z2-9]{4}){3}/', $p['body'], $m); $codeA = $m[0] ?? '';
check('visitor code is displayed', $codeA !== '');
$a->page("$base/visitor.php");

// ---- upload validation ----
$img1 = png(1); $img2 = png(2);
$r = up($a, [[$img1, 'one.png', 'image/png']], '0');          check('upload without consent is rejected (422)', $r['code'] === 422, (string)$r['code']);
$r = up($a, [[$img1, 'one.png', 'image/png']], '1', false);   check('upload without CSRF token is rejected (403)', $r['code'] === 403, (string)$r['code']);
$r = up($a, [[$img1, 'one.png', 'image/png']]);               check('valid PNG accepted', ($r['data']['results'][0]['ok'] ?? false) === true, json_encode($r['data']));
$r = up($a, [[$img1, 'again.png', 'image/png']]);             check('duplicate upload rejected', ($r['data']['results'][0]['ok'] ?? true) === false);
$txt = tempnam(sys_get_temp_dir(), 'x'); file_put_contents($txt, "<?php echo 1; ?>");
$r = up($a, [[$txt, 'evil.jpg', 'image/jpeg']]);              check('PHP code disguised as .jpg rejected', ($r['data']['results'][0]['ok'] ?? true) === false);
$fake = tempnam(sys_get_temp_dir(), 'x'); file_put_contents($fake, "\xFF\xD8\xFF\xE0" . random_bytes(64));
$r = up($a, [[$fake, 'broken.jpg', 'image/jpeg']]);           check('corrupted JPEG rejected', ($r['data']['results'][0]['ok'] ?? true) === false);
$gif = tempnam(sys_get_temp_dir(), 'x'); file_put_contents($gif, base64_decode('R0lGODlhAQABAAAAACw='));
$r = up($a, [[$gif, 'a.gif', 'image/gif']]);                  check('GIF rejected', ($r['data']['results'][0]['ok'] ?? true) === false);
$big = tempnam(sys_get_temp_dir(), 'x'); file_put_contents($big, str_repeat('A', 11 * 1048576));
$r = up($a, [[$big, 'big.jpg', 'image/jpeg']]);               check('11 MB file rejected', ($r['data']['results'][0]['ok'] ?? true) === false || $r['code'] === 413, json_encode($r['data']));
$many = []; for ($i = 0; $i < 11; $i++) $many[] = [$img2, "m$i.png", 'image/png'];
$r = up($a, $many);                                           check('11 files in one request rejected (limit 10)', $r['code'] === 422, (string)$r['code']);

// ---- slideshow feed, withdrawal, privacy ----
$mine = json_decode((string)$a->req('GET', "$base/api/my_photos.php")['body'], true)['photos'] ?? [];
$tok = $mine[0]['token'] ?? '';
check('photo appears in My photos', $tok !== '');
check('consented photo is in the public slideshow feed', in_array($tok, feed(), true));
$anon = new Client();
check('consented photo image is publicly viewable', $anon->req('GET', "$base/api/image.php?t=$tok")['code'] === 200);
$r = $a->json("$base/api/photo_action.php", ['token' => $tok, 'action' => 'withdraw_consent']);
check('withdraw consent succeeds', ($r['data']['ok'] ?? false) === true);
check('withdrawn photo disappears from slideshow feed immediately', !in_array($tok, feed(), true));
check('withdrawn photo is not served to the public', $anon->req('GET', "$base/api/image.php?t=$tok")['code'] === 404);
check('withdrawn photo is still served to its owner', $a->req('GET', "$base/api/image.php?t=$tok")['code'] === 200);

$b = new Client(); $b->page("$base/register.php");
$b->req('POST', "$base/register.php", ['name' => 'SmokeTest B', 'csrf_token' => $b->csrf]); $b->page("$base/visitor.php");
$r = $b->json("$base/api/photo_action.php", ['token' => $tok, 'action' => 'request_removal']);
check("visitor B cannot act on visitor A's photo", $r['code'] === 404, (string)$r['code']);
check("visitor B cannot view A's withdrawn photo", $b->req('GET', "$base/api/image.php?t=$tok")['code'] === 404);

// ---- removal request ----
$r = $a->json("$base/api/photo_action.php", ['token' => $tok, 'action' => 'request_removal']);
check('removal request accepted', ($r['data']['ok'] ?? false) === true);
$r = $a->json("$base/api/photo_action.php", ['token' => $tok, 'action' => 'grant_consent']);
check('cannot re-grant consent on a photo with pending removal', ($r['code'] ?? 0) === 409);

// ---- concurrent uploads ----
$before = count(feed());
$mh = curl_multi_init(); $hs = []; $tmpfiles = [];
for ($i = 0; $i < 5; $i++) {
    $f = png(100 + $i); $tmpfiles[] = $f;
    $ch = curl_init("$base/api/upload.php");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_COOKIEFILE => $a->jar, CURLOPT_HTTPHEADER => ['X-CSRF-Token: ' . $a->csrf],
        CURLOPT_POSTFIELDS => ['consent' => '1', 'files[0]' => new CURLFile($f, 'image/png', "c$i.png")]]);
    curl_multi_add_handle($mh, $ch); $hs[] = $ch;
}
do { curl_multi_exec($mh, $running); curl_multi_select($mh); } while ($running > 0);
$okCount = 0; foreach ($hs as $ch) { $d = json_decode((string)curl_multi_getcontent($ch), true); if (($d['results'][0]['ok'] ?? false) === true) $okCount++; }
check('5 simultaneous uploads all succeed', $okCount === 5, "ok=$okCount");
check('all 5 appear in the slideshow feed exactly once', count(feed()) === $before + 5 && count(feed()) === count(array_unique(feed())), 'before=' . $before . ' after=' . count(feed()));

// ---- returning visitor ----
$ret = new Client(); $ret->page("$base/login.php");
$r = $ret->req('POST', "$base/login.php", ['code' => 'VPS-AAAA-AAAA-AAAA', 'csrf_token' => $ret->csrf]);
check('invalid visitor code handled gracefully', $r['loc'] === '' && stripos($r['body'], 'not recognised') !== false);
$r = $ret->req('POST', "$base/login.php", ['code' => strtolower($codeA), 'csrf_token' => $ret->csrf]);
check('returning visitor can sign in with their code', str_contains($r['loc'], 'visitor.php'), $r['loc']);
$mine2 = json_decode((string)$ret->req('GET', "$base/api/my_photos.php")['body'], true)['photos'] ?? [];
check('returning visitor sees previous + new photos', count($mine2) >= 6, (string)count($mine2));

// ---- admin protection ----
$g = new Client();
foreach (['admin/index.php', 'admin/visitors.php', 'admin/photos.php', 'admin/settings.php'] as $pg) {
    $r = $g->req('GET', "$base/$pg"); check("anonymous $pg redirects to login", in_array($r['code'], [302, 303], true) && str_contains($r['loc'], 'admin/login.php'), $r['code'] . ' ' . $r['loc']);
}
$g->page("$base/admin/login.php");
$r = $g->req('POST', "$base/admin/action.php", ['action' => 'delete_visitor', 'id' => '1', 'csrf_token' => $g->csrf]);
check('anonymous admin action is refused', str_contains($r['loc'], 'admin/login.php'), $r['code'] . ' ' . $r['loc']);

// ---- protected files ----
foreach (['.env', 'config/config.php', 'database/schema.sql', 'includes/db.php', 'storage/uploads/'] as $path) {
    $c = (new Client())->req('GET', "$base/$path")['code']; check("$path is not publicly readable", in_array($c, [403, 404], true), (string)$c);
}
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
