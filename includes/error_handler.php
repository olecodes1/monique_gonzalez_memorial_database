<?php
/**
 * includes/error_handler.php
 *
 * Global PHP error and exception handler.
 * - Development: shows full error details
 * - Production: logs silently, shows generic message
 */

function mg_register_error_handler(string $environment): void
{
    $isDev = ($environment === 'development');

    // Show errors only in development
    ini_set('display_errors', $isDev ? '1' : '0');
    ini_set('display_startup_errors', $isDev ? '1' : '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');

    set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) use ($isDev): bool {
        if (!(error_reporting() & $errno)) {
            return false; // respect @ suppression operator
        }
        $msg = sprintf('[PHP Error %d] %s in %s on line %d', $errno, $errstr, $errfile, $errline);
        error_log($msg);
        if ($isDev) {
            echo '<pre style="background:#1a2a4a;color:#c9a84c;padding:1rem;margin:1rem;">'
                . htmlspecialchars($msg, ENT_QUOTES) . '</pre>';
        }
        return true;
    });

    set_exception_handler(function (Throwable $e) use ($isDev): void {
        $msg = sprintf(
            '[Uncaught %s] %s in %s on line %d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        error_log($msg);
        http_response_code(500);
        if ($isDev) {
            echo '<pre style="background:#1a2a4a;color:#c9a84c;padding:1rem;margin:1rem;">'
                . htmlspecialchars($msg . "\n" . $e->getTraceAsString(), ENT_QUOTES) . '</pre>';
        } else {
            require_once __DIR__ . '/../views/500.php';
        }
        exit(1);
    });
}
