<?php
/**
 * includes/audit.php
 *
 * Immutable audit log — writes to logs/audit.log.
 * Each entry is a one-line JSON record.
 */

/**
 * Write an audit entry.
 *
 * @param string $action   e.g. 'LOGIN', 'SOFT_DELETE', 'EXPORT', 'APPROVE'
 * @param array  $context  Additional key/value pairs to record
 */
function mg_audit(string $action, array $context = []): void
{
    $logPath = $GLOBALS['mg_config']['security']['audit_log_path'] ?? MG_ROOT . '/logs/audit.log';
    $logDir  = dirname($logPath);

    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $entry = array_merge([
        'ts'      => date('c'),
        'action'  => strtoupper($action),
        'user_id' => mg_current_user_id(),
        'user'    => $_SESSION['mg_username'] ?? 'anonymous',
        'ip'      => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
    ], $context);

    file_put_contents($logPath, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
}
