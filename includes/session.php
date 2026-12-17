<?php
/**
 * includes/session.php
 *
 * Hardened session initialisation.
 * Sets all recommended php.ini session options before session_start().
 */

function mg_start_session(array $cfg): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return; // already started
    }

    // Cookie parameters
    session_set_cookie_params([
        'lifetime' => 0,                        // browser-session cookie
        'path'     => '/',
        'domain'   => '',
        'secure'   => $cfg['cookie_secure'],
        'httponly' => $cfg['cookie_httponly'],
        'samesite' => $cfg['cookie_samesite'],
    ]);

    ini_set('session.use_strict_mode',    '1');
    ini_set('session.use_only_cookies',   '1');
    ini_set('session.use_trans_sid',      '0');
    ini_set('session.cookie_httponly',    '1');
    ini_set('session.gc_maxlifetime',     (string)$cfg['lifetime']);

    session_name($cfg['name']);
    session_start();

    // Enforce idle timeout
    if (isset($_SESSION['_mg_last_activity'])) {
        if (time() - $_SESSION['_mg_last_activity'] > $cfg['lifetime']) {
            session_unset();
            session_destroy();
            session_start();
        }
    }
    $_SESSION['_mg_last_activity'] = time();
}
