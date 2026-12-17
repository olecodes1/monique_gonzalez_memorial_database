<?php
/**
 * views/members.php — Redirect legacy member registry to deceased list
 */
require_once __DIR__ . '/../includes/bootstrap.php';
mg_require_login();
mg_redirect('views/deceased.php');