<?php
/**
 * actions/logout.php — Destroy session and redirect to login.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (mg_is_logged_in()) {
    mg_audit('LOGOUT');
}

mg_logout();

header('Location: ' . mg_base_url('login.php'));
exit;
