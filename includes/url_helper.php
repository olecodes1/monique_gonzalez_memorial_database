<?php
/**
 * includes/url_helper.php
 *
 * URL construction helpers.
 */

/**
 * Return an absolute URL relative to the app base.
 *
 * @param string $path  e.g. 'views/members.php' or 'forms/add_member.php'
 * @return string
 */
function mg_base_url(string $path = ''): string
{
    $base = rtrim($GLOBALS['mg_config']['app']['base_url'] ?? '', '/');
    return $base . '/' . ltrim($path, '/');
}

/**
 * Redirect to a path within the app and exit.
 */
function mg_redirect(string $path): void
{
    header('Location: ' . mg_base_url($path));
    exit;
}

/**
 * Return current page URL (for pagination links etc.)
 */
function mg_current_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Build a query string from an array, omitting empty values.
 */
function mg_build_query(array $params): string
{
    $filtered = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return $filtered ? '?' . http_build_query($filtered) : '';
}

/**
 * Escape a value for safe HTML output.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
