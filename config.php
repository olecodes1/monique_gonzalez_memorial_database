<?php
/**
 * Monique Gonzalez Memorial System
 * config.php — Application configuration
 *
 * Returns a configuration array consumed by includes/bootstrap.php.
 * Never echo or expose this file directly.
 */

return [

    // -------------------------------------------------------------------------
    // Database
    // -------------------------------------------------------------------------
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'monique_gonzalez',
        'user'     => 'root',
        'password' => '',          // Change for production
        'charset'  => 'utf8mb4',
    ],

    // -------------------------------------------------------------------------
    // Application
    // -------------------------------------------------------------------------
    'app' => [
        'name'        => 'Monique Gonzalez Memorial System',
        'short_name'  => 'MG Memorial',
        'version'     => '1.0',
        'base_url'    => 'http://localhost/Projects/Workspace/monique_gonzalez/',   // trailing slash required
        'environment' => 'development',   // 'development' | 'production'
        'timezone'    => 'Africa/Johannesburg',
    ],

    // -------------------------------------------------------------------------
    // Session
    // -------------------------------------------------------------------------
    'session' => [
        'name'            => 'mg_sess',
        'lifetime'        => 7200,          // seconds (2 hours)
        'cookie_secure'   => false,         // true when HTTPS in production
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ],

    // -------------------------------------------------------------------------
    // File uploads
    // -------------------------------------------------------------------------
    'uploads' => [
        'base_path'     => __DIR__ . '/assets/uploads/',
        'profile_photos' => [
            'path'      => __DIR__ . '/assets/uploads/profile_photos/',
            'max_bytes' => 5 * 1024 * 1024,    // 5 MB
            'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
            'allowed_ext'  => ['jpg', 'jpeg', 'png', 'webp'],
        ],
        'media' => [
            'path'      => __DIR__ . '/assets/uploads/media/',
            'max_bytes' => 100 * 1024 * 1024,  // 100 MB
            'allowed_mime' => [
                'image/jpeg', 'image/png', 'image/webp', 'image/gif',
                'video/mp4', 'video/webm', 'video/quicktime',
            ],
            'allowed_ext'  => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'mov'],
        ],
        'documents' => [
            'path'      => __DIR__ . '/assets/uploads/documents/',
            'max_bytes' => 25 * 1024 * 1024,   // 25 MB
            'allowed_mime' => ['application/pdf'],
            'allowed_ext'  => ['pdf'],
        ],
    ],

    // -------------------------------------------------------------------------
    // Public memorial site
    // -------------------------------------------------------------------------
    'public' => [
        'district_name' => '19th Episcopal District YPD',
        'encouragement' => 'The 19th Episcopal District YPD stands with you in this season of sorrow. ' .
            'We give thanks for the life, faith and service of our beloved member. ' .
            'May the God of all comfort hold your family close, give you peace, ' .
            'and fill your hearts with the precious memories of a life well lived. ' .
            'Gone on to glory, but never forgotten.',
    ],

    // -------------------------------------------------------------------------
    // Security
    // -------------------------------------------------------------------------
    'security' => [
        'login_max_attempts' => 5,
        'login_lockout_secs' => 900,    // 15 minutes
        'bcrypt_cost'        => 12,
        'audit_log_path'     => __DIR__ . '/logs/audit.log',
    ],

];
