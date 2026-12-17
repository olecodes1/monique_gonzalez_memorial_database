<?php
/**
 * includes/bootstrap.php
 *
 * Central initialisation. Require this file at the top of every page:
 *   require_once __DIR__ . '/../includes/bootstrap.php';
 *
 * Order matters:
 *   1. Config
 *   2. Error handler
 *   3. Session
 *   4. PDO
 *   5. Helpers
 */

define('MG_ROOT', dirname(__DIR__));
define('MG_INCLUDES', __DIR__);

// 1 — Load configuration
$config = require MG_ROOT . '/config.php';

// Apply timezone immediately
date_default_timezone_set($config['app']['timezone']);

// 2 — Error handler (must come before any output)
require_once MG_INCLUDES . '/error_handler.php';
mg_register_error_handler($config['app']['environment']);

// 3 — Hardened session
require_once MG_INCLUDES . '/session.php';
mg_start_session($config['session']);

// 4 — PDO connection (stored in $pdo)
require_once MG_INCLUDES . '/db.php';
$pdo = mg_get_pdo($config['db']);

// 5 — Helper libraries
require_once MG_INCLUDES . '/auth.php';
require_once MG_INCLUDES . '/validation.php';
require_once MG_INCLUDES . '/soft_delete.php';
require_once MG_INCLUDES . '/pagination.php';
require_once MG_INCLUDES . '/url_helper.php';
require_once MG_INCLUDES . '/audit.php';

// Make config globally accessible without polluting superglobals
$GLOBALS['mg_config'] = $config;
