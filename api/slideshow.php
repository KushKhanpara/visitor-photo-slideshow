<?php
declare(strict_types=1);
/* Public, read-only feed for the TV page. Only consented + active photos are ever returned. No session is started. */
require __DIR__ . '/../includes/bootstrap.php';

$settings = get_settings();
$duration = min(300, max(3, (int)$settings['slideshow_duration']));
$caption = $settings['show_caption'] === '1';

$rows = db()->query(
    "SELECT p.token, v.name
       FROM photos p JOIN visitors v ON v.id = p.visitor_id
      WHERE p.consent_status = 'granted' AND p.status = 'active'
      ORDER BY p.created_at ASC, p.id ASC
      LIMIT 2000"
)->fetchAll();

$photos = [];
foreach ($rows as $r) {
    $item = ['token' => $r['token']];
    if ($caption) $item['name'] = explode(' ', $r['name'])[0];   // first name only
    $photos[] = $item;
}
json_response(['ok' => true, 'duration' => $duration, 'title' => $settings['event_title'], 'photos' => $photos]);
