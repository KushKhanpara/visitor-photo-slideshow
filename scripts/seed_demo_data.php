<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

$key = app_key();
$pdo = db();

// 1. Create or update Demo Visitors
$visitors = [
    [
        'name' => 'Aarav Sharma (VIP Guest)',
        'raw'  => 'DEM2USER9999',
        'code' => 'VPS-DEM2-USER-9999',
        'hint' => '9999'
    ],
    [
        'name' => 'Priya Patel (Keynote Speaker)',
        'raw'  => 'TECHPASS7777',
        'code' => 'VPS-TECH-PASS-7777',
        'hint' => '7777'
    ]
];

$visitorIds = [];
foreach ($visitors as $v) {
    $hash = hash_visitor_code($v['raw'], $key);
    $st = $pdo->prepare('SELECT id FROM visitors WHERE code_hash = ?');
    $st->execute([$hash]);
    $id = $st->fetchColumn();
    if (!$id) {
        $ins = $pdo->prepare('INSERT INTO visitors (name, code_hash, code_hint, created_at, last_login_at) VALUES (?, ?, ?, NOW(), NOW())');
        $ins->execute([$v['name'], $hash, $v['hint']]);
        $id = (int)$pdo->lastInsertId();
    }
    $visitorIds[$v['raw']] = (int)$id;
    echo "Visitor seeded: {$v['name']} (ID: $id, Code: {$v['code']})\n";
}

// 2. High-quality curated event/visitor photos
$imageUrls = [
    [
        'visitor_id' => $visitorIds['DEM2USER9999'],
        'url' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1280&q=80',
        'fallback_title' => 'Tech Summit Keynote 2026',
        'fallback_bg' => [49, 46, 129]
    ],
    [
        'visitor_id' => $visitorIds['DEM2USER9999'],
        'url' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=1280&q=80',
        'fallback_title' => 'Innovation Stage Presentation',
        'fallback_bg' => [15, 23, 42]
    ],
    [
        'visitor_id' => $visitorIds['DEM2USER9999'],
        'url' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=1280&q=80',
        'fallback_title' => 'Developers Collaboration Meet',
        'fallback_bg' => [14, 116, 144]
    ],
    [
        'visitor_id' => $visitorIds['TECHPASS7777'],
        'url' => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?w=1280&q=80',
        'fallback_title' => 'Grand Celebration & Award Night',
        'fallback_bg' => [67, 24, 255]
    ],
    [
        'visitor_id' => $visitorIds['TECHPASS7777'],
        'url' => 'https://images.unsplash.com/photo-1515187029135-18ee286d815b?w=1280&q=80',
        'fallback_title' => 'Workshop & Networking Hall',
        'fallback_bg' => [88, 28, 135]
    ],
    [
        'visitor_id' => $visitorIds['TECHPASS7777'],
        'url' => 'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?w=1280&q=80',
        'fallback_title' => 'Creative Designers Showcase',
        'fallback_bg' => [3, 105, 161]
    ]
];

$lim = upload_limits();

foreach ($imageUrls as $idx => $item) {
    $tmpFile = sys_get_temp_dir() . '/event_seed_' . $idx . '.jpg';
    $downloaded = false;
    
    // Attempt download with timeout
    $ch = curl_init($item['url']);
    $fp = fopen($tmpFile, 'wb');
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_HEADER => 0,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
    ]);
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);
    
    if ($res && $httpCode === 200 && filesize($tmpFile) > 1000) {
        $downloaded = true;
    }
    
    // If download failed, generate a beautiful GD photo
    if (!$downloaded) {
        $w = 1200; $h = 800;
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, $item['fallback_bg'][0], $item['fallback_bg'][1], $item['fallback_bg'][2]);
        imagefill($im, 0, 0, $bg);
        for ($i = 0; $i < 40; $i++) {
            $col = imagecolorallocatealpha($im, 255, 255, 255, rand(80, 120));
            imagefilledellipse($im, rand(0, $w), rand(0, $h), rand(50, 300), rand(50, 300), $col);
        }
        $white = imagecolorallocate($im, 255, 255, 255);
        imagestring($im, 5, 50, 700, "Visitor Photo Slideshow Event - " . $item['fallback_title'], $white);
        imagejpeg($im, $tmpFile, 90);
        imagedestroy($im);
    }
    
    $hash = hash_file('sha256', $tmpFile);
    $check = $pdo->prepare('SELECT id FROM photos WHERE visitor_id = ? AND content_hash = ?');
    $check->execute([$item['visitor_id'], $hash]);
    if ($check->fetchColumn()) {
        echo "Photo $idx already seeded for visitor {$item['visitor_id']}.\n";
        @unlink($tmpFile);
        continue;
    }
    
    $filePayload = [
        'name' => 'event_photo_' . ($idx + 1) . '.jpg',
        'type' => 'image/jpeg',
        'tmp_name' => $tmpFile,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($tmpFile)
    ];
    
    $r = process_photo_upload($filePayload, $item['visitor_id']);
    @unlink($tmpFile);
    if ($r['ok']) {
        echo "Photo $idx successfully seeded with token: {$r['token']}\n";
    } else {
        echo "Photo $idx failed: {$r['error']}\n";
    }
}
echo "Seeding completed!\n";
