<?php
/**
 * includes/auth.php
 *
 * Session-based authentication helpers.
 * All functions rely on $_SESSION being active (bootstrap.php handles this).
 */

// ---------------------------------------------------------------------------
// Authentication checks
// ---------------------------------------------------------------------------

/** Returns true if the current user is logged in. */
function mg_is_logged_in(): bool
{
    return !empty($_SESSION['mg_user_id']);
}

/**
 * Require the user to be logged in.
 * If not, redirect to login page.
 */
function mg_require_login(): void
{
    if (!mg_is_logged_in()) {
        $return = urlencode($_SERVER['REQUEST_URI'] ?? '');
        header('Location: ' . mg_base_url('login.php') . ($return ? '?return=' . $return : ''));
        exit;
    }
}

/**
 * Require the user to hold at least one of the given roles.
 *
 * @param string|string[] $roles  'superadmin' | 'conference_admin' | 'viewer'
 */
function mg_require_role($roles): void
{
    mg_require_login();
    $roles = (array)$roles;
    if (!in_array($_SESSION['mg_role'] ?? '', $roles, true)) {
        http_response_code(403);
        die('<h2>Access denied.</h2>');
    }
}

/** Returns the current user's role, or empty string if not logged in. */
function mg_current_role(): string
{
    return $_SESSION['mg_role'] ?? '';
}

/** Returns the current user's ID, or null. */
function mg_current_user_id(): ?int
{
    return isset($_SESSION['mg_user_id']) ? (int)$_SESSION['mg_user_id'] : null;
}

/** Returns the current user's conference_id (for conference_admin scoping), or null. */
function mg_current_conference_id(): ?int
{
    return isset($_SESSION['mg_conference_id']) ? (int)$_SESSION['mg_conference_id'] : null;
}

/** Returns the current user's full name. */
function mg_current_full_name(): string
{
    return $_SESSION['mg_full_name'] ?? 'Unknown';
}

/** True if current user is superadmin. */
function mg_is_superadmin(): bool
{
    return ($_SESSION['mg_role'] ?? '') === 'superadmin';
}

/** True if current user is conference_admin. */
function mg_is_conference_admin(): bool
{
    return ($_SESSION['mg_role'] ?? '') === 'conference_admin';
}

/** True if current user is viewer only. */
function mg_is_viewer(): bool
{
    return ($_SESSION['mg_role'] ?? '') === 'viewer';
}

// ---------------------------------------------------------------------------
// Login / logout
// ---------------------------------------------------------------------------

/**
 * Attempt to log the user in.
 *
 * @param PDO    $pdo
 * @param string $username
 * @param string $password
 * @return bool  True on success
 */
function mg_attempt_login(PDO $pdo, string $username, string $password): bool
{
    // Check rate-limit (stored in session per IP)
    $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = 'mg_login_attempts_' . md5($ip);

    $attempts  = $_SESSION[$key]['count'] ?? 0;
    $lockedAt  = $_SESSION[$key]['locked_at'] ?? null;
    $maxAttempts = $GLOBALS['mg_config']['security']['login_max_attempts'];
    $lockoutSecs = $GLOBALS['mg_config']['security']['login_lockout_secs'];

    if ($lockedAt && (time() - $lockedAt) < $lockoutSecs) {
        return false; // still locked out
    }

    if ($lockedAt && (time() - $lockedAt) >= $lockoutSecs) {
        // Lockout expired — reset
        unset($_SESSION[$key]);
        $attempts = 0;
    }

    if ($attempts >= $maxAttempts) {
        $_SESSION[$key]['locked_at'] = time();
        return false;
    }

    // Fetch user
    $stmt = $pdo->prepare('SELECT * FROM mg_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $_SESSION[$key]['count'] = $attempts + 1;
        return false;
    }

    // Successful — write session vars first, then regenerate ID to prevent fixation
    // (writing before regenerate ensures vars survive on all PHP/XAMPP versions)
    $_SESSION['mg_user_id']       = (int)$user['user_id'];
    $_SESSION['mg_username']      = $user['username'];
    $_SESSION['mg_role']          = $user['role'];
    $_SESSION['mg_full_name']     = $user['full_name'] ?? $user['username'];
    $_SESSION['mg_conference_id'] = $user['conference_id'] ? (int)$user['conference_id'] : null;
    $_SESSION['mg_must_change']   = (bool)$user['must_change_password'];
    session_regenerate_id(true);

    // Clear login attempts
    unset($_SESSION[$key]);

    // Update last_login_at
    $upd = $pdo->prepare('UPDATE mg_users SET last_login_at = NOW() WHERE user_id = ?');
    $upd->execute([$user['user_id']]);

    return true;
}

/**
 * Destroy the session and log out.
 */
function mg_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']
        );
    }
    session_destroy();
}

/**
 * Returns true if the current user must change their password.
 */
function mg_must_change_password(): bool
{
    return !empty($_SESSION['mg_must_change']);
}
