<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            env('DB_HOST', '127.0.0.1'),
            env_int('DB_PORT', 3306),
            env('DB_NAME', 'visitor_slideshow')
        );
        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function setting_defaults(): array
{
    return ['slideshow_duration' => '8', 'show_caption' => '0', 'event_title' => 'Visitor Photo Slideshow'];
}

function get_settings(): array
{
    $s = setting_defaults();
    foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
        $s[$row['setting_key']] = $row['setting_value'];
    }
    return $s;
}

function set_setting(string $key, string $value): void
{
    $st = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $st->execute([$key, $value]);
}
