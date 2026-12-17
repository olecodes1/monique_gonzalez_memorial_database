<?php
/**
 * includes/db.php
 *
 * PDO connection factory for the Monique Gonzalez Memorial System.
 * Returns a fully-configured PDO instance with:
 *   - utf8mb4 charset
 *   - ATTR_EMULATE_PREPARES = false  (true parameterised queries)
 *   - ERRMODE_EXCEPTION
 *   - FETCH_ASSOC default
 */

function mg_get_pdo(array $db): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset']
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => false,
    ];

    try {
        return new PDO($dsn, $db['user'], $db['password'], $options);
    } catch (PDOException $e) {
        // Never expose credentials or DSN in production output
        error_log('[MG] DB connection failed: ' . $e->getMessage());
        http_response_code(503);
        die('<h2>Service temporarily unavailable. Please try again later.</h2>');
    }
}
