<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require_method('POST', false);
if (csrf_valid()) {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
    flash('success', 'Logged out.');
}
redirect('admin/login.php');
