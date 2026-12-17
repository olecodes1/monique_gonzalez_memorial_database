<?php
/**
 * actions/process_login.php
 *
 * Handles POST login form submission.
 * On success → index.php (or change_password if forced).
 * On failure → back to login.php with error in session.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mg_redirect('login.php');
}

$username = mg_clean_string($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Store username for form pre-fill on failure (not the password)
$_SESSION['mg_last_username'] = $username;

if ($username === '' || $password === '') {
    $_SESSION['mg_login_error'] = 'Please enter your username and password.';
    mg_redirect('login.php');
}

if (mg_attempt_login($pdo, $username, $password)) {
    unset($_SESSION['mg_last_username']);
    mg_audit('LOGIN', ['username' => $username]);

    // Force password change if required
    if (mg_must_change_password()) {
        mg_flash('warning', 'You must change your password before continuing.');
        mg_redirect('forms/change_password.php');
    }

    // Redirect to original destination if set
    $return = filter_var($_GET['return'] ?? '', FILTER_SANITIZE_URL);
    if ($return && str_starts_with($return, '/')) {
        header('Location: ' . $return);
        exit;
    }

    mg_redirect('index.php');
} else {
    mg_audit('LOGIN_FAILED', ['username' => $username]);
    $_SESSION['mg_login_error'] = 'Invalid username or password. Please try again.';
    mg_redirect('login.php');
}
