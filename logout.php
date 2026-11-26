<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
start_secure_session();
require_method('POST', false);
if (csrf_valid()) {
    unset($_SESSION['visitor_id'], $_SESSION['new_code']);
    session_regenerate_id(true);
    flash('success', 'You have been signed out.');
}
redirect('index.php');
