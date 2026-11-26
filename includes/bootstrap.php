<?php
declare(strict_types=1);
/* Shared bootstrap: config, helpers, DB, error handling. Sessions start only when a page calls start_secure_session(). */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions_pure.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/layout.php';

date_default_timezone_set('UTC');
setup_error_handling();
